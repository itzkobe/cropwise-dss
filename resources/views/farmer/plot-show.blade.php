@extends('layouts.app')
@section('title','Plot Details')
@section('content')
<a href="{{ route('farmer.plots') }}" class="mb-4 inline-block text-sm text-indigo-600">← Back to plots</a>
<x-card><div class="flex flex-wrap items-center justify-between gap-3"><div><h1 class="text-2xl font-bold">{{ $plot->name }}</h1><p class="text-sm text-gray-500">Registered {{ $plot->created_at->format('M j, Y') }}</p></div><a href="{{ route('farmer.plots.edit',$plot) }}" class="rounded-lg bg-brand px-4 py-2 text-white">Edit plot</a></div>
<dl class="mt-6 grid gap-5 sm:grid-cols-2"><div><dt class="text-xs text-gray-500">Area</dt><dd class="font-semibold">{{ number_format($plot->area,2) }} ha</dd></div><div><dt class="text-xs text-gray-500">Soil condition</dt><dd class="font-semibold">{{ $plot->soil }}</dd></div><div><dt class="text-xs text-gray-500">Previous crop</dt><dd class="font-semibold">{{ $plot->previous_crop ?: '—' }}</dd></div><div><dt class="text-xs text-gray-500">Last updated</dt><dd class="font-semibold">{{ $plot->updated_at->format('M j, Y g:i A') }}</dd></div></dl></x-card>
<x-card pad="p-3" class="mt-6 overflow-hidden">
  <h2 class="px-2 pb-2 pt-1 font-bold">Location</h2>
  @if($plot->hasLocation())
    <div id="plot-map" class="h-72 rounded-xl bg-brand-bg"></div>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
      (function () {
        const box = document.getElementById('plot-map');
        if (!window.L) { box.innerHTML = '<p class="p-4 text-sm text-gray-500">The map could not load. Check your internet connection and refresh.</p>'; return; }
        const ll = [@js($plot->latitude), @js($plot->longitude)];
        const map = L.map(box, { scrollWheelZoom: false }).setView(ll, 17);
        L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { maxZoom: 19, attribution: 'Tiles © Esri' }).addTo(map);
        L.marker(ll).addTo(map);
      })();
    </script>
  @else
    <p class="px-2 pb-3 text-sm text-gray-500">No location pinned yet. <a class="text-indigo-600" href="{{ route('farmer.plots.edit', $plot) }}">Add one</a> to see this plot on your map.</p>
  @endif
</x-card>
@endsection
