<?php

namespace App\Filament\Resources;

use App\Exports\DepartmentsTemplateExport;
use App\Filament\Resources\DepartmentResource\Pages;
use App\Imports\DepartmentsImport;
use App\Models\Department;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class DepartmentResource extends Resource
{
    protected static ?string $model = Department::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationGroup = 'إدارة النظام';

    protected static ?string $modelLabel = 'إدارة / قطاع';

    protected static ?string $pluralModelLabel = 'الإدارات والقطاعات';

    protected static ?int $navigationSort = 20;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (auth()->user()?->isAdmin()) {
            return $query->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
        }

        return $query;
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user?->isAdmin() || $user?->isHr();
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canEdit($record): bool
    {
        return (auth()->user()?->isAdmin() ?? false) && ! $record->trashed();
    }

    public static function canDelete($record): bool
    {
        return (auth()->user()?->isAdmin() ?? false) && ! $record->trashed();
    }

    public static function canRestore($record): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('بيانات الإدارة أو القطاع')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('اسم الإدارة / القطاع')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('parent_id')
                            ->label('يتبع قطاع / إدارة أعلى')
                            ->relationship(
                                name: 'parent',
                                titleAttribute: 'name',
                                ignoreRecord: true,
                                modifyQueryUsing: fn (Builder $query) => $query->where('is_active', true)->whereNull('deleted_at')
                            )
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Forms\Components\Select::make('manager_id')
                            ->label('المدير المسؤول / رئيس القطاع')
                            ->relationship(
                                name: 'manager',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query) => $query->where('is_active', true)->whereNull('deleted_at')
                            )
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Forms\Components\Toggle::make('is_active')
                            ->label('مفعّلة / نشطة')
                            ->default(true),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('اسم الإدارة / القطاع')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('parent.name')
                    ->label('يتبع لـ')
                    ->placeholder('قطاع رئيسي')
                    ->sortable(),
                Tables\Columns\TextColumn::make('manager.name')
                    ->label('المدير المسؤول')
                    ->placeholder('غير محدد')
                    ->searchable(),
                Tables\Columns\TextColumn::make('users_count')
                    ->label('عدد الموظفين')
                    ->counts('users')
                    ->badge()
                    ->color('info'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('نشطة')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-no-symbol')
                    ->trueColor('success')
                    ->falseColor('danger'),
                Tables\Columns\TextColumn::make('deleted_at')
                    ->label('تاريخ الحذف')
                    ->dateTime('Y-m-d H:i')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('parent_id')
                    ->label('القطاع الأعلى')
                    ->relationship('parent', 'name'),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('الحالة')
                    ->trueLabel('مفعّلة')
                    ->falseLabel('موقوفة'),
                Tables\Filters\TrashedFilter::make()
                    ->label('السجلات المحذوفة')
                    ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false),
            ])
            ->headerActions([
                Tables\Actions\Action::make('downloadTemplate')
                    ->label('تحميل نموذج Excel')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('info')
                    ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false)
                    ->action(fn () => Excel::download(
                        new DepartmentsTemplateExport(),
                        'gastech-departments-template.xlsx'
                    )),

                Tables\Actions\Action::make('importExcel')
                    ->label('استيراد من Excel')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('success')
                    ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false)
                    ->form([
                        Forms\Components\FileUpload::make('file')
                            ->label('ملف الإدارات والقطاعات (Excel / CSV)')
                            ->helperText('الأعمدة المطلوبة في الصف الأول: name, parent_name, manager_employee_code')
                            ->acceptedFileTypes([
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'application/vnd.ms-excel',
                                'text/csv',
                            ])
                            ->disk('local')
                            ->directory('imports')
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        $path = Storage::disk('local')->path($data['file']);
                        $import = new DepartmentsImport();

                        try {
                            Excel::import($import, $path);

                            $body = "تم إنشاء {$import->createdCount} إدارة جديدة، وتحديث {$import->updatedCount} سجل";
                            if ($import->skippedCount > 0) {
                                $details = implode(' | ', array_slice($import->skippedReasons, 0, 3));
                                $body .= "، وتخطي {$import->skippedCount} صف ({$details})";
                            }

                            Notification::make()
                                ->title('تم استيراد الإدارات والقطاعات بنجاح')
                                ->body($body)
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('تعذر استيراد الملف')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        } finally {
                            Storage::disk('local')->delete($data['file']);
                        }
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('toggleActive')
                    ->label(fn (Department $record) => $record->is_active ? 'إيقاف' : 'تفعيل')
                    ->icon(fn (Department $record) => $record->is_active ? 'heroicon-o-pause-circle' : 'heroicon-o-play-circle')
                    ->color(fn (Department $record) => $record->is_active ? 'warning' : 'success')
                    ->visible(fn (Department $record): bool => (auth()->user()?->isAdmin() ?? false) && ! $record->trashed())
                    ->requiresConfirmation()
                    ->modalHeading(fn (Department $record) => $record->is_active ? 'إيقاف الإدارة / القطاع' : 'تفعيل الإدارة / القطاع')
                    ->action(function (Department $record): void {
                        $record->update(['is_active' => ! $record->is_active]);

                        Notification::make()
                            ->title($record->is_active ? 'تم تفعيل الإدارة بنجاح' : 'تم إيقاف الإدارة بنجاح')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\EditAction::make()->iconButton()->tooltip('تعديل'),
                Tables\Actions\DeleteAction::make()->iconButton()->tooltip('حذف مؤقت'),
                Tables\Actions\RestoreAction::make()->label('استعادة'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make()->label('استعادة المحدد'),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDepartments::route('/'),
            'create' => Pages\CreateDepartment::route('/create'),
            'edit' => Pages\EditDepartment::route('/{record}/edit'),
        ];
    }
}
