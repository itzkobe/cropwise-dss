<!DOCTYPE html>
<html lang="en">
@include('partials.head', ['title' => 'Create account · CropWise DSS'])
<body class="font-sans text-brand-ink antialiased">
<div class="grid min-h-screen lg:grid-cols-[1.1fr_1fr]">
  @include('partials.auth-brand')
  <section class="flex items-center justify-center p-8">
    <form method="POST" action="{{ route('register.store') }}" enctype="multipart/form-data" class="w-full max-w-lg space-y-4">
      @csrf
      <div>
        <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700/80">Farmer registration</p>
        <h1 class="mt-3 text-3xl font-bold">Create your account</h1>
        <p class="mt-2 text-gray-500">The municipal office will review and approve your account before you can sign in.</p>
      </div>
      @foreach([['name','Full name','text','Juan Dela Cruz'],['email','Email address','email','you@example.com'],['phone','Mobile number','text','+63 9XX XXX XXXX']] as [$n,$l,$t,$ph])
        <div>
          <label class="label">{{ $l }}</label>
          <input type="{{ $t }}" name="{{ $n }}" value="{{ old($n) }}" placeholder="{{ $ph }}" required class="input py-3">
          @error($n)<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
      @endforeach
      <div>
        <label class="label">Community / barangay</label>
        <input name="community" list="communities" value="{{ old('community') }}" placeholder="e.g. Washington" required class="input py-3">
        <datalist id="communities">@foreach($communities as $c)<option value="{{ $c }}">@endforeach</datalist>
        @error('community')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
      </div>
      <div class="rounded-xl border border-gray-200 bg-brand-bg/60 p-4">
        <p class="text-sm font-semibold">Valid government ID <span class="text-red-600">*</span></p>
        <p class="mt-1 text-xs text-gray-500">Required to verify your identity. Upload a clear photo or scan (JPG, PNG, or PDF, max 5 MB). It is kept private and seen only by municipal staff.</p>
        <div class="mt-3 space-y-3">
          <div>
            <label class="label">ID type</label>
            <select name="government_id_type" required class="input py-3">
              <option value="">Select an ID type</option>
              @foreach(\App\Models\User::ID_TYPES as $k => $v)<option value="{{ $k }}" @selected(old('government_id_type') === $k)>{{ $v }}</option>@endforeach
            </select>
            @error('government_id_type')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
          </div>
          <div>
            <label class="label">Upload ID</label>
            <input type="file" name="government_id" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" required class="input py-2.5 file:mr-3 file:rounded-md file:border-0 file:bg-brand-soft file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-brand">
            @error('government_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
          </div>
        </div>
      </div>
      <div class="grid gap-4 sm:grid-cols-2">
        <div>
          <label class="label">Password (at least 10 characters, including letters and numbers)</label>
          <input type="password" name="password" required class="input py-3">
          @error('password')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div><label class="label">Confirm password</label><input type="password" name="password_confirmation" required class="input py-3"></div>
      </div>
      <x-btn class="w-full py-4 text-base">Create account</x-btn>
      <p class="text-center text-sm text-gray-500">Already registered? <a href="{{ route('login') }}" class="font-semibold text-indigo-500">Sign in</a></p>
    </form>
  </section>
</div>
</body>
</html>
