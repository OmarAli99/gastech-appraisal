<?php

namespace App\Filament\Resources;

use App\Enums\CycleStatus;
use App\Filament\Resources\AppraisalCycleResource\Pages;
use App\Models\AppraisalCycle;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AppraisalCycleResource extends Resource
{
    protected static ?string $model = AppraisalCycle::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'إدارة التقييمات';

    protected static ?string $modelLabel = 'دورة تقييم';

    protected static ?string $pluralModelLabel = 'دورات التقييم';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user?->isAdmin() || $user?->isHr() || $user?->isChairman();
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();

        return $user?->isAdmin() || $user?->isHr();
    }

    public static function canEdit($record): bool
    {
        $user = auth()->user();

        return $user?->isAdmin() || $user?->isHr();
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('بيانات الدورة الربع سنوية')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('اسم الدورة')
                            ->placeholder('مثال: الربع الأول 2027 - Q1 2027')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('year')
                            ->label('السنة')
                            ->numeric()
                            ->default((int) date('Y') + 1)
                            ->minValue(2020)
                            ->maxValue(2050)
                            ->required(),
                        Forms\Components\Select::make('quarter')
                            ->label('الربع')
                            ->options([
                                1 => 'الربع الأول (Q1)',
                                2 => 'الربع الثاني (Q2)',
                                3 => 'الربع الثالث (Q3)',
                                4 => 'الربع الرابع (Q4)',
                            ])
                            ->required(),
                        Forms\Components\DatePicker::make('start_date')
                            ->label('تاريخ البداية')
                            ->required(),
                        Forms\Components\DatePicker::make('end_date')
                            ->label('تاريخ النهاية')
                            ->required()
                            ->after('start_date'),
                        Forms\Components\Select::make('status')
                            ->label('حالة الدورة')
                            ->options(CycleStatus::options())
                            ->default(CycleStatus::Upcoming->value)
                            ->required(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('اسم الدورة')
                    ->searchable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('year')
                    ->label('السنة')
                    ->sortable(),
                Tables\Columns\TextColumn::make('quarter')
                    ->label('الربع')
                    ->formatStateUsing(fn (int $state) => "Q{$state}")
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('start_date')
                    ->label('من تاريخ')
                    ->date('Y-m-d'),
                Tables\Columns\TextColumn::make('end_date')
                    ->label('إلى تاريخ')
                    ->date('Y-m-d'),
                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge(),
                Tables\Columns\TextColumn::make('appraisals_count')
                    ->label('عدد التقييمات')
                    ->counts('appraisals')
                    ->badge()
                    ->color('info'),
            ])
            ->defaultSort('year', 'desc')
            ->actions([
                Tables\Actions\EditAction::make()->label('تعديل'),
                Tables\Actions\DeleteAction::make()->label('حذف'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAppraisalCycles::route('/'),
            'create' => Pages\CreateAppraisalCycle::route('/create'),
            'edit' => Pages\EditAppraisalCycle::route('/{record}/edit'),
        ];
    }
}
