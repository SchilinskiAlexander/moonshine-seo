<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineSeo\Support;

use Illuminate\Support\Str;

final class Text
{
    /**
     * Kurzer Klartext aus Markdown/HTML, z. B. für die Meta-Beschreibung.
     */
    public static function excerpt(?string $content, int $limit = 160): ?string
    {
        $content = trim((string) $content);

        if ($content === '') {
            return null;
        }

        $html = Str::markdown($content, ['html_input' => 'allow', 'allow_unsafe_links' => false]);
        // Skripte und Styles samt Inhalt entfernen, dann Tags.
        $html = (string) preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', ' ', $html);
        // Block-Elemente trennen Wörter, Inline-Elemente (em, strong, a) nicht.
        $html = (string) preg_replace('#</?(p|br|li|ul|ol|h[1-6]|div|tr|td|th|blockquote|section|article)\b[^>]*>#i', ' ', $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        return $text === '' ? null : Str::limit($text, $limit - 1, '…', preserveWords: true);
    }
}
