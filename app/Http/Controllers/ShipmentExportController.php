<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Shipment;
use App\Support\Phone;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShipmentExportController extends Controller
{

    private const CHUNK_SIZE = 500;

    public function download(Request $request): StreamedResponse
    {
        $user = $request->user();

        $filters = $request->validate([
            'sales_id' => 'nullable|integer',
            'admin_id' => 'nullable|integer',
            'status' => 'nullable|string|in:' . implode(',', array_keys(Shipment::STATUS_LABELS)),
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
        ]);

        // Kalau rentang tanggal terbalik, tukar otomatis
        if (! empty($filters['date_from']) && ! empty($filters['date_to']) && $filters['date_from'] > $filters['date_to']) {
            [$filters['date_from'], $filters['date_to']] = [$filters['date_to'], $filters['date_from']];
        }

        $query = Shipment::with(['client', 'address', 'sales', 'approver', 'shippedBy', 'completer', 'items'])
            ->visibleTo($user);

        if ($user->isAdmin() || $user->isSuperAdmin()) {
            $query->when($filters['sales_id'] ?? null, fn ($q, $v) => $q->where('sales_id', $v));
        }

        if ($user->isSuperAdmin()) {
            $query->when($filters['admin_id'] ?? null, fn ($q, $v) => $q->where(function ($q2) use ($v) {
                $q2->where('approved_by', $v)->orWhere('completed_by', $v);
            }));
        }

        $query->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['date_to'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v));

        $total = (clone $query)->count();

        ActivityLog::record('shipment.exported', "{$user->name} mengekspor {$total} data pengiriman.");

        if (! empty($filters['date_from']) && ! empty($filters['date_to'])) {
            $filename = 'pengiriman-' . str_replace('-', '', $filters['date_from'])
                . '_' . str_replace('-', '', $filters['date_to']) . '.csv';
        } else {
            $filename = 'pengiriman-' . now()->format('Ymd-His') . '.csv';
        }

        $delimiter = ';';

        $safe = fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;

        // FIX: Excel mengubah deretan angka panjang (mis. 6281234567890) menjadi
        // 6.28E+11. Format ="..." memaksa Excel menampilkannya sebagai teks.
        // Aman dari CSV-injection karena isinya hanya digit (hasil Phone::to62).
        $asText = fn (string $digits) => $digits === '' ? '-' : '="' . $digits . '"';

        return response()->streamDownload(function () use ($query, $delimiter, $safe, $asText) {
            @set_time_limit(0);

            $out = fopen('php://output', 'w');

            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'No Pengiriman', 'No PO', 'Nama Proyek', 'Tanggal Pembuatan', 'Customer', 'No Telp Customer', 'Alamat',
                'Nama Penerima', 'No Telp Penerima', 'Tanggal Kirim', 'Sales',
                'Disetujui Oleh', 'Dikirim Oleh', 'Metode Pengiriman', 'Catatan Pengiriman',
                'Ditutup Oleh', 'Status', 'Barang',
            ], $delimiter, '"', '');

            $written = 0;

            foreach ($query->lazyByIdDesc(self::CHUNK_SIZE) as $s) {
                $items = $s->items->map(fn ($i) => "{$i->product_name} x{$i->quantity} {$i->unit}")->implode(', ');

                $row = array_map($safe, [
                    $s->shipment_no,
                    $s->po_number,
                    $s->project_name ?? '-',
                    $s->created_at->format('d-m-Y H:i'),
                    $s->client->name,
                    '', // index 5: No Telp Customer (diisi di bawah)
                    $s->addressText(),
                    $s->receiver_name ?? '-',
                    '', // index 8: No Telp Penerima (diisi di bawah)
                    $s->delivery_date->format('d-m-Y'),
                    $s->sales->name,
                    $s->approver?->name ?? '-',
                    $s->shippedBy?->name ?? '-',
                    $s->deliveryMethodLabel() ?? '-',
                    $s->delivery_notes ?? '-',
                    $s->completer?->name ?? '-',
                    $s->statusLabel(),
                    $items,
                ]);

                $row[5] = $asText(Phone::to62($s->customer_phone));
                $row[8] = $asText(Phone::to62($s->receiver_phone));

                // No PO yang murni angka panjang juga bisa rusak di Excel
                if (is_string($s->po_number) && preg_match('/^\d{11,}$/', $s->po_number)) {
                    $row[1] = $asText($s->po_number);
                }

                fputcsv($out, $row, $delimiter, '"', '');

                if (++$written % self::CHUNK_SIZE === 0) {
                    flush();
                }
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}