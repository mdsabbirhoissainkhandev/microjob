@extends('layouts.dashboard')
@section('title', 'Worker Dashboard')
@section('content')
<div data-worker-dashboard>
  <div class="mb-6">
    <h1 class="mj-page-title">Welcome back, {{ auth()->user()->name }}</h1>
    <p class="mj-page-subtitle">Track applications, active tasks, earnings, and profile readiness.</p>
  </div>

  <div class="mj-kpi-grid">
    <article class="mj-stat-card"><i data-lucide="send" aria-hidden="true"></i><strong data-worker-applications>—</strong><span>Applications</span></article>
    <article class="mj-stat-card"><i data-lucide="list-checks" aria-hidden="true"></i><strong data-worker-assignments>—</strong><span>Active tasks</span></article>
    <article class="mj-stat-card"><i data-lucide="wallet-cards" aria-hidden="true"></i><strong data-worker-balance>—</strong><span>Available balance</span></article>
    <article class="mj-stat-card"><i data-lucide="user-round-check" aria-hidden="true"></i><strong data-worker-profile>—</strong><span>Profile status</span></article>
  </div>

  <div class="mj-dashboard-grid mt-6">
    <section class="mj-panel">
      <div class="flex items-center justify-between gap-3 mb-4">
        <h2 class="text-lg font-bold">Recent applications</h2>
        <a class="mj-btn mj-btn-ghost" href="{{ url('/my-applications') }}">View all</a>
      </div>
      <div data-worker-recent><div class="mj-empty">Loading applications...</div></div>
    </section>
    <aside class="mj-panel">
      <h2 class="text-lg font-bold mb-4">Quick actions</h2>
      <div class="grid gap-3">
        <a class="mj-btn mj-btn-primary w-full" href="{{ url('/marketplace') }}"><i data-lucide="search"></i> Browse jobs</a>
        <a class="mj-btn mj-btn-secondary w-full" href="{{ url('/my-assignments') }}"><i data-lucide="list-checks"></i> Active tasks</a>
        <a class="mj-btn mj-btn-secondary w-full" href="{{ url('/wallet') }}"><i data-lucide="wallet-cards"></i> Wallet</a>
        <a class="mj-btn mj-btn-secondary w-full" href="{{ url('/profile') }}"><i data-lucide="user-round"></i> Profile</a>
      </div>
    </aside>
  </div>
</div>
@endsection
@push('scripts')
<script src="{{ asset('js/dashboard.js') }}"></script>
@endpush
