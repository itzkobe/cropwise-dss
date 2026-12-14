<!DOCTYPE html>
<html lang="en">
@include('partials.head', ['title' => 'Sign in · CropWise DSS'])
<body class="font-sans text-brand-ink antialiased"
      x-data="{ portal: @js(old('portal', 'farmer')), email: @js(old('email', '')), show: false,
                pick(p) { if (this.email === 'farmer@example.com' || this.email === 'admin@example.com') this.email = p + '@example.com'; this.portal = p; } }">
<div class="grid min-h-screen lg:grid-cols-[1.1fr_1fr]">
  @include('partials.auth-brand')
  <section class="flex items-center justify-center p-8">
    <form method="POST" action="{{ route('login.attempt') }}" class="w-full max-w-lg space-y-5">
      @csrf
      <input type="hidden" name="portal" :value="portal">
      <div>
        <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700/80">Welcome to CropWise</p>
        <h1 class="mt-3 text-3xl font-bold">Sign in to your account</h1>
        <p class="mt-2 text-gray-500">Choose your portal to continue to your workspace.</p>
      </div>
      @if(session('status'))<div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>@endif
      @error('email')<div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>@enderror
      <div class="grid grid-cols-2 gap-1 rounded-xl bg-brand-bg p-1.5 text-sm font-semibold">
        <button type="button" @click="pick('farmer')" :class="portal === 'farmer' ? 'bg-white text-brand-ink shadow-sm' : 'text-gray-500'" class="rounded-lg py-3">Farmer</button>
        <button type="button" @click="pick('admin')" :class="portal === 'admin' ? 'bg-white text-brand-ink shadow-sm' : 'text-gray-500'" class="rounded-lg py-3">Admin</button>
      </div>
      <div>
        <label class="label">Email address</label>
        <div class="flex overflow-hidden rounded-lg border border-gray-200">
          <span class="grid w-12 place-items-center border-r border-gray-200 text-gray-500"><x-glyph name="mail" class="h-5 w-5"/></span>
          <input type="email" name="email" x-model="email" required class="w-full px-3 py-4 text-sm outline-none">
        </div>
      </div>
      <div>
        <div class="flex justify-between"><label class="label">Password</label><a href="{{ route('password.request') }}" class="text-xs text-indigo-500">Forgot password?</a></div>
        <div class="flex overflow-hidden rounded-lg border border-gray-200">
          <span class="grid w-12 place-items-center border-r border-gray-200 text-gray-500"><x-glyph name="lock" class="h-5 w-5"/></span>
          <input :type="show ? 'text' : 'password'" name="password" required class="w-full px-3 py-4 text-sm outline-none">
          <button type="button" @click="show = !show" class="px-4 text-gray-500" aria-label="Show or hide password"><x-glyph name="eye" class="h-5 w-5"/></button>
        </div>
      </div>
      <div class="flex items-center justify-between text-sm text-gray-500">
        <label class="flex items-center gap-2"><input type="checkbox" name="remember" class="rounded border-gray-300">Remember me</label>
        <span x-text="(portal === 'admin' ? 'Admin' : 'Farmer') + ' portal selected'"></span>
      </div>
      <x-btn class="w-full py-4 text-base">Sign in →</x-btn>
      
      <p class="pt-2 text-center text-sm text-gray-500">New to CropWise? <a href="{{ route('register') }}" class="font-semibold text-indigo-500">Create farmer account</a></p>
    </form>
  </section>
</div>
</body>
</html>
