<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spatial_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('destination_id')->constrained('destinations')->cascadeOnDelete();
            $table->foreignId('analysis_run_id')->constrained('analysis_runs')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title', 180);
            $table->unsignedInteger('version')->default(1);
            $table->string('status', 32)->default('draft');
            $table->foreignId('parent_plan_id')->nullable()->constrained('spatial_plans')->nullOnDelete();
            $table->text('summary')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['destination_id', 'status']);
        });

        Schema::create('plan_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spatial_plan_id')->constrained('spatial_plans')->cascadeOnDelete();
            $table->foreignId('feature_id')->nullable()->constrained('spatial_features')->nullOnDelete();
            $table->string('action', 255);
            $table->string('priority', 24)->default('medium');
            $table->string('restriction_status', 32)->default('unrestricted');
            $table->date('target_date')->nullable();
            $table->text('rationale')->nullable();
            $table->timestamps();
        });

        Schema::create('decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spatial_plan_id')->unique()->constrained('spatial_plans')->cascadeOnDelete();
            $table->foreignId('decided_by')->constrained('users')->restrictOnDelete();
            $table->string('outcome', 24);
            $table->text('remarks')->nullable();
            $table->timestamp('decided_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('monitoring_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spatial_plan_id')->nullable()->constrained('spatial_plans')->nullOnDelete();
            $table->foreignId('destination_id')->constrained('destinations')->cascadeOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->string('indicator', 120);
            $table->decimal('value', 12, 4);
            $table->string('unit', 40);
            $table->decimal('threshold', 12, 4);
            $table->timestamp('observed_at')->useCurrent();
            $table->string('status', 24)->default('normal');
            $table->string('evidence_ref', 255)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['destination_id', 'status', 'observed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitoring_records');
        Schema::dropIfExists('decisions');
        Schema::dropIfExists('plan_actions');
        Schema::dropIfExists('spatial_plans');
    }
};
