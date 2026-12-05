<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\Role;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\GeminiAssistant;
use App\Support\CsvExport;
use App\Support\FarmerSales;
use App\Support\MarketPriceSeries;
use App\Support\PriceCommodities;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class DashboardController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $role = $request->user()?->role;

        return match ($role) {
            Role::Petani, Role::Pembeli => to_route($role->value.'.dashboard'),
            Role::Admin => $this->admin(),
            default => abort(403),
        };
    }

    public function admin(): View
    {
        $activeUsers = User::query()->where('is_active', true)->toBase()
            ->selectRaw('role, COUNT(*) AS total')->groupBy('role')->pluck('total', 'role');
        $runs = DB::table('price_sync_runs');

        return view('dashboard', [
            'metrics' => [
                'Petani aktif' => (int) ($activeUsers[Role::Petani->value] ?? 0),
                'Pembeli aktif' => (int) ($activeUsers[Role::Pembeli->value] ?? 0),
                'Produk tayang' => Product::query()->published()->count(),
            ],
            'syncRuns' => (clone $runs)->latest('id')->limit(5)->get(),
            'lastSuccessfulSync' => $runs->where('status', 'success')->latest('id')->value('finished_at'),
        ]);
    }

    public function petani(Request $request): Response
    {
        $products = Product::query()->where('farmer_id', $request->user()?->id)
            ->whereIn('status', [ProductStatus::Active, ProductStatus::Draft]);
        $totals = (clone $products)->toBase()
            ->selectRaw('status, COUNT(*) AS total, SUM(CASE WHEN stock_kg = 0 THEN 1 ELSE 0 END) AS sold_out')
            ->groupBy('status')->get()->keyBy('status');
        $active = $totals->get(ProductStatus::Active->value);
        $soldOut = (int) ($active->sold_out ?? 0);

        return response()->view('dashboard.farmer', [
            'sales' => FarmerSales::forRequest($request->user()->id, $request),
            'metrics' => [
                'Tayang dengan stok' => (int) ($active->total ?? 0) - $soldOut,
                'Draf' => (int) ($totals->get(ProductStatus::Draft->value)->total ?? 0),
                'Tayang, stok habis' => $soldOut,
            ],
            'products' => $products->latest('updated_at')->latest('id')->limit(5)->get(),
            'marketCards' => $this->marketCards(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function salesExport(Request $request, ?Product $product = null): StreamedResponse
    {
        if ($product !== null) {
            Gate::authorize('view', $product);
        }
        $sales = FarmerSales::forRequest($request->user()->id, $request, $product);
        $rows = [
            ['HargaTani - laporan penjualan pesanan selesai'],
            ...($product === null ? [] : [['Produk yang dianalisis', $product->name]]),
            ['Periode', $sales['from'], $sales['to']],
            ['Pembanding', $sales['previous_from'], $sales['previous_to']],
            ['Metode pembanding', $sales['comparison']],
            ['Jumlah hari', $sales['days'], $sales['previous_days']],
            ['Catatan', $sales['facts']['limits']],
            ['Metrik', 'Periode terpilih', 'Periode pembanding'],
            ['Nilai penjualan (Rp)', $sales['current']['revenue'], $sales['previous']['revenue']],
            ['Berat terjual (kg)', $sales['current']['quantity_units'] / 100, $sales['previous']['quantity_units'] / 100],
            ['Pesanan selesai', $sales['current']['orders'], $sales['previous']['orders']],
            ['Rata-rata nilai pesanan (Rp)', $sales['current']['average'], $sales['previous']['average']],
            ['Rata-rata penjualan per hari kalender (Rp)', $sales['current']['daily_average'], $sales['previous']['daily_average']],
            ...($product === null ? [] : [['Kontribusi terhadap penjualan petani (%)', $sales['share_percent'], $sales['previous_share_percent']]]),
            [], ['Produk', 'Nilai penjualan (Rp)', 'Pembanding (Rp)', 'Selisih (Rp)', 'Terjual (kg)', 'Kontribusi (%)'],
        ];
        foreach ($sales['products'] as $item) {
            $rows[] = [$item['name'], $item['revenue'], $item['previous_revenue'], $item['delta'], $item['quantity_units'] / 100, $sales['share_percent'] === null ? null : $item['share']];
        }
        $rows[] = [];
        $rows[] = ['Hari ke', 'Tanggal', 'Penjualan (Rp)', 'Tanggal pembanding', 'Penjualan pembanding (Rp)'];
        foreach ($sales['daily'] as $day) {
            $rows[] = [$day['day'], $day['date'], $day['revenue'], $day['previous_date'], $day['previous_revenue']];
        }

        return CsvExport::download('hargatani-penjualan-'.($product === null ? '' : 'produk-'.$product->id.'-').$sales['from'].'-'.$sales['to'].'.csv', $rows);
    }

    public function salesAssistant(Request $request, GeminiAssistant $assistant, ?Product $product = null): JsonResponse
    {
        if ($product !== null) {
            Gate::authorize('view', $product);
        }
        $data = $request->validate([
            'question' => ['required', 'string', 'max:600'],
            'history' => ['sometimes', 'array', 'max:4'],
            'history.*' => ['array:role,content'],
            'history.*.role' => ['required', 'in:user,assistant'],
            'history.*.content' => ['required', 'string', 'max:2200'],
        ]);
        // Recompute from this session's farmer. Never accept totals or farmer IDs from the browser.
        $report = FarmerSales::forRequest($request->user()->id, $request, $product);
        if ($report['current']['orders'] === 0 && $report['previous']['orders'] === 0) {
            return response()->json([
                'supported' => false,
                'text' => 'Belum ada pesanan selesai untuk dianalisis. Pilih periode lain.',
                'evidence' => [],
                'ai_generated' => false,
            ])->header('Cache-Control', 'private, no-store');
        }
        if (! GeminiAssistant::available()) {
            return response()->json(['message' => 'Gemini belum dikonfigurasi. Grafik dan laporan tetap dapat digunakan.'], 503);
        }
        $answer = $assistant->explainFarmerSales($data['question'], $report['facts'], $data['history'] ?? []);
        if ($answer === null) {
            return response()->json(['message' => 'AI belum berhasil memberi jawaban yang valid. Coba lagi; angka laporan tetap tersedia.'], 503);
        }
        if (! $answer['supported']) {
            return response()->json([
                'supported' => false,
                'text' => $product === null
                    ? 'Saya membantu menjelaskan laporan penjualan Anda di halaman ini. Pertanyaan ini belum dapat dijawab dari data laporan. Coba tanyakan perubahan penjualan, pesanan selesai, atau produk yang paling banyak terjual. Untuk pertanyaan pertanian umum, gunakan Tanya Tani AI.'
                    : 'Saya membantu menjelaskan penjualan produk ini pada periode yang dipilih. Pertanyaan ini belum dapat dijawab dari data laporan. Coba tanyakan perubahan penjualan, jumlah terjual, atau kontribusi produk ini. Untuk pertanyaan pertanian umum, gunakan Tanya Tani AI.',
                'evidence' => [],
                'ai_generated' => false,
            ])->header('Cache-Control', 'private, no-store');
        }

        return response()->json([
            'supported' => true,
            'text' => $answer['explanation'],
            'evidence' => FarmerSales::evidence($report, $answer['evidence_ids']),
            'ai_generated' => true,
            'period' => ['from' => $report['from'], 'to' => $report['to'], 'previous_from' => $report['previous_from'],
                'previous_to' => $report['previous_to'], 'comparison' => $report['comparison']],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function pembeli(Request $request): View
    {
        $orders = Order::query()->where('buyer_id', $request->user()->id);
        $totals = (clone $orders)->toBase()->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')->pluck('total', 'status');
        $activeOrders = $orders->whereIn('status', [OrderStatus::Pending, OrderStatus::Accepted])
            ->with(['product:id,name', 'farmer:id,name'])->latest('id')->limit(3)->get();
        $publicPhotoIds = $activeOrders->isEmpty() ? [] : Product::query()->published()
            ->whereKey($activeOrders->pluck('product_id')->all())->pluck('id')->all();
        $availableProducts = Product::query()->published()->where('stock_kg', '>', 0);

        return view('dashboard.buyer', [
            'activeOrderCount' => (int) $totals->get(OrderStatus::Pending->value) + (int) $totals->get(OrderStatus::Accepted->value),
            'completedOrderCount' => (int) $totals->get(OrderStatus::Completed->value),
            'availableProductCount' => (clone $availableProducts)->count(),
            'orders' => $activeOrders,
            'publicPhotoIds' => $publicPhotoIds,
            'products' => $availableProducts->with('farmer:id,name')->latest('id')->limit(3)->get(),
            'marketCards' => $this->marketCards(),
        ]);
    }

    /** @return array<string, array<string, mixed>> */
    private function marketCards(): array
    {
        $cards = [];
        foreach (PriceCommodities::featured() as $slug => $commodity) {
            $cards[$slug] = $commodity + MarketPriceSeries::forCommodity($slug);
        }

        return $cards;
    }
}
