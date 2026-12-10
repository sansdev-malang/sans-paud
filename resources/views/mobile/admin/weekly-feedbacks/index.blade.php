<x-mobile-layout :title="'Feedback Mingguan'" :subtitle="($selectedClassroom?->name ?? 'Kelompok') . ' • ' . $weekLabel">
    <div class="p-4 space-y-4" data-ajax-scope x-data="{ formModal: false, replyModal: false, activeStudentId: '', activeStudentName: '', highlights: '', narrative: '', suggestion: '', replyId: '', replyText: '' }">

        <!-- STATS HERO + WEEK SWITCHER -->
        <section data-ajax-links data-ajax-sync="hero" class="rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 shadow-lg shadow-[#009846]/20 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <a href="{{ route('weekly-feedbacks.index', ['classroom_id' => $selectedClassroom?->id, 'week_start' => $prevWeek]) }}"
                   class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center"><i data-lucide="chevron-left" class="w-4 h-4"></i></a>
                <div class="text-center min-w-0">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Pekan Aktif</span>
                    <p class="text-xs font-extrabold truncate">{{ $weekLabel }}</p>
                </div>
                <a href="{{ route('weekly-feedbacks.index', ['classroom_id' => $selectedClassroom?->id, 'week_start' => $nextWeek]) }}"
                   class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center"><i data-lucide="chevron-right" class="w-4 h-4"></i></a>
            </div>
            <div class="grid grid-cols-4 gap-2 pt-2 border-t border-white/15 text-center">
                <div><span class="block text-[10px] text-emerald-100">Siswa</span><span class="text-sm font-extrabold">{{ $stats['total_students'] ?? 0 }}</span></div>
                <div><span class="block text-[10px] text-emerald-100">Terisi</span><span class="text-sm font-extrabold">{{ $stats['filled_count'] ?? 0 }}</span></div>
                <div><span class="block text-[10px] text-emerald-100">Respon</span><span class="text-sm font-extrabold">{{ $stats['responded_count'] ?? 0 }}</span></div>
                <div><span class="block text-[10px] text-emerald-100">Perlu Balas</span><span class="text-sm font-extrabold">{{ $stats['awaiting_reply_count'] ?? 0 }}</span></div>
            </div>
        </section>

        <!-- CLASSROOM & SEARCH FILTER -->
        <form method="GET" action="{{ route('weekly-feedbacks.index') }}" class="space-y-2">
            <span data-ajax-sync="week-hidden">
                <input type="hidden" name="week_start" value="{{ $weekStart->toDateString() }}">
            </span>
            <select name="classroom_id" onchange="this.form.submit()" class="w-full h-11 px-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                @foreach($classrooms as $cls)
                    <option value="{{ $cls->id }}" @selected($selectedClassroom?->id == $cls->id)>{{ $cls->name }}</option>
                @endforeach
            </select>
            <div class="flex items-center gap-2">
                <div class="relative flex-1 min-w-0">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama siswa..."
                           class="w-full h-11 pl-10 pr-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-medium text-slate-800 dark:text-white focus:outline-none focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15">
                </div>
                <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold shrink-0 active:scale-95 transition">Cari</button>
            </div>
        </form>

        <!-- STUDENT LIST -->
        <div data-ajax-results class="space-y-3">
        <div class="space-y-3">
            @forelse($students as $st)
                @php $fb = $feedbacksByStudent->get($st->id); @endphp
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-2.5 shadow-2xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $st->full_name }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400">NIS {{ $st->nis ?? '-' }}</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold {{ $fb ? 'bg-emerald-100 text-[#009846] dark:bg-emerald-950/60 dark:text-emerald-400' : 'bg-slate-100 text-slate-500 dark:bg-zinc-800 dark:text-zinc-400' }}">
                            {{ $fb ? 'Sudah Diisi' : 'Belum Diisi' }}
                        </span>
                    </div>

                    @if($fb)
                        <div class="text-xs bg-slate-50 dark:bg-zinc-950 p-3 rounded-2xl border border-slate-100 dark:border-zinc-800 space-y-1.5">
                            @if($fb->highlights)
                                <p class="font-bold text-[#009846] dark:text-emerald-400">{{ $fb->highlights }}</p>
                            @endif
                            <p class="text-slate-700 dark:text-zinc-300 leading-relaxed">{{ $fb->teacher_narrative }}</p>
                            @if($fb->parent_feedback)
                                <div class="mt-2 pt-2 border-t border-slate-200 dark:border-zinc-800">
                                    <span class="text-[10px] font-extrabold uppercase text-amber-600">Tanggapan Wali Murid:</span>
                                    <p class="text-slate-700 dark:text-zinc-200 mt-0.5">{{ $fb->parent_feedback }}</p>
                                    @if($fb->teacher_reply)
                                        <p class="text-[11px] text-[#009846] mt-1 font-semibold">Balasan Guru: {{ $fb->teacher_reply }}</p>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="flex items-center gap-2 pt-0.5">
                        <button type="button"
                                @click="activeStudentId = {{ $st->id }}; activeStudentName = @js($st->full_name); highlights = @js($fb->highlights ?? ''); narrative = @js($fb->teacher_narrative ?? ''); suggestion = @js($fb->home_suggestion ?? ''); formModal = true;"
                                class="flex-1 h-10 rounded-2xl {{ $fb ? 'bg-slate-100 dark:bg-zinc-800 text-slate-800 dark:text-white' : 'bg-[#009846] text-white' }} text-xs font-extrabold">
                            {{ $fb ? 'Edit Catatan' : 'Isi Catatan Pekan Ini' }}
                        </button>
                        @if($fb && $fb->parent_feedback)
                            <button type="button"
                                    @click="replyId = {{ $fb->id }}; replyText = @js($fb->teacher_reply ?? ''); activeStudentName = @js($st->full_name); replyModal = true;"
                                    class="h-10 px-3.5 rounded-2xl bg-amber-500 text-white text-xs font-extrabold">
                                Balas Wali
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold">
                    Belum ada data siswa di kelompok ini.
                </div>
            @endforelse
        </div>
        </div>

        <!-- BOTTOM SHEET CATATAN GURU -->
        <div x-show="formModal" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center">
            <div @click="formModal = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-7 border-t border-slate-200 dark:border-zinc-800 max-h-[88vh] overflow-y-auto space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Catatan Mingguan: <span x-text="activeStudentName"></span></h3>
                <form method="POST" action="{{ route('weekly-feedbacks.store') }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="academic_year_id" value="{{ $selectedAcademicYearId }}">
                    <input type="hidden" name="classroom_id" value="{{ $selectedClassroom?->id }}">
                    <input type="hidden" name="student_id" :value="activeStudentId">
                    <input type="hidden" name="week_start_date" value="{{ $weekStart->toDateString() }}">
                    <input type="text" name="highlights" x-model="highlights" placeholder="Poin menonjol pekan ini (opsional)" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                    <textarea name="teacher_narrative" x-model="narrative" rows="4" required placeholder="Narasi perkembangan ananda pekan ini..." class="w-full p-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs"></textarea>
                    <textarea name="home_suggestion" x-model="suggestion" rows="2" placeholder="Saran stimulasi di rumah (opsional)" class="w-full p-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs"></textarea>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" @click="formModal = false" class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 text-xs font-bold">Batal</button>
                        <button type="submit" class="h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Simpan Catatan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- BOTTOM SHEET BALAS WALI -->
        <div x-show="replyModal" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center">
            <div @click="replyModal = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-7 border-t border-slate-200 dark:border-zinc-800 space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Balas Tanggapan Wali: <span x-text="activeStudentName"></span></h3>
                <form method="POST" :action="'{{ url('/weekly-feedbacks') }}/' + replyId + '/reply'" class="space-y-3">
                    @csrf
                    <textarea name="teacher_reply" x-model="replyText" rows="3" required placeholder="Tulis balasan guru..." class="w-full p-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs"></textarea>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" @click="replyModal = false" class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 text-xs font-bold">Batal</button>
                        <button type="submit" class="h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Kirim Balasan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-mobile-layout>
