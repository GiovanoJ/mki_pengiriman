<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    protected $fillable = ['name', 'created_by', 'is_locked'];

    protected function casts(): array
    {
        return ['is_locked' => 'boolean'];
    }

    public function addresses()
    {
        return $this->hasMany(ClientAddress::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function shipments()
    {
        return $this->hasMany(Shipment::class);
    }

    /**
     * Sales boleh mengedit bebas hanya jika client ini ia buat sendiri
     * DAN belum "terkunci" (belum dipakai Sales lain / belum ada pengiriman
     * yang disetujui memakainya). Di luar itu wajib lewat Admin/Super Admin.
     */
    public function editableBy(User $user): bool
    {
        if (in_array($user->role, ['admin', 'super_admin'])) {
            return true;
        }

        return $user->id === $this->created_by && ! $this->is_locked;
    }

    /**
     * Client yang sudah pernah dipakai di pengiriman mana pun tidak boleh
     * dihapus — akan merusak riwayat pengiriman lama. Hanya client yang
     * belum pernah dipakai sama sekali yang boleh dihapus permanen.
     */
    public function isUsedInShipments(): bool
    {
        return $this->shipments()->exists();
    }

    public function lockIfSharedOrApproved(User $usedBy): void
    {
        if ($this->is_locked) {
            return;
        }

        if ($usedBy->id !== $this->created_by) {
            $this->update(['is_locked' => true]);
        }
    }
}
