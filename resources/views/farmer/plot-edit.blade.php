@extends('layouts.app')
@section('title','Edit Plot')
@section('content')
<x-page-header eyebrow="Farm management" title="Edit farm plot" sub="Update the land and soil information for this plot."/>
<x-card><form method="POST" action="{{ route('farmer.plots.update',$plot) }}" class="grid gap-4 md:grid-cols-2">@csrf @method('PUT')
<div><label class="label">Plot name</label><input name="name" class="input" value="{{ old('name',$plot->name) }}" required>@error('name')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
<div><label class="label">Area (hectares)</label><input name="area" type="number" min="0.01" max="1000" step="0.01" class="input" value="{{ old('area',$plot->area) }}" required>@error('area')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
<div><label class="label">Estimated soil condition (used until you add a soil test)</label><select name="soil" class="input">@foreach(['Good','Moderate','Depleted'] as $v)<option @selected(old('soil',$plot->soil)===$v)>{{ $v }}</option>@endforeach</select></div>
<div><label class="label">Previous crop</label><select name="previous_crop" class="input">@foreach($crops as $crop)<option @selected(old('previous_crop',$plot->previous_crop)===$crop->name)>{{ $crop->name }}</option>@endforeach</select></div>
<div class="md:col-span-2">@include('partials.soil-test-fields')<p class="mt-2 text-xs text-gray-500">Filling this in saves a new soil test for this plot. Leave it blank to keep the existing results. See all tests on the plot's details page.</p></div>
<div class="md:col-span-2">@include('partials.plot-map-picker', ['lat' => $plot->latitude, 'lng' => $plot->longitude, 'boundary' => $plot->boundary])</div>
<div class="flex justify-end gap-3 md:col-span-2"><a href="{{ route('farmer.plots') }}" class="rounded-lg border px-4 py-2">Cancel</a><button class="rounded-lg bg-brand px-5 py-2 text-white">Save changes</button></div>
</form></x-card>
@endsection
