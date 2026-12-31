<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ListsPosts;
use App\Support\LocalizedRoutes;
use App\Support\PostPresenter;
use Digbly\Core\Blog\Jobs\IncrementPostViews;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;

class PostController extends FrontendController
{
    use ListsPosts;

    public function show(string $slug): View|RedirectResponse
    {
        $post = $this->publishedPostsQuery()
            ->whereHas('translations', fn (Builder $query) => $query->where('slug', $slug))
            ->firstOrFail();

        if ($redirect = LocalizedRoutes::canonicalRedirect(request(), $post, 'posts')) {
            return $redirect;
        }

        IncrementPostViews::dispatch($post->getKey());

        $post->views++;

        $comments = $post->comments()
            ->approved()
            ->whereNull('parent_id')
            ->with(['replies' => fn ($query) => $query->approved()->with('author')])
            ->with('author')
            ->latest()
            ->paginate((int) config('frontend.per_page', 20))
            ->withQueryString()
            ->through(fn ($comment) => PostPresenter::comment($comment))
            ->toArray();

        return $this->render('frontend.pages.post', [
            'post' => PostPresenter::post($post, true),
            'comments' => $comments,
            'commentStatus' => session('comment_status'),
        ]);
    }
}
