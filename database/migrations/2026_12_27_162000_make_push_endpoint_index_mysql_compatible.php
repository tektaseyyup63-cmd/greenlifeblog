<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('push_subscriptions', 'endpoint_hash')) {
            Schema::table('push_subscriptions', function (Blueprint $table): void {
                $table->char('endpoint_hash', 64)->nullable();
            });
        }

        DB::table('push_subscriptions')->select(['id', 'endpoint'])->orderBy('id')->chunkById(500, function ($rows): void {
            foreach ($rows as $row) {
                DB::table('push_subscriptions')->where('id', $row->id)->update(['endpoint_hash' => hash('sha256', $row->endpoint)]);
            }
        });

        if (Schema::hasIndex('push_subscriptions', 'push_subscriptions_endpoint_unique', 'unique')) {
            Schema::table('push_subscriptions', function (Blueprint $table): void {
                $table->dropUnique('push_subscriptions_endpoint_unique');
            });
        }

        if (! Schema::hasIndex('push_subscriptions', 'push_subscriptions_endpoint_hash_unique', 'unique')) {
            Schema::table('push_subscriptions', function (Blueprint $table): void {
                $table->unique('endpoint_hash');
            });
        }
    }

    public function down(): void
    {
        // The original endpoint column intentionally remains unindexed because it exceeds legacy MySQL key limits.
    }
};
