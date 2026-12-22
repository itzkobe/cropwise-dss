@extends('layouts.app')
@section('title','Crop Details')
@section('content')
<a href="{{ route('admin.crops') }}" class="mb-4 inline-block text-sm text-indigo-600">← Back to crop dictionary</a>
<x-card><div class="flex flex-wrap items-start justify-between gap-4"><div><p class="text-3xl">{{ $crop->icon }}</p><h1 class="mt-2 text-2xl font-bold">{{ $crop->name }}</h1><p class="text-gray-500">{{ $crop->family }} · {{ $crop->role }}</p></div><a href="{{ route('admin.crops.edit',$crop) }}" class="rounded-lg bg-brand px-4 py-2 text-white">Edit crop</a></div>
<dl class="mt-6 grid gap-4 sm:grid-cols-2">@foreach(['Tag'=>'tag','Description'=>'short','Notes'=>'note','Root depth'=>'depth','Seed per hectare'=>'seed_per_ha','Seed unit'=>'seed_unit','Yield (t/ha)'=>'yield_t_per_ha','Farm-gate price (₱/kg)'=>'farm_price_per_kg','Cycle (days)'=>'cycle_days','Other costs (₱/ha)'=>'other_costs_per_ha','N demand (kg/ha)'=>'n_demand_kg_ha','P₂O₅ demand (kg/ha)'=>'p_demand_kg_ha','K₂O demand (kg/ha)'=>'k_demand_kg_ha','Data source'=>'data_source','Legume'=>'is_legume','Heavy feeder'=>'is_heavy'] as $label=>$field)<div><dt class="text-xs text-gray-500">{{ $label }}</dt><dd class="font-medium">{{ is_bool($crop->$field) ? ($crop->$field ? 'Yes':'No') : ($crop->$field ?? '—') }}</dd></div>@endforeach</dl></x-card>
@endsection
