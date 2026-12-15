@php
    $user = auth()->user();
    $isAdmin = $user && $user->isAdmin();
    $isSuperAdmin = $user && ($user->hasRole('super_admin') || $user->role === 'superadmin');
    $isExecutive = $user && $user->isExecutive();
    $empId = $user?->employee_id;
    $showPicketMenu = $isAdmin || ($empId && \Illuminate\Support\Facades\Cache::remember('user_has_picket_' . $empId, 300, function() use ($empId) {
        return \App\Models\PicketSchedule::where('employee_id', $empId)->exists();
    }));
    $canAccessRapor = $user?->canAccessRapor();
    $isTeacher = $user?->isTeacher() ?? false;
    $isHomeroom = $user?->isActiveHomeroomTeacher() ?? false;
    $isExtraCoordinator = $user?->isExtraCoordinator() ?? false;

    $groups = [];

    if ($isAdmin) {
        $groups['Akademik & Rapor'] = array_values(array_filter([
            ['route' => 'classroom-journals.index', 'icon' => 'book-open-text', 'label' => 'Jurnal Kelas', 'color' => 'bg-[#009846]/12 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400'],
            ['route' => 'weekly-feedbacks.index', 'icon' => 'message-square-heart', 'label' => 'Feedback', 'color' => 'bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400'],
            ['route' => 'student-ddtk.index', 'icon' => 'heart-pulse', 'label' => 'DDTK', 'color' => 'bg-teal-50 dark:bg-teal-950/50 text-teal-600 dark:text-teal-400'],
            ['route' => 'rekap-rapor.index', 'icon' => 'file-spreadsheet', 'label' => 'Data Rapor', 'color' => 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400'],
            ['route' => 'rekap-rapor-ekstra.index', 'icon' => 'sparkles', 'label' => 'Rapor Ekstra', 'color' => 'bg-purple-50 dark:bg-purple-950/50 text-purple-600 dark:text-purple-400'],
            $canAccessRapor ? ['route' => 'report-cards.index', 'icon' => 'award', 'label' => 'E-Rapor SSO', 'color' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400', 'external' => true] : null,
            ['route' => 'promotions.index', 'icon' => 'trending-up', 'label' => 'Kenaikan', 'color' => 'bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400'],
            ['route' => 'academic-summary.index', 'icon' => 'bar-chart-3', 'label' => 'Rekap Rombel', 'color' => 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-400'],
        ]));

        $groups['Manajemen Murid'] = [
            ['route' => 'spmb.candidates.index', 'icon' => 'user-plus', 'label' => 'SPMB', 'color' => 'bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400'],
            ['route' => 'students.index', 'icon' => 'baby', 'label' => 'Data Murid', 'color' => 'bg-[#009846]/12 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400'],
            ['route' => 'student-attendances.index', 'icon' => 'user-check', 'label' => 'Absen Murid', 'color' => 'bg-teal-50 dark:bg-teal-950/50 text-teal-600 dark:text-teal-400'],
            ['route' => 'student-permits.index', 'icon' => 'file-clock', 'label' => 'Izin Murid', 'color' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400'],
            ['route' => 'digital-pickups.index', 'icon' => 'car', 'label' => 'Pickup', 'color' => 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400'],
            ['route' => 'parent-announcements.index', 'icon' => 'megaphone', 'label' => 'Info Wali', 'color' => 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400'],
            ['route' => 'alumni.index', 'icon' => 'graduation-cap', 'label' => 'Alumni', 'color' => 'bg-purple-50 dark:bg-purple-950/50 text-purple-600 dark:text-purple-400'],
            ['route' => 'student-archives.index', 'icon' => 'folder-archive', 'label' => 'Arsip Murid', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
        ];

        $groups['Guru & Master'] = array_values(array_filter([
            ['route' => 'homeroom-assignments.index', 'icon' => 'user-cog', 'label' => 'Wali Kelas', 'color' => 'bg-[#009846]/12 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400'],
            ['route' => 'teachers.index', 'icon' => 'graduation-cap', 'label' => 'Data Guru', 'color' => 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400'],
            ['route' => 'teacher-documents.index', 'icon' => 'files', 'label' => 'Berkas Guru', 'color' => 'bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400'],
            ['route' => 'picket-schedules.admin', 'icon' => 'zap', 'label' => 'Kelola Piket', 'color' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400'],
            !$isExecutive ? ['route' => 'academic-years.index', 'icon' => 'calendar-range', 'label' => 'Tahun Ajar', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'] : null,
            ['route' => 'jenjangs.index', 'icon' => 'layers', 'label' => 'Jenjang', 'color' => 'bg-teal-50 dark:bg-teal-950/50 text-teal-600 dark:text-teal-400'],
            !$isExecutive ? ['route' => 'class-levels.index', 'icon' => 'list-ordered', 'label' => 'Tingkat', 'color' => 'bg-cyan-50 dark:bg-cyan-950/50 text-cyan-600 dark:text-cyan-400'] : null,
            ['route' => 'classrooms.index', 'icon' => 'layout-grid', 'label' => 'Kelompok', 'color' => 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-400'],
        ]));

        $groups['Kepegawaian & Layanan'] = array_values(array_filter([
            ['route' => 'employees.index', 'icon' => 'users', 'label' => 'Pegawai', 'color' => 'bg-[#009846]/12 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400'],
            ['route' => 'employees.documents.index', 'icon' => 'folder-open', 'label' => 'Dokumen', 'color' => 'bg-purple-50 dark:bg-purple-950/50 text-purple-600 dark:text-purple-400'],
            ['route' => 'attendances.index', 'icon' => 'scan-face', 'label' => 'Kehadiran', 'color' => 'bg-teal-50 dark:bg-teal-950/50 text-teal-600 dark:text-teal-400'],
            ['route' => 'leaves.index', 'icon' => 'clipboard-check', 'label' => 'Izin & Cuti', 'color' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400'],
            ['route' => 'payslips.index', 'icon' => 'wallet', 'label' => 'Slip Gaji', 'color' => 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400'],
            ['route' => 'bonus-reports.index', 'icon' => 'award', 'label' => 'Uang Hadir', 'color' => 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-400'],
            ['route' => 'attendance-percentage-reports.index', 'icon' => 'pie-chart', 'label' => 'Persentase', 'color' => 'bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400'],
            ['route' => 'guest-books.index', 'icon' => 'book-user', 'label' => 'Buku Tamu', 'color' => 'bg-purple-50 dark:bg-purple-950/50 text-purple-600 dark:text-purple-400'],
            ['route' => 'announcements.index', 'icon' => 'megaphone', 'label' => 'Pengumuman', 'color' => 'bg-orange-50 dark:bg-orange-950/50 text-orange-600 dark:text-orange-400'],
            !$isExecutive ? ['route' => 'employee-types.index', 'icon' => 'briefcase', 'label' => 'Tipe Pegawai', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'] : null,
            !$isExecutive ? ['route' => 'leave-types.index', 'icon' => 'tags', 'label' => 'Tipe Izin', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'] : null,
        ]));
    } elseif ($user && ($isTeacher || $isHomeroom || $isExtraCoordinator)) {
        $groups['Pembelajaran & Kelas'] = array_values(array_filter([
            ['route' => 'students.index', 'icon' => 'baby', 'label' => 'Data Murid', 'color' => 'bg-[#009846]/12 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400'],
            ['route' => 'student-attendances.index', 'icon' => 'user-check', 'label' => 'Absen Murid', 'color' => 'bg-teal-50 dark:bg-teal-950/50 text-teal-600 dark:text-teal-400'],
            ['route' => 'student-permits.index', 'icon' => 'file-clock', 'label' => 'Izin Murid', 'color' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400'],
            ['route' => 'digital-pickups.index', 'icon' => 'car', 'label' => 'Pickup', 'color' => 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400'],
            ['route' => 'classroom-journals.index', 'icon' => 'book-open-text', 'label' => 'Jurnal', 'color' => 'bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400'],
            ['route' => 'weekly-feedbacks.index', 'icon' => 'message-square-heart', 'label' => 'Feedback', 'color' => 'bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400'],
            ['route' => 'student-ddtk.index', 'icon' => 'heart-pulse', 'label' => 'DDTK', 'color' => 'bg-purple-50 dark:bg-purple-950/50 text-purple-600 dark:text-purple-400'],
            $isHomeroom ? ['route' => 'rekap-rapor.index', 'icon' => 'file-spreadsheet', 'label' => 'Data Rapor', 'color' => 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400'] : null,
            ($isHomeroom || $isExtraCoordinator) ? ['route' => 'rekap-rapor-ekstra.index', 'icon' => 'sparkles', 'label' => 'Ekstra', 'color' => 'bg-purple-50 dark:bg-purple-950/50 text-purple-600 dark:text-purple-400'] : null,
            $canAccessRapor ? ['route' => 'report-cards.index', 'icon' => 'award', 'label' => 'E-Rapor SSO', 'color' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400', 'external' => true] : null,
            $isHomeroom ? ['route' => 'promotions.index', 'icon' => 'trending-up', 'label' => 'Kenaikan', 'color' => 'bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400'] : null,
            ['route' => 'teacher-documents.index', 'icon' => 'files', 'label' => 'Berkas Guru', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
        ]));
    }

    if ($empId || !$isAdmin) {
        $groups['Akses Pribadi Saya'] = array_values(array_filter([
            !$isAdmin ? ['route' => 'attendances.index', 'icon' => 'scan-face', 'label' => 'Presensi', 'color' => 'bg-[#009846]/12 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400'] : null,
            $empId ? ['route' => 'my-leaves.index', 'icon' => 'calendar-plus', 'label' => 'Izin Saya', 'color' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400'] : null,
            !$isAdmin ? ['route' => 'payslips.index', 'icon' => 'wallet', 'label' => 'Slip Gaji', 'color' => 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400'] : null,
            $showPicketMenu ? ['route' => 'picket-schedules.index', 'icon' => 'zap', 'label' => 'Piket Saya', 'color' => 'bg-teal-50 dark:bg-teal-950/50 text-teal-600 dark:text-teal-400'] : null,
            !$isAdmin ? ['route' => 'announcements.index', 'icon' => 'megaphone', 'label' => 'Pengumuman', 'color' => 'bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400'] : null,
            $empId ? ['route' => 'my-documents.index', 'icon' => 'folder-open', 'label' => 'Dokumen Pegawai', 'color' => 'bg-purple-50 dark:bg-purple-950/50 text-purple-600 dark:text-purple-400'] : null,
        ]));
    }

    if ($isSuperAdmin) {
        $groups['Pengaturan Sistem'] = [
            ['route' => 'users.index', 'icon' => 'user-cog', 'label' => 'Users', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
            ['route' => 'settings', 'icon' => 'settings', 'label' => 'Setting App', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
            ['route' => 'zkteco-devices.index', 'icon' => 'cpu', 'label' => 'Mesin Absen', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
            ['route' => 'online-users.index', 'icon' => 'activity', 'label' => 'User Online', 'color' => 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400'],
            ['route' => 'system-logs.index', 'icon' => 'terminal', 'label' => 'Log Sistem', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
        ];
    }
@endphp

@php
    $isCollapsible = !empty($collapsible);
@endphp

<div class="space-y-3">
    @foreach($groups as $groupTitle => $items)
        @if(!empty($items))
            @php
                $hasMore = $isCollapsible && count($items) > 4;
            @endphp
            <section @if($hasMore) x-data="{ expanded: false }" @endif
                     class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400 dark:text-zinc-400">{{ $groupTitle }}</h3>
                    @if($hasMore)
                        <button type="button"
                                @click="expanded = !expanded"
                                :aria-expanded="expanded.toString()"
                                class="inline-flex items-center gap-1 text-[11px] font-extrabold text-[#009846] dark:text-emerald-400 active:opacity-75 shrink-0">
                            <span x-text="expanded ? 'Tutup' : 'Lihat Semua'">Lihat Semua</span>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 transition-transform duration-200" :class="expanded ? 'rotate-180' : ''"></i>
                        </button>
                    @endif
                </div>
                <div class="grid grid-cols-4 gap-y-4 gap-x-2 text-center">
                    @foreach($items as $item)
                        <a href="{{ route($item['route'], $item['params'] ?? []) }}"
                           @if(!empty($item['external'])) target="_blank" @endif
                           @if($hasMore && $loop->index >= 4) x-show="expanded" x-cloak @endif
                           class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                            <span class="w-11 h-11 rounded-2xl flex items-center justify-center {{ $item['color'] }}">
                                <i data-lucide="{{ $item['icon'] }}" class="w-5 h-5"></i>
                            </span>
                            <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach
</div>
