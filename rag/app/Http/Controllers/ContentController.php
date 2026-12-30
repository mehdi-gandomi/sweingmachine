<?php

namespace App\Http\Controllers;

use App\Models\KnowledgeArticle;
use App\Models\KnowledgeTutorial;

class ContentController extends Controller
{
    public function articles()
    {
        $items = KnowledgeArticle::where('status', 'published')->with('cover')->latest('updated_at')->get()
            ->map(fn ($a) => (object) [
                'title' => $a->title, 'summary' => $a->summary, 'category' => $a->category,
                'url' => url('/articles/'.$a->slug),
                'cover_path' => $a->cover?->media_path ? '/knowledge-media/'.$a->cover->id.'/'.basename($a->cover->media_path) : null,
            ]);

        return view('content-list', ['title' => __('content.articles_title'), 'items' => $items, 'kind' => 'articles']);
    }

    public function tutorials()
    {
        $items = KnowledgeTutorial::where('active', true)->where('status', 'published')
            ->withCount('steps')->latest('updated_at')->get()
            ->map(fn ($t) => (object) [
                'title' => $t->title, 'summary' => $t->description, 'category' => $t->category,
                'url' => url('/tutorials/'.$t->slug), 'cover_path' => null,
            ]);

        return view('content-list', ['title' => __('content.tutorials_title'), 'items' => $items, 'kind' => 'tutorials']);
    }

    public function article(string $slug)
    {
        $article = KnowledgeArticle::where('slug', $slug)->where('status', 'published')->with('cover')->firstOrFail();

        return view('content-article', ['article' => $article]);
    }

    public function tutorial(string $slug)
    {
        $tutorial = KnowledgeTutorial::where('slug', $slug)->where('active', true)->where('status', 'published')->with(['steps.sources', 'mainVideo'])->firstOrFail();

        return view('content-tutorial', ['tutorial' => $tutorial]);
    }
}
