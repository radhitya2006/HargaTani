<?php

namespace App\Http\Controllers;

use App\Models\NewsArticle;
use App\Models\NewsFeedStatus;
use App\Services\AgricultureNews;
use App\Services\GeminiAssistant;
use App\Services\NewsImpact;
use App\Support\NewsTopics;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class NewsController extends Controller
{
    public function index(Request $request, AgricultureNews $news): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'], 'sumber' => ['nullable', Rule::in(array_keys(config('news.sources')))],
            'kategori' => ['nullable', Rule::in(array_keys(NewsTopics::CATEGORIES))], 'komoditas' => ['nullable', Rule::in(array_keys(NewsTopics::COMMODITIES))],
        ]);
        $news->refreshIfDue();
        $query = NewsArticle::query()->activeSources()->where('published_at', '<=', now());
        foreach (['sumber' => 'source', 'kategori' => 'category'] as $key => $column) {
            if (! empty($filters[$key])) {
                $query->where($column, $filters[$key]);
            }
        }
        if (! empty($filters['komoditas'])) {
            $query->whereJsonContains('commodities', $filters['komoditas']);
        }
        if (! empty($filters['q'])) {
            $search = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filters['q']);
            $query->where(fn ($q) => $q->where('title', 'like', '%'.$search.'%')->orWhere('excerpt', 'like', '%'.$search.'%'));
        }

        return view('news.index', ['articles' => $query->latest('published_at')->latest('id')->paginate(12)->withQueryString(),
            'filters' => $filters, 'sources' => config('news.sources'), 'statuses' => NewsFeedStatus::query()->get()->keyBy('source')]);
    }

    public function show(NewsArticle $article, NewsImpact $impact): View
    {
        abort_if($article->published_at->isFuture() || ! config('news.sources.'.$article->source), 404);
        $context = $impact->context($article);

        return view('news.show', ['article' => $article, 'context' => $context, 'analysis' => $impact->current($article, $context) ? $article->analysis : null,
            'aiAvailable' => GeminiAssistant::available(), 'source' => config('news.sources.'.$article->source),
            'related' => NewsArticle::query()->activeSources()->whereKeyNot($article->id)->where('category', $article->category)->where('published_at', '<=', now())->latest('published_at')->limit(3)->get()]);
    }

    public function analyze(Request $request, NewsArticle $article, NewsImpact $impact, GeminiAssistant $assistant): JsonResponse|RedirectResponse
    {
        abort_if($article->published_at->isFuture() || ! config('news.sources.'.$article->source), 404);
        try {
            $analysis = $impact->generate($article, $assistant);
        } catch (HttpException $exception) {
            return $request->expectsJson()
                ? response()->json(['message' => $exception->getMessage()], $exception->getStatusCode())->header('Cache-Control', 'no-store')
                : redirect(route('news.show', $article).'#analisis')->with('news_error', $exception->getMessage());
        }
        if (! $request->expectsJson()) {
            return redirect(route('news.show', $article).'#analisis');
        }
        $html = view('news.analysis', ['analysis' => $analysis, 'article' => $article])->render();

        return response()->json(['html' => $html])->header('Cache-Control', 'no-store');
    }

    public function sync(AgricultureNews $news): RedirectResponse
    {
        try {
            $results = $news->sync();
            $successes = count(array_filter($results, fn (array $result): bool => $result['ok']));

            return to_route('news.index')->with('news_status', $successes.' dari '.count($results).' sumber berhasil diperiksa. Berita tersimpan tetap tersedia.');
        } catch (RuntimeException $exception) {
            return to_route('news.index')->with('news_status', $exception->getMessage());
        }
    }
}
