<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi OTP</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center px-4 py-8">
    <div class="w-full max-w-sm">
        <div class="text-center mb-6">
            <img src="{{ asset('img/logomki.png') }}" alt="Mega Komposit Indonesia" class="w-16 h-16 mx-auto mb-3 object-contain">
            <h1 class="text-xl font-semibold text-slate-900">Verifikasi Kode OTP</h1>
            <p class="text-sm text-slate-500 mt-1">Kode telah dikirim ke <strong>{{ $email }}</strong></p>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl p-6 shadow-sm">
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

            <form action="{{ route('otp.verify') }}" method="POST" class="space-y-4" data-disable-on-submit>
                @csrf
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Kode OTP (6 digit)</label>
                    <input type="text" name="code" inputmode="numeric" pattern="[0-9]*" maxlength="6" required autofocus
                           class="w-full rounded-lg border border-slate-300 focus:border-blue-500 focus:ring-blue-500 text-sm tracking-[0.3em] text-center text-lg px-3 py-2">
                    <p class="text-xs text-slate-400 mt-1">
                        Kode berlaku selama 5 menit sejak dikirim
                        @if($expiresAt)
                            (kedaluwarsa sekitar pukul {{ $expiresAt->format('H:i') }}).
                        @else
                            .
                        @endif
                        Setelah 5 menit kode akan otomatis kedaluwarsa dan Anda perlu meminta kode baru.
                    </p>
                </div>
                <button class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium py-2.5 rounded-lg transition disabled:opacity-50 disabled:cursor-not-allowed">
                    Verifikasi
                </button>
            </form>

            <form action="{{ route('otp.resend') }}" method="POST" class="mt-3 text-center" data-disable-on-submit>
                @csrf
                <button class="text-sm text-blue-600 hover:underline disabled:opacity-50 disabled:cursor-not-allowed">Kirim ulang kode OTP</button>
            </form>

            <form action="{{ route('logout') }}" method="POST" class="mt-2 text-center">
                @csrf
                <button class="text-xs text-slate-400 hover:text-slate-600 hover:underline">Batal, keluar dari akun ini</button>
            </form>
        </div>
    </div>

    @include('partials.disable-on-submit')
</body>
</html>