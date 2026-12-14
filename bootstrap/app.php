<?php

use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'otp'  => \App\Http\Middleware\EnsureOtpVerified::class,
        ]);

        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(
                at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)),
                headers: Request::HEADER_X_FORWARDED_FOR
                    | Request::HEADER_X_FORWARDED_HOST
                    | Request::HEADER_X_FORWARDED_PORT
                    | Request::HEADER_X_FORWARDED_PROTO,
            );
        }
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (TokenMismatchException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Sesi berakhir. Muat ulang halaman.'], 419);
            }

            if (auth()->check()) {
                return back()
                    ->withInput($request->except([
                        '_token', 'password', 'password_confirmation', 'current_password',
                        'po_document', 'proof_photos', 'spp_documents',
                    ]))
                    ->withErrors(['session' => 'Sesi halaman habis. Silakan kirim ulang.']);
            }

            $previous = url()->previous();
            if (parse_url($previous, PHP_URL_HOST) === $request->getHost()) {
                session()->put('url.intended', $previous);
            }

            return redirect()->route('login')->withErrors([
                'email' => 'Sesi Anda sudah berakhir. Silakan masuk lagi, data form pengiriman yang belum tersimpan akan dipulihkan otomatis.',
            ]);
        });
    })->create();