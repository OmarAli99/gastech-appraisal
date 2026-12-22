<?php

namespace App\Filament\Widgets;

use App\Enums\AppraisalStatus;
use App\Models\Appraisal;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PersonalAppraisalStats extends BaseWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && ! $user->hasExecutiveAccess();
    }

    protected function getStats(): array
    {
        $user = auth()->user();

        $myAppraisals = Appraisal::query()->where('user_id', $user->id);
        $latestApproved = (clone $myAppraisals)
            ->where('status', AppraisalStatus::Approved)
            ->latest('id')
            ->first();

        $awaitingAck = (clone $myAppraisals)
            ->where('status', AppraisalStatus::GoalsPending)
            ->count();

        $stats = [
            Stat::make('آخر تقييم معتمد لي', $latestApproved ? number_format((float) $latestApproved->final_score, 1) . '%' : '—')
                ->description($latestApproved ? $latestApproved->cycle?->name . ' — ' . $latestApproved->rating_label : 'لا يوجد تقييم معتمد بعد')
                ->descriptionIcon('heroicon-m-trophy')
                ->color($latestApproved ? $latestApproved->rating_color : 'gray'),

            Stat::make('تقييمات بانتظار إقراري', (string) $awaitingAck)
                ->description('يرجى مراجعة الأهداف والإقرار بها')
                ->descriptionIcon('heroicon-m-document-check')
                ->color($awaitingAck > 0 ? 'warning' : 'success'),
        ];

        if ($user->isManager() || $user->isSectorHead()) {
            $teamQuery = Appraisal::query()
                ->whereHas('user', function ($q) use ($user): void {
                    if ($user->isSectorHead()) {
                        $deptIds = $user->managedDepartmentIds();
                        $q->whereIn('department_id', $deptIds)->orWhere('manager_id', $user->id);
                    } else {
                        $q->where('manager_id', $user->id);
                    }
                });

            $teamCount = (clone $teamQuery)->count();
            $teamPending = (clone $teamQuery)->whereIn('status', [
                AppraisalStatus::Draft,
                AppraisalStatus::InProgress,
                AppraisalStatus::PendingManager,
                AppraisalStatus::PendingSectorHead,
            ])->count();

            $stats[] = Stat::make('تقييمات الفريق / القطاع', (string) $teamCount)
                ->description("منها {$teamPending} قيد التقييم أو بانتظار الاعتماد")
                ->descriptionIcon('heroicon-m-user-group')
                ->color('info');
        }

        return $stats;
    }
}
