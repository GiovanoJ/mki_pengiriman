@props(['phone'])
@php $wa = \App\Support\Phone::to62($phone); @endphp
<a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="text-blue-600 hover:underline">{{ $phone }}</a>
@if($wa !== '')
    <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener"
       class="ml-1 inline-flex items-center text-[11px] font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 rounded px-1.5 py-0.5 hover:bg-emerald-100">WA</a>
@endif