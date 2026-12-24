@extends('layouts.dashboard')
@section('title', 'Employer Dashboard')
@section('content')
<div data-employer-dashboard>
  <div class="mb-6">
    <h1 class="mj-page-title">Welcome back, {{ auth()->user()->name }}</h1>
    <p class="mj-page-subtitle">Manage jobs, applications, hiring activity, and funding.</p>
  </div>

  <div class="mj-kpi-grid">
    <article class="mj-stat-card"><i data-lucide="briefcase-business" aria-hidden="true"></i><strong data-employer-jobs>—</strong><span>Your jobs</span></article>
    <article class="mj-stat-card"><i data-lucide="users" aria-hidden="true"></i><strong>—</strong><span>Applications</span></article>
    <article class="mj-stat-card"><i data-lucide="wallet-cards" aria-hidden="true"></i><strong data-employer-balance>—</strong><span>Available balance</span></article>
    <article class="mj-stat-card"><i data-lucide="building-2" aria-hidden="true"></i><strong data-employer-profile>—</strong><span>Company profile</span></article>
  </div>

  <div class="mj-dashboard-grid mt-6">
    <section class="mj-panel">
      <div class="flex items-center justify-between gap-3 mb-4">
        <h2 class="text-lg font-bold">Recent jobs</h2>
        <a class="mj-btn mj-btn-ghost" href="{{ url('/my-projects') }}">View all</a>
      </div>
      <div data-employer-recent><div class="mj-empty">Loading jobs...</div></div>
    </section>
    <aside class="mj-panel">
      <h2 class="text-lg font-bold mb-4">Quick actions</h2>
      <div class="grid gap-3">
        <a class="mj-btn mj-btn-primary w-full" href="{{ url('/my-projects/create') }}"><i data-lucide="circle-plus"></i> Post a job</a>
        <a class="mj-btn mj-btn-secondary w-full" href="{{ url('/my-projects') }}"><i data-lucide="briefcase-business"></i> My jobs</a>
        <a class="mj-btn mj-btn-secondary w-full" href="{{ url('/freelancers') }}"><i data-lucide="users"></i> Find freelancers</a>
        <a class="mj-btn mj-btn-secondary w-full" href="{{ url('/wallet') }}"><i data-lucide="wallet-cards"></i> Wallet</a>
      </div>
    </aside>
  </div>
</div>
@endsection
@push('scripts')
<script src="{{ asset('js/dashboard.js') }}"></script>
@endpush
