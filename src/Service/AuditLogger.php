<?php

namespace App\Service;

use App\Entity\JournalAudit;
use App\Entity\Utilisateur;
use App\Repository\JournalAuditRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;

/** Journalisation des acces sensibles + detection simple des comportements suspects. */
class AuditLogger
{
    public function __construct(
        private EntityManagerInterface $em,
        private JournalAuditRepository $repo,
        private RequestStack $requestStack,
        private Security $security,
        #[Autowire('%app.audit.denied_threshold%')] private int $deniedThreshold,
        #[Autowire('%app.audit.denied_window%')] private string $deniedWindow,
        #[Autowire('%app.audit.login_threshold%')] private int $loginThreshold,
        #[Autowire('%app.audit.login_window%')] private string $loginWindow,
    ) {
    }

    public function log(string $action, ?object $entite = null, ?string $details = null, ?Utilisateur $user = null): void
    {
        $user ??= $this->security->getUser() instanceof Utilisateur ? $this->security->getUser() : null;
        $id = ($entite && method_exists($entite, 'getId')) ? $entite->getId() : null;
        $type = $entite ? (new \ReflectionClass($entite))->getShortName() : null;
        $this->em->persist(new JournalAudit($action, $user, $type, $id, $this->requestStack->getCurrentRequest()?->getClientIp(), $details));
        $this->em->flush();
    }

    /** Acces refuse a une ressource : trace + alerte si repetition (>= seuil dans la fenetre). */
    public function logAccessDenied(Utilisateur $user, string $route): void
    {
        $this->log('ACCES_REFUSE', null, $route, $user);
        $n = $this->repo->countSince('ACCES_REFUSE', new \DateTimeImmutable('-'.$this->deniedWindow), $user);
        if ($n === $this->deniedThreshold) { // === pour ne declencher qu'une alerte par rafale
            $this->log('ALERTE_ACCES_SUSPECT', null, sprintf('%d refus en %s', $n, $this->deniedWindow), $user);
        }
    }

    /** Echec de connexion : trace + alerte de type force brute (sans prejuger d'une attaque reelle). */
    public function logFailedLogin(?Utilisateur $user, string $identifiant): void
    {
        $this->log('LOGIN_ECHEC', null, $identifiant, $user);
        $n = $this->repo->countSince('LOGIN_ECHEC', new \DateTimeImmutable('-'.$this->loginWindow), null, $identifiant);
        if ($n === $this->loginThreshold) {
            $this->log('ALERTE_FORCE_BRUTE', null, $identifiant, $user);
        }
    }
}
