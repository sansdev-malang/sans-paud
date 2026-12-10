@php
    $restoreClassrooms = \App\Models\Classroom::where('is_active', true)->orderBy('name')->get(['id', 'name', 'academic_year_id', 'sub_unit']);
@endphp

<x-mobile-layout :title="'Buku Induk Alumni'" :subtitle="$alumniList->total() . ' lulusan'">
    <div class="p-4 space-y-4" data-ajax-scope x-data="{
        showRestore: false,
        saving: false,
        errMsg: '',
        restoreId: null,
        restoreName: '',
        restoreYearId: '{{ $activeAcademicYear?->id ?? ($academicYears->first()?->id ?? '') }}',
        restoreClassroomId: '',
        restoreNotes: '',
        classrooms: @js($restoreClassrooms),
        get filteredClassrooms() {
            if (!this.restoreYearId) return this.classrooms;
            const list = this.classrooms.filter(c => String(c.academic_year_id) === String(this.restoreYearId));
            return list.length ? list : this.classrooms;
        },
        openRestore(id, name) {
            this.restoreId = id;
            this.restoreName = name;
            this.restoreClassroomId = '';
            this.restoreNotes = '';
            this.errMsg = '';
            this.showRestore = true;
        },
        async submitRestore() {
            if (!this.restoreClassroomId || !this.restoreYearId) {
                this.errMsg = 'Pilih Tahun Ajaran dan Kelompok Belajar tujuan.';
                return;
            }
            this.saving = true;
            this.errMsg = '';
            try {
                const res = await fetch('{{ url('alumni') }}/' + this.restoreId + '/restore', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({
                        academic_year_id: this.restoreYearId,
                        classroom_id: this.restoreClassroomId,
                        notes: this.restoreNotes
                    })
                });
                const data = await res.json();
                if (res.ok && data.success) { window.location.reload(); return; }
                this.errMsg = data.message || 'Gagal memulihkan alumni.';
            } catch (e) {
                this.errMsg = 'Gagal terhubung ke server.';
            } finally {
                this.saving = false;
            }
        }
    }">

        <!-- HERO -->
        <section class="rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 shadow-lg shadow-[#009846]/20 flex items-center justify-between">
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Alumni PAUD</span>
                <p data-ajax-sync="hero-count" class="text-2xl font-extrabold mt-0.5">{{ $alumniList->total() }} Lulusan</p>
            </div>
            <a data-ajax-sync="export-btn" href="{{ route('alumni.export.excel', request()->query()) }}" class="h-9 px-3.5 rounded-xl bg-white text-[#009846] text-xs font-extrabold flex items-center gap-1.5">
                <i data-lucide="download" class="w-3.5 h-3.5"></i> Excel
            </a>
        </section>

        <!-- SEARCH & FILTER -->
        <form method="GET" action="{{ route('alumni.index') }}" class="space-y-2">
            <div class="flex items-center gap-2">
                <div class="relative flex-1 min-w-0">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama alumni..."
                           class="w-full h-11 pl-10 pr-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-medium text-slate-800 dark:text-white focus:outline-none focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15">
                </div>
                <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold shrink-0 active:scale-95 transition">Cari</button>
            </div>
            <select name="academic_year_id" onchange="this.form.submit()" class="w-full h-10 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                <option value="all">Semua T.A</option>
                @foreach($academicYears as $ay)
                    <option value="{{ $ay->id }}" @selected($selectedYearId == $ay->id)>{{ $ay->name }}</option>
                @endforeach
            </select>
        </form>

        <!-- LIST -->
        <div data-ajax-results class="space-y-2.5">
        <div class="space-y-2.5">
            @forelse($alumniList as $alm)
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 flex items-center justify-between gap-2 shadow-2xs">
                    <div class="min-w-0">
                        <p class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $alm->full_name }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400">NIS {{ $alm->nis ?? '-' }} &bull; {{ $alm->classroom?->name ?? ($alm->sub_unit ?? 'PAUD') }}</p>
                    </div>
                    <button type="button" @click="openRestore({{ $alm->id }}, @js($alm->full_name))"
                            class="px-3 py-1.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-700 text-[11px] font-bold shrink-0">
                        Pulihkan
                    </button>
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold">
                    Belum ada data alumni pada filter ini.
                </div>
            @endforelse
        </div>

        @if($alumniList->hasPages())
            <div class="pt-2">{{ $alumniList->links() }}</div>
        @endif
        </div>

        <!-- RESTORE ALUMNI SHEET -->
        <template x-teleport="body">
            <div x-show="showRestore" x-cloak class="fixed inset-0 z-[95] flex items-end justify-center">
                <div @click="showRestore = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
                <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-8 border-t border-slate-200 dark:border-zinc-800 space-y-3 text-xs">
                    <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                    <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Pulihkan ke Murid Aktif</h3>
                    <p class="text-[11px] text-slate-500" x-text="restoreName"></p>

                    <div x-show="errMsg" x-cloak class="p-3 rounded-2xl bg-rose-50 text-rose-700 font-semibold" x-text="errMsg"></div>

                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Tahun Ajaran *</label>
                        <select x-model="restoreYearId" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 font-bold">
                            @foreach($academicYears as $ay)
                                <option value="{{ $ay->id }}">{{ $ay->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Kelompok Belajar Tujuan *</label>
                        <select x-model="restoreClassroomId" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 font-bold">
                            <option value="">-- Pilih Kelompok Belajar --</option>
                            <template x-for="cls in filteredClassrooms" :key="cls.id">
                                <option :value="cls.id" x-text="cls.name + (cls.sub_unit ? ' (' + cls.sub_unit + ')' : '')"></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Catatan (Opsional)</label>
                        <input type="text" x-model="restoreNotes" placeholder="Diaktifkan kembali dari status alumni"
                               class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                    </div>

                    <div class="grid grid-cols-2 gap-2.5 pt-1">
                        <button type="button" @click="showRestore = false" class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 font-bold">Batal</button>
                        <button type="button" @click="submitRestore()" :disabled="saving" class="h-11 rounded-2xl bg-[#009846] text-white font-extrabold disabled:opacity-50" x-text="saving ? 'Memproses...' : 'Pulihkan Murid'"></button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</x-mobile-layout>
