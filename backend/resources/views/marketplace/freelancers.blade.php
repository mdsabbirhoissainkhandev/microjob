@extends('layouts.app')
@section('title', 'Find freelancers')
@section('content')
<section class="mj-section">
  <div class="mj-container">
    <div class="mj-section-head">
      <div><h1 class="mj-page-title">Find skilled freelancers</h1></div>
    </div>

    <form class="mj-panel mb-6" data-freelancer-filters>
      <div class="grid md:grid-cols-[1fr_auto] gap-3">
        <label>
          <span class="form-label">Search</span>
          <input class="form-input" name="search" type="search" placeholder="Name, skill, or title">
        </label>
        <button class="mj-btn mj-btn-primary self-end" type="submit"><i data-lucide="search" aria-hidden="true"></i> Search</button>
      </div>
    </form>

    <div class="mj-card-grid" data-freelancer-list>
      <div class="mj-empty">Loading freelancers...</div>
    </div>
    <div class="flex justify-center gap-2 mt-6" data-freelancer-pagination></div>
  </div>
</section>
@endsection
@push('scripts')
<script src="{{ asset('js/freelancers.js') }}"></script>
@endpush
