<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Employee;
use App\Models\HomeroomAssignment;
use App\Models\Student;
use App\Models\StudentWeeklyFeedback;
use Carbon\Carbon;
use Illuminate\Http\Request;

class StudentWeeklyFeedbackController extends Controller
{
    public function index(Request $request)
    {
        $academicYears = AcademicYear::orderBy('name', 'desc')->get();
        $activeAcademicYear = $academicYears->firstWhere('is_active', true) ?? $academicYears->first();
        $selectedAcademicYearId = $request->get('academic_year_id', $activeAcademicYear?->id);

        $user = auth()->user();
        $isAdminUser = $user && (
            $user->hasRole('super_admin') ||
            $user->hasRole('admin_sd') ||
            $user->hasRole('admin_paud') ||
            $user->hasRole('admin_smp') ||
            $user->hasRole('kepala_sekolah') ||
            $user->hasRole('waka')
        );

        $assignedClassroomIds = [];
        if (!$isAdminUser && $user && $user->employee_id) {
            $fromAssignment = HomeroomAssignment::where('employee_id', $user->employee_id)
                ->where('is_active', true)
                ->pluck('classroom_id')
                ->toArray();
            $fromClassroom = Classroom::where('homeroom_teacher_id', $user->employee_id)->pluck('id')->toArray();
            $assignedClassroomIds = array_values(array_unique(array_filter(array_merge($fromAssignment, $fromClassroom))));
        }

        $classrooms = Classroom::with(['homeroomTeacher'])
            ->where('is_active', true)
            ->when($selectedAcademicYearId, fn ($q) => $q->where('academic_year_id', $selectedAcademicYearId))
            ->when(!$isAdminUser, fn ($q) => $q->whereIn('id', $assignedClassroomIds))
            ->orderBy('sub_unit', 'asc')
            ->orderBy('name', 'asc')
            ->get();

        $selectedClassroomId = $request->get('classroom_id');
        if (!$selectedClassroomId || !$classrooms->contains('id', (int) $selectedClassroomId)) {
            $selectedClassroomId = $classrooms->first()?->id;
        }
        $selectedClassroom = $classrooms->firstWhere('id', (int) $selectedClassroomId);

        // Rentang minggu (Senin - Jumat)
        $rawWeekStart = $request->get('week_start_date');
        $weekStart = $rawWeekStart
            ? Carbon::parse($rawWeekStart)->startOfWeek(Carbon::MONDAY)
            : Carbon::now()->startOfWeek(Carbon::MONDAY);
        $weekEnd = $weekStart->copy()->addDays(4); // Jumat
        $weekLabel = 'Pekan ' . $weekStart->translatedFormat('d M') . ' - ' . $weekEnd->translatedFormat('d M Y');

        // Ambil semua siswa aktif pada rombel terpilih (formal, daycare, atau tpq)
        $students = collect();
        if ($selectedClassroom) {
            $cId = (int) $selectedClassroom->id;
            $studentsQuery = Student::where('status', 'aktif')
                ->where(function ($q) use ($cId) {
                    $q->where('classroom_id', $cId)
                        ->orWhere('daycare_classroom_id', $cId)
                        ->orWhere('tpq_classroom_id', $cId);
                })
                ->orderBy('full_name', 'asc');

            if ($request->filled('search')) {
                $search = trim($request->search);
                $studentsQuery->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%");
                });
            }

            $students = $studentsQuery->get();
        }

        // Ambil catatan mingguan pada pekan dan rombel terpilih
        $feedbacksByStudent = collect();
        if ($selectedClassroom && $students->isNotEmpty()) {
            $feedbacksByStudent = StudentWeeklyFeedback::with('teacher')
                ->where('classroom_id', $selectedClassroom->id)
                ->whereDate('week_start_date', $weekStart->toDateString())
                ->whereIn('student_id', $students->pluck('id'))
                ->get()
                ->keyBy('student_id');
        }

        // Riwayat terbaru seluruh kelas (jika perlu pantauan tanggapan ortu dari semua pekan)
        $recentParentResponses = StudentWeeklyFeedback::with(['student', 'classroom', 'teacher'])
            ->when($selectedClassroom, fn ($q) => $q->where('classroom_id', $selectedClassroom->id))
            ->whereNotNull('parent_feedback')
            ->orderByDesc('parent_responded_at')
            ->take(10)
            ->get();

        $teachers = Employee::whereIn('status', ['Active', 'aktif', 'active', 'Aktif'])
            ->orderBy('name', 'asc')
            ->get(['id', 'front_title', 'name', 'back_title']);

        $stats = [
            'total_students' => $students->count(),
            'filled_count' => $feedbacksByStudent->count(),
            'responded_count' => $feedbacksByStudent->filter(fn ($f) => !empty($f->parent_feedback))->count(),
            'awaiting_reply_count' => $feedbacksByStudent->filter(fn ($f) => !empty($f->parent_feedback) && empty($f->teacher_reply))->count(),
        ];

        return mobile_view('admin.weekly-feedbacks.index', [
            'academicYears' => $academicYears,
            'selectedAcademicYearId' => $selectedAcademicYearId,
            'classrooms' => $classrooms,
            'selectedClassroom' => $selectedClassroom,
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'weekLabel' => $weekLabel,
            'prevWeek' => $weekStart->copy()->subWeek()->toDateString(),
            'nextWeek' => $weekStart->copy()->addWeek()->toDateString(),
            'students' => $students,
            'feedbacksByStudent' => $feedbacksByStudent,
            'recentParentResponses' => $recentParentResponses,
            'teachers' => $teachers,
            'stats' => $stats,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'academic_year_id' => 'nullable|integer|exists:academic_years,id',
            'classroom_id' => 'required|integer|exists:classrooms,id',
            'student_id' => 'required|integer|exists:students,id',
            'week_start_date' => 'required|date',
            'teacher_id' => 'nullable|integer|exists:employees,id',
            'highlights' => 'nullable|string|max:255',
            'teacher_narrative' => 'required|string',
            'home_suggestion' => 'nullable|string',
        ]);

        $weekStart = Carbon::parse($validated['week_start_date'])->startOfWeek(Carbon::MONDAY);
        $weekEnd = $weekStart->copy()->addDays(4);
        $weekLabel = 'Pekan ' . $weekStart->translatedFormat('d M') . ' - ' . $weekEnd->translatedFormat('d M Y');

        $classroom = Classroom::find($validated['classroom_id']);
        $teacherId = $validated['teacher_id'] ?? auth()->user()?->employee_id ?? $classroom?->homeroom_teacher_id;

        StudentWeeklyFeedback::updateOrCreate(
            [
                'student_id' => $validated['student_id'],
                'classroom_id' => $validated['classroom_id'],
                'week_start_date' => $weekStart->toDateString(),
            ],
            [
                'academic_year_id' => $validated['academic_year_id'] ?? $classroom?->academic_year_id,
                'week_end_date' => $weekEnd->toDateString(),
                'week_label' => $weekLabel,
                'teacher_id' => $teacherId,
                'recorded_by' => auth()->id(),
                'highlights' => $validated['highlights'] ?? null,
                'teacher_narrative' => $validated['teacher_narrative'],
                'home_suggestion' => $validated['home_suggestion'] ?? null,
            ]
        );

        return redirect()->back()->with('success', 'Narasi perkembangan mingguan ananda berhasil disimpan dan tampil di portal wali murid.');
    }

    public function reply(Request $request, $id)
    {
        $validated = $request->validate([
            'teacher_reply' => 'required|string|max:1500',
        ]);

        $feedback = StudentWeeklyFeedback::findOrFail($id);
        $feedback->update([
            'teacher_reply' => $validated['teacher_reply'],
            'teacher_replied_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Balasan guru atas feedback wali murid berhasil dikirim.');
    }

    public function destroy($id)
    {
        $feedback = StudentWeeklyFeedback::findOrFail($id);
        $feedback->delete();

        return redirect()->back()->with('success', 'Catatan perkembangan mingguan berhasil dihapus.');
    }
}
