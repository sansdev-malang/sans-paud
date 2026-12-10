<x-mobile-layout title="Rekap Rapor PAUD" subtitle="Monitoring Status & Cetak PDF" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-4" data-ajax-scope x-data="{
        statusFilter: 'ALL',
        q: '',
        previewUrl: null,
        previewName: '',
        matches(s) {
            if (this.statusFilter !== 'ALL' && s.status !== this.statusFilter) return false;
            if (this.q.trim() !== '') {
                const needle = this.q.toLowerCase();
                if (!((s.full_name || '').toLowerCase().includes(needle) || (s.nis || '').toLowerCase().includes(needle))) return false;
            }
            return true;
        }
    }">

        {{-- Filters --}}
        <form id="mRaporFilterForm" method="GET" action="{{ route('rekap-rapor.index') }}" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3 space-y-2.5 shadow-xs">
            <input type="hidden" name="semester" id="mHiddenSemesterInput" value="{{ $selectedSemester }}">
            <div class="grid grid-cols-2 gap-2">
                <select name="academic_year_id" onchange="this.form.submit()"
                    class="h-9 px-2.5 text-xs font-semibold rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-100">
                    @foreach($academicYears as $ay)
                        <option value="{{ $ay->id }}" {{ (int)$selectedYearId === (int)$ay->id ? 'selected' : '' }}>
                            TA {{ $ay->name }} {{ $ay->is_active ? '★' : '' }}
                        </option>
                    @endforeach
                </select>
                <select name="classroom_id" onchange="this.form.submit()"
                    class="h-9 px-2.5 text-xs font-semibold rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-100">
                    @forelse($classrooms as $cr)
                        <option value="{{ $cr->id }}" {{ (int)$selectedClassroomId === (int)$cr->id ? 'selected' : '' }}>
                            {{ $cr->name }}
                        </option>
                    @empty
                        <option value="">Belum ada rombel</option>
                    @endforelse
                </select>
            </div>

            <div data-ajax-sync="semester-tabs" class="flex items-center gap-1 overflow-x-auto pb-0.5">
                @foreach($semesters as $sem)
                    <button type="button"
                        onclick="document.getElementById('mHiddenSemesterInput').value='{{ $sem['code'] }}'; const f = document.getElementById('mRaporFilterForm'); f.requestSubmit ? f.requestSubmit() : f.submit();"
                        class="px-3 py-1.5 rounded-xl text-[11px] font-semibold whitespace-nowrap cursor-pointer {{ $selectedSemester === $sem['code'] ? 'bg-[#009846] text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' }}">
                        {{ $sem['name'] }}
                    </button>
                @endforeach
            </div>

            {{-- Action Links --}}
            <div data-ajax-sync="actions" class="grid grid-cols-2 gap-2 pt-1">
                <a href="{{ $exportLegerUrl }}" target="_blank"
                    class="h-10 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-slate-700 dark:text-slate-200 text-xs font-semibold inline-flex items-center justify-center gap-1.5">
                    <i data-lucide="download" class="w-3.5 h-3.5 text-[#009846]"></i>
                    <span>Leger Excel</span>
                </a>
                <a href="{{ $printClassroomUrl }}" target="_blank"
                    class="h-10 rounded-2xl bg-[#009846] text-white text-xs font-bold inline-flex items-center justify-center gap-1.5 {{ count($studentData) === 0 ? 'pointer-events-none opacity-50' : '' }}">
                    <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                    <span>Cetak 1 Rombel</span>
                </a>
            </div>
        </form>

        <div data-ajax-results class="space-y-3">
        {{-- Status Chips & Search --}}
        <div class="space-y-2.5">
            <div class="flex items-center gap-1.5 overflow-x-auto pb-1">
                <button type="button" @click="statusFilter = 'ALL'"
                    :class="statusFilter === 'ALL' ? 'bg-slate-900 dark:bg-white text-white dark:text-slate-900' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800'"
                    class="px-2.5 py-1.5 rounded-full text-[11px] font-semibold shrink-0 cursor-pointer">
                    Semua ({{ $stats['total_students'] }})
                </button>
                <button type="button" @click="statusFilter = 'approved'"
                    :class="statusFilter === 'approved' ? 'bg-emerald-600 text-white' : 'bg-white dark:bg-slate-900 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-slate-800'"
                    class="px-2.5 py-1.5 rounded-full text-[11px] font-semibold shrink-0 cursor-pointer">
                    Disetujui ({{ $stats['approved_count'] }})
                </button>
                <button type="button" @click="statusFilter = 'submitted'"
                    :class="statusFilter === 'submitted' ? 'bg-amber-500 text-white' : 'bg-white dark:bg-slate-900 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-slate-800'"
                    class="px-2.5 py-1.5 rounded-full text-[11px] font-semibold shrink-0 cursor-pointer">
                    Review ({{ $stats['submitted_count'] }})
                </button>
                <button type="button" @click="statusFilter = 'revisi'"
                    :class="statusFilter === 'revisi' ? 'bg-rose-600 text-white' : 'bg-white dark:bg-slate-900 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-slate-800'"
                    class="px-2.5 py-1.5 rounded-full text-[11px] font-semibold shrink-0 cursor-pointer">
                    Revisi ({{ $stats['revisi_count'] }})
                </button>
                <button type="button" @click="statusFilter = 'draft'"
                    :class="statusFilter === 'draft' ? 'bg-blue-600 text-white' : 'bg-white dark:bg-slate-900 text-blue-700 dark:text-blue-400 border border-blue-200 dark:border-slate-800'"
                    class="px-2.5 py-1.5 rounded-full text-[11px] font-semibold shrink-0 cursor-pointer">
                    Draft ({{ $stats['draft_count'] }})
                </button>
                <button type="button" @click="statusFilter = 'belum_diisi'"
                    :class="statusFilter === 'belum_diisi' ? 'bg-slate-700 text-white' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800'"
                    class="px-2.5 py-1.5 rounded-full text-[11px] font-semibold shrink-0 cursor-pointer">
                    Kosong ({{ $stats['unfilled_count'] }})
                </button>
            </div>

            <div class="relative">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input x-model="q" type="search" placeholder="Cari nama murid atau NIS..."
                    class="w-full h-11 pl-10 pr-3.5 text-xs font-medium rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15">
            </div>
        </div>

        {{-- Student Cards --}}
        <div class="space-y-2.5">
            @forelse($studentData as $student)
                <div x-show="matches({{ json_encode($student) }})"
                    class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3.5 shadow-xs space-y-2.5">
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-9 h-9 rounded-xl font-bold text-xs flex items-center justify-center shrink-0 {{ ($student->gender === 'P' || $student->gender === 'Perempuan') ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' : 'bg-blue-100 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300' }}">
                                {{ mb_substr($student->full_name, 0, 1) }}
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-900 dark:text-slate-100 truncate">{{ $student->full_name }}</p>
                                <p class="text-[11px] text-slate-500 font-mono">NIS: {{ $student->nis }}</p>
                            </div>
                        </div>

                        @if($student->status === 'approved')
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300 shrink-0">Disetujui</span>
                        @elseif($student->status === 'submitted')
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300 shrink-0">Review</span>
                        @elseif($student->status === 'revisi')
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 dark:bg-rose-950/50 dark:text-rose-300 shrink-0">Revisi</span>
                        @elseif($student->status === 'draft')
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300 shrink-0">Draft</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400 shrink-0">Belum Diisi</span>
                        @endif
                    </div>

                    <div class="flex items-center justify-between text-[11px] text-slate-500 pt-1 border-t border-slate-100 dark:border-slate-800">
                        <div class="flex items-center gap-3">
                            <span>Narasi: <strong class="{{ $student->has_narrative ? 'text-emerald-600' : 'text-rose-500' }}">{{ $student->has_narrative ? 'Terisi' : 'Kosong' }}</strong></span>
                            <span>Fisik: <strong class="{{ $student->has_growth ? 'text-emerald-600' : 'text-amber-600' }}">{{ $student->has_growth ? 'Lengkap' : 'Belum' }}</strong></span>
                        </div>
                        @if($student->status === 'approved' && ($student->is_confirmed ?? false))
                            <span class="text-emerald-600 dark:text-emerald-400 font-semibold">Terkonfirmasi</span>
                        @endif
                    </div>

                    @if($student->review_notes && $student->status === 'revisi')
                        <p class="text-[11px] text-rose-600 dark:text-rose-400 italic bg-rose-50 dark:bg-rose-950/30 rounded-xl px-2.5 py-1.5">
                            "{{ $student->review_notes }}"
                        </p>
                    @endif

                    @if($student->status !== 'belum_diisi')
                        <div class="grid grid-cols-2 gap-2 pt-1">
                            <button type="button" @click="previewUrl = '{{ $student->print_url }}'; previewName = @js($student->full_name)"
                                class="h-8 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold inline-flex items-center justify-center gap-1.5 cursor-pointer">
                                <i data-lucide="eye" class="w-3.5 h-3.5 text-[#009846]"></i>
                                <span>Pratinjau</span>
                            </button>
                            <a href="{{ $student->print_url }}" target="_blank"
                                class="h-8 rounded-xl bg-[#009846] text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5">
                                <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                                <span>Cetak PDF</span>
                            </a>
                        </div>
                    @endif
                </div>
            @empty
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-8 text-center text-xs text-slate-400">
                    Tidak ada data murid pada kelompok belajar ini.
                </div>
            @endforelse
        </div>
        </div>

        {{-- PDF Preview Modal --}}
        <div x-show="previewUrl" x-cloak class="fixed inset-0 z-50 bg-slate-900/80 flex flex-col">
            <div class="bg-white dark:bg-slate-900 px-4 py-3 flex items-center justify-between border-b border-slate-200 dark:border-slate-800">
                <p class="text-xs font-bold text-slate-900 dark:text-slate-100 truncate pr-2" x-text="'Pratinjau: ' + previewName"></p>
                <div class="flex items-center gap-2 shrink-0">
                    <a :href="previewUrl" target="_blank" class="px-3 py-1.5 rounded-lg bg-[#009846] text-white text-xs font-bold">Buka PDF</a>
                    <button type="button" @click="previewUrl = null" class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
            <iframe x-show="previewUrl" :src="previewUrl" class="flex-1 w-full bg-white border-0"></iframe>
        </div>
    </div>
</x-mobile-layout>
