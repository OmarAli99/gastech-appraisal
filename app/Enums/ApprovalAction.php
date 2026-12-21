<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ApprovalAction: string implements HasLabel, HasColor
{
    case Submitted = 'submitted';
    case Acknowledged = 'acknowledged';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case ReturnedForEdit = 'returned_for_edit';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Submitted => 'إرسال للاعتماد',
            self::Acknowledged => 'إقرار واستلام الأهداف',
            self::Approved => 'اعتماد',
            self::Rejected => 'رفض',
            self::ReturnedForEdit => 'إرجاع للتعديل',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Submitted => 'info',
            self::Acknowledged => 'primary',
            self::Approved => 'success',
            self::Rejected => 'danger',
            self::ReturnedForEdit => 'warning',
        };
    }
}
