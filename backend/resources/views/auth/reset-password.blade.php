@extends('layouts.auth')
@section('title', 'Reset Password')
@section('content')
<div class="card">
  <h2 class="text-2xl font-bold text-slate-900">Choose a new password</h2>
  @if($errors->any())<div class="alert alert-error mt-4">{{ $errors->first() }}</div>@endif
  <form method="POST" action="{{ route('password.update') }}" class="mt-5">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div class="form-group"><label class="form-label">Email</label><input class="form-input" type="email" name="email" value="{{ old('email') }}" required></div>
    <div class="form-group"><label class="form-label">New password</label><input class="form-input" type="password" name="password" required></div>
    <div class="form-group"><label class="form-label">Confirm password</label><input class="form-input" type="password" name="password_confirmation" required></div>
    <button class="btn btn-primary w-full" type="submit">Update password</button>
  </form>
</div>
@endsection
