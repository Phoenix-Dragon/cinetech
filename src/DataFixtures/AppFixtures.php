<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Movie;
use App\Entity\User;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use App\Entity\WatchlistItem;

class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $hasher,
    ) {}

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');
        $admin = new User();
        $admin->setEmail('admin@cinetech.fr')
            ->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->hasher->hashPassword($admin, 'admin123'));
        $manager->persist($admin);

        $user = new User();
        $user->setEmail('user@cinetech.fr');
        $user->setPassword($this->hasher->hashPassword($user, 'user123'));
        $manager->persist($user);

        $categories = [];
        foreach (['Science-Fiction', 'Action', 'Thriller', 'Comédie', 'Drame'] as $name) {
            $category = new Category();
            $category->setName($name);
            $manager->persist($category);
            $categories[] = $category;
        }

        $movies = [];
        for ($i = 0; $i < 30; $i++) {
            $movie = new Movie();
            $movie->setTitre(ucfirst($faker->words(3, true)))
                ->setSynopsis($faker->paragraphs(2, true))
                ->setNotePresse($faker->randomFloat(1, 0, 5))
                ->setDuree($faker->numberBetween(80, 180))
                ->setAffiche('https://picsum.photos/seed/cinetech' . $i . '/400/600')
                ->setDateSortie($faker->dateTimeBetween('-30 years', 'now'))
                ->setCategory($faker->randomElement($categories));
            $manager->persist($movie);
            $movies[] = $movie;
        }
        foreach (array_slice($movies, 0, 5) as $index => $movie) {
            $item = (new WatchlistItem())
                ->setUser($user)
                ->setMovie($movie)
                ->setStatus($index % 2 === 0 ? WatchlistItem::STATUS_TO_WATCH : WatchlistItem::STATUS_SEEN);
            $manager->persist($item);
        }

        $manager->persist(
            (new WatchlistItem())->setUser($admin)->setMovie($movies[10])->setNote('Watchlist privée de l\'admin')
        );
        $manager->flush();
    }
}
