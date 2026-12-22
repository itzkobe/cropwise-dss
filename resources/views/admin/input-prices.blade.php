@extends('layouts.app')
@section('title','Input Prices')
@section('content')
<x-page-header eyebrow="Knowledge base" title="Fertilizer input prices" sub="Price per kilogram of nutrient. These drive every fertilizer cost estimate farmers see."/>
@if(session('status'))<div class="mb-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</div>@endif
<div class="grid gap-4 md:grid-cols-3">
@foreach($prices as $p)
  <x-card>
    <form method="POST" action="{{ route('admin.input-prices.update', $p) }}" class="space-y-3">@csrf @method('PUT')
      <h2 class="font-semibold">{{ $p->label }}</h2>
      <div><label class="label">Price (₱ per kg)</label><input class="input" type="number" step="0.01" min="0" name="price_per_kg" value="{{ old('price_per_kg', $p->price_per_kg) }}">@error('price_per_kg')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
      <div><label class="label">Source</label><input class="input" name="source" maxlength="200" value="{{ old('source', $p->source) }}" placeholder="Supplier list, DA bulletin...">@error('source')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
      <div><label class="label">Price applies from</label><input class="input" type="date" name="effective_on" value="{{ old('effective_on', optional($p->effective_on)->format('Y-m-d')) }}">@error('effective_on')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
      <p class="text-xs text-gray-500">{{ $p->price_per_kg === null ? 'Not set: fertilizer costs cannot be estimated.' : 'Last updated ' . $p->updated_at->format('M j, Y') }}</p>
      <button class="rounded-lg bg-brand px-4 py-2 text-white">Save price</button>
    </form>
  </x-card>
@endforeach
</div>
<p class="mt-4 text-sm text-gray-600">Convert a bag price to a nutrient price: bag price ÷ (kg of fertilizer per bag × nutrient share). For example, a 50 kg bag of urea that is 46% N holds 23 kg of N.</p>
@endsection
