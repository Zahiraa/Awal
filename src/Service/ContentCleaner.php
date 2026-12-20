<?php

namespace App\Service;

/**
 * Nettoyage à l'affichage du HTML saisi dans l'admin (souvent collé depuis Word ou Google Docs).
 * Le contenu en base n'est pas modifié.
 */
final class ContentCleaner
{
    /** Espaces, y compris insécables, sous forme brute ou d'entité */
    private const SPACE = '(?:\s|&nbsp;|&#160;|&#xa0;|\x{00A0}|\x{200B}|\x{200F}|\x{200E})';

    /** Balises de mise en forme qui peuvent entourer un paragraphe vide */
    private const INLINE = 'span|b|strong|i|em|u|font|a|sup|sub|small';

    private const BREAK = '<p class="awal-break" aria-hidden="true"></p>';

    public static function clean(?string $html, ?string $title = null): string
    {
        $html = (string) $html;
        if ('' === trim($html)) {
            return '';
        }
        $s = self::SPACE;

        // 1. Restes de Word : commentaires conditionnels, <style>, <xml>, balises Office (o:p, w:…)
        $html = preg_replace('/<!--.*?-->/su', '', $html);
        $html = preg_replace('/<(style|xml|script)\b[^>]*>.*?<\/\1>/siu', '', $html);
        $html = preg_replace('/<\/?[a-z]+:[a-z]+\b[^>]*>/iu', '', $html);

        // 2. Styles en ligne : seul l'alignement est gardé (police, taille et couleurs viennent du thème)
        $html = preg_replace_callback('/\sstyle\s*=\s*("[^"]*"|\'[^\']*\')/iu', static function (array $m): string {
            return preg_match('/text-align\s*:\s*(left|right|center|justify)/i', $m[1], $a)
                ? ' style="text-align: '.strtolower($a[1]).'"' : '';
        }, $html);
        $html = preg_replace('/\s(class\s*=\s*"Mso[^"]*"|lang\s*=\s*"[^"]*")/iu', '', $html);

        // 3. Balises de mise en forme vides (en boucle : elles peuvent être imbriquées)
        do {
            $before = $html;
            $html = preg_replace('/<('.self::INLINE.')\b[^>]*>'.$s.'*<\/\1>/iu', ' ', $html);
        } while ($html !== $before);

        // 4. Paragraphes vides : une suite devient un seul espacement, rien en début ni en fin
        $empty = '<(p|div)\b[^>]*>(?:'.$s.'|<br\s*\/?>)*<\/\1>';
        $html = preg_replace('/(?:'.$empty.$s.'*)+/iu', self::BREAK, $html);
        $html = self::trimBreaks($html);

        // 5. Espaces en début de ligne (après <p>, <br> ou une balise ouvrante en tête de paragraphe)
        $html = preg_replace('/(<(?:p|div|li|h[1-6])\b[^>]*>(?:<(?:'.self::INLINE.')\b[^>]*>)*|<br\s*\/?>(?:<(?:'.self::INLINE.')\b[^>]*>)*)'.$s.'+/iu', '$1', $html);

        // 6. Titre répété en tête du corps
        if (null !== $title && '' !== trim($title)) {
            $html = self::trimBreaks(self::removeLeadingTitle($html, $title));
        }

        return trim($html);
    }

    /**
     * Langue dominante du texte : 'ar', 'en', 'fr' ou 'es'.
     * Arabe si au moins un tiers des lettres sont arabes ; sinon, mots-outils les plus fréquents.
     */
    public static function language(?string $html): string
    {
        $text = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $arabic = preg_match_all('/\p{Arabic}/u', $text);
        $latin = preg_match_all('/\p{Latin}/u', $text);
        if ($arabic + $latin === 0 || $arabic * 2 >= $latin) {
            return 'ar';
        }

        $words = preg_split('/[^\p{L}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY);
        $markers = [
            'en' => ['the', 'and', 'of', 'to', 'is', 'that', 'you', 'it', 'with', 'my'],
            'fr' => ['le', 'la', 'les', 'et', 'des', 'une', 'est', 'dans', 'que', 'pour', 'je', 'mes'],
            'es' => ['el', 'los', 'las', 'y', 'del', 'una', 'que', 'en', 'por', 'con', 'mi'],
        ];
        $counts = array_count_values($words);
        $scores = array_map(static fn (array $list) => array_sum(array_map(static fn ($w) => $counts[$w] ?? 0, $list)), $markers);
        arsort($scores);

        return (string) array_key_first($scores);
    }

    private static function trimBreaks(string $html): string
    {
        $s = self::SPACE;
        $break = preg_quote(self::BREAK, '/');

        return preg_replace(['/^(?:'.$s.'|<br\s*\/?>|'.$break.')+/u', '/(?:'.$s.'|<br\s*\/?>|'.$break.')+$/u'], '', $html);
    }

    /** Supprime le premier bloc (ou sa première ligne) s'il ne contient que le titre. */
    private static function removeLeadingTitle(string $html, string $title): string
    {
        $wanted = self::normalizeText($title);
        if (!preg_match('/^<(p|div|h[1-6])\b[^>]*>(.*?)<\/\1>/siu', $html, $m)) {
            return $html;
        }
        if (self::normalizeText($m[2]) === $wanted) {
            return substr($html, strlen($m[0]));
        }
        // Titre sur la première ligne du bloc, suivi d'un <br>
        $lines = preg_split('/<br\s*\/?>/iu', $m[2], 2);
        if (2 === count($lines) && self::normalizeText($lines[0]) === $wanted) {
            $block = preg_replace('/^(<'.$m[1].'\b[^>]*>).*?<br\s*\/?>/siu', '$1', $m[0], 1);

            return $block.substr($html, strlen($m[0]));
        }

        return $html;
    }

    private static function normalizeText(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        // sans diacritiques arabes ni ponctuation, espaces réduits, en minuscules
        $text = preg_replace('/[\x{064B}-\x{0652}\x{0670}\x{0640}]/u', '', $text);
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);

        return trim(mb_strtolower($text));
    }
}
