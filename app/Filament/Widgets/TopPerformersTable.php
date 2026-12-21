<?php

namespace App\Filament\Widgets;

use App\Models\Appraisal;
use App\Models\AppraisalCycle;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class TopPerformersTable extends BaseWidget
{
    protected static ?string $heading = 'أعلى الكفاءات أداءً (خطة التعاقب الوظيفي)';

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->hasExecutiveAccess() ?? false;
    }

    public function table(Table $table): Table
    {
        $activeCycle = AppraisalCycle::active()->first();

        return $table
            ->query(
                Appraisal::query()
                    ->with(['user.department', 'cycle'])
                    ->where('final_score', '>', 0)
                    ->when($activeCycle, fn ($q) => $q->where('cycle_id', $activeCycle->id))
                    ->orderByDesc('final_score')
                    ->limit(5)
            )
            ->columns([
                Tables\Columns\TextColumn::make('user.employee_code')
                    ->label('الرقم المالي')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('اسم الموظف')
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('user.job_title')
                    ->label('المسمى الوظيفي'),
                Tables\Columns\TextColumn::make('user.department.name')
                    ->label('الإدارة / القطاع'),
                Tables\Columns\TextColumn::make('final_score')
                    ->label('الدرجة النهائية')
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 2) . '%')
                    ->badge()
                    ->color(fn (Appraisal $record) => $record->rating_color),
                Tables\Columns\TextColumn::make('rating_label')
                    ->label('التقدير')
                    ->badge()
                    ->color(fn (Appraisal $record) => $record->rating_color),
                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge(),
            ])
            ->paginated(false);
    }
}
