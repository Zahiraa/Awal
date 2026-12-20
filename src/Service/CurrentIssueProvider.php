<?php

namespace App\Service;

use App\Repository\ContenuRepository;
use App\Repository\TexteRepository;
use Symfony\Component\Clock\ClockInterface;

/**
 * Numéro courant du site (home, كتاب العدد) : dernier mois ayant au moins un contenu publié.
 */
class CurrentIssueProvider
{
    public function __construct(
        private readonly ClockInterface $clock,
        private readonly ContenuRepository $contenuRepository,
        private readonly TexteRepository $texteRepository,
    ) {
    }

    public function now(): \DateTimeImmutable
    {
        return $this->clock->now();
    }

    public function get(): ?CurrentIssue
    {
        $now = $this->now();

        return CurrentIssue::resolve(
            $now,
            $this->contenuRepository->findLatestPublishedAt($now),
            $this->texteRepository->findLatestPublishedAt($now),
        );
    }
}
