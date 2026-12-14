<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Shipment extends Model
{
    protected $fillable = [
        'shipment_no', 'po_number', 'project_name',
        'client_id', 'client_address_id', 'delivery_address', 'receiver_name', 'receiver_phone', 'customer_phone',
        'delivery_date', 'original_delivery_date', 'notes', 'status', 'sales_id',
        'approved_by', 'approved_at', 'rejection_reason',
        'rejected_by', 'rejected_at',
        'factory_ready_by', 'factory_ready_by_role', 'factory_ready_at',
        'shipped_by', 'shipped_at', 'delivery_method', 'delivery_notes',
        'completed_by', 'completed_at',
        'cancelled_by', 'cancellation_reason', 'cancelled_at',
        'approval_notes',
        'production_status', 'production_eta', 'production_note',
        'production_updated_by', 'production_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'delivery_date' => 'date',
            'original_delivery_date' => 'date',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'factory_ready_at' => 'datetime',
            'shipped_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'production_eta' => 'date',
            'production_updated_at' => 'datetime',
        ];
    }

    public const STATUS_LABELS = [
        'draft' => 'Draft',
        'menunggu_konfirmasi_admin' => 'Menunggu Konfirmasi Admin',
        'ditolak' => 'Ditolak',
        'disetujui' => 'Pengiriman Sedang Diproses Pabrik',
        'menunggu_dikirim_pabrik' => 'Menunggu Dikirim',
        'menunggu_dikirim_gudang' => 'Menunggu Dikirim',
        'dikirim' => 'Dikirim',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];

    public const PRODUCTION_STATUS_LABELS = [
        'ready' => 'Ready',
        'produksi' => 'Dalam Produksi',
    ];

    public const DELIVERY_METHOD_LABELS = [
        'driver_mki' => 'Driver MKI',
        'delivery' => 'Delivery (Kurir/Ekspedisi)',
    ];

    public function client() { return $this->belongsTo(Client::class); }
    public function address() { return $this->belongsTo(ClientAddress::class, 'client_address_id'); }
    public function sales() { return $this->belongsTo(User::class, 'sales_id'); }
    public function approver() { return $this->belongsTo(User::class, 'approved_by'); }
    public function rejecter() { return $this->belongsTo(User::class, 'rejected_by'); }
    public function factoryReady() { return $this->belongsTo(User::class, 'factory_ready_by'); }
    public function shippedBy() { return $this->belongsTo(User::class, 'shipped_by'); }
    public function completer() { return $this->belongsTo(User::class, 'completed_by'); }
    public function canceller() { return $this->belongsTo(User::class, 'cancelled_by'); }
    public function productionUpdater() { return $this->belongsTo(User::class, 'production_updated_by'); }
    public function items() { return $this->hasMany(ShipmentItem::class); }
    public function attachments() { return $this->hasMany(ShipmentAttachment::class); }
    public function poDocument() { return $this->hasOne(ShipmentAttachment::class)->where('type', 'po_document'); }
    public function dispatchProofs() { return $this->hasMany(ShipmentAttachment::class)->where('type', 'dispatch_proof'); }
    public function suratJalan() { return $this->hasMany(ShipmentAttachment::class)->where('type', 'surat_jalan'); }
    /** Riwayat lampiran yang sudah di-soft-delete (terbaru di atas). */
    public function archivedAttachments() { return $this->hasMany(ShipmentAttachment::class)->onlyTrashed()->latest('deleted_at'); }

    public function scopeVisibleTo($query, User $user)
    {
        if ($user->isSales()) {
            return $query->where('sales_id', $user->id);
        }

        if ($user->isSuperAdmin()) {
            return $query;
        }

        // Draft belum diajukan: tidak tampil bagi Admin/Pabrik/Gudang
        return $query->where('status', '!=', 'draft');
    }

    public function scopeHandledBy($query, User $admin)
    {
        return $query->where(function ($q) use ($admin) {
            $q->where('approved_by', $admin->id)->orWhere('completed_by', $admin->id);
        });
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function isInPlaceEditFor(User $user): bool
    {
        if ($this->status === 'draft') {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return ! in_array($this->status, ['ditolak', 'menunggu_konfirmasi_admin', 'disetujui'], true);
    }

    /**
     * Label singkat untuk Activity Log: "PO-2026-0231 (PT Maju Jaya)".
     */
    public function activityLabel(): string
    {
        $this->loadMissing('client');

        return "{$this->po_number} ({$this->client->name})";
    }

    public function deliveryMethodLabel(): ?string
    {
        if (! $this->delivery_method) {
            return null;
        }

        return self::DELIVERY_METHOD_LABELS[$this->delivery_method] ?? $this->delivery_method;
    }

    /**
     * Alamat pengiriman: pakai kolom delivery_address, fallback ke
     * relasi lama (client_addresses) untuk data yang belum termigrasi.
     */
    public function addressText(): string
    {
        return $this->delivery_address
            ?: ($this->address?->displayLabel() ?? '—');
    }

    public function getFactoryReadyLabel(): string
    {
        if (! $this->factoryReady) {
            return '—';
        }

        $roleLabel = match ($this->factory_ready_by_role) {
            'pabrik' => 'Pabrik',
            'gudang' => 'Gudang',
            default => ucfirst((string) $this->factory_ready_by_role),
        };

        return "{$this->factoryReady->name} ({$roleLabel})";
    }

    public static function generateShipmentNo(): string
    {
        $year = now()->year;

        $counter = DB::table('shipment_counters')->where('year', $year)->lockForUpdate()->first();

        if (! $counter) {
            // Tahun baru: seed dari nomor terbesar yang ada (aman kalau ada data lama)
            $lastNo = static::where('shipment_no', 'like', "SHP-{$year}-%")->max('shipment_no');
            $seed = $lastNo ? (int) substr($lastNo, -5) : 0;

            DB::table('shipment_counters')->insertOrIgnore(['year' => $year, 'last_number' => $seed]);

            $counter = DB::table('shipment_counters')->where('year', $year)->lockForUpdate()->first();
        }

        $next = $counter->last_number + 1;

        DB::table('shipment_counters')->where('year', $year)->update(['last_number' => $next]);

        return sprintf('SHP-%d-%05d', $year, $next);
    }


    public static function createWithNumber(array $attributes): self
    {
        return DB::transaction(fn () => static::create([
            ...$attributes,
            'shipment_no' => static::generateShipmentNo(),
        ]));
    }


    public function submit(): void
    {
        $this->update([
            'status' => 'menunggu_konfirmasi_admin',
            'rejection_reason' => null,
            'rejected_by' => null,
            'rejected_at' => null,
            'approval_notes' => null,
            'approved_by' => null,
            'approved_at' => null,
        ]);
    }

    public function approve(User $admin, ?string $notes = null): void
    {
        $this->client->lockIfSharedOrApproved($this->sales);

        $this->update([
            'status' => 'disetujui',
            'approved_by' => $admin->id,
            'approved_at' => now(),
            'rejection_reason' => null,
            'rejected_by' => null,
            'rejected_at' => null,
            'approval_notes' => $notes,
        ]);
    }


    public function productionLabel(): ?string
    {
        if (! $this->production_status) {
            return null;
        }

        $label = self::PRODUCTION_STATUS_LABELS[$this->production_status] ?? $this->production_status;

        if ($this->production_status === 'produksi' && $this->production_eta) {
            $label .= ' — estimasi siap ' . $this->production_eta->format('d M Y');
        }

        return $label;
    }

    public function updateProduction(User $by, string $status, ?string $eta, ?string $note): bool
    {

        $revert = $status === 'produksi'
            && in_array($this->status, ['menunggu_dikirim_pabrik', 'menunggu_dikirim_gudang'], true);

        $data = [
            'production_status' => $status,
            'production_eta' => $status === 'produksi' ? $eta : null,
            'production_note' => $note,
            'production_updated_by' => $by->id,
            'production_updated_at' => now(),
        ];

        if ($revert) {
            $data += [
                'status' => 'disetujui',
                'factory_ready_by' => null,
                'factory_ready_by_role' => null,
                'factory_ready_at' => null,
            ];
        }

        $this->update($data);

        return $revert;
    }

    public function reject(User $admin, string $reason): void
    {
        $this->update([
            'status' => 'ditolak',
            'rejected_by' => $admin->id,
            'rejected_at' => now(),
            'approved_by' => null,
            'approved_at' => null,
            'rejection_reason' => $reason,
        ]);
    }

    public function markReadyByFactory(User $factoryUser): void
    {
        $status = $factoryUser->isPabrik()
            ? 'menunggu_dikirim_pabrik'
            : 'menunggu_dikirim_gudang';

        $this->update([
            'status' => $status,
            'factory_ready_by' => $factoryUser->id,
            'factory_ready_by_role' => $factoryUser->role,
            'factory_ready_at' => now(),
            'production_status' => 'ready',
            'production_eta' => null,
            'production_note' => null,
            'production_updated_by' => $factoryUser->id,
            'production_updated_at' => now(),
        ]);
    }

    public function markShipped(User $by, string $deliveryMethod, ?string $deliveryNotes = null): void
    {
        $this->update([
            'status' => 'dikirim',
            'shipped_by' => $by->id,
            'shipped_at' => now(),
            'delivery_method' => $deliveryMethod,
            'delivery_notes' => $deliveryNotes,
            'original_delivery_date' => $this->original_delivery_date ?? $this->delivery_date,
            'delivery_date' => now()->toDateString(),
        ]);
    }

    public function cancelDelivery(): void
    {
        $status = $this->factory_ready_by_role === 'pabrik'
            ? 'menunggu_dikirim_pabrik'
            : 'menunggu_dikirim_gudang';

        $this->update([
            'status' => $status,
            'shipped_by' => null,
            'shipped_at' => null,
            'delivery_method' => null,
            'delivery_notes' => null,
            'delivery_date' => $this->original_delivery_date ?? $this->delivery_date,
            'original_delivery_date' => null,
        ]);
    }

    public function complete(User $admin): void
    {
        $this->update([
            'status' => 'selesai',
            'completed_by' => $admin->id,
            'completed_at' => now(),
        ]);
    }

    public function cancel(User $by, string $reason): void
    {
        $this->update([
            'status' => 'dibatalkan',
            'cancelled_by' => $by->id,
            'cancellation_reason' => $reason,
            'cancelled_at' => now(),
        ]);
    }
}