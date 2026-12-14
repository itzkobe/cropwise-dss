@extends('layouts.app')
@section('title','Farmer Registry')
@section('content')
@php $qs = request()->only('q', 'status', 'community', 'sort'); @endphp
<x-page-header eyebrow="People & access" title="Farmer Registry" sub="Manage registered farmers, approve new accounts and export records.">
  <div class="flex gap-2">
    <x-btn outline :href="route('admin.farmers.export', array_filter($qs))"><x-glyph name="download" class="h-4 w-4"/>Export CSV</x-btn>
    <x-btn :href="route('admin.farmers.create')"><x-glyph name="user-plus" class="h-4 w-4"/>Add farmer</x-btn>
  </div>
</x-page-header>

@php $chips = ['' => ['All', $total]] + collect(\App\Models\User::STATUSES)->map(fn ($l, $k) => [$l, $counts[$k] ?? 0])->all(); @endphp
<div class="mb-4 flex flex-wrap gap-2">
  @foreach($chips as $key => [$label, $n])
    <a href="{{ route('admin.farmers', array_filter(array_merge($qs, ['status' => $key]))) }}"
       class="rounded-full border px-4 py-1.5 text-sm font-medium {{ request('status', '') === (string) $key ? 'border-brand bg-brand text-white' : 'border-gray-200 bg-white text-gray-600 hover:bg-brand-soft' }}">{{ $label }} <span class="opacity-70">{{ $n }}</span></a>
  @endforeach
</div>

<x-card pad="p-4" class="mb-4">
  <form method="GET" action="{{ route('admin.farmers') }}" class="grid gap-3 md:grid-cols-[1fr_auto_auto_auto]">
    @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
    <div class="flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-3">
      <x-glyph name="search" class="h-4 w-4 text-gray-400"/>
      <input name="q" value="{{ request('q') }}" placeholder="Search name, email, phone or community" class="w-full py-2.5 text-sm outline-none">
    </div>
    <select name="community" class="input md:w-48" onchange="this.form.submit()">
      <option value="">All communities</option>
      @foreach($communities as $c)<option @selected(request('community') === $c)>{{ $c }}</option>@endforeach
    </select>
    <select name="sort" class="input md:w-44" onchange="this.form.submit()">
      @foreach(['name' => 'Name A–Z', 'newest' => 'Newest first', 'area' => 'Largest farm'] as $v => $l)<option value="{{ $v }}" @selected(request('sort', 'name') === $v)>{{ $l }}</option>@endforeach
    </select>
    <div class="flex gap-2"><x-btn>Search</x-btn><x-btn outline :href="route('admin.farmers')">Reset</x-btn></div>
  </form>
</x-card>

<x-table :heads="['Farmer', 'Contact', 'Community', 'Farm', 'Status', 'Registered', 'Action']">
  @forelse($farmers as $f)
    <tr>
      <td>
        <a href="{{ route('admin.farmers.show', $f) }}" class="flex items-center gap-3">
          <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand-soft font-semibold text-brand">{{ $f->initial }}</span>
          <span><span class="block font-semibold hover:underline">{{ $f->name }}</span><span class="block text-xs text-gray-500">{{ $f->email }}</span></span>
        </a>
      </td>
      <td class="whitespace-nowrap">{{ $f->phone }}</td>
      <td>{{ $f->community }}</td>
      <td class="whitespace-nowrap">{{ number_format((float) $f->plots_sum_area, 1) }} ha<span class="block text-xs text-gray-500">{{ $f->plots_count }} plot(s)</span></td>
      <td><x-badge :tone="$f->status_tone">{{ $f->status_label }}</x-badge></td>
      <td class="whitespace-nowrap text-gray-500">{{ $f->created_at->format('M j, Y') }}</td>
      <td class="whitespace-nowrap">
        @if(in_array($f->status, ['pending', 'review']))
          <form method="POST" action="{{ route('admin.farmers.status', $f) }}" class="inline">@csrf @method('PATCH')<input type="hidden" name="status" value="active"><button class="rounded-md bg-brand px-3 py-1 text-xs font-medium text-white hover:bg-brand-dark">Approve</button></form>
        @endif
        <a href="{{ route('admin.farmers.show', $f) }}" class="ml-2 text-sm font-medium text-brand hover:underline">View</a>
      </td>
    </tr>
  @empty
    <tr><td colspan="7" class="text-center text-gray-500">No farmers match your search.</td></tr>
  @endforelse
</x-table>
<div class="mt-4">{{ $farmers->links() }}</div>
@endsection
