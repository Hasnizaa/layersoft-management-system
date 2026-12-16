<?php

namespace App\Services;

use Illuminate\Support\Str;

class HtmlSanitizer
{
    /**
     * Sanitize rich-text HTML. Allows only basic formatting tags/attributes.
     */
    public function sanitize(?string $html): string
    {
        $html = (string) $html;
        if (trim($html) === '') {
            return '';
        }

        // Prefer HTMLPurifier if installed.
        if (class_exists(\HTMLPurifier::class) && class_exists(\HTMLPurifier_Config::class)) {
            $config = \HTMLPurifier_Config::createDefault();
            $config->set('Cache.SerializerPath', storage_path('app/htmlpurifier'));
            $config->set('HTML.Allowed', 'p,br,b,strong,i,em,u,ul,ol,li,a[href|title|target|rel],h2,h3,h4,blockquote,hr');
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
            $config->set('AutoFormat.RemoveEmpty', true);
            $purifier = new \HTMLPurifier($config);
            $clean = $purifier->purify($html);
            return $this->enforceLinkRel((string) $clean);
        }

        // Fallback: strip to allowlist and remove dangerous attributes/protocols.
        $allowed = '<p><br><b><strong><i><em><u><ul><ol><li><a><h2><h3><h4><blockquote><hr>';
        $clean = strip_tags($html, $allowed);

        // Drop event handlers, style, and javascript/data/vbscript URLs.
        $clean = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;
        $clean = preg_replace('/\sstyle\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;
        $clean = preg_replace_callback('/\shref\s*=\s*("([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', function ($m) {
            $url = $m[2] !== '' ? $m[2] : ($m[3] !== '' ? $m[3] : $m[4]);
            $decoded = html_entity_decode(trim($url), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $allowed = preg_match('/^(https?:|mailto:|\/|#)/i', $decoded) === 1;
            if (! $allowed) {
                return ' href="#"';
            }
            $safe = e($decoded);
            return ' href="'.$safe.'"';
        }, $clean) ?? $clean;

        // Only allow href/title/target/rel on <a>; remove other attributes.
        $clean = preg_replace_callback('/<(\/?)([a-z0-9]+)([^>]*)>/i', function ($m) {
            $tag = strtolower($m[2]);
            $closing = $m[1] === '/';
            if ($closing) {
                return "</{$tag}>";
            }
            if ($tag !== 'a') {
                return "<{$tag}>";
            }
            $attrs = $m[3];
            $href = '';
            if (preg_match('/\shref\s*=\s*"([^"]*)"/i', $attrs, $hm)) {
                $href = $hm[1];
            }
            $title = '';
            if (preg_match('/\stitle\s*=\s*"([^"]*)"/i', $attrs, $tm)) {
                $title = ' title="'.e($tm[1]).'"';
            }
            $hrefAttr = $href !== '' ? ' href="'.e($href).'"' : '';
            $rel = $hrefAttr !== '' ? ' rel="noopener noreferrer" target="_blank"' : '';
            return "<a{$hrefAttr}{$title}{$rel}>";
        }, $clean) ?? $clean;

        return $this->enforceLinkRel($clean);
    }

    private function enforceLinkRel(string $html): string
    {
        // Ensure external links have safe rel/target.
        return preg_replace_callback('/<a\b([^>]*)>/i', function ($m) {
            $attrs = $m[1];
            if (! preg_match('/\bhref\s*=\s*("([^"]*)"|\'([^\']*)\')/i', $attrs)) {
                return '<a'.$attrs.'>';
            }
            if (! preg_match('/\btarget\s*=/i', $attrs)) {
                $attrs .= ' target="_blank"';
            }
            if (preg_match('/\brel\s*=\s*("([^"]*)"|\'([^\']*)\')/i', $attrs, $rm)) {
                $rel = $rm[2] !== '' ? $rm[2] : $rm[3];
                $tokens = collect(preg_split('/\s+/', trim($rel)) ?: [])->filter();
                foreach (['noopener', 'noreferrer'] as $need) {
                    if (! $tokens->contains($need)) {
                        $tokens->push($need);
                    }
                }
                $attrs = preg_replace('/\brel\s*=\s*("([^"]*)"|\'([^\']*)\')/i', 'rel="'.$tokens->implode(' ').'"', $attrs) ?? $attrs;
            } else {
                $attrs .= ' rel="noopener noreferrer"';
            }
            return '<a'.$attrs.'>';
        }, $html) ?? $html;
    }
}
