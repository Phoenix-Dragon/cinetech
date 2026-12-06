<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Repository\MovieRepository;
use App\Repository\UserRepository;
use App\Repository\WatchlistItemRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class WatchlistControllerTest extends WebTestCase
{
    public function testAnonymousIsRedirectedToLogin(): void
    {
        $client = static::createClient();
        $client->request('GET', '/ma-watchlist');

        $this->assertResponseRedirects('/login');
    }

    public function testMemberSeesHisWatchlist(): void
    {
        $client = static::createClient();
        $user = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'user@cinetech.fr']);
        $client->loginUser($user);

        $client->request('GET', '/ma-watchlist');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Ma watchlist');
    }

    public function testMemberCannotEditAnotherMembersItem(): void
    {
        $client = static::createClient();
        $container = static::getContainer();
        $users = $container->get(UserRepository::class);
        $admin = $users->findOneBy(['email' => 'admin@cinetech.fr']);
        $user = $users->findOneBy(['email' => 'user@cinetech.fr']);
        $adminItem = $container->get(WatchlistItemRepository::class)->findOneBy(['user' => $admin]);

        $client->loginUser($user);
        $client->request('GET', '/watchlist/' . $adminItem->getId() . '/modifier');

        $this->assertResponseStatusCodeSame(403);
    }

    public function testToggleWithoutCsrfTokenIsRejected(): void
    {
        $client = static::createClient();
        $user = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'user@cinetech.fr']);
        $movie = static::getContainer()->get(MovieRepository::class)->findOneBy([]);
        $client->loginUser($user);

        $client->request('POST', '/watchlist/film/' . $movie->getId());

        $this->assertResponseStatusCodeSame(403);
    }
}
