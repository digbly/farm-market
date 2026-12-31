<?php

namespace App\Support;

use Digbly\Core\Blog\Models\CategoryTranslation as BlogCategoryTranslation;
use Digbly\Core\Blog\Models\PostTranslation;
use Digbly\Core\Models\Language;
use Digbly\Core\Models\Pages\PageTranslation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Ecommerce\Models\CategoryTranslation as ProductCategoryTranslation;
use Modules\Ecommerce\Models\ProductTranslation;

/**
 * Locale-aware public URL helpers: canonical URLs, language-switcher links and
 * redirects that keep translated slugs aligned with the active language.
 */
class LocalizedRoutes
{
    /**
     * Build the canonical URL for the current request. Query strings used only
     * for pagination stay on the canonical URL; filter/sort parameters do not.
     */
    public static function canonical(Request $request): string
    {
        $url = $request->url();
        $page = $request->query('page');

        if (is_string($page) && ctype_digit($page) && (int) $page > 1) {
            $url .= '?page='.((int) $page);
        }

        return $url;
    }

    /**
     * @return array<string, string>
     */
    public static function alternates(Request $request): array
    {
        if (setting('multiple_language', 'none') !== 'prefix') {
            return [];
        }

        $languages = Language::languages();

        if ($languages->count() <= 1) {
            return [];
        }

        $urls = [];

        foreach ($languages as $code => $language) {
            $urls[(string) $code] = self::alternateUrl($request, (string) $code);
        }

        return $urls;
    }

    /**
     * Build the equivalent URL for the requested locale, translating entity
     * slugs when the current route points at a product, category, post or page.
     */
    public static function alternateUrl(Request $request, string $locale): string
    {
        $route = $request->route();
        $name = $route?->getName();
        $slug = $route?->parameter('slug');

        if (is_string($name) && is_string($slug) && $slug !== '') {
            $base = preg_replace('/^frontend(?:\.locale)?\./', '', $name);
            $prefix = is_string($base) ? self::entityPrefix($base) : null;

            if ($prefix !== null) {
                $translated = self::translatedSlug($base, $slug, $locale);

                if (is_string($translated) && $translated !== '') {
                    $path = $prefix !== '' ? $prefix.'/'.$translated : $translated;

                    return self::withQuery(home_url($path, $locale), $request);
                }
            }
        }

        $segments = $request->segments();
        $languages = Language::languages();

        if ($segments !== [] && $languages->has($segments[0])) {
            array_shift($segments);
        }

        return self::withQuery(home_url(implode('/', $segments), $locale), $request);
    }

    /**
     * Redirect a request whose slug belongs to another locale's translation to
     * the current locale's canonical slug (301). Returns null when matched.
     */
    public static function canonicalRedirect(Request $request, Model $entity, string $prefix): ?RedirectResponse
    {
        $locale = app()->getLocale();
        $translations = $entity->relationLoaded('translations')
            ? $entity->translations
            : $entity->translations()->get();
        $translation = $translations->firstWhere('locale', $locale);
        $canonicalSlug = $translation?->slug;
        $currentSlug = $request->route('slug');

        if (! is_string($canonicalSlug) || $canonicalSlug === ''
            || ! is_string($currentSlug) || $canonicalSlug === $currentSlug) {
            return null;
        }

        $path = $prefix !== '' ? $prefix.'/'.$canonicalSlug : $canonicalSlug;

        return redirect()->to(self::withQuery(home_url($path, $locale), $request), 301);
    }

    protected static function entityPrefix(string $routeName): ?string
    {
        return match ($routeName) {
            'collections.show' => 'collections',
            'products.show' => 'products',
            'categories.show' => 'categories',
            'posts.show' => 'posts',
            'pages.show' => '',
            default => null,
        };
    }

    protected static function translatedSlug(string $routeName, string $slug, string $locale): ?string
    {
        return match ($routeName) {
            'collections.show' => self::translationSlug(
                ProductCategoryTranslation::query()->where('slug', $slug)->first(),
                ProductCategoryTranslation::class,
                'category_id',
                $locale
            ),
            'products.show' => self::translationSlug(
                ProductTranslation::query()->where('slug', $slug)->first(),
                ProductTranslation::class,
                'product_id',
                $locale
            ),
            'categories.show' => self::translationSlug(
                BlogCategoryTranslation::query()->where('slug', $slug)->first(),
                BlogCategoryTranslation::class,
                'post_category_id',
                $locale
            ),
            'posts.show' => self::translationSlug(
                PostTranslation::query()->where('slug', $slug)->first(),
                PostTranslation::class,
                'post_id',
                $locale
            ),
            'pages.show' => self::translationSlug(
                PageTranslation::query()->where('slug', $slug)->first(),
                PageTranslation::class,
                'page_id',
                $locale
            ),
            default => null,
        };
    }

    /**
     * @param  class-string<Model>  $translationClass
     */
    protected static function translationSlug(?Model $translation, string $translationClass, string $foreignKey, string $locale): ?string
    {
        if ($translation === null) {
            return null;
        }

        $slug = $translationClass::query()
            ->where($foreignKey, $translation->getAttribute($foreignKey))
            ->where('locale', $locale)
            ->value('slug');

        return is_string($slug) && $slug !== '' ? $slug : null;
    }

    protected static function withQuery(string $url, Request $request): string
    {
        $query = $request->getQueryString();

        return $query ? $url.'?'.$query : $url;
    }
}
