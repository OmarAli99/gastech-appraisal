<?php

namespace App\Imports;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class UsersImport implements ToCollection, WithHeadingRow, SkipsEmptyRows
{
    public int $importedCount = 0;

    public int $updatedCount = 0;

    public int $skippedCount = 0;

    /** @var array<int, string> */
    public array $skippedReasons = [];

    public function collection(Collection $rows): void
    {
        $normalized = [];

        // Pass 1: Create/update departments and create/update users
        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;
            $employeeCode = trim((string) ($row['employee_code'] ?? ''));
            $name = trim((string) ($row['name'] ?? ''));

            if ($employeeCode === '' || $name === '') {
                $this->skippedCount++;
                $this->skippedReasons[] = "صف {$rowNumber}: الرقم المالي أو الاسم فارغ";

                continue;
            }

            $roleRaw = strtolower(trim((string) ($row['role'] ?? '')));
            if ($roleRaw === '') {
                $role = UserRole::Employee;
            } else {
                $role = UserRole::tryFrom($roleRaw);
                if (! $role) {
                    $this->skippedCount++;
                    $this->skippedReasons[] = "صف {$rowNumber}: دور غير صالح ({$roleRaw})";

                    continue;
                }
            }

            $departmentName = trim((string) ($row['department_name'] ?? $row['department'] ?? ''));
            $department = null;
            if ($departmentName !== '') {
                $department = Department::withTrashed()->firstOrCreate(
                    ['name' => $departmentName],
                    ['is_active' => true]
                );
                if ($department->trashed()) {
                    $department->restore();
                }
            }

            $email = trim((string) ($row['email'] ?? ''));
            $jobTitle = trim((string) ($row['job_title'] ?? ''));
            $managerCode = trim((string) ($row['manager_employee_code'] ?? $row['manager_code'] ?? ''));

            $user = User::withTrashed()->where('employee_code', $employeeCode)->first();

            if ($user) {
                if ($user->trashed()) {
                    $user->restore();
                }
                $user->update([
                    'name' => $name,
                    'email' => $email !== '' ? $email : $user->email,
                    'job_title' => $jobTitle !== '' ? $jobTitle : $user->job_title,
                    'department_id' => $department?->id ?? $user->department_id,
                    'role' => $role,
                    'is_active' => true,
                ]);
                $this->updatedCount++;
            } else {
                $user = User::create([
                    'employee_code' => $employeeCode,
                    'name' => $name,
                    'email' => $email !== '' ? $email : null,
                    'job_title' => $jobTitle !== '' ? $jobTitle : null,
                    'department_id' => $department?->id,
                    'role' => $role,
                    'password' => Hash::make(User::DEFAULT_PASSWORD),
                    'must_change_password' => true,
                    'is_active' => true,
                ]);
                $this->importedCount++;
            }

            $normalized[] = [
                'user' => $user,
                'department' => $department,
                'manager_employee_code' => $managerCode,
            ];
        }

        // Pass 2: Link each user's manager_id and each department's manager_id using manager_employee_code
        foreach ($normalized as $item) {
            $managerCode = $item['manager_employee_code'];
            if ($managerCode === '') {
                continue;
            }

            $managerId = User::query()
                ->where('employee_code', $managerCode)
                ->value('id');

            if (! $managerId) {
                continue;
            }

            /** @var User $user */
            $user = $item['user'];
            if ($managerId !== $user->id) {
                $user->update(['manager_id' => $managerId]);
            }

            /** @var Department|null $department */
            $department = $item['department'];
            if ($department && empty($department->manager_id)) {
                $department->update(['manager_id' => $managerId]);
            }
        }
    }
}
