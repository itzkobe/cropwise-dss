@extends('layouts.app')
@section('title','Reports & Costs')
@section('content')
@php $peso = fn ($v) => $v === null ? null : '₱' . number_format($v); @endphp
<x-page-header eyebrow="Financial planning" title="Reports & Costs" :sub="'Estimates for your '.number_format($area, 1).' ha, built from your soil tests and local prices.'"/>

<div class="grid gap-4 md:grid-cols-3">
  <x-stat label="Fertilizer if you keep the same crop" :value="$peso($comparison['baseline']) ?? 'Not enough data'" note="Previous crop repeated for 4 seasons"/>
  <x-stat label="Fertilizer with the rotation plan" :value="$peso($comparison['plan']) ?? 'Not enough data'" note="4 seasons, legume credit applied"/>
  <x-stat label="Difference" :value="$peso($comparison['difference']) ?? 'Not enough data'" note="Not a guaranteed saving"/>
</div>

<x-card class="mt-6">
  <h2 class="font-bold">By plot</h2>
  <div class="mt-3 overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="text-left text-xs uppercase text-gray-500"><tr><th class="py-2">Plot</th><th>Soil</th><th>Fertilizer (same crop)</th><th>Fertilizer (plan)</th><th>Profit (plan)</th><th>What is missing</th></tr></thead>
      <tbody class="divide-y">
      @forelse($plans as $pl)
        <tr>
          <td class="py-2 font-medium">{{ $pl['plot']->name }}</td>
          <td>{{ $pl['condition']['condition'] }} <span class="text-xs text-gray-400">({{ $pl['condition']['source'] === 'test' ? 'test' : 'estimate' }})</span></td>
          <td>{{ $peso($pl['compare']['baseline']) ?? '—' }}</td>
          <td>{{ $peso($pl['compare']['plan']) ?? '—' }}</td>
          <td>{{ $peso($pl['summary']['profit_total']) ?? '—' }}</td>
          <td class="text-xs text-gray-500">{{ $pl['condition']['source'] === 'test' ? implode(', ', $pl['summary']['missing']) : 'Soil test' . ($pl['summary']['missing'] ? ', ' . implode(', ', $pl['summary']['missing']) : '') }}</td>
        </tr>
      @empty
        <tr><td colspan="6" class="py-4 text-gray-500">Add a plot to see its costs.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</x-card>

<x-card class="mt-6 space-y-3">
  <h2 class="font-bold">How these numbers are made</h2>
  <p class="text-sm text-gray-700">Fertilizer need = what the crop takes up, adjusted by your soil test rating for N, P and K, with less nitrogen after a legume. Cost = that amount × the current price per kg of nutrient. Profit = expected yield × farm-gate price, minus seed, fertilizer and other costs. A figure shows "not enough data" when something it needs has not been entered, such as a soil test, a price, or a yield.</p>
  <p class="text-sm text-gray-700">Actual needs depend on weather, variety and local extension advice. Confirm with your agricultural technician before buying inputs.</p>
  <x-btn type="button" onclick="window.print()" class="print:hidden"><x-glyph name="printer" class="h-4 w-4"/>Print report</x-btn>
</x-card>
@endsection
