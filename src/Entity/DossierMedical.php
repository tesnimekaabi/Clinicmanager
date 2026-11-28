<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** Les champs "Chiffre(s)" sont chiffres en base (XSalsa20-Poly1305) par le type Doctrine encrypted_text. */
#[ORM\Entity]
#[ORM\Table(name: 'dossier_medical')]
class DossierMedical
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'id')]
    private ?int $identifiant = null;

    #[ORM\OneToOne(inversedBy: 'dossier')]
    #[ORM\JoinColumn(nullable: false, unique: true)]
    private ?Patient $patient = null;

    #[ORM\Column(length: 5, nullable: true)]
    #[Assert\Choice(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'])]
    private ?string $groupeSanguin = null;

    #[ORM\Column(type: 'encrypted_text', nullable: true)]
    #[Assert\Length(max: 5000)]
    private ?string $allergiesChiffrees = null;

    #[ORM\Column(type: 'encrypted_text', nullable: true)]
    #[Assert\Length(max: 5000)]
    private ?string $antecedentsChiffres = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dateCreation;

    /** @var Collection<int, Consultation> */
    #[ORM\OneToMany(mappedBy: 'dossier', targetEntity: Consultation::class)]
    #[ORM\OrderBy(['date' => 'DESC'])]
    private Collection $consultations;

    public function __construct()
    {
        $this->dateCreation = new \DateTimeImmutable();
        $this->consultations = new ArrayCollection();
    }

    public function getId(): ?int { return $this->identifiant; }
    public function getPatient(): ?Patient { return $this->patient; }
    public function setPatient(Patient $p): static { $this->patient = $p; return $this; }
    public function getGroupeSanguin(): ?string { return $this->groupeSanguin; }
    public function setGroupeSanguin(?string $g): static { $this->groupeSanguin = $g; return $this; }
    public function getAllergiesChiffrees(): ?string { return $this->allergiesChiffrees; }
    public function setAllergiesChiffrees(?string $a): static { $this->allergiesChiffrees = $a; return $this; }
    public function getAntecedentsChiffres(): ?string { return $this->antecedentsChiffres; }
    public function setAntecedentsChiffres(?string $a): static { $this->antecedentsChiffres = $a; return $this; }
    public function getDateCreation(): \DateTimeImmutable { return $this->dateCreation; }
    public function getConsultations(): Collection { return $this->consultations; }
}
