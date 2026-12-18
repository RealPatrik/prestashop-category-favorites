<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

final class PkCategoryFavoritesPlacement
{
    private const LISTING_IDS = [
        'products' => 0,
        'product-list' => 1,
        'product-listing' => 1,
        'js-product-list-top' => 2,
        'js-product-list' => 3,
    ];

    public static function findInsertionOffset(string $html): ?int
    {
        // Keep byte offsets into the original response and skip tags inside comments and raw-text elements.
        $pattern = <<<'REGEX'
~ <!-- .*? (?: --> | \z )
| <!\[CDATA\[ .*? (?: \]\]> | \z )
| <(?<raw>script|style|title|textarea|noscript|iframe|xmp)(?=[\s/>])(?:"[^"]*"|'[^']*'|[^"'<>])*+> .*? (?: </\k<raw>\s*> | \z )
| <(?<closing>/)?(?<tag>[a-z][a-z0-9:-]*)(?=[\s/>])(?<attributes>(?:"[^"]*"|'[^']*'|[^"'<>])*+)>
~isx
REGEX;

        $inBody = false;
        $templateDepth = 0;
        $position = null;
        $priority = PHP_INT_MAX;
        $offset = 0;

        while (($matched = preg_match($pattern, $html, $tag, PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL, $offset)) === 1) {
            $offset = $tag[0][1] + strlen($tag[0][0]);
            $name = strtolower($tag['tag'][0] ?? '');
            if ($name === '') {
                continue;
            }
            $closing = $tag['closing'][0] !== null;

            if ($name === 'template') {
                $templateDepth = $closing ? max(0, $templateDepth - 1) : $templateDepth + 1;
                continue;
            }
            if ($templateDepth > 0) {
                continue;
            }
            if ($name === 'body') {
                $inBody = !$closing;
                continue;
            }
            if (!$inBody || $closing) {
                continue;
            }

            $id = self::getId($tag['attributes'][0]);
            if ($id === 'pkcf-banner-title') {
                return null;
            }
            if (isset(self::LISTING_IDS[$id]) && self::LISTING_IDS[$id] < $priority && in_array($name, ['div', 'section', 'main', 'article', 'ul'], true)) {
                $position = $tag[0][1];
                $priority = self::LISTING_IDS[$id];
            }
        }

        return $matched === 0 ? $position : null;
    }

    private static function getId(string $attributes): string
    {
        $pattern = <<<'REGEX'
~"[^"]*"(*SKIP)(*F)|'[^']*'(*SKIP)(*F)|\s+id\s*=\s*(?:"([^"]*)"|'([^']*)'|([^\s"'=<>`]+))~i
REGEX;

        if (!preg_match($pattern, $attributes, $match, PREG_UNMATCHED_AS_NULL)) {
            return '';
        }

        return html_entity_decode($match[1] ?? $match[2] ?? $match[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
