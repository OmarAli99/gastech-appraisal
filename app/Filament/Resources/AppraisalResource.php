<?php

namespace App\Filament\Resources;

use App\Enums\AppraisalStatus;
use App\Enums\ApprovalAction;
use App\Enums\UserRole;
use App\Exports\AppraisalsExport;
use App\Filament\Resources\AppraisalResource\Pages;
use App\Filament\Resources\AppraisalResource\RelationManagers\ApprovalLogsRelationManager;
use App\Models\Appraisal;
use App\Models\AppraisalCycle;
use App\Models\AppraisalKpi;
use App\Models\User;
use Closure;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class AppraisalResource extends Resource
{
    protected static ?string $model = Appraisal::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $navigationGroup = 'إدارة التقييمات';

    protected static ?string $modelLabel = 'تقييم أداء';

    protected static ?string $pluralModelLabel = 'تقييمات الأداء';

    protected static ?int $navigationSort = 1;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['user.department', 'cycle', 'reviewer']);
        /** @var User|null $user */
        $user = auth()->user();

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isAdmin() || $user->isHr() || $user->isChairman()) {
            return $query;
        }

        if ($user->isSectorHead()) {
            $deptIds = $user->managedDepartmentIds();

            return $query->where(function (Builder $q) use ($user, $deptIds): void {
                $q->where('user_id', $user->id)
                    ->orWhereHas('user', function (Builder $uq) use ($user, $deptIds): void {
                        $uq->where('manager_id', $user->id);
                        if (! empty($deptIds)) {
                            $uq->orWhereIn('department_id', $deptIds);
                        }
                    });
            });
        }

        if ($user->isManager()) {
            return $query->where(function (Builder $q) use ($user): void {
                $q->where('user_id', $user->id)
                    ->orWhereHas('user', fn (Builder $uq) => $uq->where('manager_id', $user->id));
            });
        }

        // Employee: strictly their own appraisals only
        return $query->where('user_id', $user->id);
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->canManageAppraisals() ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        if (! $user || $user->isChairman()) {
            return false;
        }

        if ($user->isAdmin() || $user->isHr()) {
            return true;
        }

        /** @var Appraisal $record */
        if ($user->isEmployee()) {
            return $record->user_id === $user->id
                && in_array($record->status, [AppraisalStatus::GoalsPending, AppraisalStatus::InProgress], true);
        }

        if ($user->isSectorHead()) {
            return $record->status !== AppraisalStatus::Approved;
        }

        if ($user->isManager()) {
            $isTeamMember = $record->user?->manager_id === $user->id;
            $isOwnEditable = $record->user_id === $user->id
                && in_array($record->status, [AppraisalStatus::GoalsPending, AppraisalStatus::InProgress], true);

            return $isOwnEditable || (
                $isTeamMember && in_array($record->status, [
                    AppraisalStatus::Draft,
                    AppraisalStatus::GoalsPending,
                    AppraisalStatus::InProgress,
                    AppraisalStatus::PendingManager,
                ], true)
            );
        }

        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function form(Form $form): Form
    {
        /** @var User|null $user */
        $user = auth()->user();
        $isEmployee = $user?->isEmployee() ?? false;
        $isHrOrAdmin = ($user?->isHr() || $user?->isAdmin()) ?? false;

        return $form
            ->schema([
                Forms\Components\Section::make('البيانات الأساسية للتقييم')
                    ->schema([
                        Forms\Components\Select::make('user_id')
                            ->label('الموظف')
                            ->relationship(
                                name: 'user',
                                titleAttribute: 'name',
                                modifyQueryUsing: function (Builder $query, string $operation, Get $get) use ($user): Builder {
                                    if ($operation === 'create') {
                                        $query->where('is_active', true)->whereNull('deleted_at');

                                        if ($cycleId = $get('cycle_id')) {
                                            $query->whereDoesntHave(
                                                'appraisals',
                                                fn (Builder $appraisalQuery) => $appraisalQuery->where('cycle_id', $cycleId)
                                            );
                                        }
                                    } else {
                                        $query->withTrashed();
                                    }

                                    if ($user?->isAdmin() || $user?->isHr()) {
                                        return $query;
                                    }
                                    if ($user?->isSectorHead()) {
                                        $deptIds = $user->managedDepartmentIds();

                                        return $query->where(function (Builder $sub) use ($user, $deptIds): void {
                                            $sub->where('manager_id', $user->id)
                                                ->when(! empty($deptIds), fn (Builder $q) => $q->orWhereIn('department_id', $deptIds));
                                        });
                                    }
                                    if ($user?->isManager()) {
                                        return $query->where('manager_id', $user->id);
                                    }

                                    return $query->where('id', $user?->id);
                                }
                            )
                            ->getOptionLabelFromRecordUsing(fn (User $record) => "{$record->employee_code} - {$record->name}")
                            ->searchable(['name', 'employee_code'])
                            ->preload()
                            ->helperText('يظهر فقط الموظفون النشطون التابعون لك والذين لم يُسجّل لهم تقييم في الدورة المختارة.')
                            ->noSearchResultsMessage('لا يوجد موظفون متاحون بدون تقييم في هذه الدورة.')
                            ->required()
                            ->rules([
                                fn (Get $get, ?Model $record) => Rule::unique('appraisals', 'user_id')
                                    ->where(fn ($query) => $query->where('cycle_id', $get('cycle_id')))
                                    ->ignore($record?->id),
                            ])
                            ->validationMessages([
                                'unique' => 'يوجد بالفعل تقييم مسجل لهذا الموظف في هذه الدورة التقييمية. يرجى تعديل التقييم الحالي.',
                            ])
                            ->disabled(fn (string $operation) => $operation === 'edit'),

                        Forms\Components\Select::make('cycle_id')
                            ->label('دورة التقييم')
                            ->relationship('cycle', 'name')
                            ->default(fn () => AppraisalCycle::active()
                                ->orderByDesc('year')
                                ->orderByDesc('quarter')
                                ->value('id'))
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('user_id', null))
                            ->searchable()
                            ->preload()
                            ->required()
                            ->disabled(fn (string $operation) => $operation === 'edit'),

                        Forms\Components\Select::make('reviewer_id')
                            ->label('المقيّم المباشر')
                            ->relationship('reviewer', 'name')
                            ->default(fn () => auth()->id())
                            ->searchable()
                            ->preload()
                            ->disabled($isEmployee),

                        Forms\Components\Select::make('status')
                            ->label('حالة التقييم')
                            ->options(AppraisalStatus::options())
                            ->default(AppraisalStatus::Draft->value)
                            ->disabled(! $isHrOrAdmin)
                            ->dehydrated(true),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('مؤشرات الأداء الرئيسية (KPIs)')
                    ->description('يجب أن يساوي مجموع الأوزان النسبية للمؤشرات 100% تماماً. يتم حساب الدرجة الموزونة والإجمالية تلقائياً.')
                    ->schema([
                        Forms\Components\Placeholder::make('live_summary')
                            ->label('ملخص الأوزان والدرجة النهائية')
                            ->content(function (Get $get): HtmlString {
                                $kpis = $get('kpis') ?? [];
                                $totalWeight = 0.0;
                                $totalWeightedScore = 0.0;

                                foreach ($kpis as $kpi) {
                                    $w = (float) ($kpi['weight'] ?? 0);
                                    $s = (float) ($kpi['score'] ?? 0);
                                    $totalWeight += $w;
                                    $totalWeightedScore += ($s * $w) / 100;
                                }

                                $weightOk = abs($totalWeight - 100) < 0.01;
                                $weightColor = $weightOk ? '#059669' : '#e11d48';
                                $weightBadge = $weightOk ? 'مكتمل (100%)' : 'يجب أن يساوي 100%';
                                $rating = Appraisal::ratingLabelForScore($totalWeightedScore);

                                return new HtmlString(
                                    "<div style='display:flex;flex-wrap:wrap;align-items:center;gap:1.25rem;font-size:0.875rem;font-weight:700;'>" .
                                    "<span style='color:{$weightColor};'>إجمالي الأوزان: " . number_format($totalWeight, 2) . "% ({$weightBadge})</span>" .
                                    "<span style='color:#0B3D91;'>الدرجة النهائية المتوقعة: " . number_format($totalWeightedScore, 2) . "%</span>" .
                                    "<span style='color:#334155;'>التقدير المتوقع: {$rating}</span>" .
                                    '</div>'
                                );
                            })
                            ->columnSpanFull(),

                        Forms\Components\Repeater::make('kpis')
                            ->label('قائمة المؤشرات')
                            ->relationship('kpis')
                            ->defaultItems(1)
                            ->addActionLabel('إضافة مؤشر أداء جديد')
                            ->addable(! $isEmployee)
                            ->deletable(! $isEmployee)
                            ->reorderable(false)
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => ($state['title'] ?? 'مؤشر أداء') . (isset($state['weight']) && $state['weight'] !== '' ? " — الوزن: {$state['weight']}%" : ''))
                            ->rules([
                                fn (): Closure => function (string $attribute, $value, Closure $fail): void {
                                    if (! is_array($value) || count($value) === 0) {
                                        $fail('يجب إضافة مؤشر أداء واحد على الأقل.');

                                        return;
                                    }

                                    $totalWeight = collect($value)->sum(fn ($item) => (float) ($item['weight'] ?? 0));

                                    if (abs($totalWeight - 100) >= 0.01) {
                                        $fail('إجمالي الأوزان النسبية لمؤشرات الأداء يجب أن يساوي 100% تماماً (الحالي: ' . number_format($totalWeight, 2) . '%).');
                                    }
                                },
                            ])
                            ->schema([
                                Forms\Components\TextInput::make('title')
                                    ->label('عنوان المؤشر')
                                    ->required()
                                    ->maxLength(255)
                                    ->disabled(fn (?Model $record) => static::isEmployeeViewingOwnRecord($record))
                                    ->dehydrated(true)
                                    ->columnSpan(2),

                                Forms\Components\TextInput::make('weight')
                                    ->label('الوزن النسبي (%)')
                                    ->numeric()
                                    ->required()
                                    ->minValue(1)
                                    ->maxValue(100)
                                    ->suffix('%')
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Get $get, Set $set, $state): void {
                                        $set('weighted_score', AppraisalKpi::calculateWeightedScore($get('score'), $state));
                                    })
                                    ->disabled(fn (?Model $record) => static::isEmployeeViewingOwnRecord($record))
                                    ->dehydrated(true),

                                Forms\Components\TextInput::make('target_value')
                                    ->label('القيمة المستهدفة')
                                    ->required()
                                    ->maxLength(255)
                                    ->disabled(fn (?Model $record) => static::isEmployeeViewingOwnRecord($record))
                                    ->dehydrated(true),

                                Forms\Components\TextInput::make('actual_value')
                                    ->label('الإنجاز الفعلي')
                                    ->maxLength(255)
                                    ->nullable(),

                                Forms\Components\TextInput::make('score')
                                    ->label('التقييم (0 - 100)')
                                    ->numeric()
                                    ->default(0)
                                    ->minValue(0)
                                    ->maxValue(100)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Get $get, Set $set, $state): void {
                                        $set('weighted_score', AppraisalKpi::calculateWeightedScore($state, $get('weight')));
                                    })
                                    ->disabled(fn (?Model $record) => static::isEmployeeViewingOwnRecord($record))
                                    ->dehydrated(true),

                                Forms\Components\TextInput::make('weighted_score')
                                    ->label('الدرجة الموزونة')
                                    ->numeric()
                                    ->default(0)
                                    ->readOnly()
                                    ->dehydrated(true)
                                    ->suffix('%'),

                                Forms\Components\Textarea::make('description')
                                    ->label('وصف / معايير القياس')
                                    ->rows(2)
                                    ->disabled(fn (?Model $record) => static::isEmployeeViewingOwnRecord($record))
                                    ->dehydrated(true)
                                    ->columnSpan(2),

                                Forms\Components\FileUpload::make('evidence_file')
                                    ->label('مرفق الإثبات (PDF أو صورة)')
                                    ->disk('public')
                                    ->directory('kpi-evidence')
                                    ->acceptedFileTypes(['application/pdf', 'image/*'])
                                    ->maxSize(5120)
                                    ->downloadable()
                                    ->openable()
                                    ->columnSpan(2),
                            ])
                            ->columns(4)
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('الملاحظات والتوصيات')
                    ->schema([
                        Forms\Components\Textarea::make('manager_comment')
                            ->label('ملاحظات المدير المباشر')
                            ->rows(3)
                            ->disabled($isEmployee)
                            ->dehydrated(true),
                        Forms\Components\Textarea::make('hr_comment')
                            ->label('ملاحظات الموارد البشرية')
                            ->rows(3)
                            ->disabled(! $isHrOrAdmin)
                            ->dehydrated(true),
                    ])
                    ->columns(2),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('بيانات التقييم')
                    ->schema([
                        Infolists\Components\TextEntry::make('user.employee_code')->label('الرقم المالي')->badge()->color('gray'),
                        Infolists\Components\TextEntry::make('user.name')->label('اسم الموظف')->weight('bold'),
                        Infolists\Components\TextEntry::make('user.department.name')->label('الإدارة / القطاع'),
                        Infolists\Components\TextEntry::make('cycle.name')->label('دورة التقييم'),
                        Infolists\Components\TextEntry::make('reviewer.name')->label('المقيّم المباشر')->placeholder('—'),
                        Infolists\Components\TextEntry::make('status')->label('الحالة')->badge(),
                        Infolists\Components\TextEntry::make('final_score')
                            ->label('الدرجة النهائية')
                            ->formatStateUsing(fn ($state) => number_format((float) $state, 2) . '%')
                            ->badge()
                            ->color(fn (Appraisal $record) => $record->rating_color),
                        Infolists\Components\TextEntry::make('rating_label')
                            ->label('التقدير العام')
                            ->badge()
                            ->color(fn (Appraisal $record) => $record->rating_color),
                        Infolists\Components\TextEntry::make('employee_acknowledged_at')
                            ->label('تاريخ إقرار الموظف بالأهداف')
                            ->dateTime('Y-m-d H:i')
                            ->placeholder('لم يتم الإقرار بعد'),
                    ])
                    ->columns(3),

                Infolists\Components\Section::make('مؤشرات الأداء الرئيسية (KPIs)')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('kpis')
                            ->label('')
                            ->schema([
                                Infolists\Components\TextEntry::make('title')->label('المؤشر')->weight('bold')->columnSpan(2),
                                Infolists\Components\TextEntry::make('weight')->label('الوزن')->suffix('%'),
                                Infolists\Components\TextEntry::make('target_value')->label('المستهدف'),
                                Infolists\Components\TextEntry::make('actual_value')->label('الفعلي')->placeholder('—'),
                                Infolists\Components\TextEntry::make('score')->label('الدرجة')->suffix('/100'),
                                Infolists\Components\TextEntry::make('weighted_score')->label('الموزونة')->suffix('%')->weight('bold'),
                                Infolists\Components\TextEntry::make('evidence_file')
                                    ->label('مرفق الإثبات')
                                    ->formatStateUsing(fn ($state) => $state ? 'عرض / تحميل المرفق' : '—')
                                    ->url(fn ($state) => $state ? asset('storage/' . $state) : null, shouldOpenInNewTab: true)
                                    ->color('primary'),
                            ])
                            ->columns(4)
                            ->columnSpanFull(),
                    ]),

                Infolists\Components\Section::make('الملاحظات')
                    ->schema([
                        Infolists\Components\TextEntry::make('manager_comment')->label('ملاحظات المدير المباشر')->placeholder('لا توجد ملاحظات'),
                        Infolists\Components\TextEntry::make('hr_comment')->label('ملاحظات الموارد البشرية')->placeholder('لا توجد ملاحظات'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.employee_code')
                    ->label('الرقم المالي')
                    ->searchable()
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('الموظف')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('user.department.name')
                    ->label('الإدارة / القطاع')
                    ->limit(16)
                    ->tooltip(fn (Appraisal $record) => $record->user?->department?->name)
                    ->toggleable(),
                Tables\Columns\TextColumn::make('cycle.name')
                    ->label('الدورة')
                    ->formatStateUsing(fn ($state, Appraisal $record) => $record->cycle ? "Q{$record->cycle->quarter} {$record->cycle->year}" : $state)
                    ->tooltip(fn (Appraisal $record) => $record->cycle?->name)
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge(),
                Tables\Columns\TextColumn::make('final_score')
                    ->label('الدرجة')
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 1) . '%')
                    ->sortable()
                    ->badge()
                    ->color(fn (Appraisal $record) => $record->rating_color),
                Tables\Columns\TextColumn::make('rating_label')
                    ->label('التقدير')
                    ->badge()
                    ->color(fn (Appraisal $record) => $record->rating_color),
                Tables\Columns\IconColumn::make('employee_acknowledged_at')
                    ->label('الإقرار')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-badge')
                    ->falseIcon('heroicon-o-clock')
                    ->trueColor('success')
                    ->falseColor('warning'),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('cycle_id')
                    ->label('دورة التقييم')
                    ->relationship('cycle', 'name'),
                Tables\Filters\SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(AppraisalStatus::options()),
            ])
            ->headerActions([
                Tables\Actions\Action::make('exportExcel')
                    ->label('تصدير إلى Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->visible(fn (): bool => auth()->user()?->hasExecutiveAccess() ?? false)
                    ->action(function ($livewire) {
                        $ids = $livewire->getFilteredTableQuery()->pluck('id')->all();

                        return Excel::download(
                            new AppraisalsExport(ids: $ids),
                            'gastech-appraisals-' . now()->format('Y-m-d') . '.xlsx'
                        );
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('exportSelectedExcel')
                        ->label('تصدير المحدد إلى Excel')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('success')
                        ->visible(fn (): bool => auth()->user()?->hasExecutiveAccess() ?? false)
                        ->action(fn (Collection $records) => Excel::download(
                            new AppraisalsExport(ids: $records->pluck('id')->all()),
                            'gastech-appraisals-selected-' . now()->format('Y-m-d') . '.xlsx'
                        ))
                        ->deselectRecordsAfterCompletion(),
                ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->iconButton()->tooltip('عرض التفاصيل'),
                Tables\Actions\EditAction::make()->iconButton()->tooltip('تعديل التقييم'),
                Tables\Actions\ActionGroup::make([
                    static::makeAcknowledgeAction(),
                    static::makeSendGoalsAction(),
                    static::makeSubmitAction(),
                    static::makeSectorApproveAction(),
                    static::makeReturnToManagerAction(),
                    static::makeHrApproveAction(),
                    static::makeReturnAction(),
                    static::makeReopenAction(),
                ])
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->color('gray')
                    ->tooltip('إجراءات الاعتماد'),
            ]);
    }

    public static function makeAcknowledgeAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('acknowledge')
            ->label('إقرار الأهداف')
            ->icon('heroicon-o-check-circle')
            ->color('primary')
            ->visible(fn (Appraisal $record): bool => $record->user_id === auth()->id()
                && $record->status === AppraisalStatus::GoalsPending)
            ->requiresConfirmation()
            ->modalHeading('الإقرار واستلام مؤشرات الأداء')
            ->modalDescription('أقرّ بالاطلاع على مؤشرات الأداء والأوزان النسبية المحددة لي لهذه الدورة الربع سنوية.')
            ->form([
                Forms\Components\Textarea::make('notes')
                    ->label('ملاحظة (اختياري)')
                    ->rows(2),
            ])
            ->action(function (Appraisal $record, array $data): void {
                $record->update([
                    'employee_acknowledged_at' => now(),
                    'status' => AppraisalStatus::InProgress,
                ]);
                $record->logAction(ApprovalAction::Acknowledged, $data['notes'] ?? 'تم الإقرار واستلام الأهداف بنجاح.');

                Notification::make()
                    ->title('تم تسجيل إقرارك بالأهداف بنجاح')
                    ->success()
                    ->send();
            });
    }

    public static function makeSendGoalsAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('sendGoals')
            ->label('إرسال لإقرار الموظف')
            ->icon('heroicon-o-paper-airplane')
            ->color('info')
            ->visible(function (Appraisal $record): bool {
                $user = auth()->user();

                return ($user?->isAdmin() || $user?->isManager() || $user?->isSectorHead())
                    && $record->status === AppraisalStatus::Draft;
            })
            ->requiresConfirmation()
            ->action(function (Appraisal $record): void {
                if (abs($record->totalWeight() - 100) >= 0.01) {
                    Notification::make()
                        ->title('لا يمكن إرسال الأهداف')
                        ->body('يجب أن يساوي مجموع أوزان المؤشرات 100% تماماً قبل الإرسال.')
                        ->danger()
                        ->send();

                    return;
                }

                $record->update(['status' => AppraisalStatus::GoalsPending]);
                $record->logAction(ApprovalAction::Submitted, 'تم إرسال مؤشرات الأداء إلى الموظف للإقرار.');

                Notification::make()
                    ->title('تم إرسال الأهداف للموظف')
                    ->success()
                    ->send();
            });
    }

    public static function makeSubmitAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('submitForApproval')
            ->label('رفع للاعتماد')
            ->icon('heroicon-o-arrow-up-circle')
            ->color('warning')
            ->visible(function (Appraisal $record): bool {
                $user = auth()->user();

                return ($user?->isAdmin() || $user?->isManager() || $user?->isSectorHead())
                    && in_array($record->status, [AppraisalStatus::InProgress, AppraisalStatus::Draft], true);
            })
            ->form([
                Forms\Components\Select::make('next_status')
                    ->label('جهة الاعتماد التالية')
                    ->options([
                        AppraisalStatus::PendingSectorHead->value => 'إرسال لاعتماد رئيس القطاع',
                        AppraisalStatus::PendingHr->value => 'إرسال مباشرة للموارد البشرية (HR)',
                    ])
                    ->default(AppraisalStatus::PendingSectorHead->value)
                    ->required(),
                Forms\Components\Textarea::make('notes')
                    ->label('ملاحظات الرفع للاعتماد')
                    ->rows(2),
            ])
            ->action(function (Appraisal $record, array $data): void {
                if (abs($record->totalWeight() - 100) >= 0.01) {
                    Notification::make()
                        ->title('لا يمكن رفع التقييم للاعتماد')
                        ->body('مجموع أوزان المؤشرات يجب أن يساوي 100% تماماً.')
                        ->danger()
                        ->send();

                    return;
                }

                $record->recalculateFinalScore();
                $nextStatus = AppraisalStatus::from($data['next_status']);

                $record->update(['status' => $nextStatus]);
                $record->logAction(ApprovalAction::Submitted, $data['notes'] ?? 'تم رفع التقييم للاعتماد.');

                Notification::make()
                    ->title('تم رفع التقييم للاعتماد بنجاح')
                    ->success()
                    ->send();
            });
    }

    public static function makeSectorApproveAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('sectorApprove')
            ->label('حفظ واعتماد وإرسال للموارد البشرية')
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->visible(function (Appraisal $record): bool {
                $user = auth()->user();

                return ($user?->isAdmin() || $user?->isSectorHead())
                    && in_array($record->status, [AppraisalStatus::PendingSectorHead, AppraisalStatus::PendingManager], true);
            })
            ->action(function (Appraisal $record): void {
                if (abs($record->totalWeight() - 100) >= 0.01) {
                    Notification::make()
                        ->title('لا يمكن اعتماد التقييم')
                        ->body('يجب أن يساوي مجموع أوزان المؤشرات 100% تماماً.')
                        ->danger()
                        ->send();

                    return;
                }

                $record->recalculateFinalScore();
                $record->update(['status' => AppraisalStatus::PendingHr]);
                $record->logAction(ApprovalAction::SectorHeadApproved);

                Notification::make()
                    ->title('تم اعتماد التقييم وإرساله للموارد البشرية')
                    ->success()
                    ->send();
            });
    }

    public static function makeReturnToManagerAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('returnToManager')
            ->label('إرجاع للمدير المباشر')
            ->icon('heroicon-o-arrow-uturn-right')
            ->color('warning')
            ->visible(function (Appraisal $record): bool {
                $user = auth()->user();

                return ($user?->isAdmin() || $user?->isSectorHead())
                    && in_array($record->status, [AppraisalStatus::PendingSectorHead, AppraisalStatus::PendingManager], true);
            })
            ->form([
                Forms\Components\Textarea::make('notes')
                    ->label('ملاحظة للمدير المباشر (اختياري)')
                    ->rows(2),
            ])
            ->action(function (Appraisal $record, array $data): void {
                $record->update(['status' => AppraisalStatus::InProgress]);
                $record->logAction(
                    ApprovalAction::ReturnedToManager,
                    filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null
                );

                Notification::make()
                    ->title('تم إرجاع التقييم للمدير المباشر')
                    ->warning()
                    ->send();
            });
    }

    public static function makeHrApproveAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('hrApprove')
            ->label('الاعتماد النهائي (HR)')
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->visible(function (Appraisal $record): bool {
                $user = auth()->user();

                return ($user?->isAdmin() || $user?->isHr())
                    && $record->status === AppraisalStatus::PendingHr;
            })
            ->form([
                Forms\Components\Textarea::make('hr_comment')
                    ->label('توصيات / ملاحظات الموارد البشرية')
                    ->rows(3),
            ])
            ->action(function (Appraisal $record, array $data): void {
                $record->recalculateFinalScore();
                $record->update([
                    'status' => AppraisalStatus::Approved,
                    'hr_comment' => $data['hr_comment'] ?? $record->hr_comment,
                ]);
                $record->logAction(ApprovalAction::Approved, $data['hr_comment'] ?? 'تم الاعتماد النهائي من الموارد البشرية.');

                Notification::make()
                    ->title('تم الاعتماد النهائي للتقييم بنجاح')
                    ->success()
                    ->send();
            });
    }

    public static function makeReturnAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('returnForEdit')
            ->label('إرجاع للتعديل')
            ->icon('heroicon-o-arrow-uturn-right')
            ->color('danger')
            ->visible(function (Appraisal $record): bool {
                $user = auth()->user();

                return ($user?->isAdmin() || $user?->isHr())
                    && in_array($record->status, [AppraisalStatus::PendingSectorHead, AppraisalStatus::PendingManager, AppraisalStatus::PendingHr], true);
            })
            ->form([
                Forms\Components\Textarea::make('notes')
                    ->label('سبب الإرجاع للتعديل')
                    ->required()
                    ->rows(3),
            ])
            ->action(function (Appraisal $record, array $data): void {
                $record->update(['status' => AppraisalStatus::InProgress]);
                $record->logAction(ApprovalAction::ReturnedForEdit, $data['notes']);

                Notification::make()
                    ->title('تم إرجاع التقييم للتعديل')
                    ->warning()
                    ->send();
            });
    }

    public static function makeReopenAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('reopenAppraisal')
            ->label('إعادة فتح التقييم')
            ->icon('heroicon-o-arrow-path')
            ->color('danger')
            ->visible(function (Appraisal $record): bool {
                $user = auth()->user();

                return ($user?->isAdmin() || $user?->isHr())
                    && in_array($record->status, [AppraisalStatus::Approved, AppraisalStatus::PendingHr], true);
            })
            ->requiresConfirmation()
            ->modalHeading('إعادة فتح التقييم')
            ->modalDescription('سيتم إعادة فتح هذا التقييم وتغيير حالته وإدراج السبب تلقائياً في سجل الاعتمادات والحركات.')
            ->form([
                Forms\Components\Select::make('target_status')
                    ->label('الحالة الجديدة بعد إعادة الفتح')
                    ->options([
                        AppraisalStatus::InProgress->value => 'قيد التنفيذ',
                        AppraisalStatus::PendingManager->value => 'بانتظار اعتماد المدير',
                    ])
                    ->default(AppraisalStatus::InProgress->value)
                    ->required(),
                Forms\Components\Textarea::make('notes')
                    ->label('سبب إعادة فتح التقييم')
                    ->placeholder('اذكر السبب بوضوح لتوثيقه في سجل المراجعة...')
                    ->required()
                    ->rows(3),
            ])
            ->action(function (Appraisal $record, array $data): void {
                $targetStatus = AppraisalStatus::from($data['target_status']);

                $record->update(['status' => $targetStatus]);
                $record->logAction(
                    ApprovalAction::ReturnedForEdit,
                    '[إعادة فتح التقييم] ' . trim((string) $data['notes'])
                );

                Notification::make()
                    ->title('تم إعادة فتح التقييم بنجاح')
                    ->body('تم تحديث الحالة إلى: ' . $targetStatus->getLabel())
                    ->warning()
                    ->send();
            });
    }

    protected static function isEmployeeViewingOwnRecord(?Model $record): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        if (! $user) {
            return true;
        }

        if ($user->role === UserRole::Employee) {
            return true;
        }

        if ($record instanceof AppraisalKpi && $record->appraisal && $record->appraisal->user_id === $user->id) {
            return ! $user->isAdmin() && ! $user->isHr();
        }

        return false;
    }

    public static function getRelations(): array
    {
        return [
            ApprovalLogsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAppraisals::route('/'),
            'create' => Pages\CreateAppraisal::route('/create'),
            'view' => Pages\ViewAppraisal::route('/{record}'),
            'edit' => Pages\EditAppraisal::route('/{record}/edit'),
        ];
    }
}
