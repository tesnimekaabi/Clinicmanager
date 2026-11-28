<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Ordonnance
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'id')]
    private ?int $identifiant = null;

    #[ORM\ManyToOne(inversedBy: 'ordonnances')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Consultation $consultation = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank, Assert\Length(max: 150)]
    private string $medicament = '';

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank, Assert\Length(max: 255)]
    private string $posologie = '';

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank, Assert\Length(max: 100)]
    private string $duree = '';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dateEmission;

    public function __construct() { $this->dateEmission = new \DateTimeImmutable(); }
    public function getId(): ?int { return $this->identifiant; }
    public function getConsultation(): ?Consultation { return $this->consultation; }
    public function setConsultation(?Consultation $c): static { $this->consultation = $c; return $this; }
    public function getMedicament(): string { return $this->medicament; }
    public function setMedicament(?string $m): static { $this->medicament = (string) $m; return $this; }
    public function getPosologie(): string { return $this->posologie; }
    public function setPosologie(?string $p): static { $this->posologie = (string) $p; return $this; }
    public function getDuree(): string { return $this->duree; }
    public function setDuree(?string $d): static { $this->duree = (string) $d; return $this; }
    public function getDateEmission(): \DateTimeImmutable { return $this->dateEmission; }
}
