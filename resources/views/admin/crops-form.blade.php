@extends('layouts.app')
@section('title','Edit Crop')
@section('content')
<x-page-header eyebrow="Knowledge base" title="Edit crop" sub="Agronomy and cost data used by the optimizer. Leave a field empty if you do not have a reliable source yet."/>
<x-card><form method="POST" action="{{ route('admin.crops.update',$crop) }}" class="grid gap-4 md:grid-cols-2">@csrf @method('PUT')
@foreach(['name'=>'Crop name','family'=>'Botanical family','icon'=>'Icon','role'=>'Role','tag'=>'Tag','short'=>'Short description','note'=>'Notes'] as $field=>$label)
<div class="{{ in_array($field,['short','note']) ? 'md:col-span-2':'' }}"><label class="label">{{ $label }}</label><input class="input" name="{{ $field }}" value="{{ old($field,$crop->$field) }}" {{ in_array($field,['name','family','role','tag','short'])?'required':'' }}>@error($field)<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
@endforeach
<div><label class="label">Root depth</label><select class="input" name="depth">@foreach(['shallow','medium','deep'] as $v)<option @selected(old('depth',$crop->depth)===$v)>{{ $v }}</option>@endforeach</select></div>
<div class="flex items-center gap-5"><label><input type="checkbox" name="is_legume" value="1" @checked(old('is_legume',$crop->is_legume))> Legume</label><label><input type="checkbox" name="is_heavy" value="1" @checked(old('is_heavy',$crop->is_heavy))> Heavy feeder</label></div>

<h2 class="mt-2 font-semibold md:col-span-2">Seed and costs (per hectare)</h2>
<div><label class="label">Seed or planting material rate</label><input class="input" type="number" step="any" min="0" name="seed_per_ha" value="{{ old('seed_per_ha',$crop->seed_per_ha) }}">@error('seed_per_ha')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
<div><label class="label">Unit of that rate</label><select class="input" name="seed_unit">@foreach(['kg','seeds','cuttings','tubers','seedlings'] as $v)<option @selected(old('seed_unit',$crop->seed_unit)===$v)>{{ $v }}</option>@endforeach</select></div>
<div><label class="label">Seed price per unit (₱)</label><input class="input" type="number" step="0.01" min="0" name="seed_price_per_unit" value="{{ old('seed_price_per_unit',$crop->seed_price_per_unit) }}">@error('seed_price_per_unit')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
<div><label class="label">Other costs: labor, pesticide, irrigation (₱/ha)</label><input class="input" type="number" step="0.01" min="0" name="other_costs_per_ha" value="{{ old('other_costs_per_ha',$crop->other_costs_per_ha) }}">@error('other_costs_per_ha')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>

<h2 class="mt-2 font-semibold md:col-span-2">Yield, price and time</h2>
<div><label class="label">Expected yield (tonnes/ha)</label><input class="input" type="number" step="0.01" min="0" name="yield_t_per_ha" value="{{ old('yield_t_per_ha',$crop->yield_t_per_ha) }}">@error('yield_t_per_ha')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
<div><label class="label">Farm-gate price (₱/kg)</label><input class="input" type="number" step="0.01" min="0" name="farm_price_per_kg" value="{{ old('farm_price_per_kg',$crop->farm_price_per_kg) }}">@error('farm_price_per_kg')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
<div><label class="label">Days from planting to harvest</label><input class="input" type="number" step="1" min="1" name="cycle_days" value="{{ old('cycle_days',$crop->cycle_days) }}">@error('cycle_days')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>

<h2 class="mt-2 font-semibold md:col-span-2">Nutrient demand (kg per hectare per crop)</h2>
<div><label class="label">Nitrogen (N)</label><input class="input" type="number" step="0.01" min="0" name="n_demand_kg_ha" value="{{ old('n_demand_kg_ha',$crop->n_demand_kg_ha) }}"></div>
<div><label class="label">Phosphorus (as P₂O₅)</label><input class="input" type="number" step="0.01" min="0" name="p_demand_kg_ha" value="{{ old('p_demand_kg_ha',$crop->p_demand_kg_ha) }}"></div>
<div><label class="label">Potassium (as K₂O)</label><input class="input" type="number" step="0.01" min="0" name="k_demand_kg_ha" value="{{ old('k_demand_kg_ha',$crop->k_demand_kg_ha) }}"></div>

<h2 class="mt-2 font-semibold md:col-span-2">Where this data came from</h2>
<div><label class="label">Source</label><input class="input" name="data_source" maxlength="200" value="{{ old('data_source',$crop->data_source) }}" placeholder="e.g. DA price bulletin, PhilRice guide">@error('data_source')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
<div><label class="label">Data as of</label><input class="input" type="date" name="data_updated_on" value="{{ old('data_updated_on',optional($crop->data_updated_on)->format('Y-m-d')) }}">@error('data_updated_on')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>

<div class="flex justify-end gap-3 md:col-span-2"><a href="{{ route('admin.crops.show',$crop) }}" class="rounded-lg border px-4 py-2">Cancel</a><button class="rounded-lg bg-brand px-5 py-2 text-white">Save changes</button></div>
</form></x-card>
@endsection
