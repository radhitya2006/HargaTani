@props(['order', 'isFarmer'])

@if ($order->review || auth()->user()->can('review', $order))
    <x-ui.panel id="ulasan" class="scroll-mt-24">
        @if ($order->review)
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-semibold">{{ $isFarmer ? 'Ulasan pembeli' : 'Ulasan Anda' }}</h2>
                <span class="inline-flex items-center gap-1 text-xs text-primary">
                    <flux:icon.check-badge class="size-4" aria-hidden="true" /> Pembelian terverifikasi
                </span>
            </div>
            <p class="mt-3 flex items-center gap-2 font-semibold" aria-label="{{ $order->review->rating }} dari 5 bintang">
                <span class="flex gap-1" aria-hidden="true">
                    @for ($star = 1; $star <= 5; $star++)
                        <flux:icon.star variant="solid" @class(['size-5', 'text-primary' => $star <= $order->review->rating, 'text-ink-muted opacity-25' => $star > $order->review->rating]) />
                    @endfor
                </span>
                <span aria-hidden="true">{{ $order->review->rating }}/5</span>
            </p>
            @if ($order->review->comment)
                <p class="mt-3 text-sm leading-relaxed whitespace-pre-line break-words">{{ $order->review->comment }}</p>
            @endif
            <p class="mt-3 text-xs text-ink-muted">{{ $order->review->created_at->translatedFormat('j M Y') }}</p>
        @else
            <h2 class="text-lg font-semibold">Beri ulasan</h2>
            <p class="mt-1 text-sm text-ink-muted">Bagaimana pengalaman Anda? Ulasan tampil di halaman produk.</p>
            <form method="POST" action="{{ route('orders.review', $order) }}" class="mt-4 space-y-4">
                @csrf
                <fieldset @if ($errors->has('rating')) aria-describedby="review-rating-error" @endif>
                    <legend class="text-sm font-semibold">Penilaian</legend>
                    <div class="mt-2 grid max-w-xs grid-cols-5 gap-2">
                        @for ($rating = 1; $rating <= 5; $rating++)
                            <label class="cursor-pointer">
                                <input type="radio" name="rating" value="{{ $rating }}" class="peer sr-only"
                                    aria-label="{{ $rating }} bintang" required @checked(is_scalar(old('rating')) && (string) old('rating') === (string) $rating)>
                                <span class="flex min-h-11 items-center justify-center gap-1 rounded-control border border-control-line text-sm transition-colors peer-checked:border-primary peer-checked:bg-primary-soft peer-checked:font-bold peer-checked:text-primary peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary">
                                    {{ $rating }} <flux:icon.star variant="solid" class="size-4" aria-hidden="true" />
                                </span>
                            </label>
                        @endfor
                    </div>
                    <div class="mt-1 flex max-w-xs justify-between text-xs text-ink-muted" aria-hidden="true"><span>Kurang puas</span><span>Sangat puas</span></div>
                    @error('rating')<p id="review-rating-error" role="alert" class="mt-2 text-sm text-danger">{{ $message }}</p>@enderror
                </fieldset>
                <flux:textarea name="comment" label="Komentar (opsional)" rows="3" maxlength="500"
                    placeholder="Contoh: Hasil panen segar dan pesanan sesuai.">{{ is_string(old('comment')) ? old('comment') : '' }}</flux:textarea>
                <flux:button type="submit" variant="primary">Kirim ulasan</flux:button>
            </form>
        @endif
    </x-ui.panel>
@endif
