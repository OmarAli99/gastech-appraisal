<?php

namespace App\Filament\Resources\AppraisalResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ApprovalLogsRelationManager extends RelationManager
{
    protected static string $relationship = 'approvalLogs';

    protected static ?string $title = 'سجل الإجراءات والاعتمادات';

    protected static ?string $modelLabel = 'إجراء';

    protected static ?string $pluralModelLabel = 'سجل الاعتمادات';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('action')
                    ->label('الإجراء')
                    ->badge(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('بواسطة')
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('user.employee_code')
                    ->label('الرقم المالي')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('notes')
                    ->label('الملاحظات')
                    ->wrap()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('التاريخ والوقت')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated(false);
    }
}
