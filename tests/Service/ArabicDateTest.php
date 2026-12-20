<?php

namespace App\Tests\Service;

use App\Service\ArabicDate;
use PHPUnit\Framework\TestCase;

class ArabicDateTest extends TestCase
{
    public function testJanuary(): void
    {
        $date = new \DateTimeImmutable('2027-01-05 10:00');

        self::assertSame('5 يناير 2027', ArabicDate::format($date));
        self::assertSame('يناير 2027', ArabicDate::monthYear($date));
        self::assertSame('يناير', ArabicDate::month($date));
    }

    public function testFormatUsesLatinDigitsAndArabicMonth(): void
    {
        self::assertSame('23 أبريل 2026', ArabicDate::format(new \DateTimeImmutable('2026-04-23 13:36:56')));
        self::assertSame('مارس 2026', ArabicDate::monthYear(new \DateTime('2026-03-10')));
        self::assertSame('31 ديسمبر 2025', ArabicDate::format(new \DateTimeImmutable('2025-12-31 23:59')));
    }

    public function testAllMonths(): void
    {
        self::assertCount(12, ArabicDate::MONTHS);
        self::assertSame('ديسمبر', ArabicDate::month(12));
        self::assertSame('', ArabicDate::month(13));
    }

    public function testNullDate(): void
    {
        self::assertSame('', ArabicDate::format(null));
        self::assertSame('', ArabicDate::monthYear(null));
    }
}
