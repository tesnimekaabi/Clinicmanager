<?php

namespace App\Doctrine;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\TextType;

/**
 * Chiffrement transparent des champs sensibles (diagnostics, allergies, secrets MFA...).
 * libsodium secretbox (XSalsa20-Poly1305) : confidentialite + integrite, nonce aleatoire par valeur.
 * Stockage : base64(nonce || chiffre).
 */
final class EncryptedTextType extends TextType
{
    private static string $key = '';

    public static function setKey(string $base64Key): void
    {
        $key = base64_decode($base64Key, true);
        if (false === $key || SODIUM_CRYPTO_SECRETBOX_KEYBYTES !== strlen($key)) {
            throw new \RuntimeException('APP_DATA_KEY doit etre une cle de 32 octets encodee en base64.');
        }
        self::$key = $key;
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if (null === $value) {
            return null;
        }
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        return base64_encode($nonce.sodium_crypto_secretbox((string) $value, $nonce, self::$key));
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if (null === $value) {
            return null;
        }
        $raw = base64_decode((string) $value, true);
        if (false === $raw || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            throw new \RuntimeException('Donnee chiffree invalide.');
        }
        $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $nonce, self::$key);
        if (false === $plain) {
            throw new \RuntimeException('Dechiffrement impossible (cle incorrecte ou donnee alteree).');
        }

        return $plain;
    }
}
