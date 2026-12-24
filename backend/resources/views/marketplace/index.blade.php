@extends('layouts.app')
@section('title', 'Browse jobs')
@section('content')
<section class="mj-section">
  <div class="mj-container">
    <div class="mj-section-head">
      <div><h1 class="mj-page-title">Browse active jobs</h1></div>
    </div>

    <form class="mj-panel mb-6" data-marketplace-filters>
      <div class="grid md:grid-cols-[1fr_220px_auto] gap-3">
        <label>
          <span class="form-label">Search</span>
          <input class="form-input" name="search" type="search" placeholder="Job title, skill, or keyword">
        </label>
        <label>
          <span class="form-label">Category</span>
          <select class="form-select" name="category">
            <option value="">All categories</option>
            <option>Mobile App</option>
            <option>Web App</option>
            <option>Desktop App</option>
            <option>Game</option>
            <option>API</option>
            <option>UI/UX Design</option>
            <option>Software Testing</option>
            <option>Other</option>
          </select>
        </label>
        <button class="mj-btn mj-btn-primary self-end" type="submit"><i data-lucide="search" aria-hidden="true"></i> Search</button>
      </div>
    </form>

    <div class="mj-card-grid" data-marketplace-projects>
      <div class="mj-empty">Loading marketplace projects...</div>
    </div>
    <div class="flex justify-center gap-2 mt-6" data-marketplace-pagination></div>
  </div>
</section>
@endsection
@push('scripts')
<script src="{{ asset('js/marketplace.js') }}"></script>
@endpush
