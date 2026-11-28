<?php

namespace App\Entity;

use App\Repository\JournalAuditRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/** Entree de journal en ecriture seule : aucun setter public apres creation. */
#[ORM\Entity(repositoryClass: JournalAuditRepository::class)]
#[ORM\Table(name: 'journal_audit')]
#[ORM\Index(columns: ['action', 'date_creation'])]
class JournalAudit
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'id')]
    private ?int $identifiant = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Utilisateur $utilisateur;

    #[ORM\Column(length: 60)]
    private string $action;

    #[ORM\Column(length: 60, nullable: true)]
    private ?string $typeEntite;

    #[ORM\Column(nullable: true)]
    private ?int $identifiantEntite;

    #[ORM\Column(length: 45, nullable: true)]
    private ?string $adresseIP;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $details;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dateCreation;

    public function __construct(string $action, ?Utilisateur $utilisateur, ?string $typeEntite, ?int $identifiantEntite, ?string $adresseIP, ?string $details)
    {
        $this->action = $action;
        $this->utilisateur = $utilisateur;
        $this->typeEntite = $typeEntite;
        $this->identifiantEntite = $identifiantEntite;
        $this->adresseIP = $adresseIP;
        $this->details = null === $details ? null : mb_substr($details, 0, 255);
        $this->dateCreation = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->identifiant; }
    public function getUtilisateur(): ?Utilisateur { return $this->utilisateur; }
    public function getAction(): string { return $this->action; }
    public function getTypeEntite(): ?string { return $this->typeEntite; }
    public function getIdentifiantEntite(): ?int { return $this->identifiantEntite; }
    public function getAdresseIP(): ?string { return $this->adresseIP; }
    public function getDetails(): ?string { return $this->details; }
    public function getDateCreation(): \DateTimeImmutable { return $this->dateCreation; }
    public function isAlerte(): bool { return str_starts_with($this->action, 'ALERTE_'); }
}
