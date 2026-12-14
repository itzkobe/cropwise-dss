@props(['tone' => 'green'])
@php $c = ['green' => 'bg-emerald-100 text-emerald-800', 'amber' => 'bg-amber-100 text-amber-800', 'blue' => 'bg-sky-100 text-sky-800', 'red' => 'bg-red-100 text-red-700', 'gray' => 'bg-gray-100 text-gray-600'][$tone] ?? 'bg-gray-100 text-gray-600'; @endphp
<span class="inline-block whitespace-nowrap rounded-full px-3 py-1 text-xs font-medium {{ $c }}">{{ $slot }}</span>
