@extends('layouts.auth')
@section('title', 'Employer Login')
@section('content')
<div class="auth-card auth-card-employer">
  <div class="auth-account-heading">
    <span class="auth-account-icon auth-account-icon-blue"><i data-lucide="briefcase-business"></i></span>
    <div>
      <span class="auth-eyebrow">Employer login</span>
      <h2>Welcome back, employer</h2>
    </div>
  </div>
  <p class="auth-subtitle">Sign in to post jobs, review applicants and manage projects.</p>
  @if($errors->any())<div class="alert alert-error">{{ $errors->first() }}</div>@endif
  <form method="POST" action="{{ route('login.employer') }}" class="auth-form">
    @csrf
    <div class="form-group"><label class="form-label">Email address</label><input class="form-input" type="email" name="email" value="{{ old('email') }}" placeholder="you@company.com" required autofocus></div>
    <div class="form-group"><label class="form-label">Password</label><input class="form-input" type="password" name="password" placeholder="Enter your password" required></div>
    <div class="auth-form-row">
      <label class="auth-check"><input type="checkbox" name="remember" value="1"> Remember me</label>
      <a href="{{ route('password.request') }}" class="auth-link">Forgot password?</a>
    </div>
    <button class="auth-submit auth-submit-blue" type="submit">Sign in as Employer</button>
  </form>
  <div class="auth-switch">
    <span>Ready to hire?</span>
    <a href="{{ route('register.employer') }}" class="auth-link">Create an employer account</a>
  </div>
  <div class="auth-alternate">Want to work? <a href="{{ route('login.worker') }}" class="auth-link">Worker login</a></div>
</div>
@endsection
