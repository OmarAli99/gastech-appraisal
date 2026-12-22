<?php

namespace App\Filament\Widgets;

use App\Enums\AppraisalStatus;
use App\Models\Appraisal;
use App\Models\AppraisalCycle;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ExecutiveStatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->hasExecutiveAccess() ?? false;
    }

    protected function getStats(): array
    {
        $activeCycle = AppraisalCycle::active()->first();

        $query = Appraisal::query()
            ->when($activeCycle, fn ($q) => $q->where('cycle_id', $activeCycle->id));

        $total = (clone $query)->count();
        $approved = (clone $query)->where('status', AppraisalStatus::Approved)->count();
        $pending = (clone $query)->whereIn('status', [
            AppraisalStatus::PendingManager,
            AppraisalStatus::PendingSectorHead,
            AppraisalStatus::PendingHr,
        ])->count();

        $completionRate = $total > 0 ? round(($approved / $total) * 100, 1) : 0;
        $averageScore = (float) ((clone $query)->where('final_score', '>', 0)->avg('final_score') ?? 0);

        $cycleLabel = $activeCycle?->name ?? 'كافة الدورات';

        return [
            Stat::make('نسبة إنجاز التقييمات', "{$completionRate}%")
                ->description("تم اعتماد {$approved} من أصل {$total} تقييم ({$cycleLabel})")
                ->descriptionIcon('heroicon-m-check-badge')
                ->color($completionRate >= 70 ? 'success' : 'warning'),

            Stat::make('متوسط الأداء العام للشركة', number_format($averageScore, 1) . '%')
                ->description('التقدير العام: ' . Appraisal::ratingLabelForScore($averageScore))
                ->descriptionIcon('heroicon-m-chart-bar-square')
                ->color($averageScore >= 85 ? 'success' : ($averageScore >= 75 ? 'info' : 'warning')),

            Stat::make('تقييمات بانتظار الاعتماد', (string) $pending)
                ->description('لدى رئيس القطاع أو الموارد البشرية')
                ->descriptionIcon('heroicon-m-clock')
                ->color($pending > 0 ? 'warning' : 'success'),

            Stat::make('إجمالي التقييمات النشطة', (string) $total)
                ->description($cycleLabel)
                ->descriptionIcon('heroicon-m-users')
                ->color('primary'),
        ];
    }
}
