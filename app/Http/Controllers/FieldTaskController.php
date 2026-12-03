<?php

namespace App\Http\Controllers;

use App\Models\Field;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

final class FieldTaskController extends Controller
{
    public function index(Field $field): View
    {
        Gate::authorize('view', $field);

        return view('fields.tasks', ['field' => $field,
            'tasks' => $field->tasks()->with('recommendation')->orderByRaw('completed_at IS NOT NULL')->orderByRaw('due_on IS NULL')->orderBy('due_on')->latest('id')->paginate(15)]);
    }

    public function store(Request $request, Field $field): RedirectResponse
    {
        Gate::authorize('update', $field);
        $data = $request->validate(['title' => ['required', 'string', 'max:500'],
            'reason' => ['nullable', 'string', 'max:1000'], 'due_on' => ['nullable', 'date_format:Y-m-d']]);
        $field->tasks()->create($data);

        return to_route('petani.fields.tasks', $field)->with('status', 'Tindakan ditambahkan.');
    }

    public function adopt(Request $request, Field $field): RedirectResponse
    {
        Gate::authorize('update', $field);
        $data = $request->validate(['recommendation_id' => ['required', 'integer'], 'action_index' => ['required', 'integer', 'min:0'], 'due_on' => ['nullable', 'date_format:Y-m-d']]);
        $recommendation = $field->recommendations()->findOrFail($request->integer('recommendation_id'));
        $title = $recommendation->recommended_actions[$data['action_index']] ?? null;
        abort_unless(is_string($title) && $title !== '', 422, 'Saran tindakan tidak ditemukan.');
        $field->tasks()->firstOrCreate(['field_recommendation_id' => $recommendation->id, 'action_index' => $data['action_index']],
            ['title' => $title, 'reason' => Str::limit($recommendation->summary, 2000), 'due_on' => $data['due_on'] ?? null]);

        return to_route('petani.fields.tasks', $field)->with('status', 'Saran AI masuk daftar tindakan. Periksa kondisi nyata sebelum melaksanakannya.');
    }

    public function update(Request $request, Field $field, int $task): RedirectResponse
    {
        Gate::authorize('update', $field);
        $data = $request->validate(['completed' => ['required', 'boolean'], 'due_on' => ['sometimes', 'nullable', 'date_format:Y-m-d']]);
        $record = $field->tasks()->findOrFail($task);
        $record->completed_at = $request->boolean('completed') ? ($record->completed_at ?? now()) : null;
        if (array_key_exists('due_on', $data)) {
            $record->due_on = $data['due_on'];
        }
        $record->save();

        return to_route('petani.fields.tasks', $field)->with('status', 'Status tindakan diperbarui.');
    }

    public function destroy(Field $field, int $task): RedirectResponse
    {
        Gate::authorize('update', $field);
        $field->tasks()->findOrFail($task)->delete();

        return to_route('petani.fields.tasks', $field)->with('status', 'Tindakan dihapus.');
    }
}
