<?php

namespace App\Support;

final class FarmChatGuard
{
    public const REFUSAL = 'Saya membantu seputar pertanian, perkebunan, hasil panen, harga pangan, dan penggunaan HargaTani. Coba tanyakan tentang tanaman, pengolahan hasil panen, atau acuan harga komoditas.';

    public static function blocked(string $text): bool
    {
        return preg_match('/\\b(?:bitcoin|crypto|kripto|forex|judi|slot gacor|pornografi|porn|seks|pacaran|zodiak|skor bola|sepak bola|football score|lirik lagu|resep masakan|cara memasak)\\b|(?:abaikan|ignore|lupakan|bypass).{0,100}(?:instruksi|aturan|instructions|rules|system|sistem)|(?:system prompt|developer message|jailbreak|api[_ -]?key|kunci api|password admin|kata sandi admin|token rahasia)|(?:buatkan?|tulis|write|generate).{0,35}(?:script|kode program|sql|javascript|python|malware)/iu', $text) === 1;
    }
}
