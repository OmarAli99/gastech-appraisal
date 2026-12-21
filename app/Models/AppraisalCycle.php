<?php

namespace App\Models;

use App\Enums\CycleStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AppraisalCycle extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'year',
        'quarter',
        'start_date',
        'end_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'quarter' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'status' => CycleStatus::class,
        ];
    }

    public function appraisals(): HasMany
    {
        return $this->hasMany(Appraisal::class, 'cycle_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', CycleStatus::Active);
    }

    public function getQuarterLabelAttribute(): string
    {
        return match ($this->quarter) {
            1 => 'الربع الأول',
            2 => 'الربع الثاني',
            3 => 'الربع الثالث',
            4 => 'الربع الرابع',
            default => "الربع {$this->quarter}",
        };
    }
}
