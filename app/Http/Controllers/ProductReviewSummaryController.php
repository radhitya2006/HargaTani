<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\GeminiAssistant;
use App\Support\ProductReviews;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

final class ProductReviewSummaryController extends Controller
{
    public function __invoke(Product $product, GeminiAssistant $assistant): JsonResponse
    {
        Gate::authorize('view', $product);
        $sample = ProductReviews::sample($product);
        if ($sample === []) {
            return response()->json(['message' => 'Belum ada komentar untuk dirangkum.'], 422);
        }
        if (! GeminiAssistant::available()) {
            return response()->json(['message' => 'AI belum tersedia. Rating dan ulasan tetap bisa dibaca.'], 503);
        }
        // Only review content and ratings go to Gemini, without account, order or contact fields.
        $context = array_map(fn (array $review): array => ['rating' => $review['rating'], 'comment' => $review['comment']], $sample);
        $cacheKey = 'product-review-summary:v2:'.$product->id.':'.hash('sha256', json_encode([
            config('services.gemini.model'), $context,
        ], JSON_THROW_ON_ERROR));
        $answer = Cache::get($cacheKey);
        if (! is_array($answer)) {
            $answer = $assistant->summarizeProductReviews($context);
            if ($answer !== null) {
                Cache::put($cacheKey, $answer, now()->addHour());
            }
        }
        if ($answer === null) {
            return response()->json(['message' => 'Layanan AI sedang bermasalah. Coba lagi sebentar; ulasan tetap bisa dibaca.'], 503);
        }
        $evidence = [];
        foreach ($answer['evidence_ids'] as $id) {
            $evidence[] = [
                'label' => 'Pesanan #'.$sample[$id]['order_id'].' · '.$sample[$id]['rating'].'/5',
                'url' => route('orders.show', $sample[$id]['order_id']).'#ulasan',
            ];
        }

        return response()->json([
            'summary' => $answer['summary'], 'next_step' => $answer['next_step'],
            'evidence' => $evidence, 'sample_count' => count($sample), 'ai_generated' => true,
        ])->header('Cache-Control', 'private, no-store');
    }
}
