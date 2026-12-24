@extends('layouts.auth')
@section('title', 'Admin Login')
@section('content')
<div class="auth-card auth-card-admin">
  <div class="auth-account-heading">
    <span class="auth-account-icon auth-account-icon-blue"><i data-lucide="shield-check"></i></span>
    <div>
      <span class="auth-eyebrow">Admin login</span>
      <h2>Welcome back, admin</h2>
    </div>
  </div>
  <p class="auth-subtitle">Sign in to moderate projects, manage users and process finance operations.</p>
  @if($errors->any())<div class="alert alert-error">{{ $errors->first() }}</div>@endif
  <form method="POST" action="{{ route('login.admin') }}" class="auth-form">
    @csrf
    <div class="form-group"><label class="form-label">Email address</label><input class="form-input" type="email" name="email" value="{{ old('email') }}" placeholder="admin@example.com" required autofocus></div>
    <div class="form-group"><label class="form-label">Password</label><input class="form-input" type="password" name="password" placeholder="Enter your password" required></div>
    <div class="auth-form-row">
      <label class="auth-check"><input type="checkbox" name="remember" value="1"> Remember me</label>
      <a href="{{ route('password.request') }}" class="auth-link">Forgot password?</a>
    </div>
    <button class="auth-submit auth-submit-blue" type="submit">Sign in as Admin</button>
  </form>
  <div class="auth-alternate">Not an admin? <a href="{{ route('login.worker') }}" class="auth-link">Worker login</a> · <a href="{{ route('login.employer') }}" class="auth-link">Employer login</a></div>
</div>
@endsection
