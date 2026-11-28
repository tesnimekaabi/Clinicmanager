<?php

namespace App\Tests\Security;

use App\Entity\Administrateur;
use App\Entity\DossierMedical;
use App\Entity\Medecin;
use App\Entity\Patient;
use App\Entity\RendezVous;
use App\Entity\Secretaire;
use App\Entity\Utilisateur;
use App\Security\DossierVoter;
use App\Security\RendezVousVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

class VoterTest extends TestCase
{
    private function withId(Utilisateur $u, int $id): Utilisateur
    {
        (new \ReflectionProperty(Utilisateur::class, 'identifiant'))->setValue($u, $id);

        return $u;
    }

    private function vote(object $voter, Utilisateur $u, object $subject, string $attr): int
    {
        return $voter->vote(new UsernamePasswordToken($u, 'main', $u->getRoles()), $subject, [$attr]);
    }

    private function scenario(): array
    {
        $alice = $this->withId((new Patient())->setCourriel('a@x.test'), 1);
        $bob = $this->withId((new Patient())->setCourriel('b@x.test'), 2);
        $alice->setDossier($dossierA = new DossierMedical());
        $bob->setDossier($dossierB = new DossierMedical());
        $docteur = $this->withId(new Medecin(), 10);
        $autreDocteur = $this->withId(new Medecin(), 11);
        $rdv = (new RendezVous())->setPatient($alice)->setMedecin($docteur);
        (function () use ($rdv) { $this->rendezVous->add($rdv); })->call($alice);

        return compact('alice', 'bob', 'dossierA', 'dossierB', 'docteur', 'autreDocteur', 'rdv');
    }

    public function testPatientVoitSeulementSonDossier(): void
    {
        ['alice' => $alice, 'dossierA' => $a, 'dossierB' => $b] = $this->scenario();
        $voter = new DossierVoter();
        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($voter, $alice, $a, DossierVoter::VIEW));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote($voter, $alice, $b, DossierVoter::VIEW));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote($voter, $alice, $a, DossierVoter::EDIT));
    }

    public function testMedecinAccedeSeulementAuxPatientsAvecRdv(): void
    {
        ['dossierA' => $a, 'dossierB' => $b, 'docteur' => $d, 'autreDocteur' => $autre] = $this->scenario();
        $voter = new DossierVoter();
        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($voter, $d, $a, DossierVoter::EDIT));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote($voter, $d, $b, DossierVoter::VIEW));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote($voter, $autre, $a, DossierVoter::VIEW));
    }

    public function testSecretaireEtAdminSansAccesMedical(): void
    {
        ['dossierA' => $a] = $this->scenario();
        $voter = new DossierVoter();
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote($voter, new Secretaire(), $a, DossierVoter::VIEW));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote($voter, new Administrateur(), $a, DossierVoter::VIEW));
    }

    public function testRendezVousAnnulationEtConsultation(): void
    {
        ['alice' => $alice, 'bob' => $bob, 'docteur' => $d, 'autreDocteur' => $autre, 'rdv' => $rdv] = $this->scenario();
        $voter = new RendezVousVoter();
        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($voter, $alice, $rdv, RendezVousVoter::CANCEL));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote($voter, $bob, $rdv, RendezVousVoter::CANCEL));
        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($voter, $d, $rdv, RendezVousVoter::CONSULT));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote($voter, $autre, $rdv, RendezVousVoter::CONSULT));
        $rdv->cancel();
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote($voter, $alice, $rdv, RendezVousVoter::CANCEL));
    }
}
