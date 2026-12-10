<?php

namespace App\Controller;

use App\Entity\Podcast;
use App\Repository\PodcastRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/podcast')]
final class PodcastController extends AbstractController
{
    #[Route(name: 'app_podcast_index', methods: ['GET'])]
    public function index(PodcastRepository $podcastRepository): Response
    {
        return $this->render('podcast/index.html.twig', [
            // podcasts publiés, du plus récent au plus ancien
            'podcasts' => $podcastRepository->findBy(['statut' => Podcast::STATUT_PUBLISHED], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/{id}', name: 'app_podcast_show', methods: ['GET'])]
    public function show(Podcast $podcast): Response
    {
        if ($podcast->getStatut() !== Podcast::STATUT_PUBLISHED) {
            return $this->redirectToRoute('app_podcast_index');
        }

        return $this->render('podcast/show.html.twig', [
            'podcast' => $podcast,
        ]);
    }
}
