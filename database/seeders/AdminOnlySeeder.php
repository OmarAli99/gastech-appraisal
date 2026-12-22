<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminOnlySeeder extends Seeder
{
    public function run(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        } elseif ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF;');
        }

        try {
            foreach ([
                'approval_logs',
                'appraisal_kpis',
                'appraisals',
                'appraisal_cycles',
                'departments',
                'users',
            ] as $table) {
                DB::table($table)->truncate();
            }
        } finally {
            if ($driver === 'mysql') {
                DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            } elseif ($driver === 'sqlite') {
                DB::statement('PRAGMA foreign_keys = ON;');
            }
        }

        User::create([
            'employee_code' => '1000',
            'name' => 'مدير النظام',
            'email' => 'admin@gastech.com',
            'job_title' => 'مدير النظام',
            'role' => UserRole::Admin,
            'password' => Hash::make(User::DEFAULT_PASSWORD),
            'is_active' => true,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);
    }
}
