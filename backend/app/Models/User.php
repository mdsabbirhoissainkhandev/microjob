<?php

namespace App\Models;

use App\Enums\AccountType;
use App\Enums\OnboardingStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'account_type',
        'onboarding_status',
        'role',
        'status',
        'country',
        'bio',
        'skills',
        'experience',
        'avatar',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'account_type' => AccountType::class,
            'onboarding_status' => OnboardingStatus::class,
            'role' => UserRole::class,
            'status' => UserStatus::class,
            'skills' => 'array',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->account_type === AccountType::Admin || $this->role === UserRole::Admin;
    }

    public function isWorker(): bool
    {
        return $this->account_type === AccountType::Worker;
    }

    public function isEmployer(): bool
    {
        return $this->account_type === AccountType::Employer;
    }

    public function isFinance(): bool
    {
        return $this->role === UserRole::Finance;
    }

    public function isUser(): bool
    {
        return $this->role === UserRole::User;
    }

    public function isSuspended(): bool
    {
        return $this->status === UserStatus::Suspended;
    }

    public function isBanned(): bool
    {
        return $this->status === UserStatus::Banned;
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    public function workerProfile(): HasOne
    {
        return $this->hasOne(WorkerProfile::class);
    }

    public function employerProfile(): HasOne
    {
        return $this->hasOne(EmployerProfile::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    public function ownedProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'owner_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class, 'tester_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class, 'tester_id');
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(Withdrawal::class);
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(Dispute::class, 'opened_by');
    }
}
