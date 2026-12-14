@extends('layouts.app')
@section('title','Reports & Costs')
@section('content')
<x-page-header eyebrow="Financial planning" title="Reports & Costs" :sub="'Illustrative comparison for '.number_format($area, 1).' ha, for discussion and planning.'"/>
<div class="grid gap-4 md:grid-cols-3">
  <x-stat label="Conventional fertilizer budget" :value="'₱'.number_format($savings['conv'])" note="Example per planning period"/>
  <x-stat label="Rotation-based budget" :value="'₱'.number_format($savings['rot'])" note="Illustrative estimate only"/>
  <x-stat label="Potential difference" :value="'₱'.number_format($savings['diff'])" note="Not a guaranteed saving"/>
</div>
<x-card class="mt-6 space-y-3">
  <h2 class="font-bold">Report interpretation</h2>
  <p class="text-sm text-gray-700">Actual fertilizer needs depend on soil test results, crop variety, weather, nutrient removal, and local extension guidance. Use measured input prices and yields before making farm investments.</p>
  <x-btn type="button" onclick="window.print()" class="print:hidden"><x-glyph name="printer" class="h-4 w-4"/>Print report</x-btn>
</x-card>
<p class="mt-8 text-center text-xs text-gray-400">CropWise DSS · Capstone UI prototype · Sample data for design reference</p>
@endsection
