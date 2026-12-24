(() => {
  const container = document.querySelector('[data-home-projects]');
  if (!container || !window.api) return;

  const render = (projects) => {
    if (!projects.length) {
      container.innerHTML = '<div class="mj-empty">No active jobs are available yet.</div>';
      return;
    }

    container.innerHTML = projects.map((project) => `
      <article class="mj-card mj-job-card">
        <div class="mj-job-card-head">
          <span class="mj-job-brand"><i data-lucide="briefcase-business"></i></span>
          <div>
            <span class="mj-status mj-status-active">Active</span>
            <span class="text-sm text-slate-500">${window.esc(project.category || 'General')}</span>
          </div>
        </div>
        <h3>${window.esc(project.title)}</h3>
        <p>${window.esc(project.description || '')}</p>
        <div class="mj-card-meta">
          <span>Reward<strong>${window.formatBDT(project.reward_per_tester)}</strong></span>
          <span>Capacity<strong>${project.accepted_count || 0}/${project.max_testers || 0} accepted</strong></span>
          <span>Duration<strong>${project.duration_days || 0} days</strong></span>
        </div>
        <a class="mj-btn mj-btn-primary w-full mt-4" href="/marketplace/${project.id}">View details <i data-lucide="arrow-right"></i></a>
      </article>
    `).join('');
    window.lucide?.createIcons();
  };

  window.api.projects({ status: 'active', page: 1 }).then((response) => {
    render(response.success ? (response.data || []) : []);
  });
})();
