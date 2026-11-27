<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'MicroJob') — MicroJob</title>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div id="toast-container"></div>
<div class="auth-page">
  <div class="auth-box">
    <div style="text-align:center;margin-bottom:2rem">
      <div style="font-size:2.5rem">💼</div>
      <h1 style="font-size:1.75rem;font-weight:800;color:#0369a1;margin:0.25rem 0">MicroJob</h1>
      <p style="color:#64748b;font-size:0.9rem">Creative Jobs & Small Tasks Marketplace</p>
    </div>
    @yield('content')
  </div>
</div>
<script src="{{ asset('js/api.js') }}"></script>
<script src="{{ asset('js/utils.js') }}"></script>
@stack('scripts')
</body>
</html>
