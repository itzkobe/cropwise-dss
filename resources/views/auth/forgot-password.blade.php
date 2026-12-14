<!DOCTYPE html>
<html lang="en">
@include('partials.head', ['title' => 'Reset password · CropWise DSS'])
<body class="min-h-screen bg-brand-bg font-sans text-brand-ink">
<div class="mx-auto max-w-lg px-6 py-16"><div class="rounded-2xl bg-white p-8 shadow-sm">
<h1 class="text-2xl font-bold">Forgot your password?</h1>
<p class="mt-2 text-sm text-gray-500">Enter your account email and we will send a password reset link if the account exists.</p>
@if(session('status'))<p class="mt-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('status') }}</p>@endif
@error('email')<p class="mt-4 text-sm text-red-600">{{ $message }}</p>@enderror
<form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">@csrf
<label class="label">Email address</label><input class="input" type="email" name="email" value="{{ old('email') }}" required>
<button class="w-full rounded-lg bg-brand px-4 py-3 font-semibold text-white">Send reset link</button></form>
<a class="mt-5 inline-block text-sm text-indigo-600" href="{{ route('login') }}">Back to sign in</a>
</div></div></body></html>
