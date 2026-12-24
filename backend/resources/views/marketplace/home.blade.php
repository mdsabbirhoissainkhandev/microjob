@extends('layouts.app')
@section('title', 'Find work and hire talent')
@section('content')
<section class="mj-hero" id="top">
  <div class="mj-container mj-hero-grid">
    <div>
      <span class="mj-eyebrow"><i data-lucide="sparkles" aria-hidden="true"></i> The global crowdtesting marketplace</span>
      <h1>Test Better.<br><span class="text-sky-700">Earn Smarter.</span></h1>
      <p class="mj-hero-copy">Discover paid software testing opportunities or recruit skilled testers to validate websites, mobile apps, SaaS products, and digital experiences.</p>
      <form class="mj-search" action="{{ url('/marketplace') }}" method="GET" role="search">
        <label class="sr-only" for="home-search">Search jobs</label>
        <input id="home-search" name="search" type="search" placeholder="Search jobs, skills, or services">
        <button class="mj-btn mj-btn-primary" type="submit"><i data-lucide="search" aria-hidden="true"></i> Find Testing Jobs</button>
      </form>
      <div class="mj-hero-actions">
        <a class="mj-btn mj-btn-primary" href="{{ url('/marketplace') }}"><i data-lucide="search" aria-hidden="true"></i> Find Testing Jobs</a>
        @auth
          @if(auth()->user()->account_type->value === 'employer')
            <a class="mj-btn mj-btn-secondary" href="{{ url('/my-projects/create') }}"><i data-lucide="briefcase-business" aria-hidden="true"></i> Post a Project</a>
          @else
            <a class="mj-btn mj-btn-secondary" href="{{ url('/worker/dashboard') }}"><i data-lucide="layout-dashboard" aria-hidden="true"></i> Worker Dashboard</a>
          @endif
        @else
          <a class="mj-btn mj-btn-secondary" href="{{ route('register.employer') }}"><i data-lucide="briefcase-business" aria-hidden="true"></i> Hire Testers</a>
        @endauth
      </div>
    </div>
    <div class="mj-marketplace-preview" aria-label="Marketplace testing preview">
      <div class="mj-preview-window">
        <div class="mj-preview-topbar"><span></span><span></span><span></span><strong>Active testing project</strong></div>
        <div class="mj-preview-body">
          <aside>
            <span class="active"><i data-lucide="layout-dashboard"></i></span>
            <span><i data-lucide="clipboard-check"></i></span>
            <span><i data-lucide="bug"></i></span>
            <span><i data-lucide="wallet-cards"></i></span>
          </aside>
          <div class="mj-preview-main">
            <div class="mj-preview-heading"><div><small>PROJECT OVERVIEW</small><b>Mobile checkout QA</b></div><span><i data-lucide="circle-check"></i> In progress</span></div>
            <div class="mj-preview-chart">
              <div><b>12</b><small>Tasks</small></div>
              <div><b>8</b><small>Submitted</small></div>
              <div><b>5</b><small>Approved</small></div>
            </div>
            <div class="mj-preview-evidence">
              <div class="mj-preview-phone"><i data-lucide="smartphone"></i><span></span></div>
              <div><small>Evidence submitted</small><b>Checkout flow review</b><div class="mj-preview-progress"><span></span></div></div>
            </div>
          </div>
        </div>
      </div>
      <div class="mj-preview-float mj-preview-float-reward"><span><i data-lucide="badge-dollar-sign"></i></span><div><small>Reward</small><b>Approved</b></div></div>
      <div class="mj-preview-float mj-preview-float-testers"><div class="mj-avatar-stack"><span>A</span><span>R</span><span>F</span></div><div><small>Testers</small><b>Real-world coverage</b></div></div>
    </div>
  </div>
</section>

<section class="mj-trust-strip" aria-label="Marketplace principles">
  <div class="mj-container mj-trust-grid">
    <div><i data-lucide="globe-2"></i><span><b>Flexible opportunities</b><small>Remote testing projects</small></span></div>
    <div><i data-lucide="smartphone"></i><span><b>Multiple devices</b><small>Android, iOS, desktop, web</small></span></div>
    <div><i data-lucide="shield-check"></i><span><b>Structured evidence</b><small>Clear submission workflows</small></span></div>
    <div><i data-lucide="wallet-cards"></i><span><b>Transparent rewards</b><small>Trackable project payouts</small></span></div>
  </div>
</section>

<section class="mj-section" id="testing-categories">
  <div class="mj-container">
    <div class="mj-section-head">
      <div><h2>Explore testing opportunities</h2><p>Browse available work by the skills and devices you use.</p></div>
    </div>
    <div class="mj-category-grid">
      @foreach([
        ['Mobile App Testing','Android and iOS applications','smartphone','Mobile App'],
        ['Website Testing','Desktop and responsive web sites','globe-2','Web App'],
        ['Usability Testing','Real-world user journeys','mouse-pointer-2','UI/UX Design'],
        ['Functional Testing','Features and edge cases','clipboard-check','Software Testing'],
        ['Manual QA Testing','Structured exploratory QA','list-checks','Software Testing'],
        ['Bug Hunting','Find and document defects','bug','Software Testing']
      ] as [$title,$description,$icon,$category])
        <a class="mj-category-card" href="{{ url('/marketplace') }}?category={{ urlencode($category) }}">
          <span class="mj-category-icon"><i data-lucide="{{ $icon }}" aria-hidden="true"></i></span>
          <h3>{{ $title }}</h3>
          <p>{{ $description }}</p>
          <span class="mj-card-link">Discover jobs <i data-lucide="arrow-right"></i></span>
        </a>
      @endforeach
    </div>
  </div>
</section>

<section class="mj-section mj-section-soft" id="latest-projects">
  <div class="mj-container">
    <div class="mj-section-head">
      <div><h2>Discover your next testing opportunity</h2><p>Live active projects from the MicroJob marketplace.</p></div>
      <a class="mj-btn mj-btn-ghost" href="{{ url('/marketplace') }}">View all jobs <i data-lucide="arrow-right" aria-hidden="true"></i></a>
    </div>
    <div class="mj-card-grid" data-home-projects>
      <div class="mj-empty">Loading active jobs...</div>
    </div>
  </div>
</section>

<section class="mj-section" id="how-it-works">
  <div class="mj-container">
    <div class="mj-section-head">
      <div><h2>Simple process. Real results.</h2><p>One marketplace for project owners and real-world testers.</p></div>
    </div>
    <div class="mj-workflows">
      <article class="mj-workflow-card">
        <span class="mj-workflow-label"><i data-lucide="building-2"></i> For project owners</span>
        <div class="mj-workflow-steps">
          <div><b>01</b><span><strong>Post a Project</strong><small>Create clear testing requirements.</small></span></div>
          <div><b>02</b><span><strong>Recruit Testers</strong><small>Accept qualified applicants.</small></span></div>
          <div><b>03</b><span><strong>Review Testing</strong><small>Check evidence and bug reports.</small></span></div>
          <div><b>04</b><span><strong>Approve Results</strong><small>Release approved rewards.</small></span></div>
        </div>
      </article>
      <article class="mj-workflow-card">
        <span class="mj-workflow-label mj-workflow-label-green"><i data-lucide="user-round-check"></i> For testers</span>
        <div class="mj-workflow-steps">
          <div><b>01</b><span><strong>Discover Jobs</strong><small>Find work for your skills and devices.</small></span></div>
          <div><b>02</b><span><strong>Apply to Projects</strong><small>Send an application and device details.</small></span></div>
          <div><b>03</b><span><strong>Test and Submit</strong><small>Complete tasks and upload evidence.</small></span></div>
          <div><b>04</b><span><strong>Earn Rewards</strong><small>Receive approved project payouts.</small></span></div>
        </div>
      </article>
    </div>
  </div>
</section>

<section class="mj-section mj-evidence-section">
  <div class="mj-container mj-evidence-grid">
    <div class="mj-evidence-copy">
      <span class="mj-eyebrow">Evidence-based quality</span>
      <h2>Every test. Every result. Verified.</h2>
      <p>Give product teams a clearer view of real-world testing through screenshots, bug reports, and tracked daily submissions.</p>
      <ul>
        <li><i data-lucide="camera"></i><span><b>Screenshot submissions</b><small>Document what happened clearly.</small></span></li>
        <li><i data-lucide="bug"></i><span><b>Structured bug reports</b><small>Capture defects and reproduction details.</small></span></li>
        <li><i data-lucide="circle-check"></i><span><b>Owner review and approval</b><small>Keep project results transparent.</small></span></li>
      </ul>
    </div>
    <div class="mj-evidence-preview" aria-label="Evidence review preview">
      <div class="mj-evidence-toolbar"><b>Checkout flow</b><span><i data-lucide="check"></i> Review</span></div>
      <div class="mj-evidence-screen">
        <div class="mj-evidence-phone"><span>09:42</span><div class="mj-evidence-phone-ui"><i data-lucide="shopping-bag"></i><b>Payment confirmed</b><small>Transaction complete</small></div></div>
        <div class="mj-evidence-details">
          <small>SUBMISSION</small>
          <h3>Payment confirmation review</h3>
          <div class="mj-evidence-tags"><span>Android</span><span>Screenshot</span><span>Passed</span></div>
          <p>Verified the payment success state across the checkout journey.</p>
          <div class="mj-evidence-actions"><button type="button">Request changes</button><button type="button">Approve</button></div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="mj-section" id="faq">
  <div class="mj-container mj-faq-grid">
    <div class="mj-faq-heading">
      <span class="mj-eyebrow">Questions and answers</span>
      <h2>Frequently asked questions</h2>
      <p>Learn how project owners and testers use the marketplace.</p>
    </div>
    <div class="mj-faq-list">
      @foreach([
        ['What is MicroJob?','MicroJob is a marketplace for project owners to recruit real-world testers and for testers to discover paid testing opportunities.'],
        ['How do I become a tester?','Create a Worker account, complete your profile, and browse active projects that match your devices and skills.'],
        ['Can beginners participate?','Yes. Some projects are designed for usability and manual testing, while others require more technical experience.'],
        ['How do project owners hire testers?','Owners create a project, define requirements and rewards, then review and accept suitable applications.'],
        ['Can one project accept multiple testers?','Yes. Each project defines the maximum number of testers it can accept.'],
        ['How are rewards approved?','Project owners review submitted evidence and the platform records approved project rewards through the existing wallet workflow.'],
        ['How does evidence verification work?','Testers submit task evidence and owners review screenshots or reports before approving the work.'],
        ['How can I withdraw my earnings?','Available wallet earnings can be submitted through the withdrawal flow for the account to process.']
      ] as [$question,$answer])
        <details class="mj-faq-item">
          <summary>{{ $question }}<i data-lucide="plus" aria-hidden="true"></i></summary>
          <p>{{ $answer }}</p>
        </details>
      @endforeach
    </div>
  </div>
</section>

<section class="mj-section mj-section-soft">
  <div class="mj-container">
    <div class="mj-cta">
      <div><span class="mj-cta-kicker">Build better software together</span><h2>Ready to test, build, and earn?</h2><p>Join a marketplace where better software meets real-world testing.</p></div>
      <div class="flex flex-wrap gap-3">
        <a class="mj-btn mj-btn-success" href="{{ route('register.worker') }}">Start Testing</a>
        <a class="mj-btn mj-btn-secondary" href="{{ route('register.employer') }}">Post a Project</a>
      </div>
    </div>
  </div>
</section>
@endsection
@push('scripts')
<script src="{{ asset('js/homepage.js') }}"></script>
@endpush
