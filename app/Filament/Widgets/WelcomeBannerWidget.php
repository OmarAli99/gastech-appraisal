<?php

namespace App\Filament\Widgets;

use App\Models\AppraisalCycle;
use Filament\Widgets\Widget;

class WelcomeBannerWidget extends Widget
{
    protected static string $view = 'filament.widgets.welcome-banner';

    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $user = auth()->user();
        $activeCycle = AppraisalCycle::active()->first();

        return [
            'user' => $user,
            'activeCycle' => $activeCycle,
        ];
    }
}
