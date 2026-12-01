<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('student_weekly_feedbacks')) {
            Schema::create('student_weekly_feedbacks', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('academic_year_id')->nullable()->index();
                $table->unsignedBigInteger('classroom_id')->index();
                $table->unsignedBigInteger('student_id')->index();
                $table->date('week_start_date')->index();
                $table->date('week_end_date');
                $table->string('week_label')->nullable();
                $table->unsignedBigInteger('teacher_id')->nullable();
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->text('teacher_narrative');
                $table->string('highlights')->nullable();
                $table->text('home_suggestion')->nullable();
                $table->text('parent_feedback')->nullable();
                $table->string('parent_mood', 30)->nullable();
                $table->string('parent_name')->nullable();
                $table->timestamp('parent_responded_at')->nullable();
                $table->text('teacher_reply')->nullable();
                $table->timestamp('teacher_replied_at')->nullable();
                $table->timestamps();

                $table->unique(['student_id', 'classroom_id', 'week_start_date'], 'swf_student_class_week_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_weekly_feedbacks');
    }
};
