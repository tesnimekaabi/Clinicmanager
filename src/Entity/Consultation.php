<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Consultation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'id')]
    private ?int $identifiant = null;

    #[ORM\ManyToOne(inversedBy: 'consultations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?DossierMedical $dossier = null;

    #[ORM\ManyToOne(inversedBy: 'consultations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Medecin $medecin = null;

    #[ORM\OneToOne(inversedBy: 'consultation')]
    #[ORM\JoinColumn(unique: true)]
    private ?RendezVous $rendezVous = null;

    #[ORM\Column(name: 'date_consultation', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $date;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dateModification = null;

    #[ORM\Column(type: 'encrypted_text')]
    #[Assert\NotBlank, Assert\Length(max: 10000)]
    private string $diagnosticChiffre = '';

    #[ORM\Column(type: 'encrypted_text', nullable: true)]
    #[Assert\Length(max: 10000)]
    private ?string $notesChiffrees = null;

    /** @var Collection<int, Ordonnance> */
    #[ORM\OneToMany(mappedBy: 'consultation', targetEntity: Ordonnance::class)]
    private Collection $ordonnances;

    public function __construct()
    {
        $this->date = new \DateTimeImmutable();
        $this->ordonnances = new ArrayCollection();
    }

    public function getId(): ?int { return $this->identifiant; }
    public function getDossier(): ?DossierMedical { return $this->dossier; }
    public function setDossier(?DossierMedical $d): static { $this->dossier = $d; return $this; }
    public function getMedecin(): ?Medecin { return $this->medecin; }
    public function setMedecin(?Medecin $m): static { $this->medecin = $m; return $this; }
    public function getRendezVous(): ?RendezVous { return $this->rendezVous; }
    public function setRendezVous(?RendezVous $r): static { $this->rendezVous = $r; return $this; }
    public function getDate(): \DateTimeImmutable { return $this->date; }
    public function getDateModification(): ?\DateTimeImmutable { return $this->dateModification; }
    public function touch(): static { $this->dateModification = new \DateTimeImmutable(); return $this; }
    public function getDiagnosticChiffre(): string { return $this->diagnosticChiffre; }
    public function setDiagnosticChiffre(?string $d): static { $this->diagnosticChiffre = (string) $d; return $this; }
    public function getNotesChiffrees(): ?string { return $this->notesChiffrees; }
    public function setNotesChiffrees(?string $n): static { $this->notesChiffrees = $n; return $this; }
    public function getOrdonnances(): Collection { return $this->ordonnances; }
}
