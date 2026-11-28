<?php

namespace App\Security;

use App\Entity\Medecin;
use App\Entity\Patient;
use App\Entity\RendezVous;
use App\Entity\Secretaire;
use App\Entity\Utilisateur;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class RendezVousVoter extends Voter
{
    public const VIEW = 'RDV_VIEW';
    public const CANCEL = 'RDV_CANCEL';
    public const CONFIRM = 'RDV_CONFIRM';
    public const CONSULT = 'RDV_CONSULT'; // enregistrer la consultation

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::CANCEL, self::CONFIRM, self::CONSULT], true) && $subject instanceof RendezVous;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof Utilisateur) {
            return false;
        }
        $estPatient = $user instanceof Patient && $subject->getPatient()?->getId() === $user->getId();
        $estMedecin = $user instanceof Medecin && $subject->getMedecin()?->getId() === $user->getId();
        $estSecretaire = $user instanceof Secretaire;
        $ouvert = in_array($subject->getStatut(), [RendezVous::PLANIFIE, RendezVous::CONFIRME], true);

        return match ($attribute) {
            self::VIEW => $estPatient || $estMedecin || $estSecretaire,
            self::CANCEL => $ouvert && ($estPatient || $estMedecin || $estSecretaire),
            self::CONFIRM => RendezVous::PLANIFIE === $subject->getStatut() && ($estMedecin || $estSecretaire),
            self::CONSULT => $ouvert && $estMedecin && null === $subject->getConsultation(),
            default => false,
        };
    }
}
