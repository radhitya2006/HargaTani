<x-layouts::browse title="Tanya Tani AI">
<div class="ht-wrap farm-chat-page"><header><h1>Ruang bertanya,<br>untuk usaha tani Anda.</h1><p>Bahas budidaya, hasil panen, acuan harga, dan cara menggunakan HargaTani.</p><a class="ht-button" href="{{ route('market.monitor') }}">Buka pantauan harga <flux:icon.arrow-up-right class="size-4" /></a></header><div data-farm-chat="page"><x-farm-chat-panel standalone :chat-messages="$chatMessages ?? []" /></div></div>
</x-layouts::browse>
