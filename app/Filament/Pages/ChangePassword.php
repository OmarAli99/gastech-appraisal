<?php

namespace App\Filament\Pages;

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ChangePassword extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-key';

    protected static string $view = 'filament.pages.change-password';

    protected static ?string $slug = 'change-password';

    protected static bool $shouldRegisterNavigation = false;

    public ?array $data = [];

    public function getTitle(): string|Htmlable
    {
        return 'تغيير كلمة المرور';
    }

    public function getHeading(): string|Htmlable
    {
        return 'تغيير كلمة المرور الإلزامي';
    }

    public function getSubheading(): string|Htmlable|null
    {
        $user = Auth::user();

        if ($user?->must_change_password) {
            return 'لحماية حسابك، يجب تغيير كلمة المرور الافتراضية قبل المتابعة إلى النظام.';
        }

        return 'يمكنك تحديث كلمة المرور الخاصة بحسابك في أي وقت.';
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('بيانات كلمة المرور الجديدة')
                    ->description('يرجى إدخال كلمة المرور الحالية (الافتراضية: ' . User::DEFAULT_PASSWORD . ') ثم اختيار كلمة مرور جديدة لا تقل عن 6 أحرف أو أرقام.')
                    ->schema([
                        TextInput::make('current_password')
                            ->label('كلمة المرور الحالية')
                            ->password()
                            ->revealable()
                            ->required()
                            ->currentPassword()
                            ->validationMessages([
                                'current_password' => 'كلمة المرور الحالية غير صحيحة.',
                            ]),
                        TextInput::make('password')
                            ->label('كلمة المرور الجديدة')
                            ->password()
                            ->revealable()
                            ->required()
                            ->minLength(6)
                            ->notIn([User::DEFAULT_PASSWORD])
                            ->different('current_password')
                            ->confirmed()
                            ->validationMessages([
                                'min' => 'يجب أن تتكون كلمة المرور الجديدة من 6 أحرف أو أرقام على الأقل.',
                                'not_in' => 'لا يمكن استخدام كلمة المرور الافتراضية (' . User::DEFAULT_PASSWORD . ') مرة أخرى.',
                                'different' => 'يجب أن تكون كلمة المرور الجديدة مختلفة عن الحالية.',
                                'confirmed' => 'تأكيد كلمة المرور غير متطابق.',
                            ]),
                        TextInput::make('password_confirmation')
                            ->label('تأكيد كلمة المرور الجديدة')
                            ->password()
                            ->revealable()
                            ->required(),
                    ])
                    ->columns(1),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        /** @var User $user */
        $user = Auth::user();

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'must_change_password' => false,
            'password_changed_at' => now(),
        ])->save();

        // Keep the current session valid if AuthenticateSession middleware is active.
        if (request()->hasSession()) {
            request()->session()->put(
                'password_hash_' . Auth::getDefaultDriver(),
                $user->getAuthPassword()
            );
        }

        Notification::make()
            ->title('تم تحديث كلمة المرور بنجاح')
            ->body('يمكنك الآن استخدام جميع خدمات نظام تقييم الأداء.')
            ->success()
            ->send();

        $this->redirect(Filament::getUrl(), navigate: false);
    }
}
