<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Shipment;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $base = Shipment::visibleTo($user);
        $count = fn (array $st) => (clone $base)->whereIn('status', $st)->count();
        $link = fn (array $q) => route('shipments.index', $q);

        $queue = match (true) {
            $user->isSales() => [
                ['label' => 'Ditolak — perlu diperbaiki', 'count' => $count(['ditolak']), 'color' => 'text-rose-600', 'url' => $link(['status' => 'ditolak'])],
                ['label' => 'Draft belum diajukan', 'count' => $count(['draft']), 'color' => 'text-slate-700', 'url' => $link(['status' => 'draft'])],
            ],
            $user->isPabrik() || $user->isGudang() => [
                ['label' => 'Perlu disiapkan', 'count' => $count(['disetujui']), 'color' => 'text-amber-600', 'url' => $link(['status' => 'disetujui'])],
                ['label' => 'Siap kirim', 'count' => $count(['menunggu_dikirim_pabrik', 'menunggu_dikirim_gudang']), 'color' => 'text-indigo-600', 'url' => $link(['status' => 'menunggu_dikirim_pabrik,menunggu_dikirim_gudang'])],
            ],
            default => [ // Admin & Super Admin
                ['label' => 'Menunggu konfirmasi', 'count' => $count(['menunggu_konfirmasi_admin']), 'color' => 'text-amber-600', 'url' => $link(['status' => 'menunggu_konfirmasi_admin'])],
                ['label' => 'Menunggu penutupan', 'count' => $count(['dikirim']), 'color' => 'text-cyan-600', 'url' => $link(['status' => 'dikirim'])],
            ],
        };

        $cards = [
            ...$queue,
            [
                'label' => 'Kirim hari ini',
                'count' => (clone $base)->whereDate('delivery_date', today())->whereNotIn('status', ['draft', 'dibatalkan'])->count(),
                'color' => 'text-slate-900',
                'url' => $link(['delivery_from' => today()->toDateString(), 'delivery_to' => today()->toDateString()]),
            ],
            ['label' => 'Selesai', 'count' => $count(['selesai']), 'color' => 'text-emerald-600', 'url' => $link(['status' => 'selesai'])],
        ];

        $recentActivity = ActivityLog::with('user')
            ->visibleTo($user)
            ->where('action', 'not like', 'auth.%')
            ->latest()
            ->limit(8)
            ->get();

        return view('dashboard.index', compact('cards', 'recentActivity'));
    }
}