<aside class="mj-sidebar" data-dashboard-sidebar>
  <a class="mj-brand mj-sidebar-brand" href="{{ url('/') }}">
    <span class="mj-brand-mark"><i data-lucide="briefcase-business" aria-hidden="true"></i></span>
    <span class="mj-sidebar-label">MicroJob</span>
  </a>
  <nav class="mj-sidebar-nav" aria-label="Dashboard navigation">
    @if(auth()->user()->isAdmin())
      <span class="mj-sidebar-section">Admin</span>
      <a class="mj-sidebar-link active" href="{{ url('/admin') }}" data-active-link><i data-lucide="layout-dashboard"></i><span class="mj-sidebar-label">Dashboard</span></a>
      <a class="mj-sidebar-link" href="{{ url('/admin') }}" data-active-link><i data-lucide="users"></i><span class="mj-sidebar-label">Users</span></a>
      <a class="mj-sidebar-link" href="{{ url('/admin') }}" data-active-link><i data-lucide="briefcase-business"></i><span class="mj-sidebar-label">Jobs</span></a>
      <a class="mj-sidebar-link" href="{{ url('/admin') }}" data-active-link><i data-lucide="wallet-cards"></i><span class="mj-sidebar-label">Finance</span></a>
      <a class="mj-sidebar-link" href="{{ url('/admin') }}" data-active-link><i data-lucide="shield-check"></i><span class="mj-sidebar-label">Audit Logs</span></a>
    @elseif(auth()->user()->isWorker())
      <span class="mj-sidebar-section">Overview</span>
      <a class="mj-sidebar-link active" href="{{ url('/worker/dashboard') }}" data-active-link><i data-lucide="layout-dashboard"></i><span class="mj-sidebar-label">Dashboard</span></a>
      <span class="mj-sidebar-section">Find Work</span>
      <a class="mj-sidebar-link" href="{{ url('/marketplace') }}"><i data-lucide="search"></i><span class="mj-sidebar-label">Browse Jobs</span></a>
      <a class="mj-sidebar-link" href="{{ url('/my-applications') }}"><i data-lucide="send"></i><span class="mj-sidebar-label">Applications</span></a>
      <a class="mj-sidebar-link" href="{{ url('/my-assignments') }}"><i data-lucide="list-checks"></i><span class="mj-sidebar-label">Active Tasks</span></a>
      <span class="mj-sidebar-section">Financial</span>
      <a class="mj-sidebar-link" href="{{ url('/wallet') }}"><i data-lucide="wallet-cards"></i><span class="mj-sidebar-label">Wallet</span></a>
      <a class="mj-sidebar-link" href="{{ url('/profile') }}"><i data-lucide="user-round"></i><span class="mj-sidebar-label">Profile</span></a>
    @else
      <span class="mj-sidebar-section">Overview</span>
      <a class="mj-sidebar-link active" href="{{ url('/employer/dashboard') }}" data-active-link><i data-lucide="layout-dashboard"></i><span class="mj-sidebar-label">Dashboard</span></a>
      <span class="mj-sidebar-section">Hire Talent</span>
      <a class="mj-sidebar-link" href="{{ url('/my-projects/create') }}"><i data-lucide="circle-plus"></i><span class="mj-sidebar-label">Post Job</span></a>
      <a class="mj-sidebar-link" href="{{ url('/my-projects') }}"><i data-lucide="briefcase-business"></i><span class="mj-sidebar-label">My Jobs</span></a>
      <a class="mj-sidebar-link" href="{{ url('/freelancers') }}"><i data-lucide="users"></i><span class="mj-sidebar-label">Find Freelancers</span></a>
      <span class="mj-sidebar-section">Financial</span>
      <a class="mj-sidebar-link" href="{{ url('/wallet') }}"><i data-lucide="wallet-cards"></i><span class="mj-sidebar-label">Wallet</span></a>
      <a class="mj-sidebar-link" href="{{ url('/profile') }}"><i data-lucide="building-2"></i><span class="mj-sidebar-label">Company Profile</span></a>
    @endif
  </nav>
</aside>
