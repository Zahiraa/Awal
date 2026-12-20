<?php

namespace App\Service;

/**
 * Dates du front public en arabe, chiffres latins : « 23 أبريل 2026 », « مارس 2026 ».
 * Une seule source pour toutes les pages (filtres Twig date_ar, month_year_ar, month_ar).
 */
final class ArabicDate
{
    public const MONTHS = [
        1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل', 5 => 'مايو', 6 => 'يونيو',
        7 => 'يوليو', 8 => 'أغسطس', 9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر',
    ];

    /** « 23 أبريل 2026 » ; chaîne vide si pas de date. */
    public static function format(?\DateTimeInterface $date): string
    {
        if (null === $date) {
            return '';
        }

        return $date->format('j').' '.self::month((int) $date->format('n')).' '.$date->format('Y');
    }

    /** « أبريل 2026 » */
    public static function monthYear(?\DateTimeInterface $date): string
    {
        if (null === $date) {
            return '';
        }

        return self::month((int) $date->format('n')).' '.$date->format('Y');
    }

    /** Nom du mois (1 à 12, ou une date). */
    public static function month(int|\DateTimeInterface|null $month): string
    {
        if ($month instanceof \DateTimeInterface) {
            $month = (int) $month->format('n');
        }

        return self::MONTHS[$month] ?? '';
    }
}
