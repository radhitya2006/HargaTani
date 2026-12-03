@props(['product', 'checkout'])

@php
    $canOrder = Gate::allows('create', \App\Models\Order::class);
    $isGuest = auth()->guest();
    $stock = \Brick\Math\BigDecimal::of($product->stock_kg);
    $buyer = auth()->user();
    $selectedFulfillment = old('fulfillment_method', \App\Models\Order::FULFILLMENT_PICKUP);
    $selectedFulfillment = in_array($selectedFulfillment, [\App\Models\Order::FULFILLMENT_PICKUP, \App\Models\Order::FULFILLMENT_DELIVERY], true)
        ? $selectedFulfillment
        : \App\Models\Order::FULFILLMENT_PICKUP;
    $selectedDeliveryDistrict = old('delivery_district', $buyer?->district);
    $selectedDeliveryAddress = old('delivery_address', $buyer?->address);
    $enteredContact = old('buyer_contact', $buyer?->transaction_contact);
@endphp

<section class="ht-card product-order-panel" aria-label="Pemesanan hasil panen">
    @if ($product->isSoldOut())
        <p role="status" class="rounded-control bg-warning-soft p-4 text-warning">Stok habis. Produk ini belum bisa dipesan.</p>
    @else
        <p class="text-[var(--muted)]">
            Stok tersedia <strong class="font-bold text-[var(--forest)]">{{ str_replace('.', ',', (string) $stock->strippedOfTrailingZeros()) }} kg</strong>
        </p>

        @if ($canOrder || $isGuest)
            @php
                $defaultQuantity = $stock->isLessThan('1') ? (string) $stock->strippedOfTrailingZeros() : '1';
                $requestedQuantity = request()->query('quantity_kg');
                $normalized = is_string($requestedQuantity) ? str_replace(',', '.', trim($requestedQuantity)) : '';
                if ($checkout && preg_match(\App\Models\Product::WEIGHT_PATTERN, $normalized)) {
                    $requestedWeight = \Brick\Math\BigDecimal::of($normalized);
                    if ($requestedWeight->isPositive() && $requestedWeight->isLessThanOrEqualTo($stock)) {
                        $defaultQuantity = (string) $requestedWeight->strippedOfTrailingZeros();
                    }
                }

                $quantity = old('quantity_kg', $defaultQuantity);
                $quantity = is_scalar($quantity) ? (string) $quantity : '';
                $weight = str_replace(',', '.', $quantity);
                $total = null;
                if (preg_match(\App\Models\Product::WEIGHT_PATTERN, $weight)) {
                    $weight = \Brick\Math\BigDecimal::of($weight);
                    if ($weight->isPositive() && $weight->isLessThanOrEqualTo($stock)) {
                        $total = (string) $weight->multipliedBy($product->price_per_kg)->toScale(0, \Brick\Math\RoundingMode::HalfUp);
                    }
                }
            @endphp

            <form action="{{ route($canOrder ? 'orders.store' : 'orders.create', $product) }}"
                method="{{ $canOrder ? 'POST' : 'GET' }}" class="product-order-form" data-order-form
                data-price-per-kg="{{ $product->price_per_kg }}" data-stock-kg="{{ $product->stock_kg }}">
                @if ($canOrder)
                    @php($oldToken = old('submission_token'))
                    @csrf
                    <input type="hidden" name="submission_token"
                        value="{{ is_string($oldToken) && Str::isUuid($oldToken) ? $oldToken : Str::uuid() }}">
                    <input type="hidden" name="price_per_kg" value="{{ $product->price_per_kg }}">
                @endif

                @if ($errors->hasAny(['order', 'submission_token', 'price_per_kg']))
                    <p role="alert" class="rounded-control bg-warning-soft p-3 text-sm text-warning">
                        {{ $errors->first(['order', 'submission_token', 'price_per_kg']) }}
                    </p>
                @endif
                <p data-order-error role="alert" class="rounded-control bg-warning-soft p-3 text-sm text-warning" hidden></p>

                <div>
                    <label for="order-quantity" class="mb-2 block font-semibold">Jumlah pesanan (kg)</label>
                    <div class="product-order-quantity">
                        <button type="button" data-order-decrease aria-label="Kurangi jumlah" hidden>
                            <flux:icon.minus class="size-5" />
                        </button>
                        <input id="order-quantity" name="quantity_kg" type="text" inputmode="decimal"
                            maxlength="11" required value="{{ str_replace('.', ',', $quantity) }}"
                            @error('quantity_kg') aria-invalid="true" aria-describedby="order-quantity-error" @enderror>
                        <button type="button" data-order-increase aria-label="Tambah jumlah" hidden>
                            <flux:icon.plus class="size-5" />
                        </button>
                    </div>
                    @error('quantity_kg')
                        <p id="order-quantity-error" class="mt-2 text-sm text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div class="product-order-total">
                    <label for="order-total">{{ $checkout ? 'Total pesanan' : 'Total perkiraan' }}</label>
                    <output id="order-total" for="order-quantity" data-order-total aria-live="polite">
                        {{ $total === null ? '—' : 'Rp'.preg_replace('/\B(?=(?:[0-9]{3})+$)/', '.', $total) }}
                    </output>
                </div>

                @if ($canOrder)
                    <fieldset class="grid gap-2">
                        <legend class="text-sm font-semibold">Metode penerimaan</legend>
                        <div class="grid gap-2 sm:grid-cols-2">
                            <label class="flex min-h-11 cursor-pointer items-start gap-2.5 rounded-control border border-control-line bg-surface px-3 py-2.5 text-sm">
                                <input type="radio" name="fulfillment_method" value="{{ \App\Models\Order::FULFILLMENT_PICKUP }}"
                                    class="mt-0.5 accent-[var(--forest)]"
                                    @checked($selectedFulfillment === \App\Models\Order::FULFILLMENT_PICKUP)>
                                <span>
                                    <strong class="block font-semibold">Ambil di lokasi</strong>
                                    <span class="text-xs text-[var(--muted)]">{{ $product->district }}, Bali</span>
                                </span>
                            </label>
                            <label class="flex min-h-11 cursor-pointer items-start gap-2.5 rounded-control border border-control-line bg-surface px-3 py-2.5 text-sm">
                                <input type="radio" name="fulfillment_method" value="{{ \App\Models\Order::FULFILLMENT_DELIVERY }}"
                                    class="mt-0.5 accent-[var(--forest)]"
                                    @checked($selectedFulfillment === \App\Models\Order::FULFILLMENT_DELIVERY)>
                                <span>
                                    <strong class="block font-semibold">Minta diantar</strong>
                                    <span class="text-xs text-[var(--muted)]">Ke alamat Anda di Bali</span>
                                </span>
                            </label>
                        </div>
                        @error('fulfillment_method')
                            <p class="text-sm text-danger">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <div class="grid gap-3 rounded-control border border-line bg-background p-3" data-delivery-fields
                        @if ($selectedFulfillment !== \App\Models\Order::FULFILLMENT_DELIVERY) hidden @endif>
                        <div class="grid gap-1">
                            <label for="order-delivery-district" class="text-sm font-semibold">Kabupaten/kota tujuan</label>
                            <select id="order-delivery-district" name="delivery_district"
                                class="min-h-11 w-full rounded-control border border-control-line bg-surface px-3 text-sm"
                                @disabled($selectedFulfillment !== \App\Models\Order::FULFILLMENT_DELIVERY)
                                @required($selectedFulfillment === \App\Models\Order::FULFILLMENT_DELIVERY)>
                                <option value="">Pilih kabupaten/kota</option>
                                @foreach (\App\Support\BaliDistricts::ALL as $districtOption)
                                    <option value="{{ $districtOption }}" @selected($selectedDeliveryDistrict === $districtOption)>{{ $districtOption }}</option>
                                @endforeach
                            </select>
                            @error('delivery_district')
                                <p class="text-sm text-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid gap-1">
                            <label for="order-delivery-address" class="text-sm font-semibold">Alamat pengiriman lengkap</label>
                            <textarea id="order-delivery-address" name="delivery_address" rows="2" maxlength="250"
                                placeholder="Nama jalan, desa/banjar, atau patokan lokasi"
                                class="w-full rounded-control border border-control-line bg-surface px-3 py-2 text-sm"
                                @disabled($selectedFulfillment !== \App\Models\Order::FULFILLMENT_DELIVERY)
                                @required($selectedFulfillment === \App\Models\Order::FULFILLMENT_DELIVERY)>{{ is_scalar($selectedDeliveryAddress) ? $selectedDeliveryAddress : '' }}</textarea>
                            @error('delivery_address')
                                <p class="text-sm text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid gap-1">
                        <label for="order-buyer-contact" class="text-sm font-semibold">Nomor WhatsApp / telepon Anda</label>
                        <input id="order-buyer-contact" name="buyer_contact" type="text" maxlength="120"
                            value="{{ is_scalar($enteredContact) ? $enteredContact : '' }}"
                            placeholder="Contoh: 081234567890"
                            class="min-h-11 w-full rounded-control border border-control-line bg-surface px-3 text-sm"
                            @if (blank($buyer?->transaction_contact)) required @endif>
                        <p class="text-xs text-[var(--muted)]">Hanya dibagikan ke petani setelah pesanan berstatus Diterima.</p>
                        @error('buyer_contact')
                            <p class="text-sm text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <details @if (filled(old('notes')) || $errors->has('notes')) open @endif>
                        <summary class="w-fit cursor-pointer text-sm text-[var(--muted)]">Catatan untuk petani (opsional)</summary>
                        <flux:textarea name="notes" label="Catatan untuk petani" rows="3" maxlength="500" class="mt-3">{{ is_string(old('notes')) ? old('notes') : '' }}</flux:textarea>
                    </details>
                @endif

                <button type="submit" class="ht-button ht-primary product-order-submit">
                    <flux:icon.shopping-bag class="size-5 shrink-0" />
                    {{ $checkout ? 'Kirim pesanan' : 'Pesan hasil panen' }}
                    <flux:icon.arrow-right class="size-4 shrink-0" />
                </button>
                <p class="product-order-note">
                    @if ($isGuest)
                        Masuk sebagai pembeli untuk melanjutkan.
                    @else
                        Pembayaran dan pengambilan disepakati setelah petani menerima pesanan.
                    @endif
                </p>
            </form>
        @endif
    @endif
</section>
