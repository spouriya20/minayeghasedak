<?php

namespace App\Support;

/**
 * پاک‌سازی HTML ویرایشگر (Quill) قبل از ذخیره و قبل از نمایش با {!! !!}.
 *
 * روش «لیست سفید»: فقط تگ‌ها و ویژگی‌های شناخته‌شده می‌مانند. هر چیز دیگر
 * (script، iframe، onclick، style، لینک javascript: و ...) حذف می‌شود.
 */
class HtmlSanitizer
{
    /** تگ‌های مجاز */
    private const TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'blockquote', 'ul', 'ol', 'li',
        'h1', 'h2', 'h3', 'h4', 'a', 'img', 'span', 'hr', 'pre', 'code',
        'table', 'thead', 'tbody', 'tr', 'th', 'td', 'figure', 'figcaption',
    ];

    /** تگ‌هایی که با کل محتوایشان حذف می‌شوند (نه فقط خودشان) */
    private const DROP = [
        'script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'link', 'meta',
        'base', 'svg', 'math', 'textarea', 'select', 'option', 'frame', 'frameset', 'applet', 'noscript', 'template',
    ];

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);

        if ($html === '') {
            return '';
        }

        $previous = libxml_use_internal_errors(true);

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML('<?xml encoding="UTF-8"><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->getElementsByTagName('div')->item(0);

        if (! $root) {
            return '';
        }

        self::walk($root);

        $output = '';

        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    private static function walk(\DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node->nodeType === XML_TEXT_NODE) {
                continue;
            }

            if ($node->nodeType !== XML_ELEMENT_NODE) {
                // کامنت، CDATA، دستورهای پردازشی
                $parent->removeChild($node);
                continue;
            }

            $tag = strtolower($node->nodeName);

            if (in_array($tag, self::DROP, true)) {
                $parent->removeChild($node);
                continue;
            }

            self::walk($node);

            if (! in_array($tag, self::TAGS, true)) {
                // تگ ناشناخته: خودش برداشته می‌شود ولی متن داخلش می‌ماند
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }

                $parent->removeChild($node);
                continue;
            }

            self::cleanAttributes($node, $tag);
        }
    }

    private static function cleanAttributes(\DOMElement $node, string $tag): void
    {
        $names = [];

        foreach ($node->attributes as $attribute) {
            $names[] = $attribute->nodeName;
        }

        foreach ($names as $name) {
            $lower = strtolower($name);
            $value = trim((string) $node->getAttribute($name));
            $keep = null;

            if ($tag === 'a' && $lower === 'href' && self::safeUrl($value, true)) {
                $keep = $value;
            } elseif ($tag === 'a' && $lower === 'title') {
                $keep = Clean::text($value, 150);
            } elseif ($tag === 'a' && $lower === 'target' && $value === '_blank') {
                $keep = '_blank';
            } elseif ($tag === 'img' && $lower === 'src' && self::safeUrl($value, false)) {
                $keep = $value;
            } elseif ($tag === 'img' && in_array($lower, ['alt', 'title'], true)) {
                $keep = Clean::text($value, 200);
            } elseif ($tag === 'img' && in_array($lower, ['width', 'height'], true) && preg_match('/^[0-9]{1,4}$/', $value)) {
                $keep = $value;
            } elseif ($lower === 'class') {
                // فقط کلاس‌های خود Quill (تراز، جهت متن، اندازه) مجازند
                $classes = array_filter(preg_split('/\s+/', $value) ?: [], fn ($c) => preg_match('/^ql-[a-z0-9-]{1,30}$/', $c));
                $keep = $classes ? implode(' ', $classes) : null;
            } elseif ($lower === 'dir' && in_array($value, ['rtl', 'ltr'], true)) {
                $keep = $value;
            }

            $node->removeAttribute($name);

            if ($keep !== null && $keep !== '') {
                $node->setAttribute($lower, $keep);
            }
        }

        if ($tag === 'a' && $node->hasAttribute('href')) {
            $node->setAttribute('rel', 'noopener noreferrer nofollow');
        }

        if ($tag === 'img') {
            $node->setAttribute('loading', 'lazy');
        }
    }

    /** فقط http/https (و برای لینک: mailto/tel)، مسیرهای نسبی داخل سایت و #لنگر */
    private static function safeUrl(string $url, bool $isLink): bool
    {
        if ($url === '' || strlen($url) > 2000) {
            return false;
        }

        // کاراکترهای کنترلی/فاصله‌ی داخل آدرس برای دورزدن «javascript:» استفاده می‌شوند
        if (preg_match('/[\x00-\x20\x7F]/', $url)) {
            return false;
        }

        $schemes = $isLink ? '(https?:|mailto:|tel:|#)' : '(https?:)';

        return (bool) preg_match('~^(' . $schemes . '|/(?!/))~i', $url);
    }
}
