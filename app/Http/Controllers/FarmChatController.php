<?php

namespace App\Http\Controllers;

use App\Services\GeminiAssistant;
use App\Services\PihpsBaliPrices;
use App\Support\FarmChatGuard;
use App\Support\MarketPriceSeries;
use App\Support\MarketRegionQuestion;
use App\Support\NewsTopics;
use App\Support\PriceCommodities;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class FarmChatController extends Controller
{
    public function show(): View
    {
        return view('farm-chat.index', ['chatMessages' => []]);
    }

    public function ask(Request $request, GeminiAssistant $assistant): JsonResponse|View
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:600'],
            'history' => ['sometimes', 'array', 'max:6'],
            'history.*' => ['array:role,content'],
            'history.*.role' => ['required', Rule::in(['user', 'assistant'])],
            'history.*.content' => ['required', 'string', 'max:2200'],
        ], ['question.required' => 'Tulis pertanyaan tentang pertanian terlebih dahulu.', 'question.max' => 'Pertanyaan maksimal 600 karakter.']);
        $question = trim($data['question']);
        $history = $data['history'] ?? [];
        $blocked = FarmChatGuard::blocked($question) || array_any($history, fn (array $message): bool => FarmChatGuard::blocked($message['content']));
        $reply = ['allowed' => false, 'ai_generated' => false, 'text' => FarmChatGuard::REFUSAL, 'suggestions' => ['Bagaimana merawat tanaman cabai?', 'Bagaimana memilih hasil panen segar?'], 'references' => [], 'links' => []];
        $status = 200;
        if (! $blocked) {
            $prices = $this->prices($question);
            $context = [
                'question' => $question, 'history_untrusted' => $history,
                'user_role' => $request->user()?->role->value ?? 'tamu',
                'today_wita' => now('Asia/Makassar')->toDateString(), 'retail_price_reference' => $prices,
                'product_facts' => ['Pantauan harga eceran PIHPS di Bali dan wilayah pantauan.', 'Katalog hasil panen dengan harga jual dan stok dari petani.', 'Pembeli memesan dari detail produk; pembayaran disepakati langsung.', 'Petani memiliki produk, jurnal, cuaca dan pantauan lahan.', 'Kalkulator biaya/harga jual tersedia untuk tamu, petani dan admin; bukan ruang pembeli.', 'Berita pertanian memiliki sumber dan penjelasan dampak AI.'],
            ];
            $answer = $assistant->answerFarmQuestion($context);
            if ($answer === null) {
                if (! GeminiAssistant::available() && $prices !== []) {
                    $reply = ['allowed' => true, 'ai_generated' => false, 'text' => 'Berikut acuan harga dari pengamatan PIHPS. AI umum belum dikonfigurasi, tetapi angka sumber tetap bisa dibaca.', 'suggestions' => [], 'references' => $prices, 'links' => $this->links()];
                } else {
                    $status = 503;
                    $reply['text'] = GeminiAssistant::available() ? 'Asisten AI belum berhasil menjawab. Coba lagi sebentar; harga pasar dan fitur HargaTani tetap dapat dibuka.' : 'Asisten AI belum dikonfigurasi. Harga pasar dan hasil panen tetap dapat dibuka.';
                    $reply['links'] = $this->links();
                }
            } elseif ($answer['allowed']) {
                $reply = ['allowed' => true, 'ai_generated' => true, 'text' => $answer['answer'], 'suggestions' => $answer['suggestions'], 'references' => $prices, 'links' => $this->links()];
            }
        }
        if (! $request->expectsJson()) {
            return view('farm-chat.index', ['chatMessages' => [['role' => 'user', 'text' => $question], ['role' => 'assistant', 'text' => $reply['text'], 'references' => $reply['references']]]]);
        }

        return response()->json($reply, $status)->header('Cache-Control', 'private, no-store');
    }

    /** @return list<array<string, mixed>> */
    private function prices(string $question): array
    {
        if (preg_match('/\\b(?:harga|mahal|murah|rupiah)\\b/iu', $question) !== 1) {
            return [];
        }
        $groups = NewsTopics::commodities($question);
        $codes = $groups === [] && preg_match('/harga\\s+(?:pasar|pangan)|komoditas/iu', $question) ? array_keys(PriceCommodities::ALL) : NewsTopics::priceCodes($groups);
        $scope = MarketRegionQuestion::scope($question);
        $region = $scope !== null && isset(PihpsBaliPrices::REGIONS[$scope]) ? $scope : 'bali';
        $prices = [];
        foreach ($codes as $code) {
            $series = MarketPriceSeries::forCommodity($code, null, $region);
            $latest = $series['latest'];
            $prices[] = ['name' => PriceCommodities::ALL[$code]['name'], 'region' => PihpsBaliPrices::REGIONS[$region]['name'],
                'value' => $latest ? 'Rp'.number_format($latest['price'], 0, ',', '.').'/kg' : 'Belum ada pengamatan',
                'date' => $latest ? $latest['date']->toDateString() : null,
                'date_label' => $latest ? $latest['date']->translatedFormat('j F Y') : 'Tanggal pengamatan belum tersedia',
                'stale' => $series['isStale'], 'source' => 'PIHPS Bank Indonesia'];
        }

        return $prices;
    }

    /** @return list<array{label: string, url: string}> */
    private function links(): array
    {
        $links = [['label' => 'Pantau harga', 'url' => route('market.monitor')], ['label' => 'Hasil panen', 'url' => route('catalog.index')], ['label' => 'Berita pertanian', 'url' => route('news.index')]];
        if (Gate::allows('use-selling-price-calculator')) {
            $links[] = ['label' => 'Kalkulator', 'url' => route('calculator.show')];
        }

        return $links;
    }
}
