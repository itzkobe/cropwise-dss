@extends('layouts.app')
@section('title','Crop Dictionary')
@section('content')
<x-page-header eyebrow="Knowledge base" title="Crop Dictionary" sub="Create, review, search and maintain the crop records used by the rotation optimizer."/>
<x-card class="mb-6"><p class="text-sm text-gray-700">Fertilizer cost estimates also need current prices. <a class="font-semibold text-indigo-600" href="{{ route('admin.input-prices') }}">Manage fertilizer input prices</a>. After adding a crop, open it to enter yield, prices and nutrient demand.</p></x-card>
<x-card class="mb-6">
  <h2 class="mb-4 font-semibold">Add a crop</h2>
  <form method="POST" action="{{ route('admin.crops.store') }}" class="grid gap-4 md:grid-cols-2">@csrf
    @foreach(['name'=>'Crop name','family'=>'Botanical family','role'=>'Crop role','tag'=>'Category tag','short'=>'Short description','icon'=>'Icon / emoji','seed_per_ha'=>'Seed rate per hectare'] as $field=>$label)
      <div class="{{ $field==='short'?'md:col-span-2':'' }}"><label class="label">{{ $label }}</label><input class="input" name="{{ $field }}" value="{{ old($field) }}" {{ $field==='icon'?'':'required' }}>@error($field)<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
    @endforeach
    <div><label class="label">Root depth</label><select class="input" name="depth" required>@foreach(['shallow','medium','deep'] as $v)<option value="{{ $v }}" @selected(old('depth')===$v)>{{ ucfirst($v) }}</option>@endforeach</select></div>
    <div><label class="label">Notes</label><textarea class="input" name="note">{{ old('note') }}</textarea>@error('note')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
    <div class="flex flex-wrap items-center gap-5"><label class="flex items-center gap-2"><input type="checkbox" name="is_legume" value="1" @checked(old('is_legume'))> Legume</label><label class="flex items-center gap-2"><input type="checkbox" name="is_heavy" value="1" @checked(old('is_heavy'))> Heavy feeder</label></div>
    <div class="md:col-span-2"><button class="rounded-lg bg-brand px-6 py-3 font-semibold text-white">Add crop</button></div>
  </form>
</x-card>
<form method="GET" class="mb-4 flex flex-wrap gap-3">
  <input name="q" value="{{ request('q') }}" class="input min-w-52 flex-1" placeholder="Search crop or family">
  <select name="family" class="input"><option value="">All families</option>@foreach($families as $family)<option value="{{ $family }}" @selected(request('family')===$family)>{{ $family }}</option>@endforeach</select>
  <select name="sort" class="input"><option value="">Oldest added</option><option value="name" @selected(request('sort')==='name')>Name A–Z</option></select>
  <button class="rounded-lg border px-4 py-2">Filter</button>
</form>
<x-table :heads="['Crop','Family','Role','Details','Actions']">
  @forelse($crops as $c)
  <tr><td class="font-medium">{{ $c->icon }} {{ $c->name }}</td><td>{{ $c->family }}</td><td>{{ $c->role }}</td>
  <td><a class="text-indigo-600 hover:underline" href="{{ route('admin.crops.show',$c) }}">View details</a></td>
  <td class="flex flex-wrap gap-3"><a class="text-indigo-600 hover:underline" href="{{ route('admin.crops.edit',$c) }}">Edit</a>
  <form method="POST" action="{{ route('admin.crops.destroy',$c) }}" onsubmit="return confirm('Delete this crop from the dictionary?')">@csrf @method('DELETE')<button class="text-red-600 hover:underline">Delete</button></form></td></tr>
  @empty<tr><td colspan="5" class="text-center text-gray-500">No matching crops.</td></tr>@endforelse
</x-table>
<div class="mt-4">{{ $crops->links() }}</div>
@endsection
