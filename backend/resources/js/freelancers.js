(() => {
  const container = document.querySelector('[data-freelancer-list]');
  const pagination = document.querySelector('[data-freelancer-pagination]');
  const form = document.querySelector('[data-freelancer-filters]');
  if (!container || !form || !window.api) return;

  let page = 1;

  const render = (freelancers) => {
    if (!freelancers.length) {
      container.innerHTML = '<div class="mj-empty">No freelancers match your search.</div>';
      return;
    }

    container.innerHTML = freelancers.map((f) => {
      const title = f.professional_title || 'Freelancer';
      const skills = Array.isArray(f.skills) ? f.skills : [];
      return `
      <article class="mj-card mj-job-card">
        <div class="flex items-center justify-between gap-3">
          <span class="mj-status mj-status-active">Available</span>
          <span class="text-sm text-slate-500">${window.esc(f.country || 'Remote')}</span>
        </div>
        <h3>${window.esc(f.name)}</h3>
        <p>${window.esc(title)}${f.experience_level ? ' • ' + window.esc(f.experience_level) : ''}</p>
        <p>${window.esc(f.bio || '')}</p>
        ${skills.length ? `<div class="mj-card-meta">${skills.slice(0, 5).map((s) => `<span>${window.esc(s)}</span>`).join('')}</div>` : ''}
        <div class="mj-card-meta">
          <span>${f.experience ? window.esc(f.experience) + ' experience' : 'New freelancer'}</span>
        </div>
      </article>`;
    }).join('');
    window.lucide?.createIcons();
  };

  const load = async () => {
    container.innerHTML = '<div class="mj-empty">Loading freelancers...</div>';
    const params = new URLSearchParams(new FormData(form));
    params.set('page', page);
    const response = await window.api.freelancers(Object.fromEntries(params));
    if (!response.success) {
      container.innerHTML = `<div class="mj-empty">${window.esc(response.message || 'Unable to load freelancers.')}</div>`;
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
  load();
})();
