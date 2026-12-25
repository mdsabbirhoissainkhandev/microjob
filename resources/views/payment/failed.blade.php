@extends('layouts.auth')
@section('title', 'Payment Failed')
@section('content')
<div class="card" style="text-align:center;padding:2.5rem">
  <div style="font-size:4rem;margin-bottom:1rem">❌</div>
  <h1 style="font-size:1.5rem;font-weight:800;color:#dc2626;margin:0 0 0.5rem">Payment Failed</h1>
  <p style="color:#64748b;margin-bottom:1.5rem">
    Your payment could not be processed. No funds have been charged.
    You can try again from My Projects.
  </p>
  <div style="display:flex;gap:0.75rem;justify-content:center;flex-wrap:wrap">
    <a href="{{ url('/my-projects') }}" class="btn btn-primary">Try Again</a>
    <a href="{{ url('/marketplace') }}" class="btn btn-secondary">Marketplace</a>
  </div>
</div>
@endsection
