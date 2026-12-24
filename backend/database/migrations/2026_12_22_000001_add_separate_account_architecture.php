<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'account_type')) {
                $table->enum('account_type', ['worker', 'employer', 'admin'])
                    ->default('worker')
                    ->after('password');
            }
            if (! Schema::hasColumn('users', 'onboarding_status')) {
                $table->enum('onboarding_status', ['incomplete', 'completed'])
                    ->default('incomplete')
                    ->after('status');
            }
        });

        $indexes = Schema::getIndexListing('users');

        if (! in_array('users_account_type_index', $indexes, true)) {
            Schema::table('users', function (Blueprint $table) {
                $table->index('account_type');
            });
        }

        if (! in_array('users_status_index', $indexes, true)) {
            Schema::table('users', function (Blueprint $table) {
                $table->index('status');
            });
        }

        Schema::create('worker_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('professional_title')->nullable();
            $table->text('bio')->nullable();
            $table->string('country', 100)->nullable();
            $table->string('profile_photo')->nullable();
            $table->string('experience_level')->nullable();
            $table->string('portfolio_url')->nullable();
            $table->unsignedTinyInteger('profile_completion')->default(0);
            $table->timestamps();
        });

        Schema::create('employer_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('company_name')->nullable();
            $table->string('company_website')->nullable();
            $table->text('company_description')->nullable();
            $table->string('industry')->nullable();
            $table->string('country', 100)->nullable();
            $table->string('company_logo')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employer_profiles');
        Schema::dropIfExists('worker_profiles');

        $indexes = Schema::getIndexListing('users');
        $columns = Schema::getColumnListing('users');

        Schema::table('users', function (Blueprint $table) use ($indexes, $columns) {
            if (in_array('users_account_type_index', $indexes, true)) {
                $table->dropIndex('users_account_type_index');
            }
            if (in_array('users_status_index', $indexes, true)) {
                $table->dropIndex('users_status_index');
            }
            if (in_array('account_type', $columns, true)) {
                $table->dropColumn('account_type');
            }
            if (in_array('onboarding_status', $columns, true)) {
                $table->dropColumn('onboarding_status');
            }
        });
    }
};
