<?php

namespace App\Controller;

use App\Entity\Author;
use App\Repository\AuthorRepository;
use App\Service\AuthorWorks;
use App\Service\CurrentIssueProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/author')]
final class AuthorController extends AbstractController
{
    // آراء : toutes les autrices qui ont au moins un article publié
    #[Route('/list', name: 'app_author_list_front', methods: ['GET'])]
    public function listFront(AuthorRepository $authorRepository): Response
    {
        return $this->render('author/listFront.html.twig', [
            'authors' => $authorRepository->findWithPublishedArticles(),
        ]);
    }

    // كتاب العدد : autrices du numéro courant (même règle que la home)
    #[Route('/list-contributors', name: 'app_author_list_contributors', methods: ['GET'])]
    public function listContributors(AuthorRepository $authorRepository, CurrentIssueProvider $currentIssue): Response
    {
        $issue = $currentIssue->get();

        return $this->render('author/listContributors.html.twig', [
            'authors' => $issue
                ? $authorRepository->findForIssue($issue->monthStart, $issue->monthEnd(), $currentIssue->now())
                : $authorRepository->findAllContributors(),
            'issue_date' => $issue?->monthStart,
        ]);
    }

    #[Route('/{id}', name: 'app_author_show_front', methods: ['GET'])]
    public function show(Author $author, AuthorWorks $works): Response
    {
        return $this->render('author/showFront.html.twig', [
            'author' => $author,
            'works' => $works->of($author),
        ]);
    }
}
