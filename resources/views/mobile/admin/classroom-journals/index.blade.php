<x-mobile-layout :title="'Jurnal Kelas'" :subtitle="($isAllClassrooms ? 'Semua Kelompok' : ($selectedClassroom?->name ?? 'Kelompok')) . ' • ' . ($monthNames[$selectedMonth] ?? '') . ' ' . $selectedYear">
    <div class="p-4 space-y-4" data-ajax-scope x-data="{ openAdd: false, openEdit: false, photoFileName: '', photoFileSize: '', editItem: { id: '', classroom_id: '', teacher_id: '', date: '', start_time: '', end_time: '', topic: '', class_condition: '' } }">

        <!-- STATS HERO -->
        <section data-ajax-sync="hero" class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 shadow-lg shadow-[#009846]/20 space-y-3">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Ringkasan Jurnal</span>
                    <p class="text-2xl font-extrabold mt-0.5">{{ $totalEntries }} Catatan</p>
                </div>
                <button type="button" @click="photoFileName = ''; photoFileSize = ''; openAdd = true;"
                        class="h-10 px-3.5 rounded-2xl bg-white text-[#009846] text-xs font-extrabold flex items-center gap-1.5 shadow-sm active:scale-95">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Tambah</span>
                </button>
            </div>
            <div class="grid grid-cols-3 gap-2 pt-2 border-t border-white/15 text-center">
                <div><span class="block text-[10px] text-emerald-100">Hari Aktif</span><span class="text-sm font-extrabold">{{ $distinctDays }}</span></div>
                <div><span class="block text-[10px] text-emerald-100">Guru Mengisi</span><span class="text-sm font-extrabold">{{ $involvedTeachers }}</span></div>
                <div><span class="block text-[10px] text-emerald-100">Bulan</span><span class="text-sm font-extrabold">{{ $monthNames[$selectedMonth] ?? $selectedMonth }}</span></div>
            </div>
        </section>

        <!-- FILTERS -->
        @php
            \Carbon\Carbon::setLocale('id');
            $cjCur = \Carbon\Carbon::createFromDate((int) $selectedYear, (int) $selectedMonth, 1);
            $cjPrev = $cjCur->copy()->subMonth();
            $cjNext = $cjCur->copy()->addMonth();
            $cjBase = array_filter(['classroom_id' => $selectedClassroomId], fn ($v) => $v !== null && $v !== '');
        @endphp
        <div class="space-y-2.5">
            <div data-ajax-sync="stepper">
            @include('mobile.partials.period-stepper', [
                'label' => $cjCur->translatedFormat('F Y'),
                'prevUrl' => route('classroom-journals.index', array_merge($cjBase, ['month' => $cjPrev->month, 'year' => $cjPrev->year])),
                'nextUrl' => route('classroom-journals.index', array_merge($cjBase, ['month' => $cjNext->month, 'year' => $cjNext->year])),
            ])
            </div>

            <form method="GET" action="{{ route('classroom-journals.index') }}">
                <span data-ajax-sync="month-year-hidden">
                    <input type="hidden" name="month" value="{{ $selectedMonth }}">
                    <input type="hidden" name="year" value="{{ $selectedYear }}">
                </span>
                <select name="classroom_id" onchange="this.form.submit()" class="w-full h-11 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-white">
                    <option value="all" @selected($isAllClassrooms)>Semua Kelompok</option>
                    @foreach($classrooms as $cls)
                        <option value="{{ $cls->id }}" @selected($selectedClassroomId == $cls->id)>{{ $cls->name }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <!-- JOURNAL LIST -->
        <div data-ajax-results class="space-y-3">
        <div class="space-y-3">
            @forelse($journals as $j)
                @php $att = method_exists($j, 'getAttendanceSummary') ? $j->getAttendanceSummary() : ($j->attendance_summary ?? null); @endphp
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-2.5 shadow-2xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="px-2 py-0.5 rounded-full bg-[#009846]/12 text-[#009846] dark:text-emerald-400 text-[10px] font-extrabold">{{ $j->classroom?->name ?? '-' }}</span>
                                <span class="text-[11px] font-bold text-slate-500 dark:text-zinc-400">{{ optional($j->date)->translatedFormat('d M Y') }}</span>
                            </div>
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white mt-1">{{ $j->topic ?: 'Aktivitas Harian Kelas' }}</h3>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400">{{ $j->teacher?->name ?? 'Guru Kelas' }} @if($j->start_time) &bull; {{ substr($j->start_time, 0, 5) }} - {{ substr($j->end_time ?? '', 0, 5) }} @endif</p>
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                            <button type="button"
                                    @click="editItem = { id: {{ $j->id }}, classroom_id: '{{ $j->classroom_id }}', teacher_id: '{{ $j->teacher_id }}', date: '{{ optional($j->date)->format('Y-m-d') }}', start_time: '{{ substr((string)$j->start_time, 0, 5) }}', end_time: '{{ substr((string)$j->end_time, 0, 5) }}', topic: @js($j->topic ?? ''), class_condition: @js($j->class_condition ?? '') }; openEdit = true;"
                                    class="w-8 h-8 rounded-xl bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300 flex items-center justify-center">
                                <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                            </button>
                            <form method="POST" action="{{ route('classroom-journals.destroy', $j->id) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" onclick="return confirm('Hapus catatan jurnal kelas ini?')"
                                        class="w-8 h-8 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 flex items-center justify-center">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </form>
                        </div>
                    </div>

                    <p class="text-xs text-slate-700 dark:text-zinc-300 leading-relaxed bg-slate-50 dark:bg-zinc-950 p-3 rounded-2xl border border-slate-100 dark:border-zinc-800">
                        {{ $j->class_condition }}
                    </p>

                    @if($j->attachment_photo)
                        <a href="{{ asset('storage/' . $j->attachment_photo) }}" target="_blank" class="inline-flex items-center gap-1.5 text-[11px] font-bold text-[#009846]">
                            <i data-lucide="image" class="w-3.5 h-3.5"></i> Lihat Foto Dokumentasi
                        </a>
                    @endif
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold">
                    Belum ada catatan jurnal kelas pada periode ini.
                </div>
            @endforelse
        </div>

        @if(method_exists($journals, 'hasPages') && $journals->hasPages())
            <div class="pt-2">{{ $journals->links() }}</div>
        @endif
        </div>

        <!-- BOTTOM SHEET ADD -->
        <div x-show="openAdd" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center">
            <div @click="openAdd = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-7 border-t border-slate-200 dark:border-zinc-800 max-h-[88vh] overflow-y-auto space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Tambah Jurnal Kelas</h3>
                <form method="POST" action="{{ route('classroom-journals.store') }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <select name="classroom_id" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                        @foreach($classrooms as $cls)
                            <option value="{{ $cls->id }}" @selected($selectedClassroomId == $cls->id)>{{ $cls->name }}</option>
                        @endforeach
                    </select>
                    <select name="teacher_id" data-searchable="true" data-search-placeholder="Ketik nama guru..." class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                        <option value="">-- Guru Pengisi (Default Wali) --</option>
                        @foreach($teachers as $t)
                            <option value="{{ $t->id }}" @selected(auth()->user()->employee_id == $t->id)>{{ $t->name }}</option>
                        @endforeach
                    </select>
                    <div class="grid grid-cols-3 gap-2">
                        <input type="date" name="date" value="{{ now()->toDateString() }}" required class="h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                        <input type="time" name="start_time" value="07:30" class="h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                        <input type="time" name="end_time" value="11:30" class="h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                    </div>
                    <input type="text" name="topic" placeholder="Tema / Topik Pembelajaran" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                    <textarea name="class_condition" rows="3" required placeholder="Catatan kegiatan & kondisi kelas hari ini..." class="w-full p-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs"></textarea>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Foto Kegiatan (Opsional)</label>
                        <label for="cjPhotoInput"
                               :class="photoFileName ? 'border-[#009846]/50 bg-[#009846]/5 dark:bg-emerald-950/20' : 'border-slate-300 dark:border-zinc-700 bg-slate-50/80 dark:bg-zinc-950/60'"
                               class="flex items-center gap-3 p-3.5 rounded-2xl border-2 border-dashed cursor-pointer active:scale-[0.99] transition">
                            <span class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                                  :class="photoFileName ? 'bg-[#009846] text-white' : 'bg-[#009846]/12 text-[#009846] dark:text-emerald-400'">
                                <i data-lucide="camera" class="w-5 h-5"></i>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-extrabold text-slate-800 dark:text-slate-100 truncate" x-text="photoFileName || 'Ketuk untuk lampirkan foto kelas'"></p>
                                <p class="text-[10px] text-slate-500 dark:text-zinc-400 mt-0.5 truncate" x-text="photoFileSize ? ('Ukuran: ' + photoFileSize) : 'Format JPG, PNG, atau WEBP'"></p>
                            </div>
                            <span class="px-2.5 py-1 rounded-xl bg-white dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-[10px] font-bold text-slate-600 dark:text-zinc-300 shrink-0" x-text="photoFileName ? 'Ganti' : 'Pilih'"></span>
                        </label>
                        <input id="cjPhotoInput" type="file" name="attachment_photo" accept="image/*"
                               @change="const f = $event.target.files?.[0]; photoFileName = f ? f.name : ''; photoFileSize = f ? (f.size < 1048576 ? Math.max(1, Math.round(f.size / 1024)) + ' KB' : (f.size / 1048576).toFixed(2) + ' MB') : '';"
                               class="sr-only">
                    </div>
                    <div class="grid grid-cols-2 gap-2.5 pt-1">
                        <button type="button" @click="openAdd = false" class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 text-xs font-bold">Batal</button>
                        <button type="submit" class="h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Simpan Jurnal</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- BOTTOM SHEET EDIT -->
        <div x-show="openEdit" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center">
            <div @click="openEdit = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-7 border-t border-slate-200 dark:border-zinc-800 max-h-[88vh] overflow-y-auto space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Edit Jurnal Kelas</h3>
                <form method="POST" :action="'{{ url('/classroom-journals') }}/' + editItem.id" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <select name="classroom_id" x-model="editItem.classroom_id" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                        @foreach($classrooms as $cls)
                            <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                        @endforeach
                    </select>
                    <select name="teacher_id" x-model="editItem.teacher_id" data-searchable="true" data-search-placeholder="Ketik nama guru..." class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                        @foreach($teachers as $t)
                            <option value="{{ $t->id }}">{{ $t->name }}</option>
                        @endforeach
                    </select>
                    <div class="grid grid-cols-3 gap-2">
                        <input type="date" name="date" x-model="editItem.date" required class="h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                        <input type="time" name="start_time" x-model="editItem.start_time" class="h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                        <input type="time" name="end_time" x-model="editItem.end_time" class="h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                    </div>
                    <input type="text" name="topic" x-model="editItem.topic" placeholder="Tema / Topik Pembelajaran" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                    <textarea name="class_condition" x-model="editItem.class_condition" rows="3" required class="w-full p-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs"></textarea>
                    <div class="grid grid-cols-2 gap-2.5 pt-1">
                        <button type="button" @click="openEdit = false" class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 text-xs font-bold">Batal</button>
                        <button type="submit" class="h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Perbarui</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-mobile-layout>
