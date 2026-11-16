<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Same four tables as the notebook's SQLite design (Sahar's part), each brand belongs to a user.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('industry', 120)->nullable();
            $table->text('description')->nullable();
            $table->string('tone', 200)->default('ودية وقريبة');
            $table->string('audience', 500)->nullable();
            $table->string('key_message', 300)->nullable();
            $table->string('main_hashtag', 60)->nullable();
            $table->string('dialect', 20)->default('najdi');
            $table->string('color', 9)->default('#F7B8D2');
            $table->timestamps();
        });

        Schema::create('generated_contents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->uuid('session_id')->index();
            $table->string('platform', 20)->index();
            $table->string('language', 10)->default('Arabic');
            $table->string('provider', 10)->nullable();
            $table->string('goal', 40)->nullable();
            $table->string('tone', 200)->nullable();
            $table->string('audience', 500)->nullable();
            $table->string('product', 1500);
            $table->string('hook')->nullable();
            $table->text('body');
            $table->string('hashtags', 1000)->nullable();
            $table->string('call_to_action')->nullable();
            $table->unsignedInteger('character_count')->default(0);
            $table->boolean('is_favorite')->default(false);
            $table->timestamps();
        });

        Schema::create('content_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->string('plan_name');
            $table->string('platform', 20);
            $table->date('publish_date')->index();
            $table->string('content_type', 60)->nullable();
            $table->text('content_idea');
            $table->text('suggested_text');
            $table->string('status', 20)->default('planned');
            $table->timestamps();
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->uuid('session_id')->index();
            $table->string('role', 10);
            $table->text('message');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('content_plans');
        Schema::dropIfExists('generated_contents');
        Schema::dropIfExists('brands');
    }
};
