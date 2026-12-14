<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\ShipmentAttachment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AttachmentController extends Controller
{
    /** Route-nya memakai ->withTrashed() supaya Super Admin bisa membuka file yang sudah dihapus. */
    public function show(Request $request, ShipmentAttachment $attachment)
    {
        $shipment = $attachment->shipment;
        $user = $request->user();

        $this->authorize('view', $shipment);

        if (! $attachment->viewableBy($user, $shipment)) {
            ActivityLog::record(
                'access.denied',
                "{$user->name} ({$user->roleLabel()}) mencoba membuka {$attachment->typeLabel()}"
                    . ($attachment->trashed() ? ' (sudah dihapus)' : '')
                    . " milik {$shipment->activityLabel()} tanpa hak akses.",
                $shipment
            );

            abort(403, 'Anda tidak memiliki hak akses untuk dokumen ini.');
        }

        $disk = collect(['local', 'public'])
            ->first(fn ($d) => Storage::disk($d)->exists($attachment->file_path));

        abort_unless($disk, 404);

        return Storage::disk($disk)->response(
            $attachment->file_path,
            $attachment->original_name,
            ['X-Content-Type-Options' => 'nosniff']
        );
    }

    /**
     * Hapus lampiran = SOFT DELETE. Baris di database ditandai (deleted_at,
     * deleted_by, delete_reason) dan file fisik dibiarkan di disk private.
     * Alasan wajib diisi agar bisa diaudit.
     */
    public function destroy(Request $request, ShipmentAttachment $attachment)
    {
        $user = $request->user();

        $validated = $request->validate([
            'reason' => 'required|string|min:3|max:255',
        ], [
            'reason.required' => 'Alasan penghapusan wajib diisi.',
            'reason.min' => 'Alasan penghapusan minimal 3 karakter.',
        ]);

        $shipment = $attachment->shipment;
        $shipment->load('attachments');

        $this->authorize('view', $shipment);

        abort_unless($attachment->viewableBy($user, $shipment), 403, 'Anda tidak memiliki hak akses untuk dokumen ini.');

        abort_unless(
            $attachment->deletableBy($user, $shipment),
            403,
            'Anda tidak bisa menghapus lampiran ini.'
        );

        $name = $attachment->original_name;
        $label = $attachment->typeLabel();
        $reason = trim($validated['reason']);

        $attachment->archive($user, $reason);

        ActivityLog::record(
            'shipment.attachment_deleted',
            "{$user->name} ({$user->roleLabel()}) menghapus (soft delete) lampiran {$label} \"{$name}\" dari {$shipment->activityLabel()}. Alasan: {$reason}",
            $shipment,
            [
                'attachment_id' => $attachment->id,
                'type' => $attachment->type,
                'file' => $name,
                'file_path' => $attachment->file_path,
                'uploaded_by' => $attachment->uploaded_by,
                'reason' => $reason,
                'status' => $shipment->status,
            ]
        );

        if (in_array($attachment->type, ['surat_jalan', 'dispatch_proof'], true)) {
            User::where('role', 'super_admin')
                ->where('status', 'active')
                ->where('id', '!=', $user->id)
                ->get()
                ->each(fn ($sa) => AppNotification::send(
                    $sa,
                    'Lampiran penting dihapus',
                    "{$user->name} ({$user->roleLabel()}) menghapus {$label} \"{$name}\" dari {$shipment->activityLabel()}. Alasan: {$reason}",
                    route('shipments.show', $shipment)
                ));
        }

        return back()->with('success', "{$label} \"{$name}\" dihapus (tersimpan di riwayat).");
    }
}