<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('destination_cameras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('destination_id')->constrained('destinations')->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('provider', 40)->default('magma_esdm'); // magma_esdm, youtube_embed, snapshot_url
            $table->string('source_code', 24)->nullable();
            $table->unsignedTinyInteger('camera_index')->default(0);
            $table->string('stream_url', 500);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->timestamps();

            $table->index(['destination_id', 'is_active']);
            $table->index(['is_featured', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('destination_cameras');
    }
};
