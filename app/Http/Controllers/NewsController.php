<?php

namespace App\Http\Controllers;

use App\Models\News;
use Inertia\Inertia;
use Inertia\Response;

class NewsController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('News/Index', [
            'news' => News::visible()->latest('published_at')->paginate(12)->through(fn (News $n) => $n->toCard()),
        ]);
    }

    public function show(News $news): Response
    {
        abort_unless($news->is_published && $news->published_at?->isPast(), 404);

        return Inertia::render('News/Show', [
            'item' => [...$news->toCard(), 'body' => $news->body],
            'others' => News::visible()->whereKeyNot($news->id)->latest('published_at')->take(3)->get()->map->toCard(),
        ]);
    }
}
