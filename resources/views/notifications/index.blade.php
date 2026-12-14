@extends('layouts.app')
@section('title', 'Notifikasi')

@section('content')
<div class="max-w-2xl bg-white rounded-xl border border-slate-200 divide-y divide-slate-100">
    @forelse($notifications as $n)
        <form action="{{ route('notifications.read', $n) }}" method="POST">
            @csrf
            <button type="submit" class="w-full text-left block px-4 sm:px-5 py-4 hover:bg-slate-50 {{ $n->read_at ? '' : 'bg-blue-50/40' }}">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-slate-800">{{ $n->title }}</p>
                        <p class="text-sm text-slate-500">{{ $n->body }}</p>
                    </div>
                    @unless($n->read_at)
                        <span class="w-2 h-2 rounded-full bg-blue-500 mt-1.5 shrink-0"></span>
                    @endunless
                </div>
                <p class="text-xs text-slate-400 mt-1">{{ $n->created_at->diffForHumans() }}</p>
            </button>
        </form>
    @empty
        <div class="px-5 py-8 text-center text-slate-400 text-sm">Belum ada notifikasi.</div>
    @endforelse
</div>
<div class="mt-4 max-w-2xl">{{ $notifications->links() }}</div>
@endsection