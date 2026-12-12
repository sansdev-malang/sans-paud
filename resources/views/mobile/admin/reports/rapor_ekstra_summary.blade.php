<x-mobile-layout title="Rekap Rapor Ekstra" subtitle="Ekstrakurikuler & Nilai Vendor" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-4" data-ajax-scope x-data="{
        statusFilter: 'ALL',
        q: '',
        previewUrl: null,
        previewName: '',
        matches(item) {
            if (this.statusFilter !== 'ALL' && item.status !== this.statusFilter) return false;
            if (this.q.trim() !== '') {
                const needle = this.q.toLowerCase();
                if (!((item.full_name || '').toLowerCase().includes(needle) || (item.nis || '').toLowerCase().includes(needle) || (item.activity_name || '').toLowerCase().includes(needle))) return false;
            }
            return true;
        }
    }">

        {{-- Filters --}}
        <form id="mExtraFilterForm" method="GET" action="{{ route('rekap-rapor-ekstra.index') }}" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3 space-y-2.5 shadow-xs">
            <input type="hidden" name="semester" id="mHiddenExtraSemInput" value="{{ $selectedSemester }}">
            <div class="grid grid-cols-1 gap-2">
                <select name="academic_year_id" onchange="this.form.submit()"
                    class="h-9 px-2.5 text-xs font-semibold rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-100">
                    @foreach($academicYears as $ay)
                        <option value="{{ $ay->id }}" {{ (int)$selectedYearId === (int)$ay->id ? 'selected' : '' }}>
                            TA {{ $ay->name }} {{ $ay->is_active ? '★' : '' }}
                        </option>
                    @endforeach
                </select>
                <div class="grid grid-cols-2 gap-2">
                    @if($activities && count($activities) > 0)
                        <select name="activity_id" onchange="this.form.submit()"
                            class="h-9 px-2.5 text-xs font-semibold rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-100">
                            @if(!$isStrictCoordinator)
                                <option value="all" {{ $selectedActivityId === 'all' ? 'selected' : '' }}>Semua Ekstra</option>
                            @endif
                            @foreach($activities as $act)
                                <option value="{{ $act->id }}" {{ (string)$selectedActivityId === (string)$act->id ? 'selected' : '' }}>
                                    {{ $act->name }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                    @if($classrooms && count($classrooms) > 0)
                        <select name="classroom_id" onchange="this.form.submit()"
                            class="h-9 px-2.5 text-xs font-semibold rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-100">
                            @if(!$isHomeroom || $isAdmin || $isStrictCoordinator)
                                <option value="all" {{ $selectedClassroomId === 'all' ? 'selected' : '' }}>Semua Rombel</option>
                            @endif
                            @foreach($classrooms as $c)
                                <option value="{{ $c->id }}" {{ (string)$selectedClassroomId === (string)$c->id ? 'selected' : '' }}>
                                    {{ $c->name }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>
            </div>

            {{-- Semester Toggle --}}
            <div data-ajax-sync="semester-tabs" class="grid grid-cols-2 gap-1.5 bg-slate-100 dark:bg-zinc-800 p-1 rounded-2xl">
                @foreach($semesters as $sem)
                    <button type="button"
                        onclick="document.getElementById('mHiddenExtraSemInput').value='{{ $sem['code'] }}'; const f = document.getElementById('mExtraFilterForm'); f.requestSubmit ? f.requestSubmit() : f.submit();"
                        class="py-2 rounded-xl text-xs cursor-pointer transition {{ $selectedSemester === $sem['code'] ? 'bg-white dark:bg-zinc-900 text-[#009846] dark:text-emerald-400 font-extrabold shadow-2xs' : 'text-slate-600 dark:text-zinc-300 font-semibold' }}">
                        {{ $sem['name'] }}
                    </button>
                @endforeach
            </div>

            {{-- Export / Print --}}
            <div data-ajax-sync="actions" class="grid grid-cols-2 gap-2">
                <a href="{{ $exportLegerUrl }}" target="_blank"
                    class="h-10 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-slate-700 dark:text-slate-200 text-xs font-semibold inline-flex items-center justify-center gap-1.5">
                    <i data-lucide="download" class="w-3.5 h-3.5 text-[#009846]"></i>
                    <span>Leger Excel</span>
                </a>
                <a href="{{ $printClassroomUrl }}" target="_blank"
                    class="h-10 rounded-2xl bg-[#009846] text-white text-xs font-bold inline-flex items-center justify-center gap-1.5 {{ count($items) === 0 ? 'pointer-events-none opacity-50' : '' }}">
                    <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                    <span>Cetak Rombel</span>
                </a>
            </div>
        </form>

        <div data-ajax-results class="space-y-3">

        {{-- Progress Banner --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3 space-y-2 shadow-xs">
            <div class="flex items-center justify-between text-xs">
                <span class="font-semibold text-slate-700 dark:text-slate-200">Kelengkapan Nilai</span>
                <span class="font-bold text-[#009846] dark:text-emerald-400 font-mono">{{ $stats['progress_percent'] }}% ({{ $stats['lengkap_count'] }}/{{ $stats['total_items'] }})</span>
            </div>
            <div class="h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                <div class="h-full rounded-full bg-[#009846]" style="width: {{ $stats['progress_percent'] }}%"></div>
            </div>
            <div class="flex items-center gap-1.5 overflow-x-auto pt-1">
                <button type="button" @click="statusFilter = 'ALL'"
                    :class="statusFilter === 'ALL' ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300'"
                    class="px-2.5 py-1 rounded-full text-[11px] font-semibold shrink-0 cursor-pointer">
                    Semua ({{ $stats['total_items'] }})
                </button>
                <button type="button" @click="statusFilter = 'lengkap'"
                    :class="statusFilter === 'lengkap' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300'"
                    class="px-2.5 py-1 rounded-full text-[11px] font-semibold shrink-0 cursor-pointer">
                    Lengkap ({{ $stats['lengkap_count'] }})
                </button>
                <button type="button" @click="statusFilter = 'belum_lengkap'"
                    :class="statusFilter === 'belum_lengkap' ? 'bg-amber-500 text-white' : 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300'"
                    class="px-2.5 py-1 rounded-full text-[11px] font-semibold shrink-0 cursor-pointer">
                    Belum Lengkap ({{ $stats['belum_lengkap_count'] }})
                </button>
                <button type="button" @click="statusFilter = 'belum_diisi'"
                    :class="statusFilter === 'belum_diisi' ? 'bg-slate-700 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400'"
                    class="px-2.5 py-1 rounded-full text-[11px] font-semibold shrink-0 cursor-pointer">
                    Belum Diisi ({{ $stats['belum_diisi_count'] }})
                </button>
            </div>
        </div>

        {{-- Search --}}
        <div class="relative">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input x-model="q" type="search" placeholder="Cari murid, NIS, atau kegiatan..."
                class="w-full h-11 pl-10 pr-3.5 text-xs font-medium rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15">
        </div>

        {{-- Items List --}}
        <div class="space-y-2.5">
            @forelse($items as $item)
                <div x-show="matches({{ json_encode($item) }})"
                    class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3.5 shadow-xs space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-900 dark:text-slate-100 truncate">{{ $item->full_name }}</p>
                            <p class="text-[11px] text-slate-500 font-mono">NIS: {{ $item->nis }} &bull; {{ $item->classroom_name }}</p>
                        </div>
                        @if($item->is_robotic)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 {{ $item->pdf_path ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300' : 'bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300' }}">
                                {{ $item->pdf_path ? 'PDF Terunggah' : 'PDF Kosong' }}
                            </span>
                        @elseif($item->status === 'lengkap')
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 shrink-0">Lengkap</span>
                        @elseif($item->status === 'belum_lengkap')
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 shrink-0">Belum Lengkap</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 dark:bg-zinc-800 text-slate-500 dark:text-zinc-400 shrink-0">Belum Diisi</span>
                        @endif
                    </div>

                    <div class="flex items-center justify-between text-[11px]">
                        <span class="font-semibold text-[#009846] dark:text-emerald-400">{{ $item->activity_name }}</span>
                        <span class="text-slate-400 truncate max-w-[160px]">{{ $item->coach_name }}</span>
                    </div>

                    @if($item->is_robotic && $item->pdf_original_name)
                        <p class="text-[11px] text-slate-500 truncate">{{ $item->pdf_original_name }}</p>
                    @elseif(!empty($item->teacher_advice))
                        <p class="text-[11px] text-slate-600 dark:text-slate-300 bg-slate-50 dark:bg-slate-800/50 rounded-xl p-2 line-clamp-2">"{{ $item->teacher_advice }}"</p>
                    @endif

                    @if($item->status !== 'belum_diisi' && !empty($item->print_url))
                        <div class="grid grid-cols-2 gap-2 pt-1">
                            <button type="button" @click="previewUrl = '{{ $item->print_url }}'; previewName = @js($item->full_name)"
                                class="h-8 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold inline-flex items-center justify-center gap-1.5 cursor-pointer">
                                <i data-lucide="eye" class="w-3.5 h-3.5 text-[#009846]"></i>
                                <span>Pratinjau</span>
                            </button>
                            <a href="{{ $item->print_url }}" target="_blank"
                                class="h-8 rounded-xl bg-[#009846] text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5">
                                <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                                <span>Cetak PDF</span>
                            </a>
                        </div>
                    @endif
                </div>
            @empty
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-8 text-center text-xs text-slate-400">
                    Tidak ada data rapor ekstrakurikuler pada filter ini.
                </div>
            @endforelse
        </div>
        </div>

        {{-- PDF Preview Modal --}}
        <div x-show="previewUrl" x-cloak class="fixed inset-0 z-50 bg-slate-900/80 flex flex-col">
            <div class="bg-white dark:bg-slate-900 px-4 py-3 flex items-center justify-between border-b border-slate-200 dark:border-slate-800">
                <p class="text-xs font-bold text-slate-900 dark:text-slate-100 truncate pr-2" x-text="'Pratinjau Ekstra: ' + previewName"></p>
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
