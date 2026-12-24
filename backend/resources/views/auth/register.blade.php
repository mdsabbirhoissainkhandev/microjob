@extends('layouts.auth')
@section('title', 'Choose Account Type')
@section('auth_width', '960px')
@section('content')
<div class="text-center mb-8">
  <p class="text-sm font-semibold text-sky-700 uppercase tracking-widest">Join MicroJob</p>
  <h2 class="text-3xl font-bold text-slate-900 mt-2">How do you want to use MicroJob?</h2>
  <p class="text-slate-600 mt-3">Choose an account type. Each account is independent and cannot be changed later.</p>
</div>
<div class="grid md:grid-cols-2 gap-6">
  <article class="auth-register-choice auth-register-employer">
    <span class="auth-account-icon auth-account-icon-blue"><i data-lucide="briefcase-business" aria-hidden="true"></i></span>
    <span class="badge badge-blue">Employer</span>
    <h3 class="text-2xl font-bold text-slate-900 mt-4">I'm hiring</h3>
    <p class="text-slate-600 mt-2">Post jobs and hire freelancers.</p>
    <ul class="mt-5 space-y-3 text-sm text-slate-700">
      <li>Post jobs and find workers</li>
      <li>Manage applications and contracts</li>
      <li>Review work and manage payments</li>
    </ul>
    <a href="{{ route('register.employer') }}" class="btn btn-primary w-full mt-6">Create Employer Account</a>
  </article>
  <article class="auth-register-choice auth-register-worker">
    <span class="auth-account-icon auth-account-icon-purple"><i data-lucide="user-round" aria-hidden="true"></i></span>
    <span class="badge badge-purple">Worker</span>
    <h3 class="text-2xl font-bold text-slate-900 mt-4">I'm a freelancer</h3>
    <p class="text-slate-600 mt-2">Find jobs and get paid.</p>
    <ul class="mt-5 space-y-3 text-sm text-slate-700">
      <li>Browse jobs and apply</li>
      <li>Complete tasks and submit work</li>
      <li>Manage earnings and withdrawals</li>
    </ul>
    <a href="{{ route('register.worker') }}" class="btn btn-primary w-full mt-6">Create Worker Account</a>
  </article>
</div>
<p class="text-center mt-6 text-sm text-slate-600">
  Already have an account?
  <a href="{{ route('login.worker') }}" class="font-semibold text-sky-700">Worker login</a>
  or
  <a href="{{ route('login.employer') }}" class="font-semibold text-sky-700">Employer login</a>
</p>
@endsection
