<?php

declare(strict_types=1);

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

final class RichTextSanitizer
{
    private const ROOT_ID = 'tournax-rich-text-root';

    private const ALLOWED_TAGS = [
        'h1', 'h2', 'h3', 'h4',
        'p', 'br', 'hr',
        'strong', 'em', 'u', 's',
        'ul', 'ol', 'li',
        'blockquote', 'code', 'pre',
        'a',
    ];

    private const BLOCK_TAGS = [
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'p', 'li', 'blockquote', 'pre', 'div', 'hr',
    ];

    private const DROP_WITH_CONTENT_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed',
        'svg', 'math', 'form', 'input', 'textarea',
        'button', 'select', 'meta', 'link', 'noscript',
    ];

    private const TAG_ALIASES = [
        'b'      => 'strong',
        'i'      => 'em',
        'strike' => 's',
        'del'    => 's',
    ];

    public function normalizeLineEndings(string $value): string
    {
        return str_replace(["\r\n", "\r"], "\n", $value);
    }

    public function containsHtmlMarkup(string $value): bool
    {
        return preg_match('/<\/?[a-zA-Z][a-zA-Z0-9-]*(?:\s[^>]*)?\/?>/', $value) === 1;
    }

    public function sanitize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = $this->normalizeLineEndings($value);
        $trimmed = trim($normalized);
        if ($trimmed === '') {
            return null;
        }

        if (! $this->containsHtmlMarkup($trimmed)) {
            return $trimmed;
        }

        $dom = $this->loadHtmlFragment($trimmed);
        $root = $dom->getElementById(self::ROOT_ID);
        if (! $root instanceof DOMElement) {
            return null;
        }

        $this->sanitizeChildren($dom, $root);

        $html = trim($this->innerHtml($dom, $root));
        if ($html === '') {
            return null;
        }

        if ($this->plainTextFromRoot($root) === '' && stripos($html, '<hr') === false) {
            return null;
        }

        return $html;
    }

    public function plainTextLength(string $value): int
    {
        $normalized = $this->normalizeLineEndings($value);
        if (! $this->containsHtmlMarkup($normalized)) {
            return mb_strlen($normalized);
        }

        $dom = $this->loadHtmlFragment($normalized);
        $root = $dom->getElementById(self::ROOT_ID);
        if (! $root instanceof DOMElement) {
            return 0;
        }

        $this->removeDroppedElements($root);

        return mb_strlen($this->plainTextFromRoot($root));
    }

    private function loadHtmlFragment(string $html): DOMDocument
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);

        try {
            $wrapped = sprintf(
                '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><div id="%s">%s</div></body></html>',
                self::ROOT_ID,
                $html,
            );
            $dom->loadHTML($wrapped, LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        return $dom;
    }

    private function sanitizeChildren(DOMDocument $dom, DOMNode $parent): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child->nodeType === XML_COMMENT_NODE) {
                $parent->removeChild($child);
                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP_WITH_CONTENT_TAGS, true)) {
                $parent->removeChild($child);
                continue;
            }

            $this->sanitizeChildren($dom, $child);

            if (isset(self::TAG_ALIASES[$tag])) {
                $child = $this->renameElement($dom, $child, self::TAG_ALIASES[$tag]);
                $tag = strtolower($child->tagName);
            }

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                $this->unwrapElement($child);
                continue;
            }

            if ($tag === 'a') {
                $this->sanitizeAnchor($child);
                continue;
            }

            $this->stripAllAttributes($child);
        }
    }

    private function removeDroppedElements(DOMNode $parent): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            if (in_array(strtolower($child->tagName), self::DROP_WITH_CONTENT_TAGS, true)) {
                $parent->removeChild($child);
                continue;
            }

            $this->removeDroppedElements($child);
        }
    }

    private function renameElement(DOMDocument $dom, DOMElement $element, string $newTag): DOMElement
    {
        $replacement = $dom->createElement($newTag);

        while ($element->firstChild !== null) {
            $replacement->appendChild($element->firstChild);
        }

        $element->parentNode?->replaceChild($replacement, $element);

        return $replacement;
    }

    private function unwrapElement(DOMElement $element): void
    {
        $parent = $element->parentNode;
        if ($parent === null) {
            return;
        }

        while ($element->firstChild !== null) {
            $parent->insertBefore($element->firstChild, $element);
        }

        $parent->removeChild($element);
    }

    private function sanitizeAnchor(DOMElement $anchor): void
    {
        $href = trim($anchor->getAttribute('href'));
        if (! $this->isSafeUrl($href)) {
            $this->unwrapElement($anchor);
            return;
        }

        $this->stripAllAttributes($anchor);
        $anchor->setAttribute('href', $href);
        $anchor->setAttribute('target', '_blank');
        $anchor->setAttribute('rel', 'noopener noreferrer');
    }

    private function isSafeUrl(string $url): bool
    {
        if ($url === '') {
            return false;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https', 'mailto'], true);
    }

    private function stripAllAttributes(DOMElement $element): void
    {
        while ($element->attributes->length > 0) {
            $attr = $element->attributes->item(0);
            if ($attr === null) {
                break;
            }
            $element->removeAttributeNode($attr);
        }
    }

    private function innerHtml(DOMDocument $dom, DOMElement $root): string
    {
        $html = '';
        foreach ($root->childNodes as $child) {
            $html .= (string) $dom->saveHTML($child);
        }

        return $html;
    }

    private function plainTextFromRoot(DOMElement $root): string
    {
        $segments = [];
        $inlineBuffer = '';

        $flushInline = static function () use (&$segments, &$inlineBuffer): void {
            if ($inlineBuffer !== '') {
                $segments[] = $inlineBuffer;
                $inlineBuffer = '';
            }
        };

        foreach ($root->childNodes as $child) {
            $this->collectSegments($child, $segments, $inlineBuffer, $flushInline);
        }
        $flushInline();

        return $this->normalizeLineEndings(implode("\n", $segments));
    }

    private function collectSegments(
        DOMNode $node,
        array &$segments,
        string &$inlineBuffer,
        callable $flushInline,
    ): void {
        if ($node->nodeType === XML_TEXT_NODE || $node->nodeType === XML_CDATA_SECTION_NODE) {
            $inlineBuffer .= $node->textContent;
            return;
        }

        if (! $node instanceof DOMElement) {
            return;
        }

        $tag = strtolower($node->tagName);
        if ($tag === 'br') {
            $inlineBuffer .= "\n";
            return;
        }

        if ($tag === 'hr') {
            $flushInline();
            return;
        }

        if (! in_array($tag, self::BLOCK_TAGS, true)) {
            foreach ($node->childNodes as $child) {
                $this->collectSegments($child, $segments, $inlineBuffer, $flushInline);
            }
            return;
        }

        $flushInline();

        if ($this->hasChildBlockElement($node)) {
            foreach ($node->childNodes as $child) {
                $this->collectSegments($child, $segments, $inlineBuffer, $flushInline);
            }
            $flushInline();
            return;
        }

        $blockBuffer = '';
        $noopFlush = static function (): void {};
        foreach ($node->childNodes as $child) {
            $this->collectSegments($child, $segments, $blockBuffer, $noopFlush);
        }
        $segments[] = $blockBuffer;
    }

    private function hasChildBlockElement(DOMElement $element): bool
    {
        foreach ($element->childNodes as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }
            if (in_array(strtolower($child->tagName), self::BLOCK_TAGS, true)) {
                return true;
            }
            if ($this->hasChildBlockElement($child)) {
                return true;
            }
        }

        return false;
    }
}

