<?php

namespace App\Controller;

use App\Entity\Movie;
use App\Entity\User;
use App\Entity\WatchlistItem;
use App\Form\WatchlistItemType;
use App\Repository\WatchlistItemRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class WatchlistController extends AbstractController
{
    #[Route('/ma-watchlist', name: 'app_watchlist_index', methods: ['GET'])]
    public function index(Request $request, WatchlistItemRepository $repository): Response
    {
        $status = $request->query->getString('statut') ?: null;

        return $this->render('watchlist/index.html.twig', [
            'items' => $repository->findByUserWithMovie($this->getCurrentUser(), $status),
            'status' => $status,
        ]);
    }

    #[Route('/watchlist/film/{id}', name: 'app_watchlist_toggle', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function toggle(Movie $movie, Request $request, WatchlistItemRepository $repository, EntityManagerInterface $em): JsonResponse
    {
        if (!$this->isCsrfTokenValid('watchlist' . $movie->getId(), $request->headers->get('X-CSRF-Token'))) {
            return $this->json(['error' => 'Jeton CSRF invalide'], Response::HTTP_FORBIDDEN);
        }

        $user = $this->getCurrentUser();
        $item = $repository->findOneBy(['user' => $user, 'movie' => $movie]);

        if ($item !== null) {
            $em->remove($item);
            $inWatchlist = false;
        } else {
            $item = (new WatchlistItem())
                ->setUser($user)
                ->setMovie($movie);
            $em->persist($item);
            $inWatchlist = true;
        }

        $em->flush();

        return $this->json(['inWatchlist' => $inWatchlist]);
    }

    #[Route('/watchlist/{id}/statut', name: 'app_watchlist_status', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function switchStatus(WatchlistItem $item, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $this->denyUnlessOwner($item);

        if (!$this->isCsrfTokenValid('watchlist_status' . $item->getId(), $request->headers->get('X-CSRF-Token'))) {
            return $this->json(['error' => 'Jeton CSRF invalide'], Response::HTTP_FORBIDDEN);
        }

        $item->toggleStatus();
        $em->flush();

        return $this->json([
            'status' => $item->getStatus(),
            'label' => $item->getStatusLabel(),
        ]);
    }

    #[Route('/watchlist/{id}/modifier', name: 'app_watchlist_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(WatchlistItem $item, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyUnlessOwner($item);

        $form = $this->createForm(WatchlistItemType::class, $item);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Votre watchlist a été mise à jour.');

            return $this->redirectToRoute('app_watchlist_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('watchlist/edit.html.twig', [
            'form' => $form,
            'item' => $item,
        ]);
    }

    #[Route('/watchlist/{id}/retirer', name: 'app_watchlist_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(WatchlistItem $item, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyUnlessOwner($item);

        if ($this->isCsrfTokenValid('delete_watchlist' . $item->getId(), $request->getPayload()->getString('_token'))) {
            $em->remove($item);
            $em->flush();
            $this->addFlash('warning', 'Film retiré de votre watchlist.');
        }

        return $this->redirectToRoute('app_watchlist_index', [], Response::HTTP_SEE_OTHER);
    }

    private function getCurrentUser(): User
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }

    private function denyUnlessOwner(WatchlistItem $item): void
    {
        if ($item->getUser()?->getId() !== $this->getCurrentUser()->getId()) {
            throw $this->createAccessDeniedException('Cet élément de watchlist ne vous appartient pas.');
        }
    }
}
