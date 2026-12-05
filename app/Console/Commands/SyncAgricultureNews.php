<?php

namespace App\Console\Commands;

use App\Services\AgricultureNews;
use Illuminate\Console\Command;
use RuntimeException;

final class SyncAgricultureNews extends Command
{
    protected $signature = 'news:sync';

    protected $description = 'Ambil berita pertanian dan perkebunan dari feed penerbit yang disetujui';

    public function handle(AgricultureNews $news): int
    {
        try {
            $results = $news->sync();
        } catch (RuntimeException $exception) {
            $this->warn($exception->getMessage());

            return self::FAILURE;
        }
        foreach ($results as $key => $result) {
            $this->line(config('news.sources.'.$key.'.name').': '.($result['ok'] ? $result['count'].' berita relevan tersedia pada feed.' : 'Belum berhasil; berita tersimpan dipertahankan.'));
        }

        return array_any($results, fn (array $result): bool => $result['ok']) ? self::SUCCESS : self::FAILURE;
    }
}
