<x-mobile-layout :title="'DDTK & SDIDTK'" :subtitle="($selectedClassroom?->name ?? 'Kelompok') . ' • ' . ($availablePeriods[$selectedPeriod] ?? $selectedPeriod)">
    <div class="p-4 space-y-4" data-ajax-scope>

        <!-- SUMMARY HERO -->
        <section data-ajax-sync="hero" class="rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 shadow-lg shadow-[#009846]/20 grid grid-cols-3 gap-2 text-center">
            <div><span class="block text-[10px] text-emerald-100">Siswa</span><span class="text-lg font-extrabold">{{ $totalStudents }}</span></div>
            <div><span class="block text-[10px] text-emerald-100">Terisi DDTK</span><span class="text-lg font-extrabold">{{ $ddtkCount }}</span></div>
            <div><span class="block text-[10px] text-emerald-100">SDIDTK</span><span class="text-lg font-extrabold">{{ $sdidtkCount }}</span></div>
        </section>

        <!-- MODE TABS -->
        <div data-ajax-links data-ajax-sync="tabs" class="grid grid-cols-2 gap-2 bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 p-1.5 rounded-2xl">
            <a href="{{ route('student-ddtk.index', array_merge(request()->query(), ['tab' => 'inputDDTK'])) }}"
               class="h-10 rounded-xl text-xs font-extrabold flex items-center justify-center {{ $activeTab !== 'inputSDIDTK' ? 'bg-[#009846] text-white' : 'text-slate-600 dark:text-zinc-300' }}">
                Antropometri (DDTK)
            </a>
            <a href="{{ route('student-ddtk.index', array_merge(request()->query(), ['tab' => 'inputSDIDTK'])) }}"
               class="h-10 rounded-xl text-xs font-extrabold flex items-center justify-center {{ $activeTab === 'inputSDIDTK' ? 'bg-[#009846] text-white' : 'text-slate-600 dark:text-zinc-300' }}">
                Screening (SDIDTK)
            </a>
        </div>

        <!-- FILTERS -->
        <form method="GET" action="{{ route('student-ddtk.index') }}" class="grid grid-cols-2 gap-2">
            <span data-ajax-sync="tab-hidden">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
            </span>
            <select name="classroom_id" onchange="this.form.submit()" class="h-11 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                @foreach($classrooms as $cls)
                    <option value="{{ $cls->id }}" @selected($selectedClassroomId == $cls->id)>{{ $cls->name }}</option>
                @endforeach
            </select>
            <select name="period" onchange="this.form.submit()" class="h-11 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                @foreach($availablePeriods as $pKey => $pLabel)
                    <option value="{{ $pKey }}" @selected($selectedPeriod === $pKey)>{{ $pLabel }}</option>
                @endforeach
            </select>
        </form>

        <div data-ajax-results class="space-y-3">
        @if($activeTab === 'inputSDIDTK')
            <form method="POST" action="{{ route('student-ddtk.store-sdidtk') }}" class="space-y-3">
                @csrf
                <input type="hidden" name="classroom_id" value="{{ $selectedClassroomId }}">
                <input type="hidden" name="period" value="{{ $selectedPeriod }}">
                <input type="hidden" name="date" value="{{ $selectedDate }}">

                @foreach($students as $st)
                    @php $r = $existingRecords[$st->id] ?? null; @endphp
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-2.5">
                        <p class="text-xs font-extrabold text-slate-900 dark:text-white">{{ $st->full_name }}</p>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" name="sdidtk[{{ $st->id }}][visus_right]" value="{{ $r->visus_right ?? '' }}" placeholder="Visus Kanan" class="h-10 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                            <input type="text" name="sdidtk[{{ $st->id }}][visus_left]" value="{{ $r->visus_left ?? '' }}" placeholder="Visus Kiri" class="h-10 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <select name="sdidtk[{{ $st->id }}][kpsp_result]" class="h-10 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                                <option value="">KPSP...</option>
                                <option value="Sesuai" @selected(($r->kpsp_result ?? '') === 'Sesuai')>Sesuai (S)</option>
                                <option value="Meragukan" @selected(($r->kpsp_result ?? '') === 'Meragukan')>Meragukan (M)</option>
                                <option value="Penyimpangan" @selected(($r->kpsp_result ?? '') === 'Penyimpangan')>Penyimpangan (P)</option>
                            </select>
                            <input type="text" name="sdidtk[{{ $st->id }}][dental_health]" value="{{ $r->dental_health ?? '' }}" placeholder="Gigi & Mulut" class="h-10 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                        </div>
                        <input type="text" name="sdidtk[{{ $st->id }}][notes]" value="{{ $r->notes ?? '' }}" placeholder="Catatan kesehatan..." class="w-full h-10 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                    </div>
                @endforeach

                @if($students->isNotEmpty())
                    <button type="submit" class="w-full h-12 rounded-2xl bg-[#009846] text-white text-sm font-extrabold shadow-lg shadow-[#009846]/25">
                        Simpan Screening SDIDTK
                    </button>
                @endif
            </form>
        @else
            <form method="POST" action="{{ route('student-ddtk.store-ddtk') }}" class="space-y-3">
                @csrf
                <input type="hidden" name="classroom_id" value="{{ $selectedClassroomId }}">
                <input type="hidden" name="period" value="{{ $selectedPeriod }}">
                <input type="hidden" name="date" value="{{ $selectedDate }}">

                @foreach($students as $st)
                    @php $r = $existingRecords[$st->id] ?? null; @endphp
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-2.5">
                        <p class="text-xs font-extrabold text-slate-900 dark:text-white">{{ $st->full_name }}</p>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="number" step="0.1" name="ddtk[{{ $st->id }}][height]" value="{{ $r->height ?? '' }}" placeholder="TB (cm)" class="h-10 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                            <input type="number" step="0.1" name="ddtk[{{ $st->id }}][weight]" value="{{ $r->weight ?? '' }}" placeholder="BB (kg)" class="h-10 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                            <input type="number" step="0.1" name="ddtk[{{ $st->id }}][head_circumference]" value="{{ $r->head_circumference ?? '' }}" placeholder="LK (cm)" class="h-10 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                            <input type="number" step="0.1" name="ddtk[{{ $st->id }}][arm_circumference]" value="{{ $r->arm_circumference ?? '' }}" placeholder="LILA (cm)" class="h-10 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">
                        </div>
                    </div>
                @endforeach

                @if($students->isNotEmpty())
                    <button type="submit" class="w-full h-12 rounded-2xl bg-[#009846] text-white text-sm font-extrabold shadow-lg shadow-[#009846]/25">
                        Simpan Pengukuran DDTK
                    </button>
                @endif
            </form>
        @endif
        </div>
    </div>
</x-mobile-layout>
