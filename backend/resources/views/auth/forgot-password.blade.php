@extends('layouts.auth')
@section('title', 'Forgot Password')
@section('content')
<div class="card">
  <h2 class="text-2xl font-bold text-slate-900">Reset your password</h2>
  <p class="text-slate-600 mt-3">Enter your email and we will send a secure reset link.</p>
  @if(session('status'))<div class="alert alert-success mt-4">{{ session('status') }}</div>@endif
  @if($errors->any())<div class="alert alert-error mt-4">{{ $errors->first() }}</div>@endif
  <form method="POST" action="{{ route('password.email') }}" class="mt-5">
    @csrf
    <div class="form-group"><label class="form-label">Email</label><input class="form-input" type="email" name="email" value="{{ old('email') }}" required></div>
    <button class="btn btn-primary w-full" type="submit">Send reset link</button>
  </form>
</div>
@endsection
