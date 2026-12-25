@extends('layouts.auth')
@section('title', 'Payment Successful')
@section('content')
<div class="card" style="text-align:center;padding:2.5rem">
  <div style="font-size:4rem;margin-bottom:1rem">✅</div>
  <h1 style="font-size:1.5rem;font-weight:800;color:#059669;margin:0 0 0.5rem">Payment Successful!</h1>
  <p style="color:#64748b;margin-bottom:1.5rem">
    Your project has been funded and is now pending admin approval before going live on the marketplace.
  </p>
  <div style="display:flex;gap:0.75rem;justify-content:center;flex-wrap:wrap">
    <a href="{{ url('/my-projects') }}" class="btn btn-primary">My Projects</a>
    <a href="{{ url('/marketplace') }}" class="btn btn-secondary">Marketplace</a>
  </div>
</div>
@endsection
