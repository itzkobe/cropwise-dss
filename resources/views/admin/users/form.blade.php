@extends('layouts.app')
@section('title',$managedUser->exists?'Edit User Account':'Create User Account')
@section('content')
<x-page-header eyebrow="Access control" title="{{ $managedUser->exists?'Edit account':'Create account' }}" sub="Configure account identity, activation status, and permissions."/>
<x-card><form method="POST" action="{{ $managedUser->exists?route('admin.users.update',$managedUser):route('admin.users.store') }}" class="grid gap-4 md:grid-cols-2">@csrf @if($managedUser->exists)@method('PUT')@endif
<div><label class="label">Full name</label><input class="input" name="name" value="{{ old('name',$managedUser->name) }}" required>@error('name')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
<div><label class="label">Email</label><input class="input" type="email" name="email" value="{{ old('email',$managedUser->email) }}" required>@error('email')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
<div><label class="label">Role</label><select class="input" name="role">@foreach(auth()->user()->role==='super_admin'?['admin'=>'Administrator','staff'=>'Staff','super_admin'=>'Super Administrator']:['staff'=>'Staff'] as $k=>$v)<option value="{{ $k }}" @selected(old('role',$managedUser->role)===$k)>{{ $v }}</option>@endforeach</select></div>
<div><label class="label">Account status</label><select class="input" name="status"><option value="active" @selected(old('status',$managedUser->status)==='active')>Active</option><option value="suspended" @selected(old('status',$managedUser->status)==='suspended')>Deactivated</option></select></div>
<div class="md:col-span-2"><p class="mb-2 font-semibold">Module permissions</p><p class="mb-3 text-xs text-gray-500">Super Administrators always have full access. Other accounts can access only selected modules.</p><div class="grid gap-3 sm:grid-cols-2">@foreach($modules as $m)<label class="flex items-center gap-2 rounded-lg border p-3"><input type="checkbox" name="module_access[]" value="{{ $m }}" @checked(in_array($m,old('module_access',$managedUser->module_access??[]),true))>{{ str($m)->title() }}</label>@endforeach</div>@error('module_access.*')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
<div><label class="label">{{ $managedUser->exists?'New password (leave blank to keep current)':'Temporary password' }}</label><input class="input" type="password" name="password" {{ $managedUser->exists?'':'required' }} autocomplete="new-password">@error('password')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
<div><label class="label">Confirm password</label><input class="input" type="password" name="password_confirmation" {{ $managedUser->exists?'':'required' }} autocomplete="new-password"></div>
<div class="flex justify-end gap-3 md:col-span-2"><a href="{{ route('admin.users') }}" class="rounded-lg border px-4 py-2">Cancel</a><button class="rounded-lg bg-brand px-5 py-2 text-white">Save account</button></div>
</form></x-card>
@endsection
