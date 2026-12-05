<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Order;
use App\Models\OrderReview;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class LocalReviewSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Ulasan demo hanya boleh dibuat saat APP_ENV=local.');
        }
        $buyer = User::query()->where('email', config('seeding.local_accounts.pembeli.email'))
            ->where('role', Role::Pembeli)->where('is_active', true)->firstOrFail();
        $tokens = [];
        for ($i = 1; $i <= 36; $i++) {
            $tokens[] = '674d0000-0000-4000-8000-'.sprintf('%012d', $i);
        }
        $examples = [
            [5, 'Hasil panen segar dan jumlah sesuai pesanan.'],
            [4, 'Kualitas baik, kemasan perlu lebih rapi.'],
            [3, 'Produk cukup baik, ukuran belum merata.'],
            [2, 'Ada bagian yang memar; mohon periksa sebelum dikirim.'],
            [5, 'Pesanan sesuai dan petani ramah.'],
            [3, 'Waktu pengantaran kurang jelas, mohon kabar sebelum berangkat.'],
        ];
        $orders = Order::query()->where('buyer_id', $buyer->id)->whereIn('submission_token', $tokens)
            ->where('status', OrderStatus::Completed)->where('notes', 'like', '[DEMO]%')->orderBy('id')->get();
        $knownExamples = array_map(fn (array $example): array => [$example[0], '[DEMO] '.$example[1]], $examples);
        $counts = ['created' => 0, 'updated' => 0, 'unchanged' => 0];
        foreach ($orders as $order) {
            $change = DB::transaction(function () use ($order, $examples, $knownExamples): string {
                $current = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
                if ($current->status !== OrderStatus::Completed) {
                    return 'unchanged';
                }
                $completedAt = $current->statusChanges()->where('status', OrderStatus::Completed)->min('created_at');
                if ($completedAt === null) {
                    return 'unchanged';
                }
                // Use the stable fixture token, not row order; each product gets varied feedback.
                $index = (int) substr($current->submission_token, -12) - 1;
                [$rating, $comment] = $examples[($index + intdiv($index, 5) * 2) % count($examples)];
                $comment = '[DEMO] '.$comment;
                $existing = $current->review()->first();
                if ($existing !== null) {
                    // Refresh only recognizable generated examples; never replace handwritten reviews.
                    if (! in_array([$existing->rating, $existing->comment], $knownExamples, true)
                        || ($existing->rating === $rating && $existing->comment === $comment)) {
                        return 'unchanged';
                    }
                    $existing->update(['rating' => $rating, 'comment' => $comment]);

                    return 'updated';
                }
                $time = CarbonImmutable::parse($completedAt, 'Asia/Makassar')->addHour();
                $review = new OrderReview;
                $review->forceFill(['order_id' => $current->id, 'rating' => $rating, 'comment' => $comment,
                    'created_at' => $time, 'updated_at' => $time])->save();

                return 'created';
            }, 3);
            $counts[$change]++;
        }
        $this->command?->info($counts['created'].' ulasan demo ditambahkan; '.$counts['updated'].' contoh diperbarui. Ulasan manual tetap utuh.');
    }
}
