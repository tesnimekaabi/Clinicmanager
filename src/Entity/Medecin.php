<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Medecin extends Utilisateur
{
    #[ORM\Column(length: 50, nullable: true)]
    private ?string $numeroLicence = null;

    #[ORM\ManyToOne(inversedBy: 'medecins')]
    private ?Specialite $specialite = null;

    /** @var Collection<int, RendezVous> */
    #[ORM\OneToMany(mappedBy: 'medecin', targetEntity: RendezVous::class)]
    private Collection $rendezVous;

    /** @var Collection<int, Consultation> */
    #[ORM\OneToMany(mappedBy: 'medecin', targetEntity: Consultation::class)]
    private Collection $consultations;

    public function __construct()
    {
        $this->rendezVous = new ArrayCollection();
        $this->consultations = new ArrayCollection();
        $this->setRoles(['ROLE_MEDECIN']);
    }

    public function getNumeroLicence(): ?string { return $this->numeroLicence; }
    public function setNumeroLicence(?string $n): static { $this->numeroLicence = $n; return $this; }
    public function getSpecialite(): ?Specialite { return $this->specialite; }
    public function setSpecialite(?Specialite $s): static { $this->specialite = $s; return $this; }
    public function getRendezVous(): Collection { return $this->rendezVous; }
    public function getConsultations(): Collection { return $this->consultations; }
}
