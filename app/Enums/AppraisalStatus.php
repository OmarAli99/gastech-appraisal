<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AppraisalStatus: string implements HasLabel, HasColor
{
    case Draft = 'draft';
    case GoalsPending = 'goals_pending';
    case InProgress = 'in_progress';
    case PendingManager = 'pending_manager';
    case PendingSectorHead = 'pending_sector_head';
    case PendingHr = 'pending_hr';
    case Approved = 'approved';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Draft => 'مسودة',
            self::GoalsPending => 'بانتظار إقرار الأهداف',
            self::InProgress => 'قيد التنفيذ',
            self::PendingManager => 'بانتظار اعتماد المدير',
            self::PendingSectorHead => 'بانتظار اعتماد رئيس القطاع',
            self::PendingHr => 'بانتظار الموارد البشرية',
            self::Approved => 'معتمد نهائياً',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Draft => 'gray',
            self::GoalsPending => 'warning',
            self::InProgress => 'info',
            self::PendingManager => 'warning',
            self::PendingSectorHead => 'warning',
            self::PendingHr => 'primary',
            self::Approved => 'success',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->getLabel()])
            ->all();
    }
}
