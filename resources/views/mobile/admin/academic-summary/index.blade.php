<x-mobile-layout title="Rekapitulasi Rombel" subtitle="Distribusi Murid & Formasi Guru" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-4" data-ajax-scope x-data="{ activeTab: 'rekap', jenjangId: {{ (int) ($selectedJenjangId ?: 0) }}, detailLevel: null }">

        {{-- Year Filter & Export Actions --}}
        <div class="space-y-2">
            <form action="{{ route('academic-summary.index') }}" method="GET">
                <input type="hidden" name="jenjang_id" :value="jenjangId">
                <select name="academic_year_id" onchange="this.form.submit()"
                    class="w-full h-11 px-3.5 text-xs font-bold rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-800 dark:text-slate-100">
                    @foreach($academicYears as $ay)
                        <option value="{{ $ay->id }}" {{ $selectedYearId == $ay->id ? 'selected' : '' }}>
                            TA {{ $ay->name }} {{ $ay->is_active ? '(Aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
            </form>
            <div data-ajax-sync="actions" class="grid grid-cols-2 gap-2">
                <a href="{{ route('academic-summary.print', ['academic_year_id' => $selectedYearId, 'jenjang_id' => $selectedJenjangId]) }}" target="_blank"
                    class="h-10 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-700 dark:text-slate-200 text-xs font-bold inline-flex items-center justify-center gap-1.5 shadow-2xs active:scale-95 transition">
                    <i data-lucide="printer" class="w-4 h-4 text-[#009846]"></i>
                    <span>Cetak PDF</span>
                </a>
                <a href="{{ route('academic-summary.export.excel', ['academic_year_id' => $selectedYearId, 'jenjang_id' => $selectedJenjangId]) }}"
                    class="h-10 px-3 rounded-2xl bg-[#009846] text-white text-xs font-bold inline-flex items-center justify-center gap-1.5 shadow-sm active:scale-95 transition">
                    <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                    <span>Export Excel</span>
                </a>
            </div>
        </div>

        {{-- Hero Summary --}}
        <div data-ajax-sync="hero" class="bg-gradient-to-br from-[#009846] to-[#007a38] rounded-3xl p-4 text-white shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] uppercase tracking-wider text-emerald-100 font-semibold">Total Peserta Didik</p>
                    <div class="flex items-baseline gap-2 mt-0.5">
                        <span class="text-2xl font-extrabold font-mono">{{ $grandTotalStudents }}</span>
                        <span class="text-xs text-emerald-100">Murid &bull; {{ $grandTotalClassrooms }} Kelompok</span>
                    </div>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-white/15 text-[11px] font-bold">
                    TA {{ $selectedYear ? $selectedYear->name : '-' }}
                </span>
            </div>
            <div class="grid grid-cols-3 gap-2 mt-3 pt-3 border-t border-white/15 text-center">
                <div class="bg-white/10 rounded-xl py-1.5 px-2">
                    <div class="text-[10px] text-emerald-100">Putra (L)</div>
                    <div class="text-sm font-bold font-mono">{{ $grandTotalMale }} <span class="text-[10px] font-normal">({{ $malePercent }}%)</span></div>
                </div>
                <div class="bg-white/10 rounded-xl py-1.5 px-2">
                    <div class="text-[10px] text-emerald-100">Putri (P)</div>
                    <div class="text-sm font-bold font-mono">{{ $grandTotalFemale }} <span class="text-[10px] font-normal">({{ $femalePercent }}%)</span></div>
                </div>
                <div class="bg-white/10 rounded-xl py-1.5 px-2">
                    <div class="text-[10px] text-emerald-100">PDBK</div>
                    <div class="text-sm font-bold font-mono">{{ $grandTotalPdbk }} <span class="text-[10px] font-normal">({{ $pdbkPercent }}%)</span></div>
                </div>
            </div>
        </div>

        {{-- Unassigned Alert --}}
        <div data-ajax-sync="unassigned-alert">
        @if(!empty($unassignedStudents) && $unassignedTotal > 0)
            <div class="p-3 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 flex items-start gap-2.5">
                <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5"></i>
                <div class="text-xs text-amber-900 dark:text-amber-200">
                    <p class="font-bold">{{ $unassignedTotal }} Murid Aktif Belum Punya Kelompok</p>
                    <p class="text-[11px] text-amber-700 dark:text-amber-300 mt-0.5">Menunggu penempatan rombel ({{ $unassignedMale }} L / {{ $unassignedFemale }} P).</p>
                </div>
            </div>
        @endif
        </div>

        {{-- Mode Tabs --}}
        <div class="grid grid-cols-2 gap-1.5 bg-slate-100 dark:bg-slate-900 p-1 rounded-xl border border-slate-200 dark:border-slate-800">
            <button type="button" @click="activeTab = 'rekap'"
                :class="activeTab === 'rekap' ? 'bg-white dark:bg-slate-800 text-[#009846] dark:text-emerald-400 shadow-xs font-bold' : 'text-slate-500 font-medium'"
                class="py-2 rounded-lg text-xs transition-all cursor-pointer">
                Distribusi Murid
            </button>
            <button type="button" @click="activeTab = 'guru'"
                :class="activeTab === 'guru' ? 'bg-white dark:bg-slate-800 text-[#009846] dark:text-emerald-400 shadow-xs font-bold' : 'text-slate-500 font-medium'"
                class="py-2 rounded-lg text-xs transition-all cursor-pointer">
                Formasi Guru
            </button>
        </div>

        {{-- Jenjang Filter Chips --}}
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 no-scrollbar">
            <button type="button" @click="jenjangId = 0"
                :class="jenjangId == 0 ? 'bg-[#009846] text-white' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800'"
                class="px-3 py-1.5 rounded-full text-xs font-semibold shrink-0 cursor-pointer">
                Semua Jenjang
            </button>
            @foreach($jenjangs as $j)
                <button type="button" @click="jenjangId = {{ $j->id }}"
                    :class="jenjangId == {{ $j->id }} ? 'bg-[#009846] text-white' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800'"
                    class="px-3 py-1.5 rounded-full text-xs font-semibold shrink-0 cursor-pointer">
                    {{ $j->name }}
                </button>
            @endforeach
        </div>

        {{-- Level & Classroom Cards --}}
        <div data-ajax-results class="space-y-3">
        <div class="space-y-3">
            @forelse($levelReports as $lvl)
                <div x-show="jenjangId == 0 || jenjangId == {{ $lvl['level']->jenjang_id ?: 0 }}"
                    class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl overflow-hidden shadow-xs">
                    <div class="px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800/60 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-[#009846]"></span>
                                <h3 class="text-xs font-bold text-slate-900 dark:text-slate-100 uppercase truncate">{{ $lvl['level']->name }}</h3>
                                <span class="text-[10px] text-slate-400">({{ $lvl['level']->jenjang?->name ?? 'PAUD' }})</span>
                            </div>
                            <div x-show="activeTab === 'guru'" class="text-[10px] text-slate-500 mt-0.5 truncate">
                                Koordinator: <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $lvl['coordinator'] ?? '-' }}</span>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-[#009846] dark:text-emerald-400 text-[11px] font-bold font-mono shrink-0">
                            {{ $lvl['subtotal_students'] }} Murid
                        </span>
                    </div>

                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($lvl['classrooms'] as $cr)
                            <div class="p-3.5 space-y-2">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-slate-900 dark:text-slate-100">{{ $cr['name'] }}</p>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                            Wali Kelas: <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $cr['homeroom_teacher'] ?: '-' }}</span>
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-1 shrink-0 font-mono text-[11px]">
                                        <span class="px-1.5 py-0.5 rounded bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 font-bold">L:{{ $cr['male'] }}</span>
                                        <span class="px-1.5 py-0.5 rounded bg-pink-50 dark:bg-pink-950/40 text-pink-700 dark:text-pink-300 font-bold">P:{{ $cr['female'] }}</span>
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-900 dark:text-slate-100 font-bold">{{ $cr['total'] }}</span>
                                        @if(($cr['pdbk'] ?? 0) > 0)
                                            <span class="px-1.5 py-0.5 rounded bg-purple-50 dark:bg-purple-950/40 text-purple-700 dark:text-purple-300 font-bold">PDBK:{{ $cr['pdbk'] }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div x-show="activeTab === 'guru'" class="pt-2 border-t border-slate-100 dark:border-slate-800/70 grid grid-cols-1 gap-1 text-[11px] text-slate-600 dark:text-slate-300">
                                    @if(!empty($cr['class_teacher']) && $cr['class_teacher'] !== '-')
                                        <div><span class="text-slate-400">Guru Kelas:</span> <span class="font-medium">{{ $cr['class_teacher'] }}</span></div>
                                    @endif
                                    @if(!empty($cr['gpk_teachers']))
                                        <div><span class="text-slate-400">GPK:</span> <span class="font-medium">{{ implode(', ', $cr['gpk_teachers']) }}</span></div>
                                    @endif
                                    @if(!empty($cr['gpq']) && $cr['gpq'] !== '-')
                                        <div><span class="text-slate-400">GPQ:</span> <span class="font-medium">{{ $cr['gpq'] }}</span></div>
                                    @endif
                                    @if(!empty($cr['mapel_teachers']))
                                        <div class="flex flex-wrap gap-1 pt-0.5">
                                            @foreach($cr['mapel_teachers'] as $gm)
                                                <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-[10px]">
                                                    <strong>{{ $gm['subject_code'] ?? $gm['subject'] }}:</strong> {{ $gm['teacher'] }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="p-4 text-center text-xs text-slate-400 italic">Belum ada kelompok belajar aktif.</div>
                        @endforelse
                    </div>

                    @if(count($lvl['classrooms']) > 0)
                        <div class="px-3.5 py-2 bg-slate-50/70 dark:bg-slate-950/40 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-[11px] text-slate-500">
                            <span>{{ count($lvl['classrooms']) }} Kelompok</span>
                            <span class="font-mono font-semibold">L: {{ $lvl['subtotal_male'] }} &bull; P: {{ $lvl['subtotal_female'] }} &bull; PDBK: {{ $lvl['subtotal_pdbk'] }}</span>
                        </div>
                    @endif
                </div>
            @empty
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-8 text-center text-xs text-slate-400">
                    Belum ada data rekapitulasi rombel.
                </div>
            @endforelse
        </div>

        {{-- Unassigned Students List --}}
        @if(!empty($unassignedStudents) && $unassignedTotal > 0)
            <div class="bg-white dark:bg-slate-900 border border-amber-200 dark:border-amber-800/70 rounded-2xl overflow-hidden">
                <div class="px-3.5 py-2.5 bg-amber-50 dark:bg-amber-950/40 border-b border-amber-200 dark:border-amber-800/70 flex items-center justify-between">
                    <span class="text-xs font-bold text-amber-900 dark:text-amber-200">Murid Belum Masuk Kelompok</span>
                    <span class="text-[11px] font-bold font-mono text-amber-700 dark:text-amber-300">{{ $unassignedTotal }} Anak</span>
                </div>
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($unassignedStudents as $us)
                        <div class="px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs">
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $us->full_name }}</p>
                                <p class="text-[10px] text-slate-400 font-mono">NIS: {{ $us->nis }}</p>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $us->gender === 'L' ? 'bg-blue-50 text-blue-700' : 'bg-pink-50 text-pink-700' }}">
                                {{ $us->gender }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
        </div>
    </div>
</x-mobile-layout>
