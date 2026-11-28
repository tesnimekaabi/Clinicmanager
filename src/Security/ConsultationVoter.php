<?php

namespace App\Security;

use App\Entity\Consultation;
use App\Entity\Patient;
use App\Entity\Utilisateur;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/** Lecture : patient concerne ou medecin auteur. Modification / ordonnance : medecin auteur uniquement. */
class ConsultationVoter extends Voter
{
    public const VIEW = 'CONSULTATION_VIEW';
    public const EDIT = 'CONSULTATION_EDIT';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::EDIT], true) && $subject instanceof Consultation;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof Utilisateur) {
            return false;
        }
        if ($subject->getMedecin()?->getId() === $user->getId()) {
            return true;
        }

        return self::VIEW === $attribute
            && $user instanceof Patient
            && $subject->getDossier()?->getPatient()?->getId() === $user->getId();
    }
}
