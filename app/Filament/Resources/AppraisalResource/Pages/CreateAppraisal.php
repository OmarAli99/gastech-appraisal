<?php

namespace App\Filament\Resources\AppraisalResource\Pages;

use App\Enums\ApprovalAction;
use App\Filament\Resources\AppraisalResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAppraisal extends CreateRecord
{
    protected static string $resource = AppraisalResource::class;

    protected function afterCreate(): void
    {
        $this->record->recalculateFinalScore();
        $this->record->logAction(ApprovalAction::Submitted, 'تم إنشاء سجل التقييم وإدخال مؤشرات الأداء.');
    }
}
