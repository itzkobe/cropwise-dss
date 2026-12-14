@extends('layouts.app')
@section('title','Engine Rules')
@section('content')
<x-page-header eyebrow="Optimizer configuration" title="Engine Rules" sub="Manage the recommendation rules used by the crop rotation optimizer."/>
<x-card class="mb-6"><h2 class="mb-4 font-semibold">Add optimizer rule</h2>
<form method="POST" action="{{ route('admin.rules.store') }}" class="grid gap-3 md:grid-cols-3">@csrf
<div><label class="label">Unique slug</label><input class="input" name="slug" value="{{ old('slug') }}" placeholder="e.g. water" required>@error('slug')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
<div><label class="label">Rule title</label><input class="input" name="title" value="{{ old('title') }}" required>@error('title')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
<div class="md:col-span-3"><label class="label">Description</label><textarea class="input" name="description" required>{{ old('description') }}</textarea>@error('description')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
<label class="flex items-center gap-2"><input type="checkbox" name="enabled" value="1" checked> Enable this rule</label>
<div class="md:col-span-3"><button class="rounded-lg bg-brand px-5 py-2 text-white">Add rule</button></div>
</form></x-card>
<x-card>
  <h2 class="mb-3 font-semibold">Rule activation</h2>
  <ul class="divide-y divide-gray-200">
    @foreach($rules as $r)
      <li class="flex flex-wrap items-center justify-between gap-3 py-5">
        <div class="min-w-0 flex-1"><p class="font-semibold">{{ $r->title }}</p><p class="text-xs text-gray-500">{{ $r->description }}</p><p class="mt-1 text-xs text-gray-400">Key: {{ $r->slug }}</p></div>
        <form method="POST" action="{{ route('admin.rules.toggle',$r) }}">@csrf @method('PATCH')
          <button class="rounded-full px-3 py-1 text-xs font-semibold {{ $r->enabled?'bg-emerald-100 text-emerald-700':'bg-gray-100 text-gray-600' }}">{{ $r->enabled?'Enabled · Turn off':'Disabled · Turn on' }}</button>
        </form>
        <div class="flex gap-3 text-sm"><a class="text-indigo-600" href="{{ route('admin.rules.show',$r) }}">View</a><a class="text-indigo-600" href="{{ route('admin.rules.edit',$r) }}">Edit</a>
        <form method="POST" action="{{ route('admin.rules.destroy',$r) }}" onsubmit="return confirm('Delete this optimizer rule?')">@csrf @method('DELETE')<button class="text-red-600">Delete</button></form></div>
      </li>
    @endforeach
  </ul>
</x-card>
@endsection
