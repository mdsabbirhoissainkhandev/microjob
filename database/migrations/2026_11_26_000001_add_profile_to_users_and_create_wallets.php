<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add profile columns to users only if they don't exist yet
        Schema::table('users', function (Blueprint $table) {
            $cols = \Illuminate\Support\Facades\Schema::getColumnListing('users');
            if (!in_array('role', $cols))       $table->string('role')->default('user')->after('password');
            if (!in_array('status', $cols))     $table->string('status')->default('active')->after('role');
            if (!in_array('country', $cols))    $table->string('country', 100)->nullable()->after('status');
            if (!in_array('avatar', $cols))     $table->string('avatar')->nullable()->after('country');
            if (!in_array('bio', $cols))        $table->text('bio')->nullable()->after('avatar');
            if (!in_array('skills', $cols))     $table->json('skills')->nullable()->after('bio');
            if (!in_array('experience', $cols)) $table->string('experience')->nullable()->after('skills');
        });

        if (!Schema::hasTable('wallets')) {
            Schema::create('wallets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->unsignedBigInteger('available_balance')->default(0);
                $table->unsignedBigInteger('pending_balance')->default(0);
                $table->string('currency', 3)->default('BDT');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('wallets');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role','status','country','avatar','bio','skills','experience']);
        });
    }
};
