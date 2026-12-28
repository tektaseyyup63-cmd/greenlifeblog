<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_series', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::table('posts', function (Blueprint $table): void {
            $table->foreignId('series_id')->nullable()->after('category_id')->constrained('article_series')->nullOnDelete();
            $table->unsignedSmallInteger('series_order')->nullable();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('avatar_path')->nullable();
            $table->text('bio')->nullable();
            $table->json('social_links')->nullable();
            $table->json('notification_preferences')->nullable();
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->unsignedSmallInteger('daily_reading_goal')->default(20);
            $table->unsignedSmallInteger('weekly_reading_goal')->default(5);
        });

        Schema::create('post_gallery', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('media_asset_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->unique(['post_id', 'media_asset_id']);
        });

        Schema::create('feedback_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('post_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30)->default('feedback');
            $table->string('subject', 180);
            $table->text('message');
            $table->string('status', 20)->default('open')->index();
            $table->timestamps();
        });

        Schema::create('security_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('email')->nullable()->index();
            $table->string('event', 40)->index();
            $table->string('ip_address', 45)->nullable()->index();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('webhook_endpoints', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('url');
            $table->string('secret')->nullable();
            $table->json('events');
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        Schema::create('maintenance_windows', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('starts_at')->index();
            $table->timestamp('ends_at')->index();
            $table->string('message')->default('GreenLife planlı bakım nedeniyle kısa süreliğine hizmet dışı.');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('historical_events', function (Blueprint $table): void {
            $table->id();
            $table->unsignedTinyInteger('month');
            $table->unsignedTinyInteger('day');
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('title');
            $table->text('description');
            $table->string('source_url')->nullable();
            $table->index(['month', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historical_events');
        Schema::dropIfExists('maintenance_windows');
        Schema::dropIfExists('webhook_endpoints');
        Schema::dropIfExists('security_events');
        Schema::dropIfExists('feedback_reports');
        Schema::dropIfExists('post_gallery');
        Schema::table('posts', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('series_id');
            $table->dropColumn('series_order');
        });
        Schema::dropIfExists('article_series');
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['avatar_path', 'bio', 'social_links', 'notification_preferences', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'daily_reading_goal', 'weekly_reading_goal']);
        });
    }
};
