<?php

namespace App\Imports;

use App\Models\Department;
use App\Models\User;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class DepartmentsImport implements ToCollection, WithHeadingRow, SkipsEmptyRows
{
    public int $createdCount = 0;

    public int $updatedCount = 0;

    public int $skippedCount = 0;

    /** @var array<int, string> */
    public array $skippedReasons = [];

    public function collection(Collection $rows): void
    {
        $normalized = [];

        // Pass 1: Create or update all departments by name
        foreach ($rows as $index => $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $parentName = trim((string) ($row['parent_name'] ?? ''));
            $managerCode = trim((string) ($row['manager_employee_code'] ?? $row['manager_code'] ?? ''));

            if ($name === '') {
                $this->skippedCount++;
                $this->skippedReasons[] = 'صف ' . ($index + 2) . ': اسم الإدارة فارغ';

                continue;
            }

            $existing = Department::withTrashed()->where('name', $name)->first();

            if ($existing) {
                if ($existing->trashed()) {
                    $existing->restore();
                }
                if (! $existing->is_active) {
                    $existing->is_active = true;
                    $existing->save();
                }
                $this->updatedCount++;
            } else {
                $existing = Department::create([
                    'name' => $name,
                    'is_active' => true,
                ]);
                $this->createdCount++;
            }

            $normalized[] = [
                'department' => $existing,
                'parent_name' => $parentName,
                'manager_employee_code' => $managerCode,
            ];
        }

        // Pass 2: Link parent_id and manager_id accurately
        foreach ($normalized as $item) {
            /** @var Department $department */
            $department = $item['department'];
            $updates = [];

            if ($item['parent_name'] !== '' && $item['parent_name'] !== $department->name) {
                $parentId = Department::query()
                    ->where('name', $item['parent_name'])
                    ->value('id');

                if ($parentId) {
                    $updates['parent_id'] = $parentId;
                }
            }

            if ($item['manager_employee_code'] !== '') {
                $managerId = User::query()
                    ->where('employee_code', $item['manager_employee_code'])
                    ->value('id');

                if ($managerId) {
                    $updates['manager_id'] = $managerId;
                }
            }

            if (! empty($updates)) {
                $department->update($updates);
            }
        }
    }
}
