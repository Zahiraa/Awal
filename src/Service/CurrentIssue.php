<?php

namespace App\Service;

/**
 * Numéro (mois) affiché sur la page d'accueil.
 *
 * Le numéro courant est le mois le plus récent qui contient au moins une
 * publication (date de publication <= maintenant), et non le mois calendaire :
 * tant que rien n'est publié ce mois-ci, la home reste sur le dernier mois publié
 * (cas de « repli »), au lieu d'être vide.
 */
final class CurrentIssue
{
    private function __construct(
        public readonly \DateTimeImmutable $monthStart,
        public readonly bool $isFallback,
    ) {
    }

    /**
     * @param \DateTimeInterface|null ...$latestPublished dates de la dernière publication
     *                                                     de chaque type (null si aucune)
     *
     * @return self|null null si rien n'a jamais été publié
     */
    public static function resolve(\DateTimeInterface $now, ?\DateTimeInterface ...$latestPublished): ?self
    {
        $now = \DateTimeImmutable::createFromInterface($now);

        $latest = null;
        foreach ($latestPublished as $date) {
            if (null === $date || $date > $now) {
                continue; // une date future n'est pas encore publiée
            }
            $date = \DateTimeImmutable::createFromInterface($date);
            if (null === $latest || $date > $latest) {
                $latest = $date;
            }
        }

        if (null === $latest) {
            return null;
        }

        $monthStart = self::firstDayOfMonth($latest);

        return new self($monthStart, $monthStart != self::firstDayOfMonth($now));
    }

    /** Début du mois suivant (borne exclue de la période du numéro). */
    public function monthEnd(): \DateTimeImmutable
    {
        return $this->monthStart->modify('first day of next month');
    }

    public function month(): int
    {
        return (int) $this->monthStart->format('n');
    }

    public function year(): int
    {
        return (int) $this->monthStart->format('Y');
    }

    private static function firstDayOfMonth(\DateTimeImmutable $date): \DateTimeImmutable
    {
        return $date->modify('first day of this month')->setTime(0, 0);
    }
}
