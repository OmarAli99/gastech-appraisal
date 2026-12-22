<?php

namespace App\Filament\Resources;

use App\Enums\UserRole;
use App\Exports\UsersTemplateExport;
use App\Filament\Resources\UserResource\Pages;
use App\Imports\UsersImport;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'إدارة النظام';

    protected static ?string $modelLabel = 'موظف';

    protected static ?string $pluralModelLabel = 'الموظفون والمستخدمون';

    protected static ?int $navigationSort = 10;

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
        return (auth()->user()?->isAdmin() ?? false)
            && ! $record->trashed()
            && $record->id !== auth()->id();
    }

    public static function canRestore($record): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('البيانات الأساسية للموظف')
                    ->schema([
                        Forms\Components\TextInput::make('employee_code')
                            ->label('الرقم المالي')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50)
                            ->extraInputAttributes(['dir' => 'ltr']),
                        Forms\Components\TextInput::make('name')
                            ->label('الاسم الكامل')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('email')
                            ->label('البريد الإلكتروني (اختياري)')
                            ->email()
                            ->unique(ignoreRecord: true)
                            ->nullable()
                            ->extraInputAttributes(['dir' => 'ltr']),
                        Forms\Components\TextInput::make('job_title')
                            ->label('المسمى الوظيفي')
                            ->maxLength(255),
                        Forms\Components\Select::make('department_id')
                            ->label('الإدارة / القطاع')
                            ->relationship(
                                name: 'department',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query) => $query->where('is_active', true)->whereNull('deleted_at')
                            )
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Forms\Components\Select::make('manager_id')
                            ->label('المدير المباشر')
                            ->relationship(
                                name: 'manager',
                                titleAttribute: 'name',
                                ignoreRecord: true,
                                modifyQueryUsing: fn (Builder $query) => $query->where('is_active', true)->whereNull('deleted_at')
                            )
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Forms\Components\Select::make('role')
                            ->label('الدور الوظيفي / الصلاحية')
                            ->options(UserRole::options())
                            ->default(UserRole::Employee->value)
                            ->required(),
                        Forms\Components\Toggle::make('is_active')
                            ->label('الحساب مفعّل (يسمح بتسجيل الدخول)')
                            ->default(true),
                        Forms\Components\Placeholder::make('default_password_notice')
                            ->label('كلمة المرور الافتراضية')
                            ->content('سيتم تعيين كلمة المرور الافتراضية (' . User::DEFAULT_PASSWORD . ') وإلزام الموظف بتغييرها عند أول تسجيل دخول.')
                            ->visibleOn('create'),
                        Forms\Components\Toggle::make('must_change_password')
                            ->label('إلزام بتغيير كلمة المرور عند الدخول التالي')
                            ->default(true)
                            ->visibleOn('edit'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('employee_code')
                    ->label('الرقم المالي')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('name')
                    ->label('الاسم')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('job_title')
                    ->label('المسمى الوظيفي')
                    ->limit(20)
                    ->tooltip(fn (User $record) => $record->job_title)
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('department.name')
                    ->label('الإدارة / القطاع')
                    ->limit(18)
                    ->tooltip(fn (User $record) => $record->department?->name)
                    ->searchable()
                    ->sortable()
                    ->placeholder('غير محدد'),
                Tables\Columns\TextColumn::make('manager.name')
                    ->label('المدير المباشر')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('role')
                    ->label('الصلاحية')
                    ->badge(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('مفعّل')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-badge')
                    ->falseIcon('heroicon-o-no-symbol')
                    ->trueColor('success')
                    ->falseColor('danger'),
                Tables\Columns\IconColumn::make('must_change_password')
                    ->label('تغيير الباسورد')
                    ->boolean()
                    ->trueIcon('heroicon-o-exclamation-triangle')
                    ->falseIcon('heroicon-o-check-circle')
                    ->trueColor('warning')
                    ->falseColor('success')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('deleted_at')
                    ->label('تاريخ الحذف')
                    ->dateTime('Y-m-d H:i')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('role')
                    ->label('الصلاحية')
                    ->options(UserRole::options()),
                Tables\Filters\SelectFilter::make('department_id')
                    ->label('الإدارة / القطاع')
                    ->relationship('department', 'name'),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('حالة الحساب')
                    ->trueLabel('مفعّل')
                    ->falseLabel('موقوف'),
                Tables\Filters\TernaryFilter::make('must_change_password')
                    ->label('حالة كلمة المرور')
                    ->trueLabel('مطلوب تغييرها')
                    ->falseLabel('تم تغييرها'),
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
                        new UsersTemplateExport(),
                        'gastech-employees-template.xlsx'
                    )),

                Tables\Actions\Action::make('importExcel')
                    ->label('استيراد من Excel')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('success')
                    ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false)
                    ->form([
                        Forms\Components\FileUpload::make('file')
                            ->label('ملف الموظفين (Excel / CSV)')
                            ->helperText('الأعمدة المطلوبة: employee_code, name, job_title, department_name, manager_employee_code, role (يتم ربط المديرين والإدارات تلقائياً على مرحلتين).')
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
                        $import = new UsersImport();

                        try {
                            Excel::import($import, $path);

                            $body = "تمت إضافة {$import->importedCount} موظف جديد، وتحديث {$import->updatedCount} سجل";
                            if ($import->skippedCount > 0) {
                                $details = implode(' | ', array_slice($import->skippedReasons, 0, 3));
                                $body .= "، وتخطي {$import->skippedCount} صف ({$details})";
                            }
                            $body .= '. كلمة المرور الافتراضية للموظفين الجدد هي ' . User::DEFAULT_PASSWORD;

                            Notification::make()
                                ->title('تم استيراد الموظفين وربط الهيكل بنجاح')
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
                Tables\Actions\EditAction::make()->iconButton()->tooltip('تعديل'),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('toggleActive')
                        ->label(fn (User $record) => $record->is_active ? 'إيقاف الحساب' : 'تفعيل الحساب')
                        ->icon(fn (User $record) => $record->is_active ? 'heroicon-o-no-symbol' : 'heroicon-o-check-circle')
                        ->color(fn (User $record) => $record->is_active ? 'danger' : 'success')
                        ->visible(fn (User $record): bool => (auth()->user()?->isAdmin() ?? false)
                            && ! $record->trashed()
                            && $record->id !== auth()->id())
                        ->requiresConfirmation()
                        ->modalHeading(fn (User $record) => $record->is_active ? 'إيقاف حساب الموظف' : 'تفعيل حساب الموظف')
                        ->modalDescription(fn (User $record) => $record->is_active
                            ? "لن يتمكن الموظف ({$record->name}) من تسجيل الدخول أو الظهور في التقييمات الجديدة، بينما ستبقى جميع تقييماته السابقة محفوظة بالكامل."
                            : "سيتم إعادة تفعيل حساب الموظف ({$record->name}) والسماح له بتسجيل الدخول مجدداً.")
                        ->action(function (User $record): void {
                            $record->update(['is_active' => ! $record->is_active]);

                            Notification::make()
                                ->title($record->is_active ? 'تم تفعيل الحساب بنجاح' : 'تم إيقاف الحساب بنجاح')
                                ->success()
                                ->send();
                        }),

                    Tables\Actions\Action::make('resetPassword')
                        ->label('إعادة تعيين كلمة المرور')
                        ->icon('heroicon-o-key')
                        ->color('warning')
                        ->visible(fn (User $record): bool => auth()->user()?->role === UserRole::Admin && ! $record->trashed())
                        ->requiresConfirmation()
                        ->modalHeading('إعادة تعيين كلمة مرور الموظف')
                        ->modalDescription(fn (User $record): string => "هل أنت متأكد من إعادة تعيين كلمة مرور الموظف ({$record->name} - رقم مالي: {$record->employee_code}) إلى كلمة المرور الافتراضية (" . User::DEFAULT_PASSWORD . ") وإلزامه بتغييرها عند الدخول التالي؟")
                        ->modalSubmitActionLabel('نعم، إعادة التعيين')
                        ->modalCancelActionLabel('إلغاء')
                        ->action(function (User $record): void {
                            $record->resetToDefaultPassword();

                            Notification::make()
                                ->title('تمت إعادة تعيين كلمة المرور بنجاح')
                                ->body("تم إعادة كلمة مرور ({$record->name}) إلى " . User::DEFAULT_PASSWORD . ' وسيُطلب منه تغييرها فور تسجيل الدخول.')
                                ->success()
                                ->send();
                        }),

                    Tables\Actions\DeleteAction::make()->label('حذف مؤقت'),
                    Tables\Actions\RestoreAction::make()->label('استعادة'),
                ])
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->color('gray')
                    ->tooltip('إجراءات الحساب'),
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
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }

    public static function hashDefaultPassword(): string
    {
        return Hash::make(User::DEFAULT_PASSWORD);
    }
}
