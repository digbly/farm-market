<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Editable storefront copy. A value saved in the customizer wins; otherwise the
 * translated default for the active language is used.
 */
class StoreContent
{
    public const HERO_SLIDES = 3;

    public const PROCESS_STEPS = 6;

    /**
     * Theme settings holding copy, keyed by name, mapped to their control type.
     */
    public const TEXTS = [
        'announcement' => 'text',
        'address' => 'text',
        'opening_hours' => 'text',
        'hero_title' => 'text',
        'hero_subtitle' => 'textarea',
        'hero_cta_label' => 'text',
        'hero_title_2' => 'text',
        'hero_subtitle_2' => 'textarea',
        'hero_cta_label_2' => 'text',
        'hero_title_3' => 'text',
        'hero_subtitle_3' => 'textarea',
        'hero_cta_label_3' => 'text',
        'spotlight_point_1' => 'text',
        'spotlight_point_2' => 'text',
        'spotlight_point_3' => 'text',
        'process_title_1' => 'text',
        'process_text_1' => 'textarea',
        'process_title_2' => 'text',
        'process_text_2' => 'textarea',
        'process_title_3' => 'text',
        'process_text_3' => 'textarea',
        'process_title_4' => 'text',
        'process_text_4' => 'textarea',
        'process_title_5' => 'text',
        'process_text_5' => 'textarea',
        'process_title_6' => 'text',
        'process_text_6' => 'textarea',
        'assurance_1' => 'text',
        'assurance_2' => 'text',
        'assurance_3' => 'text',
        'assurance_4' => 'text',
        'service_1_title' => 'text',
        'service_1_text' => 'textarea',
        'service_2_title' => 'text',
        'service_2_text' => 'textarea',
        'service_3_title' => 'text',
        'service_3_text' => 'textarea',
        'service_4_title' => 'text',
        'service_4_text' => 'textarea',
        'footer_support_title' => 'text',
        'footer_policy_title' => 'text',
        'footer_services_title' => 'text',
        'footer_services_text' => 'textarea',
        'footer_note' => 'text',
    ];

    public static function text(string $key): string
    {
        $value = theme_setting($key);

        return is_string($value) && trim($value) !== ''
            ? $value
            : (string) __('frontend.default_'.$key);
    }

    /**
     * A count saved in the customizer, clamped to a sensible range.
     */
    public static function count(string $key, int $default, int $max = 24): int
    {
        $value = (int) theme_setting($key);

        return $value > 0 ? min($value, $max) : $default;
    }

    /**
     * Localize the seeded shipping rate names while keeping custom admin-authored
     * names unchanged when no translation exists.
     */
    public static function shippingRateLabel(?string $name): string
    {
        $name = trim((string) $name);

        if ($name === '') {
            return '';
        }

        $key = 'frontend.shipping_rate_'.str_replace('-', '_', Str::slug($name));
        $translated = __($key);

        return is_string($translated) && $translated !== $key ? $translated : $name;
    }

    /**
     * Turn a customizer link (path or absolute URL) into an href.
     */
    public static function link(string $key, string $fallback): string
    {
        $url = (string) (theme_setting($key) ?: $fallback);

        return preg_match('#^(https?:|mailto:|tel:)#i', $url) === 1 ? $url : home_url(ltrim($url, '/'));
    }
}
