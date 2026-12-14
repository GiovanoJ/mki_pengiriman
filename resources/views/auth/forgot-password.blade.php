<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Kata Sandi</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center px-4 py-8">
    <div class="w-full max-w-sm">
        <div class="text-center mb-6">
            <img src="{{ asset('img/logomki.png') }}" alt="Mega Komposit Indonesia" class="w-16 h-16 mx-auto mb-3 object-contain">
            <h1 class="text-xl font-semibold text-slate-900">Lupa Kata Sandi</h1>
            <p class="text-sm text-slate-500 mt-1">Masukkan email Anda, kami akan kirim kode OTP &amp; tautan untuk ganti kata sandi.</p>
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

            <form action="{{ route('password.email') }}" method="POST" class="space-y-4" data-disable-on-submit>
                @csrf
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus
                           class="w-full rounded-lg border border-slate-300 focus:border-blue-500 focus:ring-blue-500 text-sm px-3 py-2">
                </div>
                <button class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium py-2.5 rounded-lg transition disabled:opacity-50 disabled:cursor-not-allowed">
                    Kirim Kode OTP
                </button>
            </form>

            <p class="text-center mt-3 text-xs text-slate-400">
                Kode &amp; tautan akan kedaluwarsa dalam 5 menit sejak dikirim.
            </p>

            <div class="text-center mt-4">
                <a href="{{ route('login') }}" class="text-sm text-blue-600 hover:underline">Kembali ke login</a>
            </div>
        </div>
    </div>

    @include('partials.disable-on-submit')
</body>
</html>