@extends('layouts.app')
@section('title','Municipal Administration')
@section('content')
<x-page-header eyebrow="Municipal overview" :title="'Good '.$greeting.', '.explode(' ', auth()->user()->name)[0]" sub="Here is the latest overview of your crop rotation workspace.">
  <x-btn :href="route('admin.farmers.create')"><x-glyph name="user-plus" class="h-4 w-4"/>Add farmer</x-btn>
</x-page-header>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
  <x-stat label="Registered farmers" :value="$total" :note="'↑ '.$thisMonth.' this month'" icon="users"/>
  <x-stat label="Monitored land" :value="$land.' ha'" :note="'Across '.count($communities).' communities'" icon="map"/>
  <x-stat label="Plans generated" :value="$plans" note="All recorded plans" icon="network"/>
  <x-stat label="Needs review" :value="$needsReview" note="Pending approvals and soil reviews" icon="clipboard-check"/>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
  <x-card pad="p-5" class="lg:col-span-2"><h2 class="font-bold">New farmer registrations</h2><p class="mb-3 text-xs text-gray-500">Farmers who joined in the last 6 months</p><div class="relative h-56"><canvas id="monthChart"></canvas></div></x-card>
  <x-card pad="p-5"><h2 class="font-bold">Farmer accounts</h2><p class="mb-3 text-xs text-gray-500">By account status</p><div class="relative h-56"><canvas id="statusChart"></canvas></div></x-card>
  <x-card pad="p-5" class="lg:col-span-2"><h2 class="font-bold">Farmers per community</h2><p class="mb-3 text-xs text-gray-500">Hover a bar to see the land area</p><div class="relative h-56"><canvas id="communityChart"></canvas></div></x-card>
  <x-card pad="p-5"><h2 class="font-bold">Soil condition of all plots</h2><p class="mb-3 text-xs text-gray-500">Where soil needs the most help</p><div class="relative h-56"><canvas id="soilChart"></canvas></div></x-card>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
  <x-card pad="p-5">
    <div class="mb-3 flex items-center justify-between"><h2 class="font-bold">Needs your review</h2><a href="{{ route('admin.farmers', ['status' => 'pending']) }}" class="text-sm font-medium text-brand hover:underline">See all</a></div>
    @forelse($queue as $f)
      <div class="flex items-center gap-3 border-t border-gray-100 py-3 first:border-0">
        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-brand-soft font-semibold text-brand">{{ $f->initial }}</span>
        <div class="min-w-0 flex-1"><a href="{{ route('admin.farmers.show', $f) }}" class="block truncate font-semibold hover:underline">{{ $f->name }}</a><p class="truncate text-xs text-gray-500">{{ $f->community }} · {{ $f->email }}</p></div>
        <x-badge :tone="$f->status_tone">{{ $f->status_label }}</x-badge>
        <form method="POST" action="{{ route('admin.farmers.status', $f) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="active"><button class="rounded-md bg-brand px-3 py-1.5 text-xs font-medium text-white hover:bg-brand-dark">Approve</button></form>
      </div>
    @empty
      <p class="py-6 text-center text-sm text-gray-500">🎉 All caught up. Nothing needs review.</p>
    @endforelse
  </x-card>

  <x-card pad="p-5">
    <div class="mb-3 flex items-center justify-between"><h2 class="font-bold">Recent activity</h2><a href="{{ route('admin.logs') }}" class="text-sm font-medium text-brand hover:underline">View audit log</a></div>
    <ul class="divide-y divide-gray-100 text-sm">
      @foreach($recent as $l)
        <li class="flex items-center justify-between gap-3 py-3"><div class="min-w-0"><p class="truncate font-medium">{{ $l->event }}</p><p class="text-xs text-gray-500">{{ $l->actor }} · {{ $l->when }}</p></div><x-badge :tone="$l->status === 'Success' ? 'green' : 'amber'">{{ $l->status }}</x-badge></li>
      @endforeach
    </ul>
  </x-card>

  <x-card pad="p-5">
    <div class="mb-4 flex items-center justify-between"><h2 class="font-bold">Regional monitoring</h2><x-badge>Live overview</x-badge></div>
    <div class="space-y-5">
      @foreach($communities as $name => $c)
        <div class="flex items-center gap-3">
          <span class="grid h-10 w-10 place-items-center rounded-xl bg-brand-soft text-brand"><x-glyph name="pin" class="h-5 w-5"/></span>
          @php $pct = $c['farmers'] ? (int) round($c['active'] / $c['farmers'] * 100) : 0; @endphp
          <div class="flex-1 space-y-2"><p class="font-semibold">{{ $name }}</p><p class="-mt-1 text-xs text-gray-500">{{ $c['farmers'] }} farmers · {{ $c['ha'] }} hectares · {{ $pct }}% active</p><x-bar :value="$pct"/></div>
        </div>
      @endforeach
    </div>
  </x-card>

  <x-card pad="p-5">
    <h2 class="mb-4 font-bold">System status</h2>
    <ul class="divide-y divide-gray-100 text-sm">
      @foreach([['Crop dictionary', $species.' species'], ['Rotation engine', $engine ? 'Enabled' : 'All rules off'], ['Audit logging', 'Active'], ['Database', 'Connected']] as [$l, $v])
        <li class="flex items-center justify-between py-3"><span class="flex items-center gap-2 text-gray-500"><x-glyph name="check-circle" class="h-5 w-5 text-brand"/>{{ $l }}</span><span class="font-semibold">{{ $v }}</span></li>
      @endforeach
    </ul>
    <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-xs"><p class="font-semibold">Administrator note</p><p class="mt-1 text-gray-500">Review crop price assumptions and municipal soil data before publishing recommendations.</p></div>
  </x-card>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
  if (window.Chart) {
    const D = @js($charts);
    const green = '#1f6347', blue = '#38bdf8', amber = '#f59e0b', red = '#ef4444';
    const base = { responsive: true, maintainAspectRatio: false };
    const noGrid = { grid: { display: false } };
    const ints = { beginAtZero: true, ticks: { precision: 0 } };
    Chart.defaults.font.family = '"Hanken Grotesk", sans-serif';
    Chart.defaults.color = '#4b5563';

    new Chart(document.getElementById('monthChart'), {
      type: 'line',
      data: { labels: D.months.labels, datasets: [{ data: D.months.values, borderColor: green, backgroundColor: 'rgba(31,99,71,.12)', fill: true, tension: 0.35, pointRadius: 4, pointBackgroundColor: green }] },
      options: Object.assign({}, base, { scales: { x: noGrid, y: ints }, plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => ' ' + c.raw + ' new farmer(s)' } } } })
    });
    new Chart(document.getElementById('statusChart'), {
      type: 'doughnut',
      data: { labels: D.status.labels, datasets: [{ data: D.status.values, backgroundColor: [green, blue, amber, red], borderWidth: 0 }] },
      options: Object.assign({}, base, { cutout: '62%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } } })
    });
    new Chart(document.getElementById('communityChart'), {
      type: 'bar',
      data: { labels: D.community.labels, datasets: [{ data: D.community.values, backgroundColor: green, borderRadius: 8, maxBarThickness: 60 }] },
      options: Object.assign({}, base, { scales: { x: noGrid, y: ints }, plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => ' ' + c.raw + ' farmers', afterLabel: c => ' ' + D.community.ha[c.dataIndex] + ' hectares' } } } })
    });
    new Chart(document.getElementById('soilChart'), {
      type: 'doughnut',
      data: { labels: D.soil.labels, datasets: [{ data: D.soil.values, backgroundColor: [green, amber, red], borderWidth: 0 }] },
      options: Object.assign({}, base, { cutout: '62%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } } })
    });
  }
</script>
@endsection
