@props(['eyebrow' => null, 'title', 'sub' => null])
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
  <div>
    @if($eyebrow)<p class="text-xs font-semibold uppercase tracking-wider text-emerald-700/80">{{ $eyebrow }}</p>@endif
    <h1 class="text-3xl font-bold">{{ $title }}</h1>
    @if($sub)<p class="mt-1 text-sm text-gray-500">{{ $sub }}</p>@endif
  </div>
  {{ $slot }}
</div>
