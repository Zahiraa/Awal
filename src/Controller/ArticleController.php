<?php

namespace App\Controller;

use App\Entity\Article;
use App\Form\ArticleForm;
use App\Repository\ArticleRepository;
use App\Repository\AuthorRepository;
use App\Service\AuthorWorks;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/articles')]
final class ArticleController extends AbstractController
{
    #[Route(name: 'article_index', methods: ['GET'])]
    public function index(Request $request,ArticleRepository $articleRepository,PaginatorInterface $paginator): Response
    {
        $queryBuilder = $articleRepository->findPublishedArticles();
        $articles  = $paginator->paginate(
            $queryBuilder->getQuery(),
            $request->query->getInt('page', 1),
            6
        );
        return $this->render('article/index.html.twig', [
            'articles' => $articles,
        ]);
    }


    #[Route('/{id}', name: 'article_show', methods: ['GET'])]
    public function show(int $id,ArticleRepository $articleRepository): Response
    {
        $article = $articleRepository->find($id);
        if (!$article || $article->getStatut() !== Article::STATUT_PUBLISHED) {
            return $this->redirectToRoute('article_index');
        }
        return $this->render('article/show.html.twig', [
            'article' => $article,
        ]);

    }

    // findPublishedArticlesByAuthor
    #[Route('/author/{id}', name: 'article_author', methods: ['GET'])]
    // Page d'une autrice : profil et liste de ses textes (même gabarit que /author/{id})
    public function showByAuthor(int $id, AuthorRepository $authorRepository, AuthorWorks $works): Response
    {
        $author = $authorRepository->find($id);
        if (!$author) {
            return $this->redirectToRoute('home');
        }

        return $this->render('author/showFront.html.twig', [
            'author' => $author,
            'works' => $works->of($author),
        ]);
    }
    

}
