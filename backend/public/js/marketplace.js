(() => {
  const container = document.querySelector('[data-marketplace-projects]');
  const pagination = document.querySelector('[data-marketplace-pagination]');
  const form = document.querySelector('[data-marketplace-filters]');
  if (!container || !form || !window.api) return;

  let page = 1;

  const render = (projects) => {
    if (!projects.length) {
      container.innerHTML = '<div class="mj-empty">No active projects match your filters.</div>';
      return;
    }

    container.innerHTML = projects.map((project) => `
      <article class="mj-card mj-job-card">
        <div class="flex items-center justify-between gap-3">
          <span class="mj-status mj-status-active">Active</span>
          <span class="text-sm text-slate-500">${window.esc(project.category || 'General')}</span>
        </div>
        <h3>${window.esc(project.title)}</h3>
        <p>${window.esc(project.description || '')}</p>
        <div class="mj-card-meta">
          <span>${window.formatBDT(project.reward_per_tester)}</span>
          <span>${project.accepted_count || 0}/${project.max_testers} accepted</span>
          <span>${project.duration_days || 0} days</span>
        </div>
        <a class="mj-btn mj-btn-secondary w-full mt-4" href="/marketplace/${project.id}">View project</a>
      </article>
    `).join('');
  };

  const load = async () => {
    container.innerHTML = '<div class="mj-empty">Loading marketplace projects...</div>';
    const params = new URLSearchParams(new FormData(form));
    params.set('status', 'active');
    params.set('page', page);
    const response = await window.api.projects(Object.fromEntries(params));
    if (!response.success) {
      container.innerHTML = `<div class="mj-empty">${window.esc(response.message || 'Unable to load projects.')}</div>`;
      pagination.innerHTML = '';
      return;
    }

    render(response.data || []);
    const meta = response.meta;
    if (!meta || meta.last_page <= 1) {
      pagination.innerHTML = '';
      return;
    }

    pagination.innerHTML = Array.from({ length: meta.last_page }, (_, index) => {
      const number = index + 1;
      return `<button class="mj-btn ${number === meta.current_page ? 'mj-btn-primary' : 'mj-btn-secondary'}" data-page="${number}">${number}</button>`;
    }).join('');
  };

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    page = 1;
    load();
  });

  pagination.addEventListener('click', (event) => {
    const button = event.target.closest('[data-page]');
    if (!button) return;
    page = Number(button.dataset.page);
    load();
  });

  const query = new URLSearchParams(window.location.search);
  form.elements.search.value = query.get('search') || '';
  form.elements.category.value = query.get('category') || '';
  load();
})();
