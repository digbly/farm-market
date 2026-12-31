<?php

namespace App\Support\MenuSources;

use Digbly\Core\Blog\Models\Category;
use Digbly\Core\Blog\Models\CategoryTranslation;

/**
 * Menu builder source for blog categories. Adds the localized public URL.
 */
class BlogCategoryMenuSource extends Category
{
    protected $translationModel = CategoryTranslation::class;

    public function getUrl(): ?string
    {
        $translation = $this->translate(app()->getLocale()) ?: $this->translations->first();

        if (! $translation?->slug) {
            return null;
        }

        return home_url('categories/'.$translation->slug, app()->getLocale());
    }
}
