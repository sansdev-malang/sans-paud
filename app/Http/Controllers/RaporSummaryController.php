<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\HomeroomAssignment;
use App\Models\Semester;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RaporSummaryController extends Controller
{
    /**
     * Display the Data Rapor PAUD (Interactive & Synced with SAANS Rapor).
     */
    public function index(Request $request)
    {
        $currentUser = auth()->user();
        if (!$currentUser?->canAccessRapor()) {
            abort(403, 'Akses menu Data Rapor hanya untuk Administrator, Wali Kelas aktif, atau Koordinator Ekstrakurikuler.');
        }

        $academicYears = AcademicYear::orderBy('name', 'desc')->get();
        $activeAcademicYear = $academicYears->firstWhere('is_active', true) ?? $academicYears->first();

        $selectedYearId = $request->get('academic_year_id', $activeAcademicYear?->id);
        $selectedYear = $academicYears->firstWhere('id', $selectedYearId) ?? $activeAcademicYear;

        // Semesters (Diambil dinamis dari database Master Semester dengan fallback standar 4 semester)
        try {
            $dbSemesters = Semester::orderBy('order', 'asc')->get();
            if ($dbSemesters->isNotEmpty()) {
                $semesters = $dbSemesters->map(function ($s) {
                    return [
                        'id' => $s->id,
                        'code' => $s->code ?: $s->name,
                        'name' => $s->name,
                        'description' => $s->description,
                        'is_active' => (bool) $s->is_active,
                    ];
                });
            } else {
                throw new \Exception('No semesters in database');
            }
        } catch (\Throwable $e) {
            $semesters = collect([
                ['id' => 1, 'code' => 'PTS-1', 'name' => 'Tengah Semester Ganjil', 'description' => 'Penilaian Tengah Semester 1', 'is_active' => true],
                ['id' => 2, 'code' => 'PAS-1', 'name' => 'Semester Ganjil', 'description' => 'Akhir Semester 1', 'is_active' => false],
                ['id' => 3, 'code' => 'PTS-2', 'name' => 'Tengah Semester Genap', 'description' => 'Penilaian Tengah Semester 2', 'is_active' => false],
                ['id' => 4, 'code' => 'PAT-2', 'name' => 'Semester Genap', 'description' => 'Akhir Semester 2', 'is_active' => false],
            ]);
        }

        $activeSemester = $semesters->firstWhere('is_active', true) ?? $semesters->first();
        $selectedSemester = $request->get('semester');
        if (!$selectedSemester) {
            $selectedSemester = $activeSemester ? $activeSemester['code'] : 'PTS-1';
        }

        // Normalisasi format lama jika ada
        if ($selectedSemester === 'ganjil') $selectedSemester = 'PAS-1';
        if ($selectedSemester === 'genap') $selectedSemester = 'PAT-2';
        if ($selectedSemester === 'tengah_ganjil') $selectedSemester = 'PTS-1';
        if ($selectedSemester === 'tengah_genap') $selectedSemester = 'PTS-2';

        // Scoping Rombel / Classroom: Admin & Kepsek melihat semua rombel, Wali Kelas hanya melihat rombel binaannya
        $classroomQuery = Classroom::where('is_active', true)->orderBy('name');
        if ($selectedYear?->id) {
            $classroomQuery->where('academic_year_id', $selectedYear->id);
        }
        $isPureWaliKelas = !$currentUser->isAdmin() && $currentUser->isActiveHomeroomTeacher();

        if ($isPureWaliKelas && $currentUser->employee_id) {
            $assignedClassroomIds = HomeroomAssignment::where('employee_id', $currentUser->employee_id)
                ->where('academic_year_id', $selectedYear?->id)
                ->where('is_active', true)
                ->pluck('classroom_id');

            if ($assignedClassroomIds->isNotEmpty()) {
                $classroomQuery->whereIn('id', $assignedClassroomIds);
            }
        }

        $classrooms = $classroomQuery->get();
        $selectedClassroomId = $request->get('classroom_id', $classrooms->first()?->id);
        $selectedClassroom = $classrooms->firstWhere('id', $selectedClassroomId);

        $students = [];
        $raporUrl = \App\Models\Setting::get('rapor_url', env('SANS_RAPOR_URL', 'http://sans-rapor.test'));
        $ssoSecret = \App\Models\Setting::get('rapor_sso_secret', env('SSO_SECRET_KEY', 'sans_rapor_secret_sso_key_2026'));
        $raporDb = \App\Models\Setting::get('rapor_db_name', env('DB_RAPOR_DATABASE', 'sans-rapor'));

        $narratives = collect();
        $attendances = collect();

        if ($selectedClassroom && $selectedYear) {
            $students = $selectedClassroom->enrolledStudentsQuery($selectedYear->id)
                ->orderBy('full_name')
                ->get();

            // Fetch narratives and attendances from SAANS Rapor database safely
            try {
                $baseConfig = config('database.connections.sans_rapor') ?: config('database.connections.mysql');
                $baseConfig['database'] = $raporDb;
                config(['database.connections.sans_rapor' => $baseConfig]);
                DB::purge('sans_rapor');
                
                $studentIds = $students->pluck('id')->filter()->values()->toArray();

                $narratives = DB::connection('sans_rapor')
                    ->table('paud_narratives')
                    ->where('academic_year_id', $selectedYear->id)
                    ->where(function($q) use ($selectedClassroom, $studentIds) {
                        $q->where('classroom_id', $selectedClassroom->id);
                        if (!empty($studentIds)) {
                            $q->orWhereIn('student_id', $studentIds);
                        }
                    })
                    ->where(function($q) use ($selectedSemester) {
                        $q->where('semester', $selectedSemester);
                        if ($selectedSemester === 'PAS-1') $q->orWhere('semester', 'ganjil');
                        if ($selectedSemester === 'PAT-2') $q->orWhere('semester', 'genap');
                        if ($selectedSemester === 'PTS-1') $q->orWhere('semester', 'tengah_ganjil');
                        if ($selectedSemester === 'PTS-2') $q->orWhere('semester', 'tengah_genap');
                    })
                    ->get()
                    ->keyBy('student_id');

                $attendances = DB::connection('sans_rapor')
                    ->table('student_attendances')
                    ->where('unit', 'paud')
                    ->where('academic_year_id', $selectedYear->id)
                    ->where(function($q) use ($selectedClassroom, $studentIds) {
                        $q->where('classroom_id', $selectedClassroom->id);
                        if (!empty($studentIds)) {
                            $q->orWhereIn('student_id', $studentIds);
                        }
                    })
                    ->where(function($q) use ($selectedSemester) {
                        $q->where('semester', $selectedSemester);
                        if ($selectedSemester === 'PAS-1') $q->orWhere('semester', 'ganjil');
                        if ($selectedSemester === 'PAT-2') $q->orWhere('semester', 'genap');
                        if ($selectedSemester === 'PTS-1') $q->orWhere('semester', 'tengah_ganjil');
                        if ($selectedSemester === 'PTS-2') $q->orWhere('semester', 'tengah_genap');
                    })
                    ->get()
                    ->keyBy('student_id');
            } catch (\Throwable $e) {
                $narratives = collect();
                $attendances = collect();
            }
        }

        // Summary metrics & Status breakdown
        $stats = [
            'total_students' => count($students),
            'approved_count' => 0,
            'submitted_count' => 0,
            'revisi_count' => 0,
            'draft_count' => 0,
            'unfilled_count' => 0,
            'completed_count' => 0,
        ];

        // Ambil data konfirmasi rapor dari SAANS Parent (sinkronisasi status konfirmasi wali murid)
        $confirmationsByUnitId = collect();
        $confirmationsByNis = collect();
        if ($selectedClassroom && $selectedYear && count($students) > 0) {
            try {
                $reportKey = 'reguler';
                if (($selectedClassroom->jenjang_id ?? null) == 3 || strtoupper($selectedClassroom->sub_unit ?? '') === 'DAYCARE') {
                    $reportKey = 'daycare';
                } elseif (($selectedClassroom->jenjang_id ?? null) == 4 || strtoupper($selectedClassroom->sub_unit ?? '') === 'TPQ') {
                    $reportKey = 'tpq';
                }

                $semAliases = match ($selectedSemester) {
                    'PTS-1' => ['PTS-1', 'tengah_ganjil'],
                    'PAS-1' => ['PAS-1', 'ganjil'],
                    'PTS-2' => ['PTS-2', 'tengah_genap'],
                    'PAT-2' => ['PAT-2', 'genap'],
                    default => [$selectedSemester],
                };

                $rawConfirmations = DB::connection('sans_parent')
                    ->table('report_confirmations as rc')
                    ->join('students as s', 's.id', '=', 'rc.student_id')
                    ->where('s.unit', 'paud')
                    ->where('rc.academic_year', $selectedYear->name)
                    ->whereIn('rc.semester', $semAliases)
                    ->where('rc.report_key', $reportKey)
                    ->whereNotNull('rc.confirmed_at')
                    ->select('s.unit_student_id', 's.nis', 'rc.confirmed_at')
                    ->orderByDesc('rc.confirmed_at')
                    ->get();

                $confirmationsByUnitId = $rawConfirmations->filter(fn ($c) => ! empty($c->unit_student_id))->keyBy('unit_student_id');
                $confirmationsByNis = $rawConfirmations->filter(fn ($c) => ! empty($c->nis))->keyBy('nis');
            } catch (\Throwable $e) {
                $confirmationsByUnitId = collect();
                $confirmationsByNis = collect();
            }
        }

        $studentData = collect($students)->map(function ($student) use ($narratives, $attendances, $confirmationsByUnitId, $confirmationsByNis, $raporUrl, $selectedClassroom, $selectedYear, $selectedSemester, &$stats) {
            $narrative = $narratives->get($student->id);
            $attendance = $attendances->get($student->id);

            $elemNarratives = !empty($narrative?->element_narratives) 
                ? (is_string($narrative->element_narratives) ? json_decode($narrative->element_narratives, true) : (array) $narrative->element_narratives) 
                : [];

            $hasReligion = !empty($narrative?->element_religion) || !empty($elemNarratives['religion']) || !empty($elemNarratives['agama']);
            $hasIdentity = !empty($narrative?->element_identity) || !empty($elemNarratives['identity']) || !empty($elemNarratives['jati_diri']);
            $hasSteam = !empty($narrative?->element_literacy_steam) || !empty($elemNarratives['literacy_steam']) || !empty($elemNarratives['steam']);
            $hasNarrative = $hasReligion && $hasIdentity && $hasSteam;

            $hasGrowth = !empty($narrative?->growth_height) || !empty($narrative?->growth_weight) || !empty($narrative?->growth_head_circ);
            if ($hasNarrative) $stats['completed_count']++;

            // Status Rapor Calculation
            $status = 'belum_diisi';
            if ($narrative) {
                if (!empty($narrative->status)) {
                    $status = $narrative->status;
                } elseif ($hasNarrative || $hasGrowth) {
                    $status = 'draft';
                }
            }

            if ($status === 'approved') $stats['approved_count']++;
            elseif ($status === 'submitted') $stats['submitted_count']++;
            elseif ($status === 'revisi') $stats['revisi_count']++;
            elseif ($status === 'draft') $stats['draft_count']++;
            else $stats['unfilled_count']++;

            $relText = $narrative?->element_religion ?: ($elemNarratives['religion'] ?? ($elemNarratives['agama'] ?? null));
            $idText = $narrative?->element_identity ?: ($elemNarratives['identity'] ?? ($elemNarratives['jati_diri'] ?? null));
            $stText = $narrative?->element_literacy_steam ?: ($elemNarratives['literacy_steam'] ?? ($elemNarratives['steam'] ?? null));

            $printUrl = "{$raporUrl}/reports/print/{$student->id}?classroom_id={$selectedClassroom?->id}&semester={$selectedSemester}&academic_year_id={$selectedYear?->id}";
            $editUrl = "{$raporUrl}/paud?student_id={$student->id}&classroom_id={$selectedClassroom?->id}&semester={$selectedSemester}";

            $confirmation = $confirmationsByUnitId->get($student->id)
                ?? (! empty($student->nis) ? $confirmationsByNis->get($student->nis) : null);
            $isConfirmed = ($status === 'approved') && ($confirmation !== null);
            $confirmedAtFormatted = ($isConfirmed && ! empty($confirmation->confirmed_at))
                ? \Carbon\Carbon::parse($confirmation->confirmed_at)->translatedFormat('d M Y, H:i') . ' WIB'
                : null;

            return (object) [
                'id' => $student->id,
                'nis' => $student->nis ?? '-',
                'nisn' => $student->nisn ?? null,
                'full_name' => $student->full_name,
                'gender' => $student->gender ?? 'L',
                'status' => $status,
                'is_confirmed' => $isConfirmed,
                'confirmed_at' => $confirmedAtFormatted,
                'review_notes' => $narrative?->review_notes ?? null,
                'has_narrative' => $hasNarrative,
                'has_growth' => $hasGrowth,
                'element_religion' => $relText,
                'element_identity' => $idText,
                'element_literacy_steam' => $stText,
                'height' => $narrative?->growth_height,
                'weight' => $narrative?->growth_weight,
                'head_circ' => $narrative?->growth_head_circ,
                'health_notes' => $narrative?->health_notes,
                'teacher_reflection' => $narrative?->teacher_reflection,
                'sick' => $attendance?->sick ?? 0,
                'permission' => $attendance?->permission ?? 0,
                'unexcused' => $attendance?->unexcused ?? 0,
                'print_url' => $printUrl,
                'edit_url' => $editUrl,
                'student' => $student,
                'narrative' => $narrative,
            ];
        });

        // SSO Link to Edit in SAANS Rapor
        $curUser = auth()->user();
        $ssoRole = $curUser?->role;
        if ($curUser?->hasRole('super_admin')) {
            $ssoRole = 'super_admin';
        } elseif ($curUser?->hasRole('kepala_sekolah')) {
            $ssoRole = 'kepala_sekolah';
        } elseif ($curUser?->isActiveHomeroomTeacher()) {
            $ssoRole = 'wali_kelas';
        }
        $ssoPayload = base64_encode(json_encode([
            'id' => $curUser?->id,
            'name' => $curUser?->name,
            'email' => $curUser?->email,
            'employee_id' => $curUser?->employee_id,
            'role' => $ssoRole ?? 'guru',
            'unit' => 'paud',
            'timestamp' => time(),
        ]));
        $ssoSig = hash_hmac('sha256', $ssoPayload, $ssoSecret);
        $ssoLaunchUrl = "{$raporUrl}/sso/login?data=" . urlencode($ssoPayload) . "&signature=" . urlencode($ssoSig);

        $exportLegerUrl = "{$raporUrl}/reports/export-leger?classroom_id={$selectedClassroomId}&semester={$selectedSemester}&academic_year_id={$selectedYear?->id}";
        $printClassroomUrl = "{$raporUrl}/reports/print-classroom/{$selectedClassroomId}?semester={$selectedSemester}&academic_year_id={$selectedYear?->id}";

        return mobile_view('admin.reports.rapor_summary', [
            'academicYears' => $academicYears,
            'activeAcademicYear' => $activeAcademicYear,
            'selectedYearId' => $selectedYearId,
            'selectedYear' => $selectedYear,
            'semesters' => $semesters,
            'selectedSemester' => $selectedSemester,
            'classrooms' => $classrooms,
            'selectedClassroomId' => $selectedClassroomId,
            'selectedClassroom' => $selectedClassroom,
            'studentData' => $studentData,
            'stats' => $stats,
            'ssoLaunchUrl' => $ssoLaunchUrl,
            'exportLegerUrl' => $exportLegerUrl,
            'printClassroomUrl' => $printClassroomUrl,
            'raporUrl' => $raporUrl,
        ]);
    }
}
