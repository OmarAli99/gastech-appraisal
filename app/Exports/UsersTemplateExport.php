<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class UsersTemplateExport implements FromArray, WithHeadings, ShouldAutoSize, WithStyles
{
    public function headings(): array
    {
        return [
            'employee_code',
            'name',
            'job_title',
            'department_name',
            'manager_employee_code',
            'role',
        ];
    }

    public function array(): array
    {
        return [
            ['4001', 'محمد أحمد علي (مثال مدير)', 'مدير إدارة الحسابات', 'إدارة الحسابات العامة', '1001', 'manager'],
            ['4002', 'نورا حسن إبراهيم (مثال موظف)', 'محاسب أول', 'إدارة الحسابات العامة', '4001', 'employee'],
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->setRightToLeft(true);

        return [
            1 => [
                'font' => ['bold' => true, 'size' => 11],
            ],
        ];
    }
}
