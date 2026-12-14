@extends('layouts.app')
@section('title','Farmer Profile')
@section('content')
<a href="{{ route('admin.farmers') }}" class="mb-4 inline-flex items-center gap-1 text-sm text-gray-500 hover:text-brand print:hidden"><x-glyph name="arrow-left" class="h-4 w-4"/>Back to registry</a>

@if(session('temp_password'))
  <div class="mb-5 rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 print:hidden">
    <b>Temporary password:</b> <code class="rounded bg-white px-2 py-1 font-mono">{{ session('temp_password') }}</code>
    <span class="ml-2">Share it with the farmer. It is shown only once.</span>
  </div>
@endif

<x-card class="mb-6">
  <div class="flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-4">
      <span class="grid h-16 w-16 place-items-center rounded-full bg-brand text-2xl font-bold text-white">{{ $farmer->initial }}</span>
      <div>
        <h1 class="text-2xl font-bold">{{ $farmer->name }}</h1>
        <p class="text-sm text-gray-500">{{ $farmer->community }} · Registered {{ $farmer->created_at->format('M j, Y') }}</p>
        <div class="mt-2"><x-badge :tone="$farmer->status_tone">{{ $farmer->status_label }}</x-badge></div>
      </div>
    </div>
    <div class="flex flex-wrap gap-2 print:hidden">
      @foreach(['active' => ['Approve', 'bg-brand text-white hover:bg-brand-dark'], 'review' => ['Flag for review', 'border border-amber-400 text-amber-700 hover:bg-amber-50'], 'suspended' => ['Suspend', 'border border-red-400 text-red-600 hover:bg-red-50']] as $st => [$lbl, $cls])
        @if($farmer->status !== $st)
          <form method="POST" action="{{ route('admin.farmers.status', $farmer) }}">@csrf @method('PATCH')
            <input type="hidden" name="status" value="{{ $st }}">
            <button class="rounded-lg px-4 py-2.5 text-sm font-medium {{ $cls }}">{{ $st === 'active' && $farmer->status === 'suspended' ? 'Reactivate' : $lbl }}</button>
          </form>
        @endif
      @endforeach
      <x-btn outline :href="route('admin.farmers.edit', $farmer)"><x-glyph name="pencil" class="h-4 w-4"/>Edit</x-btn>
      <x-btn outline type="button" onclick="window.print()"><x-glyph name="printer" class="h-4 w-4"/>Print</x-btn>
      <form method="POST" action="{{ route('admin.farmers.destroy', $farmer) }}" onsubmit="return confirm('Delete this farmer and all their plots? This cannot be undone.')">@csrf @method('DELETE')
        <button class="inline-flex items-center gap-2 rounded-lg border border-red-400 px-4 py-2.5 text-sm font-medium text-red-600 hover:bg-red-50"><x-glyph name="trash" class="h-4 w-4"/>Delete</button>
      </form>
    </div>
  </div>
</x-card>

<div class="grid gap-6 lg:grid-cols-3">
  <div class="space-y-6">
    <x-card pad="p-5">
      <h2 class="mb-3 font-bold">Contact details</h2>
      <dl class="space-y-3 text-sm">
        @foreach([['Email', $farmer->email], ['Mobile', $farmer->phone ?: '—'], ['Community', $farmer->community ?: '—'], ['Address', $farmer->address ?: '—'], ['Last sign-in', $farmer->last_login_at?->format('M j, Y · g:i A') ?? 'Never']] as [$k, $v])
          <div><dt class="text-xs text-gray-500">{{ $k }}</dt><dd class="font-medium">{{ $v }}</dd></div>
        @endforeach
      </dl>
    </x-card>
    <x-card pad="p-5">
      <div class="mb-3 flex items-center justify-between"><h2 class="font-bold">Government ID</h2><x-badge :tone="$farmer->id_status_tone">{{ $farmer->id_status_label }}</x-badge></div>
      @if($farmer->government_id_path)
        <dl class="space-y-3 text-sm">
          <div><dt class="text-xs text-gray-500">ID type</dt><dd class="font-medium">{{ \App\Models\User::ID_TYPES[$farmer->government_id_type] ?? $farmer->government_id_type ?? '—' }}</dd></div>
          @if($farmer->government_id_reviewed_at)<div><dt class="text-xs text-gray-500">Reviewed</dt><dd class="font-medium">{{ $farmer->government_id_reviewed_at->format('M j, Y · g:i A') }}</dd></div>@endif
          @if($farmer->government_id_status === 'rejected' && $farmer->government_id_rejection_reason)<div><dt class="text-xs text-gray-500">Rejection reason</dt><dd class="font-medium text-red-700">{{ $farmer->government_id_rejection_reason }}</dd></div>@endif
        </dl>
        <div class="mt-4 space-y-3 print:hidden">
          <x-btn outline class="w-full" :href="route('admin.farmers.id', $farmer)" target="_blank" rel="noopener">View ID document</x-btn>
          <form method="POST" action="{{ route('admin.farmers.id.review', $farmer) }}">@csrf @method('PATCH')
            <input type="hidden" name="decision" value="verified">
            <button class="w-full rounded-lg bg-brand px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-dark">{{ $farmer->government_id_status === 'verified' ? 'Re-confirm as verified' : 'Mark ID as verified' }}</button>
          </form>
          <form method="POST" action="{{ route('admin.farmers.id.review', $farmer) }}" class="space-y-2">@csrf @method('PATCH')
            <input type="hidden" name="decision" value="rejected">
            <input name="reason" maxlength="300" placeholder="Reason if rejecting (e.g. blurry, expired)" class="input">
            <button class="w-full rounded-lg border border-red-400 px-4 py-2.5 text-sm font-medium text-red-600 hover:bg-red-50">Reject ID</button>
          </form>
        </div>
      @else
        <p class="text-sm text-gray-500">No ID on file. This account was added by staff or registered before ID verification was required.</p>
      @endif
    </x-card>
    <x-card pad="p-5">
      <h2 class="mb-3 font-bold">Farm summary</h2>
      <div class="grid grid-cols-2 gap-4 text-sm">
        <div><p class="text-xs text-gray-500">Plots</p><p class="text-2xl font-bold">{{ $farmer->plots->count() }}</p></div>
        <div><p class="text-xs text-gray-500">Total area</p><p class="text-2xl font-bold">{{ number_format($farmer->plots->sum('area'), 1) }} ha</p></div>
      </div>
      <div class="mt-4">
        <div class="mb-1 flex justify-between text-sm"><span class="text-gray-500">Soil health score</span><b>{{ $index }} / 100</b></div>
        <x-bar :value="$index"/>
      </div>
    </x-card>
  </div>

  <div class="space-y-6 lg:col-span-2">
    <div>
      <h2 class="mb-3 font-bold">Registered plots</h2>
      <x-table :heads="['Plot', 'Area', 'Soil condition', 'Previous crop']">
        @forelse($farmer->plots as $p)
          <tr><td class="font-medium">{{ $p->name }}</td><td>{{ number_format($p->area, 2) }} ha</td><td><x-badge :tone="$p->soil === 'Good' ? 'green' : ($p->soil === 'Depleted' ? 'red' : 'amber')">{{ $p->soil }}</x-badge></td><td>{{ $p->previous_crop ?: '—' }}</td></tr>
        @empty
          <tr><td colspan="4" class="text-center text-gray-500">No plots registered yet.</td></tr>
        @endforelse
      </x-table>
    </div>
    <x-card pad="p-5">
      <h2 class="mb-3 font-bold">Recent activity</h2>
      <ul class="divide-y divide-gray-100 text-sm">
        @forelse($activity as $l)
          <li class="flex items-center justify-between py-3"><span>{{ $l->event }}</span><span class="text-xs text-gray-500">{{ $l->when }}</span></li>
        @empty
          <li class="py-3 text-gray-500">No activity recorded yet.</li>
        @endforelse
      </ul>
    </x-card>
  </div>
</div>
@endsection
