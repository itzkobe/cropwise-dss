@extends('layouts.app')
@section('title','Edit Crop')
@section('content')
<x-page-header eyebrow="Knowledge base" title="Edit crop" sub="Update all crop dictionary fields used by the optimizer."/>
<x-card><form method="POST" action="{{ route('admin.crops.update',$crop) }}" class="grid gap-4 md:grid-cols-2">@csrf @method('PUT')
@foreach(['name'=>'Crop name','family'=>'Botanical family','icon'=>'Icon','role'=>'Role','tag'=>'Tag','short'=>'Short description','note'=>'Notes','seed_per_ha'=>'Seed per hectare','revenue_per_ha'=>'Revenue per hectare'] as $field=>$label)
<div class="{{ in_array($field,['short','note']) ? 'md:col-span-2':'' }}"><label class="label">{{ $label }}</label><input class="input" name="{{ $field }}" value="{{ old($field,$crop->$field) }}" {{ in_array($field,['name','family','role','tag','short','seed_per_ha','revenue_per_ha'])?'required':'' }}>@error($field)<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
@endforeach
<div><label class="label">Root depth</label><select class="input" name="depth">@foreach(['shallow','medium','deep'] as $v)<option @selected(old('depth',$crop->depth)===$v)>{{ $v }}</option>@endforeach</select></div>
<div class="flex items-center gap-5"><label><input type="checkbox" name="is_legume" value="1" @checked(old('is_legume',$crop->is_legume))> Legume</label><label><input type="checkbox" name="is_heavy" value="1" @checked(old('is_heavy',$crop->is_heavy))> Heavy feeder</label></div>
<div class="flex justify-end gap-3 md:col-span-2"><a href="{{ route('admin.crops.show',$crop) }}" class="rounded-lg border px-4 py-2">Cancel</a><button class="rounded-lg bg-brand px-5 py-2 text-white">Save changes</button></div>
</form></x-card>
@endsection
