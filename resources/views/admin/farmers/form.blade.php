@extends('layouts.app')
@section('title', $farmer->exists ? 'Edit Farmer' : 'Add Farmer')
@section('content')
@php $editing = $farmer->exists; @endphp
<a href="{{ $editing ? route('admin.farmers.show', $farmer) : route('admin.farmers') }}" class="mb-4 inline-flex items-center gap-1 text-sm text-gray-500 hover:text-brand"><x-glyph name="arrow-left" class="h-4 w-4"/>Back</a>
<x-page-header :eyebrow="$editing ? 'Edit farmer' : 'New farmer'" :title="$editing ? $farmer->name : 'Add a farmer'" :sub="$editing ? 'Update contact details and account status.' : 'A temporary password is generated after you save.'"/>
<x-card class="max-w-3xl">
  <form method="POST" action="{{ $editing ? route('admin.farmers.update', $farmer) : route('admin.farmers.store') }}" class="grid gap-5 md:grid-cols-2">
    @csrf
    @if($editing) @method('PUT') @endif
    <div><label class="label">Full name</label><input name="name" value="{{ old('name', $farmer->name) }}" class="input" required>@error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
    <div><label class="label">Email address</label><input type="email" name="email" value="{{ old('email', $farmer->email) }}" class="input" required>@error('email')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
    <div><label class="label">Mobile number</label><input name="phone" value="{{ old('phone', $farmer->phone) }}" placeholder="+63 9XX XXX XXXX" class="input" required>@error('phone')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
    <div>
      <label class="label">Community / barangay</label>
      <input name="community" list="communities" value="{{ old('community', $farmer->community) }}" class="input" required>
      <datalist id="communities">@foreach($communities as $c)<option value="{{ $c }}">@endforeach</datalist>
      @error('community')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </div>
    <div class="md:col-span-2"><label class="label">Address</label><input name="address" value="{{ old('address', $farmer->address) }}" class="input">@error('address')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
    <div>
      <label class="label">Account status</label>
      <select name="status" class="input">@foreach(\App\Models\User::STATUSES as $k => $l)<option value="{{ $k }}" @selected(old('status', $farmer->status) === $k)>{{ $l }}</option>@endforeach</select>
    </div>
    <div class="flex items-end justify-end gap-2 md:col-span-2">
      <x-btn outline :href="$editing ? route('admin.farmers.show', $farmer) : route('admin.farmers')">Cancel</x-btn>
      <x-btn><x-glyph name="check" class="h-4 w-4"/>{{ $editing ? 'Save changes' : 'Add farmer' }}</x-btn>
    </div>
  </form>
</x-card>
@endsection
