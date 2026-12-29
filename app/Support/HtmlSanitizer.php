<?php

namespace App\Support;

use HTMLPurifier;
use HTMLPurifier_Config;

/**
 * Strict HTML allowlist sanitizer for editorial rich text (articles.body_html, pages.body_html).
 */
final class HtmlSanitizer
{
    private ?HTMLPurifier $purifier = null;

    public function clean(?string $dirtyHtml): string
    {
        if ($dirtyHtml === null || trim($dirtyHtml) === '') {
            return '';
        }

        return trim($this->getPurifier()->purify($dirtyHtml));
    }

    private function getPurifier(): HTMLPurifier
    {
        if ($this->purifier !== null) {
            return $this->purifier;
        }

        $cacheDir = storage_path('framework/cache/htmlpurifier');
        if (! is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }

        $config = HTMLPurifier_Config::createDefault();
        $config->set('Cache.SerializerPath', $cacheDir);
        $config->set('HTML.Allowed', implode(',', [
            'p',
            'br',
            'h2',
            'h3',
            'h4',
            'ul',
            'ol',
            'li',
            'strong',
            'b',
            'em',
            'i',
            'u',
            'a[href|target|rel]',
            'blockquote',
            'figure',
            'figcaption',
            'img[src|alt|width|height]',
            'table',
            'thead',
            'tbody',
            'tr',
            'th',
            'td',
            'iframe[src|width|height|frameborder|allowfullscreen]',
        ]));
        $config->set('HTML.SafeIframe', true);
        $config->set(
            'URI.SafeIframeRegexp',
            '%^(https?:)?//(www\.youtube\.com/embed/|www\.youtube-nocookie\.com/embed/|player\.vimeo\.com/video/)%'
        );
        $config->set('Attr.AllowedFrameTargets', ['_blank']);
        $config->set('HTML.Nofollow', false);
        $config->set('HTML.TargetNoopener', true);
        $config->set('HTML.TargetNoreferrer', true);
        $config->set('AutoFormat.RemoveEmpty', false);

        // Register HTML5 elements/attributes so HTMLPurifier accepts them cleanly.
        $def = $config->getHTMLDefinition(true);
        if ($def) {
            $def->addElement('figure', 'Block', 'Optional: (figcaption, Flow) | (Flow, figcaption) | Flow', 'Common');
            $def->addElement('figcaption', 'Inline', 'Flow', 'Common');
            $def->addAttribute('iframe', 'allowfullscreen', 'Bool');
        }

        $this->purifier = new HTMLPurifier($config);

        return $this->purifier;
    }
}
