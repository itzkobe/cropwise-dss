@extends('layouts.app')
@section('title','Farmer Registry')
@section('content')
<div x-data="{ q: '' }">
  <x-page-header eyebrow="People & access" title="Farmer Registry" sub="Sample registry overview for the municipal office.">
    <div class="flex w-64 items-center gap-2 rounded-lg border border-gray-200 bg-white px-3">
      <x-glyph name="search" class="h-4 w-4 text-gray-400"/>
      <input x-model="q" type="search" placeholder="Search farmers" class="w-full py-2.5 text-sm outline-none">
    </div>
  </x-page-header>
  <x-table :heads="['Farmer', 'Community', 'Farm area', 'Status']">
    @foreach($farmers as [$name, $community, $area, $status])
      <tr x-show="$el.textContent.toLowerCase().includes(q.toLowerCase())">
        <td class="font-medium">{{ $name }}</td><td>{{ $community }}</td><td>{{ $area }}</td>
        <td><x-badge :tone="$status === 'Active' ? 'green' : 'amber'">{{ $status }}</x-badge></td>
      </tr>
    @endforeach
  </x-table>
</div>
@endsection
