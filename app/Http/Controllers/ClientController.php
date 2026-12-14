<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ClientController extends Controller
{
    /** Pengiriman berstatus ini tidak dihitung di halaman Client. */
    private const EXCLUDED_STATUSES = ['draft', 'dibatalkan'];

    /**
     * Daftar client beserta proyek dan nomor telepon yang pernah dipakai.
     * - Nomor customer ditampilkan di level client.
     * - Nomor penerima ditampilkan di bawah proyeknya masing-masing.
     * - Nomor dinormalisasi (0812 / +62812 / 62812 dianggap sama), diurutkan
     *   dari yang terakhir dipakai.
     * Sales hanya melihat pengiriman miliknya; Admin & Super Admin melihat semua.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $q = trim((string) $request->query('q', ''));
        $like = '%' . addcslashes(mb_strtolower($q), '\\%_') . '%';

        // Pengiriman yang boleh dilihat user & bukan draft/dibatalkan
        $scope = fn ($s) => $s->visibleTo($user)->whereNotIn('status', self::EXCLUDED_STATUSES);

        $clients = Client::query()
            ->whereHas('shipments', $scope)
            ->when($q !== '', function ($query) use ($like, $scope) {
                $query->where(function ($w) use ($like, $scope) {
                    $w->whereRaw('LOWER(name) LIKE ?', [$like])
                        ->orWhereHas('shipments', function ($s) use ($like, $scope) {
                            $scope($s);
                            $s->where(function ($x) use ($like) {
                                $x->whereRaw('LOWER(project_name) LIKE ?', [$like])
                                    ->orWhereRaw('LOWER(receiver_name) LIKE ?', [$like])
                                    ->orWhere('receiver_phone', 'like', $like)
                                    ->orWhere('customer_phone', 'like', $like);
                            });
                        });
                });
            })
            ->with(['shipments' => fn ($s) => $scope($s)->orderByDesc('delivery_date')])
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $clients->through(function (Client $client) {
            // Nomor customer: level client
            $customerPhones = $this->collectPhones($client->shipments, 'customer_phone');

            // Proyek: kelompokkan per nama proyek, nomor penerima per proyek
            $projects = $client->shipments
                ->groupBy(fn ($s) => $s->project_name ?: '(Tanpa nama proyek)')
                ->map(fn ($group, $name) => [
                    'name' => $name,
                    'count' => $group->count(),
                    'last_date' => $group->max('delivery_date'),
                    'addresses' => $group->map(fn ($s) => $s->addressText())
                        ->filter(fn ($a) => $a !== '—')->unique()->values(),
                    'receivers' => $this->collectPhones($group, 'receiver_phone', 'receiver_name'),
                ])
                ->sortByDesc(fn ($p) => $p['last_date']?->timestamp ?? 0)
                ->values();

            $client->setRelation('customerPhones', $customerPhones);
            $client->setRelation('projectGroups', $projects);

            return $client;
        });

        return view('clients.index', compact('clients', 'q'));
    }

    /**
     * Kumpulkan nomor dari sekumpulan pengiriman, gabungkan yang sama
     * (setelah dinormalisasi), urutkan dari yang terakhir dipakai.
     *
     * @return Collection<int, array{phone:string, people:array, count:int, last_used:\Illuminate\Support\Carbon|null}>
     */
    private function collectPhones(Collection $shipments, string $phoneField, ?string $nameField = null): Collection
    {
        $phones = [];

        foreach ($shipments as $s) {
            $raw = $s->{$phoneField};

            if (! filled($raw)) {
                continue;
            }

            $key = $this->normalizePhone($raw);

            if ($key === '') {
                continue;
            }

            $date = $s->delivery_date;

            if (! isset($phones[$key])) {
                $phones[$key] = ['phone' => trim($raw), 'people' => [], 'count' => 0, 'last_used' => $date];
            }

            $phones[$key]['count']++;

            // Penulisan nomor & tanggal yang ditampilkan mengikuti pemakaian terbaru
            if ($date && (! $phones[$key]['last_used'] || $date->gt($phones[$key]['last_used']))) {
                $phones[$key]['last_used'] = $date;
                $phones[$key]['phone'] = trim($raw);
            }

            if ($nameField && filled($s->{$nameField})) {
                $name = trim($s->{$nameField});
                $phones[$key]['people'][mb_strtolower($name)] ??= $name;
            }
        }

        return collect($phones)
            ->map(fn ($p) => [...$p, 'people' => array_values($p['people'])])
            ->sortByDesc(fn ($p) => $p['last_used']?->timestamp ?? 0)
            ->values();
    }

    /**
     * Samakan awalan nomor: 0812..., 62812..., +62812..., 812... => 0812...
     */
    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '62')) {
            return '0' . substr($digits, 2);
        }

        if (! str_starts_with($digits, '0')) {
            return '0' . $digits;
        }

        return $digits;
    }

    public function search(Request $request)
    {
        $term = mb_strtolower(trim((string) $request->query('q', '')));

        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $escaped = addcslashes($term, '\\%_');

        $names = Client::whereRaw('LOWER(name) LIKE ?', ['%' . $escaped . '%'])
            ->orderByRaw('LOWER(name) LIKE ? DESC', [$escaped . '%']) // yang diawali kata kunci di atas
            ->orderBy('name')
            ->limit(8)
            ->pluck('name');

        return response()->json($names);
    }
}