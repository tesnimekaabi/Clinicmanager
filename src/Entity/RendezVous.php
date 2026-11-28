<?php

namespace App\Entity;

use App\Repository\RendezVousRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: RendezVousRepository::class)]
#[ORM\Index(columns: ['date_heure_debut'])]
class RendezVous
{
    public const PLANIFIE = 'planifie';
    public const CONFIRME = 'confirme';
    public const ANNULE = 'annule';
    public const TERMINE = 'termine';
    public const DUREE_MINUTES = 30;

    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'id')]
    private ?int $identifiant = null;

    #[ORM\ManyToOne(inversedBy: 'rendezVous')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Patient $patient = null;

    #[ORM\ManyToOne(inversedBy: 'rendezVous')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Choisissez un médecin.')]
    private ?Medecin $medecin = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Assert\NotNull, Assert\GreaterThan('now', message: 'Le rendez-vous doit être dans le futur.')]
    private ?\DateTimeImmutable $dateHeureDebut = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $dateHeureFin = null;

    #[ORM\Column(length: 20)]
    private string $statut = self::PLANIFIE;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank, Assert\Length(max: 255)]
    private string $motif = '';

    #[ORM\OneToOne(mappedBy: 'rendezVous')]
    private ?Consultation $consultation = null;

    #[ORM\OneToOne(mappedBy: 'rendezVous')]
    private ?Facture $facture = null;

    public function getId(): ?int { return $this->identifiant; }
    public function getPatient(): ?Patient { return $this->patient; }
    public function setPatient(?Patient $p): static { $this->patient = $p; return $this; }
    public function getMedecin(): ?Medecin { return $this->medecin; }
    public function setMedecin(?Medecin $m): static { $this->medecin = $m; return $this; }
    public function getDateHeureDebut(): ?\DateTimeImmutable { return $this->dateHeureDebut; }
    public function setDateHeureDebut(?\DateTimeImmutable $d): static
    {
        $this->dateHeureDebut = $d;
        $this->dateHeureFin = $d?->modify('+'.self::DUREE_MINUTES.' minutes');
        return $this;
    }
    public function getDateHeureFin(): ?\DateTimeImmutable { return $this->dateHeureFin; }
    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $s): static { $this->statut = $s; return $this; }
    public function getMotif(): string { return $this->motif; }
    public function setMotif(?string $m): static { $this->motif = (string) $m; return $this; }
    public function getConsultation(): ?Consultation { return $this->consultation; }
    public function getFacture(): ?Facture { return $this->facture; }
    public function confirm(): void { $this->statut = self::CONFIRME; }
    public function cancel(): void { $this->statut = self::ANNULE; }
    public function terminer(): void { $this->statut = self::TERMINE; }
}
