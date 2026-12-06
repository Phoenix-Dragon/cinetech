<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class LegacyReportControllerTest extends WebTestCase
{
    public function testReportPageIsSuccessfulAndCorrect(): void
    {
        $client = static::createClient();

        $client->request('GET', '/legacy/rapport');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Rapport Legacy');
        $this->assertAnySelectorTextContains('li', "[STANDARD] Anatomie d'une chute");
        $this->assertAnySelectorTextContains('li', 'Parasite — Moyenne : 4.5/5');
        $this->assertAnySelectorTextContains('li', 'Senior (65 ans, non membre) : 9 €');
        $this->assertAnySelectorTextContains('li', 'Étudiant membre (16 ans, abonné) : 7.2 €');
    }
}
