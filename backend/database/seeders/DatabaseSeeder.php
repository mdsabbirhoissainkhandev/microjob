<?php

namespace Database\Seeders;

use App\Enums\ApplicationStatus;
use App\Enums\AssignmentDayStatus;
use App\Enums\AssignmentStatus;
use App\Enums\LedgerEntryType;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Application;
use App\Models\Assignment;
use App\Models\AssignmentDay;
use App\Models\Device;
use App\Models\Project;
use App\Models\User;
use App\Models\Wallet;
use App\Services\LedgerService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $ledgerService = app(LedgerService::class);

        // 1. Admin User
        $admin = User::firstOrCreate(['email' => 'admin@microjob.local'], [
            'name' => 'System Admin',
            'password' => Hash::make('Password123!'),
            'role' => UserRole::ADMIN,
            'status' => UserStatus::ACTIVE,
            'country' => 'Bangladesh',
            'email_verified_at' => now(),
        ]);
        Wallet::firstOrCreate(['user_id' => $admin->id]);

        // 2. Finance Admin User
        $finance = User::firstOrCreate(['email' => 'finance@microjob.local'], [
            'name' => 'Finance Controller',
            'password' => Hash::make('Password123!'),
            'role' => UserRole::FINANCE,
            'status' => UserStatus::ACTIVE,
            'country' => 'Bangladesh',
            'email_verified_at' => now(),
        ]);
        Wallet::firstOrCreate(['user_id' => $finance->id]);

        // 3. Project Owner User
        $owner = User::firstOrCreate(['email' => 'owner@microjob.local'], [
            'name' => 'Imtiaz Owner',
            'password' => Hash::make('Password123!'),
            'role' => UserRole::USER,
            'status' => UserStatus::ACTIVE,
            'country' => 'Bangladesh',
            'bio' => 'Product Lead building next-gen web & mobile applications in Dhaka.',
            'email_verified_at' => now(),
        ]);
        $ownerWallet = Wallet::firstOrCreate(['user_id' => $owner->id]);

        // 4. Tester 1
        $tester1 = User::firstOrCreate(['email' => 'tester1@microjob.local'], [
            'name' => 'Rahim Tester',
            'password' => Hash::make('Password123!'),
            'role' => UserRole::USER,
            'status' => UserStatus::ACTIVE,
            'country' => 'Bangladesh',
            'bio' => 'Senior Mobile QA with 4 years manual and API test experience.',
            'skills' => ['Android', 'iOS', 'Postman', 'Regression Testing'],
            'experience' => '4 years',
            'email_verified_at' => now(),
        ]);
        $tester1Wallet = Wallet::firstOrCreate(['user_id' => $tester1->id]);

        // 5. Tester 2
        $tester2 = User::firstOrCreate(['email' => 'tester2@microjob.local'], [
            'name' => 'Fatima QA',
            'password' => Hash::make('Password123!'),
            'role' => UserRole::USER,
            'status' => UserStatus::ACTIVE,
            'country' => 'Bangladesh',
            'bio' => 'Fintech app tester specializing in edge cases and UI responsiveness.',
            'skills' => ['Manual Testing', 'Security', 'Exploratory'],
            'experience' => '2 years',
            'email_verified_at' => now(),
        ]);
        Wallet::firstOrCreate(['user_id' => $tester2->id]);

        // 6. Devices for testers
        $pixelDevice = Device::firstOrCreate([
            'user_id' => $tester1->id,
            'type' => 'android',
            'model' => 'Google Pixel 8 Pro',
        ], [
            'os_version' => 'Android 14',
        ]);

        Device::firstOrCreate([
            'user_id' => $tester1->id,
            'type' => 'ios',
            'model' => 'iPhone 15',
        ], [
            'os_version' => 'iOS 17.5',
        ]);

        Device::firstOrCreate([
            'user_id' => $tester2->id,
            'type' => 'android',
            'model' => 'Samsung Galaxy S24',
        ], [
            'os_version' => 'Android 14',
        ]);

        // 7. Seed Projects
        $project1 = Project::firstOrCreate(['title' => 'bKash Merchant Payment Flow QA'], [
            'owner_id' => $owner->id,
            'description' => 'Comprehensive 14-day beta testing for new merchant checkout flow. Testers will verify transaction receipts, timeout edge cases, and push notifications.',
            'category' => 'Fintech',
            'requirements' => 'Requires real Android device (Android 12+) and active SIM card.',
            'reward_per_tester' => 150000, // 1500.00 BDT
            'max_testers' => 3,
            'budget' => 450000, // 4500.00 BDT
            'duration_days' => 14,
            'status' => ProjectStatus::ACTIVE,
            'moderation_status' => 'approved',
            'approved_by' => $admin->id,
            'approved_at' => now(),
            'funded_at' => now(),
        ]);

        $project2 = Project::firstOrCreate(['title' => 'RideSharing GPS Real-time Tracking Test'], [
            'owner_id' => $owner->id,
            'description' => 'Test driver GPS coordinate streaming and route recalculation when offline.',
            'category' => 'Navigation',
            'requirements' => 'Android 13+ or iOS 16+. Daily 30-min simulated ride.',
            'reward_per_tester' => 200000, // 2000.00 BDT
            'max_testers' => 2,
            'budget' => 400000,
            'duration_days' => 14,
            'status' => ProjectStatus::ACTIVE,
            'moderation_status' => 'approved',
            'approved_by' => $admin->id,
            'approved_at' => now(),
            'funded_at' => now(),
        ]);

        Project::firstOrCreate(['title' => 'E-Commerce Cart Abandonment & Coupon Testing'], [
            'owner_id' => $owner->id,
            'description' => 'Verify multi-vendor coupon application, discounts, and tax computations.',
            'category' => 'E-Commerce',
            'requirements' => 'Web and Mobile browser testing.',
            'reward_per_tester' => 120000, // 1200.00 BDT
            'max_testers' => 5,
            'budget' => 600000,
            'duration_days' => 14,
            'status' => ProjectStatus::ACTIVE,
            'moderation_status' => 'approved',
            'approved_by' => $admin->id,
            'approved_at' => now(),
            'funded_at' => now(),
        ]);

        // 8. Seed an Active Assignment for Tester 1 with timeline
        $application = Application::firstOrCreate([
            'project_id' => $project1->id,
            'tester_id' => $tester1->id,
        ], [
            'device_id' => $pixelDevice->id,
            'message' => 'Experienced Android QA tester available for the full 14-day testing period.',
            'status' => ApplicationStatus::ACCEPTED,
        ]);

        $assignment = Assignment::firstOrCreate([
            'project_id' => $project1->id,
            'tester_id' => $tester1->id,
        ], [
            'application_id' => $application->id,
            'status' => AssignmentStatus::ACTIVE,
            'start_date' => now()->subDays(2),
            'end_date' => now()->addDays(12),
        ]);

        for ($d = 1; $d <= 14; $d++) {
            $scheduledDate = now()->subDays(2)->addDays($d - 1)->toDateString();
            $status = AssignmentDayStatus::PENDING;
            $feedback = null;
            $submittedAt = null;
            $reviewedAt = null;

            if ($d === 1) {
                $status = AssignmentDayStatus::APPROVED;
                $feedback = 'Tested app installation and login with OTP. Fast response time.';
                $submittedAt = now()->subDays(2);
                $reviewedAt = now()->subDays(1);
            } elseif ($d === 2) {
                $status = AssignmentDayStatus::SUBMITTED;
                $feedback = 'Tested checkout page with multiple items in cart. No visual regressions.';
                $submittedAt = now()->subHours(4);
            }

            AssignmentDay::firstOrCreate([
                'assignment_id' => $assignment->id,
                'day_number' => $d,
            ], [
                'scheduled_date' => $scheduledDate,
                'status' => $status,
                'feedback' => $feedback,
                'reviewed_by' => $d === 1 ? $owner->id : null,
                'reviewed_at' => $reviewedAt,
                'submitted_at' => $submittedAt,
            ]);
        }

        // 9. Seed starting wallet funds via LedgerService
        // Give Tester 1 an initial reward credit in available balance
        $ledgerService->credit(
            $tester1Wallet,
            250000, // 2500.00 BDT
            LedgerEntryType::REWARD_CREDIT,
            'seeder_initial_reward_tester1',
            null,
            'Welcome testing bonus credited to wallet'
        );

        // Give Owner funds and escrow hold for project1
        $ledgerService->credit(
            $ownerWallet,
            450000,
            LedgerEntryType::DEPOSIT,
            'seeder_owner_funding_dep',
            $project1,
            'Initial funding deposit'
        );
        $ledgerService->transferAvailableToPending(
            $ownerWallet,
            450000,
            LedgerEntryType::ESCROW_LOCK,
            'seeder_owner_escrow_hold',
            $project1,
            'Escrow hold for Project #1'
        );
    }
}
