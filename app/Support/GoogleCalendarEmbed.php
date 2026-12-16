<?php

namespace App\Support;

class GoogleCalendarEmbed
{
    /**
     * Accepts a raw embed src URL OR a full iframe embed code and returns the src URL.
     */
    public static function normalize(?string $value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }

        // If a full iframe tag was pasted, extract the src attribute.
        if (preg_match('/<iframe\b[^>]*\bsrc\s*=\s*(["\'])(.*?)\1/i', $value, $m) === 1) {
            $value = html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        } elseif (preg_match('/\bsrc\s*=\s*(["\'])(.*?)\1/i', $value, $m) === 1) {
            $value = html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        $value = trim($value);

        // Only allow Google Calendar embed URLs.
        $parts = parse_url($value);
        if (! is_array($parts)) {
            return '';
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');

        $allowedHost = in_array($host, ['calendar.google.com', 'www.calendar.google.com'], true);
        $allowedPath = str_starts_with($path, '/calendar/embed');

        if ($scheme !== 'https' || ! $allowedHost || ! $allowedPath) {
            return '';
        }

        return $value;
    }
}
