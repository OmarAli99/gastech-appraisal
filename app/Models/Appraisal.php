<?php

namespace App\Models;

use App\Enums\AppraisalStatus;
use App\Enums\ApprovalAction;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Appraisal extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'cycle_id',
        'reviewer_id',
        'final_score',
        'employee_acknowledged_at',
        'status',
        'manager_comment',
        'hr_comment',
    ];

    protected function casts(): array
    {
        return [
            'final_score' => 'decimal:2',
            'employee_acknowledged_at' => 'datetime',
            'status' => AppraisalStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(AppraisalCycle::class, 'cycle_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id')->withTrashed();
    }

    public function kpis(): HasMany
    {
        return $this->hasMany(AppraisalKpi::class);
    }

    public function approvalLogs(): HasMany
    {
        return $this->hasMany(ApprovalLog::class)->orderByDesc('created_at');
    }

    public function recalculateFinalScore(): float
    {
        $total = (float) $this->kpis()->sum('weighted_score');
        $rounded = round($total, 2);

        $this->final_score = $rounded;
        $this->saveQuietly();

        return $rounded;
    }

    public function totalWeight(): float
    {
        return round((float) $this->kpis()->sum('weight'), 2);
    }

    public function getRatingLabelAttribute(): string
    {
        return self::ratingLabelForScore((float) $this->final_score);
    }

    public function getRatingColorAttribute(): string
    {
        $score = (float) $this->final_score;

        return match (true) {
            $score >= 90 => 'success',
            $score >= 80 => 'info',
            $score >= 70 => 'warning',
            default => 'danger',
        };
    }

    public static function ratingLabelForScore(float $score): string
    {
        return match (true) {
            $score >= 90 => 'ممتاز',
            $score >= 80 => 'جيد جداً',
            $score >= 70 => 'جيد',
            default => 'يحتاج تحسين',
        };
    }

    public function logAction(ApprovalAction $action, ?string $notes = null, ?int $userId = null): ApprovalLog
    {
        return $this->approvalLogs()->create([
            'user_id' => $userId ?? auth()->id() ?? $this->user_id,
            'action' => $action,
            'notes' => $notes,
            'created_at' => now(),
        ]);
    }
}
