@extends('layouts.app')
@section('title', $shipment->shipment_no)

@section('content')
<div class="max-w-3xl space-y-6">

    <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 mb-4">
            <div>
                <p class="text-xs text-slate-400">{{ $shipment->shipment_no }}</p>
                <h2 class="text-lg font-semibold text-slate-900">{{ $shipment->po_number }}</h2>
            </div>
            <div class="flex items-center gap-3">
                @can('update', $shipment)
                    <a href="{{ route('shipments.edit', $shipment) }}" class="text-sm text-blue-600 hover:underline">Edit</a>
                @endcan
                <x-status-badge :status="$shipment->status" />
            </div>
        </div>

        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <div><dt class="text-slate-400">Nama Proyek</dt><dd class="font-medium">{{ $shipment->project_name ?? '—' }}</dd></div>
            <div><dt class="text-slate-400">Customer</dt><dd class="font-medium">{{ $shipment->client->name }}</dd></div>
            <div><dt class="text-slate-400">Alamat</dt><dd class="font-medium">{{ $shipment->addressText() }}</dd></div>
            <div><dt class="text-slate-400">Nama Penerima</dt><dd class="font-medium">{{ $shipment->receiver_name ?? '—' }}</dd></div>
            <div>
                <dt class="text-slate-400">No. Telp Penerima</dt>
                <dd class="font-medium">
                    @if($shipment->receiver_phone)
                        <x-phone-link :phone="$shipment->receiver_phone" />
                    @else
                        —
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-slate-400">No. Telp Customer</dt>
                <dd class="font-medium">
                    @if($shipment->customer_phone)
                        <x-phone-link :phone="$shipment->customer_phone" />
                    @else
                        —
                    @endif
                </dd>
            </div>
            <div><dt class="text-slate-400">Tanggal kirim</dt><dd class="font-medium">{{ $shipment->delivery_date->format('d M Y') }}</dd></div>
            <div><dt class="text-slate-400">Dibuat oleh (Sales)</dt><dd class="font-medium">{{ $shipment->sales->name }}</dd></div>

            @if($shipment->approver)
                <div>
                    <dt class="text-slate-400">Disetujui oleh</dt>
                    <dd class="font-medium">{{ $shipment->approver->name }} <span class="text-slate-400 font-normal">— {{ $shipment->approved_at?->format('d M Y H:i') }}</span></dd>
                </div>
            @endif
            @if($shipment->rejecter)
                <div>
                    <dt class="text-slate-400">Ditolak oleh</dt>
                    <dd class="font-medium">{{ $shipment->rejecter->name }} <span class="text-slate-400 font-normal">— {{ $shipment->rejected_at?->format('d M Y H:i') }}</span></dd>
                </div>
            @endif
            @if($shipment->approval_notes)
                <div class="sm:col-span-2"><dt class="text-slate-400">Catatan Admin (saat persetujuan)</dt><dd class="font-medium whitespace-pre-line">{{ $shipment->approval_notes }}</dd></div>
            @endif
            @if($shipment->rejection_reason)
                <div><dt class="text-slate-400">Alasan penolakan</dt><dd class="font-medium text-rose-600">{{ $shipment->rejection_reason }}</dd></div>
            @endif
            @if($shipment->factoryReady)
                <div><dt class="text-slate-400">Disiapkan oleh (Pabrik/Gudang)</dt><dd class="font-medium">{{ $shipment->factoryReady->name }} <span class="text-slate-400 font-normal">— {{ $shipment->factory_ready_at->format('d M Y H:i') }}</span></dd></div>
            @endif
            @if($shipment->shippedBy)
                <div><dt class="text-slate-400">Dikirim oleh</dt><dd class="font-medium">{{ $shipment->shippedBy->name }} <span class="text-slate-400 font-normal">— {{ $shipment->shipped_at->format('d M Y H:i') }}</span></dd></div>
            @endif
            {{-- NEW: metode & catatan pengiriman --}}
            @if($shipment->delivery_method)
                <div><dt class="text-slate-400">Metode Pengiriman</dt><dd class="font-medium">{{ $shipment->deliveryMethodLabel() }}</dd></div>
            @endif
            @if($shipment->delivery_notes)
                <div><dt class="text-slate-400">Catatan Pengiriman</dt><dd class="font-medium">{{ $shipment->delivery_notes }}</dd></div>
            @endif
            @if($shipment->completer)
                <div><dt class="text-slate-400">Ditutup oleh</dt><dd class="font-medium">{{ $shipment->completer->name }}</dd></div>
            @endif
            @if($shipment->cancelled_by)
                <div>
                    <dt class="text-slate-400">Dibatalkan oleh</dt>
                    <dd class="font-medium">{{ $shipment->canceller->name }} <span class="text-slate-400 font-normal">— {{ $shipment->cancelled_at->format('d M Y H:i') }}</span></dd>
                </div>
                <div><dt class="text-slate-400">Alasan pembatalan</dt><dd class="font-medium text-rose-600">{{ $shipment->cancellation_reason }}</dd></div>
            @endif
        </dl>

        @if($shipment->notes)
            <div class="mt-4 pt-4 border-t border-slate-100 text-sm">
                <p class="text-slate-400 mb-1">Catatan</p>
                <p>{{ $shipment->notes }}</p>
            </div>
        @endif
    </div>

    <div class="bg-white rounded-xl border border-slate-200">
        <div class="px-4 sm:px-5 py-3 border-b border-slate-200 text-sm font-medium">Daftar Barang</div>
        <table class="w-full text-sm">
            <tbody class="divide-y divide-slate-100">
                @foreach($shipment->items as $item)
                    <tr>
                        <td class="px-4 sm:px-5 py-2.5">{{ $item->product_name }}</td>
                        <td class="px-4 sm:px-5 py-2.5 text-right whitespace-nowrap">{{ $item->quantity }} {{ $item->unit }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @php
        // Dokumen PO hanya tampil untuk Sales pembuat, Admin, dan Super Admin
        $viewer = auth()->user();
        $visibleAttachments = $shipment->attachments->filter(fn ($a) => $a->viewableBy($viewer, $shipment));
        $attachmentGroups = $visibleAttachments->groupBy('type');
        $canUploadSpp = $viewer->can('uploadSpp', $shipment);
        $canUploadSuratJalan = $viewer->can('uploadSuratJalan', $shipment);
        $canAddProof = $viewer->can('uploadDispatchProof', $shipment);
    @endphp
    @if($visibleAttachments->isNotEmpty() || $canUploadSpp || $canUploadSuratJalan)
        <div class="bg-white rounded-xl border border-slate-200">
            <div class="px-4 sm:px-5 py-3 border-b border-slate-200 text-sm font-medium">Lampiran Dokumen</div>
            <div class="divide-y divide-slate-100">
                @foreach(\App\Models\ShipmentAttachment::TYPE_LABELS as $type => $label)
                    @php $files = $attachmentGroups->get($type, collect()); @endphp
                    @continue($files->isEmpty() && ! (($type === 'spp_document' && $canUploadSpp) || ($type === 'surat_jalan' && $canUploadSuratJalan)))

                    <div class="px-4 sm:px-5 py-3">
                        <div class="flex items-center gap-2 mb-2">
                            <span>{{ \App\Models\ShipmentAttachment::TYPE_ICONS[$type] }}</span>
                            <p class="text-sm font-medium text-slate-800">{{ $label }}</p>
                            <span class="text-xs text-slate-400">({{ $files->count() }} file)</span>
                        </div>

                        @if($files->isEmpty())
                            <p class="text-xs text-slate-400 italic">Belum ada dokumen.</p>
                        @else
                            <ul class="space-y-1.5">
                                @foreach($files as $file)
                                    <li class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 sm:gap-3 border border-slate-200 rounded-lg px-3 py-2">
                                        <a href="{{ $file->url() }}" target="_blank" class="text-sm text-blue-600 hover:underline break-all">
                                            {{ \App\Models\ShipmentAttachment::TYPE_ICONS[$type] }} {{ $file->original_name }}
                                        </a>
                                        <div class="flex items-center gap-3 shrink-0">
                                            <span class="text-xs text-slate-400">{{ $file->uploader->name ?? '—' }} · {{ $file->created_at->format('d M Y H:i') }}</span>
                                            @if($file->deletableBy(auth()->user(), $shipment))
                                                <button type="button" class="text-xs text-rose-600 hover:underline"
                                                        onclick="openDeleteAttachment(@js(route('attachments.destroy', $file)), @js($file->original_name))">Hapus</button>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        @if($type === 'surat_jalan' && $canUploadSuratJalan)
                            <form action="{{ route('shipments.surat-jalan', $shipment) }}" method="POST" enctype="multipart/form-data"
                                  x-data="docUpload({ maxFiles: 10, maxMb: 5, allowPdf: true })" @pageshow.window="uploading = false" class="mt-3">
                                @csrf
                                <label class="inline-flex items-center justify-center gap-2 w-full sm:w-auto cursor-pointer bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2 rounded-lg"
                                       :class="uploading ? 'opacity-50 pointer-events-none' : ''">
                                    <span x-text="uploading ? (info || 'Mengunggah...') : '+ Tambah Surat Jalan (foto / PDF)'">+ Tambah Surat Jalan (foto / PDF)</span>
                                    <input type="file" name="surat_jalan_files[]" accept="application/pdf,image/*" multiple class="hidden" @change="pick($event)">
                                </label>
                                <p class="text-xs mt-1.5" :class="error ? 'text-rose-600' : 'text-slate-400'"
                                   x-text="info || 'Pilih file, langsung terunggah. Bisa lebih dari 1. Foto dikompres otomatis.'">
                                    Pilih file, langsung terunggah. Bisa lebih dari 1. Foto dikompres otomatis.
                                </p>
                            </form>
                        @endif

                        @if($type === 'dispatch_proof' && $canAddProof)
                            <form action="{{ route('shipments.dispatch-proof', $shipment) }}" method="POST" enctype="multipart/form-data"
                                  x-data="docUpload({ maxFiles: 10, maxMb: 10, allowPdf: false })" @pageshow.window="uploading = false" class="mt-3">
                                @csrf
                                <label class="inline-flex items-center justify-center gap-2 w-full sm:w-auto cursor-pointer border border-cyan-600 text-cyan-700 hover:bg-cyan-50 text-sm font-medium px-4 py-2 rounded-lg"
                                       :class="uploading ? 'opacity-50 pointer-events-none' : ''">
                                    <span x-text="uploading ? (info || 'Mengunggah...') : '+ Tambah Bukti Kirim (foto)'">+ Tambah Bukti Kirim (foto)</span>
                                    <input type="file" name="proof_photos[]" accept="image/*" multiple class="hidden" @change="pick($event)">
                                </label>
                            </form>
                        @endif

                        @if($type === 'spp_document' && $canUploadSpp)
                            {{-- Pilih file → langsung terunggah (tanpa klik tombol kedua) --}}
                            <form action="{{ route('shipments.spp', $shipment) }}" method="POST" enctype="multipart/form-data"
                                  x-data="sppUpload()" @pageshow.window="uploading = false" class="mt-3">
                                @csrf
                                <label class="inline-flex items-center justify-center gap-2 w-full sm:w-auto cursor-pointer bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg"
                                       :class="uploading ? 'opacity-50 pointer-events-none' : ''" title="PDF, maks. 5MB per file">
                                    <span x-text="uploading ? 'Mengunggah...' : '+ Tambah SPP (PDF)'">+ Tambah SPP (PDF)</span>
                                    <input type="file" name="spp_documents[]" accept="application/pdf,.pdf" multiple class="hidden" @change="pick($event)">
                                </label>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if($shipment->relationLoaded('archivedAttachments') && $shipment->archivedAttachments->isNotEmpty())
        <div class="bg-white rounded-xl border border-slate-200" x-data="{ open: false }">
            <button type="button" @click="open = !open" class="w-full px-4 sm:px-5 py-3 text-sm font-medium flex items-center justify-between text-left">
                <span>Riwayat Lampiran Dihapus ({{ $shipment->archivedAttachments->count() }})</span>
                <span class="text-xs text-slate-400" x-text="open ? 'Sembunyikan' : 'Tampilkan'">Tampilkan</span>
            </button>
            <ul x-show="open" x-cloak class="divide-y divide-slate-100 border-t border-slate-200">
                @foreach($shipment->archivedAttachments as $old)
                    <li class="px-4 sm:px-5 py-3 text-sm space-y-0.5">
                        <p class="break-all">
                            {{ \App\Models\ShipmentAttachment::TYPE_ICONS[$old->type] ?? '📎' }}
                            <span class="text-slate-500">{{ $old->typeLabel() }} —</span>
                            @if($old->viewableBy(auth()->user(), $shipment))
                                <a href="{{ $old->url() }}" target="_blank" class="text-blue-600 hover:underline">{{ $old->original_name }}</a>
                            @else
                                {{ $old->original_name }}
                            @endif
                        </p>
                        <p class="text-xs text-slate-400">Diunggah oleh {{ $old->uploader->name ?? '—' }} · {{ $old->created_at->format('d M Y H:i') }}</p>
                        <p class="text-xs text-rose-600">
                            Dihapus oleh {{ $old->deleter->name ?? '—' }} · {{ $old->deleted_at->format('d M Y H:i') }}
                            @if($old->delete_reason) — Alasan: {{ $old->delete_reason }} @endif
                        </p>
                    </li>
                @endforeach
            </ul>
            @unless(auth()->user()->isSuperAdmin())
                <p class="px-4 sm:px-5 pb-3 text-[11px] text-slate-400">File asli yang sudah dihapus hanya bisa dibuka oleh Super Admin.</p>
            @endunless
        </div>
    @endif

    @php
        $showProduction = $shipment->production_status
            || in_array($shipment->status, ['disetujui', 'menunggu_dikirim_pabrik', 'menunggu_dikirim_gudang', 'dikirim', 'selesai'], true);
    @endphp
    @if($showProduction)
        <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5">
            <div class="flex items-start justify-between gap-3 mb-2">
                <p class="text-sm font-medium">Kesiapan Barang (Pabrik)</p>
                @can('updateProduction', $shipment)
                    <button type="button" onclick="document.getElementById('production-modal').showModal()" class="text-sm text-blue-600 hover:underline">
                        {{ $shipment->production_status ? 'Ubah status' : 'Isi status' }}
                    </button>
                @endcan
            </div>

            @if($shipment->production_status)
                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium {{ $shipment->production_status === 'ready' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                    {{ \App\Models\Shipment::PRODUCTION_STATUS_LABELS[$shipment->production_status] ?? $shipment->production_status }}
                </span>
                @if($shipment->production_status === 'produksi' && $shipment->production_eta)
                    <p class="text-sm mt-2"><span class="text-slate-400">Estimasi siap:</span> <span class="font-medium">{{ $shipment->production_eta->format('d M Y') }}</span></p>
                @endif
                @if($shipment->production_note)
                    <p class="text-sm mt-1"><span class="text-slate-400">Alasan / catatan:</span> {{ $shipment->production_note }}</p>
                @endif
                @if($shipment->productionUpdater)
                    <p class="text-xs text-slate-400 mt-2">Diperbarui oleh {{ $shipment->productionUpdater->name }} — {{ $shipment->production_updated_at?->format('d M Y H:i') }}</p>
                @endif
            @else
                <p class="text-sm text-slate-400">Pabrik belum mengisi status kesiapan barang.</p>
            @endif

            @can('updateProduction', $shipment)
                <dialog id="production-modal" class="rounded-xl p-0 backdrop:bg-black/30 w-[92vw] max-w-96 m-auto">
                    <form action="{{ route('shipments.production', $shipment) }}" method="POST" class="p-5 space-y-3"
                          x-data="{ status: @js(old('production_status', $shipment->production_status ?? 'ready')) }" data-disable-on-submit>
                        @csrf
                        <p class="text-sm font-medium">Status kesiapan barang</p>
                        <div class="space-y-1.5">
                            <label class="flex items-center gap-2 text-sm">
                                <input type="radio" name="production_status" value="ready" x-model="status"> Ready (barang sudah tersedia)
                            </label>
                            <label class="flex items-center gap-2 text-sm">
                                <input type="radio" name="production_status" value="produksi" x-model="status"> Dalam produksi
                            </label>
                        </div>
                        {{-- FIX #1: input ETA dinonaktifkan (tidak terkirim) kalau status bukan "produksi" --}}
                        <div x-show="status === 'produksi'" x-cloak>
                            <label class="block text-xs text-slate-500 mb-1">Estimasi tanggal siap</label>
                            <input type="date" name="production_eta"
                                   :required="status === 'produksi'" :disabled="status !== 'produksi'"
                                   min="{{ today()->format('Y-m-d') }}"
                                   value="{{ old('production_eta', optional($shipment->production_eta)->format('Y-m-d')) }}"
                                   class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-xs text-slate-500 mb-1">
                                Alasan / catatan
                                @if($shipment->production_status)
                                    <span class="text-rose-500">(wajib jika mengubah status atau tanggal, mis. mesin mogok)</span>
                                @else
                                    (opsional)
                                @endif
                            </label>
                            <textarea name="production_note" rows="2" maxlength="255"
                                      class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500">{{ old('production_note') }}</textarea>
                        </div>
                        <p class="text-xs text-slate-400">Notifikasi &amp; email akan dikirim ke Admin dan Sales. Status kesiapan wajib diisi sebelum "Tandai Barang Siap" bisa ditekan; saat ditekan, status otomatis menjadi Ready.</p>
                        <div class="flex justify-end gap-2 pt-1">
                            <button type="button" onclick="document.getElementById('production-modal').close()" class="text-sm px-3 py-1.5">Batal</button>
                            <button class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-1.5 rounded-lg disabled:opacity-50 disabled:cursor-not-allowed">Simpan</button>
                        </div>
                    </form>
                </dialog>
                @if($errors->has('production_status') || $errors->has('production_eta') || $errors->has('production_note'))
                    <script>document.getElementById('production-modal').showModal();</script>
                @endif
            @endcan
        </div>
    @endif

    @php
        $hasAnyAction = auth()->user()->can('approve', $shipment)
            || auth()->user()->can('markReadyByFactory', $shipment)
            || auth()->user()->can('markShipped', $shipment)
            || auth()->user()->can('complete', $shipment)
            || auth()->user()->can('cancel', $shipment)
            || auth()->user()->can('cancelDelivery', $shipment);
    @endphp
    <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 space-y-3">
        <p class="text-sm font-medium">Aksi</p>

        @unless($hasAnyAction)
            <p class="text-sm text-slate-400">Tidak ada aksi yang tersedia untuk status ini.</p>
        @endunless

        @can('approve', $shipment)
            <form action="{{ route('shipments.approve', $shipment) }}" method="POST" class="space-y-2" data-disable-on-submit>
                @csrf
                <label class="block text-sm text-slate-600">Catatan untuk Sales &amp; Pabrik/Gudang (opsional)</label>
                <textarea name="approval_notes" rows="2" maxlength="500" placeholder="Contoh: prioritaskan, kirim sebelum tanggal 15"
                          class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500"></textarea>
                <div class="flex flex-col sm:flex-row gap-2">
                    <button class="w-full sm:w-auto bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium px-4 py-2 rounded-lg disabled:opacity-50 disabled:cursor-not-allowed">Setujui</button>
                    <button type="button" onclick="document.getElementById('reject-modal').showModal()" class="w-full sm:w-auto border border-rose-300 text-rose-600 text-sm font-medium px-4 py-2 rounded-lg hover:bg-rose-50">Tolak</button>
                </div>
            </form>

            <dialog id="reject-modal" class="rounded-xl p-0 backdrop:bg-black/30 w-[92vw] max-w-80 m-auto">
                <form action="{{ route('shipments.reject', $shipment) }}" method="POST" class="p-5 space-y-3" data-disable-on-submit>
                    @csrf
                    <p class="text-sm font-medium">Alasan penolakan</p>
                    <textarea name="reason" required rows="3" class="w-full rounded-lg border-slate-300 text-sm"></textarea>
                    <div class="flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('reject-modal').close()" class="text-sm px-3 py-1.5">Batal</button>
                        <button class="bg-rose-600 text-white text-sm px-3 py-1.5 rounded-lg disabled:opacity-50 disabled:cursor-not-allowed">Tolak Pengiriman</button>
                    </div>
                </form>
            </dialog>
        @endcan

        @can('markReadyByFactory', $shipment)
            @php $prodFilled = filled($shipment->production_status); @endphp
            <form action="{{ route('shipments.ready', $shipment) }}" method="POST" data-disable-on-submit>
                @csrf
                <button @disabled(! $prodFilled)
                        class="w-full sm:w-auto bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium px-4 py-2 rounded-lg disabled:opacity-50 disabled:cursor-not-allowed">
                    Tandai Barang Siap
                </button>
                @unless($prodFilled)
                    <p class="text-xs text-amber-600 mt-1.5">
                        @if(auth()->user()->isPabrik())
                            Isi dulu "Status kesiapan barang" di bagian Kesiapan Barang (Pabrik) di atas.
                        @else
                            Menunggu Pabrik mengisi status kesiapan barang terlebih dahulu.
                        @endif
                    </p>
                @endunless
            </form>
        @endcan

        {{-- Form "Tandai Dikirim": metode pengiriman + catatan opsional + foto bukti (dikompres otomatis) --}}
        @can('markShipped', $shipment)
            @php $hasSuratJalan = $shipment->attachments->where('type', 'surat_jalan')->isNotEmpty(); @endphp
            <form action="{{ route('shipments.ship', $shipment) }}" method="POST" enctype="multipart/form-data" class="space-y-2" data-disable-on-submit
                  x-data="proofUpload()" @pageshow.window="busy = false">
                @csrf
                @unless($hasSuratJalan)
                    <div class="rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-xs px-3 py-2">
                        Surat jalan belum diunggah. Admin/Pabrik wajib mengunggah surat jalan (di bagian Lampiran Dokumen) sebelum barang bisa ditandai dikirim.
                    </div>
                @endunless
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <div>
                        <label class="block text-sm text-slate-600 mb-1">Metode pengiriman</label>
                        <select name="delivery_method" required class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
                            <option value="">Pilih metode...</option>
                            @foreach(\App\Models\Shipment::DELIVERY_METHOD_LABELS as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm text-slate-600 mb-1">Catatan (opsional)</label>
                        <input type="text" name="delivery_notes" placeholder="Contoh: nama driver / no. resi ekspedisi"
                               class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500">
                    </div>
                </div>
                <label class="block text-sm text-slate-600">Unggah foto bukti serah-terima (wajib, minimal 1 foto)</label>
                <input type="file" name="proof_photos[]" accept="image/*" multiple required class="text-sm w-full" @change="pick($event)">
                <p class="text-xs" :class="error ? 'text-rose-600' : 'text-slate-400'"
                   x-text="info || 'Foto dikompres otomatis sebelum diunggah. Maks. 10 foto, tiap foto maks. 15MB.'">
                    Foto dikompres otomatis sebelum diunggah. Maks. 10 foto, tiap foto maks. 15MB.
                </p>
                <button :disabled="busy || {{ $hasSuratJalan ? 'false' : 'true' }}"
                        class="w-full sm:w-auto bg-cyan-600 hover:bg-cyan-700 text-white text-sm font-medium px-4 py-2 rounded-lg disabled:opacity-50 disabled:cursor-not-allowed">
                    <span x-text="busy ? 'Menyiapkan foto...' : 'Tandai Dikirim'">Tandai Dikirim</span>
                </button>
            </form>
        @endcan

        @can('complete', $shipment)
            <form action="{{ route('shipments.complete', $shipment) }}" method="POST" data-disable-on-submit>
                @csrf
                <button class="w-full sm:w-auto bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-medium px-4 py-2 rounded-lg disabled:opacity-50 disabled:cursor-not-allowed">
                    Tutup sebagai Selesai
                </button>
            </form>
        @endcan

        {{-- Batalkan status "Dikirim" kalau metode yang dipilih ternyata gagal di lapangan --}}
        @can('cancelDelivery', $shipment)
            <button type="button" onclick="document.getElementById('cancel-delivery-modal').showModal()" class="text-sm text-slate-500 hover:text-rose-600 underline">
                Batalkan pengiriman ini (ganti metode)
            </button>
            <dialog id="cancel-delivery-modal" class="rounded-xl p-0 backdrop:bg-black/30 w-[92vw] max-w-80 m-auto">
                <form action="{{ route('shipments.cancel-delivery', $shipment) }}" method="POST" class="p-5 space-y-3" data-disable-on-submit>
                    @csrf
                    <p class="text-sm font-medium">Batalkan status "Dikirim"?</p>
                    <p class="text-xs text-slate-500">
                        Gunakan ini kalau metode pengiriman yang dipilih ternyata tidak bisa jalan
                        (mis. Driver MKI tidak bisa berangkat, atau sebaliknya). Status akan dikembalikan
                        ke antrian "Menunggu Dikirim" supaya metodenya bisa dipilih ulang.
                    </p>
                    <div class="flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('cancel-delivery-modal').close()" class="text-sm px-3 py-1.5">Tutup</button>
                        <button class="bg-rose-600 text-white text-sm px-3 py-1.5 rounded-lg disabled:opacity-50 disabled:cursor-not-allowed">Ya, Batalkan</button>
                    </div>
                </form>
            </dialog>
        @endcan

        @can('cancel', $shipment)
            <button type="button" onclick="document.getElementById('cancel-modal').showModal()" class="text-sm text-slate-500 hover:text-rose-600 underline">
                Batalkan pengiriman ini
            </button>
            <dialog id="cancel-modal" class="rounded-xl p-0 backdrop:bg-black/30 w-[92vw] max-w-80 m-auto">
                <form action="{{ route('shipments.cancel', $shipment) }}" method="POST" class="p-5 space-y-3" data-disable-on-submit>
                    @csrf
                    <p class="text-sm font-medium">Alasan pembatalan</p>
                    <textarea name="reason" required rows="3" class="w-full rounded-lg border-slate-300 text-sm"></textarea>
                    <div class="flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('cancel-modal').close()" class="text-sm px-3 py-1.5">Tutup</button>
                        <button class="bg-rose-600 text-white text-sm px-3 py-1.5 rounded-lg disabled:opacity-50 disabled:cursor-not-allowed">Batalkan</button>
                    </div>
                </form>
            </dialog>
        @endcan
    </div>
</div>

<dialog id="delete-attachment-modal" class="rounded-xl p-0 backdrop:bg-black/30 w-[92vw] max-w-96 m-auto">
    <form id="delete-attachment-form" method="POST" class="p-5 space-y-3" data-disable-on-submit>
        @csrf
        @method('DELETE')
        <p class="text-sm font-medium">Hapus file ini?</p>
        <p class="text-xs text-slate-600 break-all" id="delete-attachment-name"></p>
        <p class="text-xs text-slate-400">File tidak dihapus permanen: tetap tersimpan sebagai riwayat, lengkap dengan nama penghapus dan alasannya.</p>
        <textarea name="reason" required minlength="3" maxlength="255" rows="2" placeholder="Alasan penghapusan (wajib)"
                  class="w-full rounded-lg border border-slate-300 text-sm px-3 py-2 focus:border-blue-500 focus:ring-blue-500"></textarea>
        <div class="flex justify-end gap-2">
            <button type="button" onclick="document.getElementById('delete-attachment-modal').close()" class="text-sm px-3 py-1.5">Batal</button>
            <button class="bg-rose-600 text-white text-sm px-3 py-1.5 rounded-lg disabled:opacity-50 disabled:cursor-not-allowed">Hapus</button>
        </div>
    </form>
</dialog>

<script>
    function openDeleteAttachment(url, name) {
        const form = document.getElementById('delete-attachment-form');
        form.action = url;
        form.querySelector('textarea[name="reason"]').value = '';
        document.getElementById('delete-attachment-name').textContent = name;
        document.getElementById('delete-attachment-modal').showModal();
    }

    // Pilih file -> (foto dikompres otomatis) -> langsung terunggah, tanpa klik tombol kedua
    function docUpload(opts) {
        const MAX_ORIGINAL = 15 * 1024 * 1024;

        return {
            uploading: false,
            info: '',
            error: false,

            async pick(e) {
                const input = e.target;
                const files = Array.from(input.files);

                this.error = false;
                if (!files.length) { this.info = ''; return; }

                const fail = (msg) => {
                    alert(msg);
                    input.value = '';
                    this.info = msg;
                    this.error = true;
                    this.uploading = false;
                };

                const isPdf = (f) => f.type === 'application/pdf' || f.name.toLowerCase().endsWith('.pdf');
                const valid = (f) => f.type.startsWith('image/') || (opts.allowPdf && isPdf(f));

                if (files.length > opts.maxFiles) return fail(`Maksimal ${opts.maxFiles} file sekali unggah.`);
                if (files.some(f => !valid(f))) return fail(opts.allowPdf ? 'Hanya foto atau PDF yang diperbolehkan.' : 'Hanya file foto yang diperbolehkan.');
                if (files.some(f => f.size > MAX_ORIGINAL)) return fail('Ukuran tiap file maksimal 15MB.');

                this.uploading = true;
                const limit = opts.maxMb * 1048576;
                const out = [];

                for (let i = 0; i < files.length; i++) {
                    this.info = `Menyiapkan file ${i + 1} dari ${files.length}...`;
                    let f = files[i];

                    if (f.type.startsWith('image/')) {
                        try { f = (await compressImage(f)) || f; } catch (err) { f = files[i]; }
                    }

                    if (f.size > limit) return fail(`File "${files[i].name}" lebih dari ${opts.maxMb}MB. Pilih file yang lebih kecil.`);
                    out.push(f);
                }

                try {
                    const dt = new DataTransfer();
                    out.forEach(f => dt.items.add(f));
                    input.files = dt.files;
                } catch (err) {
                    if (files.some(f => f.size > limit)) return fail(`Browser ini tidak mendukung kompres foto. Gunakan file maksimal ${opts.maxMb}MB.`);
                }

                this.info = 'Mengunggah...';
                input.form.requestSubmit();
            },
        };
    }

    function sppUpload() {
        return {
            uploading: false,
            pick(e) {
                const input = e.target;
                const files = Array.from(input.files);
                if (!files.length) return;

                const reset = (msg) => { alert(msg); input.value = ''; };

                if (files.length > 5) return reset('Maksimal 5 file sekali unggah.');
                if (files.some(f => !f.name.toLowerCase().endsWith('.pdf'))) return reset('Hanya file PDF yang diperbolehkan.');
                if (files.some(f => f.size > 5 * 1024 * 1024)) return reset('Ukuran tiap file maksimal 5MB.');

                this.uploading = true;
                input.form.requestSubmit();
            },
        };
    }

    async function compressImage(file) {
        const MAX_DIM = 1920;
        const TARGET = 2 * 1024 * 1024; // target ~2MB per foto

        if (!file.type.startsWith('image/') || typeof createImageBitmap !== 'function') return null;

        let bitmap;
        try {
            bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
        } catch (e) {
            return null; // format tidak didukung browser (mis. HEIC di Chrome)
        }

        try {
            let dim = MAX_DIM, quality = 0.82, blob = null;

            for (let attempt = 0; attempt < 3; attempt++) {
                const scale = Math.min(1, dim / Math.max(bitmap.width, bitmap.height));
                const canvas = document.createElement('canvas');
                canvas.width = Math.max(1, Math.round(bitmap.width * scale));
                canvas.height = Math.max(1, Math.round(bitmap.height * scale));

                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#fff'; // PNG transparan -> latar putih (JPEG tidak punya alpha)
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);

                blob = await new Promise(res => canvas.toBlob(res, 'image/jpeg', quality));
                if (!blob) return null;
                if (blob.size <= TARGET) break;

                dim = Math.round(dim * 0.8);
                quality = Math.max(0.6, quality - 0.1);
            }

            if (blob.size >= file.size && file.size <= 5 * 1024 * 1024) return file;

            const name = file.name.replace(/\.[^.]+$/, '') + '.jpg';
            return new File([blob], name, { type: 'image/jpeg', lastModified: Date.now() });
        } finally {
            if (bitmap.close) bitmap.close();
        }
    }

    function proofUpload() {
        const MAX_FILES = 10;
        const MAX_ORIGINAL = 15 * 1024 * 1024; // batas foto asli yang boleh dipilih
        const MAX_SERVER = 10 * 1024 * 1024;   // batas server (harus sama dengan max:10240)

        return {
            busy: false,
            info: '',
            error: false,

            async pick(e) {
                const input = e.target;
                const files = Array.from(input.files);

                this.error = false;
                if (!files.length) { this.info = ''; return; }

                const reset = (msg) => {
                    alert(msg);
                    input.value = '';
                    this.info = msg;
                    this.error = true;
                    this.busy = false;
                };

                if (files.length > MAX_FILES) return reset(`Maksimal ${MAX_FILES} foto sekali kirim.`);
                if (files.some(f => !f.type.startsWith('image/'))) return reset('Hanya file foto yang diperbolehkan.');
                if (files.some(f => f.size > MAX_ORIGINAL)) return reset('Ukuran tiap foto maksimal 15MB.');

                this.busy = true;
                const out = [];

                for (let i = 0; i < files.length; i++) {
                    this.info = `Mengompres foto ${i + 1} dari ${files.length}...`;

                    let result = null;
                    try { result = await compressImage(files[i]); } catch (err) { result = null; }

                    result = result || files[i];

                    if (result.size > MAX_SERVER) {
                        return reset(`Foto "${files[i].name}" terlalu besar dan tidak bisa dikompres di browser ini. Pilih foto lain atau kecilkan resolusinya.`);
                    }

                    out.push(result);
                }

                try {
                    const dt = new DataTransfer();
                    out.forEach(f => dt.items.add(f));
                    input.files = dt.files;
                } catch (err) {

                    if (files.some(f => f.size > MAX_SERVER)) {
                        return reset('Browser ini tidak mendukung kompres foto. Gunakan foto maksimal 10MB.');
                    }
                }

                const total = out.reduce((n, f) => n + f.size, 0);
                this.info = `${out.length} foto siap diunggah (total ${(total / 1048576).toFixed(1)} MB).`;
                this.busy = false;
            },
        };
    }
</script>
@endsection