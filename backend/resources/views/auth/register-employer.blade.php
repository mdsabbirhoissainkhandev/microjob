@extends('layouts.auth')
@section('title', 'Create Employer Account')
@section('content')
<div class="card">
  <span class="badge badge-blue">Employer account</span>
  <h2 class="text-2xl font-bold text-slate-900 mt-3">Create your hiring account</h2>
  @if($errors->any())
    <div class="alert alert-error mt-4">{{ $errors->first() }}</div>
  @endif
  <form method="POST" action="{{ route('register.employer') }}" class="mt-5" id="registration-form">
    @csrf
    <div class="form-group"><label class="form-label">Full name *</label><input class="form-input" name="name" value="{{ old('name') }}" required></div>
    <div class="form-group"><label class="form-label">Email *</label><input class="form-input" type="email" name="email" value="{{ old('email') }}" required></div>
    <div class="form-group"><label class="form-label">Password *</label><input class="form-input" type="password" name="password" required><div id="password-strength" class="text-xs text-slate-500"></div></div>
    <div class="form-group"><label class="form-label">Confirm password *</label><input class="form-input" type="password" name="password_confirmation" required></div>
    <div class="form-group"><label class="form-label">Country *</label><input class="form-input" name="country" value="{{ old('country') }}" required></div>
    <div class="form-group"><label class="form-label">Company name</label><input class="form-input" name="company_name" value="{{ old('company_name') }}"></div>
    <label class="flex gap-2 text-sm text-slate-700"><input type="checkbox" name="terms" value="1" required> I accept the Terms and Privacy Policy.</label>
    <button class="btn btn-primary w-full mt-5" type="submit">Create Employer Account</button>
  </form>
  <p class="text-center text-sm text-slate-600 mt-5">Want to work? <a href="{{ route('register.worker') }}" class="font-semibold text-sky-700">Create Worker Account</a></p>
  <p class="text-center text-sm text-slate-600 mt-3">Already have an employer account? <a href="{{ route('login.employer') }}" class="font-semibold text-sky-700">Employer login</a></p>
</div>
@push('scripts')
<script>
  const form = document.getElementById('registration-form');
  const password = form.elements.password;
  const strength = document.getElementById('password-strength');
  password.addEventListener('input', () => {
    const value = password.value;
    const score = [value.length >= 8, /[A-Z]/.test(value), /[a-z]/.test(value), /\d/.test(value)].filter(Boolean).length;
    strength.textContent = ['Weak', 'Fair', 'Good', 'Strong'][Math.max(0, score - 1)] ?? '';
  });
  form.addEventListener('submit', () => {
    const button = form.querySelector('button[type="submit"]');
    button.disabled = true;
    button.textContent = 'Creating account...';
  });
</script>
@endpush
@endsection
