@props(['status'])
@php
    $styles = [
        'draft' => 'bg-slate-100 text-slate-600',
        'menunggu_konfirmasi_admin' => 'bg-amber-100 text-amber-700',
        'ditolak' => 'bg-rose-100 text-rose-700',
        'disetujui' => 'bg-blue-100 text-blue-700',
        'menunggu_dikirim_pabrik' => 'bg-indigo-100 text-indigo-700',
        'menunggu_dikirim_gudang' => 'bg-violet-100 text-violet-700',
        'dikirim' => 'bg-cyan-100 text-cyan-700',
        'selesai' => 'bg-emerald-100 text-emerald-700',
        'dibatalkan' => 'bg-slate-200 text-slate-500',
    ];
@endphp
<span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium {{ $styles[$status] ?? 'bg-slate-100 text-slate-600' }}">
    {{ \App\Models\Shipment::STATUS_LABELS[$status] ?? $status }}
</span>