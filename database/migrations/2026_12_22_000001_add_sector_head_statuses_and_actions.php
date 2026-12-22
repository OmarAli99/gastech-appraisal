<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE `appraisals`
                MODIFY `status` ENUM(
                    'draft',
                    'goals_pending',
                    'in_progress',
                    'pending_manager',
                    'pending_sector_head',
                    'pending_hr',
                    'approved'
                ) NOT NULL DEFAULT 'draft'
            ");

            DB::statement("
                ALTER TABLE `approval_logs`
                MODIFY `action` ENUM(
                    'submitted',
                    'acknowledged',
                    'approved',
                    'rejected',
                    'returned_for_edit',
                    'sector_head_approved',
                    'returned_to_manager'
                ) NOT NULL
            ");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("
                UPDATE `appraisals`
                SET `status` = 'pending_manager'
                WHERE `status` = 'pending_sector_head'
            ");

            DB::statement("
                ALTER TABLE `appraisals`
                MODIFY `status` ENUM(
                    'draft',
                    'goals_pending',
                    'in_progress',
                    'pending_manager',
                    'pending_hr',
                    'approved'
                ) NOT NULL DEFAULT 'draft'
            ");

            DB::statement("
                UPDATE `approval_logs`
                SET `action` = 'approved'
                WHERE `action` = 'sector_head_approved'
            ");

            DB::statement("
                UPDATE `approval_logs`
                SET `action` = 'returned_for_edit'
                WHERE `action` = 'returned_to_manager'
            ");

            DB::statement("
                ALTER TABLE `approval_logs`
                MODIFY `action` ENUM(
                    'submitted',
                    'acknowledged',
                    'approved',
                    'rejected',
                    'returned_for_edit'
                ) NOT NULL
            ");
        }
    }
};
