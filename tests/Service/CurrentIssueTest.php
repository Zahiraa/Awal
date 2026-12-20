<?php

namespace App\Tests\Service;

use App\Service\CurrentIssue;
use PHPUnit\Framework\TestCase;

class CurrentIssueTest extends TestCase
{
    private static function d(string $date): \DateTimeImmutable
    {
        return new \DateTimeImmutable($date);
    }

    /** Mois en cours avec des textes publiés : comportement inchangé, pas de repli. */
    public function testMonthWithPublishedTextsIsCurrentMonth(): void
    {
        $issue = CurrentIssue::resolve(self::d('2026-12-20 10:00'), self::d('2026-03-10'), self::d('2026-12-02 09:00'));

        self::assertNotNull($issue);
        self::assertSame(12, $issue->month());
        self::assertSame(2026, $issue->year());
        self::assertFalse($issue->isFallback);
        self::assertEquals(self::d('2026-12-01 00:00'), $issue->monthStart);
        self::assertEquals(self::d('2027-01-01 00:00'), $issue->monthEnd());
    }

    /** Mois en cours sans texte : repli sur le dernier mois publié (ex. novembre). */
    public function testMonthWithoutTextsFallsBackToLatestPublishedMonth(): void
    {
        $issue = CurrentIssue::resolve(self::d('2026-12-20 10:00'), self::d('2026-03-10'), self::d('2026-11-28 18:30'));

        self::assertNotNull($issue);
        self::assertSame(11, $issue->month());
        self::assertSame(2026, $issue->year());
        self::assertTrue($issue->isFallback);
    }

    /** Le repli traverse les années (janvier sans texte -> décembre précédent). */
    public function testFallbackAcrossYears(): void
    {
        $issue = CurrentIssue::resolve(self::d('2027-01-05'), self::d('2026-12-15'));

        self::assertSame(12, $issue->month());
        self::assertSame(2026, $issue->year());
        self::assertTrue($issue->isFallback);
    }

    /** Une date de publication future n'est pas encore publiée. */
    public function testFutureDatesAreIgnored(): void
    {
        $issue = CurrentIssue::resolve(self::d('2026-12-20 10:00'), self::d('2026-12-25'), self::d('2026-10-01'));

        self::assertSame(10, $issue->month());
        self::assertTrue($issue->isFallback);
    }

    /** Publication plus tôt dans la journée du jour même : mois en cours. */
    public function testPublishedEarlierTodayCounts(): void
    {
        $issue = CurrentIssue::resolve(self::d('2026-12-01 12:00'), self::d('2026-12-01 08:00'));

        self::assertSame(12, $issue->month());
        self::assertFalse($issue->isFallback);
    }

    /** Rien de publié : pas de numéro. */
    public function testNothingPublishedReturnsNull(): void
    {
        self::assertNull(CurrentIssue::resolve(self::d('2026-12-20'), null, null));
        self::assertNull(CurrentIssue::resolve(self::d('2026-12-20')));
    }
}
