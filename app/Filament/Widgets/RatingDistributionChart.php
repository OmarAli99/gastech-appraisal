<?php

namespace App\Filament\Widgets;

use App\Models\Appraisal;
use App\Models\AppraisalCycle;
use Filament\Widgets\ChartWidget;

class RatingDistributionChart extends ChartWidget
{
    protected static ?string $heading = 'توزيع التقديرات العامة';

    protected static ?string $description = 'ممتاز / جيد جداً / جيد / يحتاج تحسين';

    protected static ?int $sort = 3;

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
            ->where('final_score', '>', 0)
            ->when($activeCycle, fn ($q) => $q->where('cycle_id', $activeCycle->id))
            ->get();

        $excellent = $appraisals->filter(fn (Appraisal $a) => (float) $a->final_score >= 90)->count();
        $veryGood = $appraisals->filter(fn (Appraisal $a) => (float) $a->final_score >= 80 && (float) $a->final_score < 90)->count();
        $good = $appraisals->filter(fn (Appraisal $a) => (float) $a->final_score >= 70 && (float) $a->final_score < 80)->count();
        $needsImprovement = $appraisals->filter(fn (Appraisal $a) => (float) $a->final_score < 70)->count();

        return [
            'datasets' => [
                [
                    'label' => 'عدد الموظفين',
                    'data' => [$excellent, $veryGood, $good, $needsImprovement],
                    'backgroundColor' => [
                        '#10b981', // ممتاز - أخضر
                        '#0284c7', // جيد جداً - أزرق
                        '#f59e0b', // جيد - أصفر
                        '#ef4444', // يحتاج تحسين - أحمر
                    ],
                ],
            ],
            'labels' => ['ممتاز (90%+)', 'جيد جداً (80-89%)', 'جيد (70-79%)', 'يحتاج تحسين (أقل من 70%)'],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return [
            'maintainAspectRatio' => false,
            'cutout' => '62%',
            'scales' => [
                'x' => [
                    'display' => false,
                ],
                'y' => [
                    'display' => false,
                ],
            ],
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                    'rtl' => true,
                    'labels' => [
                        'font' => ['family' => 'Cairo', 'size' => 12],
                        'padding' => 16,
                    ],
                ],
            ],
        ];
    }
}
