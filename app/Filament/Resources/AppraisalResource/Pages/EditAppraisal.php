<?php

namespace App\Filament\Resources\AppraisalResource\Pages;

use App\Enums\AppraisalStatus;
use App\Enums\ApprovalAction;
use App\Filament\Resources\AppraisalResource;
use App\Models\Appraisal;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditAppraisal extends EditRecord
{
    protected static string $resource = AppraisalResource::class;

    protected function canSectorHeadAct(): bool
    {
        $user = auth()->user();

        /** @var Appraisal $record */
        $record = $this->record;

        return ($user?->isAdmin() || $user?->isSectorHead())
            && in_array($record->status, [AppraisalStatus::PendingSectorHead, AppraisalStatus::PendingManager], true);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('returnToManager')
                ->label('إرجاع للمدير المباشر')
                ->icon('heroicon-o-arrow-uturn-right')
                ->color('warning')
                ->visible(fn (): bool => $this->canSectorHeadAct())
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

                    $this->redirect(AppraisalResource::getUrl('index'));
                }),

            Actions\ViewAction::make()->label('عرض التفاصيل'),
            Actions\DeleteAction::make()->label('حذف'),
        ];
    }

    protected function getFormActions(): array
    {
        $actions = parent::getFormActions();

        if ($this->canSectorHeadAct()) {
            array_unshift(
                $actions,
                Actions\Action::make('saveApproveAndSendToHr')
                    ->label('حفظ واعتماد وإرسال للموارد البشرية')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->action(function (): void {
                        // Validate & persist all direct KPI/weight/score edits first (no popup, no mandatory notes)
                        $this->save(shouldRedirect: false, shouldSendSavedNotification: false);

                        /** @var Appraisal $record */
                        $record = $this->record->refresh();
                        $record->recalculateFinalScore();
                        $record->update(['status' => AppraisalStatus::PendingHr]);
                        $record->logAction(ApprovalAction::SectorHeadApproved);

                        Notification::make()
                            ->title('تم حفظ التعديلات واعتماد التقييم وإرساله للموارد البشرية')
                            ->success()
                            ->send();

                        $this->redirect(AppraisalResource::getUrl('index'));
                    })
            );
        }

        return $actions;
    }

    protected function afterSave(): void
    {
        $this->record->recalculateFinalScore();
    }
}
