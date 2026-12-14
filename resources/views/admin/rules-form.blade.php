@extends('layouts.app')
@section('title','Edit Engine Rule')
@section('content')
<x-page-header eyebrow="Optimizer configuration" title="Edit engine rule" sub="Update the rule key, explanation, and activation state."/>
<x-card><form method="POST" action="{{ route('admin.rules.update',$rule) }}" class="space-y-4">@csrf @method('PUT')
<div><label class="label">Unique slug</label><input class="input" name="slug" value="{{ old('slug',$rule->slug) }}" required>@error('slug')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
<div><label class="label">Rule title</label><input class="input" name="title" value="{{ old('title',$rule->title) }}" required>@error('title')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
<div><label class="label">Description</label><textarea class="input" name="description" required>{{ old('description',$rule->description) }}</textarea>@error('description')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
<label class="flex items-center gap-2"><input type="checkbox" name="enabled" value="1" @checked(old('enabled',$rule->enabled))> Enabled</label>
<div class="flex justify-end gap-3"><a href="{{ route('admin.rules') }}" class="rounded-lg border px-4 py-2">Cancel</a><button class="rounded-lg bg-brand px-5 py-2 text-white">Save rule</button></div>
</form></x-card>
@endsection
