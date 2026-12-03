<x-layouts::app title="Pesanan Masuk">
    <div class="space-y-6">
        <x-ui.page-heading title="Pesanan Masuk" />

        @if ($orders->isEmpty())
            @if ($orders->total() > 0)
                <x-ui.empty-state icon="clipboard-document-list" title="Halaman ini kosong."><flux:button :href="route('orders.index')">Kembali ke halaman pertama</flux:button></x-ui.empty-state>
            @else
                <x-ui.empty-state icon="clipboard-document-list" title="Belum ada pesanan masuk." />
            @endif
        @else
            <ul class="grid list-none gap-4 md:grid-cols-2">
                @foreach ($orders as $order)
                    <li>
                        <x-ui.panel class="flex h-full flex-col gap-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-sm text-ink-muted">Pesanan #{{ $order->id }}</p>
                                @include('orders.status', ['status' => $order->status])
                            </div>
                            <div class="space-y-1">
                                <h2 class="text-lg font-semibold break-words">{{ $order->product->name }}</h2>
                                <p class="break-words text-ink-muted">{{ $order->buyer?->name ?? 'Akun dihapus' }}</p>
                                <p class="text-sm font-semibold tabular-nums">
                                    {{ str_replace('.', ',', $order->quantity_kg) }} kg · {{ $order->formattedTotal() }}
                                </p>
                            </div>
                            <flux:button class="mt-auto w-fit" :href="route('orders.show', $order)"
                                :aria-label="'Lihat pesanan #'.$order->id">Lihat pesanan</flux:button>
                        </x-ui.panel>
                    </li>
                @endforeach
            </ul>

            {{ $orders->links() }}
        @endif
    </div>
</x-layouts::app>
