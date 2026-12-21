<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;

class CustomLogin extends BaseLogin
{
    public function getHeading(): string|Htmlable
    {
        return 'منظومة تقييم الأداء الربع سنوي';
    }

    public function getSubHeading(): string|Htmlable|null
    {
        return 'أدخل الرقم المالي وكلمة المرور للدخول إلى البوابة';
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                $this->getEmployeeCodeFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getRememberFormComponent(),
            ])
            ->statePath('data');
    }

    protected function getEmployeeCodeFormComponent(): Component
    {
        return TextInput::make('employee_code')
            ->label('الرقم المالي')
            ->placeholder('مثال: 1000 أو 3001')
            ->required()
            ->autocomplete('username')
            ->autofocus()
            ->extraInputAttributes(['tabindex' => 1, 'dir' => 'ltr']);
    }

    public function authenticate(): ?LoginResponse
    {
        $data = $this->form->getState();
        $code = trim((string) ($data['employee_code'] ?? ''));

        $existingUser = User::withTrashed()->where('employee_code', $code)->first();
        if ($existingUser && ($existingUser->trashed() || ! $existingUser->is_active)) {
            throw ValidationException::withMessages([
                'data.employee_code' => 'تم إيقاف هذا الحساب. يرجى التواصل مع مدير النظام.',
            ]);
        }

        return parent::authenticate();
    }

    protected function getCredentialsFromFormData(array $data): array
    {
        return [
            'employee_code' => trim((string) $data['employee_code']),
            'password' => $data['password'],
            'is_active' => true,
        ];
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.employee_code' => 'الرقم المالي أو كلمة المرور غير صحيحة.',
        ]);
    }
}
