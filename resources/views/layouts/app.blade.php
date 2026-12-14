<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — MKI</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#eef4ff', 100: '#dce8ff', 500: '#3358d4',
                            600: '#2a47b0', 700: '#233c93', 900: '#182a66',
                        },
                    },
                },
            },
        }
    </script>
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased" x-data="{ sidebarOpen: false }">
<div class="flex min-h-screen">

    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
         class="fixed inset-0 bg-slate-900/40 z-30 md:hidden"
         x-transition:enter="transition-opacity ease-linear duration-200"
         x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-150"
         x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"></div>
         
    <aside
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        class="fixed md:translate-x-0 md:static inset-y-0 left-0 z-40 w-64 shrink-0 bg-white border-r border-slate-200 flex flex-col transition-transform duration-200 ease-in-out">
        <div class="h-16 flex items-center gap-2 px-5 border-b border-slate-200">
            <img src="{{ asset('img/logomki.png') }}"
                alt="Mega Komposit Indonesia"
                class="w-10 h-10 object-contain shrink-0">
            <span class="font-semibold text-slate-900 text-sm leading-tight">Mega Komposit Indonesia</span>
            <button @click="sidebarOpen = false" class="ml-auto text-slate-400 hover:text-slate-600 md:hidden" aria-label="Tutup menu">✕</button>
        </div>

        <nav class="flex-1 px-3 py-4 space-y-1 text-sm overflow-y-auto" @click="sidebarOpen = false">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-brand-50 text-brand-700 font-medium' : 'text-slate-600 hover:bg-slate-100' }}">
                <span>📊</span> Dashboard
            </a>
            <a href="{{ route('shipments.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('shipments.*') ? 'bg-brand-50 text-brand-700 font-medium' : 'text-slate-600 hover:bg-slate-100' }}">
                <span>📦</span> Pengiriman
            </a>

            @if(in_array(auth()->user()->role, ['sales', 'admin', 'super_admin']))
            <a href="{{ route('clients.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('clients.index') ? 'bg-brand-50 text-brand-700 font-medium' : 'text-slate-600 hover:bg-slate-100' }}">
                <span>🏢</span> Client
            </a>
            @endif

            @if(in_array(auth()->user()->role, ['admin', 'super_admin']))
            <a href="{{ route('activity-log.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('activity-log.*') ? 'bg-brand-50 text-brand-700 font-medium' : 'text-slate-600 hover:bg-slate-100' }}">
                <span>🕒</span> Activity Log
            </a>
            @endif

            @if(auth()->user()->isSuperAdmin())
            <div class="pt-3 mt-3 border-t border-slate-200">
                <p class="px-3 text-xs font-medium text-slate-400 uppercase tracking-wide mb-1">Administrasi</p>
                <a href="{{ route('users.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('users.*') ? 'bg-brand-50 text-brand-700 font-medium' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span>👤</span> Pengguna &amp; Role
                </a>
            </div>
            @endif
        </nav>

        <div class="p-3 border-t border-slate-200">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button class="w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-slate-600 hover:bg-slate-100">
                    <span>🚪</span> Keluar
                </button>
            </form>
        </div>
    </aside>

    <div class="flex-1 flex flex-col min-w-0">
        <header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-4 sm:px-6 gap-2">
            <div class="flex items-center gap-3 min-w-0">
                <button @click="sidebarOpen = true" class="text-slate-500 hover:text-slate-700 md:hidden shrink-0" aria-label="Buka menu">
                    <span class="text-xl leading-none">☰</span>
                </button>
                <h1 class="text-base sm:text-lg font-semibold text-slate-900 truncate">@yield('title', 'Dashboard')</h1>
            </div>
            <div class="flex items-center gap-3 sm:gap-4 shrink-0">
                <a href="{{ route('notifications.index') }}" class="relative text-slate-500 hover:text-slate-700">
                    🔔
                    @php $unread = auth()->user()->unreadNotificationsCount(); @endphp
                    @if($unread > 0)
                        <span class="absolute -top-1 -right-1 w-4 h-4 text-[10px] flex items-center justify-center rounded-full bg-rose-500 text-white">{{ $unread }}</span>
                    @endif
                </a>

                {{-- Profil: dropdown — Ganti Kata Sandi, Keluar --}}
                <div x-data="{ profileOpen: false }" class="relative">
                    <button type="button" @click="profileOpen = !profileOpen"
                            class="flex items-center gap-2 rounded-lg px-1.5 py-1 hover:bg-slate-50">
                        <div class="w-8 h-8 rounded-full bg-brand-100 text-brand-700 flex items-center justify-center text-xs font-semibold shrink-0">
                            {{ auth()->user()->initials() }}
                        </div>
                        <div class="text-sm hidden sm:block text-left">
                            <p class="font-medium text-slate-800 leading-tight">{{ auth()->user()->name }}</p>
                            <p class="text-slate-400 text-xs leading-tight">{{ auth()->user()->roleLabel() }}</p>
                        </div>
                        <svg class="w-4 h-4 text-slate-400 hidden sm:block shrink-0" :class="profileOpen ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                        </svg>
                    </button>

                    <div x-show="profileOpen" x-cloak @click.outside="profileOpen = false"
                         x-transition:enter="transition ease-out duration-100"
                         x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-75"
                         x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                         class="absolute right-0 mt-2 w-56 bg-white border border-slate-200 rounded-lg shadow-md text-sm z-20 py-1 origin-top-right">
                        <div class="px-4 py-2 border-b border-slate-100 sm:hidden">
                            <p class="font-medium text-slate-800 leading-tight">{{ auth()->user()->name }}</p>
                            <p class="text-slate-400 text-xs leading-tight">{{ auth()->user()->roleLabel() }}</p>
                        </div>
                        <button type="button"
                                @click="profileOpen = false; document.getElementById('password-modal').showModal()"
                                class="w-full text-left px-4 py-2 hover:bg-slate-50 text-slate-600 flex items-center gap-2">
                            <span>🔒</span> Ganti Kata Sandi
                        </button>
                        <div class="border-t border-slate-100 my-1"></div>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button class="w-full text-left px-4 py-2 hover:bg-slate-50 text-rose-600 flex items-center gap-2">
                                <span>🚪</span> Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6">
            @if(session('success'))
                <div class="mb-4 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 px-4 py-3 text-sm">
                    {{ session('success') }}
                </div>
            @endif
            @if($errors->any())
                <div class="mb-4 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 px-4 py-3 text-sm">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

{{-- Modal ganti kata sandi --}}
<dialog id="password-modal" class="rounded-xl p-0 backdrop:bg-black/30 w-[92vw] max-w-96 m-auto">
    <form action="{{ route('profile.password.update') }}" method="POST" class="p-5 sm:p-6 space-y-3" x-data="{ showPw: false }" data-disable-on-submit>
        @csrf
        @method('PUT')
        <p class="text-sm font-semibold mb-2">Ganti Kata Sandi</p>
        <div>
            <label class="block text-xs text-slate-500 mb-1">Kata sandi saat ini</label>
            <input :type="showPw ? 'text' : 'password'" name="current_password" required
                   class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
        </div>
        <div>
            <label class="block text-xs text-slate-500 mb-1">Kata sandi baru</label>
            <input :type="showPw ? 'text' : 'password'" name="password" required minlength="8"
                   class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
        </div>
        <div>
            <label class="block text-xs text-slate-500 mb-1">Konfirmasi kata sandi baru</label>
            <input :type="showPw ? 'text' : 'password'" name="password_confirmation" required minlength="8"
                   class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
        </div>
        <label class="flex items-center gap-2 text-xs text-slate-500">
            <input type="checkbox" x-model="showPw" class="rounded border-slate-300"> Tampilkan kata sandi
        </label>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="document.getElementById('password-modal').close()" class="text-sm px-3 py-1.5">Batal</button>
            <button class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-1.5 rounded-lg disabled:opacity-50 disabled:cursor-not-allowed">Simpan</button>
        </div>
    </form>
</dialog>

@include('partials.disable-on-submit')

@if(session('clear_draft'))
<script>try { localStorage.removeItem('shipment_draft_create_{{ auth()->id() }}'); } catch (e) {}</script>
@endif
</body>
</html>