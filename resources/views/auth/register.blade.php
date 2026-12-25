@extends('layouts.auth')
@section('title', 'Register')
@section('content')
<div class="card">
  <h2 style="font-size:1.2rem;font-weight:700;margin-bottom:1.25rem">Create Your Account</h2>

  @if($errors->any())
    <div class="alert alert-error" style="margin-bottom:1rem">
      <ul style="margin:0;padding-left:1rem">
        @foreach($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <form method="POST" action="{{ url('/register') }}">
    @csrf
    <div class="form-group">
      <label class="form-label">Full Name *</label>
      <input class="form-input" type="text" name="name" value="{{ old('name') }}"
             placeholder="Your Name" required>
    </div>
    <div class="form-group">
      <label class="form-label">Email *</label>
      <input class="form-input" type="email" name="email" value="{{ old('email') }}"
             placeholder="you@example.com" required>
    </div>
    <div class="form-group">
      <label class="form-label">Password *</label>
      <input class="form-input" type="password" name="password" placeholder="Min 8 characters" required>
    </div>
    <div class="form-group">
      <label class="form-label">Confirm Password *</label>
      <input class="form-input" type="password" name="password_confirmation" required>
    </div>
    <div class="form-group">
      <label class="form-label">Country (optional)</label>
      <input class="form-input" type="text" name="country" value="{{ old('country') }}"
             placeholder="Bangladesh">
    </div>
    <button class="btn btn-primary" type="submit" style="width:100%;margin-top:0.5rem">
      Create Account — It's Free
    </button>
  </form>

  <p style="text-align:center;margin-top:1rem;font-size:0.875rem;color:#64748b">
    Already have an account? <a href="{{ url('/login') }}" style="color:#0284c7;font-weight:600">Sign in</a>
  </p>

  <p style="text-align:center;margin-top:0.75rem;font-size:0.75rem;color:#94a3b8">
    By registering you agree to our Terms of Service
  </p>
</div>
@endsection
