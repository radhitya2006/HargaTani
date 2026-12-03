<?php

namespace App\Http\Requests;

use App\Models\Field;
use App\Support\BaliDistricts;
use App\Support\FieldCrops;
use App\Support\PolygonGeometry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

final class FieldRequest extends FormRequest
{
    public function authorize(): bool
    {
        $field = $this->route('field');

        return $field instanceof Field
            ? Gate::allows('update', $field)
            : Gate::allows('create', Field::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'crop_type' => ['required', Rule::in(array_keys(FieldCrops::ALL))],
            'planted_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'district' => ['required', Rule::in(BaliDistricts::ALL)],
            'bmkg_adm4' => ['nullable', 'string', 'regex:/\A51(?:\.\d{2}){2}\.\d{4}\z/'],
            'polygon_geojson' => [
                'required',
                'string',
                'max:30000',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    try {
                        PolygonGeometry::parseAndMeasure($value);
                    } catch (InvalidArgumentException $e) {
                        $fail($e->getMessage());
                    }
                },
            ],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Masukkan nama lahan.',
            'name.max' => 'Nama lahan maksimal 120 karakter.',
            'crop_type.*' => 'Pilih jenis tanaman yang tersedia.',
            'planted_on.*' => 'Pilih tanggal tanam hari ini atau sebelumnya.',
            'district.*' => 'Pilih kabupaten/kota di Bali.',
            'bmkg_adm4.regex' => 'Kode ADM4 BMKG Bali harus berformat 51.xx.xx.xxxx.',
            'polygon_geojson.required' => 'Gambar polygon batas lahan pada peta terlebih dahulu.',
            'notes.max' => 'Catatan lahan maksimal 500 karakter.',
        ];
    }
}
