<?php

namespace App\Http\Controllers;

use App\Support\LocalizedRoutes;
use Digbly\Core\Enums\PageStatus;
use Digbly\Core\Facades\PageTemplate;
use Digbly\Core\Models\Pages\Page;
use Digbly\Core\Support\HtmlSanitizer;
use Digbly\Core\Support\PageBlockRenderer;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PageController extends FrontendController
{
    public function show(string $slug, Request $request): View|RedirectResponse
    {
        $page = Page::query()
            ->with('translations')
            ->where('status', PageStatus::Published)
            ->whereHas('translations', fn (Builder $query) => $query->where('slug', $slug))
            ->firstOrFail();

        if ($redirect = LocalizedRoutes::canonicalRedirect($request, $page, '')) {
            return $redirect;
        }

        $translation = $page->translate(app()->getLocale()) ?? $page->translations()->first();

        $template = $page->template !== null ? PageTemplate::get($page->template) : null;
        $blocks = $template !== null ? app(PageBlockRenderer::class)->payload($page) : [];

        return $this->render('frontend.pages.page', [
            'heading' => $translation?->title,
            'metaDescription' => $translation?->description,
            'content' => $translation?->content === null
                ? null
                : app(HtmlSanitizer::class)->sanitize($translation->content),
            'template' => $template !== null ? [
                'key' => $template->key,
                'label' => $template->get('label'),
                'blocks' => $template->get('blocks') ?? [],
            ] : null,
            'blocks' => $blocks,
        ]);
    }
}
