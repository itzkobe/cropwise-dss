@props(['pad' => 'p-6'])
<div {{ $attributes->merge(['class' => "rounded-2xl border border-gray-100 bg-white $pad"]) }}>{{ $slot }}</div>
