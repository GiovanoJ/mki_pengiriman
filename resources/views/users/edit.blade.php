@extends('layouts.app')
@section('title', 'Edit Pengguna — ' . $user->name)

@section('content')
<div class="max-w-md bg-white rounded-xl border border-slate-200 p-6">
    <form action="{{ route('users.update', $user) }}" method="POST" class="space-y-4">
        @csrf
        @method('PUT')
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Nama</label>
            <input type="text" name="name" required value="{{ old('name', $user->name) }}" class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
            <input type="email" name="email" required value="{{ old('email', $user->email) }}" class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Role</label>
            <select name="role" required class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
                <option value="sales" @selected(old('role', $user->role) === 'sales')>Sales</option>
                <option value="admin" @selected(old('role', $user->role) === 'admin')>Admin</option>
                <option value="gudang" @selected(old('role', $user->role) === 'gudang')>Gudang</option>
                <option value="pabrik" @selected(old('role', $user->role) === 'pabrik')>Pabrik</option>
                <option value="super_admin" @selected(old('role', $user->role) === 'super_admin')>Super Admin</option>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Status</label>
            <select name="status" required class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
                <option value="active" @selected(old('status', $user->status) === 'active')>Aktif</option>
                <option value="inactive" @selected(old('status', $user->status) === 'inactive')>Nonaktif</option>
            </select>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('users.index') }}" class="flex-1 text-center border border-slate-300 text-slate-700 text-sm font-medium py-2.5 rounded-lg hover:bg-slate-50">Batal</a>
            <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium py-2.5 rounded-lg">Simpan Perubahan</button>
        </div>
    </form>
</div>
@endsection