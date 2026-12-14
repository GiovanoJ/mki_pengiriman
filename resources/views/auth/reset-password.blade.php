<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ganti Kata Sandi</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center px-4 py-8">
    <div class="w-full max-w-sm">
        <div class="text-center mb-6">
            <img src="{{ asset('img/logomki.png') }}" alt="Mega Komposit Indonesia" class="w-16 h-16 mx-auto mb-3 object-contain">
            <h1 class="text-xl font-semibold text-slate-900">Ganti Kata Sandi</h1>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl p-6 shadow-sm" x-data="{ showPassword: false }">
            @if($errors->any())
                <div class="mb-4 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 px-4 py-3 text-sm">
                    {{ $errors->first() }}
                </div>
            @endif
            @if(session('success'))
                <div class="mb-4 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 px-4 py-3 text-sm">
                    {{ session('success') }}
                </div>
            @endif

            <form action="{{ route('password.update') }}" method="POST" class="space-y-4" data-disable-on-submit>
                @csrf
                <input type="hidden" name="reset_token" value="{{ $resetToken }}">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                    <input type="email" name="email" value="{{ old('email', $email) }}" required readonly
                           class="w-full rounded-lg border border-slate-300 focus:border-blue-500 focus:ring-blue-500 text-sm px-3 py-2 bg-slate-50">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Kode OTP</label>
                    {{-- FIX: Removed value="{{ old('otp', $otp) }}" prefill. User MUST enter code manually from email. --}}
                    <input type="text" name="otp" value="{{ old('otp') }}" inputmode="numeric" maxlength="6" required
                           class="w-full rounded-lg border border-slate-300 focus:border-blue-500 focus:ring-blue-500 text-sm tracking-[0.3em] text-center px-3 py-2"
                           placeholder="000000" autocomplete="one-time-code">
                    <p class="text-xs text-slate-400 mt-1">Kode berlaku 5 menit sejak dikirim ke email Anda. Cek email untuk mendapatkan kode 6 digit. Jika sudah lewat 5 menit, minta kode baru lewat halaman "Lupa kata sandi".</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Kata sandi baru</label>
                    <div class="relative">
                        <input :type="showPassword ? 'text' : 'password'" name="password" required minlength="8"
                               class="w-full rounded-lg border border-slate-300 focus:border-blue-500 focus:ring-blue-500 text-sm pr-10 px-3 py-2">
                        <button type="button" @click="showPassword = !showPassword" tabindex="-1"
                                class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600">
                            <svg x-show="!showPassword" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M10 3.5c-4.5 0-8.3 2.9-9.5 6.5 1.2 3.6 5 6.5 9.5 6.5s8.3-2.9 9.5-6.5C18.3 6.4 14.5 3.5 10 3.5zm0 11a4.5 4.5 0 110-9 4.5 4.5 0 010 9z"/>
                                <path d="M10 7.5a2.5 2.5 0 100 5 2.5 2.5 0 000-5z"/>
                            </svg>
                            <svg x-show="showPassword" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M2.28 2.22a.75.75 0 00-1.06 1.06l15.5 15.5a.75.75 0 101.06-1.06l-1.86-1.86A10.6 10.6 0 0019.5 10c-1.2-3.6-5-6.5-9.5-6.5-1.7 0-3.3.4-4.7 1.13L2.28 2.22zM10 6.5c.62 0 1.22.1 1.78.28l-1.5 1.5A2.5 2.5 0 007.5 10.8l-1.6-1.6A6.98 6.98 0 0110 6.5zm0 7c-.62 0-1.22-.1-1.78-.28l1.5-1.5A2.5 2.5 0 0012.5 9.2l1.6 1.6A6.98 6.98 0 0110 13.5z"/>
                            </svg>
                        </button>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Konfirmasi kata sandi baru</label>
                    <input :type="showPassword ? 'text' : 'password'" name="password_confirmation" required minlength="8"
                           class="w-full rounded-lg border border-slate-300 focus:border-blue-500 focus:ring-blue-500 text-sm px-3 py-2">
                </div>
                <button class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium py-2.5 rounded-lg transition disabled:opacity-50 disabled:cursor-not-allowed">
                    Simpan Kata Sandi Baru
                </button>
            </form>
        </div>
    </div>

    @include('partials.disable-on-submit')
</body>
</html>