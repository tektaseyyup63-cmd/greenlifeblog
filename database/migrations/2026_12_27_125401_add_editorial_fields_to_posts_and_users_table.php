<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->unique();
            $table->unsignedInteger('points')->default(0);
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->text('editor_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('scheduled_for')->nullable()->index();
            $table->string('preview_token', 64)->nullable()->unique();
        });

        Schema::table('comments', function (Blueprint $table) {
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_best')->default(false);
        });

        Schema::create('post_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['post_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropUnique(['preview_token']);
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropIndex(['scheduled_for']);
            $table->dropColumn(['editor_note', 'submitted_at', 'scheduled_for', 'preview_token']);
        });

        Schema::table('comments', function (Blueprint $table) {
            $table->dropColumn(['is_pinned', 'is_best']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'points']);
        });

        Schema::dropIfExists('post_user');
    }
};
