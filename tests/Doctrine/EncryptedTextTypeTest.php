<?php

namespace App\Tests\Doctrine;

use App\Doctrine\EncryptedTextType;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use PHPUnit\Framework\TestCase;

class EncryptedTextTypeTest extends TestCase
{
    protected function setUp(): void
    {
        EncryptedTextType::setKey(base64_encode(random_bytes(32)));
    }

    public function testChiffrementAllerRetour(): void
    {
        $type = new EncryptedTextType();
        $platform = $this->createMock(AbstractPlatform::class);
        $stocke = $type->convertToDatabaseValue('Diagnostic : hypertension', $platform);

        $this->assertStringNotContainsString('hypertension', (string) $stocke);
        $this->assertStringNotContainsString('hypertension', (string) base64_decode((string) $stocke));
        $this->assertSame('Diagnostic : hypertension', $type->convertToPHPValue($stocke, $platform));
        $this->assertNotSame($stocke, $type->convertToDatabaseValue('Diagnostic : hypertension', $platform), 'nonce aleatoire');
    }

    public function testDonneeAlTereeRejetee(): void
    {
        $type = new EncryptedTextType();
        $platform = $this->createMock(AbstractPlatform::class);
        $raw = base64_decode($type->convertToDatabaseValue('secret', $platform));
        $raw[strlen($raw) - 1] = $raw[strlen($raw) - 1] ^ "\x01";

        $this->expectException(\RuntimeException::class);
        $type->convertToPHPValue(base64_encode($raw), $platform);
    }
}
