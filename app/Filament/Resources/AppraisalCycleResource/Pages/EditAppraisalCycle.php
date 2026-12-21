<?php

namespace App\Filament\Resources\AppraisalCycleResource\Pages;

use App\Filament\Resources\AppraisalCycleResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditAppraisalCycle extends EditRecord
{
    protected static string $resource = AppraisalCycleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()->label('حذف'),
        ];
    }
}
