<?php

namespace App\Controller;

use App\Entity\Author;
use App\Form\AuthorType;
use App\Repository\AuthorRepository;
use App\Service\FileUploadService;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/author')]
final class AuthorController extends AbstractController
{
    // Toutes les autrices (آراء)
    #[Route('/list', name: 'app_author_list_front', methods: ['GET'])]
    public function listFront(AuthorRepository $authorRepository): Response
    {
        return $this->render('author/listFront.html.twig', [
            'authors' => $authorRepository->findBy([], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/list-contributors', name: 'app_author_list_contributors', methods: ['GET'])]
    public function listContributors(AuthorRepository $authorRepository): Response
    {
        return $this->render('author/listContributors.html.twig', [
            'authors' => $authorRepository->findAllContributors(),
        ]);
    }

   #[Route('/{id}', name: 'app_author_show_front', methods: ['GET'])]
    public function show(Author $author): Response
    {
        return $this->render('author/showFront.html.twig', [
            'author' => $author,
        ]);
    }

}
