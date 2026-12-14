<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dipakai sebagai: ->middleware('role:admin,super_admin')
 * Setiap percobaan akses yang ditolak ikut tercatat di Activity Log
 * sebagai bagian dari audit keamanan.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            ActivityLog::record(
                action: 'access.denied',
                description: sprintf(
                    '%s mencoba mengakses %s tanpa hak akses yang sesuai.',
                    $user ? $user->name : 'Pengguna tidak dikenal',
                    $request->path()
                ),
            );

            abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
        }

        if (! $user->isActive()) {
            abort(403, 'Akun Anda sedang nonaktif. Hubungi Super Admin.');
        }

        return $next($request);
    }
}
