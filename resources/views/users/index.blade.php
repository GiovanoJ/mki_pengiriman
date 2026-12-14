@extends('layouts.app')
@section('title', 'Pengguna & Role')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
    <form method="GET" class="w-full sm:w-auto">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama..." class="w-full sm:w-72 rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
    </form>
    <a href="{{ route('users.create') }}" class="w-full sm:w-auto text-center bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg">
        + Buat Pengguna Baru
    </a>
</div>

{{--
    FIX (JS injection): nama pengguna tidak lagi disisipkan langsung ke string JS
    di dalam atribut onsubmit. @js() meng-encode nilai sebagai literal JS yang aman
    (tanda kutip, <, >, & di-escape), sehingga nama seperti  x');alert(1);//  tidak
    bisa keluar dari string.
--}}

<div class="hidden md:block bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
            <tr>
                <th class="text-left px-4 py-3">Nama</th>
                <th class="text-left px-4 py-3">Email</th>
                <th class="text-left px-4 py-3">Role</th>
                <th class="text-left px-4 py-3">Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach($users as $u)
                <tr>
                    <td class="px-4 py-3 font-medium">{{ $u->name }}</td>
                    <td class="px-4 py-3 text-slate-500">{{ $u->email }}</td>
                    <td class="px-4 py-3">{{ $u->roleLabel() }}</td>
                    <td class="px-4 py-3">
                        <span class="text-xs px-2 py-1 rounded-full {{ $u->status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-500' }}">
                            {{ $u->status === 'active' ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right space-x-2">
                        <a href="{{ route('users.edit', $u) }}" class="text-blue-600 hover:underline text-xs">Edit</a>
                        @if($u->id !== auth()->id())
                            @if($u->status === 'active')
                                <form action="{{ route('users.destroy', $u) }}" method="POST" class="inline" onsubmit="return confirm(@js('Nonaktifkan akun ' . $u->name . '?'))">
                                    @csrf @method('DELETE')
                                    <button class="text-rose-600 hover:underline text-xs">Nonaktifkan</button>
                                </form>
                            @endif
                            <form action="{{ route('users.force-destroy', $u) }}" method="POST" class="inline"
                                  onsubmit="return confirm(@js('Hapus PERMANEN akun ' . $u->name . '? Tindakan ini tidak bisa dibatalkan dan hanya berhasil jika akun belum memiliki riwayat data (pengiriman/produk/client).'))">
                                @csrf @method('DELETE')
                                <button class="text-rose-700 hover:underline text-xs font-semibold">Hapus Permanen</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    </div>
</div>

{{-- Mobile: stacked cards --}}
<div class="md:hidden space-y-3">
    @foreach($users as $u)
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="flex items-start justify-between gap-2 mb-1">
                <p class="font-medium text-slate-800 truncate">{{ $u->name }}</p>
                <span class="text-xs px-2 py-1 rounded-full shrink-0 {{ $u->status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-500' }}">
                    {{ $u->status === 'active' ? 'Aktif' : 'Nonaktif' }}
                </span>
            </div>
            <p class="text-sm text-slate-500 truncate">{{ $u->email }}</p>
            <p class="text-xs text-slate-400 mb-3">{{ $u->roleLabel() }}</p>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 pt-2 border-t border-slate-100">
                <a href="{{ route('users.edit', $u) }}" class="text-blue-600 hover:underline text-xs">Edit</a>
                @if($u->id !== auth()->id())
                    @if($u->status === 'active')
                        <form action="{{ route('users.destroy', $u) }}" method="POST" onsubmit="return confirm(@js('Nonaktifkan akun ' . $u->name . '?'))">
                            @csrf @method('DELETE')
                            <button class="text-rose-600 hover:underline text-xs">Nonaktifkan</button>
                        </form>
                    @endif
                    <form action="{{ route('users.force-destroy', $u) }}" method="POST"
                          onsubmit="return confirm(@js('Hapus PERMANEN akun ' . $u->name . '? Tindakan ini tidak bisa dibatalkan dan hanya berhasil jika akun belum memiliki riwayat data (pengiriman/produk/client).'))">
                        @csrf @method('DELETE')
                        <button class="text-rose-700 hover:underline text-xs font-semibold">Hapus Permanen</button>
                    </form>
                @endif
            </div>
        </div>
    @endforeach
</div>
<div class="mt-4">{{ $users->links() }}</div>
@endsection