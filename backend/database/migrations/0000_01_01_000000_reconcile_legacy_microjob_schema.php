<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Legacy tables that conflict with Laravel-managed table names.
     *
     * @var array<string, array{columns?: list<string>, indexes?: list<string>}>
     */
    private array $legacyTables = [
        'jobs' => ['columns' => ['client_id', 'category_id']],
        'wallets' => ['columns' => ['available', 'pending']],
        'notifications' => ['indexes' => ['idx_notif_owner']],
        'audit_logs' => ['columns' => ['user_id', 'subject_type']],
        'disputes' => ['columns' => ['contract_id']],
        'payments' => ['columns' => ['purpose', 'milestone_id']],
        'reviews' => ['columns' => ['contract_id']],
        'withdrawals' => ['columns' => ['payout_method_id']],
    ];

    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        foreach ($this->legacyTables as $table => $signature) {
            $this->renameLegacyTable($table, $signature);
        }

        if (Schema::hasTable('users') && $this->hasLegacyUsersSchema()) {
            $this->reconcileUsersTable();
        }
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        foreach (array_keys($this->legacyTables) as $table) {
            if (Schema::hasTable('legacy_'.$table) && ! Schema::hasTable($table)) {
                Schema::rename('legacy_'.$table, $table);
            }
        }
    }

    /**
     * @param  array{columns?: list<string>, indexes?: list<string>}  $signature
     */
    private function renameLegacyTable(string $table, array $signature): void
    {
        if (! Schema::hasTable($table) || Schema::hasTable('legacy_'.$table)) {
            return;
        }

        $columns = Schema::getColumnListing($table);
        foreach ($signature['columns'] ?? [] as $column) {
            if (! in_array($column, $columns, true)) {
                return;
            }
        }

        $indexes = Schema::getIndexListing($table);
        foreach ($signature['indexes'] ?? [] as $index) {
            if (! in_array($index, $indexes, true)) {
                return;
            }
        }

        Schema::rename($table, 'legacy_'.$table);
    }

    private function hasLegacyUsersSchema(): bool
    {
        $columns = Schema::getColumnListing('users');

        return in_array('phone', $columns, true)
            || in_array('suspended_at', $columns, true)
            || in_array('deleted_at', $columns, true);
    }

    private function reconcileUsersTable(): void
    {
        $columns = Schema::getColumnListing('users');

        Schema::table('users', function (Blueprint $table) use ($columns): void {
            $table->string('name', 255)->change();
            $table->string('email', 255)->change();

            if (in_array('country', $columns, true)) {
                $table->string('country', 100)->nullable()->change();
            }

            if (in_array('role', $columns, true)) {
                $table->enum('role', ['user', 'admin', 'finance_admin', 'support', 'finance'])->default('user')->change();
            }

            if (in_array('status', $columns, true)) {
                $table->enum('status', ['active', 'suspended', 'deleted', 'banned'])->default('active')->change();
            }
        });

        if (in_array('role', $columns, true)) {
            DB::table('users')->where('role', 'finance_admin')->update(['role' => 'finance']);
            DB::table('users')->where('role', 'support')->update(['role' => 'user']);
        }

        if (in_array('status', $columns, true)) {
            DB::table('users')->where('status', 'deleted')->update(['status' => 'banned']);
        }

        Schema::table('users', function (Blueprint $table) use ($columns): void {
            if (in_array('role', $columns, true)) {
                $table->enum('role', ['user', 'admin', 'finance'])->default('user')->change();
            }

            if (in_array('status', $columns, true)) {
                $table->enum('status', ['active', 'suspended', 'banned'])->default('active')->change();
            }
        });

        Schema::table('users', function (Blueprint $table) use ($columns): void {
            if (! in_array('account_type', $columns, true)) {
                $table->enum('account_type', ['worker', 'employer', 'admin'])
                    ->default('worker')
                    ->after('password');
            }

            if (! in_array('onboarding_status', $columns, true)) {
                $table->enum('onboarding_status', ['incomplete', 'completed'])
                    ->default('incomplete')
                    ->after('status');
            }

            if (! in_array('avatar', $columns, true)) {
                $table->string('avatar')->nullable()->after('country');
            }

            if (! in_array('bio', $columns, true)) {
                $table->text('bio')->nullable()->after('avatar');
            }

            if (! in_array('skills', $columns, true)) {
                $table->json('skills')->nullable()->after('bio');
            }

            if (! in_array('experience', $columns, true)) {
                $table->string('experience')->nullable()->after('skills');
            }
        });

        $indexes = Schema::getIndexListing('users');

        if (in_array('idx_users_status', $indexes, true) && ! in_array('users_status_index', $indexes, true)) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropIndex('idx_users_status');
            });
        }

        if (! in_array('users_account_type_index', $indexes, true)) {
            Schema::table('users', function (Blueprint $table): void {
                $table->index('account_type');
            });
        }

        if (! in_array('users_status_index', $indexes, true)) {
            Schema::table('users', function (Blueprint $table): void {
                $table->index('status');
            });
        }
    }
};
