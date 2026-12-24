@extends('layouts.auth')
@section('title', 'Worker Login')
@section('content')
<div class="auth-card auth-card-worker">
  <div class="auth-account-heading">
    <span class="auth-account-icon auth-account-icon-purple"><i data-lucide="user-round"></i></span>
    <div>
      <span class="auth-eyebrow">Worker login</span>
      <h2>Welcome back, freelancer</h2>
    </div>
  </div>
  <p class="auth-subtitle">Sign in to find jobs, submit work and manage your earnings.</p>
  @if($errors->any())<div class="alert alert-error">{{ $errors->first() }}</div>@endif
  <form method="POST" action="{{ route('login.worker') }}" class="auth-form">
    @csrf
    <div class="form-group"><label class="form-label">Email address</label><input class="form-input" type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" required autofocus></div>
    <div class="form-group"><label class="form-label">Password</label><input class="form-input" type="password" name="password" placeholder="Enter your password" required></div>
    <div class="auth-form-row">
      <label class="auth-check"><input type="checkbox" name="remember" value="1"> Remember me</label>
      <a href="{{ route('password.request') }}" class="auth-link">Forgot password?</a>
    </div>
    <button class="auth-submit auth-submit-purple" type="submit">Sign in as Worker</button>
  </form>
  <div class="auth-switch">
    <span>New to MicroJob?</span>
    <a href="{{ route('register.worker') }}" class="auth-link">Create your freelancer account</a>
  </div>
  <div class="auth-alternate">Need to hire? <a href="{{ route('login.employer') }}" class="auth-link">Employer login</a></div>
</div>
@endsection
