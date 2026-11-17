<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Brainify Designer: post designs (copy + AI image), motion-graphics scripts, Sora videos.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('designs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 10);                  // image | motion | sora
            $table->string('format', 10)->default('square');
            $table->string('template', 20)->nullable();
            $table->text('idea');
            $table->string('headline')->nullable();
            $table->string('subline')->nullable();
            $table->string('cta')->nullable();
            $table->string('image_path')->nullable();
            $table->json('script')->nullable();
            $table->string('provider_id')->nullable();   // Sora video id
            $table->string('status', 20)->default('ready'); // ready | queued | in_progress | completed | failed
            $table->unsignedTinyInteger('progress')->default(0);
            $table->string('video_path')->nullable();
            $table->string('error')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('designs');
    }
};
