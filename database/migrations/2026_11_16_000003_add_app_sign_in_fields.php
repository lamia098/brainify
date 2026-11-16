<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Phone / Google / Apple sign-in: email and password become optional.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('password')->nullable()->change();
            $table->string('phone', 20)->nullable()->unique()->after('email');
            $table->timestamp('phone_verified_at')->nullable()->after('phone');
            $table->string('google_id')->nullable()->unique()->after('phone_verified_at');
            $table->string('apple_id')->nullable()->unique()->after('google_id');
            $table->text('avatar_url')->nullable()->after('apple_id');
            $table->timestamp('onboarded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'phone_verified_at', 'google_id', 'apple_id', 'avatar_url', 'onboarded_at']);
        });
    }
};
