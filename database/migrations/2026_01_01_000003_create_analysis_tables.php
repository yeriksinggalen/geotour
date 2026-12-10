<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visit_observations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('destination_id')->constrained('destinations')->cascadeOnDelete();
            $table->date('observed_at');
            $table->unsignedInteger('visitor_count');
            $table->string('period_type', 32)->default('daily');
            $table->string('source', 60)->default('field_counter');
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['destination_id', 'observed_at']);
        });

        Schema::create('analysis_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('destination_id')->constrained('destinations')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('method', 60)->default('ahp_weighted_overlay');
            $table->json('parameters_json')->nullable();
            $table->string('status', 32)->default('completed');
            $table->timestamp('run_at')->useCurrent();
            $table->json('source_snapshot')->nullable();
            $table->string('restriction_status', 32)->default('unrestricted');
            $table->timestamps();

            $table->index(['destination_id', 'run_at']);
        });

        Schema::create('analysis_criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('analysis_run_id')->constrained('analysis_runs')->cascadeOnDelete();
            $table->string('code', 40);
            $table->string('name', 120);
            $table->decimal('weight', 8, 4);
            $table->string('scale', 32)->default('1-9');
            $table->timestamps();

            $table->unique(['analysis_run_id', 'code']);
        });

        Schema::create('analysis_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('analysis_run_id')->constrained('analysis_runs')->cascadeOnDelete();
            $table->foreignId('criterion_id')->constrained('analysis_criteria')->cascadeOnDelete();
            $table->foreignId('feature_id')->constrained('spatial_features')->cascadeOnDelete();
            $table->decimal('raw_score', 10, 4);
            $table->decimal('weighted_score', 10, 4);
            $table->timestamps();

            $table->unique(['criterion_id', 'feature_id']);
        });

        Schema::create('analysis_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('analysis_run_id')->constrained('analysis_runs')->cascadeOnDelete();
            $table->foreignId('feature_id')->constrained('spatial_features')->cascadeOnDelete();
            $table->decimal('composite_score', 10, 4);
            $table->decimal('capacity_value', 12, 2)->nullable();
            $table->decimal('visitor_load_ratio', 8, 4)->nullable();
            $table->string('classification', 48);
            $table->string('restriction_status', 32)->default('unrestricted');
            $table->json('result_json')->nullable();
            $table->timestamps();

            $table->unique(['analysis_run_id', 'feature_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analysis_results');
        Schema::dropIfExists('analysis_scores');
        Schema::dropIfExists('analysis_criteria');
        Schema::dropIfExists('analysis_runs');
        Schema::dropIfExists('visit_observations');
    }
};
