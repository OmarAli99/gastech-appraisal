<?php

namespace App\Models;

use App\Enums\UserRole;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, Notifiable, SoftDeletes;

    public const DEFAULT_PASSWORD = '123456';

    protected $fillable = [
        'employee_code',
        'name',
        'email',
        'job_title',
        'department_id',
        'manager_id',
        'role',
        'password',
        'must_change_password',
        'password_changed_at',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password_changed_at' => 'datetime',
            'must_change_password' => 'boolean',
            'is_active' => 'boolean',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $user): void {
            if (empty($user->password)) {
                $user->password = Hash::make(self::DEFAULT_PASSWORD);
                $user->must_change_password = true;
            }
        });
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return (bool) $this->is_active;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class)->withTrashed();
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'manager_id')->withTrashed();
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(self::class, 'manager_id');
    }

    public function appraisals(): HasMany
    {
        return $this->hasMany(Appraisal::class);
    }

    public function reviewedAppraisals(): HasMany
    {
        return $this->hasMany(Appraisal::class, 'reviewer_id');
    }

    public function approvalLogs(): HasMany
    {
        return $this->hasMany(ApprovalLog::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isHr(): bool
    {
        return $this->role === UserRole::Hr;
    }

    public function isChairman(): bool
    {
        return $this->role === UserRole::Chairman;
    }

    public function isSectorHead(): bool
    {
        return $this->role === UserRole::SectorHead;
    }

    public function isManager(): bool
    {
        return $this->role === UserRole::Manager;
    }

    public function isEmployee(): bool
    {
        return $this->role === UserRole::Employee;
    }

    public function hasExecutiveAccess(): bool
    {
        return in_array($this->role, [UserRole::Chairman, UserRole::Hr, UserRole::Admin], true);
    }

    public function canManageAppraisals(): bool
    {
        return in_array($this->role, [UserRole::Manager, UserRole::SectorHead, UserRole::Hr, UserRole::Admin], true);
    }

    /**
     * All department IDs headed by this user (including child departments).
     *
     * @return array<int, int>
     */
    public function managedDepartmentIds(): array
    {
        $departments = Department::query()
            ->where('manager_id', $this->id)
            ->get();

        $ids = [];
        foreach ($departments as $department) {
            $ids = array_merge($ids, $department->descendantIds());
        }

        if ($this->isSectorHead() && $this->department_id && empty($ids)) {
            $department = Department::find($this->department_id);
            if ($department) {
                $ids = $department->descendantIds();
            }
        }

        return array_values(array_unique($ids));
    }

    public function resetToDefaultPassword(): void
    {
        $this->forceFill([
            'password' => Hash::make(self::DEFAULT_PASSWORD),
            'must_change_password' => true,
            'password_changed_at' => null,
        ])->save();
    }
}
