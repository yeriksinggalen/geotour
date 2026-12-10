<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('destination_cameras', function (Blueprint $table) {
            $table->string('channel_id', 48)->nullable()->after('source_code');
            $table->timestamp('last_synced_at')->nullable()->after('is_featured');
        });

        Schema::create('notification_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('notification_key', 120);
            $table->timestamp('read_at');

            $table->unique(['user_id', 'notification_key']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_reads');

        Schema::table('destination_cameras', function (Blueprint $table) {
            $table->dropColumn(['channel_id', 'last_synced_at']);
        });
    }
};
