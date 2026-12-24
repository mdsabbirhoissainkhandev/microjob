<nav class="mj-nav" aria-label="Primary navigation">
  <div class="mj-container mj-nav-inner">
    <a class="mj-brand" href="{{ url('/') }}" data-active-link>
      <span class="mj-brand-mark"><i data-lucide="briefcase-business" aria-hidden="true"></i></span>
      <span>MicroJob</span>
    </a>
    <div class="mj-nav-links">
      <a class="mj-nav-link" href="{{ url('/marketplace') }}" data-active-link>Find Testing Jobs</a>
      <a class="mj-nav-link" href="{{ url('/freelancers') }}" data-active-link>Hire Testers</a>
      <a class="mj-nav-link" href="{{ url('/#how-it-works') }}">How It Works</a>
      <a class="mj-nav-link" href="{{ url('/#testing-categories') }}">Categories</a>
      @auth
        @if(auth()->user()->account_type->value === 'worker')
          <a class="mj-btn mj-btn-secondary" href="{{ url('/worker/dashboard') }}">Dashboard</a>
        @elseif(auth()->user()->account_type->value === 'employer')
          <a class="mj-btn mj-btn-secondary" href="{{ url('/employer/dashboard') }}">Dashboard</a>
          <a class="mj-btn mj-btn-success" href="{{ url('/my-projects/create') }}">Post a Project</a>
        @else
          <a class="mj-btn mj-btn-secondary" href="{{ url('/admin') }}">Admin</a>
        @endif
        <form action="{{ url('/logout') }}" method="POST">
          @csrf
          <button class="mj-btn mj-btn-ghost" type="submit">Logout</button>
        </form>
      @else
        <a class="mj-btn mj-btn-ghost" href="{{ route('login.worker') }}">Login</a>
        <a class="mj-btn mj-btn-primary" href="{{ route('register') }}">Sign Up</a>
        <a class="mj-btn mj-btn-success" href="{{ route('register.employer') }}">Post a Project</a>
      @endauth
    </div>
    <button class="mj-btn mj-btn-secondary mj-mobile-toggle" type="button" data-mobile-menu-toggle aria-expanded="false" aria-label="Open navigation">
      <i data-lucide="menu" aria-hidden="true"></i>
    </button>
  </div>
  <div class="mj-container mj-mobile-menu" data-mobile-menu>
    <a class="mj-nav-link" href="{{ url('/marketplace') }}">Find Testing Jobs</a>
    <a class="mj-nav-link" href="{{ url('/freelancers') }}">Hire Testers</a>
    <a class="mj-nav-link" href="{{ url('/#how-it-works') }}">How It Works</a>
    <a class="mj-nav-link" href="{{ url('/#testing-categories') }}">Categories</a>
    @guest
      <a class="mj-btn mj-btn-ghost" href="{{ route('login.worker') }}">Login</a>
      <a class="mj-btn mj-btn-primary" href="{{ route('register') }}">Sign Up</a>
      <a class="mj-btn mj-btn-success" href="{{ route('register.employer') }}">Post a Project</a>
    @endguest
    @auth
      @if(auth()->user()->account_type->value === 'worker')
        <a class="mj-btn mj-btn-secondary" href="{{ url('/worker/dashboard') }}">Worker Dashboard</a>
      @elseif(auth()->user()->account_type->value === 'employer')
        <a class="mj-btn mj-btn-secondary" href="{{ url('/employer/dashboard') }}">Employer Dashboard</a>
        <a class="mj-btn mj-btn-success" href="{{ url('/my-projects/create') }}">Post a Project</a>
      @else
        <a class="mj-btn mj-btn-secondary" href="{{ url('/admin') }}">Admin Dashboard</a>
      @endif
    @endauth
  </div>
</nav>
