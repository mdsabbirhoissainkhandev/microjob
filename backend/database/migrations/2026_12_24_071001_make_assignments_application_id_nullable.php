<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->foreignId('application_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('assignments')->whereNull('application_id')->exists()) {
            throw new RuntimeException(
                'Cannot make assignments.application_id required while assignments have no application.'
            );
        }

        Schema::table('assignments', function (Blueprint $table) {
            $table->foreignId('application_id')->nullable(false)->change();
        });
    }
};
