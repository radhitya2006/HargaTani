<?php

namespace App\Services;

use App\Models\Field;
use App\Models\FieldRecommendation;
use App\Support\FieldMonitoringContext;
use Illuminate\Support\Facades\DB;
use UnexpectedValueException;

final class FieldRecommendationService
{
    public function __construct(private readonly GeminiAssistant $assistant) {}

    public function generate(Field $field, string $triggerReason = 'manual_request'): FieldRecommendation
    {
        if (! GeminiAssistant::available()) {
            throw new UnexpectedValueException('Layanan rekomendasi AI Gemini belum dikonfigurasi. Isi GEMINI_API_KEY di .env terlebih dahulu.');
        }

        $context = FieldMonitoringContext::build($field);
        $reply = $this->assistant->generateFieldRecommendation($context);
        if ($reply === null) {
            throw new UnexpectedValueException('Gemini AI gagal menyusun rekomendasi saat ini. Data NDVI dan cuaca tetap dapat dipantau di atas.');
        }

        return DB::transaction(function () use ($field, $triggerReason, $context, $reply): FieldRecommendation {
            $latestObs = $field->latestObservation()->first();
            $latestWeather = $field->latestWeather()->first();

            $recommendation = new FieldRecommendation;
            $recommendation->field_id = $field->id;
            $recommendation->field_observation_id = $latestObs?->id;
            $recommendation->field_weather_snapshot_id = $latestWeather?->id;
            $recommendation->condition_level = $reply['condition_level'];
            $recommendation->summary = $reply['summary'];
            $recommendation->possible_factors = $reply['possible_factors'];
            $recommendation->recommended_actions = $reply['recommended_actions'];
            $recommendation->confidence_level = $reply['confidence_level'];
            $recommendation->confidence_note = $reply['confidence_note'] ?: null;
            $recommendation->field_inspection_needed = $reply['field_inspection_needed'];
            $recommendation->inspection_reason = $reply['inspection_reason'] ?: null;
            $recommendation->trigger_reason = $triggerReason;
            $recommendation->context_snapshot = $context;
            $recommendation->ai_generated = true;
            $recommendation->generated_at = now();
            $recommendation->save();

            $field->recommendation_stale = false;
            $field->recommendation_stale_reason = null;
            $field->save();

            return $recommendation;
        });
    }
}
