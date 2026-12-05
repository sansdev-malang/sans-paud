<x-mobile-layout :title="'Data Pegawai'" :subtitle="$totalPegawai . ' pegawai aktif'">
    <div class="p-4 space-y-4">

        <!-- HERO STATS -->
        <section class="rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 shadow-lg shadow-[#009846]/20 grid grid-cols-4 gap-2 text-center">
            <div><span class="block text-[10px] text-emerald-100">Total</span><span class="text-base font-extrabold">{{ $totalPegawai }}</span></div>
            <div><span class="block text-[10px] text-emerald-100">Guru</span><span class="text-base font-extrabold">{{ $totalGuru }}</span></div>
            <div><span class="block text-[10px] text-emerald-100">Staf</span><span class="text-base font-extrabold">{{ $totalStaf }}</span></div>
            <div><span class="block text-[10px] text-emerald-100">Manaj.</span><span class="text-base font-extrabold">{{ $totalManajemen }}</span></div>
        </section>

        <!-- SEARCH & FILTER -->
        <form method="GET" action="{{ route('employees.index') }}" class="space-y-2">
            <div class="flex gap-2">
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama, NIY, email..."
                       class="flex-1 h-11 px-4 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs">
                <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] text-white text-xs font-bold shrink-0">Cari</button>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <select name="employee_type_id" onchange="this.form.submit()" class="h-10 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                    <option value="">Semua Tipe</option>
                    @foreach($employeeTypes as $et)
                        <option value="{{ $et->id }}" @selected(request('employee_type_id') == $et->id)>{{ $et->name }}</option>
                    @endforeach
                </select>
                <select name="position" onchange="this.form.submit()" class="h-10 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                    <option value="">Semua Jabatan</option>
                    @foreach($positions as $pos)
                        <option value="{{ $pos }}" @selected(request('position') === $pos)>{{ $pos }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        <!-- LIST -->
        <div class="space-y-2.5">
            @forelse($employees as $emp)
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-2xl bg-[#009846]/12 text-[#009846] font-extrabold text-xs flex items-center justify-center shrink-0">
                                {{ strtoupper(substr($emp->name, 0, 2)) }}
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $emp->name }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">{{ $emp->position ?? '-' }} &bull; NIY {{ $emp->niy ?? '-' }}</p>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400 shrink-0">
                            {{ $emp->employeeType?->name ?? 'Pegawai' }}
                        </span>
                    </div>
                    @if($emp->phone || $emp->email)
                        <div class="flex items-center justify-between gap-2 text-[11px] text-slate-500 pt-1 border-t border-slate-100 dark:border-zinc-800">
                            <span class="truncate">{{ $emp->email ?? '-' }}</span>
                            @if($emp->phone)
                                <a href="tel:{{ $emp->phone }}" class="font-bold text-[#009846] shrink-0">{{ $emp->phone }}</a>
                            @endif
                        </div>
                    @endif
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold">
                    Tidak ada data pegawai.
                </div>
            @endforelse
        </div>

        @if($employees->hasPages())
            <div class="pt-2">{{ $employees->links() }}</div>
        @endif
    </div>
</x-mobile-layout>
