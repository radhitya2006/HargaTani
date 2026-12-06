<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Order;
use App\Models\Product;
use App\Services\MarketplaceOrders;
use App\Support\BaliDistricts;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

final class OrderController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Order::class);
        $user = $request->user();
        $requestedStatus = $request->query('status');
        $status = is_string($requestedStatus) ? OrderStatus::tryFrom(strtolower($requestedStatus)) : null;
        $statusQuery = $status ? ['status' => $status->value] : [];

        if ($user->role === Role::Petani) {
            $ownedOrders = Order::query()->where('farmer_id', $user->id);
            $filteredOrders = clone $ownedOrders;
            if ($status !== null) {
                $filteredOrders->where('status', $status);
            }
            $orders = $filteredOrders->with(['product:id,name', 'buyer:id,name'])->latest('id')->paginate(12)->appends($statusQuery);

            return view('orders.index', [
                'orders' => $orders,
                'status' => $status,
                'hasOrders' => $orders->total() > 0 || ($status !== null && $ownedOrders->exists()),
            ]);
        }

        $ownedOrders = Order::query()->where('buyer_id', $user->id);
        $filteredOrders = clone $ownedOrders;

        if ($status !== null) {
            $filteredOrders->where('status', $status);
        }

        $orders = $filteredOrders->with(['product:id,name', 'farmer:id,name', 'review'])->latest('id')->paginate(12)->appends($statusQuery);
        $publicPhotoIds = $orders->isEmpty() ? [] : Product::query()->published()
            ->whereKey($orders->getCollection()->pluck('product_id')->all())->pluck('id')->all();

        return view('orders.buyer-index', [
            'orders' => $orders,
            'status' => $status,
            'hasOrders' => $orders->total() > 0 || ($status !== null && $ownedOrders->exists()),
            'publicPhotoIds' => $publicPhotoIds,
        ]);
    }

    public function create(Product $product): View
    {
        Gate::authorize('create', Order::class);
        $listing = Product::query()->published()->with('farmer:id,name,district')->whereKey($product->id)->firstOrFail();

        return view('orders.create', ['product' => $listing]);
    }

    public function store(Request $request, Product $product, MarketplaceOrders $orders): JsonResponse|RedirectResponse
    {
        Gate::authorize('create', Order::class);
        $quantity = $request->input('quantity_kg');
        if (is_string($quantity)) {
            $request->merge(['quantity_kg' => str_replace(',', '.', $quantity)]);
        }

        $data = $request->validate([
            'quantity_kg' => ['required', 'numeric', 'regex:'.Product::WEIGHT_PATTERN, 'min:0.01'],
            'price_per_kg' => ['required', 'integer', 'min:1', 'max:9999999999'],
            'submission_token' => ['required', 'uuid'],
            'notes' => ['nullable', 'string', 'max:500'],
            'fulfillment_method' => ['sometimes', 'string', Rule::in([Order::FULFILLMENT_PICKUP, Order::FULFILLMENT_DELIVERY])],
            'delivery_district' => ['nullable', 'required_if:fulfillment_method,'.Order::FULFILLMENT_DELIVERY, Rule::in(BaliDistricts::ALL)],
            'delivery_address' => ['nullable', 'required_if:fulfillment_method,'.Order::FULFILLMENT_DELIVERY, 'string', 'max:250'],
            'buyer_contact' => ['nullable', 'string', 'max:120'],
        ], [
            'quantity_kg.*' => 'Masukkan jumlah 0,01–99.999.999,99 kg dengan paling banyak dua angka desimal.',
            'price_per_kg.*' => 'Muat ulang halaman untuk melihat harga yang berlaku.',
            'submission_token.*' => 'Muat ulang halaman sebelum mengirim pesanan.',
            'notes.string' => 'Catatan harus berupa teks.',
            'notes.max' => 'Catatan maksimal 500 karakter.',
            'fulfillment_method.*' => 'Pilih metode pengambilan atau pengantaran yang tersedia.',
            'delivery_district.*' => 'Pilih kabupaten/kota tujuan pengiriman di Bali.',
            'delivery_address.required_if' => 'Masukkan alamat pengiriman lengkap jika memilih pengantaran.',
            'delivery_address.max' => 'Alamat pengiriman maksimal 250 karakter.',
            'buyer_contact.max' => 'Kontak pembeli maksimal 120 karakter.',
        ]);

        $order = $orders->place(
            $request->user(), $product, (string) $data['quantity_kg'],
            (int) $data['price_per_kg'], $data['submission_token'], $data['notes'] ?? null,
            $data['fulfillment_method'] ?? Order::FULFILLMENT_PICKUP,
            $data['delivery_district'] ?? null,
            $data['delivery_address'] ?? null,
            $data['buyer_contact'] ?? null,
        );

        $request->session()->flash('status', 'Pesanan terkirim.');

        return $request->expectsJson()
            ? response()->json(['redirect' => route('orders.show', $order, absolute: false)])
            : to_route('orders.show', $order);
    }

    public function show(Request $request, Order $order): Response
    {
        Gate::authorize('view', $order);
        $isFarmer = $request->user()->role === Role::Petani;
        $relation = $isFarmer ? 'buyer' : 'farmer';
        $canViewContact = Gate::allows('viewContact', $order);
        $order->load([
            'review',
            'product:id,name,pickup_location,district,stock_kg',
            $relation.':id,name'.($canViewContact ? ',transaction_contact' : ''),
            'statusChanges' => fn ($history) => $history->with('actor:id,name')->orderBy('id'),
        ]);
        $party = $isFarmer ? $order->buyer : $order->farmer;
        $partyContact = $canViewContact
            ? ($isFarmer ? ($order->buyer_contact ?: $party?->transaction_contact) : $party?->transaction_contact)
            : null;

        return response()->view('orders.show', [
            'order' => $order,
            'isFarmer' => $isFarmer,
            'party' => $party,
            'canViewContact' => $canViewContact,
            'partyContact' => $partyContact,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request, Order $order, OrderStatus $status, MarketplaceOrders $orders): RedirectResponse
    {
        Gate::authorize('transition', [$order, $status]);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']], [
            'reason.string' => 'Alasan pembatalan harus berupa teks.',
            'reason.max' => 'Alasan pembatalan maksimal 500 karakter.',
        ]);

        $orders->transition($request->user(), $order, $status, $data['reason'] ?? null);

        return to_route('orders.show', $order)->with('status', 'Pesanan '.$status->value.'.');
    }
}
