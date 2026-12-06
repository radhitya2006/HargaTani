@unless(request()->routeIs('farm-chat.*'))
<div {{ $attributes->merge(['data-farm-chat' => 'widget']) }}>
<a href="{{ route('farm-chat.show') }}" class="farm-chat-launcher ht-glass" data-chat-launcher aria-label="Buka Tanya Tani AI. Seret untuk memindahkan tombol." aria-controls="farm-chat-dialog" aria-expanded="false" aria-describedby="farm-chat-move-help"><img src="{{ asset('images/ai/tunas-avatar.png') }}" alt="" width="60" height="60"><span class="farm-chat-launcher-dot" aria-hidden="true">AI</span></a>
<span id="farm-chat-move-help" class="sr-only">Seret tombol untuk memindahkan. Dengan fokus pada tombol, gunakan Alt dan tombol panah. Posisi dapat diatur ulang dari panel.</span>
<dialog id="farm-chat-dialog" class="farm-chat-dialog" data-chat-dialog aria-labelledby="farm-chat-title"><x-farm-chat-panel /></dialog>
</div>
@endunless
