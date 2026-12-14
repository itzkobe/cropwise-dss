@extends('layouts.app')
@section('title','My Farm Dashboard')
@section('content')
@php $toneText = ['green' => 'text-emerald-700', 'amber' => 'text-amber-600', 'red' => 'text-red-600', 'gray' => 'text-gray-500'][$tone]; @endphp

{{-- 1. Hero: how is my soil? --}}
<x-card class="mb-6">
  <div class="grid items-center gap-6 md:grid-cols-[1fr_auto]">
    <div>
      <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700/80">Your farm at a glance</p>
      <h1 class="mt-1 text-3xl font-bold">Welcome back, Farmer 👋</h1>
      <p class="mt-4 text-xl font-bold {{ $toneText }}">{{ $headline }}</p>
      <p class="mt-1 max-w-xl text-gray-600">{{ $advice }}</p>
      <p class="mt-3 text-sm text-gray-500">{{ count($plots) }} plot(s) · {{ number_format($area, 1) }} hectares in total</p>
      @if($plots->isNotEmpty())
        <x-btn :href="$planUrl" class="mt-5"><x-glyph name="sparkles" class="h-4 w-4"/>See my 4-season plan</x-btn>
      @else
        <x-btn :href="$planUrl" class="mt-5"><x-glyph name="plus" class="h-4 w-4"/>Add my first plot</x-btn>
      @endif
    </div>
    <div class="relative mx-auto h-44 w-44">
      <canvas id="soilGauge"></canvas>
      <div class="pointer-events-none absolute inset-0 grid place-items-center text-center">
        <div><p class="text-4xl font-bold {{ $toneText }}">{{ $index }}</p><p class="text-xs text-gray-500">soil health<br>out of 100</p></div>
      </div>
    </div>
  </div>
</x-card>

{{-- 2. What should I plant next? --}}
@if($seasons)
  <div class="mb-6 flex items-center gap-4 rounded-2xl border border-emerald-200 bg-emerald-50 p-5">
    <span class="grid h-16 w-16 shrink-0 place-items-center rounded-2xl bg-white text-4xl">{{ $seasons[0]['icon'] }}</span>
    <div>
      <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Plant next</p>
      <p class="text-2xl font-bold">{{ $seasons[0]['name'] }}</p>
      <p class="text-sm text-gray-600">{{ $seasons[0]['why'] ?: $seasons[0]['note'] }}</p>
    </div>
  </div>
@endif

{{-- 3. Graphs --}}
@if($plots->isNotEmpty())
<div class="grid gap-6 lg:grid-cols-2">
  <x-chart-card id="nutrientChart" title="Soil food (nutrients)" hint="Longer bar = more of that nutrient in your soil. Green is good, orange is okay, red is low.">
    <ul class="mt-3 space-y-1 text-xs text-gray-500">
      <li><b>Nitrogen</b> helps leaves grow.</li><li><b>Phosphorus</b> helps roots and flowers.</li><li><b>Potassium</b> helps fruit and strong plants.</li>
    </ul>
  </x-chart-card>

  <x-chart-card id="plotChart" title="My plots" hint="How big each plot is (in hectares). The color shows how healthy its soil is.">
    <div class="mt-3 flex flex-wrap gap-4 text-xs text-gray-600">
      <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-full bg-[#1f6347]"></i>Good soil</span>
      <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-full bg-[#f59e0b]"></i>Moderate soil</span>
      <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-full bg-[#ef4444]"></i>Depleted soil</span>
    </div>
  </x-chart-card>

  <x-chart-card id="incomeChart" title="What I could earn" hint="Estimated income from each crop in your plan. This is only an estimate, not a promise.">
    <p class="mt-3 text-sm text-gray-600">Total over {{ count($seasons) }} seasons: <b>₱{{ number_format(collect($seasons)->sum('rev_total')) }}</b></p>
  </x-chart-card>

  <x-chart-card id="costChart" title="Fertilizer cost" hint="Spending on fertilizer the usual way, compared with using crop rotation.">
    <p class="mt-3 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">💰 You could save about <b>₱{{ number_format($savings['diff']) }}</b> per season. This is an estimate only.</p>
  </x-chart-card>
</div>
@else
<x-card class="text-center">
  <p class="text-4xl">🌱</p>
  <p class="mt-2 font-bold">Add a plot to see your graphs</p>
  <x-btn :href="route('farmer.plots')" class="mt-4">Go to My Farm Plots</x-btn>
</x-card>
@endif

{{-- 4. 4-season plan (only once the farmer has plots) --}}
@if($seasons)
<x-card class="mt-6">
  <h2 class="text-lg font-bold">Your 4-season plan</h2>
  <p class="mb-6 mt-1 text-sm text-gray-500">Plant in this order to keep your soil healthy.</p>
  <ol class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
    @foreach($seasons as $i => $s)
      <li class="relative rounded-xl border p-4 pt-6 text-center {{ $i === 0 ? 'border-brand bg-brand-soft' : 'border-gray-200' }}">
        <span class="absolute -top-3 left-1/2 -translate-x-1/2 rounded-full bg-brand px-3 py-0.5 text-xs font-semibold text-white">Season {{ $i + 1 }}</span>
        <p class="text-4xl">{{ $s['icon'] }}</p>
        <p class="mt-2 font-bold">{{ $s['name'] }}</p>
        <p class="mt-1 text-xs text-gray-500">{{ $s['short'] }}</p>
      </li>
    @endforeach
  </ol>
</x-card>
@endif

{{-- 5. Map --}}
<x-card pad="p-3" class="mt-6 overflow-hidden">
  <h2 class="px-2 pb-1 pt-1 text-lg font-bold">Where my farm is</h2>
  @if($mapPlots->isEmpty())
    <p class="px-2 pb-3 text-sm text-gray-500">None of your plots are pinned yet. <a class="font-semibold text-indigo-600" href="{{ route('farmer.plots') }}">Add a location to a plot</a> and it will show up here.</p>
  @else
    <p class="px-2 pb-3 text-sm text-gray-500">{{ $mapPlots->count() }} of {{ $plots->count() }} {{ \Illuminate\Support\Str::plural('plot', $plots->count()) }} pinned. Tap a pin for details.</p>
  @endif
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
  <div id="farm-map" class="h-72 rounded-xl bg-brand-bg"></div>
</x-card>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
  (function () {
    const box = document.getElementById('farm-map');
    if (!window.L) { box.innerHTML = '<p class="p-4 text-sm text-gray-500">The map could not load. Check your internet connection and refresh the page.</p>'; return; }
    const pins = @js($mapPlots), soilColor = { Good: '#1f6347', Moderate: '#f59e0b', Depleted: '#ef4444' };
    const map = L.map(box, { scrollWheelZoom: false }).setView(@js($mapCenter), 10);
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { maxZoom: 19, attribution: 'Tiles © Esri' }).addTo(map);
    const bounds = [];
    pins.forEach(p => {
      const ll = [p.lat, p.lng]; bounds.push(ll);
      const pop = document.createElement('div');
      const title = document.createElement('b'); title.textContent = p.name; pop.appendChild(title);
      const info = document.createElement('div'); info.textContent = p.area.toFixed(2) + ' ha · ' + p.soil + ' soil'; pop.appendChild(info);
      const link = document.createElement('a'); link.href = p.url; link.textContent = 'View plot'; pop.appendChild(link);
      L.circleMarker(ll, { radius: 11, color: '#ffffff', weight: 3, fillColor: soilColor[p.soil] || '#1f6347', fillOpacity: 1 }).addTo(map).bindPopup(pop);
    });
    if (bounds.length === 1) map.setView(bounds[0], 17);
    else if (bounds.length > 1) map.fitBounds(bounds, { padding: [40, 40], maxZoom: 17 });
  })();

  if (window.Chart) {
    const D = @js($charts);
    const green = '#1f6347', amber = '#f59e0b', red = '#ef4444', track = '#e5e7eb';
    const tone = { green: green, amber: amber, red: red, gray: '#9ca3af' }[D.tone];
    const level = v => v >= 65 ? green : (v >= 40 ? amber : red);
    const word = v => v >= 65 ? 'Good' : (v >= 40 ? 'Okay' : 'Low');
    const peso = v => '₱' + Math.round(v).toLocaleString('en-PH');
    const el = id => document.getElementById(id);
    const base = { responsive: true, maintainAspectRatio: false };
    const noGrid = { grid: { display: false } };
    Chart.defaults.font.family = '"Hanken Grotesk", sans-serif';
    Chart.defaults.color = '#4b5563';

    new Chart(el('soilGauge'), {
      type: 'doughnut',
      data: { labels: ['Soil health', 'Room to improve'], datasets: [{ data: [D.index, 100 - D.index], backgroundColor: [tone, track], borderWidth: 0 }] },
      options: Object.assign({}, base, { cutout: '75%', plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => ' ' + c.label + ': ' + c.raw + ' / 100' } } } })
    });

    if (el('nutrientChart')) new Chart(el('nutrientChart'), {
      type: 'bar',
      data: { labels: D.nutrients.labels, datasets: [{ data: D.nutrients.values, backgroundColor: D.nutrients.values.map(level), borderRadius: 8, maxBarThickness: 30 }] },
      options: Object.assign({}, base, {
        indexAxis: 'y',
        scales: { x: { min: 0, max: 100, grid: { display: false }, ticks: { stepSize: 50, callback: v => v === 0 ? 'Low' : (v === 50 ? 'Okay' : 'Good') } }, y: noGrid },
        plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => ' ' + word(c.raw) + ' (' + c.raw + ' / 100)' } } }
      })
    });

    const soilColor = { Good: green, Moderate: amber, Depleted: red };
    if (el('plotChart')) new Chart(el('plotChart'), {
      type: 'bar',
      data: { labels: D.plots.labels, datasets: [{ data: D.plots.values, backgroundColor: D.plots.soil.map(s => soilColor[s]), borderRadius: 8, maxBarThickness: 60 }] },
      options: Object.assign({}, base, {
        scales: { x: noGrid, y: { beginAtZero: true, title: { display: true, text: 'hectares' } } },
        plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => ' ' + c.raw + ' ha · ' + D.plots.soil[c.dataIndex] + ' soil' } } }
      })
    });

    if (el('incomeChart')) new Chart(el('incomeChart'), {
      type: 'bar',
      data: { labels: D.income.labels, datasets: [{ data: D.income.values, backgroundColor: green, borderRadius: 8, maxBarThickness: 60 }] },
      options: Object.assign({}, base, {
        scales: { x: noGrid, y: { beginAtZero: true, ticks: { callback: v => '₱' + (v / 1000) + 'k' } } },
        plugins: { legend: { display: false }, tooltip: { callbacks: { title: i => D.income.labels[i[0].dataIndex].join(' · '), label: c => ' ' + peso(c.raw) } } }
      })
    });

    if (el('costChart')) new Chart(el('costChart'), {
      type: 'bar',
      data: { labels: D.cost.labels, datasets: [{ data: D.cost.values, backgroundColor: ['#9ca3af', green], borderRadius: 8, maxBarThickness: 80 }] },
      options: Object.assign({}, base, {
        scales: { x: noGrid, y: { beginAtZero: true, ticks: { callback: v => '₱' + v.toLocaleString('en-PH') } } },
        plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => ' ' + peso(c.raw) } } }
      })
    });
  }
</script>
@endsection
