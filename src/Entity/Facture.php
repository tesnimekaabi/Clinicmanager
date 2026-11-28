<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Facture
{
    public const EN_ATTENTE = 'en_attente';
    public const PAYEE = 'payee';

    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'id')]
    private ?int $identifiant = null;

    #[ORM\OneToOne(inversedBy: 'facture')]
    #[ORM\JoinColumn(nullable: false, unique: true)]
    private ?RendezVous $rendezVous = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\NotBlank, Assert\Positive, Assert\LessThan(100000)]
    private string $montant = '0.00';

    #[ORM\Column(length: 20)]
    private string $statut = self::EN_ATTENTE;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dateEmission;

    public function __construct() { $this->dateEmission = new \DateTimeImmutable(); }
    public function getId(): ?int { return $this->identifiant; }
    public function getRendezVous(): ?RendezVous { return $this->rendezVous; }
    public function setRendezVous(RendezVous $r): static { $this->rendezVous = $r; return $this; }
    public function getMontant(): string { return $this->montant; }
    public function setMontant(string|float|int|null $m): static { $this->montant = number_format((float) $m, 2, '.', ''); return $this; }
    public function getStatut(): string { return $this->statut; }
    public function getDateEmission(): \DateTimeImmutable { return $this->dateEmission; }
    public function markAsPaid(): void { $this->statut = self::PAYEE; }
}
