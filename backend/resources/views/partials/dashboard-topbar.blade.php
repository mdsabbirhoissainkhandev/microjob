<header class="mj-topbar">
  <button class="mj-btn mj-btn-secondary" type="button" data-sidebar-toggle aria-label="Toggle dashboard navigation"><i data-lucide="menu"></i></button>
  <div class="mj-topbar-search">
    <input class="form-input" type="search" placeholder="Search projects, workers, or services" aria-label="Search dashboard">
  </div>
  <div class="flex items-center gap-3">
    <a class="mj-btn mj-btn-ghost" href="{{ url('/notifications') }}" aria-label="Notifications"><i data-lucide="bell"></i></a>
    <span class="text-sm font-semibold">{{ auth()->user()->name }}</span>
    <form action="{{ url('/logout') }}" method="POST">
      @csrf
      <button class="mj-btn mj-btn-secondary" type="submit">Logout</button>
    </form>
  </div>
</header>
