<?php

namespace App\Support;

use HTMLPurifier;
use HTMLPurifier_Config;

/**
 * Strict HTML allowlist sanitizer for editorial rich text (articles, pages,
 * galleries, polls, and author bios).
 *
 * - Default clean(): allows rich newspaper formatting, inline styles, tables,
 *   callouts, collapsible details, and syntax code blocks (<pre><code>) while
 *   strictly stripping all XSS vectors (<script>, event handlers, javascript: URIs).
 * - cleanWithTrustedEmbeds(): super_admin-only mode that sanitizes surrounding
 *   editorial HTML while preserving explicit <style>, <script>, and
 *   .bm-live-embed blocks authored inside the Custom HTML/CSS/JS Code Studio.
 */
final class HtmlSanitizer
{
    private ?HTMLPurifier $purifier = null;

    public function clean(?string $dirtyHtml, bool $allowTrustedCode = false): string
    {
        if ($dirtyHtml === null || trim($dirtyHtml) === '') {
            return '';
        }

        if (! $allowTrustedCode) {
            return trim($this->getPurifier()->purify($dirtyHtml));
        }

        return $this->cleanWithTrustedEmbeds($dirtyHtml);
    }

    /**
     * Super-admin-only sanitization: preserves intentional <style>, <script>,
     * and live widget containers while purifying all standard editorial HTML.
     */
    public function cleanWithTrustedEmbeds(?string $dirtyHtml): string
    {
        if ($dirtyHtml === null || trim($dirtyHtml) === '') {
            return '';
        }

        $placeholders = [];
        $counter = 0;

        // 1. Protect explicit live embed containers (<div class="bm-live-embed" ...>...</div>)
        $protected = (string) preg_replace_callback(
            '/<div\b[^>]*class\s*=\s*["\'][^"\']*\bbm-live-embed\b[^"\']*["\'][^>]*>.*?<\/div>/is',
            function (array $match) use (&$placeholders, &$counter): string {
                $token = 'BMTRUSTEDEMBED'.($counter++).'TOKEN';
                $placeholders[$token] = $match[0];

                return "<p>{$token}</p>";
            },
            $dirtyHtml
        );

        // 2. Protect standalone <style> and <script> blocks authored by super_admin
        $protected = (string) preg_replace_callback(
            '/<(style|script)\b[^>]*>.*?<\/\1>/is',
            function (array $match) use (&$placeholders, &$counter): string {
                $token = 'BMTRUSTEDBLOCK'.($counter++).'TOKEN';
                $placeholders[$token] = $match[0];

                return "<p>{$token}</p>";
            },
            $protected
        );

        $cleaned = trim($this->getPurifier()->purify($protected));

        foreach ($placeholders as $token => $original) {
            $cleaned = str_replace(
                ["<p>{$token}</p>", $token],
                [$original, $original],
                $cleaned
            );
        }

        return trim($cleaned);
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
        $config->set('HTML.DefinitionID', 'banglamail-rich-editor');
        $config->set('HTML.DefinitionRev', 4);
        $config->set('HTML.Allowed', implode(',', [
            'p[style|class]',
            'div[style|class]',
            'span[style|class]',
            'br',
            'hr[style|class]',
            'h1[style|class]',
            'h2[style|class]',
            'h3[style|class]',
            'h4[style|class]',
            'h5[style|class]',
            'h6[style|class]',
            'ul[style|class]',
            'ol[style|class|start]',
            'li[style|class]',
            'strong',
            'b',
            'em',
            'i',
            'u',
            's',
            'del',
            'ins',
            'mark[style|class]',
            'small',
            'sub',
            'sup',
            'a[href|target|rel|style|class]',
            'blockquote[style|class]',
            'pre[class|style]',
            'code[class|style]',
            'figure[class|style]',
            'figcaption[class|style]',
            'img[src|alt|width|height|style|class]',
            'table[class|style]',
            'thead[class|style]',
            'tbody[class|style]',
            'tfoot[class|style]',
            'tr[class|style]',
            'th[colspan|rowspan|style|class]',
            'td[colspan|rowspan|style|class]',
            'details[open|class|style]',
            'summary[class|style]',
            'iframe[src|width|height|frameborder|allowfullscreen|class|style]',
        ]));
        $config->set('CSS.AllowedProperties', implode(',', [
            'color',
            'background-color',
            'background',
            'font-size',
            'font-weight',
            'font-style',
            'font-family',
            'text-align',
            'text-decoration',
            'line-height',
            'letter-spacing',
            'padding',
            'padding-top',
            'padding-right',
            'padding-bottom',
            'padding-left',
            'margin',
            'margin-top',
            'margin-right',
            'margin-bottom',
            'margin-left',
            'border',
            'border-top',
            'border-right',
            'border-bottom',
            'border-left',
            'border-color',
            'border-width',
            'border-style',
            'width',
            'max-width',
            'height',
            'list-style-type',
            'vertical-align',
            'float',
            'clear',
            'text-indent',
            'text-transform',
        ]));
        $config->set('Attr.AllowedClasses', null);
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

        // Register HTML5 editorial elements/attributes cleanly.
        $def = $config->maybeGetRawHTMLDefinition();
        if ($def) {
            $def->addElement('figure', 'Block', 'Optional: (figcaption, Flow) | (Flow, figcaption) | Flow', 'Common');
            $def->addElement('figcaption', 'Inline', 'Flow', 'Common');
            $def->addElement('mark', 'Inline', 'Inline', 'Common');
            $def->addElement('details', 'Block', 'Flow', 'Common', ['open' => 'Bool']);
            $def->addElement('summary', 'Inline', 'Inline', 'Common');
            $def->addAttribute('iframe', 'allowfullscreen', 'Bool');
        }

        $this->purifier = new HTMLPurifier($config);

        return $this->purifier;
    }
}
