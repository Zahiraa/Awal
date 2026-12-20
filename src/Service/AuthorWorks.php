<?php

namespace App\Service;

use App\Entity\Article;
use App\Entity\Author;
use App\Entity\Contenu;
use App\Entity\ContenuNumero;
use App\Entity\Texte;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Textes publiés d'une autrice, tous types confondus, du plus récent au plus ancien.
 * Les articles de dossier et les textes ne sont pas toujours liés à l'autrice :
 * son nom est alors saisi dans le sous-titre, on le retrouve par correspondance exacte.
 */
class AuthorWorks
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UrlGeneratorInterface $urls,
    ) {
    }

    /**
     * @return list<array{title: string, url: string, date: ?\DateTimeInterface, type: string, issue: ?array{title: string, url: string, date: \DateTimeInterface}}>
     */
    public function of(Author $author): array
    {
        $names = array_values(array_filter([$author->getName(), $author->getNameFr()]));
        $published = Article::STATUT_PUBLISHED;
        $works = [];

        $articles = $this->em->getRepository(Article::class)->findBy(['author' => $author, 'statut' => $published]);
        foreach ($articles as $a) {
            $works[] = $this->item($a->getTitre(), $this->urls->generate('article_show', ['id' => $a->getId()]), $a->getCreatedAt(), 'رأي', $this->issueOfMonth($a->getCreatedAt()));
        }

        $numeros = $this->em->createQueryBuilder()
            ->select('cn', 'c')->from(ContenuNumero::class, 'cn')->join('cn.contenu', 'c')
            ->where('cn.statut = :p AND c.statut = :p')
            ->andWhere('cn.author = :author OR cn.subTitle IN (:names)')
            ->setParameter('p', $published)->setParameter('author', $author)->setParameter('names', $names ?: ['-'])
            ->getQuery()->getResult();
        foreach ($numeros as $n) {
            $works[] = $this->item($n->getTitle(), $this->urls->generate('app_contenu_numero_show', ['id' => $n->getId()]), $n->getCreatedAt(), 'ملف العدد', $n->getContenu());
        }

        if ($names) {
            $textes = $this->em->getRepository(Texte::class)->findBy(['subTitle' => $names, 'statut' => $published]);
            foreach ($textes as $t) {
                $works[] = $this->item($t->getTitle(), $this->urls->generate('app_texte_show_front', ['id' => $t->getId()]), $t->getCreatedAt(), 'audio' === $t->getType() ? 'تسجيل صوتي' : 'نص', $this->issueOfMonth($t->getCreatedAt()));
            }
        }

        usort($works, static fn (array $x, array $y) => ($y['date'] ?? new \DateTime('@0')) <=> ($x['date'] ?? new \DateTime('@0')));

        return $works;
    }

    private function item(?string $title, string $url, ?\DateTimeInterface $date, string $type, ?Contenu $issue): array
    {
        return [
            'title' => (string) $title,
            'url' => $url,
            'date' => $date,
            'type' => $type,
            'issue' => $issue ? [
                'title' => (string) $issue->getTitle(),
                'url' => $this->urls->generate('app_contenu_numero_archive_list', ['id' => $issue->getId()]),
                'date' => $issue->getCreatedAt(),
            ] : null,
        ];
    }

    /** Numéro publié le même mois (les textes ne sont rattachés à un numéro que par leur date). */
    private function issueOfMonth(?\DateTimeInterface $date): ?Contenu
    {
        if (null === $date) {
            return null;
        }
        $from = \DateTimeImmutable::createFromInterface($date)->modify('first day of this month')->setTime(0, 0);

        return $this->em->createQueryBuilder()
            ->select('c')->from(Contenu::class, 'c')
            ->where('c.statut = :p AND c.createdAt >= :from AND c.createdAt < :to')
            ->setParameter('p', Contenu::STATUT_PUBLISHED)
            ->setParameter('from', $from)->setParameter('to', $from->modify('+1 month'))
            ->orderBy('c.createdAt', 'DESC')->setMaxResults(1)
            ->getQuery()->getOneOrNullResult();
    }
}
