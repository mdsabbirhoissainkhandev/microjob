<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'MicroJob') — MicroJob</title>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
  @stack('head')
</head>
<body>

{{-- ═══ NAVBAR ════════════════════════════════════════════════════════════════ --}}
<nav id="navbar">
  <div class="nav-inner">
    <a class="nav-brand" href="{{ url('/marketplace') }}">💼 MicroJob</a>

    <div class="nav-links">
      <a class="nav-link" href="{{ url('/marketplace') }}">Browse Jobs</a>

      @auth
        <a class="nav-link" href="{{ url('/my-projects') }}">My Jobs</a>
        <a class="nav-link" href="{{ url('/my-applications') }}">My Proposals</a>
        <a class="nav-link" href="{{ url('/my-assignments') }}">My Work</a>
        <a class="nav-link" href="{{ url('/wallet') }}">Wallet</a>
        <a class="nav-link" href="{{ url('/notifications') }}">
          Notifications
          {{-- unread badge (populated via JS) --}}
          <span id="notif-badge" style="display:none;background:#ef4444;color:#fff;border-radius:9999px;font-size:0.65rem;padding:0.1rem 0.4rem;margin-left:0.2rem"></span>
        </a>
        <a class="nav-link" href="{{ url('/disputes') }}">Disputes</a>

        @if(auth()->user()->role->value === 'admin' || auth()->user()->role->value === 'finance')
          <a class="nav-link" href="{{ url('/admin') }}" style="color:#8b5cf6;font-weight:700">Admin</a>
        @endif

        <a class="nav-link" href="{{ url('/profile') }}">{{ auth()->user()->name }}</a>

        <form action="{{ url('/logout') }}" method="POST" style="display:inline">
          @csrf
          <button class="btn btn-sm btn-secondary" type="submit">Logout</button>
        </form>
      @else
        <a class="btn btn-sm btn-ghost" href="{{ url('/login') }}">Login</a>
        <a class="btn btn-sm btn-primary" href="{{ url('/register') }}">Get Started</a>
      @endauth
    </div>
  </div>
</nav>

<div id="toast-container"></div>

@yield('content')

{{-- ═══ SCRIPTS ════════════════════════════════════════════════════════════════ --}}
<script src="{{ asset('js/api.js') }}"></script>
<script src="{{ asset('js/utils.js') }}"></script>

@auth
<script>
  {{-- Inject session token into localStorage so JS API calls work --}}
  (function() {
    const sessionToken = @json(session('api_token'));
    const sessionUser  = @json(auth()->user());

    if (sessionToken) {
      localStorage.setItem('mj_token', sessionToken);
    }
    if (sessionUser) {
      // Only update if user data changed (avoid overwriting fresh API data)
      const stored = localStorage.getItem('mj_user');
      if (!stored || JSON.parse(stored).id !== sessionUser.id) {
        localStorage.setItem('mj_user', JSON.stringify(sessionUser));
      }
    }

    // Mark active nav link
    const cur = window.location.pathname;
    document.querySelectorAll('.nav-link').forEach(a => {
      const href = a.getAttribute('href') || '';
      if (href !== '/' && cur.startsWith(href) && href.length > 1) {
        a.classList.add('active');
      }
    });
  })();
</script>
@endauth

@stack('scripts')
</body>
</html>
