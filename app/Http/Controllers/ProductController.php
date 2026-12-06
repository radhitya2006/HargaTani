<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Http\Requests\ProductRequest;
use App\Models\Product;
use App\Services\GeminiAssistant;
use App\Support\BaliDistricts;
use App\Support\FarmerSales;
use App\Support\PriceCommodities;
use App\Support\ProductPhoto;
use App\Support\ProductReviews;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final class ProductController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Product::class);

        return view('products.index', [
            'products' => Product::query()->where('farmer_id', $request->user()?->id)->latest('id')->paginate(12),
            'commodities' => PriceCommodities::ALL,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Product::class);

        return $this->form(
            defaultDistrict: $request->user()?->district,
            defaultPickupLocation: $request->user()?->address,
        );
    }

    public function performance(Request $request, Product $product): Response
    {
        Gate::authorize('view', $product);
        $data = $request->validate(['tab' => ['sometimes', 'required', 'in:sales,reviews']]);
        $tab = $data['tab'] ?? 'sales';

        return response()->view('products.performance', [
            'product' => $product,
            'tab' => $tab,
            'sales' => $tab === 'sales' ? FarmerSales::forRequest($request->user()->id, $request, $product) : null,
            'reviewStats' => $tab === 'reviews' ? ProductReviews::overview($product) : null,
            'reviews' => $tab === 'reviews' ? ProductReviews::query($product)
                ->latest('order_reviews.created_at')->orderByDesc('order_reviews.id')
                ->paginate(3, ['order_reviews.*'], 'reviews_page')->withQueryString() : null,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function generateDescription(Request $request, GeminiAssistant $assistant): JsonResponse
    {
        Gate::authorize('create', Product::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'commodity' => ['required', Rule::in(array_keys(PriceCommodities::ALL))],
            'district' => ['nullable', Rule::in(BaliDistricts::ALL)],
            'pickup_location' => ['nullable', 'string', 'max:250'],
            'harvested_on' => ['nullable', 'date_format:Y-m-d'],
            'price_per_kg' => ['nullable', 'integer', 'min:1', 'max:9999999999'],
            'stock_kg' => ['nullable', 'string', 'max:20'],
        ], [
            'name.required' => 'Isi nama produk terlebih dahulu.',
            'commodity.*' => 'Pilih komoditas yang tersedia terlebih dahulu.',
        ]);

        $harvestedLabel = isset($data['harvested_on'])
            ? CarbonImmutable::parse($data['harvested_on'], 'Asia/Makassar')->settings(['locale' => 'id'])->translatedFormat('j F Y')
            : null;

        $details = [
            'name' => $data['name'],
            'commodity_name' => PriceCommodities::ALL[$data['commodity']]['name'],
            'district' => $data['district'] ?? null,
            'pickup_location' => $data['pickup_location'] ?? null,
            'harvested_on' => $harvestedLabel,
            'price_per_kg' => isset($data['price_per_kg']) ? (int) $data['price_per_kg'] : null,
            'stock_kg' => $data['stock_kg'] ?? null,
        ];

        $geminiConfigured = GeminiAssistant::available();
        $description = $geminiConfigured ? $assistant->generateProductDescription($details) : null;

        if ($description !== null) {
            return response()->json([
                'description' => $description,
                'ai_generated' => true,
                'source' => 'gemini',
            ])->header('Cache-Control', 'private, no-store');
        }

        $notice = $geminiConfigured
            ? 'Layanan Gemini AI sedang tidak dapat dihubungi, deskripsi diisi otomatis dari rincian produk.'
            : 'Deskripsi diisi otomatis dari rincian produk (isi GEMINI_API_KEY di .env untuk menggunakan Gemini AI).';

        return response()->json([
            'description' => $this->buildFallbackDescription($details),
            'ai_generated' => false,
            'source' => 'template',
            'notice' => $notice,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $farmerId = $request->user()->id;
        $photo = $this->savePhoto($request->file('photo'), $farmerId);
        try {
            $product = new Product($request->safe()->except(['photo', 'description_ai_generated']));
            $product->farmer_id = $farmerId;
            $product->photo_path = $photo;
            $product->description_ai_generated = $request->boolean('description_ai_generated');
            $product->save();
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($photo);

            throw $exception;
        }

        return to_route('petani.products.edit', $product)->with('status', 'Draf produk disimpan.');
    }

    public function edit(Product $product): View
    {
        Gate::authorize('view', $product);

        return $this->form($product);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $photo = $request->hasFile('photo') ? $this->savePhoto($request->file('photo'), $request->user()->id) : null;
        try {
            $oldPhoto = DB::transaction(function () use ($request, $product, $photo): ?string {
                $current = Product::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
                $current->fill($request->safe()->except(['photo', 'stock_kg', 'stock_before', 'description_ai_generated']));
                if ($request->has('description_ai_generated')) {
                    $current->description_ai_generated = $request->boolean('description_ai_generated');
                }
                $stockBefore = BigDecimal::of((string) $request->validated('stock_before'));
                $newStock = BigDecimal::of((string) $request->validated('stock_kg'));
                if (! $newStock->isEqualTo($stockBefore) && ! $newStock->isEqualTo($current->stock_kg)) {
                    if (! $stockBefore->isEqualTo($current->stock_kg)) {
                        throw ValidationException::withMessages([
                            'stock_conflict' => 'Stok berubah sejak formulir dibuka. Periksa stok terbaru sebelum menyimpan.',
                        ]);
                    }
                    $allocated = $current->orders()->where('status', OrderStatus::Accepted)->sum('quantity_kg');
                    if ($newStock->plus((string) $allocated)->isGreaterThan(Product::MAX_STOCK_KG)) {
                        throw ValidationException::withMessages([
                            'stock_kg' => 'Stok tersedia ditambah jumlah yang dialokasikan ke pesanan diterima melebihi batas stok.',
                        ]);
                    }
                    $current->stock_kg = (string) $newStock;
                }
                $oldPhoto = null;
                if ($photo !== null) {
                    $oldPhoto = $current->photo_path;
                    $current->photo_path = $photo;
                }
                $current->save();

                return $oldPhoto;
            });
        } catch (Throwable $exception) {
            if ($photo !== null) {
                Storage::disk('local')->delete($photo);
            }

            throw $exception;
        }

        if ($oldPhoto !== null) {
            Storage::disk('local')->delete($oldPhoto);
        }

        return to_route('petani.products.edit', $product)->with('status', 'Perubahan produk disimpan.');
    }

    public function updateStatus(Request $request, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);
        $action = $request->input('action');
        [$changes, $message] = match ($action) {
            'publish' => [['status' => ProductStatus::Active], 'Produk diterbitkan.'],
            'archive' => [['status' => ProductStatus::Archived], 'Produk diarsipkan.'],
            'sell_out' => [['stock_kg' => '0.00'], 'Stok produk ditandai habis.'],
            default => throw ValidationException::withMessages(['action' => 'Pilih tindakan produk yang tersedia.']),
        };

        DB::transaction(function () use ($product, $action, $changes): void {
            $current = Product::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
            if ($action === 'sell_out' && $current->status !== ProductStatus::Active) {
                throw ValidationException::withMessages(['action' => 'Terbitkan produk sebelum menandainya habis.']);
            }

            $current->forceFill($changes)->save();
        });

        return to_route('petani.products.edit', $product)->with('status', $message);
    }

    public function photo(Product $product): StreamedResponse
    {
        Gate::authorize('view', $product);

        return ProductPhoto::response($product);
    }

    private function form(?Product $product = null, ?string $defaultDistrict = null, ?string $defaultPickupLocation = null): View
    {
        return view('products.form', [
            'product' => $product,
            'defaultDistrict' => $defaultDistrict,
            'defaultPickupLocation' => $defaultPickupLocation,
            'commodities' => PriceCommodities::ALL,
            'districts' => BaliDistricts::ALL,
        ]);
    }

    /**
     * @param  array{name: string, commodity_name: string, district: string|null, pickup_location: string|null, harvested_on: string|null, price_per_kg: int|null, stock_kg: string|null}  $details
     */
    private function buildFallbackDescription(array $details): string
    {
        $intro = "{$details['name']} ({$details['commodity_name']})";
        if (filled($details['district'])) {
            $intro .= " dari {$details['district']}, Bali";
        }
        $intro .= '.';

        $sentences = [$intro];
        if (filled($details['harvested_on'])) {
            $sentences[] = "Dipanen pada {$details['harvested_on']}.";
        }

        $availability = [];
        if (filled($details['stock_kg'])) {
            $availability[] = 'stok tersedia '.str_replace('.', ',', (string) $details['stock_kg']).' kg';
        }
        if ($details['price_per_kg'] !== null) {
            $availability[] = 'harga Rp'.number_format($details['price_per_kg'], 0, ',', '.').'/kg';
        }
        if (filled($details['pickup_location'])) {
            $availability[] = "lokasi pengambilan di {$details['pickup_location']}";
        }

        if ($availability !== []) {
            $sentences[] = ucfirst(implode(', ', $availability)).'.';
        } else {
            $sentences[] = 'Siap dipesan langsung melalui HargaTani.';
        }

        return implode(' ', $sentences);
    }

    /** @param UploadedFile|array<array-key, mixed>|null $file */
    private function savePhoto(UploadedFile|array|null $file, int $farmerId): string
    {
        if ($file instanceof UploadedFile) {
            $path = $file->store(Product::photoDirectory($farmerId), 'local');
            if ($path !== false) {
                return $path;
            }
        }

        throw ValidationException::withMessages(['photo' => 'Foto tidak dapat disimpan. Coba unggah kembali.']);
    }
}
