<?php

namespace App\Services;

use App\Enums\AccountType;
use App\Enums\OnboardingStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RegistrationService
{
    public function register(array $data, AccountType $accountType): User
    {
        if ($accountType === AccountType::Admin) {
            throw new InvalidArgumentException('Admin accounts cannot be created through public registration.');
        }

        $user = DB::transaction(function () use ($data, $accountType): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'account_type' => $accountType,
                'onboarding_status' => OnboardingStatus::INCOMPLETE,
                'role' => UserRole::USER,
                'status' => UserStatus::ACTIVE,
                'country' => $data['country'] ?? null,
                'skills' => $data['skills'] ?? null,
            ]);

            if ($accountType === AccountType::Worker) {
                $user->workerProfile()->create([
                    'professional_title' => $data['professional_title'] ?? null,
                    'country' => $data['country'] ?? null,
                    'profile_completion' => 0,
                ]);
            } else {
                $user->employerProfile()->create([
                    'company_name' => $data['company_name'] ?? null,
                    'country' => $data['country'] ?? null,
                ]);
            }

            Wallet::create([
                'user_id' => $user->id,
                'available_balance' => 0,
                'pending_balance' => 0,
                'currency' => 'BDT',
            ]);

            return $user;
        });

        return $user;
    }
}
