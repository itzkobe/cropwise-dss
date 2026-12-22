@extends('layouts.app')
@section('title','Rotation Optimizer')
@section('content')
@php $peso = fn ($v) => $v === null ? null : '₱' . number_format($v); @endphp
<x-page-header title="Rotation Optimizer" sub="Try a what-if plan. For your own plots, open the dashboard: it uses your soil tests."/>

<x-card class="print:hidden">
  <form method="GET" action="{{ route('farmer.optimizer') }}" class="grid gap-4 md:grid-cols-3">
    <div>
      <label class="label">Farm area (hectares)</label>
      <input name="area" value="{{ $form['area'] }}" class="input">
      @error('area')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
      <label class="label">Previous crop</label>
      <select name="previous" class="input">
        @foreach($crops as $c)<option @selected($form['previous'] === $c->name)>{{ $c->name }}</option>@endforeach
      </select>
      @error('previous')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </div>
    <div>
      <label class="label">Assumed soil condition</label>
      <select name="soil" class="input">
        @foreach(['Moderate', 'Good', 'Depleted'] as $o)<option @selected($form['soil'] === $o)>{{ $o }}</option>@endforeach
      </select>
    </div>
    <div><x-btn><x-glyph name="sparkles" class="h-4 w-4"/>Generate four-season plan</x-btn></div>
  </form>
</x-card>

<x-card class="mt-6">
  <h2 class="mb-4 font-semibold">Recommended planting timeline</h2>
  <div class="grid gap-4 md:grid-cols-2">
    @foreach($seasons as $i => $s)
      <div class="rounded-xl border border-gray-200 p-4">
        <div class="flex items-start justify-between gap-2">
          <p class="font-semibold"><span class="mr-2 rounded bg-brand-soft px-1.5 text-xs text-brand">{{ $i + 1 }}</span>{{ $s['icon'] }} Season {{ $i + 1 }} · {{ $s['name'] }}</p>
          <x-badge>{{ $s['tag'] }}</x-badge>
        </div>
        <p class="mt-1 text-xs text-gray-500">{{ $s['note'] }}</p>
        <p class="mt-2 text-xs text-gray-500">Family: {{ $s['family'] }}
          · Seed: @if($s['seed_total'] !== null){{ number_format($s['seed_total'], 2) }} {{ $s['seed_unit'] }}@else not entered @endif
          @if($s['cycle_days']) · {{ $s['cycle_days'] }} days @endif</p>
        <p class="mt-2 text-sm font-semibold">
          @if($s['profit_total'] !== null)Estimated profit: {{ $peso($s['profit_total']) }}
          @elseif($s['revenue_total'] !== null)Revenue: {{ $peso($s['revenue_total']) }} <span class="text-xs font-normal text-gray-500">(profit needs a soil test and costs)</span>
          @else Profit: not enough data @endif
        </p>
        @if($s['why'])<p class="mt-2 text-xs text-emerald-700">Why: {{ $s['why'] }}</p>@endif
      </div>
    @endforeach
  </div>

  <div class="mt-4 grid gap-4 md:grid-cols-3">
    <div class="rounded-lg bg-brand-bg p-4"><p class="text-sm text-gray-500">Estimated profit, 4 seasons</p><p class="mt-1 text-2xl font-bold">{{ $peso($summary['profit_total']) ?? 'Not enough data' }}</p></div>
    <div class="rounded-lg bg-brand-bg p-4"><p class="text-sm text-gray-500">Fertilizer difference vs same crop</p><p class="mt-1 text-2xl font-bold">{{ $peso($compare['difference']) ?? 'Needs a soil test' }}</p></div>
    <div class="rounded-lg bg-brand-bg p-4"><p class="text-sm text-gray-500">Planning note</p><p class="mt-1 text-lg font-semibold">Validate local conditions</p></div>
  </div>
  @if($summary['missing'])
    <p class="mt-3 text-xs text-gray-500">Not shown because these are not entered yet: {{ implode(', ', $summary['missing']) }}. Add soil tests on your plots for fertilizer costs.</p>
  @endif
  <x-btn outline type="button" class="mt-5 print:hidden" onclick="window.print()"><x-glyph name="printer" class="h-4 w-4"/>Print plan</x-btn>
</x-card>
@endsection
