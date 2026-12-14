@if(auth()->user()->isSuperAdmin() && (! empty($log->meta) || $log->ip_address))
    <details class="mt-1 text-xs text-slate-400">
        <summary class="cursor-pointer select-none">Detail</summary>
        <div class="mt-1 rounded bg-slate-50 p-2 text-[11px] text-slate-600 space-y-1">
            @if($log->ip_address)
                <p>IP: {{ $log->ip_address }}</p>
            @endif
            @if(! empty($log->meta))
                <pre class="whitespace-pre-wrap break-all">{{ json_encode($log->meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) }}</pre>
            @endif
        </div>
    </details>
@endif
