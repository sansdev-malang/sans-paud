<x-mobile-layout title="Statistik Rombel & Murid" subtitle="Kapasitas, Rasio & Sebaran Usia" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-4" data-ajax-scope x-data="{ selectedRoster: null }">

        {{-- Filters & Export --}}
        <div class="space-y-2.5">
            <form method="GET" action="{{ route('student-reports.index') }}">
                <select name="academic_year_id" onchange="this.form.submit()"
                    class="w-full h-11 px-3.5 text-xs font-bold bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl text-slate-800 dark:text-slate-100">
                    @foreach($academicYears as $year)
                        <option value="{{ $year->id }}" {{ $selectedYearId == $year->id ? 'selected' : '' }}>
                            T.A. {{ $year->name }} {{ $year->is_active ? '★' : '' }}
                        </option>
                    @endforeach
                </select>
            </form>
            <div data-ajax-sync="actions" class="grid grid-cols-2 gap-2.5">
                <a href="{{ route('student-reports.print', ['academic_year_id' => $selectedYearId]) }}" target="_blank"
                    class="h-10 px-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-700 dark:text-slate-200 text-xs font-extrabold inline-flex items-center justify-center gap-1.5 shadow-2xs active:scale-[0.99] transition">
                    <i data-lucide="printer" class="w-4 h-4 text-[#009846]"></i>
                    <span>Cetak PDF</span>
                </a>
                <a href="{{ route('student-reports.export.excel', ['academic_year_id' => $selectedYearId]) }}"
                    class="h-10 px-3.5 rounded-2xl bg-[#009846] text-white text-xs font-extrabold inline-flex items-center justify-center gap-1.5 shadow-sm active:scale-[0.99] transition">
                    <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                    <span>Export Excel</span>
                </a>
            </div>
        </div>

        <div data-ajax-results class="space-y-3.5">
        {{-- KPI Summary --}}
        <div class="grid grid-cols-2 gap-2.5">
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs">
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Murid Aktif</p>
                <p class="text-2xl font-extrabold font-mono text-slate-900 dark:text-slate-100 mt-1">{{ number_format($stats['total_active']) }}</p>
                <p class="text-[11px] text-slate-500 mt-0.5">L: {{ $stats['male'] }} &bull; P: {{ $stats['female'] }}</p>
            </div>
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs">
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Keterisian Kuota</p>
                <p class="text-2xl font-extrabold font-mono text-[#009846] dark:text-emerald-400 mt-1">{{ $stats['occupancy_pct'] }}%</p>
                <p class="text-[11px] text-slate-500 mt-0.5">{{ $stats['total_active'] }} / {{ $stats['total_capacity'] }} kursi</p>
            </div>
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs">
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Rombel</p>
                <p class="text-xl font-extrabold font-mono text-slate-900 dark:text-slate-100 mt-1">{{ $stats['total_classrooms'] }}</p>
                <p class="text-[11px] text-slate-500 mt-0.5">PG: {{ count($groupedBySubUnit['PG'] ?? []) }} &bull; TK: {{ count($groupedBySubUnit['TK'] ?? []) }}</p>
            </div>
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs">
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Layanan Khusus</p>
                <p class="text-xl font-extrabold font-mono text-amber-600 dark:text-amber-400 mt-1">{{ $stats['daycare'] }} DC</p>
                <p class="text-[11px] text-slate-500 mt-0.5">TPQ: {{ $stats['tpq'] }} santri</p>
            </div>
        </div>

        {{-- Classroom Cards --}}
        <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl overflow-hidden shadow-2xs">
            <div class="px-3.5 py-2.5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                <h3 class="text-xs font-bold text-slate-800 dark:text-slate-100">Rombongan Belajar</h3>
                <span class="text-[11px] font-mono text-slate-400">{{ count($classroomStats) }} Kelompok</span>
            </div>
            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($classroomStats as $item)
                    <div class="p-3.5 space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-50 dark:bg-emerald-950/60 text-[#009846] dark:text-emerald-400">{{ $item['sub_unit'] }}</span>
                                    <span class="text-xs font-bold text-slate-900 dark:text-slate-100 truncate">{{ $item['name'] }}</span>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-0.5 truncate">{{ $item['class_level_name'] }} &bull; Wali: {{ $item['teacher_name'] }}</p>
                            </div>
                            <button type="button" @click="selectedRoster = @js($item)"
                                class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-200 shrink-0 cursor-pointer">
                                Roster ({{ $item['total_count'] }})
                            </button>
                        </div>

                        <div class="flex items-center gap-2">
                            <div class="flex-1 bg-slate-100 dark:bg-slate-800 h-1.5 rounded-full overflow-hidden">
                                <div class="h-full rounded-full {{ $item['occupancy_rate'] >= 100 ? 'bg-rose-500' : ($item['occupancy_rate'] >= 80 ? 'bg-amber-500' : 'bg-[#009846]') }}"
                                    style="width: {{ min(100, $item['occupancy_rate']) }}%"></div>
                            </div>
                            <span class="text-[10px] font-mono text-slate-500 shrink-0">
                                L:{{ $item['male_count'] }} P:{{ $item['female_count'] }} &bull; Sisa {{ $item['remaining_capacity'] }} ({{ $item['occupancy_rate'] }}%)
                            </span>
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-slate-400">Belum ada data kelompok belajar.</div>
                @endforelse
            </div>
        </div>

        {{-- Age Distribution --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3.5 space-y-2.5 shadow-xs">
            <h3 class="text-xs font-bold text-slate-800 dark:text-slate-100">Distribusi Usia Murid</h3>
            @forelse($ageDistribution as $ageLabel => $ageData)
                @php $agePct = $stats['total_active'] > 0 ? round(($ageData['total'] / $stats['total_active']) * 100, 1) : 0; @endphp
                <div class="space-y-1">
                    <div class="flex items-center justify-between text-[11px]">
                        <span class="font-semibold text-slate-700 dark:text-slate-200">{{ $ageLabel }}</span>
                        <span class="font-mono text-slate-500">L:{{ $ageData['male'] }} P:{{ $ageData['female'] }} &bull; <strong class="text-slate-900 dark:text-white">{{ $ageData['total'] }}</strong> ({{ $agePct }}%)</span>
                    </div>
                    <div class="h-1.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                        <div class="h-full rounded-full bg-[#009846]" style="width: {{ $agePct }}%"></div>
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-400 text-center py-3">Tidak ada data tanggal lahir murid.</p>
            @endforelse
        </div>
        </div>

        {{-- Roster Bottom Sheet --}}
        <div x-show="selectedRoster" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-end justify-center">
            <div @click.outside="selectedRoster = null" class="bg-white dark:bg-slate-900 w-full max-w-lg rounded-t-3xl max-h-[82vh] flex flex-col overflow-hidden">
                <div class="p-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100" x-text="selectedRoster?.name"></h3>
                        <p class="text-[11px] text-slate-500" x-text="'Wali: ' + (selectedRoster?.teacher_name || '-') + ' • ' + (selectedRoster?.total_count || 0) + ' Murid'"></p>
                    </div>
                    <button type="button" @click="selectedRoster = null" class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
                <div class="p-4 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
                    <template x-for="(s, idx) in (selectedRoster?.students || [])" :key="s.id">
                        <div class="py-2.5 flex items-center justify-between gap-2 text-xs">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 dark:text-slate-100 truncate" x-text="(idx + 1) + '. ' + s.full_name"></p>
                                <p class="text-[10px] text-slate-400 font-mono" x-text="'NIS: ' + s.nis + (s.nickname ? ' • ' + s.nickname : '')"></p>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold shrink-0"
                                :class="(s.gender === 'L' || s.gender === 'Male') ? 'bg-blue-50 text-blue-700' : 'bg-rose-50 text-rose-700'"
                                x-text="(s.gender === 'L' || s.gender === 'Male') ? 'L' : 'P'"></span>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</x-mobile-layout>
