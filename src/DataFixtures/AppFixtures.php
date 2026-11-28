<?php

namespace App\DataFixtures;

use App\Entity\Administrateur;
use App\Entity\DossierMedical;
use App\Entity\Medecin;
use App\Entity\Patient;
use App\Entity\RendezVous;
use App\Entity\Secretaire;
use App\Entity\Specialite;
use App\Entity\Utilisateur;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** Jeu de donnees de DEMONSTRATION uniquement (mot de passe commun : ChangeMe!2026). */
class AppFixtures extends Fixture
{
    private const PASSWORD = 'ChangeMe!2026';

    public function __construct(private UserPasswordHasherInterface $hasher) {}

    public function load(ObjectManager $om): void
    {
        $generaliste = new Specialite('Médecine générale');
        $cardio = new Specialite('Cardiologie');
        $derma = new Specialite('Dermatologie');
        array_map($om->persist(...), [$generaliste, $cardio, $derma]);

        $admin = $this->user(new Administrateur(), 'Amel', 'Admin', 'admin@clinic.test');
        $secretaire = $this->user(new Secretaire(), 'Sonia', 'Secrétaire', 'secretaire@clinic.test');
        $m1 = $this->user((new Medecin())->setNumeroLicence('MED-0001')->setSpecialite($generaliste), 'Karim', 'Benali', 'medecin1@clinic.test');
        $m2 = $this->user((new Medecin())->setNumeroLicence('MED-0002')->setSpecialite($cardio), 'Leila', 'Trabelsi', 'medecin2@clinic.test');
        $p1 = $this->user((new Patient())->setTelephone('+21620000001')->setNumeroAssurance('ASS-1001'), 'Yassine', 'Gharbi', 'patient1@clinic.test');
        $p2 = $this->user((new Patient())->setTelephone('+21620000002')->setNumeroAssurance('ASS-1002'), 'Nour', 'Hamdi', 'patient2@clinic.test');
        foreach ([$p1, $p2] as $p) {
            $p->setDossier((new DossierMedical())->setGroupeSanguin('O+')->setAllergiesChiffrees('Aucune connue')->setAntecedentsChiffres('RAS'));
        }
        array_map($om->persist(...), [$admin, $secretaire, $m1, $m2, $p1, $p2]);

        $rdv = (new RendezVous())->setPatient($p1)->setMedecin($m1)->setMotif('Contrôle annuel')
            ->setDateHeureDebut(new \DateTimeImmutable('tomorrow 09:00'))->setStatut(RendezVous::CONFIRME);
        $om->persist($rdv);

        $om->flush();
    }

    private function user(Utilisateur $u, string $prenom, string $nom, string $courriel): Utilisateur
    {
        return $u->setPrenom($prenom)->setNom($nom)->setCourriel($courriel)
            ->setEmpreinteMotDePasse($this->hasher->hashPassword($u, self::PASSWORD));
    }
}
