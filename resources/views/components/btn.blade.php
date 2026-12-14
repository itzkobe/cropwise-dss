@props(['href' => null, 'outline' => false])
@php
  $tag = $href ? 'a' : 'button';
  $style = $outline ? 'border border-brand text-brand hover:bg-brand-soft' : 'bg-brand text-white hover:bg-brand-dark';
@endphp
<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => "inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-sm font-medium transition $style"]) }}>{{ $slot }}</{{ $tag }}>
