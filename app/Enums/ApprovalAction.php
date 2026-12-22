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
    case SectorHeadApproved = 'sector_head_approved';
    case ReturnedToManager = 'returned_to_manager';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Submitted => 'إرسال للاعتماد',
            self::Acknowledged => 'إقرار واستلام الأهداف',
            self::Approved => 'اعتماد',
            self::Rejected => 'رفض',
            self::ReturnedForEdit => 'إرجاع للتعديل',
            self::SectorHeadApproved => 'اعتماد رئيس القطاع',
            self::ReturnedToManager => 'إرجاع للمدير المباشر',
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
            self::SectorHeadApproved => 'success',
            self::ReturnedToManager => 'warning',
        };
    }
}
