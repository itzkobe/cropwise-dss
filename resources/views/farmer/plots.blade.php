@extends('layouts.app')
@section('title','My Farm Plots')
@section('content')
<x-page-header eyebrow="Farm management" title="My Farm Plots" sub="Manage your land details and baseline soil information."/>

<x-card>
  <h2 class="mb-4 font-semibold">Add a farm plot</h2>
  <form method="POST" action="{{ route('farmer.plots.store') }}" class="grid gap-4 md:grid-cols-[2fr_1fr_1fr]">
    @csrf
    <div>
      <label class="label">Plot name</label>
      <input name="name" value="{{ old('name') }}" class="input" placeholder="e.g. North Field">
      @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
      <label class="label">Area (hectares)</label>
      <input name="area" type="number" step="0.01" min="0.01" value="{{ old('area') }}" class="input" placeholder="1.5">
      @error('area')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
      <label class="label">Soil condition (estimate, if no soil test)</label>
      <select name="soil" class="input">
        @foreach(['Moderate', 'Good', 'Depleted'] as $o)<option @selected(old('soil') === $o)>{{ $o }}</option>@endforeach
      </select>
    </div>
    <div class="md:col-span-3">@include('partials.soil-test-fields')</div>
    <div class="md:col-span-3">@include('partials.plot-map-picker', ['lat' => null, 'lng' => null, 'boundary' => null])</div>
    <div class="md:col-span-2">
      <label class="label">Previous crop</label>
      <select name="previous_crop" class="input">
        @foreach($crops as $c)<option @selected(old('previous_crop') === $c->name)>{{ $c->name }}</option>@endforeach
      </select>
    </div>
    <div class="flex items-end"><x-btn class="w-full py-3"><x-glyph name="plus" class="h-4 w-4"/>Add plot</x-btn></div>
  </form>
</x-card>

<div class="mb-3 mt-8 flex flex-wrap items-center justify-between gap-3"><h2 class="font-semibold">Registered plots</h2>
<form method="GET" class="flex gap-2"><input name="q" value="{{ request('q') }}" class="input" placeholder="Search plot"><select name="soil" class="input"><option value="">All soil types</option>@foreach(['Good','Moderate','Depleted'] as $v)<option @selected(request('soil')===$v)>{{ $v }}</option>@endforeach</select><button class="rounded-lg border px-3">Filter</button></form></div>
<x-table :heads="['Plot', 'Area', 'Soil condition', 'Previous crop', 'Actions']">
  @forelse($plots as $p)
    <tr>
      <td class="font-medium">{{ $p->name }} @if($p->hasLocation())<span title="Location pinned" class="ml-1 text-xs text-emerald-700">📍</span>@endif</td>
      <td>{{ number_format($p->area, 2) }} ha</td>
      @php $cond = $p->soilCondition(); @endphp
      <td><x-badge :tone="$cond['condition'] === 'Good' ? 'green' : ($cond['condition'] === 'Depleted' ? 'red' : 'amber')">{{ $cond['condition'] }}</x-badge> <span class="text-xs text-gray-400">{{ $cond['source'] === 'test' ? 'from soil test' : 'estimate' }}</span></td>
      <td>{{ $p->previous_crop ?: '—' }}</td>
      <td class="flex flex-wrap gap-3"><a class="text-indigo-600" href="{{ route('farmer.plots.show',$p) }}">View</a><a class="text-indigo-600" href="{{ route('farmer.plots.edit',$p) }}">Edit</a>
        <form method="POST" action="{{ route('farmer.plots.destroy', $p) }}" onsubmit="return confirm('Remove this plot?')">
          @csrf @method('DELETE')
          <button class="text-red-600 hover:underline">Remove</button>
        </form>
      </td>
    </tr>
  @empty
    <tr><td colspan="5" class="text-center text-gray-500">No plots yet. Add your first plot above.</td></tr>
  @endforelse
</x-table>
<div class="mt-4">{{ $plots->links() }}</div>
@endsection
