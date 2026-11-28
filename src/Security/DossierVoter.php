<?php

namespace App\Security;

use App\Entity\DossierMedical;
use App\Entity\Medecin;
use App\Entity\Patient;
use App\Entity\RendezVous;
use App\Entity\Utilisateur;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Dossier medical : le patient lit le sien ; un medecin lit/modifie le dossier d'un patient
 * avec lequel il a un rendez-vous non annule. Secretaires et administrateurs : aucun acces.
 */
class DossierVoter extends Voter
{
    public const VIEW = 'DOSSIER_VIEW';
    public const EDIT = 'DOSSIER_EDIT';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::EDIT], true) && $subject instanceof DossierMedical;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof Utilisateur) {
            return false;
        }
        if ($user instanceof Patient) {
            return self::VIEW === $attribute && $subject->getPatient()?->getId() === $user->getId();
        }
        if ($user instanceof Medecin) {
            foreach ($subject->getPatient()?->getRendezVous() ?? [] as $rdv) {
                if ($rdv->getMedecin()?->getId() === $user->getId() && RendezVous::ANNULE !== $rdv->getStatut()) {
                    return true;
                }
            }
        }

        return false;
    }
}
