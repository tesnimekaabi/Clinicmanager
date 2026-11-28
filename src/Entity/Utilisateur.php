<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'utilisateur')]
#[ORM\InheritanceType('SINGLE_TABLE')]
#[ORM\DiscriminatorColumn(name: 'type', type: 'string', length: 20)]
#[ORM\DiscriminatorMap(['patient' => Patient::class, 'medecin' => Medecin::class, 'secretaire' => Secretaire::class, 'admin' => Administrateur::class])]
#[UniqueEntity(fields: ['courriel'], message: 'Ce courriel est déjà utilisé.')]
abstract class Utilisateur implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(name: 'id')]
    private ?int $identifiant = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank, Assert\Length(max: 100)]
    private string $prenom = '';

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank, Assert\Length(max: 100)]
    private string $nom = '';

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank, Assert\Email, Assert\Length(max: 180)]
    private string $courriel = '';

    #[ORM\Column]
    private string $empreinteMotDePasse = '';

    /** @var string[] */
    #[ORM\Column(type: Types::JSON)]
    private array $roles = [];

    #[ORM\Column]
    private bool $estActif = true;

    /** Secret TOTP (chiffre en base) - reserve a l'extension MFA. */
    #[ORM\Column(type: 'encrypted_text', nullable: true)]
    private ?string $secretMFA = null;

    #[ORM\Column]
    private int $tentativesEchouees = 0;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $derniereConnexion = null;

    public function getId(): ?int { return $this->identifiant; }
    public function getPrenom(): string { return $this->prenom; }
    public function setPrenom(?string $v): static { $this->prenom = (string) $v; return $this; }
    public function getNom(): string { return $this->nom; }
    public function setNom(?string $v): static { $this->nom = (string) $v; return $this; }
    public function getNomComplet(): string { return $this->prenom.' '.$this->nom; }
    public function getCourriel(): string { return $this->courriel; }
    public function setCourriel(?string $v): static { $this->courriel = mb_strtolower(trim((string) $v)); return $this; }
    public function getUserIdentifier(): string { return $this->courriel; }
    public function getPassword(): string { return $this->empreinteMotDePasse; }
    public function setEmpreinteMotDePasse(string $hash): static { $this->empreinteMotDePasse = $hash; return $this; }
    public function setRoles(array $roles): static { $this->roles = array_values(array_unique($roles)); return $this; }
    public function getRoles(): array { return array_values(array_unique([...$this->roles, 'ROLE_USER'])); }
    public function hasRole(string $role): bool { return in_array($role, $this->getRoles(), true); }
    public function isActif(): bool { return $this->estActif; }
    public function setEstActif(bool $v): static { $this->estActif = $v; return $this; }
    public function getSecretMFA(): ?string { return $this->secretMFA; }
    public function setSecretMFA(?string $v): static { $this->secretMFA = $v; return $this; }
    public function getTentativesEchouees(): int { return $this->tentativesEchouees; }
    public function setTentativesEchouees(int $n): static { $this->tentativesEchouees = $n; return $this; }
    public function getDerniereConnexion(): ?\DateTimeImmutable { return $this->derniereConnexion; }
    public function setDerniereConnexion(?\DateTimeImmutable $d): static { $this->derniereConnexion = $d; return $this; }
    public function eraseCredentials(): void {}

    public function authenticate(string $motDePasse, UserPasswordHasherInterface $hasher): bool
    {
        return $this->estActif && $hasher->isPasswordValid($this, $motDePasse);
    }
}
