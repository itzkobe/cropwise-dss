@extends('layouts.app')
@section('title','My Farm Dashboard')
@section('content')
@php
  $toneText = ['green' => 'text-emerald-700', 'amber' => 'text-amber-600', 'red' => 'text-red-600', 'gray' => 'text-gray-500'][$tone];
  $peso = fn ($v) => $v === null ? null : '₱' . number_format($v);
  $badge = ['low' => ['Low', 'red'], 'medium' => ['Medium', 'amber'], 'high' => ['High', 'green']];
@endphp

{{-- 1. Hero: how is my soil? --}}
<x-card class="mb-6">
  <div class="grid items-center gap-6 md:grid-cols-[1fr_auto]">
    <div>
      <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700/80">Your farm at a glance</p>
      <h1 class="mt-1 text-3xl font-bold">Welcome back, Farmer 👋</h1>
      <p class="mt-4 text-xl font-bold {{ $toneText }}">{{ $headline }}</p>
      <p class="mt-1 max-w-xl text-gray-600">{{ $advice }}</p>
      <p class="mt-3 text-sm text-gray-500">{{ count($plots) }} plot(s) · {{ number_format($area, 1) }} hectares in total</p>
      @if($plots->isEmpty())
        <x-btn :href="route('farmer.plots')" class="mt-5"><x-glyph name="plus" class="h-4 w-4"/>Add my first plot</x-btn>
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

@if($plots->isNotEmpty())
{{-- 2. Soil test results per plot --}}
<x-card class="mb-6">
  <h2 class="text-lg font-bold">Soil nutrients</h2>
  <p class="mt-1 text-sm text-gray-500">Measured values from your soil tests. Add a test on a plot's page to see its nutrients and fertilizer costs.</p>
  <div class="mt-4 overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="text-left text-xs uppercase text-gray-500"><tr><th class="py-2">Plot</th><th>Tested</th><th>N</th><th>P</th><th>K</th><th>pH</th><th>Organic matter</th></tr></thead>
      <tbody class="divide-y">
      @foreach($plans as $pl)
        @php $t = $pl['condition']['test']; @endphp
        <tr>
          <td class="py-2 font-medium"><a class="text-indigo-600" href="{{ route('farmer.plots.show', $pl['plot']) }}">{{ $pl['plot']->name }}</a></td>
          @if($t)
            <td>{{ $t->tested_on->format('M j, Y') }}</td>
            @foreach(['n' => [$t->total_nitrogen_pct, '%'], 'p' => [$t->available_phosphorus_ppm, ' ppm'], 'k' => [$t->exchangeable_potassium_cmol, '']] as $k => [$val, $unit])
              <td>@if($val !== null){{ rtrim(rtrim(number_format($val, 3), '0'), '.') }}{{ $unit }} @if($t->rating($k))<x-badge :tone="$badge[$t->rating($k)][1]">{{ $badge[$t->rating($k)][0] }}</x-badge>@endif @else<span class="text-gray-400">—</span>@endif</td>
            @endforeach
            <td>{{ $t->ph ?? '—' }}</td>
            <td>@if($t->organic_matter_pct !== null){{ $t->organic_matter_pct }}% @if($t->rating('om'))<x-badge :tone="$badge[$t->rating('om')][1]">{{ $badge[$t->rating('om')][0] }}</x-badge>@endif @else<span class="text-gray-400">—</span>@endif</td>
          @else
            <td colspan="6" class="text-gray-500">No soil test yet. <a class="text-indigo-600" href="{{ route('farmer.plots.show', $pl['plot']) }}">Add one</a></td>
          @endif
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
</x-card>

{{-- 3. Plots chart --}}
<div class="grid gap-6 lg:grid-cols-2">
  <x-chart-card id="plotChart" title="My plots" hint="How big each plot is (in hectares). The color shows its soil condition.">
    <div class="mt-3 flex flex-wrap gap-4 text-xs text-gray-600">
      <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-full bg-[#1f6347]"></i>Good soil</span>
      <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-full bg-[#f59e0b]"></i>Moderate soil</span>
      <span><i class="mr-1 inline-block h-2.5 w-2.5 rounded-full bg-[#ef4444]"></i>Depleted soil</span>
    </div>
  </x-chart-card>

  {{-- 4. Money, only from real data --}}
  <x-card>
    <h2 class="text-lg font-bold">Estimated profit</h2>
    <p class="mt-1 text-sm text-gray-500">Revenue minus seed, fertilizer and other costs over your 4-season plans. It is an estimate, not a promise.</p>
    @if($money['profit_total'] !== null)
      <p class="mt-4 text-3xl font-bold">{{ $peso($money['profit_total']) }}</p>
      <p class="text-sm text-gray-600">Revenue {{ $peso($money['revenue_total']) }} · Fertilizer {{ $peso($money['fert_cost_total']) }}</p>
    @else
      <p class="mt-4 rounded-lg bg-gray-50 p-3 text-sm text-gray-700">Not enough data yet to estimate profit.</p>
      @if($money['missing'])<p class="mt-2 text-xs text-gray-500">Still needed: {{ implode(', ', $money['missing']) }}.</p>@endif
    @endif
  </x-card>
</div>

{{-- 5. A plan for each plot --}}
@foreach($plans as $pl)
  @php $seasons = $pl['seasons']; $cmp = $pl['compare']; $sum = $pl['summary']; @endphp
  <x-card class="mt-6">
    <div class="flex flex-wrap items-start justify-between gap-2">
      <div><h2 class="text-lg font-bold">{{ $pl['plot']->name }}: 4-season plan</h2>
        <p class="text-sm text-gray-500">{{ number_format($pl['plot']->area, 2) }} ha · soil {{ strtolower($pl['condition']['condition']) }} ({{ $pl['condition']['source'] === 'test' ? 'from soil test' : 'estimate' }}) · after {{ $pl['plot']->previous_crop ?: 'unknown crop' }}</p></div>
      @if($seasons)<p class="rounded-full bg-emerald-50 px-3 py-1 text-sm font-semibold text-emerald-700">Plant next: {{ $seasons[0]['icon'] }} {{ $seasons[0]['name'] }}</p>@endif
    </div>
    @if($seasons)
    <ol class="mt-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
      @foreach($seasons as $i => $s)
        <li class="relative rounded-xl border p-4 pt-6 text-center {{ $i === 0 ? 'border-brand bg-brand-soft' : 'border-gray-200' }}">
          <span class="absolute -top-3 left-1/2 -translate-x-1/2 rounded-full bg-brand px-3 py-0.5 text-xs font-semibold text-white">Season {{ $i + 1 }}</span>
          <p class="text-4xl">{{ $s['icon'] }}</p>
          <p class="mt-2 font-bold">{{ $s['name'] }}</p>
          <p class="mt-1 text-xs text-gray-500">{{ $s['why'] ?: $s['short'] }}</p>
          <p class="mt-2 text-xs text-gray-600">@if($s['profit_total'] !== null)Profit {{ $peso($s['profit_total']) }}@else Profit: not enough data @endif @if($s['cycle_days']) · {{ $s['cycle_days'] }} days @endif</p>
        </li>
      @endforeach
    </ol>
    <div class="mt-5 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-900">
      @if($cmp['difference'] !== null)
        Fertilizer over 4 seasons: {{ $peso($cmp['plan']) }} with this plan, compared with {{ $peso($cmp['baseline']) }} if you keep planting {{ $cmp['baseline_crop'] }}. Difference: <b>{{ $peso($cmp['difference']) }}</b>.
      @elseif($pl['condition']['source'] !== 'test')
        Add a soil test for this plot to see fertilizer costs.
      @else
        Fertilizer costs need: {{ implode(', ', $sum['missing'] ?: ['more data from your extension office']) }}.
      @endif
    </div>
    @else
      <p class="mt-4 text-sm text-gray-500">No crops are available to plan with yet.</p>
    @endif
  </x-card>
@endforeach
@else
<x-card class="text-center">
  <p class="text-4xl">🌱</p>
  <p class="mt-2 font-bold">Add a plot to see your plan</p>
  <x-btn :href="route('farmer.plots')" class="mt-4">Go to My Farm Plots</x-btn>
</x-card>
@endif

{{-- 6. Map --}}
<x-card pad="p-3" class="mt-6 overflow-hidden">
  <h2 class="px-2 pb-1 pt-1 text-lg font-bold">Where my farm is</h2>
  @php $outlined = $mapPlots->whereNotNull('mapped'); @endphp
  <dl class="flex flex-wrap gap-6 px-2 py-2">
    <div><dt class="text-xs text-gray-500">Total farm area (all plots)</dt><dd class="text-xl font-bold">{{ number_format($area, 2) }} ha</dd></div>
    <div><dt class="text-xs text-gray-500">Outlined on the map ({{ $outlined->count() }} of {{ $plots->count() }} plots)</dt><dd class="text-xl font-bold">{{ number_format($outlined->sum('mapped'), 2) }} ha</dd></div>
  </dl>
  @if($mapPlots->isEmpty())
    <p class="px-2 pb-3 text-sm text-gray-500">None of your plots are pinned yet. <a class="font-semibold text-indigo-600" href="{{ route('farmer.plots') }}">Outline a plot</a> and it will show up here.</p>
  @else
    <p class="px-2 pb-3 text-sm text-gray-500">{{ $mapPlots->count() }} of {{ $plots->count() }} {{ \Illuminate\Support\Str::plural('plot', $plots->count()) }} on the map. Tap one for details. To outline a plot, open <a class="font-semibold text-indigo-600" href="{{ route('farmer.plots') }}">My Farm Plots</a> and choose Edit.</p>
  @endif
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
  <div id="farm-map" class="rounded-xl bg-brand-bg" style="height: 26rem"></div>
</x-card>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="{{ asset('js/farm-map.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
  (function () {
    const box = document.getElementById('farm-map');
    if (!window.L || !window.FarmMap) { box.innerHTML = '<p class="p-4 text-sm text-gray-500">The map could not load. Check your internet connection and refresh the page.</p>'; return; }
    const pins = @js($mapPlots), soilColor = { Good: '#1f6347', Moderate: '#f59e0b', Depleted: '#ef4444' };
    const map = FarmMap.create(box, @js($mapCenter), 10);
    const bounds = [];
    pins.forEach(p => {
      const ll = [p.lat, p.lng];
      const pop = document.createElement('div');
      const title = document.createElement('b'); title.textContent = p.name; pop.appendChild(title);
      const info = document.createElement('div'); info.textContent = p.area.toFixed(2) + ' ha · ' + p.soil + ' soil' + (p.mapped === null ? '' : ' · outline ' + p.mapped.toFixed(2) + ' ha'); pop.appendChild(info);
      const link = document.createElement('a'); link.href = p.url; link.textContent = 'View plot'; pop.appendChild(link);
      const color = soilColor[p.soil] || '#1f6347';
      if (p.boundary) {
        const shape = L.polygon(p.boundary, { color: color, weight: 4, fillOpacity: 0.35 }).addTo(map).bindPopup(pop);
        const label = document.createElement('span'); label.textContent = p.name + ': ' + p.area.toFixed(2) + ' ha';
        shape.bindTooltip(label, { permanent: true, direction: 'center' });
        bounds.push(...p.boundary);
      } else {
        L.circleMarker(ll, { radius: 11, color: '#ffffff', weight: 3, fillColor: color, fillOpacity: 1 }).addTo(map).bindPopup(pop);
        bounds.push(ll);
      }
    });
    if (bounds.length === 1) map.setView(bounds[0], 17);
    else if (bounds.length > 1) map.fitBounds(bounds, { padding: [40, 40], maxZoom: 17 });
  })();

  if (window.Chart) {
    const D = @js($charts);
    const green = '#1f6347', amber = '#f59e0b', red = '#ef4444', track = '#e5e7eb';
    const tone = { green: green, amber: amber, red: red, gray: '#9ca3af' }[D.tone];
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

    const soilColor = { Good: green, Moderate: amber, Depleted: red };
    if (el('plotChart')) new Chart(el('plotChart'), {
      type: 'bar',
      data: { labels: D.plots.labels, datasets: [{ data: D.plots.values, backgroundColor: D.plots.soil.map(s => soilColor[s]), borderRadius: 8, maxBarThickness: 60 }] },
      options: Object.assign({}, base, {
        scales: { x: noGrid, y: { beginAtZero: true, title: { display: true, text: 'hectares' } } },
        plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => ' ' + c.raw + ' ha · ' + D.plots.soil[c.dataIndex] + ' soil' } } }
      })
    });
  }
</script>
@endsection
