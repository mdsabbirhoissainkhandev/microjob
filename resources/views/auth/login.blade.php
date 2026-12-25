@extends('layouts.auth')
@section('title', 'Login')
@section('content')
<div class="card">
  <h2 style="font-size:1.2rem;font-weight:700;margin-bottom:1.25rem">Sign In to MicroJob</h2>

  {{-- Laravel session errors --}}
  @if($errors->any())
    <div class="alert alert-error" style="margin-bottom:1rem">
      {{ $errors->first() }}
    </div>
  @endif

  @if(session('status'))
    <div class="alert alert-success" style="margin-bottom:1rem">
      {{ session('status') }}
    </div>
  @endif

  <form method="POST" action="{{ url('/login') }}">
    @csrf
    <div class="form-group">
      <label class="form-label">Email</label>
      <input class="form-input" type="email" name="email" value="{{ old('email') }}"
             placeholder="you@example.com" required autofocus>
    </div>
    <div class="form-group">
      <label class="form-label">Password</label>
      <input class="form-input" type="password" name="password" placeholder="••••••••" required>
    </div>
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem">
      <label style="display:flex;align-items:center;gap:0.4rem;font-size:0.85rem;cursor:pointer">
        <input type="checkbox" name="remember"> Remember me
      </label>
    </div>
    <button class="btn btn-primary" type="submit" style="width:100%">Sign In</button>
  </form>

  <p style="text-align:center;margin-top:1rem;font-size:0.875rem;color:#64748b">
    No account? <a href="{{ url('/register') }}" style="color:#0284c7;font-weight:600">Create one free</a>
  </p>
</div>

{{-- Demo credentials helper --}}
<div style="margin-top:1rem;padding:0.75rem;background:#f8fafc;border-radius:0.5rem;font-size:0.78rem;color:#64748b;text-align:center">
  <strong>Demo:</strong> admin@microjob.local / password
</div>
@endsection
