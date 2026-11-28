<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Specialite
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'id')]
    private ?int $identifiant = null;

    #[ORM\Column(length: 100, unique: true)]
    private string $nom = '';

    /** @var Collection<int, Medecin> */
    #[ORM\OneToMany(mappedBy: 'specialite', targetEntity: Medecin::class)]
    private Collection $medecins;

    public function __construct(string $nom = '') { $this->nom = $nom; $this->medecins = new ArrayCollection(); }
    public function getId(): ?int { return $this->identifiant; }
    public function getNom(): string { return $this->nom; }
    public function setNom(string $n): static { $this->nom = $n; return $this; }
    public function getMedecins(): Collection { return $this->medecins; }
}
