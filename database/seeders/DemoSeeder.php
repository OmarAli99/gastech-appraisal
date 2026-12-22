<?php

namespace Database\Seeders;

use App\Enums\AppraisalStatus;
use App\Enums\ApprovalAction;
use App\Enums\CycleStatus;
use App\Enums\UserRole;
use App\Models\Appraisal;
use App\Models\AppraisalCycle;
use App\Models\AppraisalKpi;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $defaultPassword = Hash::make(User::DEFAULT_PASSWORD);

        // 1. Sectors & Departments hierarchy
        $itSector = Department::create([
            'name' => 'قطاع تكنولوجيا المعلومات والاتصالات',
        ]);

        $itAppsDept = Department::create([
            'name' => 'إدارة تطوير النظم والتطبيقات',
            'parent_id' => $itSector->id,
        ]);

        $hrDept = Department::create([
            'name' => 'الإدارة العامة للموارد البشرية',
        ]);

        $opsSector = Department::create([
            'name' => 'قطاع العمليات والمحطات',
        ]);

        $stationsDept = Department::create([
            'name' => 'إدارة تشغيل محطات التموين',
            'parent_id' => $opsSector->id,
        ]);

        // 2. Users (Admin, Chairman, HR, 2 Managers, 6 Employees)
        $admin = User::create([
            'employee_code' => '1000',
            'name' => 'أحمد محمود الشريف',
            'email' => 'admin@gastech.com.eg',
            'job_title' => 'مدير النظام',
            'department_id' => $itSector->id,
            'role' => UserRole::Admin,
            'password' => $defaultPassword,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);

        $chairman = User::create([
            'employee_code' => '1001',
            'name' => 'م. محمد النيل',
            'email' => 'chairman@gastech.com.eg',
            'job_title' => 'رئيس مجلس الإدارة والعضو المنتدب',
            'department_id' => null,
            'role' => UserRole::Chairman,
            'password' => $defaultPassword,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);

        $hr = User::create([
            'employee_code' => '1002',
            'name' => 'د. رانيا عبدالعزيز سالم',
            'email' => 'hr@gastech.com.eg',
            'job_title' => 'مدير عام الموارد البشرية',
            'department_id' => $hrDept->id,
            'manager_id' => $chairman->id,
            'role' => UserRole::Hr,
            'password' => $defaultPassword,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);

        $managerIt = User::create([
            'employee_code' => '2001',
            'name' => 'م. طارق حسين المنصوري',
            'email' => 't.mansouri@gastech.com.eg',
            'job_title' => 'مدير إدارة تطوير النظم والتطبيقات',
            'department_id' => $itAppsDept->id,
            'manager_id' => $chairman->id,
            'role' => UserRole::Manager,
            'password' => $defaultPassword,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);

        $managerOps = User::create([
            'employee_code' => '2002',
            'name' => 'م. خالد إبراهيم الدسوقي',
            'email' => 'k.desouky@gastech.com.eg',
            'job_title' => 'مدير تشغيل محطات التموين',
            'department_id' => $stationsDept->id,
            'manager_id' => $chairman->id,
            'role' => UserRole::Manager,
            'password' => $defaultPassword,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);

        // Link department managers
        $hrDept->update(['manager_id' => $hr->id]);
        $itSector->update(['manager_id' => $managerIt->id]);
        $itAppsDept->update(['manager_id' => $managerIt->id]);
        $opsSector->update(['manager_id' => $managerOps->id]);
        $stationsDept->update(['manager_id' => $managerOps->id]);

        // 6 Employees (3001 - 3006)
        $emp1 = User::create([
            'employee_code' => '3001',
            'name' => 'عمر علي حسن',
            'email' => 'o.ali@gastech.com.eg',
            'job_title' => 'مهندس برمجيات أول',
            'department_id' => $itAppsDept->id,
            'manager_id' => $managerIt->id,
            'role' => UserRole::Employee,
            'password' => $defaultPassword,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);

        $emp2 = User::create([
            'employee_code' => '3002',
            'name' => 'سارة محمد عبدالرحمن',
            'email' => 's.abdelrahman@gastech.com.eg',
            'job_title' => 'محللة نظم ومعلومات',
            'department_id' => $itAppsDept->id,
            'manager_id' => $managerIt->id,
            'role' => UserRole::Employee,
            'password' => $defaultPassword,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);

        $emp3 = User::create([
            'employee_code' => '3003',
            'name' => 'كريم عادل مصطفى',
            'email' => 'k.mostafa@gastech.com.eg',
            'job_title' => 'أخصائي دعم فني وشبكات',
            'department_id' => $itAppsDept->id,
            'manager_id' => $managerIt->id,
            'role' => UserRole::Employee,
            'password' => $defaultPassword,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);

        $emp4 = User::create([
            'employee_code' => '3004',
            'name' => 'محمد سعيد الجوهري',
            'email' => 'm.elgohary@gastech.com.eg',
            'job_title' => 'مشرف محطة تموين رئيسية',
            'department_id' => $stationsDept->id,
            'manager_id' => $managerOps->id,
            'role' => UserRole::Employee,
            'password' => $defaultPassword,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);

        $emp5 = User::create([
            'employee_code' => '3005',
            'name' => 'ياسمين فؤاد كامل',
            'email' => 'y.kamel@gastech.com.eg',
            'job_title' => 'مهندسة سلامة وصحة مهنية',
            'department_id' => $stationsDept->id,
            'manager_id' => $managerOps->id,
            'role' => UserRole::Employee,
            'password' => $defaultPassword,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);

        // Employee 3006 starts with must_change_password = true to showcase forced password change flow
        $emp6 = User::create([
            'employee_code' => '3006',
            'name' => 'محمود نصر الدين علي',
            'email' => 'm.nasr@gastech.com.eg',
            'job_title' => 'فني صيانة ضواغط غاز طبيعي',
            'department_id' => $stationsDept->id,
            'manager_id' => $managerOps->id,
            'role' => UserRole::Employee,
            'password' => $defaultPassword,
            'must_change_password' => true,
            'password_changed_at' => null,
        ]);

        // 3. Cycles (Active Q1 2027 with sample data + Open Active Q2 2027 for testing creation + Closed Q4 2026)
        $activeCycle = AppraisalCycle::create([
            'name' => 'الربع الأول 2027 - Q1 2027',
            'year' => 2027,
            'quarter' => 1,
            'start_date' => '2027-01-01',
            'end_date' => '2027-03-31',
            'status' => CycleStatus::Active,
        ]);

        AppraisalCycle::create([
            'name' => 'الربع الثاني 2027 - Q2 2027',
            'year' => 2027,
            'quarter' => 2,
            'start_date' => '2027-04-01',
            'end_date' => '2027-06-30',
            'status' => CycleStatus::Active,
        ]);

        $previousCycle = AppraisalCycle::create([
            'name' => 'الربع الرابع 2026 - Q4 2026',
            'year' => 2026,
            'quarter' => 4,
            'start_date' => '2026-10-01',
            'end_date' => '2026-12-31',
            'status' => CycleStatus::Closed,
        ]);

        // 4. Sample Appraisals across statuses & rating brackets (all KPI weights sum to 100%)
        $this->seedAppraisal(
            user: $emp1,
            cycle: $activeCycle,
            reviewer: $managerIt,
            status: AppraisalStatus::Approved,
            acknowledged: true,
            managerComment: 'أداء استثنائي في إطلاق منظومة تقييم الأداء وتحسين سرعة الأنظمة الداخلية.',
            hrComment: 'معتمد نهائياً — مرشح قوي ضمن خطة التعاقب الوظيفي.',
            kpis: [
                ['title' => 'إطلاق منصة تقييم الأداء الداخلية', 'weight' => 40, 'target' => '100%', 'actual' => '100%', 'score' => 98],
                ['title' => 'خفض أعطال الأنظمة الإنتاجية', 'weight' => 30, 'target' => 'أقل من 2%', 'actual' => '0.8%', 'score' => 95],
                ['title' => 'توثيق واجهات البرمجة والتدريب', 'weight' => 30, 'target' => '4 ورش عمل', 'actual' => '4 ورش عمل', 'score' => 92],
            ],
            logs: [
                [ApprovalAction::Acknowledged, $emp1, 'تم الاطلاع على مؤشرات الأداء والموافقة عليها.'],
                [ApprovalAction::Submitted, $managerIt, 'تم رفع التقييم النهائي إلى الموارد البشرية للاعتماد.'],
                [ApprovalAction::Approved, $hr, 'تمت المراجعة والاعتماد النهائي بنجاح.'],
            ]
        );

        $this->seedAppraisal(
            user: $emp2,
            cycle: $activeCycle,
            reviewer: $managerIt,
            status: AppraisalStatus::Approved,
            acknowledged: true,
            managerComment: 'تحليل دقيق لمتطلبات القطاعات وسرعة عالية في تسليم التقارير.',
            hrComment: 'معتمد — أداء متميز ومستمر.',
            kpis: [
                ['title' => 'تحليل متطلبات مشاريع التحول الرقمي', 'weight' => 40, 'target' => '6 وثائق', 'actual' => '6 وثائق', 'score' => 88],
                ['title' => 'دقة تقارير لوحات المعلومات', 'weight' => 35, 'target' => '98%', 'actual' => '96%', 'score' => 85],
                ['title' => 'رضا المستخدمين الداخليين', 'weight' => 25, 'target' => '90%', 'actual' => '89%', 'score' => 84],
            ],
            logs: [
                [ApprovalAction::Acknowledged, $emp2, 'تم الإقرار بالأهداف الربع سنوية.'],
                [ApprovalAction::Submitted, $managerIt, 'تم التقييم والإرسال للموارد البشرية.'],
                [ApprovalAction::Approved, $hr, 'تم الاعتماد النهائي.'],
            ]
        );

        $this->seedAppraisal(
            user: $emp3,
            cycle: $activeCycle,
            reviewer: $managerIt,
            status: AppraisalStatus::PendingHr,
            acknowledged: true,
            managerComment: 'تحسن جيد في زمن الاستجابة لبلاغات الدعم الفني.',
            hrComment: null,
            kpis: [
                ['title' => 'سرعة الاستجابة لبلاغات الدعم الفني', 'weight' => 50, 'target' => 'أقل من ساعتين', 'actual' => '2.4 ساعة', 'score' => 76],
                ['title' => 'تحديث أنظمة الحماية للشبكات', 'weight' => 30, 'target' => '100% من الأجهزة', 'actual' => '88%', 'score' => 72],
                ['title' => 'الالتزام بالمعايير الفنية والأمنية', 'weight' => 20, 'target' => '95%', 'actual' => '82%', 'score' => 74],
            ],
            logs: [
                [ApprovalAction::Acknowledged, $emp3, 'موافق على المؤشرات المحددة.'],
                [ApprovalAction::Submitted, $managerIt, 'بانتظار مراجعة واعتماد الموارد البشرية.'],
            ]
        );

        $this->seedAppraisal(
            user: $emp4,
            cycle: $activeCycle,
            reviewer: $managerOps,
            status: AppraisalStatus::Approved,
            acknowledged: true,
            managerComment: 'انضباط تشغيلي ممتاز وتحقيق مستهدفات المبيعات اليومية بالمحطة.',
            hrComment: 'معتمد نهائياً — أداء تشغيلي مشرف.',
            kpis: [
                ['title' => 'تحقيق مستهدفات مبيعات الغاز الطبيعي', 'weight' => 45, 'target' => '100%', 'actual' => '106%', 'score' => 94],
                ['title' => 'الالتزام بإجراءات السلامة بالمحطة', 'weight' => 30, 'target' => 'صفر حوادث', 'actual' => 'صفر حوادث', 'score' => 96],
                ['title' => 'مستوى رضا العملاء وجودة الخدمة', 'weight' => 25, 'target' => '92%', 'actual' => '91%', 'score' => 88],
            ],
            logs: [
                [ApprovalAction::Acknowledged, $emp4, 'تم استلام أهداف الربع الأول.'],
                [ApprovalAction::Submitted, $managerOps, 'تقييم مكتمل وجاهز للاعتماد النهائي.'],
                [ApprovalAction::Approved, $hr, 'تم الاعتماد النهائي من الموارد البشرية.'],
            ]
        );

        $this->seedAppraisal(
            user: $emp5,
            cycle: $activeCycle,
            reviewer: $managerOps,
            status: AppraisalStatus::InProgress,
            acknowledged: true,
            managerComment: 'جاري استكمال زيارات التفتيش الدورية لباقي المحطات.',
            hrComment: null,
            kpis: [
                ['title' => 'تنفيذ خطط التفتيش والسلامة المهنية', 'weight' => 40, 'target' => '12 زيارة', 'actual' => '7 زيارات', 'score' => 68],
                ['title' => 'تنظيم دورات تدريبية للطوارئ', 'weight' => 35, 'target' => '3 دورات', 'actual' => 'دورتان', 'score' => 65],
                ['title' => 'إغلاق ملاحظات التدقيق الفني', 'weight' => 25, 'target' => '100%', 'actual' => '60%', 'score' => 60],
            ],
            logs: [
                [ApprovalAction::Acknowledged, $emp5, 'تم الإقرار بالمؤشرات والبدء في التنفيذ.'],
            ]
        );

        $this->seedAppraisal(
            user: $emp6,
            cycle: $activeCycle,
            reviewer: $managerOps,
            status: AppraisalStatus::GoalsPending,
            acknowledged: false,
            managerComment: 'يرجى الاطلاع على مؤشرات الأداء الجديدة والإقرار بها قبل نهاية الأسبوع.',
            hrComment: null,
            kpis: [
                ['title' => 'الصيانة الوقائية للضواغط والمعدات', 'weight' => 50, 'target' => '100%', 'actual' => null, 'score' => 0],
                ['title' => 'تقليل زمن توقف المحطة المفاجئ', 'weight' => 30, 'target' => 'أقل من 1%', 'actual' => null, 'score' => 0],
                ['title' => 'تحديث سجلات الصيانة الدورية', 'weight' => 20, 'target' => 'تقرير أسبوعي', 'actual' => null, 'score' => 0],
            ],
            logs: []
        );

        // Manager appraisals (evaluated by HR / Chairman view)
        $this->seedAppraisal(
            user: $managerIt,
            cycle: $activeCycle,
            reviewer: $chairman,
            status: AppraisalStatus::Approved,
            acknowledged: true,
            managerComment: 'قيادة فعّالة لمبادرات التحول الرقمي.',
            hrComment: 'معتمد نهائياً.',
            kpis: [
                ['title' => 'نسبة إنجاز خطة التحول الرقمي', 'weight' => 50, 'target' => '95%', 'actual' => '94%', 'score' => 92],
                ['title' => 'تطوير كفاءة فريق البرمجيات', 'weight' => 25, 'target' => '90%', 'actual' => '92%', 'score' => 90],
                ['title' => 'الالتزام بميزانية القطاع', 'weight' => 25, 'target' => '100%', 'actual' => '98%', 'score' => 89],
            ],
            logs: [
                [ApprovalAction::Acknowledged, $managerIt, 'تم الإقرار بالأهداف القيادية.'],
                [ApprovalAction::Approved, $hr, 'تم الاعتماد.'],
            ]
        );

        $this->seedAppraisal(
            user: $managerOps,
            cycle: $activeCycle,
            reviewer: $chairman,
            status: AppraisalStatus::PendingHr,
            acknowledged: true,
            managerComment: 'تحقيق نمو ملحوظ في معدلات التشغيل.',
            hrComment: null,
            kpis: [
                ['title' => 'زيادة حجم المبيعات الكلي للمحطات', 'weight' => 45, 'target' => '100%', 'actual' => '97%', 'score' => 86],
                ['title' => 'تطبيق معايير الجودة والسلامة', 'weight' => 35, 'target' => '98%', 'actual' => '95%', 'score' => 84],
                ['title' => 'رفع جاهزية فرق الصيانة', 'weight' => 20, 'target' => '95%', 'actual' => '90%', 'score' => 82],
            ],
            logs: [
                [ApprovalAction::Acknowledged, $managerOps, 'تم الإقرار بالمستهدفات التشغيلية.'],
                [ApprovalAction::Submitted, $chairman, 'تم الرفع للموارد البشرية.'],
            ]
        );

        // Historical closed cycle (Q4 2026) sample for emp1 & emp4
        $this->seedAppraisal(
            user: $emp1,
            cycle: $previousCycle,
            reviewer: $managerIt,
            status: AppraisalStatus::Approved,
            acknowledged: true,
            managerComment: 'أداء قوي خلال الربع الرابع 2026.',
            hrComment: 'معتمد ومغلق.',
            kpis: [
                ['title' => 'تطوير تقارير المبيعات الإلكترونية', 'weight' => 50, 'target' => '100%', 'actual' => '96%', 'score' => 88],
                ['title' => 'تحسين أداء قواعد البيانات', 'weight' => 50, 'target' => '30% أسرع', 'actual' => '35% أسرع', 'score' => 91],
            ],
            logs: [
                [ApprovalAction::Acknowledged, $emp1, 'تم الإقرار بالأهداف.'],
                [ApprovalAction::Approved, $hr, 'تم الاعتماد النهائي لدورة Q4 2026.'],
            ]
        );

        $this->seedAppraisal(
            user: $emp4,
            cycle: $previousCycle,
            reviewer: $managerOps,
            status: AppraisalStatus::Approved,
            acknowledged: true,
            managerComment: 'تحقيق ممتاز لمستهدفات الربع الرابع.',
            hrComment: 'معتمد ومغلق.',
            kpis: [
                ['title' => 'استقرار تشغيل المحطة', 'weight' => 60, 'target' => '99%', 'actual' => '98.5%', 'score' => 90],
                ['title' => 'تقليل الفاقد التشغيلي', 'weight' => 40, 'target' => 'أقل من 1.5%', 'actual' => '1.1%', 'score' => 88],
            ],
            logs: [
                [ApprovalAction::Acknowledged, $emp4, 'موافق على المؤشرات.'],
                [ApprovalAction::Approved, $hr, 'تم الاعتماد النهائي.'],
            ]
        );
    }

    private function seedAppraisal(
        User $user,
        AppraisalCycle $cycle,
        ?User $reviewer,
        AppraisalStatus $status,
        bool $acknowledged,
        ?string $managerComment,
        ?string $hrComment,
        array $kpis,
        array $logs
    ): Appraisal {
        $appraisal = Appraisal::create([
            'user_id' => $user->id,
            'cycle_id' => $cycle->id,
            'reviewer_id' => $reviewer?->id,
            'status' => $status,
            'employee_acknowledged_at' => $acknowledged ? now()->subDays(15) : null,
            'manager_comment' => $managerComment,
            'hr_comment' => $hrComment,
            'final_score' => 0,
        ]);

        foreach ($kpis as $kpi) {
            AppraisalKpi::create([
                'appraisal_id' => $appraisal->id,
                'title' => $kpi['title'],
                'description' => $kpi['description'] ?? null,
                'weight' => $kpi['weight'],
                'target_value' => $kpi['target'],
                'actual_value' => $kpi['actual'],
                'score' => $kpi['score'],
            ]);
        }

        $appraisal->recalculateFinalScore();

        foreach ($logs as $index => [$action, $actor, $notes]) {
            $appraisal->approvalLogs()->create([
                'user_id' => $actor->id,
                'action' => $action,
                'notes' => $notes,
                'created_at' => now()->subDays(max(1, 14 - ($index * 4))),
            ]);
        }

        return $appraisal;
    }
}
