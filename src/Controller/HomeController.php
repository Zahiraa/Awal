<?php

namespace App\Controller;

use App\DTO\ContactDTO;
use App\Form\ContactForm;
use App\Manager\Mailler;
use App\Repository\ArticleRepository;
use App\Repository\AboutRepository;
use App\Repository\ContenuRepository;
use App\Repository\ContenuDiscussionRepository;
use App\Repository\TexteRepository;
use App\Repository\OpinionRepository;
use App\Repository\AuthorRepository;
use App\Repository\PodcastRepository;
use App\Entity\Contenu;
use App\Entity\ContenuDiscussion;
use App\Entity\ContenuNumero;
use App\Entity\Podcast;
use App\Entity\Texte;
use App\Service\CurrentIssueProvider;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Contracts\Translation\TranslatorInterface;

class HomeController extends DefaultController
{
    #[Route('/change-locale/{locale}', name: 'change_locale')]
    public function changeLocale(Request $request, string $locale): RedirectResponse
    {
        $request->getSession()->set('_locale', $locale);

        $referer = $request->headers->get('referer');
        return $this->redirect($referer ?: $this->generateUrl('home', ['_locale' => $locale]));
    }

    /**
     * TODO (admin) : nom de l'artiste de l'œuvre de couverture du hero.
     * À remplacer par un champ d'admin. null = la ligne « لوحة الغلاف » n'est pas affichée.
     */
    private const COVER_ARTIST = null;

    #[Route(path: '/', name: 'home')]
    public function home(CurrentIssueProvider $currentIssue, ContenuRepository $contenuRepository, ContenuDiscussionRepository $contenuDiscussionRepository, TexteRepository $texteRepository, AboutRepository $aboutRepository, AuthorRepository $authorRepository, PodcastRepository $podcastRepository): Response
    {
        $now = $currentIssue->now();

        // Numéro courant = dernier mois publié (et non le mois calendaire) : la home n'est jamais vide.
        $issue = $currentIssue->get();

        $contenu = null;
        $contenuDiscussion = null;
        $textesList = [];
        if ($issue) {
            $contenu = $contenuRepository->findLatestPublishedBetween($issue->monthStart, $issue->monthEnd(), $now);
            $textesList = $texteRepository->findPublishedBetween($issue->monthStart, $issue->monthEnd(), $now);
            if ($contenu) {
                $contenuDiscussion = $contenuDiscussionRepository->findLatestPublishedByContenu($contenu);
            }
        }
        // Archives : numéros publiés avant le numéro affiché
        $contenuArchive = $contenuRepository->findPublishedBefore($issue ? $issue->monthStart : $now);

        $textesOnly = array_values(array_filter($textesList, fn (Texte $t) => 'texte' === $t->getType()));
        $audiosOnly = array_values(array_filter($textesList, fn (Texte $t) => 'audio' === $t->getType()));

        return $this->render('home/index.html.twig', [
            'contenu' => $contenu,
            'contenuArchive' => $contenuArchive,
            'contenuDiscussion' => $contenuDiscussion,
            'textes' => $textesOnly,
            'audios' => $audiosOnly,
            'about' => $aboutRepository->findLastAbout(),
            // même ordre que la page /author/list : de la plus récente à la plus ancienne
            'authors' => $authorRepository->findWithPublishedArticles(),
            // Numéro affiché (réutilisé dans le hero)
            'issue_month' => $issue?->month(),
            'issue_year' => $issue?->year(),
            'issue_number' => null, // pas de champ « numéro » en base pour l'instant
            'issue_is_fallback' => $issue?->isFallback ?? false,
            'issue_highlights' => $this->issueHighlights($contenu, $contenuDiscussion, $textesList),
            'latest_podcast' => $podcastRepository->findOneBy(['statut' => Podcast::STATUT_PUBLISHED], ['createdAt' => 'DESC']),
            'cover_artist' => self::COVER_ARTIST,
        ]);
    }

    /**
     * Jusqu'à 3 titres réels du numéro pour la ligne « في هذا العدد » du hero :
     * d'abord le dossier (ملف العدد), puis le dialogue, puis les textes.
     *
     * @param Texte[] $textes
     *
     * @return list<array{title: string, url: string}>
     */
    private function issueHighlights(?Contenu $contenu, ?ContenuDiscussion $discussion, array $textes): array
    {
        $items = [];
        if ($contenu) {
            foreach ($contenu->getContenuNumeros() as $numero) {
                if (ContenuNumero::STATUT_PUBLISHED === $numero->getStatut()) {
                    $items[] = ['title' => $numero->getTitle(), 'url' => $this->generateUrl('app_contenu_numero_show', ['id' => $numero->getId()])];
                }
            }
        }
        if ($discussion) {
            $items[] = ['title' => $discussion->getTitle(), 'url' => $this->generateUrl('app_contenu_discussion_show', ['id' => $discussion->getId()])];
        }
        foreach ($textes as $texte) {
            $items[] = ['title' => $texte->getTitle(), 'url' => $this->generateUrl('app_texte_show_front', ['id' => $texte->getId()])];
        }

        return array_slice(array_values(array_filter($items, fn (array $i) => '' !== trim((string) $i['title']))), 0, 3);
    }

    #[Route(path: '/archive', name: 'archive', methods: ['GET'])]
    public function archive(ContenuRepository $contenuRepository, TexteRepository $texteRepository, ArticleRepository $articleRepository): Response
    {
        $issues = $contenuRepository->findAllArchive();

        // Par numéro : nombre de textes publiés et image de couverture (première image du dossier)
        $meta = [];
        foreach ($issues as $issue) {
            $from = \DateTimeImmutable::createFromInterface($issue->getCreatedAt())->modify('first day of this month')->setTime(0, 0);
            $to = $from->modify('+1 month');
            $numeros = $issue->getContenuNumeros()->filter(fn (ContenuNumero $n) => ContenuNumero::STATUT_PUBLISHED === $n->getStatut());
            $discussions = $issue->getContenuDiscussions()->filter(fn (ContenuDiscussion $d) => ContenuDiscussion::STATUT_PUBLISHED === $d->getStatut());
            $cover = null;
            foreach ($numeros as $n) {
                if ($n->getImage()) {
                    $cover = $n->getImage();
                    break;
                }
            }
            $meta[$issue->getId()] = [
                'count' => count($numeros) + count($discussions)
                    + $this->countPublishedBetween($texteRepository, 't', Texte::STATUT_PUBLISHED, $from, $to)
                    + $this->countPublishedBetween($articleRepository, 'ar', \App\Entity\Article::STATUT_PUBLISHED, $from, $to),
                'cover' => $cover,
            ];
        }

        return $this->render('archive/index.html.twig', [
            'contenuArchive' => $issues,
            'issueMeta' => $meta,
        ]);
    }

    private function countPublishedBetween(\Doctrine\ORM\EntityRepository $repository, string $alias, string $statut, \DateTimeInterface $from, \DateTimeInterface $to): int
    {
        return (int) $repository->createQueryBuilder($alias)
            ->select("COUNT($alias.id)")
            ->where("$alias.statut = :statut AND $alias.createdAt >= :from AND $alias.createdAt < :to")
            ->setParameter('statut', $statut)->setParameter('from', $from)->setParameter('to', $to)
            ->getQuery()->getSingleScalarResult();
    }

    // هيئة التحرير
    #[Route(path: '/contact', name: 'contact', methods: ['GET'])]
    public function contact(): Response
    {
        return $this->render('contact/editorial.html.twig', [
            // TODO (admin) : entité « membre de la rédaction » (nom, rôle, photo) à créer.
            // Liste vide = le bloc membres n'est pas affiché.
            // Format attendu : [['name' => …, 'role' => …, 'image' => nom de fichier dans uploads ou null], …]
            'members' => [],
        ]);
    }

    #[Route(path: '/about', name: 'about', methods: ['GET'])]
    public function about(AboutRepository $aboutRepository): Response
    {
        $about = $aboutRepository->findOneBy([], ['id' => 'DESC']);
        if(!$about) {
            $this->addInfoMessage('La page about n\'est pas encore disponible.');
            return $this->redirectToRoute('home');
        }
        return $this->render('about/index.html.twig', [
            'about' => $about,
        ]);
    }
 #[Route(path: '/whoAre', name: 'whoAre', methods: ['GET'])]
    public function whoAre(AboutRepository $aboutRepository): Response
    {
        $about = $aboutRepository->findOneBy([], ['id' => 'DESC']);
        if(!$about) {
            $this->addInfoMessage('La page about n\'est pas encore disponible.');
            return $this->redirectToRoute('home');
        }
        return $this->render('about/index.html.twig', [
            'about' => $about,
        ]);
    }


}
