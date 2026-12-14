@extends('layouts.app')
@section('title', 'Edit Pengiriman — ' . $shipment->shipment_no)

@section('content')
@php
    $inPlace = $shipment->isInPlaceEditFor(auth()->user());
    $dateLocked = $shipment->status === 'dikirim';
@endphp
<div x-data="shipmentForm()" @pageshow.window="submitting = false" class="max-w-3xl">

    @if($inPlace)
        <div class="mb-4 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 px-4 py-3 text-sm">
            <p class="font-medium mb-1">Status pengiriman tidak berubah</p>
            <p>Perubahan langsung tersimpan pada pengiriman berstatus "{{ $shipment->statusLabel() }}". Tidak perlu persetujuan ulang: Admin dan pihak terkait otomatis diberi notifikasi, dan semua perubahan tercatat di Activity Log.</p>
        </div>
    @endif

    @if($shipment->status === 'ditolak')
        <div class="mb-4 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 px-4 py-3 text-sm">
            <p class="font-medium mb-1">Pengiriman ini ditolak Admin</p>
            <p>{{ $shipment->rejection_reason }}</p>
            <p class="text-rose-500 mt-1">Perbaiki data di bawah lalu klik "Ajukan Ulang ke Admin".</p>
        </div>
    @endif

    @if($shipment->status === 'disetujui' && ! $inPlace)
        <div class="mb-4 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 px-4 py-3 text-sm">
            <p class="font-medium mb-1">Pengiriman ini sudah disetujui Admin</p>
            <p>Jika Anda menyimpan perubahan, status kembali ke "Menunggu Konfirmasi Admin" dan harus disetujui ulang. Pabrik/Gudang akan diberi tahu.</p>
        </div>
    @endif

    <form action="{{ route('shipments.update', $shipment) }}" method="POST" enctype="multipart/form-data" class="space-y-6" @submit="beforeSubmit">
        @csrf
        @method('PUT')

        <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-6 space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nomor PO</label>
                    <input type="text" name="po_number" required value="{{ old('po_number', $shipment->po_number) }}"
                           class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500" placeholder="PO-2026-0231">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal kirim</label>
                    <input type="date" name="delivery_date" required
                           value="{{ $dateLocked ? $shipment->delivery_date->format('Y-m-d') : old('delivery_date', $shipment->delivery_date->format('Y-m-d')) }}"
                           @readonly($dateLocked)
                           class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500 {{ $dateLocked ? 'bg-slate-100 text-slate-500 cursor-not-allowed' : '' }}">
                    @if($dateLocked)
                        <p class="text-xs text-slate-400 mt-1">
                            Dikunci karena barang sudah dikirim (ini tanggal kirim sebenarnya).
                            @if($shipment->original_delivery_date)
                                Tanggal rencana awal: {{ $shipment->original_delivery_date->format('d M Y') }}.
                            @endif
                        </p>
                    @endif
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama proyek</label>
                <input type="text" name="project_name" required maxlength="150" value="{{ old('project_name', $shipment->project_name) }}"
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
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Alamat pengiriman</label>
                <input type="text" name="delivery_address" required maxlength="255"
                       value="{{ old('delivery_address', $shipment->delivery_address ?: $shipment->address?->address) }}"
                       class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500" placeholder="Alamat lengkap">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama penerima (opsional)</label>
                    <input type="text" name="receiver_name" maxlength="100" value="{{ old('receiver_name', $shipment->receiver_name) }}"
                           class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500" placeholder="Nama orang yang menerima barang">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">No. telp penerima (opsional)</label>
                    <input type="tel" name="receiver_phone" inputmode="tel" maxlength="30" value="{{ old('receiver_phone', $shipment->receiver_phone) }}"
                           class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500" placeholder="08xxxxxxxxxx">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">No. telp customer (opsional)</label>
                <input type="tel" name="customer_phone" inputmode="tel" maxlength="30" value="{{ old('customer_phone', $shipment->customer_phone) }}"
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
                <textarea name="notes" rows="2" class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500">{{ old('notes', $shipment->notes) }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Lampiran dokumen PO (opsional)</label>
                @if($shipment->poDocument)
                    <p class="text-xs text-slate-400 mb-1">Sudah ada: {{ $shipment->poDocument->original_name }} — unggah file baru untuk menggantinya.</p>
                @endif
                <input type="file" name="po_document" accept=".pdf,.jpg,.jpeg,.png" class="text-sm w-full">
                <p class="text-xs text-slate-400 mt-1">Format: PDF, JPG, PNG (max 5MB)</p>
            </div>
        </div>

        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
            <a href="{{ route('shipments.show', $shipment) }}" class="text-sm text-slate-500 text-center px-4 py-2.5">Batal</a>

            @if($inPlace)
                <button type="submit" name="submit_action" value="save"
                        class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg">
                    Simpan Perubahan
                </button>
            @else
            {{-- Pengiriman yang sudah disetujui wajib diajukan ulang, jadi tidak ada opsi draft --}}
            @if($shipment->status !== 'disetujui')
                <button type="submit" name="submit_action" value="draft"
                        class="w-full sm:w-auto border border-slate-300 text-sm font-medium px-4 py-2.5 rounded-lg hover:bg-slate-50">
                    Simpan sebagai draft
                </button>
            @endif

            <button type="submit" name="submit_action" value="submit"
                    class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg">
                {{ match($shipment->status) {
                    'ditolak' => 'Ajukan Ulang ke Admin',
                    'disetujui' => 'Simpan & Minta Persetujuan Ulang',
                    default => 'Ajukan ke Admin',
                } }}
            </button>
            @endif
        </div>
    </form>
</div>

@php
    $dbItems = $shipment->items
        ->map(fn ($i) => [
            'product_name' => $i->product_name,
            'unit' => $i->unit,
            'quantity' => $i->quantity,
        ])
        ->values()
        ->all();

    // Prioritaskan input lama (setelah validasi gagal), fallback ke data di database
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
        : $dbItems;
@endphp

<script>
function shipmentForm() {
    return {
        items: @js($initialItems),
        submitting: false,

        clientName: @js(old('client_name', $shipment->client->name)),
        suggestions: [],
        showSuggest: false,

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