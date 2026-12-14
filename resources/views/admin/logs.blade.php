@extends('layouts.app')
@section('title','Audit Logs')
@section('content')
@php $qs = request()->only('q', 'status'); @endphp
<x-page-header eyebrow="Governance" title="Audit Logs" sub="A permanent record of important actions in the system.">
  <x-btn outline :href="route('admin.logs.export', array_filter($qs))"><x-glyph name="download" class="h-4 w-4"/>Export CSV</x-btn>
</x-page-header>
<x-card pad="p-4" class="mb-4">
  <form method="GET" action="{{ route('admin.logs') }}" class="grid gap-3 md:grid-cols-[1fr_auto_auto]">
    <div class="flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-3">
      <x-glyph name="search" class="h-4 w-4 text-gray-400"/>
      <input name="q" value="{{ request('q') }}" placeholder="Search events or people" class="w-full py-2.5 text-sm outline-none">
    </div>
    <select name="status" class="input md:w-40" onchange="this.form.submit()">
      <option value="">All statuses</option>
      @foreach(['Success', 'Review'] as $s)<option @selected(request('status') === $s)>{{ $s }}</option>@endforeach
    </select>
    <div class="flex gap-2"><x-btn>Search</x-btn><x-btn outline :href="route('admin.logs')">Reset</x-btn></div>
  </form>
</x-card>
<x-table :heads="['Timestamp', 'Event', 'Actor', 'Status']">
  @forelse($logs as $l)
    <tr><td class="whitespace-nowrap">{{ $l->when }}</td><td>{{ $l->event }}</td><td>{{ $l->actor }}</td><td><x-badge :tone="$l->status === 'Success' ? 'green' : 'amber'">{{ $l->status }}</x-badge></td></tr>
  @empty
    <tr><td colspan="4" class="text-center text-gray-500">No events found.</td></tr>
  @endforelse
</x-table>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection
