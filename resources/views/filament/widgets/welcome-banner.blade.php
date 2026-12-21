<x-filament-widgets::widget>
    <div class="gastech-welcome-banner" dir="rtl">
        <div class="gastech-banner-glow-1"></div>
        <div class="gastech-banner-glow-2"></div>

        <div class="gastech-banner-content">
            <div class="gastech-banner-info">
                <div class="gastech-banner-badges">
                    <span class="gastech-pill">
                        <x-heroicon-m-building-office-2 style="width: 14px; height: 14px;" />
                        شركة غازتك (GASTECH)
                    </span>
                    @if ($activeCycle)
                        <span class="gastech-pill gastech-pill-active">
                            <span class="gastech-dot"></span>
                            الدورة النشطة: {{ $activeCycle->name }}
                        </span>
                    @endif
                </div>

                <h2 class="gastech-banner-title">
                    مرحباً، {{ $user?->name }}
                </h2>

                <p class="gastech-banner-meta">
                    {{ $user?->job_title ?? $user?->role?->getLabel() }}
                    @if ($user?->department)
                        • {{ $user->department->name }}
                    @endif
                    @if ($user?->employee_code)
                        • الرقم المالي: <strong style="color: #ffffff;">{{ $user->employee_code }}</strong>
                    @endif
                </p>
            </div>

            <div class="gastech-banner-actions">
                <span class="gastech-role-badge">
                    الصلاحية: {{ $user?->role?->getLabel() }}
                </span>

                <a
                    href="{{ \App\Filament\Resources\AppraisalResource::getUrl('index') }}"
                    class="gastech-cta-btn"
                >
                    <x-heroicon-m-clipboard-document-check style="width: 16px; height: 16px; color: #0B3D91;" />
                    <span>استعراض التقييمات</span>
                </a>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
