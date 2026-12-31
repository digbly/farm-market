<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Resolves page metadata (meta description, Open Graph fields) from
 * page-specific copy, the localized site description, or a translated default.
 */
class PageMeta
{
    public static function description(?string $preferred = null): string
    {
        $preferred = self::clean($preferred);

        if ($preferred !== '') {
            return Str::limit($preferred, 160);
        }

        $siteDescription = self::clean((string) setting('description'));

        if ($siteDescription !== '') {
            return Str::limit($siteDescription, 160);
        }

        $fallback = __('frontend.meta_description');

        return is_string($fallback) && $fallback !== 'frontend.meta_description'
            ? Str::limit(self::clean($fallback), 160)
            : '';
    }

    public static function image(?string $url): string
    {
        $url = trim((string) $url);

        if ($url === '') {
            return '';
        }

        if (preg_match('#^https?://#i', $url) === 1 || str_starts_with($url, '//')) {
            return $url;
        }

        return url($url);
    }

    public static function ogLocale(?string $locale = null): string
    {
        $locale = str_replace('-', '_', strtolower((string) ($locale ?? app()->getLocale())));

        return match ($locale) {
            'en' => 'en_US',
            'vi' => 'vi_VN',
            default => $locale,
        };
    }

    public static function clean(?string $value): string
    {
        $value = html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $value));
    }
}
