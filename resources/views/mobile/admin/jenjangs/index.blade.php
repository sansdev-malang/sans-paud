<x-mobile-layout title="Jenjang Pendidikan" subtitle="Master Unit Layanan PAUD" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-4" x-data="{
        showModal: false,
        editId: null,
        saving: false,
        errMsg: '',
        form: { name: '', code: '', order: '', is_active: true, description: '' },
        openNew() {
            this.editId = null; this.errMsg = '';
            this.form = { name: '', code: '', order: '', is_active: true, description: '' };
            this.showModal = true;
        },
        openEdit(j) {
            this.editId = j.id; this.errMsg = '';
            this.form = { name: j.name || '', code: j.code || '', order: j.order || '', is_active: !!j.is_active, description: j.description || '' };
            this.showModal = true;
        },
        async submitForm() {
            this.saving = true; this.errMsg = '';
            const url = this.editId ? '{{ url('jenjangs') }}/' + this.editId : '{{ route('jenjangs.store') }}';
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify(this.form)
            });
            const data = await res.json();
            this.saving = false;
            if (res.ok && data.success) { location.reload(); }
            else { this.errMsg = data.message || 'Gagal menyimpan jenjang.'; }
        },
        async postAction(url, confirmMsg = null) {
            if (confirmMsg && !confirm(confirmMsg)) return;
            const res = await fetch(url, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });
            const data = await res.json();
            if (res.ok && data.success) location.reload();
            else alert(data.message || 'Gagal memproses.');
        }
    }">

        <div class="grid grid-cols-2 gap-2.5">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3">
                <p class="text-[10px] text-slate-500 uppercase font-semibold">Total Jenjang</p>
                <p class="text-xl font-extrabold font-mono text-slate-900 dark:text-white">{{ $stats['total_jenjang'] }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3">
                <p class="text-[10px] text-emerald-600 dark:text-emerald-400 uppercase font-semibold">Jenjang Aktif</p>
                <p class="text-xl font-extrabold font-mono text-[#009846] dark:text-emerald-400">{{ $stats['active_jenjang'] }}</p>
            </div>
        </div>

        <button type="button" @click="openNew()"
            class="w-full h-10 rounded-xl bg-[#009846] text-white text-xs font-bold inline-flex items-center justify-center gap-1.5 shadow-sm cursor-pointer">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Jenjang</span>
        </button>

        <div class="space-y-2.5">
            @forelse($jenjangs as $j)
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-3.5 shadow-xs space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <h4 class="text-xs font-bold text-slate-900 dark:text-white">{{ $j->name }}</h4>
                                @if($j->code)
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-mono text-slate-600 dark:text-slate-300">{{ $j->code }}</span>
                                @endif
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5">{{ $j->description ?: 'Tanpa keterangan' }}</p>
                        </div>
                        <button type="button" @click="postAction('{{ route('jenjangs.toggle-status', $j->id) }}')"
                            class="px-2.5 py-1 rounded-full text-[10px] font-bold shrink-0 cursor-pointer {{ $j->is_active ? 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400' : 'bg-slate-100 dark:bg-zinc-800 text-slate-500 dark:text-zinc-400' }}">
                            {{ $j->is_active ? 'Aktif' : 'Non-aktif' }}
                        </button>
                    </div>
                    <div class="flex items-center justify-end gap-1.5 pt-2 border-t border-slate-100 dark:border-slate-800 text-[11px]">
                        <button type="button" @click="openEdit(@js($j))"
                            class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-semibold cursor-pointer">Edit</button>
                        <button type="button" @click="postAction('{{ route('jenjangs.destroy-custom', $j->id) }}', 'Hapus Jenjang {{ $j->name }}?')"
                            class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-600 font-semibold cursor-pointer">Hapus</button>
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-8 text-center text-xs text-slate-400">Belum ada data jenjang.</div>
            @endforelse
        </div>

        <div x-show="showModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-end justify-center">
            <div @click.outside="showModal = false" class="bg-white dark:bg-slate-900 w-full max-w-lg rounded-t-3xl p-4 space-y-3 text-xs">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white" x-text="editId ? 'Edit Jenjang' : 'Tambah Jenjang'"></h3>
                    <button type="button" @click="showModal = false" class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500"><i data-lucide="x" class="w-4 h-4"></i></button>
                </div>
                <p x-show="errMsg" class="p-2 rounded-xl bg-rose-50 text-rose-600 font-semibold" x-text="errMsg"></p>
                <form @submit.prevent="submitForm()" class="space-y-2.5">
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Jenjang *</label>
                        <input type="text" x-model="form.name" required class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Kode</label>
                            <input type="text" x-model="form.code" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Urutan</label>
                            <input type="number" x-model="form.order" min="1" max="99" class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Keterangan</label>
                        <textarea x-model="form.description" rows="2" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800"></textarea>
                    </div>
                    <label class="flex items-center gap-2 font-medium text-slate-700 dark:text-slate-300">
                        <input type="checkbox" x-model="form.is_active" class="rounded text-[#009846]">
                        <span>Aktif Operasional</span>
                    </label>
                    <button type="submit" :disabled="saving" class="w-full h-10 rounded-xl bg-[#009846] text-white font-bold cursor-pointer" x-text="saving ? 'Menyimpan...' : 'Simpan Jenjang'"></button>
                </form>
            </div>
        </div>
    </div>
</x-mobile-layout>
