<!DOCTYPE html>
<html lang="en">
@include('partials.head', ['title' => 'Choose a new password · CropWise DSS'])
<body class="min-h-screen bg-brand-bg font-sans text-brand-ink">
<div class="mx-auto max-w-lg px-6 py-16"><div class="rounded-2xl bg-white p-8 shadow-sm">
<h1 class="text-2xl font-bold">Choose a new password</h1>
@if($errors->any())<div class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif
<form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">@csrf
<input type="hidden" name="token" value="{{ $token }}">
<label class="label">Email address</label><input class="input" type="email" name="email" value="{{ old('email', $email) }}" required>
<label class="label">New password</label><input class="input" type="password" name="password" required autocomplete="new-password">
<label class="label">Confirm new password</label><input class="input" type="password" name="password_confirmation" required autocomplete="new-password">
<button class="w-full rounded-lg bg-brand px-4 py-3 font-semibold text-white">Reset password</button></form>
</div></div></body></html>
