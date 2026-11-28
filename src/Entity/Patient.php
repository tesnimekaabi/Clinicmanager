<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Patient extends Utilisateur
{
    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    #[Assert\LessThan('today')]
    private ?\DateTimeImmutable $dateNaissance = null;

    #[ORM\Column(length: 30, nullable: true)]
    #[Assert\Regex('/^\+?[0-9 ]{6,20}$/', message: 'Numéro de téléphone invalide.')]
    private ?string $telephone = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\Length(max: 50)]
    private ?string $numeroAssurance = null;

    #[ORM\OneToOne(mappedBy: 'patient', cascade: ['persist', 'remove'])]
    private ?DossierMedical $dossier = null;

    /** @var Collection<int, RendezVous> */
    #[ORM\OneToMany(mappedBy: 'patient', targetEntity: RendezVous::class)]
    private Collection $rendezVous;

    public function __construct()
    {
        $this->rendezVous = new ArrayCollection();
        $this->setRoles(['ROLE_PATIENT']);
    }

    public function getDateNaissance(): ?\DateTimeImmutable { return $this->dateNaissance; }
    public function setDateNaissance(?\DateTimeImmutable $d): static { $this->dateNaissance = $d; return $this; }
    public function getTelephone(): ?string { return $this->telephone; }
    public function setTelephone(?string $t): static { $this->telephone = $t; return $this; }
    public function getNumeroAssurance(): ?string { return $this->numeroAssurance; }
    public function setNumeroAssurance(?string $n): static { $this->numeroAssurance = $n; return $this; }
    public function getDossier(): ?DossierMedical { return $this->dossier; }
    public function setDossier(DossierMedical $d): static { $this->dossier = $d; $d->setPatient($this); return $this; }
    /** @return Collection<int, RendezVous> */
    public function getRendezVous(): Collection { return $this->rendezVous; }
}
