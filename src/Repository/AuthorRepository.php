<?php

namespace App\Repository;

use App\Entity\Article;
use App\Entity\Author;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Author>
 */
class AuthorRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Author::class);
    }

    //    /**
    //     * @return Author[] Returns an array of Author objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('a')
    //            ->andWhere('a.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('a.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Author
    //    {
    //        return $this->createQueryBuilder('a')
    //            ->andWhere('a.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }

     public function findAllQuery($search): QueryBuilder
    {
        $queryBuilder = $this->createQueryBuilder('a')
            ->orderBy('a.createdAt', 'DESC');

        if (!empty($search)) {
            $queryBuilder->andWhere('a.name LIKE :search OR a.nameFr LIKE :search OR a.country LIKE :search')
                ->setParameter('search', '%' . $search . '%');
        }

        return $queryBuilder;
    }

    /**
     * Autrices ayant au moins un article publié, de la plus récente à la plus ancienne.
     *
     * @return Author[]
     */
    public function findWithPublishedArticles(): array
    {
        return $this->withPublishedArticles($this->createQueryBuilder('a'))
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findAllContributors(): array
    {
        return $this->withPublishedArticles($this->createQueryBuilder('a'))
            ->andWhere('a.isContribitor = :true')
            ->setParameter('true', true)
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Autrices d'un numéro (mois [$from, $to[) :
     *  - autrice d'un article du dossier (champ author, ou nom saisi dans le sous-titre),
     *  - nom saisi dans le sous-titre d'un texte publié ce mois-là,
     *  - article (آراء) publié ce mois-là,
     *  - ou cochée « اضافة الكاتبة في كتاب العدد » dans l'admin.
     *
     * @return Author[]
     */
    public function findForIssue(\DateTimeInterface $from, \DateTimeInterface $to, \DateTimeInterface $now): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.isContribitor = true')
            ->orWhere('EXISTS (
                SELECT 1 FROM App\Entity\ContenuNumero cn JOIN cn.contenu c
                WHERE c.statut = :published AND cn.statut = :published
                  AND c.createdAt >= :from AND c.createdAt < :to AND c.createdAt <= :now
                  AND (cn.author = a OR cn.subTitle = a.name OR cn.subTitle = a.nameFr)
            )')
            ->orWhere('EXISTS (
                SELECT 1 FROM App\Entity\Texte t
                WHERE t.statut = :published AND t.createdAt >= :from AND t.createdAt < :to AND t.createdAt <= :now
                  AND (t.subTitle = a.name OR t.subTitle = a.nameFr)
            )')
            ->orWhere('EXISTS (
                SELECT 1 FROM App\Entity\Article ar
                WHERE ar.author = a AND ar.statut = :published
                  AND ar.createdAt >= :from AND ar.createdAt < :to AND ar.createdAt <= :now
            )')
            ->setParameter('published', Article::STATUT_PUBLISHED)
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->setParameter('now', $now)
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    // Garde seulement les autrices qui ont au moins un article publié
    private function withPublishedArticles(QueryBuilder $qb): QueryBuilder
    {
        return $qb
            ->andWhere('EXISTS (
                SELECT 1 FROM App\Entity\Article ar
                WHERE ar.author = a AND ar.statut = :publishedArticle
            )')
            ->setParameter('publishedArticle', Article::STATUT_PUBLISHED);
    }
}
