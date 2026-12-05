<x-mobile-layout :title="'Buku Induk Alumni'" :subtitle="$alumniList->total() . ' lulusan'">
    <div class="p-4 space-y-4">

        <!-- HERO -->
        <section class="rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 shadow-lg shadow-[#009846]/20 flex items-center justify-between">
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Alumni PAUD</span>
                <p class="text-2xl font-extrabold mt-0.5">{{ $alumniList->total() }} Lulusan</p>
            </div>
            <a href="{{ route('alumni.export.excel', request()->query()) }}" class="h-9 px-3.5 rounded-xl bg-white text-[#009846] text-xs font-extrabold flex items-center gap-1.5">
                <i data-lucide="download" class="w-3.5 h-3.5"></i> Excel
            </a>
        </section>

        <!-- SEARCH & FILTER -->
        <form method="GET" action="{{ route('alumni.index') }}" class="grid grid-cols-2 gap-2">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama alumni..."
                   class="h-10 px-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs">
            <select name="academic_year_id" onchange="this.form.submit()" class="h-10 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                <option value="all">Semua T.A</option>
                @foreach($academicYears as $ay)
                    <option value="{{ $ay->id }}" @selected($selectedYearId == $ay->id)>{{ $ay->name }}</option>
                @endforeach
            </select>
        </form>

        <!-- LIST -->
        <div class="space-y-2.5">
            @forelse($alumniList as $alm)
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 flex items-center justify-between gap-2 shadow-2xs">
                    <div class="min-w-0">
                        <p class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $alm->full_name }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400">NIS {{ $alm->nis ?? '-' }} &bull; {{ $alm->classroom?->name ?? ($alm->sub_unit ?? 'PAUD') }}</p>
                    </div>
                    <form method="POST" action="{{ route('alumni.restore', $alm->id) }}" class="m-0 shrink-0">
                        @csrf
                        <button type="submit" onclick="return confirm('Pulihkan {{ addslashes($alm->full_name) }} menjadi murid aktif kembali?')"
                                class="px-3 py-1.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-700 text-[11px] font-bold">
                            Pulihkan
                        </button>
                    </form>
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
</x-mobile-layout>
