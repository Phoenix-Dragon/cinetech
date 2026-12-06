<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Repository\MovieRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class MovieControllerTest extends WebTestCase
{
    public function testCatalogueIsSuccessful(): void
    {
        $client = static::createClient();
        $client->request('GET', '/catalogue');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Catalogue');
    }

    public function testExistingMovieShowsItsTitle(): void
    {
        $client = static::createClient();
        $movie = static::getContainer()->get(MovieRepository::class)->findOneBy([]);

        $client->request('GET', '/catalogue/' . $movie->getId());

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', $movie->getTitre());
    }

    public function testUnknownMovieReturns404(): void
    {
        $client = static::createClient();
        $client->request('GET', '/catalogue/999999');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testDeleteWithGetReturns405(): void
    {
        $client = static::createClient();
        $movie = static::getContainer()->get(MovieRepository::class)->findOneBy([]);

        $client->request('GET', '/catalogue/' . $movie->getId() . '/supprimer');

        $this->assertResponseStatusCodeSame(405);
    }

    public function testAnonymousIsRedirectedToLoginOnNewMovie(): void
    {
        $client = static::createClient();
        $client->request('GET', '/catalogue/nouveau');

        $this->assertResponseRedirects('/login');
    }

    public function testSimpleUserGets403OnNewMovie(): void
    {
        $client = static::createClient();
        $user = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'user@cinetech.fr']);
        $client->loginUser($user);

        $client->request('GET', '/catalogue/nouveau');

        $this->assertResponseStatusCodeSame(403);
    }

    public function testInvalidMovieSubmissionReturns422(): void
    {
        $client = static::createClient();
        $admin = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'admin@cinetech.fr']);
        $client->loginUser($admin);

        $client->request('GET', '/catalogue/nouveau');
        $client->submitForm('Ajouter', [
            'movie[titre]' => '',
            'movie[notePresse]' => '12',
        ]);

        $this->assertResponseStatusCodeSame(422);
    }

    public function testReviewCommentIsEscapedAgainstXss(): void
    {
        $client = static::createClient();
        $user = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'user@cinetech.fr']);
        $movie = static::getContainer()->get(MovieRepository::class)->findOneBy([]);
        $client->loginUser($user);

        $client->request('GET', '/catalogue/' . $movie->getId());
        $client->submitForm('Publier mon avis', [
            'review[rating]' => '5',
            'review[comment]' => '<script>alert("xss")</script>',
        ]);
        $client->followRedirect();

        $html = $client->getResponse()->getContent();
        $this->assertStringNotContainsString('<script>alert("xss")</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }
}
