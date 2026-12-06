<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Field;
use App\Models\FieldJournalEntry;
use App\Models\FieldRecommendation;
use App\Models\User;
use App\Support\FieldMonitoringContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class FieldWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now('Asia/Makassar')->setDate(2026, 12, 3)->setTime(10, 0));
        Http::preventStrayRequests();
        Storage::fake('local');
    }

    private function farmer(): User
    {
        return User::factory()->create(['role' => Role::Petani]);
    }

    private function field(User $owner, string $crop = 'cabai-rawit-merah'): Field
    {
        return Field::forceCreate(['user_id' => $owner->id, 'name' => 'Lahan uji alur', 'crop_type' => $crop,
            'planted_on' => '2026-11-01', 'district' => 'Tabanan', 'bmkg_adm4' => '51.02.05.2001',
            'polygon_geojson' => ['type' => 'Polygon', 'coordinates' => [[[115.12, -8.54], [115.122, -8.54], [115.122, -8.538], [115.12, -8.54]]]],
            'centroid_lat' => '-8.539', 'centroid_lng' => '115.121', 'area_hectares' => '2.4']);
    }

    private function entry(Field $field, string $date, string $category, int $cost): FieldJournalEntry
    {
        return FieldJournalEntry::forceCreate(['field_id' => $field->id, 'occurred_on' => $date, 'category' => $category, 'notes' => 'Catatan uji', 'cost_rupiah' => $cost]);
    }

    private function recommendation(Field $field): FieldRecommendation
    {
        return FieldRecommendation::forceCreate(['field_id' => $field->id, 'condition_level' => 'perlu_pantauan',
            'summary' => 'Periksa saluran air berdasarkan laporan lapangan.', 'possible_factors' => ['Aliran perlu diperiksa'],
            'recommended_actions' => ['Periksa saluran air bagian barat.', 'Catat kondisi daun.'],
            'confidence_level' => 'rendah', 'field_inspection_needed' => true, 'trigger_reason' => 'manual_request',
            'context_snapshot' => ['ndvi' => ['latest' => null]], 'ai_generated' => true, 'generated_at' => now()]);
    }

    public function test_location_search_is_explicit_cached_bali_scoped_and_coordinates_need_no_provider(): void
    {
        $url = route('petani.fields.location.search');
        $this->getJson($url.'?q=Munggu')->assertUnauthorized();
        $owner = $this->farmer();
        $this->actingAs($owner)->getJson($url.'?q=-8.54,115.12')->assertOk()->assertJsonPath('results.0.lat', -8.54);
        Http::assertNothingSent();
        $this->getJson($url.'?q=115.12,-8.54')->assertUnprocessable();
        Http::fake(['photon.komoot.io/*' => fn ($request) => $request['q'] === 'Tabanan' ? Http::response([], 503) : Http::response(['features' => [
            ['geometry' => ['coordinates' => [115.12, -8.54]], 'properties' => ['name' => 'Munggu', 'state' => 'Bali']],
            ['geometry' => ['coordinates' => [13.3, 52.5]], 'properties' => ['name' => 'Berlin']],
        ]])]);
        $this->getJson($url.'?q=Munggu')->assertOk()->assertJsonCount(1, 'results')->assertJsonPath('results.0.label', 'Munggu, Bali');
        $this->getJson($url.'?q=Munggu')->assertOk();
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['bbox'] === '114.4,-8.95,115.75,-8');
        $this->getJson($url.'?q=Tabanan')->assertStatus(429);
        Cache::forget('field-location-request-window');
        $this->getJson($url.'?q=Tabanan')->assertStatus(503);
    }

    public function test_journal_photo_is_private_owner_scoped_and_deleted_with_the_note(): void
    {
        $owner = $this->farmer();
        $field = $this->field($owner);
        $rec = $this->recommendation($field);
        $this->actingAs($owner)->post(route('petani.fields.journal.store', $field), [
            'occurred_on' => '2026-12-02', 'category' => 'pupuk', 'notes' => 'Mencatat kegiatan pemupukan.',
            'cost_rupiah' => '150000', 'photo' => UploadedFile::fake()->image('catatan.jpg'),
        ])->assertRedirect(route('petani.fields.journal', $field));
        $entry = $field->journalEntries()->sole();
        Storage::disk('local')->assertExists($entry->photo_path);
        $this->assertTrue($field->refresh()->recommendation_stale);
        $this->assertSame('journal_update', $field->recommendation_stale_reason);
        $this->get(route('petani.fields.journal.photo', [$field, $entry]))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Cache-Control', 'no-store, private');
        $this->get(route('petani.fields.journal', $field))->assertOk()->assertSeeText('Mencatat kegiatan pemupukan.');
        $context = FieldMonitoringContext::build($field);
        $this->assertSame('Mencatat kegiatan pemupukan.', $context['field_journal'][0]['farmer_report']);
        $this->assertArrayNotHasKey('photo_path', $context['field_journal'][0]);
        $this->actingAs($this->farmer())->get(route('petani.fields.journal.photo', [$field, $entry]))->assertForbidden();
        $this->delete(route('petani.fields.journal.delete', [$field, $entry]))->assertForbidden();
        $this->actingAs($owner)->delete(route('petani.fields.journal.delete', [$field, $entry]))->assertRedirect();
        Storage::disk('local')->assertMissing($entry->photo_path);
        $this->assertDatabaseMissing('field_journal_entries', ['id' => $entry->id]);
    }

    public function test_journal_rejects_future_dates_negative_costs_and_non_image_uploads(): void
    {
        $field = $this->field($owner = $this->farmer());
        $this->actingAs($owner)->post(route('petani.fields.journal.store', $field), [
            'occurred_on' => '2026-12-04', 'category' => 'pupuk', 'notes' => 'Uji', 'cost_rupiah' => '-1',
            'photo' => UploadedFile::fake()->create('fake.svg', 20, 'image/svg+xml'),
        ])->assertSessionHasErrors(['occurred_on', 'cost_rupiah', 'photo']);
        $this->assertDatabaseCount('field_journal_entries', 0);
    }

    public function test_cost_transfer_is_exact_date_filtered_owner_only_and_requires_actual_yield(): void
    {
        $field = $this->field($owner = $this->farmer());
        $this->entry($field, '2026-11-02', 'bibit', 200000);
        $this->entry($field, '2026-12-02', 'pupuk', 150000);
        $this->entry($field, '2026-12-02', 'pengamatan', 25000);
        $url = route('calculator.show', ['lahan' => $field->id, 'mulai' => '2026-12-01', 'sampai' => '2026-12-03']);
        $response = $this->actingAs($owner)->get($url)->assertOk();
        $inputs = $response->viewData('inputs');
        $this->assertSame('175000', $inputs['biaya_panen']);
        $this->assertSame('150000', $inputs['rincian']['pupuk']);
        $this->assertSame('25000', $inputs['rincian']['lainnya']);
        $this->assertSame('0', $inputs['rincian']['bibit']);
        $this->assertSame('cabai-rawit-merah', $inputs['komoditas']);
        $this->assertArrayNotHasKey('jumlah_kg', $inputs);
        $this->assertNull($response->viewData('analysis'));
        $this->actingAs($this->farmer())->get($url)->assertForbidden();
        $rice = $this->field($owner, 'padi');
        $this->actingAs($owner)->get(route('calculator.show', ['lahan' => $rice->id]))->assertOk()->assertViewHas('inputs', fn ($values) => $values['komoditas'] === '');
        $this->get(route('petani.fields.journal', ['field' => $field, 'mulai' => '2026-12-03', 'sampai' => '2026-12-01']))->assertSessionHasErrors('sampai');
    }

    public function test_ai_actions_are_reviewed_deduplicated_and_can_be_completed_and_reopened(): void
    {
        $field = $this->field($owner = $this->farmer());
        $rec = $this->recommendation($field);
        $url = route('petani.fields.tasks.adopt', $field);
        $this->actingAs($owner)->get(route('petani.fields.show', $field))->assertOk()->assertSeeText('Masukkan ke daftar tindakan');
        foreach ([1, 2] as $_) {
            $this->post($url, ['recommendation_id' => $rec->id, 'action_index' => 0, 'title' => 'Not the stored advice'])->assertRedirect();
        }
        $task = $field->tasks()->sole();
        $this->assertSame('Periksa saluran air bagian barat.', $task->title);
        $this->patch(route('petani.fields.tasks.update', [$field, $task]), ['completed' => true])->assertRedirect();
        $this->assertNotNull($task->refresh()->completed_at);
        $this->patch(route('petani.fields.tasks.update', [$field, $task]), ['completed' => false, 'due_on' => '2026-12-06'])->assertRedirect();
        $this->assertNull($task->refresh()->completed_at);
        $this->get(route('petani.fields.tasks', $field))->assertOk()->assertSeeText('Periksa saluran air bagian barat.');
        $foreign = $this->field($this->farmer());
        $foreignRec = $this->recommendation($foreign);
        $this->post($url, ['recommendation_id' => $foreignRec->id, 'action_index' => 0])->assertNotFound();
        $this->post($url, ['recommendation_id' => $rec->id, 'action_index' => 99])->assertUnprocessable();
        $this->actingAs($this->farmer())->patch(route('petani.fields.tasks.update', [$field, $task]), ['completed' => true])->assertForbidden();
        $this->assertDatabaseCount('field_tasks', 1);
    }

    public function test_field_and_account_deletion_remove_private_journal_photos(): void
    {
        $owner = $this->farmer();
        foreach (['field', 'account'] as $mode) {
            $field = $this->field($owner);
            Storage::disk('local')->put($path = 'field-journal/'.$owner->id.'/'.$mode.'.jpg', 'test contents');
            $entry = $this->entry($field, '2026-12-01', 'pengamatan', 0);
            $entry->photo_path = $path;
            $entry->save();
            $field->tasks()->create(['title' => 'Tindakan uji']);
            if ($mode === 'field') {
                $field->delete();
            } else {
                $owner->delete();
            }
            Storage::disk('local')->assertMissing($path);
            $this->assertDatabaseMissing('field_journal_entries', ['id' => $entry->id]);
        }
        $this->assertDatabaseCount('field_tasks', 0);
    }
}
