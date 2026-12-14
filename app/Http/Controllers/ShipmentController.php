<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\Client;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ShipmentController extends Controller
{
    private const DISK = 'local';

    private function transition(Shipment &$shipment, array $fromStatuses, string $ability, callable $apply): bool
    {
        return DB::transaction(function () use (&$shipment, $fromStatuses, $ability, $apply) {
            $fresh = Shipment::lockForUpdate()->findOrFail($shipment->id);
            $shipment = $fresh;

            if (! in_array($fresh->status, $fromStatuses, true)) {
                return false;
            }

            $this->authorize($ability, $fresh);
            $apply($fresh);

            return true;
        });
    }

    private function alreadyProcessed(Shipment $shipment)
    {
        return back()->with('success', 'Pengiriman ini sudah diproses sebelumnya (status saat ini: ' . $shipment->statusLabel() . ').');
    }

    private function activeUsers(array $roles)
    {
        return User::whereIn('role', $roles)->where('status', 'active')->get();
    }


    private function shipmentLabel(Shipment $shipment): string
    {
        $shipment->loadMissing('client');

        $project = filled($shipment->project_name) ? $shipment->project_name : '-';

        return "Pengiriman {$shipment->po_number} (Client: {$shipment->client->name}, Proyek: {$project})";
    }

    /** Cari client berdasarkan nama (tidak peduli huruf besar/kecil); buat baru kalau belum ada. */
    private function resolveClient(User $user, string $name): Client
    {
        $name = trim($name);

        return Client::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first()
            ?? Client::firstOrCreate(
                ['name' => $name],
                ['created_by' => $user->id]
            );
    }

    private function deleteStoredFile(string $path): void
    {
        foreach ([self::DISK, 'public'] as $disk) {
            Storage::disk($disk)->delete($path);
        }
    }

    private function deleteStoredFiles(array $paths): void
    {
        foreach ($paths as $path) {
            $this->deleteStoredFile($path);
        }
    }

    /** Aturannya ada di Shipment::isInPlaceEditFor() (dipakai juga oleh view edit). */
    private function isInPlaceEdit(User $user, Shipment $shipment): bool
    {
        return $shipment->isInPlaceEditFor($user);
    }

    /** Ubah input opsional: kosong -> null, selain itu di-trim. */
    private function optionalTrim(array $validated, string $key): ?string
    {
        return filled($validated[$key] ?? null) ? trim($validated[$key]) : null;
    }

    private function rules(bool $allowSave = false): array
    {
        return [
            'po_number' => 'required|string|max:100',
            'project_name' => 'required|string|max:150',
            'client_name' => 'required|string|max:150',
            'delivery_address' => 'required|string|max:255',
            'receiver_name' => 'nullable|string|max:100',
            'receiver_phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{6,30}$/'],
            'customer_phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{6,30}$/'],
            'delivery_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_name' => 'required|string|max:255',
            'items.*.unit' => 'required|string|max:50',
            'items.*.quantity' => 'required|integer|min:1',
            'po_document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'submit_action' => 'required|in:draft,submit' . ($allowSave ? ',save' : ''),
        ];
    }

    private function ruleMessages(): array
    {
        return [
            'receiver_phone.regex' => 'No. telp penerima hanya boleh berisi angka, spasi, +, -, dan tanda kurung (minimal 6 karakter).',
            'customer_phone.regex' => 'No. telp customer hanya boleh berisi angka, spasi, +, -, dan tanda kurung (minimal 6 karakter).',
        ];
    }

    private function ruleAttributes(): array
    {
        return [
            'project_name' => 'nama proyek',
            'client_name' => 'nama customer',
            'delivery_address' => 'alamat pengiriman',
            'receiver_name' => 'nama penerima',
            'receiver_phone' => 'no. telp penerima',
            'customer_phone' => 'no. telp customer',
        ];
    }


    public function index(Request $request)
    {
        $user = $request->user();

        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'status' => ['nullable', 'string', 'max:200', function ($attribute, $value, $fail) {
                foreach (explode(',', $value) as $s) {
                    if (! array_key_exists($s, Shipment::STATUS_LABELS)) {
                        $fail('Status tidak valid.');
                        return;
                    }
                }
            }],
            'client_id' => 'nullable|integer',
            'created_from' => 'nullable|date',
            'created_to' => 'nullable|date',
            'delivery_from' => 'nullable|date',
            'delivery_to' => 'nullable|date',
            'sales_id' => 'nullable|integer',
            'approved_by' => 'nullable|integer',
            'project_name' => 'nullable|string|max:150',
        ]);

        foreach ([['created_from', 'created_to'], ['delivery_from', 'delivery_to']] as [$from, $to]) {
            if (! empty($filters[$from]) && ! empty($filters[$to]) && $filters[$from] > $filters[$to]) {
                [$filters[$from], $filters[$to]] = [$filters[$to], $filters[$from]];
            }
        }

        $shipments = Shipment::with(['client', 'sales', 'approver'])
            ->visibleTo($user)
            // Cari berdasarkan No PO, No Pengiriman, Nama Proyek, atau Nama Customer (tidak peduli huruf besar/kecil)
            ->when($filters['q'] ?? null, function ($query, $term) {
                $like = '%' . addcslashes(mb_strtolower(trim($term)), '\\%_') . '%';

                $query->where(function ($q) use ($like) {
                    $q->whereRaw('LOWER(po_number) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(shipment_no) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(project_name) LIKE ?', [$like])
                        ->orWhereHas('client', fn ($c) => $c->whereRaw('LOWER(name) LIKE ?', [$like]))
                        ->orWhereHas('sales', fn ($s) => $s->whereRaw('LOWER(name) LIKE ?', [$like]));
                });
            })
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->whereIn('status', explode(',', $v)))
            ->when($filters['client_id'] ?? null, fn ($q, $v) => $q->where('client_id', $v))
            // Tanggal pembuatan
            ->when($filters['created_from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['created_to'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            // Tanggal kirim
            ->when($filters['delivery_from'] ?? null, fn ($q, $v) => $q->whereDate('delivery_date', '>=', $v))
            ->when($filters['delivery_to'] ?? null, fn ($q, $v) => $q->whereDate('delivery_date', '<=', $v))
            // Sales pembuat
            ->when(! $user->isSales() && ($filters['sales_id'] ?? null), fn ($q) => $q->where('sales_id', $filters['sales_id']))
            // Admin yang menyetujui
            ->when($filters['approved_by'] ?? null, fn ($q, $v) => $q->where('approved_by', $v))
            // Nama proyek (mengandung kata kunci, tidak peduli huruf besar/kecil)
            ->when($filters['project_name'] ?? null, function ($q, $v) {
                $like = '%' . addcslashes(mb_strtolower(trim($v)), '\\%_') . '%';
                $q->whereRaw('LOWER(project_name) LIKE ?', [$like]);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        // Dropdown filter
        $salesUsers = ! $user->isSales()
            ? User::where('role', 'sales')->orderBy('name')->get(['id', 'name'])
            : collect();

        $approverUsers = User::whereIn('role', ['admin', 'super_admin'])
            ->orderBy('name')
            ->get(['id', 'name']);

        // Dipakai dropdown "Unduh data"
        $adminUsers = $user->isSuperAdmin()
            ? User::where('role', 'admin')->orderBy('name')->get(['id', 'name'])
            : collect();

        // Saran nama proyek yang sudah ada (hanya dari pengiriman yang boleh dilihat user)
        $projectNames = Shipment::visibleTo($user)
            ->whereNotNull('project_name')
            ->distinct()
            ->orderBy('project_name')
            ->limit(300)
            ->pluck('project_name');

        return view('shipments.index', compact('shipments', 'salesUsers', 'approverUsers', 'adminUsers', 'projectNames'));
    }

    public function create()
    {
        $this->authorize('create', Shipment::class);

        return view('shipments.create');
    }

    public function store(Request $request)
    {
        $this->authorize('create', Shipment::class);

        $validated = $request->validate($this->rules(), $this->ruleMessages(), $this->ruleAttributes());

        $storedPoDocPath = null;

        try {
            $shipment = DB::transaction(function () use ($validated, $request, &$storedPoDocPath) {
                if ($storedPoDocPath) {
                    $this->deleteStoredFile($storedPoDocPath);
                    $storedPoDocPath = null;
                }

                $user = $request->user();

                $client = $this->resolveClient($user, $validated['client_name']);

                $shipment = Shipment::createWithNumber([
                    'po_number' => $validated['po_number'],
                    'project_name' => trim($validated['project_name']),
                    'client_id' => $client->id,
                    'client_address_id' => null,
                    'delivery_address' => trim($validated['delivery_address']),
                    'receiver_name' => $this->optionalTrim($validated, 'receiver_name'),
                    'receiver_phone' => $this->optionalTrim($validated, 'receiver_phone'),
                    'customer_phone' => $this->optionalTrim($validated, 'customer_phone'),
                    'delivery_date' => $validated['delivery_date'],
                    'notes' => $validated['notes'] ?? null,
                    'status' => 'draft',
                    'sales_id' => $user->id,
                ]);

                foreach ($validated['items'] as $item) {
                    $shipment->items()->create($item);
                }

                if ($request->hasFile('po_document')) {
                    $file = $request->file('po_document');
                    $storedPoDocPath = $file->store('po-documents', self::DISK);

                    $shipment->attachments()->create([
                        'type' => 'po_document',
                        'file_path' => $storedPoDocPath,
                        'original_name' => $file->getClientOriginalName(),
                        'uploaded_by' => $user->id,
                    ]);
                }

                if ($validated['submit_action'] === 'submit') {
                    $shipment->submit();

                    $this->activeUsers(['admin'])->each(fn ($admin) => AppNotification::send(
                        $admin,
                        'Pengiriman baru menunggu konfirmasi',
                        "{$this->shipmentLabel($shipment)} diajukan oleh {$user->name}.",
                        route('shipments.show', $shipment)
                    ));

                    ActivityLog::record('shipment.submitted', "{$user->name} mengajukan pengiriman {$shipment->activityLabel()}.", $shipment);
                } else {
                    ActivityLog::record('shipment.draft_saved', "{$user->name} menyimpan draft pengiriman {$shipment->activityLabel()}.", $shipment);
                }

                return $shipment;
            }, 3); 
        } catch (\Throwable $e) {
            if ($storedPoDocPath) {
                $this->deleteStoredFile($storedPoDocPath);
            }

            throw $e;
        }

        return redirect()->route('shipments.show', $shipment)
            ->with('success', 'Pengiriman berhasil disimpan.')
            ->with('clear_draft', true);
    }

    public function show(Shipment $shipment)
    {
        $this->authorize('view', $shipment);
        $shipment->load(['client', 'address', 'sales', 'approver', 'rejecter', 'factoryReady', 'shippedBy', 'completer', 'canceller', 'productionUpdater', 'items', 'attachments.uploader']);

        if (auth()->user()->isAdmin() || auth()->user()->isSuperAdmin()) {
            $shipment->load(['archivedAttachments.uploader', 'archivedAttachments.deleter']);
        }

        return view('shipments.show', compact('shipment'));
    }

    public function edit(Shipment $shipment)
    {
        $this->authorize('update', $shipment);
        $shipment->load(['client', 'address', 'items']);

        return view('shipments.edit', compact('shipment'));
    }

    public function update(Request $request, Shipment $shipment)
    {
        $this->authorize('update', $shipment);

        $validated = $request->validate(
            $this->rules($this->isInPlaceEdit($request->user(), $shipment)),
            $this->ruleMessages(),
            $this->ruleAttributes()
        );

        $filesToDelete = [];
        $newlyStoredPath = null;

        try {
            DB::transaction(function () use ($validated, $request, &$shipment, &$filesToDelete, &$newlyStoredPath) {
                $user = $request->user();

                $shipment = Shipment::with('items')->lockForUpdate()->findOrFail($shipment->id);
                $this->authorize('update', $shipment);

                $wasRejected = $shipment->status === 'ditolak';
                $wasWaitingAdmin = $shipment->status === 'menunggu_konfirmasi_admin';
                $wasApproved = $shipment->status === 'disetujui';

                $inPlace = $this->isInPlaceEdit($user, $shipment);

                if (! $inPlace && $validated['submit_action'] === 'save') {
                    throw ValidationException::withMessages([
                        'submit_action' => 'Status pengiriman sudah berubah. Muat ulang halaman lalu coba lagi.',
                    ]);
                }

                // FIX #4: saat status "dikirim", delivery_date berisi tanggal kirim AKTUAL
                // (diisi markShipped) dan tanggal rencana awal disimpan di original_delivery_date.
                // Kalau diedit di sini, hasilnya akan hilang/rusak saat cancelDelivery(),
                // jadi tanggal dikunci dan input dari form diabaikan.
                if ($shipment->status === 'dikirim') {
                    $validated['delivery_date'] = $shipment->delivery_date->format('Y-m-d');
                }

                $submitAction = $inPlace
                    ? 'save'
                    : ($wasApproved ? 'submit' : $validated['submit_action']);

                $previousSnapshot = [
                    'po_number' => $shipment->po_number,
                    'project_name' => $shipment->project_name,
                    'delivery_address' => $shipment->addressText(),
                    'receiver_name' => $shipment->receiver_name,
                    'receiver_phone' => $shipment->receiver_phone,
                    'customer_phone' => $shipment->customer_phone,
                    'delivery_date' => optional($shipment->delivery_date)->format('Y-m-d'),
                    'notes' => $shipment->notes,
                    'items' => $shipment->items->map(fn ($i) => [
                        'product_name' => $i->product_name,
                        'unit' => $i->unit,
                        'quantity' => $i->quantity,
                    ])->all(),
                ];

                $client = $this->resolveClient($user, $validated['client_name']);

                $shipment->update([
                    'po_number' => $validated['po_number'],
                    'project_name' => trim($validated['project_name']),
                    'client_id' => $client->id,
                    'delivery_address' => trim($validated['delivery_address']),
                    'receiver_name' => $this->optionalTrim($validated, 'receiver_name'),
                    'receiver_phone' => $this->optionalTrim($validated, 'receiver_phone'),
                    'customer_phone' => $this->optionalTrim($validated, 'customer_phone'),
                    'delivery_date' => $validated['delivery_date'],
                    'notes' => $validated['notes'] ?? null,
                ]);

                // Pastikan label notifikasi & activity log memakai client terbaru
                $shipment->setRelation('client', $client);

                $shipment->items()->delete();
                foreach ($validated['items'] as $item) {
                    $shipment->items()->create($item);
                }

                if ($request->hasFile('po_document')) {
                    foreach ($shipment->poDocument()->get() as $old) {
                        $old->archive($user, 'Diganti dengan file PO baru');
                    }

                    $file = $request->file('po_document');
                    $newlyStoredPath = $file->store('po-documents', self::DISK);

                    $shipment->attachments()->create([
                        'type' => 'po_document',
                        'file_path' => $newlyStoredPath,
                        'original_name' => $file->getClientOriginalName(),
                        'uploaded_by' => $user->id,
                    ]);
                }

                $newSnapshot = [
                    'po_number' => $validated['po_number'],
                    'project_name' => trim($validated['project_name']),
                    'delivery_address' => trim($validated['delivery_address']),
                    'receiver_name' => $this->optionalTrim($validated, 'receiver_name'),
                    'receiver_phone' => $this->optionalTrim($validated, 'receiver_phone'),
                    'customer_phone' => $this->optionalTrim($validated, 'customer_phone'),
                    'delivery_date' => $validated['delivery_date'],
                    'notes' => $validated['notes'] ?? null,
                    'items' => $validated['items'],
                ];

                if ($submitAction === 'save') {
                    // Edit di tempat: status tidak berubah, pihak terkait diberi tahu
                    $recipients = collect([$shipment->sales])->merge($this->activeUsers(['admin']));

                    if (in_array($shipment->status, ['disetujui', 'menunggu_dikirim_pabrik', 'menunggu_dikirim_gudang', 'dikirim'], true)) {
                        $recipients = $recipients->merge($this->activeUsers(['pabrik', 'gudang']));
                    }

                    $recipients->filter()
                        ->reject(fn ($u) => $u->id === $user->id)
                        ->unique('id')
                        ->each(fn ($u) => AppNotification::send(
                            $u,
                            'Data pengiriman diubah',
                            "{$this->shipmentLabel($shipment)} diubah oleh {$user->name} ({$user->roleLabel()}). Status tetap: {$shipment->statusLabel()}.",
                            route('shipments.show', $shipment)
                        ));

                    ActivityLog::record(
                        'shipment.edited',
                        "{$user->name} ({$user->roleLabel()}) mengedit data pengiriman {$shipment->activityLabel()} (status tetap {$shipment->statusLabel()}).",
                        $shipment,
                        ['status' => $shipment->status, 'before' => $previousSnapshot, 'after' => $newSnapshot],
                    );
                } elseif ($submitAction === 'submit') {
                    $shipment->submit();

                    $title = match (true) {
                        $wasApproved => 'Pengiriman diedit setelah disetujui — perlu persetujuan ulang',
                        $wasRejected => 'Pengiriman diperbaiki & diajukan ulang',
                        default => 'Pengiriman diajukan ulang',
                    };

                    $this->activeUsers(['admin'])->each(fn ($admin) => AppNotification::send(
                        $admin,
                        $title,
                        "{$this->shipmentLabel($shipment)} diubah oleh {$user->name} dan menunggu persetujuan Anda.",
                        route('shipments.show', $shipment)
                    ));

                    if ($wasApproved) {
                        $this->activeUsers(['pabrik', 'gudang'])->each(fn ($u) => AppNotification::send(
                            $u,
                            'Persetujuan pengiriman dibatalkan sementara',
                            "{$this->shipmentLabel($shipment)} diedit oleh {$user->name} ({$user->roleLabel()}) dan menunggu persetujuan ulang Admin. Jangan disiapkan dulu.",
                            route('shipments.show', $shipment)
                        ));
                    }

                    ActivityLog::record(
                        'shipment.edited_resubmitted',
                        "{$user->name} mengedit dan mengajukan ulang pengiriman {$shipment->activityLabel()}"
                            . ($wasApproved
                                ? ' setelah disetujui Admin (perlu persetujuan ulang).'
                                : ($wasRejected ? ' setelah ditolak Admin.' : '.')),
                        $shipment,
                        ['before' => $previousSnapshot, 'after' => $newSnapshot],
                    );
                } else {
                    $shipment->update([
                        'status' => 'draft',
                        'rejection_reason' => null,
                        'rejected_by' => null,
                        'rejected_at' => null,
                        'approved_by' => null,
                        'approved_at' => null,
                    ]);

                    ActivityLog::record(
                        'shipment.edited_draft',
                        $wasWaitingAdmin
                            ? "{$user->name} menarik kembali pengiriman {$shipment->activityLabel()} dari Admin dan menyimpannya sebagai draft."
                            : "{$user->name} mengedit draft pengiriman {$shipment->activityLabel()}.",
                        $shipment,
                        ['before' => $previousSnapshot, 'after' => $newSnapshot],
                    );
                }
            });
        } catch (\Throwable $e) {
            if ($newlyStoredPath) {
                $this->deleteStoredFile($newlyStoredPath);
            }

            throw $e;
        }

        $this->deleteStoredFiles($filesToDelete);

        return redirect()->route('shipments.show', $shipment)->with('success', 'Perubahan berhasil disimpan.');
    }

    public function approve(Request $request, Shipment $shipment)
    {
        $validated = $request->validate(['approval_notes' => 'nullable|string|max:500']);
        $notes = filled($validated['approval_notes'] ?? null) ? trim($validated['approval_notes']) : null;
        $noteSuffix = $notes ? " Catatan Admin: {$notes}" : '';

        $ok = $this->transition($shipment, ['menunggu_konfirmasi_admin'], 'approve',
            fn ($s) => $s->approve($request->user(), $notes));

        if (! $ok) {
            return $this->alreadyProcessed($shipment);
        }

        $label = $this->shipmentLabel($shipment);

        AppNotification::send(
            $shipment->sales,
            'Pengiriman disetujui',
            "{$label} telah disetujui oleh {$request->user()->name}.{$noteSuffix}",
            route('shipments.show', $shipment)
        );

        $this->activeUsers(['pabrik', 'gudang'])->each(fn ($g) => AppNotification::send(
            $g,
            'Barang perlu disiapkan',
            "{$label} disetujui oleh {$request->user()->name} dan siap untuk disiapkan.{$noteSuffix}",
            route('shipments.show', $shipment)
        ));

        ActivityLog::record(
            'shipment.approved',
            "{$request->user()->name} menyetujui pengiriman {$shipment->activityLabel()}." . ($notes ? " Catatan: {$notes}" : ''),
            $shipment,
            ['approval_notes' => $notes]
        );

        return back()->with('success', 'Pengiriman disetujui.');
    }

    public function reject(Request $request, Shipment $shipment)
    {
        $validated = $request->validate(['reason' => 'required|string|max:255']);

        $ok = $this->transition($shipment, ['menunggu_konfirmasi_admin'], 'approve',
            fn ($s) => $s->reject($request->user(), $validated['reason']));

        if (! $ok) {
            return $this->alreadyProcessed($shipment);
        }

        AppNotification::send(
            $shipment->sales,
            'Pengiriman ditolak',
            "{$this->shipmentLabel($shipment)} ditolak oleh {$request->user()->name}: {$validated['reason']}",
            route('shipments.show', $shipment)
        );

        ActivityLog::record('shipment.rejected', "{$request->user()->name} menolak pengiriman {$shipment->activityLabel()}: {$validated['reason']}", $shipment);

        return back()->with('success', 'Pengiriman ditolak.');
    }

    public function markReadyByFactory(Request $request, Shipment $shipment)
    {
        $missingProduction = false;

        $ok = $this->transition($shipment, ['disetujui'], 'markReadyByFactory',
            function ($s) use ($request, &$missingProduction) {
                // Status kesiapan barang (Pabrik) wajib diisi sebelum barang ditandai siap
                if (! $s->production_status) {
                    $missingProduction = true;
                    return;
                }

                $s->markReadyByFactory($request->user());
            });

        if (! $ok) {
            return $this->alreadyProcessed($shipment);
        }

        if ($missingProduction) {
            return back()->withErrors([
                'production_status' => 'Status kesiapan barang (Pabrik) wajib diisi dulu sebelum menandai barang siap.',
            ]);
        }

        $recipients = collect([$shipment->sales])
            ->merge($this->activeUsers(['admin']))
            ->merge($this->activeUsers(['pabrik', 'gudang']))
            ->filter()
            ->reject(fn ($u) => $u->id === $request->user()->id)
            ->unique('id');

        $factoryRole = $request->user()->isPabrik() ? 'Pabrik' : 'Gudang';

        $label = $this->shipmentLabel($shipment);

        $recipients->each(fn ($u) => AppNotification::send(
            $u,
            "✅ Barang Sudah Disiapkan ({$factoryRole})",
            "{$label} sudah disiapkan oleh {$request->user()->name} ({$factoryRole}) dan siap dikirim.",
            route('shipments.show', $shipment)
        ));

        ActivityLog::record(
            'shipment.ready_by_factory',
            "{$request->user()->name} ({$request->user()->roleLabel()}) menandai barang {$shipment->activityLabel()} siap untuk dikirim.",
            $shipment
        );

        return back()->with('success', 'Barang ditandai siap. Notifikasi dikirim ke semua pihak terkait.');
    }

    public function markShipped(Request $request, Shipment $shipment)
    {
        $this->authorize('view', $shipment);

        // FIX #3: foto dikompres otomatis di browser (lihat show.blade.php), jadi
        // yang sampai ke server biasanya < 1-2MB. Batas 10MB (10240 KB) di sini
        // adalah jaring pengaman kalau kompresi di browser gagal / tidak didukung.
        $validated = $request->validate([
            'delivery_method' => 'required|in:driver_mki,delivery',
            'delivery_notes' => 'nullable|string|max:255',
            'proof_photos' => 'required|array|min:1|max:10',
            'proof_photos.*' => 'file|mimes:jpg,jpeg,png,webp|max:10240|dimensions:min_width=100,min_height=100',
        ], [
            'proof_photos.max' => 'Maksimal 10 foto bukti sekali kirim.',
            'proof_photos.*.max' => 'Ukuran tiap foto maksimal 10MB.',
            'proof_photos.*.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'proof_photos.*.uploaded' => 'Foto gagal diunggah. Ukuran file terlalu besar atau koneksi terputus, coba lagi.',
        ]);

        $storedProofPaths = [];
        $missingSuratJalan = false;

        try {
            $ok = $this->transition(
                $shipment,
                ['menunggu_dikirim_pabrik', 'menunggu_dikirim_gudang'],
                'markShipped',
                function ($s) use ($validated, $request, &$storedProofPaths, &$missingSuratJalan) {
                    // Alur: barang siap -> surat jalan -> baru boleh dikirim
                    if (! $s->suratJalan()->exists()) {
                        $missingSuratJalan = true;
                        return;
                    }

                    foreach ($validated['proof_photos'] as $photo) {
                        $path = $photo->store('dispatch-proofs', self::DISK);
                        $storedProofPaths[] = $path;

                        $s->attachments()->create([
                            'type' => 'dispatch_proof',
                            'file_path' => $path,
                            'original_name' => $photo->getClientOriginalName(),
                            'uploaded_by' => $request->user()->id,
                        ]);
                    }

                    $s->markShipped(
                        $request->user(),
                        $validated['delivery_method'],
                        $validated['delivery_notes'] ?? null
                    );
                }
            );
        } catch (\Throwable $e) {
            $this->deleteStoredFiles($storedProofPaths);
            throw $e;
        }

        if (! $ok) {
            $this->deleteStoredFiles($storedProofPaths);

            return $this->alreadyProcessed($shipment);
        }

        if ($missingSuratJalan) {
            return back()->withErrors([
                'surat_jalan' => 'Surat jalan wajib diunggah dulu (oleh Admin/Pabrik) sebelum barang bisa ditandai dikirim.',
            ]);
        }

        $label = $this->shipmentLabel($shipment);

        // Admin (perlu konfirmasi akhir) dan Sales pemilik pengiriman (supaya bisa mengabari customer)
        collect([$shipment->sales])
            ->merge($this->activeUsers(['admin']))
            ->filter()
            ->reject(fn ($u) => $u->id === $request->user()->id)
            ->unique('id')
            ->each(fn ($u) => AppNotification::send(
                $u,
                $u->isSales() ? 'Pengiriman sedang dikirim' : 'Menunggu konfirmasi akhir',
                "{$label} ditandai dikirim oleh {$request->user()->name} via {$shipment->deliveryMethodLabel()}.",
                route('shipments.show', $shipment)
            ));

        ActivityLog::record(
            'shipment.shipped',
            "{$request->user()->name} menandai {$shipment->activityLabel()} sebagai dikirim via {$shipment->deliveryMethodLabel()}.",
            $shipment,
            [
                // Snapshot dokumen saat barang dikirim (bahan audit)
                'surat_jalan_ids' => $shipment->suratJalan()->pluck('id')->all(),
                'proof_count' => count($storedProofPaths),
            ]
        );

        return back()->with('success', 'Status diperbarui menjadi Dikirim.');
    }

    public function cancelDelivery(Request $request, Shipment $shipment)
    {
        $this->authorize('view', $shipment);

        $previousMethod = '-';

        $ok = $this->transition($shipment, ['dikirim'], 'cancelDelivery', function ($s) use (&$previousMethod) {
            $previousMethod = $s->deliveryMethodLabel() ?? '-';
            $s->cancelDelivery();
        });

        if (! $ok) {
            return $this->alreadyProcessed($shipment);
        }

        $label = $this->shipmentLabel($shipment);

        collect([$shipment->sales])
            ->merge($this->activeUsers(['admin', 'pabrik', 'gudang']))
            ->filter()
            ->reject(fn ($u) => $u->id === $request->user()->id)
            ->unique('id')
            ->each(fn ($u) => AppNotification::send(
                $u,
                'Pengiriman dibatalkan, perlu dikirim ulang',
                "{$label} status kirimnya dibatalkan oleh {$request->user()->name} (sebelumnya via {$previousMethod}) dan dikembalikan ke antrian untuk dikirim ulang.",
                route('shipments.show', $shipment)
            ));

        ActivityLog::record(
            'shipment.delivery_cancelled',
            "{$request->user()->name} membatalkan status Dikirim untuk {$shipment->activityLabel()} (metode sebelumnya: {$previousMethod}), dikembalikan ke antrian menunggu dikirim.",
            $shipment,
        );

        return back()->with('success', 'Pengiriman dibatalkan dan dikembalikan ke antrian untuk dipilih ulang metodenya.');
    }

    public function complete(Request $request, Shipment $shipment)
    {
        $ok = $this->transition($shipment, ['dikirim'], 'complete',
            fn ($s) => $s->complete($request->user()));

        if (! $ok) {
            return $this->alreadyProcessed($shipment);
        }

        if ($shipment->sales && $shipment->sales->id !== $request->user()->id) {
            AppNotification::send(
                $shipment->sales,
                'Pengiriman selesai',
                "{$this->shipmentLabel($shipment)} telah ditutup sebagai Selesai oleh {$request->user()->name}.",
                route('shipments.show', $shipment)
            );
        }

        ActivityLog::record('shipment.completed', "{$request->user()->name} menutup pengiriman {$shipment->activityLabel()} sebagai Selesai.", $shipment);

        return back()->with('success', 'Pengiriman ditutup sebagai Selesai.');
    }


    public function uploadSpp(Request $request, Shipment $shipment)
    {
        $this->authorize('uploadSpp', $shipment);

        $validated = $request->validate([
            'spp_documents' => 'required|array|min:1|max:5',
            'spp_documents.*' => 'file|mimes:pdf|max:5120',
        ]);

        $user = $request->user();
        $storedPaths = [];
        $names = [];

        try {
            DB::transaction(function () use ($validated, $shipment, $user, &$storedPaths, &$names) {
                foreach ($validated['spp_documents'] as $file) {
                    $path = $file->store('spp-documents', self::DISK);
                    $storedPaths[] = $path;
                    $names[] = $file->getClientOriginalName();

                    $shipment->attachments()->create([
                        'type' => 'spp_document',
                        'file_path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'uploaded_by' => $user->id,
                    ]);
                }
            });
        } catch (\Throwable $e) {
            $this->deleteStoredFiles($storedPaths);
            throw $e;
        }

        // Beritahu Sales pemilik pengiriman dan semua Pabrik aktif
        $label = $this->shipmentLabel($shipment);

        collect([$shipment->sales])
            ->merge($this->activeUsers(['pabrik']))
            ->filter()
            ->reject(fn ($u) => $u->id === $user->id)
            ->unique('id')
            ->each(fn ($u) => AppNotification::send(
                $u,
                'Dokumen SPP ditambahkan',
                "{$label}: {$user->name} mengunggah " . count($names) . ' file SPP.',
                route('shipments.show', $shipment)
            ));

        ActivityLog::record(
            'shipment.spp_uploaded',
            "{$user->name} ({$user->roleLabel()}) mengunggah SPP untuk {$shipment->activityLabel()}: " . implode(', ', $names) . '.',
            $shipment,
            ['files' => $names, 'status' => $shipment->status]
        );

        return back()->with('success', count($names) . ' file SPP berhasil diunggah.');
    }

    /** Simpan banyak file sebagai lampiran (dipakai Surat Jalan & tambahan Bukti Kirim). */
    private function storeAttachmentFiles(Shipment $shipment, array $files, string $dir, string $type, User $user, array &$storedPaths): array
    {
        $names = [];

        foreach ($files as $file) {
            $path = $file->store($dir, self::DISK);
            $storedPaths[] = $path;
            $names[] = $file->getClientOriginalName();

            $shipment->attachments()->create([
                'type' => $type,
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'uploaded_by' => $user->id,
            ]);
        }

        return $names;
    }

    /** Surat jalan (Admin / Pabrik): wajib, boleh lebih dari 1, diunggah setelah barang siap. */
    public function uploadSuratJalan(Request $request, Shipment $shipment)
    {
        $this->authorize('uploadSuratJalan', $shipment);

        $validated = $request->validate([
            'surat_jalan_files' => 'required|array|min:1|max:10',
            'surat_jalan_files.*' => 'file|mimes:pdf,jpg,jpeg,png|max:5120',
        ], [
            'surat_jalan_files.max' => 'Maksimal 10 file surat jalan sekali unggah.',
            'surat_jalan_files.*.max' => 'Ukuran tiap file surat jalan maksimal 5MB.',
            'surat_jalan_files.*.mimes' => 'Surat jalan harus berformat PDF, JPG, atau PNG.',
            'surat_jalan_files.*.uploaded' => 'File gagal diunggah. Ukuran terlalu besar atau koneksi terputus, coba lagi.',
        ]);

        $user = $request->user();
        $storedPaths = [];
        $names = [];

        try {
            $ok = $this->transition(
                $shipment,
                ['menunggu_dikirim_pabrik', 'menunggu_dikirim_gudang'],
                'uploadSuratJalan',
                function ($s) use ($validated, $user, &$storedPaths, &$names) {
                    $names = $this->storeAttachmentFiles($s, $validated['surat_jalan_files'], 'surat-jalan', 'surat_jalan', $user, $storedPaths);
                }
            );
        } catch (\Throwable $e) {
            $this->deleteStoredFiles($storedPaths);
            throw $e;
        }

        if (! $ok) {
            return $this->alreadyProcessed($shipment);
        }

        $label = $this->shipmentLabel($shipment);

        collect([$shipment->sales])
            ->merge($this->activeUsers(['admin', 'pabrik', 'gudang']))
            ->filter()
            ->reject(fn ($u) => $u->id === $user->id)
            ->unique('id')
            ->each(fn ($u) => AppNotification::send(
                $u,
                'Surat jalan diunggah',
                "{$label}: {$user->name} ({$user->roleLabel()}) mengunggah " . count($names) . ' file surat jalan. Barang sudah bisa ditandai dikirim.',
                route('shipments.show', $shipment)
            ));

        ActivityLog::record(
            'shipment.surat_jalan_uploaded',
            "{$user->name} ({$user->roleLabel()}) mengunggah surat jalan untuk {$shipment->activityLabel()}: " . implode(', ', $names) . '.',
            $shipment,
            ['files' => $names, 'status' => $shipment->status]
        );

        return back()->with('success', count($names) . ' file surat jalan berhasil diunggah.');
    }

    /** Tambah bukti kirim/serah-terima setelah status "Dikirim" (total bukti kirim boleh lebih dari 1). */
    public function uploadDispatchProof(Request $request, Shipment $shipment)
    {
        $this->authorize('view', $shipment);

        $validated = $request->validate([
            'proof_photos' => 'required|array|min:1|max:10',
            'proof_photos.*' => 'file|mimes:jpg,jpeg,png,webp|max:10240|dimensions:min_width=100,min_height=100',
        ], [
            'proof_photos.max' => 'Maksimal 10 foto bukti sekali unggah.',
            'proof_photos.*.max' => 'Ukuran tiap foto maksimal 10MB.',
            'proof_photos.*.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'proof_photos.*.uploaded' => 'Foto gagal diunggah. Ukuran file terlalu besar atau koneksi terputus, coba lagi.',
        ]);

        $user = $request->user();
        $storedPaths = [];
        $names = [];

        try {
            $ok = $this->transition(
                $shipment,
                ['dikirim'],
                'uploadDispatchProof',
                function ($s) use ($validated, $user, &$storedPaths, &$names) {
                    $names = $this->storeAttachmentFiles($s, $validated['proof_photos'], 'dispatch-proofs', 'dispatch_proof', $user, $storedPaths);
                }
            );
        } catch (\Throwable $e) {
            $this->deleteStoredFiles($storedPaths);
            throw $e;
        }

        if (! $ok) {
            return $this->alreadyProcessed($shipment);
        }

        ActivityLog::record(
            'shipment.proof_added',
            "{$user->name} ({$user->roleLabel()}) menambahkan " . count($names) . " bukti kirim untuk {$shipment->activityLabel()}: " . implode(', ', $names) . '.',
            $shipment,
            ['files' => $names]
        );

        return back()->with('success', count($names) . ' bukti kirim ditambahkan.');
    }

    public function updateProduction(Request $request, Shipment $shipment)
    {
        // FIX #1: production_eta hanya divalidasi kalau status = "produksi".
        // Sebelumnya, input ETA yang tersembunyi (berisi ETA lama yang sudah lewat)
        // tetap divalidasi `after_or_equal:today` saat user memilih "Ready",
        // sehingga muncul error di field yang tidak kelihatan.
        $validated = $request->validate([
            'production_status' => 'required|in:ready,produksi',
            'production_eta' => ['exclude_unless:production_status,produksi', 'required', 'date', 'after_or_equal:today'],
            'production_note' => 'nullable|string|max:255',
        ]);

        $user = $request->user();
        $newStatus = $validated['production_status'];
        $newEta = $newStatus === 'produksi'
            ? \Illuminate\Support\Carbon::parse($validated['production_eta'])->format('Y-m-d')
            : null;
        $note = filled($validated['production_note'] ?? null) ? trim($validated['production_note']) : null;

        $previous = null;
        $outcome = 'first';
        $reverted = false;

        $ok = $this->transition(
            $shipment,
            ['disetujui', 'menunggu_dikirim_pabrik', 'menunggu_dikirim_gudang'],
            'updateProduction',
            function ($s) use ($user, $newStatus, $newEta, $note, &$previous, &$outcome, &$reverted) {
                $previous = [
                    'status' => $s->production_status,
                    'eta' => optional($s->production_eta)->format('Y-m-d'),
                    'note' => $s->production_note,
                    'label' => $s->productionLabel(),
                ];

                $hadValue = $previous['status'] !== null;
                $valueChanged = $previous['status'] !== $newStatus || $previous['eta'] !== $newEta;

                if ($hadValue && ! $valueChanged && $previous['note'] === $note) {
                    $outcome = 'unchanged';
                    return;
                }

                // Mengubah status/tanggal yang sudah diisi wajib disertai alasan
                if ($hadValue && $valueChanged && $note === null) {
                    $outcome = 'need_reason';
                    return;
                }

                $reverted = $s->updateProduction($user, $newStatus, $newEta, $note);
                $outcome = $hadValue ? 'changed' : 'first';
            }
        );

        if (! $ok) {
            return $this->alreadyProcessed($shipment);
        }

        if ($outcome === 'unchanged') {
            return back()->with('success', 'Tidak ada perubahan pada status produksi.');
        }

        if ($outcome === 'need_reason') {
            return back()->withErrors([
                'production_note' => 'Alasan wajib diisi saat mengubah status atau tanggal estimasi (misalnya: mesin mogok).',
            ])->withInput();
        }

        $statusLabel = Shipment::PRODUCTION_STATUS_LABELS[$newStatus];
        $state = $shipment->productionLabel();

        $body = "{$this->shipmentLabel($shipment)}: {$state}.";
        if ($previous['status']) {
            $body .= " Sebelumnya: {$previous['label']}.";
        }
        if ($note) {
            $body .= " Alasan/catatan: {$note}.";
        }
        $body .= " Diperbarui oleh {$user->name} ({$user->roleLabel()}).";
        if ($reverted) {
            $body .= " Status pengiriman dikembalikan ke \"{$shipment->statusLabel()}\" karena barang kembali dalam produksi.";
        }

        $title = $outcome === 'first'
            ? "Status produksi: {$statusLabel}"
            : "Status produksi diperbarui: {$statusLabel}";

        collect([$shipment->sales])
            ->merge($this->activeUsers(['admin']))
            ->filter()
            ->reject(fn ($u) => $u->id === $user->id)
            ->unique('id')
            ->each(fn ($u) => AppNotification::send($u, $title, $body, route('shipments.show', $shipment)));

        ActivityLog::record(
            'shipment.production_updated',
            "{$user->name} ({$user->roleLabel()}) " . ($outcome === 'first' ? 'mengisi' : 'mengubah')
                . " status produksi {$shipment->activityLabel()}: {$state}." . ($note ? " Alasan: {$note}" : ''),
            $shipment,
            [
                'before' => $previous,
                'after' => ['status' => $newStatus, 'eta' => $newEta, 'note' => $note],
                'status_reverted' => $reverted,
            ]
        );

        return back()->with('success', 'Status produksi disimpan. Notifikasi & email dikirim ke Admin dan Sales.');
    }

    public function cancel(Request $request, Shipment $shipment)
    {
        $validated = $request->validate(['reason' => 'required|string|max:255']);

        $previousStatus = null;

        $ok = $this->transition(
            $shipment,
            ['draft', 'menunggu_konfirmasi_admin', 'ditolak', 'disetujui', 'menunggu_dikirim_pabrik', 'menunggu_dikirim_gudang'],
            'cancel',
            function ($s) use ($request, $validated, &$previousStatus) {
                $previousStatus = $s->status;
                $s->cancel($request->user(), $validated['reason']);
            }
        );

        if (! $ok) {
            return $this->alreadyProcessed($shipment);
        }

        $recipients = collect([$shipment->sales])->merge($this->activeUsers(['admin']));

        if (in_array($previousStatus, ['disetujui', 'menunggu_dikirim_pabrik', 'menunggu_dikirim_gudang'], true)) {
            $recipients = $recipients->merge($this->activeUsers(['pabrik', 'gudang']));
        }

        $label = $this->shipmentLabel($shipment);

        $recipients->filter()
            ->reject(fn ($u) => $u->id === $request->user()->id)
            ->unique('id')
            ->each(fn ($u) => AppNotification::send(
                $u,
                'Pengiriman dibatalkan',
                "{$label} dibatalkan oleh {$request->user()->name}: {$validated['reason']}",
                route('shipments.show', $shipment)
            ));

        ActivityLog::record('shipment.cancelled', "{$request->user()->name} membatalkan {$shipment->activityLabel()}: {$validated['reason']}", $shipment);

        return back()->with('success', 'Pengiriman dibatalkan.');
    }
}