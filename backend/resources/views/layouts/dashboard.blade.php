@extends('layouts.base')
@section('body')
<div class="mj-dashboard">
  @include('partials.dashboard-sidebar')
  <div class="mj-dashboard-main">
    @include('partials.dashboard-topbar')
    <main class="mj-dashboard-content">
      @yield('content')
    </main>
  </div>
</div>
@endsection
