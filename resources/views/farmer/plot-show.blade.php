@extends('layouts.app')
@section('title','Plot Details')
@section('content')
@php
  $labels = ['low' => ['Low', 'red'], 'medium' => ['Medium', 'amber'], 'high' => ['High', 'green']];
  $test = $condition['test'];
@endphp
<a href="{{ route('farmer.plots') }}" class="mb-4 inline-block text-sm text-indigo-600">← Back to plots</a>
@if(session('status'))<div class="mb-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</div>@endif

<x-card><div class="flex flex-wrap items-center justify-between gap-3"><div><h1 class="text-2xl font-bold">{{ $plot->name }}</h1><p class="text-sm text-gray-500">Registered {{ $plot->created_at->format('M j, Y') }}</p></div><a href="{{ route('farmer.plots.edit',$plot) }}" class="rounded-lg bg-brand px-4 py-2 text-white">Edit plot</a></div>
<dl class="mt-6 grid gap-5 sm:grid-cols-2">
  <div><dt class="text-xs text-gray-500">Area</dt><dd class="font-semibold">{{ number_format($plot->area,2) }} ha</dd>@if($plot->mappedArea() !== null)<dd class="text-xs text-gray-500">{{ number_format($plot->mappedArea(), 2) }} ha inside the map outline</dd>@endif</div>
  <div><dt class="text-xs text-gray-500">Soil condition used for planning</dt><dd class="font-semibold">{{ $condition['condition'] }} <span class="text-xs font-normal text-gray-500">({{ $condition['source'] === 'test' ? 'from soil test' : 'estimate, add a soil test for accuracy' }})</span></dd></div>
  <div><dt class="text-xs text-gray-500">Previous crop</dt><dd class="font-semibold">{{ $plot->previous_crop ?: '—' }}</dd></div>
  <div><dt class="text-xs text-gray-500">Last updated</dt><dd class="font-semibold">{{ $plot->updated_at->format('M j, Y g:i A') }}</dd></div>
</dl></x-card>

<x-card class="mt-6">
  <h2 class="text-lg font-bold">Soil test results</h2>
  @if($test)
    <p class="mt-1 text-sm text-gray-500">Latest test: {{ $test->tested_on->format('M j, Y') }}{{ $test->lab_name ? ' · '.$test->lab_name : '' }}</p>
    <div class="mt-4 overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="text-left text-xs uppercase text-gray-500"><tr><th class="py-2">Measure</th><th>Value</th><th>Rating</th></tr></thead>
        <tbody class="divide-y">
          @php $rows = [
            ['Total nitrogen (N)', $test->total_nitrogen_pct, '%', $test->rating('n')],
            ['Available phosphorus (P)'.($test->phosphorus_method ? ' · '.strtoupper($test->phosphorus_method === 'bray1' ? 'Bray-1' : 'Olsen') : ''), $test->available_phosphorus_ppm, 'ppm', $test->rating('p')],
            ['Exchangeable potassium (K)', $test->exchangeable_potassium_cmol, 'cmol(+)/kg', $test->rating('k')],
            ['Organic matter', $test->organic_matter_pct, '%', $test->rating('om')],
            ['pH', $test->ph, '', null],
            ['Calcium (Ca)', $test->calcium_cmol, 'cmol(+)/kg', null],
            ['Magnesium (Mg)', $test->magnesium_cmol, 'cmol(+)/kg', null],
            ['Sulfur (S)', $test->sulfur_ppm, 'ppm', null],
            ['Zinc (Zn)', $test->zinc_ppm, 'ppm', null],
            ['Boron (B)', $test->boron_ppm, 'ppm', null],
          ]; @endphp
          @foreach($rows as [$name, $value, $unit, $rating])
            @if($value !== null)
            <tr><td class="py-2">{{ $name }}</td><td>{{ rtrim(rtrim(number_format($value, 3), '0'), '.') }} {{ $unit }}</td>
              <td>@if($rating)<x-badge :tone="$labels[$rating][1]">{{ $labels[$rating][0] }}</x-badge>@else<span class="text-xs text-gray-400">not rated</span>@endif</td></tr>
            @endif
          @endforeach
        </tbody>
      </table>
    </div>
    @if($test->phosphorus_method === 'olsen' && $test->available_phosphorus_ppm !== null)
      <p class="mt-3 text-xs text-gray-500">Phosphorus was measured with the Olsen method, which needs its own rating table. It is not rated yet.</p>
    @endif
    <p class="mt-3 text-xs text-gray-500">Ratings use starting cut-offs that are still being confirmed with extension staff. Check them against your lab report.</p>
  @else
    <p class="mt-2 text-sm text-gray-600">No soil test yet. Enter the values from your lab report below. Until then, fertilizer costs are not estimated.</p>
  @endif

  <form method="POST" action="{{ route('farmer.plots.soil-tests.store', $plot) }}" class="mt-6 grid gap-4 border-t pt-6 md:grid-cols-3">@csrf
    <div><label class="label">Date tested</label><input type="date" name="tested_on" value="{{ old('tested_on') }}" class="input" required>@error('tested_on')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
    <div><label class="label">Laboratory (optional)</label><input name="lab_name" value="{{ old('lab_name') }}" class="input" maxlength="80"></div>
    <div><label class="label">Phosphorus method</label><select name="phosphorus_method" class="input"><option value="">Not measured</option><option value="bray1" @selected(old('phosphorus_method')==='bray1')>Bray-1</option><option value="olsen" @selected(old('phosphorus_method')==='olsen')>Olsen</option></select>@error('phosphorus_method')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
    <div><label class="label">pH</label><input type="number" step="0.1" min="3" max="10" name="ph" value="{{ old('ph') }}" class="input"></div>
    <div><label class="label">Organic matter (%)</label><input type="number" step="0.01" name="organic_matter_pct" value="{{ old('organic_matter_pct') }}" class="input"></div>
    <div><label class="label">Total nitrogen (N, %)</label><input type="number" step="0.001" name="total_nitrogen_pct" value="{{ old('total_nitrogen_pct') }}" class="input"></div>
    <div><label class="label">Available phosphorus (P, ppm)</label><input type="number" step="0.01" name="available_phosphorus_ppm" value="{{ old('available_phosphorus_ppm') }}" class="input"></div>
    <div><label class="label">Exchangeable potassium (K, cmol(+)/kg)</label><input type="number" step="0.001" name="exchangeable_potassium_cmol" value="{{ old('exchangeable_potassium_cmol') }}" class="input"></div>
    <div><label class="label">Calcium (Ca, cmol(+)/kg)</label><input type="number" step="0.01" name="calcium_cmol" value="{{ old('calcium_cmol') }}" class="input"></div>
    <div><label class="label">Magnesium (Mg, cmol(+)/kg)</label><input type="number" step="0.01" name="magnesium_cmol" value="{{ old('magnesium_cmol') }}" class="input"></div>
    <div><label class="label">Sulfur (S, ppm)</label><input type="number" step="0.01" name="sulfur_ppm" value="{{ old('sulfur_ppm') }}" class="input"></div>
    <div><label class="label">Zinc (Zn, ppm)</label><input type="number" step="0.01" name="zinc_ppm" value="{{ old('zinc_ppm') }}" class="input"></div>
    <div><label class="label">Boron (B, ppm)</label><input type="number" step="0.01" name="boron_ppm" value="{{ old('boron_ppm') }}" class="input"></div>
    @error('ph')<p class="text-xs text-red-600 md:col-span-3">{{ $message }}</p>@enderror
    <div class="md:col-span-3 flex justify-end"><button class="rounded-lg bg-brand px-5 py-2 text-white">Save soil test</button></div>
  </form>

  @if($plot->soilTests->count() > 1)
    <div class="mt-6 border-t pt-4"><h3 class="font-semibold">Earlier tests</h3>
      <ul class="mt-2 space-y-2 text-sm">
        @foreach($plot->soilTests->slice(1) as $old)
          <li class="flex items-center justify-between"><span>{{ $old->tested_on->format('M j, Y') }}{{ $old->lab_name ? ' · '.$old->lab_name : '' }}</span>
            <form method="POST" action="{{ route('farmer.plots.soil-tests.destroy', [$plot, $old]) }}" onsubmit="return confirm('Remove this soil test?')">@csrf @method('DELETE')<button class="text-red-600">Remove</button></form></li>
        @endforeach
      </ul>
    </div>
  @endif
</x-card>

<x-card pad="p-3" class="mt-6 overflow-hidden">
  <h2 class="px-2 pb-2 pt-1 font-bold">Location</h2>
  @if($plot->hasLocation())
    <div id="plot-map" class="h-72 rounded-xl bg-brand-bg"></div>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="{{ asset('js/farm-map.js') }}"></script>
    <script>
      (function () {
        const box = document.getElementById('plot-map');
        if (!window.L || !window.FarmMap) { box.innerHTML = '<p class="p-4 text-sm text-gray-500">The map could not load. Check your internet connection and refresh.</p>'; return; }
        const ll = [@js($plot->latitude), @js($plot->longitude)];
        const map = FarmMap.create(box, ll, 17);
        const shape = @js($plot->boundary);
        if (shape) map.fitBounds(L.polygon(shape, { color: '#ffffff', weight: 3, fillOpacity: 0.3 }).addTo(map).getBounds(), { padding: [30, 30], maxZoom: 18 });
        else L.marker(ll).addTo(map);
      })();
    </script>
  @else
    <p class="px-2 pb-3 text-sm text-gray-500">No location pinned yet. <a class="text-indigo-600" href="{{ route('farmer.plots.edit', $plot) }}">Add one</a> to see this plot on your map.</p>
  @endif
</x-card>
@endsection
