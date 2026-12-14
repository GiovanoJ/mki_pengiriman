@extends('layouts.app')
@section('title', 'Buat Pengguna Baru')

@section('content')
<div class="max-w-md bg-white rounded-xl border border-slate-200 p-6">
    <form action="{{ route('users.store') }}" method="POST" class="space-y-4">
        @csrf
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Nama</label>
            <input type="text" name="name" required value="{{ old('name') }}" class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
            <input type="email" name="email" required value="{{ old('email') }}" class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Kata sandi awal</label>
            <input type="password" name="password" required minlength="8" class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Role</label>
            <select name="role" required class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
                <option value="sales">Sales</option>
                <option value="admin">Admin</option>
                <option value="gudang">Gudang</option>
                <option value="pabrik">Pabrik</option>
                <option value="super_admin">Super Admin</option>
            </select>
        </div>
        <button class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium py-2.5 rounded-lg">Buat Pengguna</button>
    </form>
</div>
@endsection