@extends('layouts.app')
@section('title','Settings · buildmy.site')
@section('body')
<div class="app-shell">
 @include('partials.sidebar')
 <main class="main-content">
  <header class="topbar"><div><span class="breadcrumb-muted">Workspace</span><span class="crumb-sep">/</span> Settings</div></header>
  <div class="page-wrap narrow">
   @include('partials.alerts')
   <div class="form-intro"><span class="eyebrow">YOUR ACCOUNT</span><h1>Settings</h1><p>Manage your profile and keep your account secure.</p></div>
   <section class="content-panel form-panel mb-3"><h2 class="form-section-title">Profile details</h2><form method="post" action="{{ route('settings.profile') }}">@csrf @method('PATCH')<div class="mb-3"><label class="form-label">Name</label><input class="form-control" name="name" value="{{ old('name',$user->name) }}" required maxlength="120"></div><div class="mb-4"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="{{ old('email',$user->email) }}" required maxlength="190"></div><button class="btn btn-primary rounded-pill px-4">Save profile</button></form></section>
   <section class="content-panel form-panel"><h2 class="form-section-title">Change password</h2><form method="post" action="{{ route('settings.password') }}">@csrf @method('PATCH')<div class="mb-3"><label class="form-label">Current password</label><input class="form-control" type="password" name="current_password" required autocomplete="current-password"></div><div class="mb-3"><label class="form-label">New password</label><input class="form-control" type="password" name="password" required minlength="8" autocomplete="new-password"></div><div class="mb-4"><label class="form-label">Confirm new password</label><input class="form-control" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></div><button class="btn btn-primary rounded-pill px-4">Update password</button></form></section>
  </div>
 </main>
</div>
@endsection
