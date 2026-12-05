<?php

namespace App\Http\Controllers;

use App\Models\Field;
use App\Models\FieldJournalEntry;
use App\Support\FieldJournalCosts;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final class FieldJournalController extends Controller
{
    public function index(Request $request, Field $field): View
    {
        Gate::authorize('view', $field);
        $dates = FieldJournalCosts::dates($request, $field);

        return view('fields.journal', [
            'field' => $field, 'dates' => $dates,
            'costs' => FieldJournalCosts::summary($field, $dates['from'], $dates['to']),
            'categories' => FieldJournalEntry::CATEGORIES,
            'entries' => $field->journalEntries()->whereBetween('occurred_on', [$dates['from'], $dates['to']])->latest('occurred_on')->latest('id')->paginate(12)->withQueryString(),
        ]);
    }

    public function store(Request $request, Field $field): RedirectResponse
    {
        Gate::authorize('update', $field);
        $data = $request->validate([
            'occurred_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'category' => ['required', Rule::in(array_keys(FieldJournalEntry::CATEGORIES))],
            'notes' => ['required', 'string', 'max:2000'],
            'cost_rupiah' => ['required', 'integer', 'min:0', 'max:9999999999'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=6000,max_height=6000'],
        ], ['photo.*' => 'Unggah foto JPG, PNG, atau WebP maksimal 5 MB dan 6.000 piksel per sisi.',
            'cost_rupiah.*' => 'Masukkan biaya rupiah bulat 0–9.999.999.999 tanpa pemisah ribuan.',
            'occurred_on.*' => 'Gunakan tanggal kegiatan hari ini atau sebelumnya.', 'notes.*' => 'Isi catatan maksimal 2.000 karakter.']);
        $entry = new FieldJournalEntry;
        $entry->field_id = $field->id;
        $entry->occurred_on = $data['occurred_on'];
        $entry->category = $data['category'];
        $entry->notes = $data['notes'];
        $entry->cost_rupiah = (int) $data['cost_rupiah'];
        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('field-journal/'.$request->user()->id, 'local');
            if ($path === false) {
                throw ValidationException::withMessages(['photo' => 'Foto gagal disimpan. Coba lagi.']);
            }
            $entry->photo_path = $path;
        }
        try {
            $entry->save();
        } catch (Throwable $exception) {
            if ($entry->photo_path) {
                Storage::disk('local')->delete($entry->photo_path);
            }
            throw $exception;
        }
        $this->markStale($field);

        return to_route('petani.fields.journal', $field)->with('status', 'Catatan lahan disimpan.');
    }

    public function photo(Field $field, int $entry): StreamedResponse
    {
        Gate::authorize('view', $field);
        $record = $field->journalEntries()->findOrFail($entry);
        abort_unless($record->photo_path && Storage::disk('local')->exists($record->photo_path), 404);

        return Storage::disk('local')->response($record->photo_path, headers: ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function destroy(Field $field, int $entry): RedirectResponse
    {
        Gate::authorize('update', $field);
        $field->journalEntries()->findOrFail($entry)->delete();
        $this->markStale($field);

        return to_route('petani.fields.journal', $field)->with('status', 'Catatan dan foto dihapus. Total biaya diperbarui.');
    }

    private function markStale(Field $field): void
    {
        if ($field->recommendations()->exists()) {
            $field->recommendation_stale = true;
            $field->recommendation_stale_reason = 'journal_update';
            $field->save();
        }
    }
}
