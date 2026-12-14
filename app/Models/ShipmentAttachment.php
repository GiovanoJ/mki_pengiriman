<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ShipmentAttachment extends Model
{
    use SoftDeletes;

    public const TYPE_LABELS = [
        'po_document' => 'Bukti PO',
        'spp_document' => 'Dokumen SPP',
        'surat_jalan' => 'Surat Jalan',
        'dispatch_proof' => 'Bukti Kirim / Serah-Terima',
    ];

    public const TYPE_ICONS = [
        'po_document' => '📄',
        'spp_document' => '📑',
        'surat_jalan' => '🧾',
        'dispatch_proof' => '📷',
    ];

    protected $fillable = [
        'shipment_id', 'type', 'file_path', 'original_name', 'uploaded_by',
        'deleted_by', 'delete_reason',
    ];

    public function shipment() { return $this->belongsTo(Shipment::class); }
    public function uploader() { return $this->belongsTo(User::class, 'uploaded_by'); }
    public function deleter() { return $this->belongsTo(User::class, 'deleted_by'); }

    /**
     * Soft delete + catat siapa & kenapa. File fisik TIDAK dihapus dari disk
     * (tetap di disk private 'local') supaya bisa diaudit Super Admin.
     */
    public function archive(User $by, ?string $reason = null): void
    {
        $this->forceFill([
            'deleted_by' => $by->id,
            'delete_reason' => $reason,
        ])->save();

        $this->delete();
    }

    /**
     * - File yang sudah dihapus (soft delete): hanya Super Admin yang boleh membuka.
     * - Dokumen PO hanya boleh dilihat oleh Sales pembuat pengiriman,
     *   Admin, dan Super Admin. Pabrik & Gudang tidak boleh.
     * - Jenis lampiran lain mengikuti ShipmentPolicy@view.
     */
    public function viewableBy(User $user, Shipment $shipment): bool
    {
        if ($this->trashed()) {
            return $user->isSuperAdmin();
        }

        if ($this->type !== 'po_document') {
            return true;
        }

        if ($user->isAdmin() || $user->isSuperAdmin()) {
            return true;
        }

        return $user->isSales() && $shipment->sales_id === $user->id;
    }

    public function deletableBy(User $user, Shipment $shipment): bool
    {
        if ($this->trashed()) {
            return false;
        }

        $isAdmin = $user->isAdmin() || $user->isSuperAdmin();

        if (! $isAdmin && $user->id !== $this->uploaded_by) {
            return false;
        }

        if (! $isAdmin && $this->type === 'po_document'
            && ! in_array($shipment->status, ['draft', 'menunggu_konfirmasi_admin', 'ditolak'], true)) {
            return false;
        }

        if ($this->type === 'dispatch_proof' && in_array($shipment->status, ['dikirim', 'selesai'], true)) {
            return $shipment->attachments->where('type', 'dispatch_proof')->count() > 1;
        }

        if ($this->type === 'surat_jalan' && in_array($shipment->status, ['dikirim', 'selesai'], true)) {
            return $shipment->attachments->where('type', 'surat_jalan')->count() > 1;
        }

        return true;
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? $this->type;
    }

    public function url(): string
    {
        return route('attachments.show', $this);
    }
}