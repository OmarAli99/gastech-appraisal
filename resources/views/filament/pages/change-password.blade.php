<x-filament-panels::page>
    <div class="max-w-xl mx-auto w-full">
        @if (auth()->user()?->must_change_password)
            <div class="mb-6 rounded-xl border border-amber-300 bg-amber-50 p-4 text-amber-900 dark:border-amber-700 dark:bg-amber-950/50 dark:text-amber-200">
                <div class="flex items-start gap-3">
                    <x-heroicon-o-exclamation-triangle class="h-6 w-6 shrink-0 text-amber-600 dark:text-amber-400" />
                    <div class="text-sm leading-relaxed">
                        <p class="font-bold">تنبيه أمني هام</p>
                        <p class="mt-1">
                            حسابك يستخدم حالياً كلمة المرور الافتراضية. تم حظر الوصول إلى باقي صفحات النظام مؤقتاً حتى تقوم بتعيين كلمة مرور خاصة بك.
                        </p>
                    </div>
                </div>
            </div>
        @endif

        <form wire:submit="save" class="space-y-6">
            {{ $this->form }}

            <div class="flex items-center justify-end gap-3">
                <x-filament::button type="submit" icon="heroicon-o-check-circle" size="lg">
                    حفظ كلمة المرور والدخول للنظام
                </x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
