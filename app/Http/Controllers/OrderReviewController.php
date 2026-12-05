<?php

namespace App\Http\Controllers;

use App\Actions\CreateOrderReview;
use App\Http\Requests\StoreOrderReviewRequest;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;

final class OrderReviewController extends Controller
{
    public function __invoke(StoreOrderReviewRequest $request, Order $order, CreateOrderReview $reviews): RedirectResponse
    {
        $data = $request->validated();
        $reviews->handle($request->user(), $order, (int) $data['rating'], $data['comment'] ?? null);

        return redirect(route('orders.show', $order).'#ulasan')->with('status', 'Terima kasih, ulasan Anda tersimpan.');
    }
}
