<?php

namespace App\Policies;

use App\Models\Shipment;
use App\Models\User;

class ShipmentPolicy
{
    public function view(User $user, Shipment $shipment): bool
    {
        if ($user->isSales()) {
            return $shipment->sales_id === $user->id;
        }

        if ($shipment->status === 'draft') {
            return $user->isSuperAdmin();
        }

        return true;
    }

    public function create(User $user): bool
    {
        return $user->isSales();
    }

    public function update(User $user, Shipment $shipment): bool
    {
        if (in_array($shipment->status, ['selesai', 'dibatalkan'], true)) {
            return false;
        }

        if ($shipment->status === 'draft') {
            return $user->isSales() && $shipment->sales_id === $user->id;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isSales() && $shipment->sales_id === $user->id;
    }


    public function updateProduction(User $user, Shipment $shipment): bool
    {
        return in_array($user->role, ['pabrik', 'super_admin'], true)
            && in_array($shipment->status, ['disetujui', 'menunggu_dikirim_pabrik', 'menunggu_dikirim_gudang'], true);
    }


    public function uploadSpp(User $user, Shipment $shipment): bool
    {
        // FIX: SPP tidak boleh diunggah ke draft (belum diajukan) atau
        // pengiriman yang sudah dibatalkan.
        return in_array($user->role, ['admin', 'super_admin'], true)
            && ! in_array($shipment->status, ['draft', 'dibatalkan'], true);
    }

    /**
     * Surat jalan diunggah Admin / Pabrik setelah barang disiapkan
     * (status "Menunggu Dikirim"), dan WAJIB ada sebelum barang bisa dikirim.
     */
    public function uploadSuratJalan(User $user, Shipment $shipment): bool
    {
        return in_array($user->role, ['admin', 'super_admin', 'pabrik'], true)
            && in_array($shipment->status, ['menunggu_dikirim_pabrik', 'menunggu_dikirim_gudang'], true);
    }

    /** Tambah bukti kirim/serah-terima setelah status "Dikirim" (boleh lebih dari 1). */
    public function uploadDispatchProof(User $user, Shipment $shipment): bool
    {
        if ($shipment->status !== 'dikirim') {
            return false;
        }

        if (in_array($user->role, ['admin', 'super_admin', 'gudang', 'pabrik'], true)) {
            return true;
        }

        return $user->isSales() && $shipment->sales_id === $user->id;
    }

    public function approve(User $user, Shipment $shipment): bool
    {
        return in_array($user->role, ['admin', 'super_admin'])
            && $shipment->status === 'menunggu_konfirmasi_admin';
    }

    public function markReadyByFactory(User $user, Shipment $shipment): bool
    {
        return in_array($user->role, ['pabrik', 'gudang'])
            && $shipment->status === 'disetujui';
    }

    public function markShipped(User $user, Shipment $shipment): bool
    {
        $allowedStatuses = ['menunggu_dikirim_pabrik', 'menunggu_dikirim_gudang'];

        if (! in_array($shipment->status, $allowedStatuses, true)) {
            return false;
        }

        if (in_array($user->role, ['admin', 'super_admin', 'gudang', 'pabrik'], true)) {
            return true;
        }

        return $user->isSales() && $shipment->sales_id === $user->id;
    }


    public function cancelDelivery(User $user, Shipment $shipment): bool
    {
        if ($shipment->status !== 'dikirim') {
            return false;
        }

        if (in_array($user->role, ['admin', 'super_admin', 'gudang', 'pabrik'], true)) {
            return true;
        }

        return $user->isSales() && $shipment->sales_id === $user->id;
    }

    public function complete(User $user, Shipment $shipment): bool
    {
        return in_array($user->role, ['admin', 'super_admin'])
            && $shipment->status === 'dikirim'
            && $shipment->dispatchProofs()->exists();
    }

    public function cancel(User $user, Shipment $shipment): bool
    {
        if (in_array($shipment->status, ['dikirim', 'selesai', 'dibatalkan'])) {
            return false;
        }

        if ($shipment->status === 'draft') {
            return $user->isSuperAdmin()
                || ($user->isSales() && $shipment->sales_id === $user->id);
        }

        if (in_array($user->role, ['admin', 'super_admin'])) {
            return true;
        }

        if (in_array($user->role, ['gudang', 'pabrik'])) {
            return in_array($shipment->status, ['disetujui', 'menunggu_dikirim_pabrik', 'menunggu_dikirim_gudang']);
        }

        return $user->isSales()
            && $shipment->sales_id === $user->id
            && in_array($shipment->status, ['ditolak', 'menunggu_konfirmasi_admin', 'disetujui']);
    }

    public function export(User $user, Shipment $shipment): bool
    {
        return $this->view($user, $shipment);
    }
}