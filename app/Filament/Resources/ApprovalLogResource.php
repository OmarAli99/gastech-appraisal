<?php

namespace App\Filament\Resources;

use App\Enums\ApprovalAction;
use App\Filament\Resources\ApprovalLogResource\Pages;
use App\Models\AppraisalCycle;
use App\Models\ApprovalLog;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ApprovalLogResource extends Resource
{
    protected static ?string $model = ApprovalLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationGroup = 'إدارة النظام';

    protected static ?string $modelLabel = 'حركة اعتماد';

    protected static ?string $pluralModelLabel = 'سجل الاعتمادات والحركات';

    protected static ?int $navigationSort = 30;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['appraisal.user', 'appraisal.cycle', 'user']);
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user?->isAdmin() || $user?->isHr();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('appraisal.user.employee_code')
                    ->label('الرقم المالي')
                    ->badge()
                    ->color('gray')
                    ->searchable(),
                Tables\Columns\TextColumn::make('appraisal.user.name')
                    ->label('الموظف')
                    ->searchable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('appraisal.cycle.name')
                    ->label('دورة التقييم')
                    ->formatStateUsing(fn ($state, ApprovalLog $record) => $record->appraisal?->cycle ? "Q{$record->appraisal->cycle->quarter} {$record->appraisal->cycle->year}" : $state)
                    ->tooltip(fn (ApprovalLog $record) => $record->appraisal?->cycle?->name)
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('بواسطة')
                    ->searchable(),
                Tables\Columns\TextColumn::make('action')
                    ->label('الإجراء')
                    ->badge(),
                Tables\Columns\TextColumn::make('notes')
                    ->label('الملاحظات / السبب')
                    ->wrap()
                    ->limit(80)
                    ->tooltip(fn (ApprovalLog $record) => $record->notes)
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('التاريخ والوقت')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('cycle_id')
                    ->label('دورة التقييم')
                    ->options(fn () => AppraisalCycle::query()->pluck('name', 'id')->all())
                    ->query(function (Builder $query, array $data): Builder {
                        if (empty($data['value'])) {
                            return $query;
                        }

                        return $query->whereHas('appraisal', fn (Builder $q) => $q->where('cycle_id', $data['value']));
                    }),

                Tables\Filters\SelectFilter::make('action')
                    ->label('نوع الإجراء')
                    ->options(
                        collect(ApprovalAction::cases())
                            ->mapWithKeys(fn (ApprovalAction $case) => [$case->value => $case->getLabel()])
                            ->all()
                    ),

                Tables\Filters\Filter::make('created_at')
                    ->label('نطاق التاريخ')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('من تاريخ'),
                        Forms\Components\DatePicker::make('until')->label('إلى تاريخ'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->actions([])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListApprovalLogs::route('/'),
        ];
    }
}
