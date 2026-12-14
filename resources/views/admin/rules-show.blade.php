@extends('layouts.app')
@section('title','Rule Details')
@section('content')
<a href="{{ route('admin.rules') }}" class="mb-4 inline-block text-sm text-indigo-600">← Back to engine rules</a>
<x-card><div class="flex items-start justify-between gap-3"><div><h1 class="text-2xl font-bold">{{ $rule->title }}</h1><p class="mt-1 text-gray-500">{{ $rule->slug }}</p></div><a href="{{ route('admin.rules.edit',$rule) }}" class="rounded-lg bg-brand px-4 py-2 text-white">Edit rule</a></div>
<p class="mt-5">{{ $rule->description }}</p><p class="mt-4 text-sm">Status: <b>{{ $rule->enabled?'Enabled':'Disabled' }}</b></p></x-card>
@endsection
