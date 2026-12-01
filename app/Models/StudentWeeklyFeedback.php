<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentWeeklyFeedback extends Model
{
    protected $table = 'student_weekly_feedbacks';

    protected $fillable = [
        'academic_year_id',
        'classroom_id',
        'student_id',
        'week_start_date',
        'week_end_date',
        'week_label',
        'teacher_id',
        'recorded_by',
        'teacher_narrative',
        'highlights',
        'home_suggestion',
        'parent_feedback',
        'parent_mood',
        'parent_name',
        'parent_responded_at',
        'teacher_reply',
        'teacher_replied_at',
    ];

    protected $casts = [
        'week_start_date' => 'date',
        'week_end_date' => 'date',
        'parent_responded_at' => 'datetime',
        'teacher_replied_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'teacher_id');
    }
}
