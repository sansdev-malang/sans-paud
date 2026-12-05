<x-mobile-layout :title="'Data Pegawai'" :subtitle="$totalPegawai . ' pegawai aktif'">
    <div class="p-4 space-y-4" x-data="{
        previewPhoto: null,
        openPhotoPreview(url, name = 'Pegawai', meta = '') {
            if (!url) return;
            this.previewPhoto = { url, name, meta };
        }
    }">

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
                @php
                    $rawEmpPhoto = trim((string) ($emp->photo ?? ''));
                    $empPhotoUrl = $rawEmpPhoto !== ''
                        ? (preg_match('#^https?://#i', $rawEmpPhoto)
                            ? $rawEmpPhoto
                            : (str_contains($rawEmpPhoto, 'photos/')
                                ? '/storage/' . ltrim($rawEmpPhoto, '/')
                                : '/storage/photos/' . ltrim($rawEmpPhoto, '/')))
                        : null;
                @endphp
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-3 min-w-0">
                            @if($empPhotoUrl)
                                <button type="button"
                                        @click="openPhotoPreview(@js($empPhotoUrl), @js($emp->name), @js(($emp->position ?? '-') . ' • NIY ' . ($emp->niy ?? '-')))"
                                        class="shrink-0 rounded-2xl overflow-hidden border border-slate-200/70 dark:border-zinc-800 focus:outline-none active:scale-95 transition-transform"
                                        title="Lihat foto profil">
                                    <img src="{{ $empPhotoUrl }}" alt="{{ $emp->name }}" class="w-10 h-10 object-cover">
                                </button>
                            @else
                                <div class="w-10 h-10 rounded-2xl bg-[#009846]/12 text-[#009846] font-extrabold text-xs flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($emp->name, 0, 2)) }}
                                </div>
                            @endif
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

        <!-- POPUP PREVIEW FOTO PROFIL PEGAWAI (LIGHTBOX) -->
        <template x-teleport="body">
            <div x-show="previewPhoto" x-cloak @keydown.escape.window="previewPhoto = null"
                 class="fixed inset-0 z-[110] flex items-center justify-center p-4 bg-slate-950/85 backdrop-blur-xs"
                 @click.self="previewPhoto = null">
                <div class="relative w-full max-w-sm bg-zinc-900 border border-zinc-800 rounded-3xl overflow-hidden shadow-2xl">
                    <button type="button" @click="previewPhoto = null"
                            class="absolute top-3 right-3 z-10 w-9 h-9 rounded-full bg-black/60 text-white flex items-center justify-center">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                    <img :src="previewPhoto?.url" :alt="previewPhoto?.name" class="w-full max-h-[70vh] object-contain bg-black">
                    <div class="p-4 bg-zinc-900 text-white">
                        <p class="text-sm font-extrabold truncate" x-text="previewPhoto?.name"></p>
                        <p class="text-[11px] text-zinc-400 truncate mt-0.5" x-text="previewPhoto?.meta"></p>
                    </div>
                </div>
            </div>
        </template>
    </div>
</x-mobile-layout>
