<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('ai_provider', 10)->default('openai')->after('password');
        });

        Schema::create('tiktok_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('open_id')->index();
            $table->string('display_name')->nullable();
            $table->text('avatar_url')->nullable();
            $table->text('access_token');      // encrypted cast
            $table->text('refresh_token');     // encrypted cast
            $table->timestamp('expires_at');
            $table->timestamp('refresh_expires_at')->nullable();
            $table->string('scope')->nullable();
            $table->timestamps();
        });

        Schema::create('x_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('x_user_id')->index();
            $table->string('username')->nullable();
            $table->string('name')->nullable();
            $table->text('avatar_url')->nullable();
            $table->text('access_token');      // encrypted cast
            $table->text('refresh_token')->nullable();
            $table->timestamp('expires_at');
            $table->string('scope')->nullable();
            $table->timestamps();
        });

        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->string('platform', 20)->default('tiktok');   // tiktok | snapchat | x
            $table->string('path');
            $table->string('original_name');
            $table->string('mime', 60);
            $table->unsignedBigInteger('size');
            $table->decimal('duration', 8, 2)->nullable();
            $table->string('goal', 40)->default('awareness');
            $table->text('caption')->nullable();
            $table->string('status', 20)->default('uploaded')->index();
            $table->unsignedTinyInteger('score')->nullable();
            $table->json('report')->nullable();
            $table->string('privacy_level', 40)->nullable();
            $table->boolean('allow_comment')->default(false);
            $table->boolean('allow_duet')->default(false);
            $table->boolean('allow_stitch')->default(false);
            $table->boolean('brand_organic')->default(false);
            $table->boolean('brand_content')->default(false);
            $table->boolean('is_aigc')->default(false);
            $table->string('publish_id', 128)->nullable();      // TikTok publish_id / X media id
            $table->string('publish_status', 40)->nullable();
            $table->string('post_id', 64)->nullable();          // TikTok post id / X post id
            $table->text('post_url')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('videos');
        Schema::dropIfExists('x_accounts');
        Schema::dropIfExists('tiktok_accounts');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('ai_provider'));
    }
};
