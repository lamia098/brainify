<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Subscription plans (free / pro / business) and the payments that buy them (Moyasar).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('plan', 20)->default('free');
            $table->string('plan_period', 10)->nullable();      // monthly | yearly
            $table->timestamp('plan_ends_at')->nullable();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('ref')->unique();                       // our id, sent to Moyasar as metadata
            $table->string('plan', 20);
            $table->string('period', 10);
            $table->unsignedInteger('amount');                   // halalas (SAR x 100)
            $table->string('currency', 3)->default('SAR');
            $table->string('status', 20)->default('pending');    // pending | paid | failed
            $table->string('provider_id')->nullable()->unique(); // Moyasar payment id
            $table->string('method', 30)->nullable();
            $table->string('message')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['plan', 'plan_period', 'plan_ends_at']);
        });
    }
};
