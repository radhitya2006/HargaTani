<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Field;
use App\Models\FieldJournalEntry;
use App\Models\FieldObservation;
use App\Models\FieldRecommendation;
use App\Models\FieldTask;
use App\Models\Order;
use App\Models\Product;
use App\Models\SavedCalculation;
use App\Models\User;
use App\Support\BaliAdm4;
use App\Support\HarvestCalculator;
use App\Support\PolygonGeometry;
use App\Support\PriceCommodities;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class LocalDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Data demo hanya boleh dibuat saat APP_ENV=local.');
        }

        DB::transaction(function (): void {
            $this->call(LocalAccountSeeder::class);
            $farmer = User::query()->where('email', config('seeding.local_accounts.petani.email'))->firstOrFail();
            $buyer = User::query()->where('email', config('seeding.local_accounts.pembeli.email'))->firstOrFail();
            // No account passwords, addresses or other existing profile fields are changed.
            $other = $this->record(User::class, ['email' => 'petani.demo.kedua@hargatani.test'], [
                'name' => 'Petani Kedua [DEMO]', 'password' => Str::random(40),
                'role' => Role::Petani, 'is_active' => true, 'email_verified_at' => now(),
            ]);
            if ($other->role !== Role::Petani || ! $other->is_active) {
                throw new RuntimeException('Email petani demo kedua sudah digunakan oleh akun yang tidak sesuai.');
            }

            $products = [];
            foreach (['cabai-merah-besar', 'cabai-rawit-merah', 'bawang-merah', 'beras-medium-1',
                'bawang-putih', 'cabai-rawit-hijau', 'cabai-merah-keriting', 'beras-super-1',
                'bawang-merah', 'cabai-merah-besar', 'beras-medium-2', 'bawang-putih'] as $i => $commodity) {
                $owner = $i < 8 ? $farmer : $other;
                $name = '[DEMO '.sprintf('%02d', $i + 1).'] '.PriceCommodities::ALL[$commodity]['name'];
                $photo = 'demo/products/'.PriceCommodities::ALL[$commodity]['image'];
                $source = public_path('images/remake/'.PriceCommodities::ALL[$commodity]['image']);
                if (! Storage::disk('local')->exists($photo)) {
                    $bytes = file_get_contents($source);
                    if ($bytes === false || ! Storage::disk('local')->put($photo, $bytes)) {
                        throw new RuntimeException('Gagal menyiapkan foto produk demo.');
                    }
                }
                $products[] = $this->record(Product::class, ['farmer_id' => $owner->id, 'name' => $name], [
                    'commodity' => $commodity,
                    'description' => 'DATA DEMO untuk mencoba HargaTani. Foto merupakan ilustrasi dari aset aplikasi. Harga dan stok bukan penawaran nyata.',
                    'photo_path' => $photo, 'price_per_kg' => [32000, 45000, 28000, 13500, 30000, 35000, 38000, 16000][$i % 8],
                    'stock_kg' => $i === 5 ? '0.00' : (string) (100 + $i * 15),
                    'harvested_on' => CarbonImmutable::today('Asia/Makassar')->subDays(2 + $i % 4),
                    'district' => $i < 8 ? 'Tabanan' : 'Badung',
                    'pickup_location' => 'Lokasi pengambilan [DEMO], bukan alamat penawaran nyata',
                    'status' => match ($i) {
                        6 => 'draf', 7 => 'arsip', default => 'aktif'
                    },
                    'description_ai_generated' => false,
                ]);
            }

            $anchor = CarbonImmutable::today('Asia/Makassar')->startOfDay();
            for ($i = 0; $i < 36; $i++) {
                $product = $products[$i < 30 ? $i % 5 : 8 + $i % 4];
                $status = match (true) {
                    $i < 20 || ($i >= 30 && $i < 34) => OrderStatus::Completed,
                    $i < 23 || $i === 34 => OrderStatus::Pending,
                    $i < 26 || $i === 35 => OrderStatus::Accepted,
                    $i < 28 => OrderStatus::Rejected,
                    default => OrderStatus::Cancelled,
                };
                $placed = $anchor->subDays($i < 10 ? 2 + $i : ($i < 20 ? 32 + $i - 10 : 1 + $i % 5))->setTime(8, 0);
                $token = '674d0000-0000-4000-8000-'.sprintf('%012d', $i + 1);
                if (Order::query()->where('buyer_id', $buyer->id)->where('submission_token', $token)->exists()) {
                    continue;
                }
                $quantity = ($i < 10 ? 3 : 8) + $i % 5;
                $order = new Order;
                $order->forceFill([
                    'product_id' => $product->id, 'farmer_id' => $product->farmer_id, 'buyer_id' => $buyer->id,
                    'submission_token' => $token, 'quantity_kg' => $quantity,
                    'price_per_kg' => $product->price_per_kg, 'total_price' => $quantity * $product->price_per_kg,
                    'status' => $status, 'notes' => '[DEMO] Pesanan contoh nomor '.($i + 1).'; bukan transaksi nyata.',
                    'fulfillment_method' => $i % 2 === 0 ? Order::FULFILLMENT_PICKUP : Order::FULFILLMENT_DELIVERY,
                    'delivery_district' => $i % 2 === 0 ? null : 'Denpasar',
                    'delivery_address' => $i % 2 === 0 ? null : '[DEMO] Alamat latihan pengantaran, bukan alamat nyata',
                    'buyer_contact' => '[DEMO] Kontak belum diisi',
                    'created_at' => $placed, 'updated_at' => $status === OrderStatus::Pending ? $placed : $placed->addHours(6),
                ])->save();
                $history = [[OrderStatus::Pending, $buyer->id, $placed, null]];
                if (in_array($status, [OrderStatus::Accepted, OrderStatus::Completed], true)) {
                    $history[] = [OrderStatus::Accepted, $product->farmer_id, $placed->addHours(2), null];
                }
                if ($status === OrderStatus::Completed) {
                    $history[] = [$status, $buyer->id, $placed->addHours(6), null];
                } elseif ($status === OrderStatus::Rejected) {
                    $history[] = [$status, $product->farmer_id, $placed->addHours(6), '[DEMO] Pengantaran tidak dapat dipenuhi.'];
                } elseif ($status === OrderStatus::Cancelled) {
                    $history[] = [$status, $buyer->id, $placed->addHours(6), '[DEMO] Pembeli membatalkan saat menunggu.'];
                }
                foreach ($history as [$state, $actor, $time, $reason]) {
                    $order->statusChanges()->create(['status' => $state, 'actor_id' => $actor, 'created_at' => $time, 'reason' => $reason]);
                }
            }

            $this->call(LocalReviewSeeder::class);
            $this->fields($farmer, $anchor);
            foreach (['cabai-rawit-merah', 'bawang-merah', 'beras-medium-1'] as $i => $commodity) {
                $inputs = HarvestCalculator::validate([
                    'komoditas' => $commodity, 'daerah' => 'tabanan', 'biaya_panen' => (string) (2000000 + $i * 500000),
                    'jumlah_kg' => (string) (250 + $i * 100), 'susut_persen' => '5', 'tambahan_keuntungan' => '20',
                    'ubah_harga_persen' => '-10',
                ]);
                $this->record(SavedCalculation::class, ['user_id' => $farmer->id, 'title' => '[DEMO] Simulasi '.PriceCommodities::ALL[$commodity]['name']], [
                    'inputs' => $inputs, 'result' => HarvestCalculator::calculate($inputs), 'reference' => null,
                ]);
            }
        });

        $this->command?->info('Data demo siap: 12 produk, 36 pesanan, 2 lahan, jurnal/tindakan dan 3 riwayat kalkulator. Data lama tidak ditimpa.');
        $this->command?->info('Harga PIHPS, berita, cuaca nyata dan jawaban Gemini tidak dipalsukan oleh seeder ini.');
    }

    private function fields(User $farmer, CarbonImmutable $anchor): void
    {
        foreach (['cabai-merah-besar', 'padi'] as $i => $crop) {
            $lat = -8.541 + $i * 0.002;
            $lng = 115.125;
            $geometry = PolygonGeometry::parseAndMeasure(['type' => 'Polygon', 'coordinates' => [[
                [$lng, $lat], [$lng + 0.001, $lat], [$lng + 0.001, $lat + 0.001], [$lng, $lat + 0.001], [$lng, $lat],
            ]]]);
            $field = $this->record(Field::class, ['user_id' => $farmer->id, 'name' => '[DEMO] Area '.($i + 1).' '.ucfirst($crop)], [
                'crop_type' => $crop, 'planted_on' => $anchor->subDays(45 + $i * 15), 'district' => 'Tabanan',
                'bmkg_adm4' => BaliAdm4::adm4ForDistrict('Tabanan'), 'polygon_geojson' => $geometry['geojson'],
                'centroid_lat' => $geometry['centroid_lat'], 'centroid_lng' => $geometry['centroid_lng'],
                'area_hectares' => $geometry['area_hectares'],
                'notes' => '[DEMO] Batas lokasi dan observasi sintetis untuk latihan, bukan pengamatan lahan nyata.',
            ]);
            $observation = null;
            for ($j = 0; $j < 6; $j++) {
                $red = 0.15;
                $nir = 0.42 + $j * 0.02 - $i * 0.01;
                $observation = $this->record(FieldObservation::class, ['field_id' => $field->id, 'scene_id' => 'DEMO-'.$i.'-'.$j], [
                    'observed_on' => $anchor->subDays(28 - $j * 5), 'source' => 'demo_manual',
                    'b04_red' => $red, 'b08_nir' => $nir, 'ndvi' => round(($nir - $red) / ($nir + $red), 4),
                    'cloud_cover_pct' => null, 'fetched_at' => $anchor, 'created_at' => $anchor,
                ]);
            }
            $this->record(FieldRecommendation::class, ['field_id' => $field->id, 'trigger_reason' => 'demo_fixture'], [
                'field_observation_id' => $observation->id, 'condition_level' => 'perlu_pantauan',
                'summary' => '[DEMO] Contoh tampilan rekomendasi, bukan hasil Gemini atau diagnosis lahan nyata.',
                'possible_factors' => ['[DEMO] Kondisi tanaman perlu diperiksa langsung.'],
                'recommended_actions' => ['[DEMO] Catat kondisi daun pada jurnal.', '[DEMO] Periksa kondisi saluran air.'],
                'confidence_level' => 'rendah', 'confidence_note' => 'Seluruh observasi merupakan data uji sintetis.',
                'field_inspection_needed' => true, 'inspection_reason' => 'Data demo tidak menggantikan pemeriksaan nyata.',
                'context_snapshot' => ['demo' => true], 'ai_generated' => false, 'generated_at' => $anchor,
            ]);
            foreach (['bibit' => 250000, 'pupuk' => 180000, 'pengamatan' => 0] as $category => $cost) {
                $this->record(FieldJournalEntry::class, ['field_id' => $field->id, 'notes' => '[DEMO] Catatan kegiatan '.$category], [
                    'occurred_on' => $anchor->subDays(5), 'category' => $category, 'cost_rupiah' => $cost,
                ]);
            }
            foreach (['Periksa saluran air', 'Catat kondisi daun', 'Periksa kelembapan secara langsung'] as $j => $title) {
                $this->record(FieldTask::class, ['field_id' => $field->id, 'title' => '[DEMO] '.$title], [
                    'reason' => 'Tugas latihan, bukan rekomendasi dari pengamatan nyata.',
                    'due_on' => $anchor->addDays($j - 1), 'completed_at' => $j === 0 ? $anchor->subDay() : null,
                ]);
            }
        }
    }

    /**
     * @template T of Model
     *
     * @param  class-string<T>  $class
     * @param  array<string, mixed>  $identity
     * @param  array<string, mixed>  $values
     * @return T
     */
    private function record(string $class, array $identity, array $values): Model
    {
        $existing = $class::query()->where($identity)->first();
        if ($existing !== null) {
            return $existing;
        }

        $model = new $class;
        $model->forceFill($identity + $values)->save();

        return $model;
    }
}
