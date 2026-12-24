<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'MicroJob') — MicroJob</title>
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
  <link rel="stylesheet" href="{{ asset('css/account.css') }}">
  @stack('head')
</head>
<body>
<div id="toast-container"></div>
@yield('body')
<script src="{{ asset('js/api.js') }}"></script>
<script src="{{ asset('js/utils.js') }}"></script>
<script src="{{ asset('js/app.js') }}"></script>
<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>
@auth
<script>
  (() => {
    const sessionToken = @json(session('api_token'));
    const sessionUser = @json(auth()->user());
    if (sessionToken) localStorage.setItem('mj_token', sessionToken);
    if (sessionUser) localStorage.setItem('mj_user', JSON.stringify(sessionUser));
  })();
</script>
@endauth
@stack('scripts')
</body>
</html>
