<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppraisalKpi extends Model
{
    use HasFactory;

    protected $fillable = [
        'appraisal_id',
        'title',
        'description',
        'weight',
        'target_value',
        'actual_value',
        'score',
        'weighted_score',
        'evidence_file',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
            'score' => 'decimal:2',
            'weighted_score' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $kpi): void {
            $weight = (float) ($kpi->weight ?? 0);
            $score = (float) ($kpi->score ?? 0);
            $kpi->weighted_score = round(($score * $weight) / 100, 2);
        });

        static::saved(function (self $kpi): void {
            $kpi->appraisal?->recalculateFinalScore();
        });

        static::deleted(function (self $kpi): void {
            $kpi->appraisal?->recalculateFinalScore();
        });
    }

    public function appraisal(): BelongsTo
    {
        return $this->belongsTo(Appraisal::class);
    }

    public static function calculateWeightedScore(float|int|string|null $score, float|int|string|null $weight): float
    {
        return round((((float) $score) * ((float) $weight)) / 100, 2);
    }
}
