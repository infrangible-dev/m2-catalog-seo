<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Model;

/**
 * Turns values into plain texts for meta tags and structured data, and shortens texts.
 */
class Text
{
    /**
     * Returns the value as plain text: without HTML tags and entities, with single spaces.
     *
     * @param mixed $value
     *
     * @return string an empty text for values that are no text or number
     */
    public function clean(mixed $value): string
    {
        if (! is_scalar($value) || is_bool($value)) {
            return '';
        }

        // tags followed directly by text, such as "</p><p>", separate words
        $text = strip_tags(str_replace('<', ' <', (string)$value));
        // phpcs:ignore Magento2.Functions.DiscouragedFunction -- plain text for meta tags and JSON, not output as HTML
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    /**
     * Shortens the text to the maximum length, at the end of a word if that keeps at least half of the text.
     *
     * @param string $text
     * @param int $maxLength the maximum number of characters, 0 for no limit
     *
     * @return string
     */
    public function truncate(string $text, int $maxLength): string
    {
        $text = trim($text);

        if ($maxLength <= 0 || mb_strlen($text) <= $maxLength) {
            return $text;
        }

        // one character more to see whether the text ends with a word at the maximum length
        $shortened = mb_substr($text, 0, $maxLength + 1);
        $lastSpace = mb_strrpos($shortened, ' ');

        $shortened = $lastSpace !== false && $lastSpace >= $maxLength / 2 ? mb_substr($shortened, 0, $lastSpace) :
            mb_substr($text, 0, $maxLength);

        return rtrim($shortened, " \t\n\r\0\x0B,;:-|");
    }
}
