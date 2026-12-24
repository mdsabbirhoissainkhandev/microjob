(() => {
  const worker = document.querySelector('[data-worker-dashboard]');
  const employer = document.querySelector('[data-employer-dashboard]');
  if (!worker && !employer) return;

  const setText = (selector, value) => {
    const element = document.querySelector(selector);
    if (element) element.textContent = value ?? '—';
  };

  const renderList = (selector, items, label) => {
    const container = document.querySelector(selector);
    if (!container) return;
    if (!items?.length) {
      container.innerHTML = `<div class="mj-empty">No ${label} available.</div>`;
      return;
    }
    container.innerHTML = items.slice(0, 5).map((item) => `
      <div class="flex items-center justify-between gap-3 border-b border-slate-100 py-3">
        <div><strong>${window.esc(item.title || item.name || item.project?.title || 'Item')}</strong><p class="text-sm text-slate-500">${window.esc(item.status || '')}</p></div>
      </div>
    `).join('');
  };

  if (worker) {
    Promise.all([
      window.api.me(),
      window.api.myApplications(),
      window.api.myAssignments(),
      window.api.wallet(),
    ]).then(([me, applications, assignments, wallet]) => {
      setText('[data-worker-applications]', applications.data?.length || 0);
      setText('[data-worker-assignments]', assignments.data?.length || 0);
      setText('[data-worker-balance]', wallet.success ? window.formatBDT(wallet.data?.available_balance) : '—');
      renderList('[data-worker-recent]', applications.data || [], 'applications');
      setText('[data-worker-profile]', me.data?.worker_profile ? 'Profile ready' : 'Complete profile');
    });
  }

  if (employer) {
    Promise.all([
      window.api.me(),
      window.api.myProjects(),
      window.api.wallet(),
    ]).then(([me, projects, wallet]) => {
      setText('[data-employer-jobs]', projects.data?.length || 0);
      setText('[data-employer-balance]', wallet.success ? window.formatBDT(wallet.data?.available_balance) : '—');
      renderList('[data-employer-recent]', projects.data || [], 'jobs');
      setText('[data-employer-profile]', me.data?.employer_profile ? 'Profile ready' : 'Complete profile');
    });
  }
})();
