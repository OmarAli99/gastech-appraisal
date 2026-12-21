<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appraisals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('cycle_id')
                ->constrained('appraisal_cycles')
                ->cascadeOnDelete();
            $table->foreignId('reviewer_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->decimal('final_score', 5, 2)->default(0);
            $table->timestamp('employee_acknowledged_at')->nullable();
            $table->enum('status', [
                'draft',
                'goals_pending',
                'in_progress',
                'pending_manager',
                'pending_hr',
                'approved',
            ])->default('draft')->index();
            $table->text('manager_comment')->nullable();
            $table->text('hr_comment')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'cycle_id']);
            $table->index(['cycle_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appraisals');
    }
};
