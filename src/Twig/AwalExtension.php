<?php

namespace App\Twig;

use App\Entity\Author;
use App\Repository\AuthorRepository;
use App\Service\ArabicDate;
use App\Service\ContentCleaner;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Intl\Countries;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * Petits outils d'affichage du front public.
 */
class AwalExtension extends AbstractExtension
{
    /** @var array<string, string>|null nom de pays normalisé (en/fr) => code ISO */
    private ?array $countryCodes = null;

    public function __construct(
        #[Autowire('%kernel.project_dir%/public/uploads')]
        private readonly string $uploadsDir,
        private readonly AuthorRepository $authors,
    ) {
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('country_ar', $this->countryAr(...)),
            // Dates : une seule source pour tout le front (« 23 أبريل 2026 », « مارس 2026 »)
            new TwigFilter('date_ar', ArabicDate::format(...)),
            new TwigFilter('month_year_ar', ArabicDate::monthYear(...)),
            new TwigFilter('month_ar', ArabicDate::month(...)),
            // Contenu saisi dans l'admin : nettoyé à l'affichage, langue détectée
            new TwigFilter('clean_content', ContentCleaner::clean(...), ['is_safe' => ['html']]),
            new TwigFilter('content_lang', ContentCleaner::language(...)),
            // Texte brut pour les extraits (entités décodées, espaces normalisés)
            new TwigFilter('excerpt', static fn (?string $html, ?string $title = null): string => trim((string) preg_replace(
                '/[\s\x{00A0}]+/u',
                ' ',
                html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br/>', '<br />'], ' ', ContentCleaner::clean($html, $title))), ENT_QUOTES | ENT_HTML5, 'UTF-8')
            ))),
            new TwigFilter('initial', $this->initial(...)),
            new TwigFilter('group_by_year', $this->groupByYear(...)),
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('upload_exists', $this->uploadExists(...)),
            new TwigFunction('author_named', $this->authorNamed(...)),
        ];
    }

    /**
     * Nom du pays en arabe. Les pays sont saisis librement dans l'admin
     * (« Finland », « Italie », « المملكة المغربية »…) : un nom déjà en arabe est
     * gardé tel quel, un nom anglais ou français est traduit, sinon il est rendu inchangé.
     */
    public function countryAr(?string $country): string
    {
        $country = trim((string) $country);
        if ('' === $country || preg_match('/\p{Arabic}/u', $country)) {
            return $country;
        }

        $code = $this->countryCodes()[self::normalize($country)] ?? null;

        return $code ? Countries::getName($code, 'ar') : $country;
    }

    /**
     * Autrice dont le nom (arabe ou latin) est exactement ce texte : les textes et les anciens
     * articles de dossier portent le nom de l'autrice dans leur sous-titre, sans lien vers sa fiche.
     */
    public function authorNamed(?string $name): ?Author
    {
        $name = trim((string) $name);
        if ('' === $name) {
            return null;
        }

        return $this->authors->findOneBy(['name' => $name]) ?? $this->authors->findOneBy(['nameFr' => $name]);
    }

    /**
     * Regroupe des éléments datés (getCreatedAt) par année, dans l'ordre reçu.
     *
     * @return array<string, list<object>>
     */
    public function groupByYear(iterable $items): array
    {
        $groups = [];
        foreach ($items as $item) {
            $groups[$item->getCreatedAt()?->format('Y') ?? ''][] = $item;
        }

        return $groups;
    }

    /** Première lettre d'un titre ou d'un nom (visuel de remplacement des images). */
    public function initial(?string $text): string
    {
        $text = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/^[^\p{L}]+/u', '', $text);
        // sans l'article arabe « ال »
        if (preg_match('/^ال(\p{Arabic})/u', $text, $m)) {
            return $m[1];
        }

        return mb_strtoupper(mb_substr($text, 0, 1));
    }

    /** Vrai si le fichier envoyé existe (évite les images cassées et les 404). */
    public function uploadExists(?string $name): bool
    {
        return null !== $name && '' !== $name
            && !str_contains($name, '..')
            && is_file($this->uploadsDir.'/'.$name);
    }

    /** @return array<string, string> */
    private function countryCodes(): array
    {
        if (null === $this->countryCodes) {
            $this->countryCodes = [];
            foreach (['en', 'fr'] as $locale) {
                foreach (Countries::getNames($locale) as $code => $name) {
                    $this->countryCodes[self::normalize($name)] = $code;
                }
            }
            // Variantes courantes absentes des données Intl
            $this->countryCodes += [
                'usa' => 'US', 'us' => 'US', 'united states of america' => 'US',
                'uk' => 'GB', 'england' => 'GB', 'angleterre' => 'GB',
                'viet nam' => 'VN', 'south korea' => 'KR', 'coree du sud' => 'KR',
                'palestine' => 'PS', 'russia' => 'RU', 'russie' => 'RU',
            ];
        }

        return $this->countryCodes;
    }

    private static function normalize(string $name): string
    {
        $name = mb_strtolower(trim($name));
        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT', $name);

        return trim(preg_replace('/[^a-z0-9]+/', ' ', false !== $ascii ? $ascii : $name));
    }
}
