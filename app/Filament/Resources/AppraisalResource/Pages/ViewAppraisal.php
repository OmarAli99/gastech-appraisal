<?php

namespace App\Filament\Resources\AppraisalResource\Pages;

use App\Enums\AppraisalStatus;
use App\Enums\ApprovalAction;
use App\Filament\Resources\AppraisalResource;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewAppraisal extends ViewRecord
{
    protected static string $resource = AppraisalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make()->label('تعديل التقييم / رفع الإثباتات'),

            Actions\Action::make('acknowledge')
                ->label('إقرار واستلام الأهداف')
                ->icon('heroicon-o-check-circle')
                ->color('primary')
                ->visible(fn (): bool => $this->record->user_id === auth()->id()
                    && $this->record->status === AppraisalStatus::GoalsPending)
                ->requiresConfirmation()
                ->modalHeading('الإقرار واستلام مؤشرات الأداء')
                ->modalDescription('أقرّ بالاطلاع والموافقة على مؤشرات الأداء والأوزان النسبية المحددة لي لهذه الدورة.')
                ->action(function (): void {
                    $this->record->update([
                        'employee_acknowledged_at' => now(),
                        'status' => AppraisalStatus::InProgress,
                    ]);
                    $this->record->logAction(ApprovalAction::Acknowledged, 'تم الإقرار واستلام الأهداف بنجاح.');

                    Notification::make()
                        ->title('تم تسجيل إقرارك بالأهداف بنجاح')
                        ->success()
                        ->send();

                    $this->refreshFormData(['status', 'employee_acknowledged_at']);
                }),

            Actions\Action::make('sectorHeadApprove')
                ->label('حفظ واعتماد وإرسال للموارد البشرية')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->visible(fn (): bool => (auth()->user()?->isAdmin() || auth()->user()?->isSectorHead())
                    && in_array($this->record->status, [AppraisalStatus::PendingSectorHead, AppraisalStatus::PendingManager], true))
                ->action(function (): void {
                    if (abs($this->record->totalWeight() - 100) >= 0.01) {
                        Notification::make()
                            ->title('لا يمكن اعتماد التقييم')
                            ->body('يجب أن يساوي مجموع أوزان المؤشرات 100% تماماً.')
                            ->danger()
                            ->send();

                        return;
                    }

                    $this->record->recalculateFinalScore();
                    $this->record->update(['status' => AppraisalStatus::PendingHr]);
                    $this->record->logAction(ApprovalAction::SectorHeadApproved);

                    Notification::make()
                        ->title('تم اعتماد التقييم وإرساله للموارد البشرية')
                        ->success()
                        ->send();

                    $this->refreshFormData(['status', 'final_score']);
                }),

            Actions\Action::make('returnToManager')
                ->label('إرجاع للمدير المباشر')
                ->icon('heroicon-o-arrow-uturn-right')
                ->color('warning')
                ->visible(fn (): bool => (auth()->user()?->isAdmin() || auth()->user()?->isSectorHead())
                    && in_array($this->record->status, [AppraisalStatus::PendingSectorHead, AppraisalStatus::PendingManager], true))
                ->form([
                    Forms\Components\Textarea::make('notes')
                        ->label('ملاحظة للمدير المباشر (اختياري)')
                        ->rows(2),
                ])
                ->action(function (array $data): void {
                    $this->record->update(['status' => AppraisalStatus::InProgress]);
                    $this->record->logAction(
                        ApprovalAction::ReturnedToManager,
                        filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null
                    );

                    Notification::make()
                        ->title('تم إرجاع التقييم للمدير المباشر')
                        ->warning()
                        ->send();

                    $this->refreshFormData(['status']);
                }),

            Actions\Action::make('hrApprove')
                ->label('الاعتماد النهائي (HR)')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->visible(fn (): bool => (auth()->user()?->isAdmin() || auth()->user()?->isHr())
                    && $this->record->status === AppraisalStatus::PendingHr)
                ->form([
                    Forms\Components\Textarea::make('hr_comment')
                        ->label('ملاحظات الموارد البشرية')
                        ->rows(3),
                ])
                ->action(function (array $data): void {
                    $this->record->recalculateFinalScore();
                    $this->record->update([
                        'status' => AppraisalStatus::Approved,
                        'hr_comment' => $data['hr_comment'] ?? $this->record->hr_comment,
                    ]);
                    $this->record->logAction(ApprovalAction::Approved, $data['hr_comment'] ?? 'تم الاعتماد النهائي من الموارد البشرية.');

                    Notification::make()
                        ->title('تم الاعتماد النهائي بنجاح')
                        ->success()
                        ->send();
                }),

            Actions\Action::make('reopenAppraisal')
                ->label('إعادة فتح التقييم')
                ->icon('heroicon-o-arrow-path')
                ->color('danger')
                ->visible(fn (): bool => (auth()->user()?->isAdmin() || auth()->user()?->isHr())
                    && in_array($this->record->status, [AppraisalStatus::Approved, AppraisalStatus::PendingHr], true))
                ->requiresConfirmation()
                ->modalHeading('إعادة فتح التقييم')
                ->form([
                    Forms\Components\Select::make('target_status')
                        ->label('الحالة الجديدة')
                        ->options([
                            AppraisalStatus::InProgress->value => 'قيد التنفيذ',
                            AppraisalStatus::PendingManager->value => 'بانتظار اعتماد المدير',
                        ])
                        ->default(AppraisalStatus::InProgress->value)
                        ->required(),
                    Forms\Components\Textarea::make('notes')
                        ->label('سبب إعادة فتح التقييم')
                        ->required()
                        ->rows(3),
                ])
                ->action(function (array $data): void {
                    $targetStatus = AppraisalStatus::from($data['target_status']);

                    $this->record->update(['status' => $targetStatus]);
                    $this->record->logAction(
                        ApprovalAction::ReturnedForEdit,
                        '[إعادة فتح التقييم] ' . trim((string) $data['notes'])
                    );

                    Notification::make()
                        ->title('تم إعادة فتح التقييم بنجاح')
                        ->warning()
                        ->send();

                    $this->refreshFormData(['status']);
                }),
        ];
    }
}
