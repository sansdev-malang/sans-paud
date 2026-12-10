<x-admin-layout>
    <div x-data="{
        showNarrativeModal: false,
        showReplyModal: false,
        narrativeForm: {
            student_id: '',
            student_name: '',
            teacher_id: '{{ auth()->user()?->employee_id ?? ($selectedClassroom?->homeroom_teacher_id ?? '') }}',
            highlights: '',
            teacher_narrative: '',
            home_suggestion: '',
        },
        replyForm: {
            feedback_id: null,
            student_name: '',
            parent_name: '',
            parent_mood: '',
            parent_feedback: '',
            teacher_reply: '',
        },
        openNarrativeModal(data) {
            this.narrativeForm = {
                student_id: data.student_id,
                student_name: data.student_name,
                teacher_id: data.teacher_id || '{{ auth()->user()?->employee_id ?? ($selectedClassroom?->homeroom_teacher_id ?? '') }}',
                highlights: data.highlights || '',
                teacher_narrative: data.teacher_narrative || '',
                home_suggestion: data.home_suggestion || '',
            };
            this.showNarrativeModal = true;
            this.$nextTick(() => { if (window.lucide) lucide.createIcons(); });
        },
        openReplyModal(data) {
            this.replyForm = {
                feedback_id: data.id,
                student_name: data.student_name,
                parent_name: data.parent_name || 'Wali Murid',
                parent_mood: data.parent_mood || '',
                parent_feedback: data.parent_feedback || '',
                teacher_reply: data.teacher_reply || '',
            };
            this.showReplyModal = true;
            this.$nextTick(() => { if (window.lucide) lucide.createIcons(); });
        }
    }" class="p-3.5 sm:p-5 lg:p-6 space-y-5 text-left">

        <!-- Header -->
        <section class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-base sm:text-lg font-bold tracking-tight text-slate-900 dark:text-slate-50">Narasi & Feedback Mingguan PAUD</h1>
                <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Catat narasi perkembangan mingguan ananda dan pantau tanggapan langsung dari wali murid.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('weekly-feedbacks.index', ['academic_year_id' => $selectedAcademicYearId, 'classroom_id' => $selectedClassroom?->id, 'week_start_date' => $prevWeek]) }}"
                    class="h-8.5 px-3 inline-flex items-center gap-1 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50">
                    <i data-lucide="chevron-left" class="w-3.5 h-3.5"></i>
                    <span>Pekan Sebelumnya</span>
                </a>
                <a href="{{ route('weekly-feedbacks.index', ['academic_year_id' => $selectedAcademicYearId, 'classroom_id' => $selectedClassroom?->id, 'week_start_date' => $nextWeek]) }}"
                    class="h-8.5 px-3 inline-flex items-center gap-1 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50">
                    <span>Pekan Berikutnya</span>
                    <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                </a>
            </div>
        </section>

        @if(session('success'))
            <div class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-xs font-semibold text-emerald-700 dark:text-emerald-300 flex items-center gap-2">
                <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-xs text-rose-700 dark:text-rose-300 space-y-1">
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Filter Strip -->
        <form method="GET" action="{{ route('weekly-feedbacks.index') }}" class="p-3.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs flex flex-wrap items-center gap-2.5">
            <select name="academic_year_id" onchange="this.form.submit()" class="h-9 px-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-950 text-slate-900 dark:text-slate-100 cursor-pointer">
                @foreach($academicYears as $ay)
                    <option value="{{ $ay->id }}" {{ (int)$selectedAcademicYearId === (int)$ay->id ? 'selected' : '' }}>
                        TA {{ $ay->name }} {{ $ay->is_active ? '(Aktif)' : '' }}
                    </option>
                @endforeach
            </select>

            <select name="classroom_id" onchange="this.form.submit()" class="h-9 px-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-950 text-slate-900 dark:text-slate-100 font-semibold cursor-pointer">
                @foreach($classrooms as $cls)
                    <option value="{{ $cls->id }}" {{ (int)$selectedClassroom?->id === (int)$cls->id ? 'selected' : '' }}>
                        {{ $cls->name }} ({{ $cls->sub_unit ?: 'Reguler' }})
                    </option>
                @endforeach
            </select>

            <div class="flex items-center gap-1.5">
                <label class="text-xs font-medium text-slate-500">Mulai Pekan:</label>
                <input type="date" name="week_start_date" value="{{ $weekStart->toDateString() }}" onchange="this.form.submit()"
                    class="h-9 px-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-950 text-slate-900 dark:text-slate-100">
            </div>

            <div class="flex-1 min-w-[180px]">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama murid / NIS..."
                    class="w-full h-9 px-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-950 text-slate-900 dark:text-slate-100">
            </div>

            <button type="submit" class="h-9 px-3.5 text-xs font-semibold rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-700 dark:text-slate-200 cursor-pointer">
                Terapkan
            </button>
        </form>

        <!-- Period Banner + Stats -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="p-3.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
                <p class="text-[11px] font-medium text-slate-500">Murid di {{ $selectedClassroom?->name ?? 'Kelas' }}</p>
                <p class="text-xl font-bold text-slate-900 dark:text-white mt-0.5">{{ $stats['total_students'] }}</p>
            </div>
            <div class="p-3.5 rounded-2xl bg-white dark:bg-slate-900 border border-emerald-200/70 dark:border-emerald-900/50 shadow-xs">
                <p class="text-[11px] font-medium text-emerald-600 dark:text-emerald-400">Sudah Diisi ({{ $weekLabel }})</p>
                <p class="text-xl font-bold text-emerald-700 dark:text-emerald-300 mt-0.5">{{ $stats['filled_count'] }} / {{ $stats['total_students'] }}</p>
            </div>
            <div class="p-3.5 rounded-2xl bg-white dark:bg-slate-900 border border-indigo-200/70 dark:border-indigo-900/50 shadow-xs">
                <p class="text-[11px] font-medium text-indigo-600 dark:text-indigo-400">Feedback Ortu Masuk</p>
                <p class="text-xl font-bold text-indigo-700 dark:text-indigo-300 mt-0.5">{{ $stats['responded_count'] }}</p>
            </div>
            <div class="p-3.5 rounded-2xl bg-white dark:bg-slate-900 border border-amber-200/70 dark:border-amber-900/50 shadow-xs">
                <p class="text-[11px] font-medium text-amber-600 dark:text-amber-400">Perlu Balasan Guru</p>
                <p class="text-xl font-bold text-amber-700 dark:text-amber-300 mt-0.5">{{ $stats['awaiting_reply_count'] }}</p>
            </div>
        </div>

        <!-- Tabel Daftar Murid & Narasi Mingguan -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ $weekLabel }}</h2>
                    <p class="text-[11px] text-slate-500">Klik "Tulis Narasi" untuk mengisi catatan perkembangan mingguan tiap anak</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50/80 dark:bg-slate-950/60 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="px-4 py-3">No</th>
                            <th class="px-4 py-3">Nama Murid & NIS</th>
                            <th class="px-4 py-3">Narasi Guru Minggu Ini</th>
                            <th class="px-4 py-3">Feedback Orang Tua</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800 text-xs">
                        @forelse($students as $index => $stu)
                            @php
                                $fb = $feedbacksByStudent->get($stu->id);
                                $narrativePayload = [
                                    'student_id' => $stu->id,
                                    'student_name' => $stu->full_name,
                                    'teacher_id' => $fb?->teacher_id,
                                    'highlights' => $fb?->highlights ?? '',
                                    'teacher_narrative' => $fb?->teacher_narrative ?? '',
                                    'home_suggestion' => $fb?->home_suggestion ?? '',
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors align-top">
                                <td class="px-4 py-3.5 text-slate-500 font-mono">{{ $index + 1 }}</td>
                                <td class="px-4 py-3.5">
                                    <p class="font-bold text-slate-900 dark:text-slate-100">{{ $stu->full_name }}</p>
                                    <p class="text-[11px] text-slate-500 font-mono">NIS: {{ $stu->nis }}</p>
                                </td>
                                <td class="px-4 py-3.5 max-w-md">
                                    @if($fb)
                                        <div class="space-y-1">
                                            @if($fb->highlights)
                                                <span class="inline-block px-2 py-0.5 rounded-md bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold">
                                                    ★ {{ $fb->highlights }}
                                                </span>
                                            @endif
                                            <p class="text-xs text-slate-700 dark:text-slate-200 line-clamp-2">{{ $fb->teacher_narrative }}</p>
                                            @if($fb->home_suggestion)
                                                <p class="text-[11px] text-slate-500 italic line-clamp-1">Saran rumah: {{ $fb->home_suggestion }}</p>
                                            @endif
                                        </div>
                                    @else
                                        <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-500 text-[11px]">
                                            Belum ditulis minggu ini
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 max-w-sm">
                                    @if($fb && $fb->parent_feedback)
                                        <div class="space-y-1">
                                            <div class="flex items-center gap-1.5">
                                                <span class="px-2 py-0.5 rounded-full bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 text-[10px] font-bold">
                                                    Sudah Dibalas Ortu
                                                </span>
                                                @if($fb->parent_mood)
                                                    <span class="text-[10px] font-semibold text-slate-500 capitalize">({{ str_replace('_', ' ', $fb->parent_mood) }})</span>
                                                @endif
                                            </div>
                                            <p class="text-xs text-slate-700 dark:text-slate-200 line-clamp-2">"{{ $fb->parent_feedback }}"</p>
                                            @if($fb->teacher_reply)
                                                <p class="text-[11px] text-emerald-600 dark:text-emerald-400 font-medium">✓ Dibalas guru</p>
                                            @endif
                                        </div>
                                    @elseif($fb)
                                        <span class="text-[11px] text-slate-400">Menunggu tanggapan ortu</span>
                                    @else
                                        <span class="text-[11px] text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" @click="openNarrativeModal(@js($narrativePayload))"
                                            class="h-8 px-3 rounded-lg text-[11px] font-bold cursor-pointer transition-colors {{ $fb ? 'border border-slate-200 dark:border-slate-700 hover:bg-slate-100 text-slate-700 dark:text-slate-200' : 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs' }}">
                                            {{ $fb ? 'Edit Narasi' : 'Tulis Narasi' }}
                                        </button>

                                        @if($fb && $fb->parent_feedback)
                                            @php
                                                $replyPayload = [
                                                    'id' => $fb->id,
                                                    'student_name' => $stu->full_name,
                                                    'parent_name' => $fb->parent_name,
                                                    'parent_mood' => $fb->parent_mood,
                                                    'parent_feedback' => $fb->parent_feedback,
                                                    'teacher_reply' => $fb->teacher_reply,
                                                ];
                                            @endphp
                                            <button type="button" @click="openReplyModal(@js($replyPayload))"
                                                class="h-8 px-3 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold cursor-pointer">
                                                {{ $fb->teacher_reply ? 'Lihat Balasan' : 'Balas Ortu' }}
                                            </button>
                                        @endif

                                        @if($fb)
                                            <form action="{{ route('weekly-feedbacks.destroy', $fb->id) }}" method="POST" onsubmit="return confirm('Hapus catatan perkembangan mingguan ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="h-8 px-2.5 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 text-[11px] font-semibold cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                                    Tidak ada murid aktif pada rombel ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Input / Edit Narasi Guru -->
        <div x-show="showNarrativeModal" x-cloak style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs">
            <div @click.away="showNarrativeModal = false" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-xl max-h-[90vh] overflow-y-auto shadow-2xl p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white">Narasi Perkembangan Mingguan</h3>
                        <p class="text-xs text-slate-500 mt-0.5"><strong x-text="narrativeForm.student_name"></strong> &bull; {{ $weekLabel }}</p>
                    </div>
                    <button type="button" @click="showNarrativeModal = false" class="p-1 rounded-lg hover:bg-slate-100 text-slate-500 cursor-pointer">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <form action="{{ route('weekly-feedbacks.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="academic_year_id" value="{{ $selectedAcademicYearId }}">
                    <input type="hidden" name="classroom_id" value="{{ $selectedClassroom?->id }}">
                    <input type="hidden" name="week_start_date" value="{{ $weekStart->toDateString() }}">
                    <input type="hidden" name="student_id" x-model="narrativeForm.student_id">

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Guru Pencatat</label>
                        <select name="teacher_id" x-model="narrativeForm.teacher_id" data-searchable="true" data-search-placeholder="Ketik nama guru..." class="w-full h-9.5 px-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-950 text-slate-900 dark:text-slate-100">
                            <option value="">-- Otomatis Wali Kelas --</option>
                            @foreach($teachers as $t)
                                <option value="{{ $t->id }}">{{ trim(($t->front_title ? $t->front_title . ' ' : '') . $t->name . ($t->back_title ? ', ' . $t->back_title : '')) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Pencapaian / Momen Positif Minggu Ini <span class="text-slate-400 font-normal">(Opsional)</span></label>
                        <input type="text" name="highlights" x-model="narrativeForm.highlights"
                            placeholder="Contoh: Mandiri saat makan & lancar menghafal doa sebelum tidur"
                            class="w-full h-9.5 px-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-950 text-slate-900 dark:text-slate-100">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Narasi Perkembangan Ananda <span class="text-rose-500">*</span></label>
                        <textarea name="teacher_narrative" x-model="narrativeForm.teacher_narrative" rows="5" required
                            placeholder="Tuliskan perkembangan sosial-emosional, kemandirian, motorik, dan keterlibatan ananda di sentra minggu ini..."
                            class="w-full p-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-950 text-slate-900 dark:text-slate-100"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Saran Stimulasi / Pembiasaan di Rumah <span class="text-slate-400 font-normal">(Opsional)</span></label>
                        <textarea name="home_suggestion" x-model="narrativeForm.home_suggestion" rows="3"
                            placeholder="Contoh: Ajak ananda melatih merapikan mainan sendiri setelah bermain di rumah..."
                            class="w-full p-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-950 text-slate-900 dark:text-slate-100"></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-200 dark:border-slate-800">
                        <button type="button" @click="showNarrativeModal = false" class="h-9 px-4 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-600 dark:text-slate-300 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" class="h-9 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs cursor-pointer">
                            Simpan & Kirim ke Wali Murid
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Lihat & Balas Feedback Orang Tua -->
        <div x-show="showReplyModal" x-cloak style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs">
            <div @click.away="showReplyModal = false" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-lg shadow-2xl p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white">Feedback Wali Murid</h3>
                        <p class="text-xs text-slate-500 mt-0.5"><strong x-text="replyForm.student_name"></strong> &bull; Dari <span x-text="replyForm.parent_name"></span></p>
                    </div>
                    <button type="button" @click="showReplyModal = false" class="p-1 rounded-lg hover:bg-slate-100 text-slate-500 cursor-pointer">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <div class="p-3.5 rounded-xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-900 space-y-1">
                    <p class="text-[11px] font-bold text-indigo-700 dark:text-indigo-300">Tanggapan Wali Murid:</p>
                    <p class="text-xs text-slate-800 dark:text-slate-100 leading-relaxed whitespace-pre-line" x-text="replyForm.parent_feedback"></p>
                </div>

                <form :action="'{{ url('weekly-feedbacks') }}/' + replyForm.feedback_id + '/reply'" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Balasan Guru / Pendamping <span class="text-rose-500">*</span></label>
                        <textarea name="teacher_reply" x-model="replyForm.teacher_reply" rows="3" required
                            placeholder="Tuliskan respon atau ucapan terima kasih untuk wali murid..."
                            class="w-full p-3 text-xs rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-950 text-slate-900 dark:text-slate-100"></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showReplyModal = false" class="h-9 px-4 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-600 cursor-pointer">
                            Tutup
                        </button>
                        <button type="submit" class="h-9 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs cursor-pointer">
                            Kirim Balasan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-admin-layout>
