@php
  $user = auth()->user();
  $admin = in_array($user->role, ['admin','super_admin','staff'], true);
  $pending = $admin ? \App\Models\User::farmers()->whereIn('status', ['pending', 'review'])->count() : 0;
  $allowed = $user->role === 'super_admin' ? ['farmers','crops','rules','logs','users'] : ($user->module_access ?? []);
  $nav = $admin ? array_values(array_filter([
    ['admin.dashboard','Dashboard','grid',$user->role === 'super_admin' || count(array_intersect(['farmers','crops','rules','logs'],$allowed)) === 4],
    ['admin.farmers','Farmer Registry','users',in_array('farmers',$allowed,true)],
    ['admin.crops','Crop Dictionary','flower',in_array('crops',$allowed,true)],
    ['admin.rules','Engine Rules','sliders',in_array('rules',$allowed,true)],
    ['admin.logs','Audit Logs','clipboard',in_array('logs',$allowed,true)],
    ['admin.users','User Accounts','users',in_array('users',$allowed,true)],
  ], fn($item) => $item[3])) : [
    ['farmer.dashboard','Dashboard','grid',true], ['farmer.plots','My Farm Plots','map',true],
    ['farmer.optimizer','Rotation Optimizer','network',true], ['farmer.reports','Reports & Costs','chart',true],
  ];
  $link = 'flex w-full items-center gap-3 rounded-lg px-3 py-3 text-[15px] font-semibold ';
  $cap = 'px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-gray-500';
@endphp
<!DOCTYPE html>
<html lang="en">
@include('partials.head', ['title' => trim($__env->yieldContent('title')).' · CropWise DSS'])
<body class="bg-white font-sans text-brand-ink antialiased">
<div class="flex min-h-screen">
  <aside class="sticky top-0 flex h-screen w-72 shrink-0 flex-col border-r border-gray-100 bg-white px-5 py-6 print:hidden">
    <div class="mb-8 flex items-center gap-3 px-2">
      <x-logo class="h-14 w-14"/>
      <div><p class="text-xl font-bold text-brand">CropWise DSS</p><p class="text-sm text-gray-500">Smart Agriculture</p></div>
    </div>
    <p class="{{ $cap }}">Workspace</p>
    <nav class="space-y-1">
      @foreach($nav as [$route,$label,$icon,$visible])
        <a href="{{ route($route) }}" class="{{ $link }}{{ request()->routeIs($route, $route.'.*') ? 'bg-brand-soft text-brand' : 'text-brand-ink/80 hover:bg-brand-bg' }}">
          <x-glyph :name="$icon" class="h-6 w-6"/>{{ $label }}
          @if($route === 'admin.farmers' && $pending)<span class="ml-auto rounded-full bg-red-500 px-2 py-0.5 text-[11px] font-bold text-white">{{ $pending }}</span>@endif
        </a>
      @endforeach
    </nav>
    <div class="mt-auto space-y-1">
      <p class="{{ $cap }}">Account</p>
      <a href="{{ route('settings') }}" class="{{ $link }}{{ request()->routeIs('settings') ? 'bg-brand-soft text-brand' : 'text-brand-ink/80 hover:bg-brand-bg' }}">
        <x-glyph name="settings" class="h-6 w-6"/>Settings</a>
      <form method="POST" action="{{ route('logout') }}">@csrf
        <button class="{{ $link }}text-brand-ink/80 hover:bg-brand-bg"><x-glyph name="logout" class="h-6 w-6"/>Sign out</button>
      </form>
    </div>
  </aside>
  <div class="flex min-w-0 flex-1 flex-col">
    <header class="flex items-center justify-between px-8 py-5 print:hidden">
      <div><p class="text-lg font-bold">@yield('title')</p><p class="text-xs text-gray-500">Smart Crop Rotation & Soil Health DSS</p></div>
      <div class="flex items-center gap-3 text-right">
        <div><p class="text-xs font-medium">{{ $user->name }}</p><p class="text-xs text-gray-500">{{ str($user->role)->replace('_', ' ')->title() }} account</p></div>
        <a href="{{ route('settings') }}" class="grid h-10 w-10 place-items-center rounded-full bg-brand-soft font-semibold text-brand">{{ $user->initial }}</a>
      </div>
    </header>
    <main class="flex-1 bg-brand-bg p-8">
      @if(session('status'))
        <div x-data="{ open: true }" x-init="setTimeout(() => open = false, 4000)" x-show="open" x-transition class="mb-5 flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 print:hidden">
          <x-glyph name="check-circle" class="h-5 w-5"/>{{ session('status') }}
        </div>
      @endif
      @if($errors->any())
        <div role="alert" class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 print:hidden">
          <p class="font-semibold">Please review the following:</p>
          <ul class="mt-1 list-inside list-disc">@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
        </div>
      @endif
      @yield('content')
    </main>
  </div>
</div>
<script>
  document.addEventListener('submit', function (event) {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !['POST','PUT','PATCH','DELETE'].includes((form.method || 'GET').toUpperCase())) return;
    const button = form.querySelector('button[type="submit"], button:not([type])');
    if (!button || button.dataset.processing === '1') return;
    button.dataset.processing = '1';
    button.disabled = true;
    button.setAttribute('aria-busy', 'true');
    button.dataset.originalLabel = button.textContent;
    button.textContent = 'Processing…';
  }, true);
</script>
</body>
</html>
