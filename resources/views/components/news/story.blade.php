@props(['article', 'featured' => false])
<article {{ $attributes->class(['news-story', 'news-story-featured' => $featured]) }}>
    <a href="{{ route('news.show', $article) }}" class="news-photo" tabindex="-1" aria-hidden="true">
        <img src="{{ $article->image_url ?: $article->fallbackImage() }}" data-fallback="{{ $article->fallbackImage() }}" alt="" width="900" height="600" loading="lazy" referrerpolicy="no-referrer" onerror="if (this.src !== this.dataset.fallback) { this.src = this.dataset.fallback; this.closest('article').querySelector('[data-news-image-label]').hidden = false }">
    </a>
    <div class="news-story-copy">
        <p class="news-image-label" data-news-image-label @if($article->image_url) hidden @endif>Ilustrasi pertanian · bukan foto peristiwa</p>
        <div class="news-meta"><span>{{ config('news.sources.'.$article->source.'.name') }}</span><time datetime="{{ $article->published_at->toIso8601String() }}">{{ $article->published_at->timezone('Asia/Makassar')->translatedFormat('j M Y, H:i') }} WITA</time></div>
        <h2><a href="{{ route('news.show', $article) }}">{{ $article->title }}</a></h2>
        <p>{{ \Illuminate\Support\Str::limit($article->excerpt, $featured ? 250 : 150) }}</p>
        <div class="news-story-bottom"><span class="news-category">{{ \App\Support\NewsTopics::CATEGORIES[$article->category] }}</span><a class="news-read" href="{{ route('news.show', $article) }}">Baca &amp; pahami dampaknya <flux:icon.arrow-up-right class="size-4" /></a></div>
    </div>
</article>
