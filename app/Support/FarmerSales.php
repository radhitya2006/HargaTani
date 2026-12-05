<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class FarmerSales
{
    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    public static function period(Request $request): array
    {
        $today = CarbonImmutable::today('Asia/Makassar');
        $data = $request->validate([
            'period' => ['sometimes', 'required', 'in:last30,this_month,last_month,custom'],
            'from' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'to' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);
        $preset = $data['period'] ?? ($request->hasAny(['from', 'to']) ? 'custom' : 'this_month');
        $customTo = isset($data['to']) ? CarbonImmutable::parse($data['to'], 'Asia/Makassar') : $today;
        $customFrom = isset($data['from']) ? CarbonImmutable::parse($data['from'], 'Asia/Makassar') : $customTo->subDays(29);
        [$from, $to] = match ($preset) {
            'this_month' => [$today->startOfMonth(), $today],
            'last_month' => [$today->subMonthNoOverflow()->startOfMonth(), $today->startOfMonth()->subDay()],
            'last30' => [$today->subDays(29), $today],
            default => [$customFrom, $customTo],
        };
        if ($from > $to || $from->diffInDays($to) > 89) {
            throw ValidationException::withMessages(['from' => 'Pilih periode berurutan, maksimal 90 hari.']);
        }

        return [$from->startOfDay(), $to->startOfDay()];
    }

    /** @return array<string, mixed> */
    public static function forRequest(int $farmerId, Request $request, ?Product $product = null): array
    {
        abort_if($product !== null && $product->farmer_id !== $farmerId, 403);
        [$from, $to] = self::period($request);
        $data = $request->validate(['comparison' => ['sometimes', 'required', 'in:calendar,full_month,previous_period']]);
        $preset = $request->input('period', $request->hasAny(['from', 'to']) ? 'custom' : 'this_month');
        $comparison = $data['comparison'] ?? match ($preset) {
            'this_month' => 'calendar', 'last_month' => 'full_month', default => 'previous_period',
        };
        if ($comparison !== 'previous_period' && ($from->day !== 1 || ! $from->isSameMonth($to))) {
            throw ValidationException::withMessages(['comparison' => 'Pembanding bulanan memerlukan rentang dari awal bulan dalam satu bulan.']);
        }
        if ($comparison === 'full_month' && $to->day !== $to->daysInMonth) {
            throw ValidationException::withMessages(['comparison' => 'Pilih satu bulan penuh untuk pembanding bulan kalender.']);
        }

        return self::report($farmerId, $from, $to, $comparison, $product);
    }

    /** @return array<string, mixed> */
    public static function report(int $farmerId, CarbonImmutable $from, CarbonImmutable $to, string $comparison = 'previous_period', ?Product $product = null): array
    {
        $days = (int) $from->diffInDays($to) + 1;
        if ($comparison !== 'previous_period') {
            $previousFrom = $from->subMonthNoOverflow()->startOfMonth();
            $previousTo = $comparison === 'full_month'
                ? $previousFrom->endOfMonth()->startOfDay()
                : $previousFrom->addDays(min($to->day, $previousFrom->daysInMonth) - 1);
        } else {
            $previousFrom = $from->subDays($days);
            $previousTo = $from->subDay();
        }
        $previousDays = (int) $previousFrom->diffInDays($previousTo) + 1;
        // The first completed status is the sale date, never the order's mutable updated_at.
        $completion = DB::table('order_status_changes')->where('status', OrderStatus::Completed->value)
            ->selectRaw('order_id, MIN(created_at) AS completed_at')->groupBy('order_id');
        $orders = DB::table('orders')->joinSub($completion, 'completion', 'orders.id', '=', 'completion.order_id')
            ->join('products', 'products.id', '=', 'orders.product_id')
            ->where('orders.farmer_id', $farmerId)->where('orders.status', OrderStatus::Completed->value)
            ->where(function ($query) use ($from, $to, $previousFrom, $previousTo): void {
                $query->where(fn ($window) => $window->where('completion.completed_at', '>=', $from->toDateTimeString())
                    ->where('completion.completed_at', '<', $to->addDay()->toDateTimeString()))
                    ->orWhere(fn ($window) => $window->where('completion.completed_at', '>=', $previousFrom->toDateTimeString())
                        ->where('completion.completed_at', '<', $previousTo->addDay()->toDateTimeString()));
            })
            ->select(['orders.id', 'orders.product_id', 'orders.quantity_kg', 'orders.total_price', 'products.name', 'completion.completed_at'])
            ->get();
        $blank = ['revenue' => 0, 'quantity_units' => 0, 'orders' => 0];
        $current = $previous = $blank;
        $farmerRevenue = ['current' => 0, 'previous' => 0];
        $daily = [];
        $products = [];
        for ($day = 0; $day < max($days, $previousDays); $day++) {
            $daily[$day] = [
                'day' => $day + 1,
                'date' => $day < $days ? $from->addDays($day)->toDateString() : null,
                'previous_date' => $day < $previousDays ? $previousFrom->addDays($day)->toDateString() : null,
                'revenue' => $day < $days ? 0 : null, 'previous_revenue' => $day < $previousDays ? 0 : null,
            ];
        }
        foreach ($orders as $order) {
            $date = CarbonImmutable::parse($order->completed_at, 'Asia/Makassar')->startOfDay();
            $isCurrent = $date >= $from;
            $revenue = (int) $order->total_price;
            // The denominator includes all of this farmer's completed sales in the same period.
            $farmerRevenue[$isCurrent ? 'current' : 'previous'] += $revenue;
            if ($product !== null && (int) $order->product_id !== $product->id) {
                continue;
            }
            $units = (int) round((float) $order->quantity_kg * 100);
            if (! isset($products[$order->product_id])) {
                $products[$order->product_id] = ['id' => (int) $order->product_id, 'name' => $order->name,
                    'revenue' => 0, 'previous_revenue' => 0, 'quantity_units' => 0, 'orders' => 0];
            }
            if ($isCurrent) {
                $current['revenue'] += $revenue;
                $current['quantity_units'] += $units;
                $current['orders']++;
                $products[$order->product_id]['revenue'] += $revenue;
                $products[$order->product_id]['quantity_units'] += $units;
                $products[$order->product_id]['orders']++;
                $dayIndex = (int) $from->diffInDays($date);
                $daily[$dayIndex]['revenue'] = ($daily[$dayIndex]['revenue'] ?? 0) + $revenue;
            } else {
                $previous['revenue'] += $revenue;
                $previous['quantity_units'] += $units;
                $previous['orders']++;
                $products[$order->product_id]['previous_revenue'] += $revenue;
                $dayIndex = (int) $previousFrom->diffInDays($date);
                $daily[$dayIndex]['previous_revenue'] = ($daily[$dayIndex]['previous_revenue'] ?? 0) + $revenue;
            }
        }
        foreach ($products as &$item) {
            $item['delta'] = $item['revenue'] - $item['previous_revenue'];
            $item['share'] = $farmerRevenue['current'] > 0 ? round($item['revenue'] / $farmerRevenue['current'] * 100, 1) : 0;
        }
        unset($item);
        usort($products, fn (array $a, array $b): int => ($b['revenue'] <=> $a['revenue']) ?: ($a['id'] <=> $b['id']));
        $current['average'] = $current['orders'] > 0 ? (int) round($current['revenue'] / $current['orders']) : 0;
        $previous['average'] = $previous['orders'] > 0 ? (int) round($previous['revenue'] / $previous['orders']) : 0;
        $current['daily_average'] = (int) round($current['revenue'] / $days);
        $previous['daily_average'] = (int) round($previous['revenue'] / $previousDays);
        $delta = $current['revenue'] - $previous['revenue'];
        $report = [
            'from' => $from->toDateString(), 'to' => $to->toDateString(),
            'previous_from' => $previousFrom->toDateString(), 'previous_to' => $previousTo->toDateString(),
            'comparison' => $comparison, 'days' => $days, 'previous_days' => $previousDays,
            'current' => $current, 'previous' => $previous, 'delta' => $delta,
            'scope' => $product === null ? null : ['id' => $product->id, 'name' => $product->name],
            'share_percent' => $farmerRevenue['current'] > 0 ? round($current['revenue'] / $farmerRevenue['current'] * 100, 1) : null,
            'previous_share_percent' => $farmerRevenue['previous'] > 0 ? round($previous['revenue'] / $farmerRevenue['previous'] * 100, 1) : null,
            'change_percent' => $previous['revenue'] > 0 ? round($delta / $previous['revenue'] * 100, 1) : null,
            'daily' => array_values($daily), 'products' => $products,
            'missing_history' => Order::query()->where('farmer_id', $farmerId)->where('status', OrderStatus::Completed)
                ->when($product !== null, fn ($query) => $query->where('product_id', $product->id))
                ->whereDoesntHave('statusChanges', fn ($query) => $query->where('status', OrderStatus::Completed))->count(),
        ];
        $report['facts'] = self::facts($report);

        return $report;
    }

    public static function money(int|float $amount): string
    {
        return 'Rp'.number_format($amount, 0, ',', '.');
    }

    /**
     * Compact source figures for the AI response; values always come from this report.
     *
     * @param  array<string, mixed>  $report
     * @param  list<string>  $ids
     * @return list<array{label: string, value: string, comparison: string}>
     */
    public static function evidence(array $report, array $ids): array
    {
        $current = $report['current'];
        $previous = $report['previous'];
        $entries = [
            'sales' => ['Penjualan', self::money($current['revenue']), self::money($previous['revenue'])],
            'volume' => ['Terjual', number_format($current['quantity_units'] / 100, 2, ',', '.').' kg', number_format($previous['quantity_units'] / 100, 2, ',', '.').' kg'],
            'orders' => ['Pesanan selesai', (string) $current['orders'], (string) $previous['orders']],
            'average' => ['Rata-rata pesanan', self::money($current['average']), self::money($previous['average'])],
            'daily_average' => ['Penjualan per hari', self::money($current['daily_average']), self::money($previous['daily_average'])],
            'limited' => ['Data terbatas', 'Salah satu periode memiliki kurang dari 3 pesanan selesai.', ''],
            'missing_history' => ['Tidak dihitung', $report['missing_history'].' pesanan tanpa tanggal selesai.', ''],
        ];
        if ($report['scope'] !== null) {
            $entries['contribution'] = ['Kontribusi penjualan',
                $report['share_percent'] === null ? 'Belum tersedia' : number_format($report['share_percent'], 1, ',', '.').'%',
                $report['previous_share_percent'] === null ? 'Belum tersedia' : number_format($report['previous_share_percent'], 1, ',', '.').'%',
            ];
        }
        $decline = $growth = null;
        foreach ($report['products'] as $product) {
            $entries['product_'.$product['id']] = [$product['name'], self::money($product['revenue']), self::money($product['previous_revenue'])];
            if ($product['delta'] < 0 && ($decline === null || $product['delta'] < $decline['delta'])) {
                $decline = $product;
            }
            if ($product['delta'] > 0 && ($growth === null || $product['delta'] > $growth['delta'])) {
                $growth = $product;
            }
        }
        foreach (['largest_decline' => $decline, 'largest_growth' => $growth] as $key => $product) {
            if ($product !== null) {
                $entries[$key] = [$product['name'], ($product['delta'] < 0 ? 'Turun ' : 'Naik ').self::money(abs($product['delta'])), ''];
            }
        }
        $result = [];
        foreach (array_unique($ids) as $id) {
            if (isset($entries[$id])) {
                [$label, $value, $comparison] = $entries[$id];
                $result[] = compact('label', 'value', 'comparison');
            }
        }

        return $result;
    }

    /** @param array<string, mixed> $report
     * @return array<string, string>
     */
    private static function facts(array $report): array
    {
        $now = $report['current'];
        $before = $report['previous'];
        $facts = [
            'period' => 'Periode '.$report['from'].' sampai '.$report['to'].' ('.$report['days'].' hari). Pembanding '.$report['previous_from'].' sampai '.$report['previous_to'].' ('.$report['previous_days'].' hari). Metode: '.match ($report['comparison']) {
                'calendar' => 'awal bulan sampai tanggal sepadan pada bulan sebelumnya, berhenti pada akhir bulan bila tanggal tidak tersedia.',
                'full_month' => 'dua bulan kalender penuh; panjang bulan dapat berbeda.',
                default => 'periode berurutan dengan jumlah hari sama, dipasangkan menurut urutan hari bukan nomor tanggal.',
            },
            'sales' => 'Nilai penjualan pesanan selesai '.self::money($now['revenue']).'; periode pembanding '.self::money($before['revenue']).'. Selisih '.($report['delta'] < 0 ? 'turun ' : 'naik ').self::money(abs($report['delta'])).'.',
            'volume' => 'Berat terjual '.number_format($now['quantity_units'] / 100, 2, ',', '.').' kg; sebelumnya '.number_format($before['quantity_units'] / 100, 2, ',', '.').' kg.',
            'orders' => 'Pesanan selesai '.$now['orders'].'; sebelumnya '.$before['orders'].'.',
            'average' => 'Rata-rata nilai pesanan selesai '.self::money($now['average']).'; sebelumnya '.self::money($before['average']).'.',
            'daily_average' => 'Rata-rata penjualan per hari kalender '.self::money($now['daily_average']).'; sebelumnya '.self::money($before['daily_average']).'. Hari tanpa penjualan tetap dihitung. Jika jumlah hari berbeda, total saja tidak menunjukkan perubahan laju penjualan.',
            'limits' => 'Laporan hanya menghitung pesanan yang sudah selesai, sesuai tanggal penyelesaiannya.',
        ];
        if ($report['scope'] !== null) {
            $facts['scope'] = 'Laporan hanya tentang produk '.$report['scope']['name'].'. Statistik penjualan dan bukti produk terbatas pada produk ini. Tidak tersedia peringkat atau rincian produk lain.';
            $facts['contribution'] = $report['share_percent'] === null
                ? 'Persentase kontribusi belum tersedia karena total nilai penjualan seluruh produk petani pada periode ini nol.'
                : 'Produk ini menyumbang '.$report['share_percent'].'% dari total nilai penjualan seluruh produk milik petani pada periode yang sama. Ini bukan margin keuntungan atau persentase stok terjual.';
            $facts['contribution'] .= $report['previous_share_percent'] === null
                ? ' Persentase periode pembanding belum tersedia.'
                : ' Kontribusi periode pembanding '.$report['previous_share_percent'].'% dari total penjualan petani pada periode pembanding.';
        }
        if ($report['days'] !== $report['previous_days']) {
            $facts['different_lengths'] = 'Jumlah hari pada kedua periode berbeda. Jelaskan total dengan keterbatasan durasi dan sertakan bukti daily_average untuk membandingkan nilai penjualan per hari kalender.';
        }
        if ($now['orders'] < 3 || $before['orders'] < 3) {
            $facts['limited'] = 'Salah satu periode memiliki kurang dari tiga pesanan selesai. Perbandingan bersifat deskriptif dan belum cukup untuk menyimpulkan pola usaha.';
        }
        foreach (array_slice($report['products'], 0, 5) as $product) {
            $facts['product_'.$product['id']] = $product['name'].': penjualan '.self::money($product['revenue']).', sebelumnya '.self::money($product['previous_revenue']).', terjual '.number_format($product['quantity_units'] / 100, 2, ',', '.').' kg. '
                .($report['share_percent'] === null ? 'Persentase kontribusi belum tersedia.' : 'Kontribusi '.$product['share'].'% dari total nilai penjualan seluruh produk petani pada periode yang sama.');
        }
        $changes = $report['products'];
        usort($changes, fn (array $a, array $b): int => $a['delta'] <=> $b['delta']);
        if ($report['scope'] === null && $changes !== []) {
            $fall = $changes[0];
            $rise = $changes[count($changes) - 1];
            if ($fall['delta'] < 0) {
                $facts['largest_decline'] = 'Penurunan nilai penjualan terbesar: '.$fall['name'].', berkurang '.self::money(abs($fall['delta'])).'. Ini kontribusi perubahan tercatat, bukan bukti penyebab eksternal.';
            }
            if ($rise['delta'] > 0) {
                $facts['largest_growth'] = 'Kenaikan nilai penjualan terbesar: '.$rise['name'].', bertambah '.self::money($rise['delta']).'.';
            }
        }
        if ($report['missing_history'] > 0) {
            $facts['missing_history'] = $report['missing_history'].' pesanan selesai tidak memiliki riwayat waktu penyelesaian dan tidak dimasukkan ke laporan.';
        }

        return $facts;
    }
}
