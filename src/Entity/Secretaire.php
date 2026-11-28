<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Secretaire extends Utilisateur
{
    public function __construct() { $this->setRoles(['ROLE_SECRETAIRE']); }
}
