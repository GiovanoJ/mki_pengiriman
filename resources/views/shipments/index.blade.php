@extends('layouts.app')
@section('title', 'Pengiriman')

@section('content')
@php
    $advancedKeys = ['created_from', 'created_to', 'delivery_from', 'delivery_to', 'sales_id', 'approved_by', 'project_name'];
    $activeAdvanced = collect($advancedKeys)->filter(fn ($k) => request()->filled($k))->count();
    $hasFilters = $activeAdvanced > 0 || request()->filled('q') || request()->filled('status');
    $inputClass = 'w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500';
@endphp

{{-- Aksi: unduh & buat pengiriman --}}
{{-- Baris ini "relative" supaya di mobile panel unduh selebar baris (tidak terpotong); di sm+ panel menempel ke tombol --}}
<div class="relative flex items-center justify-end gap-2 mb-3">
    <div x-data="{ open: false }" class="flex-1 sm:flex-none sm:relative">
        <button type="button" @click="open = !open" class="w-full sm:w-auto text-sm border border-slate-300 rounded-lg px-3 py-2 hover:bg-slate-50">
            Unduh data ▾
        </button>
        <div x-show="open" @click.outside="open = false" x-cloak
             class="absolute inset-x-0 top-full mt-1 sm:inset-x-auto sm:right-0 sm:w-80 z-20 bg-white border border-slate-200 rounded-xl shadow-lg text-sm p-4 space-y-4 max-h-[75vh] overflow-y-auto">

            <div class="flex items-center justify-between">
                <p class="font-medium text-slate-800">Unduh data pengiriman</p>
                <button type="button" @click="open = false" class="text-slate-400 hover:text-slate-600 sm:hidden" aria-label="Tutup">✕</button>
            </div>

            @if(auth()->user()->isAdmin() || auth()->user()->isSuperAdmin())
                <div>
                    <label class="block text-xs text-slate-500 mb-1">Sales</label>
                    <select id="export-sales-filter" class="{{ $inputClass }}">
                        <option value="">Semua Sales</option>
                        @foreach($salesUsers as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>

                @if(auth()->user()->isSuperAdmin())
                    <div>
                        <label class="block text-xs text-slate-500 mb-1">Admin</label>
                        <select id="export-admin-filter" class="{{ $inputClass }}">
                            <option value="">Semua Admin</option>
                            @foreach($adminUsers as $a)
                                <option value="{{ $a->id }}">{{ $a->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            @endif

            <div>
                <label class="block text-xs text-slate-500 mb-1">Interval tanggal buat pengiriman</label>
                <div class="grid grid-cols-1 min-[400px]:grid-cols-2 gap-2">
                    <div class="min-w-0">
                        <span class="block text-[11px] text-slate-400 mb-0.5">Dari</span>
                        <input type="date" id="export-date-from"
                               class="block w-full min-w-0 rounded-lg border border-slate-300 text-sm px-2 py-2 focus:border-blue-500 focus:ring-blue-500">
                    </div>
                    <div class="min-w-0">
                        <span class="block text-[11px] text-slate-400 mb-0.5">Sampai</span>
                        <input type="date" id="export-date-to"
                               class="block w-full min-w-0 rounded-lg border border-slate-300 text-sm px-2 py-2 focus:border-blue-500 focus:ring-blue-500">
                    </div>
                </div>
                <div class="flex flex-wrap gap-1.5 mt-2">
                    <button type="button" onclick="setExportPreset(1)" class="text-xs border border-slate-300 rounded-md px-2.5 py-1.5 hover:bg-slate-50">1 Bulan</button>
                    <button type="button" onclick="setExportPreset(3)" class="text-xs border border-slate-300 rounded-md px-2.5 py-1.5 hover:bg-slate-50">3 Bulan</button>
                    <button type="button" onclick="setExportPreset(6)" class="text-xs border border-slate-300 rounded-md px-2.5 py-1.5 hover:bg-slate-50">6 Bulan</button>
                    <button type="button" onclick="setExportPreset(12)" class="text-xs border border-slate-300 rounded-md px-2.5 py-1.5 hover:bg-slate-50">1 Tahun</button>
                    <button type="button" onclick="clearExportInterval()" class="text-xs text-slate-400 px-2.5 py-1.5 hover:text-slate-600">Reset</button>
                </div>
            </div>

            <button type="button" onclick="downloadShipments()"
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-3 py-2.5 rounded-lg">
                Unduh
            </button>
        </div>
    </div>

    @can('create', \App\Models\Shipment::class)
        <a href="{{ route('shipments.create') }}" class="flex-1 sm:flex-none text-center bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg">+ Buat Pengiriman</a>
    @endcan
</div>

{{-- Pencarian & filter --}}
<form method="GET" action="{{ route('shipments.index') }}"
      x-data="{ open: {{ $activeAdvanced > 0 ? 'true' : 'false' }} }"
      class="bg-white border border-slate-200 rounded-xl p-4 mb-4 space-y-3">

    <div class="flex flex-col sm:flex-row gap-2">
        <input type="text" name="q" value="{{ request('q') }}" maxlength="100"
               placeholder="Cari No PO, No Pengiriman, Proyek, Customer, atau Nama Sales..."
               class="{{ $inputClass }} sm:flex-1">

        <select name="status" class="{{ $inputClass }} sm:w-56">
            <option value="">Semua status</option>
            @foreach(\App\Models\Shipment::STATUS_LABELS as $key => $label)
                @continue($key === 'menunggu_dikirim_gudang')
                @php $val = $key === 'menunggu_dikirim_pabrik' ? 'menunggu_dikirim_pabrik,menunggu_dikirim_gudang' : $key; @endphp
                <option value="{{ $val }}" @selected(request('status') === $val)>{{ $label }}</option>
            @endforeach
        </select>

        <div class="flex gap-2">
            <button type="submit" class="flex-1 sm:flex-none bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg">Cari</button>
            <button type="button" @click="open = !open"
                    class="flex-1 sm:flex-none text-sm border border-slate-300 rounded-lg px-3 py-2 hover:bg-slate-50 whitespace-nowrap">
                Filter lanjutan
                @if($activeAdvanced > 0)
                    <span class="ml-1 inline-flex items-center justify-center w-5 h-5 text-[11px] rounded-full bg-blue-600 text-white">{{ $activeAdvanced }}</span>
                @endif
            </button>
        </div>
    </div>

    <div x-show="open" x-cloak class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 pt-3 border-t border-slate-100">
        <div>
            <label class="block text-xs text-slate-500 mb-1">Tanggal dibuat</label>
            <div class="grid grid-cols-2 gap-2">
                <input type="date" name="created_from" value="{{ request('created_from') }}" aria-label="Dibuat dari" class="{{ $inputClass }} min-w-0">
                <input type="date" name="created_to" value="{{ request('created_to') }}" aria-label="Dibuat sampai" class="{{ $inputClass }} min-w-0">
            </div>
        </div>

        <div>
            <label class="block text-xs text-slate-500 mb-1">Tanggal kirim</label>
            <div class="grid grid-cols-2 gap-2">
                <input type="date" name="delivery_from" value="{{ request('delivery_from') }}" aria-label="Kirim dari" class="{{ $inputClass }} min-w-0">
                <input type="date" name="delivery_to" value="{{ request('delivery_to') }}" aria-label="Kirim sampai" class="{{ $inputClass }} min-w-0">
            </div>
        </div>

        @if(!auth()->user()->isSales())
            <div>
                <label class="block text-xs text-slate-500 mb-1">Sales yang membuat</label>
                <select name="sales_id" class="{{ $inputClass }}">
                    <option value="">Semua Sales</option>
                    @foreach($salesUsers as $s)
                        <option value="{{ $s->id }}" @selected((string) request('sales_id') === (string) $s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        <div>
            <label class="block text-xs text-slate-500 mb-1">Nama proyek</label>
            <input type="text" name="project_name" value="{{ request('project_name') }}" maxlength="150"
                   list="project-names" placeholder="Ketik / pilih nama proyek..." autocomplete="off"
                   class="{{ $inputClass }}">
            <datalist id="project-names">
                @foreach($projectNames as $pn)
                    <option value="{{ $pn }}"></option>
                @endforeach
            </datalist>
        </div>

        <div>
            <label class="block text-xs text-slate-500 mb-1">Disetujui oleh</label>
            <select name="approved_by" class="{{ $inputClass }}">
                <option value="">Semua Admin</option>
                @foreach($approverUsers as $a)
                    <option value="{{ $a->id }}" @selected((string) request('approved_by') === (string) $a->id)>{{ $a->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    @if($hasFilters)
        <div class="flex items-center justify-between text-xs text-slate-500">
            <span>{{ $shipments->total() }} pengiriman ditemukan</span>
            <a href="{{ route('shipments.index') }}" class="text-blue-600 hover:underline">Reset semua filter</a>
        </div>
    @endif
</form>

{{-- Desktop: table (md and up) --}}
<div class="hidden md:block bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
            <tr>
                <th class="text-left px-4 py-3">No PO / Pengiriman</th>
                <th class="text-left px-4 py-3">Tanggal Pembuatan</th>
                <th class="text-left px-4 py-3">Customer / Proyek</th>
                <th class="text-left px-4 py-3">Tanggal Kirim</th>
                @if(!auth()->user()->isSales())
                    <th class="text-left px-4 py-3">Sales</th>
                @endif
                <th class="text-left px-4 py-3">Disetujui Oleh</th>
                <th class="text-left px-4 py-3">Metode Pengiriman</th>
                <th class="text-left px-4 py-3">Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($shipments as $s)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3">
                        <p class="font-medium text-slate-800">{{ $s->po_number }}</p>
                        <p class="text-xs text-slate-400">{{ $s->shipment_no }}</p>
                    </td>
                    <td class="px-4 py-3 text-slate-600">{{ $s->created_at->format('d M Y H:i') }}</td>
                    <td class="px-4 py-3">
                        {{ $s->client->name }}
                        @if($s->project_name)
                            <p class="text-xs text-slate-400">{{ $s->project_name }}</p>
                        @endif
                    </td>
                    <td class="px-4 py-3">{{ $s->delivery_date->format('d M Y') }}</td>
                    @if(!auth()->user()->isSales())
                        <td class="px-4 py-3">{{ $s->sales->name }}</td>
                    @endif
                    <td class="px-4 py-3">{{ $s->approver?->name ?? '—' }}</td>
                    <td class="px-4 py-3">{{ $s->deliveryMethodLabel() ?? '—' }}</td>
                    <td class="px-4 py-3">
                        <x-status-badge :status="$s->status" />
                        @if($s->production_status)
                            <p class="text-[11px] text-slate-500 mt-1">{{ $s->productionLabel() }}</p>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('shipments.show', $s) }}" class="text-blue-600 hover:underline">Detail</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="px-4 py-8 text-center text-slate-400">
                    {{ $hasFilters ? 'Tidak ada pengiriman yang cocok dengan pencarian/filter.' : 'Belum ada data pengiriman.' }}
                </td></tr>
            @endforelse
        </tbody>
    </table>
    </div>
</div>

{{-- Mobile: stacked cards (below md) --}}
<div class="md:hidden space-y-3">
    @forelse($shipments as $s)
        <a href="{{ route('shipments.show', $s) }}" class="block bg-white rounded-xl border border-slate-200 p-4 active:bg-slate-50">
            <div class="flex items-start justify-between gap-2 mb-2">
                <div class="min-w-0">
                    <p class="font-medium text-slate-800 truncate">{{ $s->po_number }}</p>
                    <p class="text-xs text-slate-400">{{ $s->shipment_no }}</p>
                </div>
                <x-status-badge :status="$s->status" />
            </div>
            <dl class="text-sm text-slate-600 space-y-1">
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-400">Dibuat</dt>
                    <dd class="text-right">{{ $s->created_at->format('d M Y H:i') }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-400">Customer</dt>
                    <dd class="text-right truncate">{{ $s->client->name }}</dd>
                </div>
                @if($s->project_name)
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-400">Proyek</dt>
                        <dd class="text-right truncate">{{ $s->project_name }}</dd>
                    </div>
                @endif
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-400">Tanggal Kirim</dt>
                    <dd>{{ $s->delivery_date->format('d M Y') }}</dd>
                </div>
                @if(!auth()->user()->isSales())
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-400">Sales</dt>
                        <dd class="text-right truncate">{{ $s->sales->name }}</dd>
                    </div>
                @endif
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-400">Disetujui Oleh</dt>
                    <dd class="text-right truncate">{{ $s->approver?->name ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-400">Metode Pengiriman</dt>
                    <dd class="text-right truncate">{{ $s->deliveryMethodLabel() ?? '—' }}</dd>
                </div>
                @if($s->production_status)
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-400">Kesiapan</dt>
                        <dd class="text-right">{{ $s->productionLabel() }}</dd>
                    </div>
                @endif
            </dl>
        </a>
    @empty
        <div class="bg-white rounded-xl border border-slate-200 px-4 py-8 text-center text-slate-400 text-sm">
            {{ $hasFilters ? 'Tidak ada pengiriman yang cocok dengan pencarian/filter.' : 'Belum ada data pengiriman.' }}
        </div>
    @endforelse
</div>

<div class="mt-4">{{ $shipments->links() }}</div>

<script>
    function formatDateInput(date) {
        const y = date.getFullYear();
        const m = String(date.getMonth() + 1).padStart(2, '0');
        const d = String(date.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function setExportPreset(months) {
        const to = new Date();
        const from = new Date();
        from.setMonth(from.getMonth() - months);

        document.getElementById('export-date-to').value = formatDateInput(to);
        document.getElementById('export-date-from').value = formatDateInput(from);
    }

    function clearExportInterval() {
        document.getElementById('export-date-from').value = '';
        document.getElementById('export-date-to').value = '';
    }

    function downloadShipments() {
        const params = new URLSearchParams();
        const salesEl = document.getElementById('export-sales-filter');
        const adminEl = document.getElementById('export-admin-filter');
        const fromEl = document.getElementById('export-date-from');
        const toEl = document.getElementById('export-date-to');

        if (salesEl && salesEl.value) params.set('sales_id', salesEl.value);
        if (adminEl && adminEl.value) params.set('admin_id', adminEl.value);

        if (fromEl && toEl && fromEl.value && toEl.value && fromEl.value > toEl.value) {
            alert('Tanggal "dari" tidak boleh lebih besar dari tanggal "sampai".');
            return;
        }

        if (fromEl && fromEl.value) params.set('date_from', fromEl.value);
        if (toEl && toEl.value) params.set('date_to', toEl.value);

        window.location.href = `{{ route('shipments.export') }}?${params.toString()}`;
    }
</script>
@endsection