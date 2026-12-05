<?php

namespace App\Actions;

use App\Models\Order;
use App\Models\OrderReview;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class CreateOrderReview
{
    public function handle(User $buyer, Order $order, int $rating, ?string $comment): OrderReview
    {
        return DB::transaction(function () use ($buyer, $order, $rating, $comment): OrderReview {
            // Follow the same account -> order lock order as transactions and account deletion.
            $buyer = User::query()->whereKey($buyer->id)->sharedLock()->firstOrFail();
            $current = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($buyer)->authorize('review', $current);

            // A repeated or concurrent submit returns the original review without overwriting it.
            return $current->review()->firstOrCreate([], [
                'rating' => $rating,
                'comment' => filled($comment) ? trim($comment) : null,
            ]);
        }, 3);
    }
}
