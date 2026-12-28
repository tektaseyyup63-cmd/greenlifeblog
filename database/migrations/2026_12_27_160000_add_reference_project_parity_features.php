<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->string('meta_title', 180)->nullable();
            $table->string('meta_description', 320)->nullable();
        });

        Schema::create('category_post', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['category_id', 'post_id']);
            $table->index(['post_id', 'category_id']);
        });

        DB::table('posts')->select(['id', 'category_id'])->whereNotNull('category_id')->orderBy('id')->chunkById(500, function ($posts): void {
            $now = now();
            DB::table('category_post')->insertOrIgnore($posts->map(fn ($post): array => [
                'category_id' => $post->category_id,
                'post_id' => $post->id,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all());
        });

        Schema::table('comments', function (Blueprint $table): void {
            $table->foreignId('parent_id')->nullable()->after('post_id')->constrained('comments')->cascadeOnDelete();
            $table->foreignId('quoted_comment_id')->nullable()->after('parent_id')->constrained('comments')->nullOnDelete();
            $table->boolean('is_hidden')->default(false)->index();
            $table->string('gif_url', 2048)->nullable();
        });

        Schema::create('post_reactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reaction', 12);
            $table->timestamps();
            $table->unique(['post_id', 'user_id']);
            $table->index(['post_id', 'reaction']);
        });

        Schema::create('comment_reactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('comment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reaction', 12);
            $table->timestamps();
            $table->unique(['comment_id', 'user_id']);
        });

        Schema::create('comment_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('comment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reason', 40);
            $table->text('details')->nullable();
            $table->string('status', 20)->default('open')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['comment_id', 'user_id']);
        });

        Schema::create('contact_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 100);
            $table->string('email', 254);
            $table->string('subject', 180);
            $table->text('message');
            $table->string('status', 20)->default('open')->index();
            $table->text('admin_reply')->nullable();
            $table->foreignId('replied_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('replied_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('site_announcements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 180);
            $table->text('body');
            $table->string('action_url', 2048)->nullable();
            $table->string('action_text', 80)->nullable();
            $table->string('audience_role', 20)->default('all')->index();
            $table->timestamp('starts_at')->nullable()->index();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('push_enabled')->default(false);
            $table->timestamp('push_sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('announcement_user', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('site_announcement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('dismissed_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
            $table->unique(['site_announcement_id', 'user_id']);
            $table->index(['user_id', 'read_at', 'deleted_at']);
        });

        Schema::create('site_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('exception_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('exception_class', 180);
            $table->text('message');
            $table->string('route_name', 180)->nullable();
            $table->string('method', 12)->nullable();
            $table->text('path')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('trace')->nullable();
            $table->boolean('is_resolved')->default(false)->index();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['created_at', 'is_resolved']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exception_logs');
        Schema::dropIfExists('site_settings');
        Schema::dropIfExists('announcement_user');
        Schema::dropIfExists('site_announcements');
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('comment_reports');
        Schema::dropIfExists('comment_reactions');
        Schema::dropIfExists('post_reactions');
        Schema::table('comments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('quoted_comment_id');
            $table->dropConstrainedForeignId('parent_id');
            $table->dropIndex(['is_hidden']);
            $table->dropColumn(['is_hidden', 'gif_url']);
        });
        Schema::dropIfExists('category_post');
        Schema::table('posts', function (Blueprint $table): void {
            $table->dropColumn(['meta_title', 'meta_description']);
        });
    }
};
