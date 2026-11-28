<?php

namespace App\EventSubscriber;

use App\Entity\Utilisateur;
use App\Service\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/** Journalise connexions, echecs, refus d'acces ; compte les echecs pour le verrouillage. */
class SecuritySubscriber implements EventSubscriberInterface
{
    public function __construct(private EntityManagerInterface $em, private AuditLogger $audit, private Security $security) {}

    public static function getSubscribedEvents(): array
    {
        return [
            LoginSuccessEvent::class => 'onLoginSuccess',
            LoginFailureEvent::class => 'onLoginFailure',
            KernelEvents::EXCEPTION => ['onException', 10], // avant le listener du firewall
        ];
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();
        if ($user instanceof Utilisateur) {
            $user->setTentativesEchouees(0)->setDerniereConnexion(new \DateTimeImmutable());
            $this->audit->log('LOGIN_SUCCES', null, null, $user);
        }
    }

    public function onLoginFailure(LoginFailureEvent $event): void
    {
        $identifiant = (string) $event->getPassport()?->getBadge(UserBadge::class)?->getUserIdentifier();
        $identifiant = mb_substr(mb_strtolower($identifiant), 0, 180);
        $user = '' !== $identifiant ? $this->em->getRepository(Utilisateur::class)->findOneBy(['courriel' => $identifiant]) : null;
        $user?->setTentativesEchouees($user->getTentativesEchouees() + 1);
        $this->audit->logFailedLogin($user, $identifiant);
    }

    public function onException(ExceptionEvent $event): void
    {
        $e = $event->getThrowable();
        if (!$e instanceof AccessDeniedException && !$e instanceof AccessDeniedHttpException) {
            return;
        }
        $user = $this->security->getUser();
        if ($user instanceof Utilisateur) { // un anonyme est simplement redirige vers /login
            $this->audit->logAccessDenied($user, mb_substr($event->getRequest()->getMethod().' '.$event->getRequest()->getPathInfo(), 0, 250));
        }
    }
}
