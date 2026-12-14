<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    /**
     * Memungkinkan Super Admin menelusuri: Sales mana yang membuat
     * pengiriman X, Admin mana yang meng-approve, Gudang mana yang
     * memproses stok — lewat kombinasi filter user_id, role, dan aksi.
     *
     * Aktivitas milik Super Admin hanya bisa dilihat oleh sesama Super
     * Admin — Admin (yang juga punya akses ke halaman ini) tidak akan
     * melihat log milik Super Admin, baik di tabel maupun di dropdown
     * filter pengguna.
     */
    public function index(Request $request)
    {
        $viewer = $request->user();

        $logs = ActivityLog::with('user')
            ->visibleTo($viewer)
            ->when($request->user_id, fn ($q) => $q->byUser($request->user_id))
            ->when($request->role, fn ($q) => $q->byRole($request->role))
            ->when($request->action, fn ($q) => $q->where('action', 'like', "%{$request->action}%"))
            ->when($request->date_from, fn ($q) => $q->whereDate('created_at', '>=', $request->date_from))
            ->when($request->date_to, fn ($q) => $q->whereDate('created_at', '<=', $request->date_to))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        $users = User::when(! $viewer->isSuperAdmin(), fn ($q) => $q->where('role', '!=', 'super_admin'))
            ->orderBy('name')
            ->get(['id', 'name', 'role']);

        return view('activity-log.index', compact('logs', 'users'));
    }
}
