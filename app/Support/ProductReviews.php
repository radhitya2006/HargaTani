<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderReview;
use App\Models\Product;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

final class ProductReviews
{
    public const AI_LIMIT = 20;

    /** @return HasManyThrough<OrderReview, Order, Product> */
    public static function query(Product $product): HasManyThrough
    {
        return $product->reviews()->where('orders.status', OrderStatus::Completed->value)
            ->where('orders.farmer_id', $product->farmer_id);
    }

    /** @return array{count: int, average: float|null, comments: int} */
    public static function overview(Product $product): array
    {
        $stats = self::query($product)->getQuery()->toBase()
            ->selectRaw("COUNT(*) AS total, AVG(order_reviews.rating) AS average, SUM(CASE WHEN TRIM(COALESCE(order_reviews.comment, '')) <> '' THEN 1 ELSE 0 END) AS comments")
            ->first();

        return [
            'count' => (int) ($stats->total ?? 0),
            'average' => isset($stats->average) ? round((float) $stats->average, 1) : null,
            'comments' => (int) ($stats->comments ?? 0),
        ];
    }

    /** @return array<string, array{order_id: int, rating: int, comment: string}> */
    public static function sample(Product $product): array
    {
        $reviews = self::query($product)->whereNotNull('order_reviews.comment')
            ->whereRaw("TRIM(order_reviews.comment) <> ''")
            ->latest('order_reviews.created_at')->orderByDesc('order_reviews.id')->limit(self::AI_LIMIT)->get();
        $sample = [];
        foreach ($reviews as $review) {
            $sample['review_'.$review->id] = [
                'order_id' => $review->order_id, 'rating' => $review->rating,
                'comment' => self::publicComment($review->comment ?? ''),
            ];
        }

        return $sample;
    }

    public static function publicComment(string $comment): string
    {
        return preg_replace([
            '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i',
            '/(?<!\w)\+?\d[\d\s().\-]{6,}\d(?!\w)/',
        ], '[kontak disamarkan]', $comment) ?? '';
    }
}
