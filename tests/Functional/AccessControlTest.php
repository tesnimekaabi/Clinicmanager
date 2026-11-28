<?php

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class AccessControlTest extends WebTestCase
{
    /** @dataProvider routesProtegees */
    public function testAnonymeRedirigeVersLogin(string $url): void
    {
        $client = static::createClient();
        $client->request('GET', $url);
        $this->assertResponseRedirects('/login');
    }

    public static function routesProtegees(): iterable
    {
        foreach (['/', '/patients', '/rendez-vous', '/dossiers/1', '/consultations/1', '/factures', '/admin/utilisateurs', '/admin/audit'] as $u) {
            yield $u => [$u];
        }
    }

    public function testPageLoginCsrfEtEntetes(): void
    {
        $client = static::createClient();
        $client->request('GET', '/login');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('input[name="_csrf_token"]');
        $this->assertResponseHeaderSame('X-Content-Type-Options', 'nosniff');
        $this->assertResponseHeaderSame('X-Frame-Options', 'DENY');
    }
}
