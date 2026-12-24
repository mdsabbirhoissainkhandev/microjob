@extends('layouts.auth')
@section('title', 'Login')
@section('content')
<div class="auth-card auth-choice-card">
  <div class="auth-choice-heading">
    <span class="auth-eyebrow">Sign in to MicroJob</span>
    <h2>Choose your account</h2>
    <p class="auth-subtitle">Continue as a freelancer or employer.</p>
  </div>
  <div class="auth-choice-grid">
    <a href="{{ route('login.worker') }}" class="auth-choice auth-choice-purple">
      <span class="auth-account-icon auth-account-icon-purple"><i data-lucide="user-round"></i></span>
      <strong>Worker</strong>
      <span>Find work and earn</span>
      <b>Worker login <span aria-hidden="true">→</span></b>
    </a>
    <a href="{{ route('login.employer') }}" class="auth-choice auth-choice-blue">
      <span class="auth-account-icon auth-account-icon-blue"><i data-lucide="briefcase-business"></i></span>
      <strong>Employer</strong>
      <span>Hire talent and manage projects</span>
      <b>Employer login <span aria-hidden="true">→</span></b>
    </a>
  </div>
  <div class="auth-switch">
    <span>Don't have an account?</span>
    <a href="{{ route('register') }}" class="auth-link">Create an account</a>
  </div>
  <div class="auth-alternate">Admin? <a href="{{ route('login.admin') }}" class="auth-link">Admin login</a></div>
</div>
@endsection
