@extends('layouts.app')
@section('title', 'Tambah Pengiriman')

@section('content')
<div x-data="shipmentForm()" @pageshow.window="submitting = false" class="max-w-3xl">
    <div x-show="restored" x-cloak class="mb-4 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 px-4 py-3 text-sm flex items-center justify-between gap-3">
        <span>Data yang belum sempat disimpan dipulihkan dari perangkat ini. Lampiran PO perlu dipilih ulang.</span>
        <button type="button" @click="discardDraft()" class="text-xs underline shrink-0">Buang &amp; mulai baru</button>
    </div>

    <form action="{{ route('shipments.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6" @submit="beforeSubmit">
        @csrf

        <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-6 space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nomor PO</label>
                    <input type="text" name="po_number" required value="{{ old('po_number') }}"
                           class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500" placeholder="PO-2026-0231">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal kirim</label>
                    <input type="date" name="delivery_date" required value="{{ old('delivery_date') }}"
                           class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama proyek</label>
                <input type="text" name="project_name" required maxlength="150" value="{{ old('project_name') }}"
                       class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500" placeholder="Nama proyek">
            </div>

            {{-- Nama customer dengan autocomplete dari database client --}}
            <div class="relative" @click.outside="showSuggest = false">
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama customer (PT/Perorangan)</label>
                <input type="text" name="client_name" required maxlength="150" autocomplete="off"
                       x-model="clientName"
                       @input.debounce.250ms="searchClients()"
                       @focus="searchClients()"
                       @keydown.escape="showSuggest = false"
                       class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500"
                       placeholder="Contoh: PT Maju Jaya / Budi Santoso">
                <ul x-show="showSuggest && suggestions.length" x-cloak
                    class="absolute z-20 mt-1 w-full bg-white border border-slate-200 rounded-lg shadow-md max-h-56 overflow-y-auto text-sm">
                    <template x-for="name in suggestions" :key="name">
                        <li>
                            <button type="button" @click="pickClient(name)"
                                    class="w-full text-left px-3 py-2 hover:bg-slate-50" x-text="name"></button>
                        </li>
                    </template>
                </ul>
                <p class="text-xs text-slate-400 mt-1">Ketik minimal 2 huruf untuk melihat customer yang sudah pernah dipakai. Customer baru otomatis tersimpan.</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Alamat pengiriman</label>
                <input type="text" name="delivery_address" required maxlength="255" value="{{ old('delivery_address') }}"
                       class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500" placeholder="Alamat lengkap">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama penerima (opsional)</label>
                    <input type="text" name="receiver_name" maxlength="100" value="{{ old('receiver_name') }}"
                           class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500" placeholder="Nama orang yang menerima barang">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">No. telp penerima (opsional)</label>
                    <input type="tel" name="receiver_phone" inputmode="tel" maxlength="30" value="{{ old('receiver_phone') }}"
                           class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500" placeholder="08xxxxxxxxxx">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">No. telp customer (opsional)</label>
                <input type="tel" name="customer_phone" inputmode="tel" maxlength="30" value="{{ old('customer_phone') }}"
                       class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500" placeholder="08xxxxxxxxxx">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Daftar barang</label>
                <div class="space-y-2">
                    <template x-for="(row, idx) in items" :key="idx">
                        <div class="grid grid-cols-1 sm:grid-cols-[2fr_100px_80px_32px] gap-2">
                            <div>
                                <label class="block text-xs text-slate-400 mb-1">Nama barang</label>
                                <input type="text" required :name="`items[${idx}][product_name]`" x-model="row.product_name"
                                       class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500" placeholder="Contoh: Pipa PVC 3 inch">
                            </div>
                            <div>
                                <label class="block text-xs text-slate-400 mb-1">Satuan</label>
                                <input type="text" required :name="`items[${idx}][unit]`" x-model="row.unit"
                                       class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500" placeholder="pcs, box, dll">
                            </div>
                            <div>
                                <label class="block text-xs text-slate-400 mb-1">Qty</label>
                                <input type="number" :name="`items[${idx}][quantity]`" x-model="row.quantity" min="1" required
                                       class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500" placeholder="Qty">
                            </div>
                            <div class="flex items-end">
                                <button type="button" @click="items.splice(idx, 1)" class="w-full text-rose-500 hover:text-rose-700 text-sm py-2" title="Hapus baris">✕</button>
                            </div>
                        </div>
                    </template>
                </div>
                <button type="button" @click="addRow"
                        class="mt-2 text-sm text-blue-600 hover:underline">+ Tambah baris barang</button>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Catatan (opsional)</label>
                <textarea name="notes" rows="2" class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500" placeholder="Contoh: mohon kirim pagi hari">{{ old('notes') }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Lampiran dokumen PO (opsional)</label>
                <input type="file" name="po_document" accept=".pdf,.jpg,.jpeg,.png" class="text-sm w-full">
                <p class="text-xs text-slate-400 mt-1">Format: PDF, JPG, PNG (max 5MB)</p>
            </div>
        </div>

        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
            <button type="submit" name="submit_action" value="draft"
                    class="w-full sm:w-auto border border-slate-300 text-sm font-medium px-4 py-2.5 rounded-lg hover:bg-slate-50">
                Simpan sebagai draft
            </button>
            <button type="submit" name="submit_action" value="submit"
                    class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg">
                Ajukan ke Admin
            </button>
        </div>
    </form>
</div>

@php
    // Pulihkan daftar barang dari input lama (setelah validasi gagal), kalau tidak ada pakai 1 baris kosong
    $oldItems = old('items');
    $initialItems = is_array($oldItems) && count($oldItems) > 0
        ? collect($oldItems)
            ->filter(fn ($i) => is_array($i))
            ->map(fn ($i) => [
                'product_name' => (string) ($i['product_name'] ?? ''),
                'unit'         => (string) ($i['unit'] ?? ''),
                'quantity'     => $i['quantity'] ?? 1,
            ])
            ->values()
            ->all()
        : [['product_name' => '', 'unit' => '', 'quantity' => 1]];
@endphp

<script>
function shipmentForm() {
    return {
        items: @js($initialItems),
        submitting: false,

        clientName: @js(old('client_name', '')),
        suggestions: [],
        showSuggest: false,

        restored: false,
        draftKey: 'shipment_draft_create_{{ auth()->id() }}',
        hasOld: @js(old('po_number') !== null),

        init() {
            if (!this.hasOld) this.restoreDraft();
            this.$watch('items', () => this.saveDraft());
            this.$watch('clientName', () => this.saveDraft());
            this.$el.addEventListener('input', () => this.saveDraft());
        },

        saveDraft() {
            clearTimeout(this._t);
            this._t = setTimeout(() => {
                try {
                    const fields = {};
                    this.$el.querySelectorAll('input[name], textarea[name]').forEach(el => {
                        if (el.type === 'file' || el.name.startsWith('_') || el.name.startsWith('items[') || el.name === 'client_name') return;
                        fields[el.name] = el.value;
                    });
                    localStorage.setItem(this.draftKey, JSON.stringify({
                        fields, items: this.items, clientName: this.clientName, at: Date.now(),
                    }));
                } catch (e) {}
            }, 400);
        },

        restoreDraft() {
            try {
                const raw = localStorage.getItem(this.draftKey);
                if (!raw) return;
                const d = JSON.parse(raw);
                if (Date.now() - d.at > 7 * 86400000) { localStorage.removeItem(this.draftKey); return; }
                Object.entries(d.fields || {}).forEach(([n, v]) => {
                    const el = this.$el.querySelector(`[name="${n}"]`);
                    if (el) el.value = v;
                });
                if (Array.isArray(d.items) && d.items.length) this.items = d.items;
                if (d.clientName) this.clientName = d.clientName;
                this.restored = true;
            } catch (e) {}
        },

        discardDraft() {
            try { localStorage.removeItem(this.draftKey); } catch (e) {}
            location.reload();
        },

        searchClients() {
            const term = this.clientName.trim();
            if (term.length < 2) {
                this.suggestions = [];
                this.showSuggest = false;
                return;
            }

            fetch(@js(route('clients.search')) + '?q=' + encodeURIComponent(term), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            })
                .then(r => r.ok ? r.json() : [])
                .then(list => {
                    if (term !== this.clientName.trim()) return;
                    this.suggestions = list;
                    const exact = list.length === 1 && list[0].toLowerCase() === term.toLowerCase();
                    this.showSuggest = list.length > 0 && !exact;
                })
                .catch(() => { this.suggestions = []; this.showSuggest = false; });
        },

        pickClient(name) {
            this.clientName = name;
            this.suggestions = [];
            this.showSuggest = false;
        },

        addRow() {
            this.items.push({ product_name: '', unit: '', quantity: 1 });
        },

        beforeSubmit(e) {
            if (this.submitting) {
                e.preventDefault();
                return;
            }

            if (this.items.length === 0) {
                alert('Tambahkan minimal satu barang.');
                e.preventDefault();
                return;
            }

            const file = e.target.querySelector('input[name="po_document"]')?.files?.[0];
            if (file && file.size > 5 * 1024 * 1024) {
                alert('File PO lebih dari 5MB. Pilih file yang lebih kecil.');
                e.preventDefault();
                return;
            }

            this.submitting = true;
        },
    }
}
</script>
@endsection