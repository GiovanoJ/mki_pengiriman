@extends('layouts.app')
@section('title', 'Client')

@section('content')
<form method="GET" action="{{ route('clients.index') }}" class="flex flex-col sm:flex-row gap-2 mb-4">
    <input type="text" name="q" value="{{ $q }}" maxlength="100"
           placeholder="Cari nama client, proyek, penerima, atau no. telp..."
           class="w-full sm:w-96 rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
    <div class="flex gap-2">
        <button class="flex-1 sm:flex-none bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg">Cari</button>
        @if($q !== '')
            <a href="{{ route('clients.index') }}" class="text-sm text-slate-500 px-2 py-2">Reset</a>
        @endif
    </div>
</form>

<p class="text-xs text-slate-500 mb-1">{{ $clients->total() }} client ditemukan</p>
<p class="text-xs text-slate-400 mb-3">Pengiriman berstatus Draft dan Dibatalkan tidak dihitung.</p>

<div class="space-y-4">
    @forelse($clients as $client)
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            {{-- Header client --}}
            <div class="px-4 sm:px-5 py-3 border-b border-slate-200 bg-slate-50 flex items-center justify-between gap-2">
                <h2 class="font-semibold text-slate-900 text-sm sm:text-base truncate">{{ $client->name }}</h2>
                <span class="text-xs text-slate-500 shrink-0">
                    {{ $client->projectGroups->count() }} proyek · {{ $client->shipments->count() }} pengiriman
                </span>
            </div>

            {{-- Kontak customer (level client) --}}
            <div class="px-4 sm:px-5 py-3 border-b border-slate-100">
                <p class="text-xs font-medium text-slate-400 uppercase tracking-wide mb-2">No. Telp Customer</p>
                @if($client->customerPhones->isEmpty())
                    <p class="text-sm text-slate-400">Belum ada nomor customer.</p>
                @else
                    <div class="flex flex-wrap gap-2">
                        @foreach($client->customerPhones as $ph)
                            <div class="inline-flex flex-col rounded-lg border border-slate-200 px-3 py-1.5">
                                <span class="text-sm font-medium"><x-phone-link :phone="$ph['phone']" /></span>
                                <span class="text-[11px] text-slate-400">
                                    terakhir dipakai {{ $ph['last_used']?->format('d M Y') ?? '—' }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Proyek + penerima per proyek --}}
            <div class="p-4 sm:p-5">
                <p class="text-xs font-medium text-slate-400 uppercase tracking-wide mb-3">Proyek</p>
                <ul class="space-y-4">
                    @foreach($client->projectGroups as $p)
                        <li class="text-sm border border-slate-100 rounded-lg p-3">
                            <div class="flex items-start justify-between gap-2">
                                <p class="font-medium text-slate-800">{{ $p['name'] }}</p>
                                <span class="text-xs text-slate-400 shrink-0">{{ $p['count'] }} pengiriman</span>
                            </div>
                            @foreach($p['addresses'] as $addr)
                                <p class="text-xs text-slate-500">📍 {{ $addr }}</p>
                            @endforeach
                            <p class="text-xs text-slate-400">Kirim terakhir: {{ $p['last_date']?->format('d M Y') ?? '—' }}</p>

                            <div class="mt-2 pt-2 border-t border-slate-100">
                                <p class="text-[11px] font-medium text-slate-400 uppercase tracking-wide mb-1">Penerima</p>
                                @forelse($p['receivers'] as $ph)
                                    <div class="flex flex-col sm:flex-row sm:items-baseline sm:justify-between gap-0.5 mb-1.5">
                                        <div>
                                            <span class="font-medium"><x-phone-link :phone="$ph['phone']" /></span>
                                            @if(count($ph['people']))
                                                <span class="text-slate-500">— {{ implode(', ', $ph['people']) }}</span>
                                            @endif
                                        </div>
                                        <span class="text-[11px] text-slate-400">terakhir dipakai {{ $ph['last_used']?->format('d M Y') ?? '—' }}</span>
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-400">Belum ada nomor penerima.</p>
                                @endforelse
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    @empty
        <div class="bg-white rounded-xl border border-slate-200 px-4 py-8 text-center text-slate-400 text-sm">
            {{ $q !== '' ? 'Tidak ada client yang cocok dengan pencarian.' : 'Belum ada data client.' }}
        </div>
    @endforelse
</div>

<div class="mt-4">{{ $clients->links() }}</div>
@endsection