<?php

namespace App;

use App\Doctrine\EncryptedTextType;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    public function boot(): void
    {
        parent::boot();
        // La cle de chiffrement vient de l'environnement, jamais du code source.
        $key = $_SERVER['APP_DATA_KEY'] ?? $_ENV['APP_DATA_KEY'] ?? getenv('APP_DATA_KEY');
        if (!is_string($key) || '' === $key) {
            throw new \RuntimeException('APP_DATA_KEY est obligatoire.');
        }
        EncryptedTextType::setKey($key);
    }
}
