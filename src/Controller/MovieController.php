<?php

namespace App\Controller;

use App\Entity\Movie;
use App\Form\MovieType;
use App\Repository\MovieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Review;
use App\Entity\User;
use App\Form\ReviewType;
use App\Repository\ReviewRepository;
use App\Repository\WatchlistItemRepository;

final class MovieController extends AbstractController
{
    #[Route('/catalogue', name: 'app_movie_index', methods: ['GET'])]
    public function index(Request $request, MovieRepository $movieRepository): Response
    {
        $search = $request->query->getString('search');

        return $this->render('movie/index.html.twig', [
            'movies' => $movieRepository->findBySearch($search),
            'search' => $search,
        ]);
    }

    #[Route('/catalogue/{id}', name: 'app_movie_show', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function show(Movie $movie, Request $request, EntityManagerInterface $em, ReviewRepository $reviewRepository, WatchlistItemRepository $watchlistRepository): Response
    {
        $review = new Review();
        $form = $this->createForm(ReviewType::class, $review);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $this->denyAccessUnlessGranted('ROLE_USER');

            if ($form->isValid()) {
                /** @var User $user */
                $user = $this->getUser();

                $review->setMovie($movie)
                    ->setAuthor($user)
                    ->setCreatedAt(new \DateTimeImmutable());

                $em->persist($review);
                $em->flush();

                $this->addFlash('success', 'Merci, votre avis a été publié.');

                return $this->redirectToRoute('app_movie_show', ['id' => $movie->getId()], Response::HTTP_SEE_OTHER);
            }
        }

        return $this->render('movie/show.html.twig', [
            'movie' => $movie,
            'reviews' => $reviewRepository->findByMovieWithAuthor($movie),
            'reviewForm' => $form,
            'watchlistItem' => $this->getUser() instanceof User
                ? $watchlistRepository->findOneBy(['user' => $this->getUser(), 'movie' => $movie])
                : null,
        ]);
    }

    #[IsGranted('ROLE_ADMIN')]
    #[Route('/catalogue/nouveau', name: 'app_movie_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $movie = new Movie();
        $form = $this->createForm(MovieType::class, $movie);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($movie);
            $em->flush();

            $this->addFlash('success', 'Le film a bien été ajouté.');

            return $this->redirectToRoute('app_movie_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('movie/new.html.twig', ['form' => $form]);
    }

    #[IsGranted('ROLE_ADMIN')]
    #[Route('/catalogue/{id}/modifier', name: 'app_movie_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Movie $movie, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(MovieType::class, $movie);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', 'Les modifications ont été enregistrées.');

            return $this->redirectToRoute('app_movie_show', ['id' => $movie->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('movie/edit.html.twig', [
            'form' => $form,
            'movie' => $movie,
        ]);
    }

    #[IsGranted('ROLE_ADMIN')]
    #[Route('/catalogue/{id}/supprimer', name: 'app_movie_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Movie $movie, Request $request, EntityManagerInterface $em): Response
    {
        $token = $request->getPayload()->getString('_token');

        if ($this->isCsrfTokenValid('delete' . $movie->getId(), $token)) {
            $em->remove($movie);
            $em->flush();
            $this->addFlash('warning', 'Le film a été supprimé.');
        }

        return $this->redirectToRoute('app_movie_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/api/catalogue', name: 'api_movie_list', methods: ['GET'])]
    public function apiList(MovieRepository $movieRepository): JsonResponse
    {
        $data = array_map(static fn(Movie $m) => [
            'id' => $m->getId(),
            'titre' => $m->getTitre(),
            'categorie' => $m->getCategory()?->getName(),
            'dateSortie' => $m->getDateSortie()?->format('Y-m-d'),
            'notePresse' => $m->getNotePresse(),
        ], $movieRepository->findAllWithCategory());

        return $this->json($data);
    }
}
