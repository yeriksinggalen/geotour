<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('destinations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 160);
            $table->string('type', 60);
            $table->text('description')->nullable();
            $table->string('status', 32)->default('active');
            $table->string('source', 60)->default('field_survey');
            $table->boolean('is_simulation')->default(false);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['status', 'type']);
        });

        Schema::create('spatial_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('destination_id')->constrained('destinations')->cascadeOnDelete();
            $table->string('name', 160)->nullable();
            $table->string('feature_type', 60);
            $table->json('geometry_json');
            $table->json('attributes_json')->nullable();
            $table->string('source', 60)->default('field_survey');
            $table->string('crs', 40)->default('EPSG:4326');
            $table->string('validation_status', 32)->default('valid');
            $table->timestamps();

            $table->index(['destination_id', 'feature_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spatial_features');
        Schema::dropIfExists('destinations');
    }
};
