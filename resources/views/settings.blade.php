@extends('layouts.app')
@section('title','Settings')
@section('content')
<x-page-header eyebrow="Preferences" title="Settings" sub="Manage your profile and keep your account secure."/>
<div class="grid max-w-5xl gap-6 lg:grid-cols-2">
  <x-card>
    <h2 class="text-lg font-bold">Account profile</h2>
    <form method="POST" action="{{ route('settings.profile') }}" class="mt-4 space-y-4">
      @csrf @method('PUT')
      <div><label class="label">Email (sign-in)</label><input value="{{ $user->email }}" disabled class="input bg-gray-50 text-gray-500"></div>
      <div><label class="label">Portal role</label><input value="{{ str($user->role)->replace('_', ' ')->title() }}" disabled class="input bg-gray-50 text-gray-500"></div>
      @foreach([['name','Full name'],['phone','Mobile number'],['community','Community / barangay'],['address','Address']] as [$n,$l])
        <div><label class="label">{{ $l }}</label><input name="{{ $n }}" value="{{ old($n, $user->$n) }}" class="input">@error($n)<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
      @endforeach
      <x-btn>Save profile</x-btn>
    </form>
  </x-card>
  <div class="space-y-6">
    <x-card>
      <h2 class="text-lg font-bold">Change password</h2>
      <form method="POST" action="{{ route('settings.password') }}" class="mt-4 space-y-4">
        @csrf @method('PUT')
        <div><label class="label">Current password</label><input type="password" name="current_password" class="input">@error('current_password')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
        <div><label class="label">New password (at least 10 characters, including letters and numbers)</label><input type="password" name="password" class="input">@error('password')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
        <div><label class="label">Confirm new password</label><input type="password" name="password_confirmation" class="input"></div>
        <x-btn>Update password</x-btn>
      </form>
    </x-card>
    <x-card>
      <h2 class="text-lg font-bold">Session</h2>
      <p class="mt-1 text-sm text-gray-500">Last sign-in: {{ $user->last_login_at?->format('M j, Y · g:i A') ?? '—' }}</p>
      <form method="POST" action="{{ route('logout') }}" class="mt-4">@csrf
        <button class="inline-flex items-center gap-2 rounded-lg border border-red-500 px-4 py-2 text-sm text-red-600 hover:bg-red-50"><x-glyph name="logout" class="h-4 w-4"/>Sign out</button>
      </form>
    </x-card>
  </div>
</div>
@endsection
