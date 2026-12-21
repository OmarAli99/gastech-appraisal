<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasLabel, HasColor
{
    case Employee = 'employee';
    case Manager = 'manager';
    case SectorHead = 'sector_head';
    case Hr = 'hr';
    case Chairman = 'chairman';
    case Admin = 'admin';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Employee => 'موظف',
            self::Manager => 'مدير مباشر',
            self::SectorHead => 'رئيس قطاع',
            self::Hr => 'الموارد البشرية',
            self::Chairman => 'رئيس مجلس الإدارة',
            self::Admin => 'مدير النظام',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Employee => 'gray',
            self::Manager => 'info',
            self::SectorHead => 'warning',
            self::Hr => 'primary',
            self::Chairman => 'success',
            self::Admin => 'danger',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->getLabel()])
            ->all();
    }
}
