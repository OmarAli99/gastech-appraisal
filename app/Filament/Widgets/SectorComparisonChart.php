<?php

namespace App\Filament\Widgets;

use App\Models\Appraisal;
use App\Models\AppraisalCycle;
use Filament\Widgets\ChartWidget;

class SectorComparisonChart extends ChartWidget
{
    protected static ?string $heading = 'مقارنة متوسط الأداء بين القطاعات';

    protected static ?string $description = 'متوسط الدرجة النهائية (%) لكل قطاع رئيسي خلال الدورة النشطة';

    protected static ?int $sort = 2;

    protected static ?string $maxHeight = '280px';

    protected int|string|array $columnSpan = [
        'md' => 1,
        'xl' => 1,
    ];

    public static function canView(): bool
    {
        return auth()->user()?->hasExecutiveAccess() ?? false;
    }

    protected function getData(): array
    {
        $activeCycle = AppraisalCycle::active()->first();

        $appraisals = Appraisal::query()
            ->with(['user.department.parent'])
            ->where('final_score', '>', 0)
            ->when($activeCycle, fn ($q) => $q->where('cycle_id', $activeCycle->id))
            ->get();

        $grouped = $appraisals->groupBy(function (Appraisal $appraisal): string {
            $dept = $appraisal->user?->department;
            if (! $dept) {
                return 'غير محدد';
            }

            return $dept->rootSector()->name;
        });

        $labels = [];
        $values = [];

        foreach ($grouped as $sectorName => $items) {
            $labels[] = $sectorName;
            $values[] = round((float) $items->avg('final_score'), 1);
        }

        return [
            'datasets' => [
                [
                    'label' => 'متوسط الدرجة (%)',
                    'data' => $values,
                    'backgroundColor' => [
                        'rgba(11, 61, 145, 0.88)',
                        'rgba(15, 118, 110, 0.88)',
                        'rgba(217, 119, 6, 0.88)',
                        'rgba(200, 16, 46, 0.88)',
                    ],
                    'borderRadius' => 8,
                    'maxBarThickness' => 64,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'maintainAspectRatio' => false,
            'plugins' => [
                'legend' => [
                    'display' => false,
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'max' => 100,
                    'ticks' => [
                        'font' => ['family' => 'Cairo'],
                    ],
                ],
                'x' => [
                    'ticks' => [
                        'font' => ['family' => 'Cairo', 'size' => 11],
                    ],
                ],
            ],
        ];
    }
}
