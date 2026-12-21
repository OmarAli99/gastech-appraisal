<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CycleStatus: string implements HasLabel, HasColor
{
    case Upcoming = 'upcoming';
    case Active = 'active';
    case Closed = 'closed';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Upcoming => 'قادمة',
            self::Active => 'نشطة',
            self::Closed => 'مغلقة',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Upcoming => 'info',
            self::Active => 'success',
            self::Closed => 'gray',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->getLabel()])
            ->all();
    }
}
