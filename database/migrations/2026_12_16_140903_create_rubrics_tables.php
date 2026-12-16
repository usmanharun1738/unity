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
        Schema::create('rubric_criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('max_points', 5, 2);
            $table->json('levels')->nullable();
            $table->integer('display_order')->default(0);
            $table->timestamps();

            $table->index('assignment_id');
        });

        Schema::create('submission_rubric_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_submission_id')->constrained('assignment_submissions')->cascadeOnDelete();
            $table->foreignId('rubric_criterion_id')->constrained('rubric_criteria')->cascadeOnDelete();
            $table->decimal('points_awarded', 5, 2);
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->unique(['assignment_submission_id', 'rubric_criterion_id'], 'submission_rubric_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('submission_rubric_scores');
        Schema::dropIfExists('rubric_criteria');
    }
};
