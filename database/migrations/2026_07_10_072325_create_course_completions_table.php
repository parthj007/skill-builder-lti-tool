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
        Schema::create('course_completions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lti_registration_id')->constrained()->cascadeOnDelete();
            $table->string('lti_user_identifier');
            $table->string('lti_deployment_id');
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('ags_score_sent_at')->nullable();
            $table->timestamps();

            $table->unique(['course_id', 'lti_registration_id', 'lti_user_identifier'], 'course_completions_unique_launch');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('course_completions');
    }
};
