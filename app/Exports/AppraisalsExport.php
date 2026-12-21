<?php

namespace App\Exports;

use App\Models\Appraisal;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AppraisalsExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    /**
     * @param  array<int, int>|null  $ids
     */
    public function __construct(
        protected ?int $cycleId = null,
        protected ?array $ids = null
    ) {}

    public function query(): Builder
    {
        return Appraisal::query()
            ->with(['user.department', 'cycle', 'reviewer'])
            ->when(
                $this->ids !== null,
                fn (Builder $query) => $query->whereIn('id', $this->ids)
            )
            ->when(
                $this->ids === null && $this->cycleId !== null,
                fn (Builder $query) => $query->where('cycle_id', $this->cycleId)
            )
            ->orderByDesc('final_score');
    }

    public function headings(): array
    {
        return [
            'الرقم المالي',
            'اسم الموظف',
            'المسمى الوظيفي',
            'الإدارة / القطاع',
            'دورة التقييم',
            'الدرجة النهائية (%)',
            'التقدير',
            'الحالة',
            'المقيّم المباشر',
            'تاريخ إقرار الموظف',
            'ملاحظات المدير',
            'ملاحظات الموارد البشرية',
        ];
    }

    /**
     * @param  Appraisal  $appraisal
     */
    public function map($appraisal): array
    {
        return [
            $appraisal->user?->employee_code,
            $appraisal->user?->name,
            $appraisal->user?->job_title,
            $appraisal->user?->department?->name,
            $appraisal->cycle?->name,
            number_format((float) $appraisal->final_score, 2),
            $appraisal->rating_label,
            $appraisal->status?->getLabel(),
            $appraisal->reviewer?->name,
            $appraisal->employee_acknowledged_at?->format('Y-m-d H:i'),
            $appraisal->manager_comment,
            $appraisal->hr_comment,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->setRightToLeft(true);

        return [
            1 => [
                'font' => ['bold' => true, 'size' => 12],
            ],
        ];
    }
}
