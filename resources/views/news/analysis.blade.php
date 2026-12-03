<div class="news-analysis-content">
    <div class="news-analysis-heading"><h3 tabindex="-1">{{ \App\Services\NewsImpact::DIRECTIONS[$analysis['direction']] }}</h3><span class="news-category">Keyakinan {{ $analysis['confidence'] }}</span></div>
    <p class="news-analysis-summary">{{ $analysis['summary'] }}</p>
    <div class="news-analysis-columns"><section><h4>Bagaimana pengaruhnya?</h4><ul>@foreach($analysis['mechanisms'] as $text)<li>{{ $text }}</li>@endforeach</ul></section><section><h4>Yang perlu dipantau</h4><ul>@foreach($analysis['watch_items'] as $text)<li>{{ $text }}</li>@endforeach</ul></section></div>
    <section class="news-bali-context"><h4>Relevansi untuk Bali</h4><p>{{ $analysis['bali_relevance'] }}</p></section>
    <section><h4>Batas penjelasan</h4><ul>@foreach($analysis['limitations'] as $text)<li>{{ $text }}</li>@endforeach</ul></section>
    <p class="news-analysis-footnote">Dibantu AI · {{ $article->analyzed_at->timezone('Asia/Makassar')->translatedFormat('j F Y, H:i') }} WITA. Analisis berdasarkan judul, cuplikan RSS, dan acuan yang tersedia. Ini kemungkinan mekanisme, bukan ramalan harga atau bukti bahwa berita menyebabkan perubahan harga.</p>
</div>
