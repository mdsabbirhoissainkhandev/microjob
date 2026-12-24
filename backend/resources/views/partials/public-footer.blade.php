<footer class="mj-footer">
  <div class="mj-container mj-footer-grid">
    <div>
      <a class="mj-brand" href="{{ url('/') }}"><span class="mj-brand-mark"><i data-lucide="briefcase-business" aria-hidden="true"></i></span><span>MicroJob</span></a>
      <p>Test Products. Discover Bugs. Earn Rewards.</p>
    </div>
    <div><h3>Platform</h3><a href="{{ url('/marketplace') }}">Find Testing Jobs</a><a href="{{ url('/freelancers') }}">Hire Testers</a><a href="{{ url('/#testing-categories') }}">Categories</a><a href="{{ url('/#how-it-works') }}">How It Works</a></div>
    <div><h3>Resources</h3><a href="{{ url('/marketplace') }}">Browse Jobs</a><a href="{{ url('/#faq') }}">FAQ</a><a href="{{ url('/profile') }}">Account</a></div>
    <div><h3>Company</h3><a href="{{ url('/register') }}">Join MicroJob</a><a href="{{ route('login') }}">Sign in</a></div>
  </div>
  <div class="mj-container mj-footer-bottom">
    <span>&copy; {{ date('Y') }} MicroJob</span>
    <a href="#top" aria-label="Back to top">Back to top <i data-lucide="arrow-up" aria-hidden="true"></i></a>
  </div>
</footer>
