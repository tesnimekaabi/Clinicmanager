<?php

namespace App\Security;

use App\Entity\Utilisateur;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/** Refuse les comptes desactives ou verrouilles. Message generique : pas d'enumeration de comptes. */
class UserChecker implements UserCheckerInterface
{
    public function __construct(#[Autowire('%app.max_failed_logins%')] private int $maxFailed) {}

    public function checkPreAuth(UserInterface $user): void
    {
        if ($user instanceof Utilisateur && (!$user->isActif() || $user->getTentativesEchouees() >= $this->maxFailed)) {
            throw new CustomUserMessageAccountStatusException('Identifiants invalides ou compte verrouillé.');
        }
    }

    public function checkPostAuth(UserInterface $user): void {}
}
