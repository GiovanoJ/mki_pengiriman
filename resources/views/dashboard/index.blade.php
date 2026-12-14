@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-6">
    @foreach($cards as $c)
        <a href="{{ $c['url'] }}" class="block bg-white rounded-xl border border-slate-200 p-4 sm:p-5 hover:border-blue-300 hover:shadow-sm transition">
            <p class="text-xs text-slate-400 mb-1">{{ $c['label'] }}</p>
            <p class="text-2xl font-semibold {{ $c['color'] }}">{{ $c['count'] }}</p>
        </a>
    @endforeach
</div>

<div class="bg-white rounded-xl border border-slate-200">
    <div class="px-5 py-4 border-b border-slate-200">
        <h2 class="font-medium text-slate-800 text-sm">Aktivitas Terbaru</h2>
    </div>
    <div class="divide-y divide-slate-100">
        @forelse($recentActivity as $log)
            <div class="px-4 sm:px-5 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 text-sm">
                <span class="text-slate-600">{{ $log->description }}</span>
                <span class="text-slate-400 text-xs shrink-0 sm:ml-4">{{ $log->created_at->diffForHumans() }}</span>
            </div>
        @empty
            <div class="px-5 py-6 text-sm text-slate-400 text-center">Belum ada aktivitas.</div>
        @endforelse
    </div>
</div>

<div class="mt-6">
    @can('create', \App\Models\Shipment::class)
        <a href="{{ route('shipments.create') }}" class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg">
            + Buat Pengiriman Baru
        </a>
    @endcan
</div>
@endsection