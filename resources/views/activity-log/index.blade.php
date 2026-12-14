@extends('layouts.app')
@section('title', 'Activity Log')

@section('content')
<form method="GET" class="flex flex-col sm:flex-row sm:flex-wrap sm:items-end gap-3 sm:gap-2 mb-4 bg-white border border-slate-200 rounded-xl p-4">
    <div class="w-full sm:w-auto">
        <label class="block text-xs text-slate-500 mb-1">Pengguna</label>
        <select name="user_id" class="w-full sm:w-auto rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
            <option value="">Semua pengguna</option>
            @foreach($users as $u)
                <option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }} ({{ $u->role }})</option>
            @endforeach
        </select>
    </div>
    <div class="w-full sm:w-auto">
        <label class="block text-xs text-slate-500 mb-1">Role</label>
        <select name="role" class="w-full sm:w-auto rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
            <option value="">Semua role</option>
            <option value="sales" @selected(request('role') === 'sales')>Sales</option>
            <option value="admin" @selected(request('role') === 'admin')>Admin</option>
            <option value="gudang" @selected(request('role') === 'gudang')>Gudang</option>
            <option value="pabrik" @selected(request('role') === 'pabrik')>Pabrik</option>
            <option value="super_admin" @selected(request('role') === 'super_admin')>Super Admin</option>
        </select>
    </div>
    <div class="w-full sm:w-auto">
        <label class="block text-xs text-slate-500 mb-1">Aksi</label>
        <input type="text" name="action" value="{{ request('action') }}" placeholder="mis. user., shipment., auth." class="w-full sm:w-44 rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
    </div>
    <div class="grid grid-cols-2 gap-2 w-full sm:w-auto sm:flex sm:gap-2">
        <div>
            <label class="block text-xs text-slate-500 mb-1">Dari tanggal</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
        </div>
        <div>
            <label class="block text-xs text-slate-500 mb-1">Sampai tanggal</label>
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
        </div>
    </div>
    <div class="flex items-center gap-2 w-full sm:w-auto">
        <button class="flex-1 sm:flex-none bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg">Filter</button>
        <a href="{{ route('activity-log.index') }}" class="text-sm text-slate-500 px-2 text-center">Reset</a>
    </div>
</form>

<div class="hidden md:block bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
            <tr>
                <th class="text-left px-4 py-3">Waktu</th>
                <th class="text-left px-4 py-3">Pengguna</th>
                <th class="text-left px-4 py-3">Role</th>
                <th class="text-left px-4 py-3">Aksi</th>
                <th class="text-left px-4 py-3">Keterangan</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($logs as $log)
                <tr>
                    <td class="px-4 py-3 text-slate-500 whitespace-nowrap">{{ $log->created_at->format('d M Y H:i') }}</td>
                    <td class="px-4 py-3 font-medium">{{ $log->user->name ?? '—' }}</td>
                    <td class="px-4 py-3 text-slate-500">{{ $log->user?->roleLabel() ?? '—' }}</td>
                    <td class="px-4 py-3 text-slate-500">{{ $log->action }}</td>
                    <td class="px-4 py-3">
                        {{ $log->description }}
                        @include('activity-log._detail')
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Tidak ada log yang cocok dengan filter.</td></tr>
            @endforelse
        </tbody>
    </table>
    </div>
</div>

{{-- Mobile: stacked cards --}}
<div class="md:hidden space-y-3">
    @forelse($logs as $log)
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="flex items-center justify-between gap-2 mb-1">
                <p class="font-medium text-slate-800 truncate">{{ $log->user->name ?? '—' }}</p>
                <span class="text-xs text-slate-400 shrink-0">{{ $log->created_at->format('d M Y H:i') }}</span>
            </div>
            <p class="text-xs text-slate-400 mb-2">{{ $log->user?->roleLabel() ?? '—' }} · {{ $log->action }}</p>
            <p class="text-sm text-slate-600">{{ $log->description }}</p>
            @include('activity-log._detail')
        </div>
    @empty
        <div class="bg-white rounded-xl border border-slate-200 px-4 py-8 text-center text-slate-400 text-sm">
            Tidak ada log yang cocok dengan filter.
        </div>
    @endforelse
</div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection