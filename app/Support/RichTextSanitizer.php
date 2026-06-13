<?php

declare(strict_types=1);

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

final class RichTextSanitizer
{
    private const ALLOWED_TAGS = [
        'blockquote',
        'br',
        'em',
        'h3',
        'h4',
        'i',
        'li',
        'ol',
        'p',
        'strong',
        'u',
        'ul',
    ];

    private const ALLOWED_TEXT_ALIGNMENTS = ['left', 'center', 'right', 'justify'];

    public static function clean(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        if ($value === null || $value === '') {
            return null;
        }

        $value = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', '', $value) ?? '';
        $value = preg_replace('/<!--.*?-->/s', '', $value) ?? '';

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<?xml encoding="UTF-8"><div>'.$value.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $container = $document->getElementsByTagName('div')->item(0);

        if (! $container instanceof DOMElement) {
            return null;
        }

        self::sanitizeChildren($container);
        $html = '';

        foreach ($container->childNodes as $child) {
            $html .= $document->saveHTML($child);
        }

        $html = trim($html);

        return self::plainText($html) === '' ? null : $html;
    }

    public static function plainText(mixed $value): string
    {
        $value = is_string($value) ? $value : '';
        $text = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\xc2\xa0", ' ', $text);

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }

    public static function filled(?string $value): bool
    {
        return self::plainText($value) !== '';
    }

    private static function sanitizeChildren(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                $tagName = strtolower($child->tagName);

                if (! in_array($tagName, self::ALLOWED_TAGS, true)) {
                    while ($child->firstChild !== null) {
                        $node->insertBefore($child->firstChild, $child);
                    }

                    $node->removeChild($child);

                    continue;
                }

                self::sanitizeElement($child);
                self::sanitizeChildren($child);

                continue;
            }

            if (! in_array($child->nodeType, [XML_TEXT_NODE, XML_ENTITY_REF_NODE], true)) {
                $node->removeChild($child);
            }
        }
    }

    private static function sanitizeElement(DOMElement $element): void
    {
        $textAlign = null;

        if ($element->hasAttribute('style')) {
            preg_match('/(?:^|;)\s*text-align\s*:\s*(left|center|right|justify)\s*(?:;|$)/i', $element->getAttribute('style'), $matches);
            $textAlign = strtolower($matches[1] ?? '');
        }

        foreach (iterator_to_array($element->attributes) as $attribute) {
            $element->removeAttribute($attribute->name);
        }

        if (
            in_array(strtolower($element->tagName), ['p', 'h3', 'h4'], true) &&
            in_array($textAlign, self::ALLOWED_TEXT_ALIGNMENTS, true)
        ) {
            $element->setAttribute('style', "text-align: {$textAlign};");
        }
    }
}
