const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
const saved = new Set();
let current = 1;
let timer;
let jobSource = JOBS;

function toast(message) {
  $('#toast').textContent = message;
  clearTimeout(timer);
  timer = setTimeout(() => {
    $('#toast').textContent = '';
  }, 5000);
}

const card = (job) => `
  <article class="card flex flex-col gap-2">
    <h3 class="font-bold">${job.title}</h3>
    <p class="text-brand font-semibold">${job.budget} · ${job.type}</p>
    <p class="text-mute">${job.skills} · ${job.level}<br>${job.client} · Dec ${job.day}</p>
    <details>
      <summary class="link cursor-pointer">View details</summary>
      <p>${job.cat} project. Sample listing.</p>
    </details>
    <button class="btn mt-auto" data-save="${job.title}" aria-pressed="${saved.has(job.title)}">
      ${saved.has(job.title) ? 'Saved' : 'Save job'}
    </button>
  </article>
`;

function renderJobs() {
  for (const box of $$('[data-jobs]')) {
    if (box.dataset.jobs !== 'all') {
      box.innerHTML = jobSource.slice(0, 3).map(card).join('');
      continue;
    }

    const query = $('#q').value.trim().toLowerCase();
    const list = jobSource
      .filter((job) => (job.title + job.skills).toLowerCase().includes(query))
      .filter((job) => ['cat', 'type', 'level'].every((key) => !$('#' + key).value || job[key] === $('#' + key).value))
      .sort((a, b) => $('#sort').value === 'title' ? a.title.localeCompare(b.title) : b.day - a.day);

    const total = Math.max(1, Math.ceil(list.length / 6));
    current = Math.min(current, total);
    box.innerHTML = list.slice((current - 1) * 6, current * 6).map(card).join('')
      || '<p class="card">No jobs match. Clear a filter or try another search.</p>';
    $('#count').textContent = `Jobs found: ${list.length}`;
    $('#pages').innerHTML = Array.from({ length: total }, (_, index) => `
      <button class="btn ${index + 1 === current ? 'primary' : ''}" data-page="${index + 1}" ${index + 1 === current ? 'aria-current="page"' : ''}>
        ${index + 1}
      </button>
    `).join('');
  }
}

async function loadApiJobs() {
  if (!window.api) return;
  const response = await window.api.projects({ status: 'active', page: 1 });
  if (!response.success || !response.data?.length) return;

  jobSource = response.data.map((project) => ({
    title: project.title,
    budget: window.formatBDT ? formatBDT(project.reward_per_tester) : `৳${project.reward_per_tester || 0}`,
    type: project.category || 'General',
    skills: project.description || 'Marketplace project',
    level: project.status || 'active',
    client: project.owner?.name || 'Employer',
    day: project.created_at ? new Date(project.created_at).getDate() : 1,
    cat: project.category || 'General',
  }));
  renderJobs();
}

if ($('#q')) $('#q').value = new URLSearchParams(location.search).get('q') || '';
$('#filters')?.addEventListener('input', () => {
  current = 1;
  renderJobs();
});

renderJobs();
loadApiJobs();

for (const box of $$('[data-people]')) {
  box.innerHTML = PEOPLE.map(([name, title, skills, rating, rate, completed]) => `
    <article class="card">
      <i data-lucide="circle-user-round"></i>
      <h3 class="font-bold">${name}</h3>
      <p>${title}</p>
      <p class="text-mute">${skills}<br>${rating} · ★ ${rate} · ${completed} jobs</p>
    </article>
  `).join('');
}

for (const box of $$('[data-rows]')) {
  box.innerHTML = ROWS[box.dataset.rows].map((text) => `
    <li class="border-t border-line py-3">${text}</li>
  `).join('') || '<li class="py-3 text-mute">Nothing waiting for review.</li>';
}

document.addEventListener('click', (event) => {
  const button = event.target.closest('button');
  if (!button) return;
  const data = button.dataset;

  if (data.toggle) {
    const target = $(data.toggle);
    const open = target.classList.toggle('hidden') === false;
    target.classList.toggle('flex', open);
    button.setAttribute('aria-expanded', open);
  }

  if (data.save) {
    const enabled = !saved.delete(data.save);
    if (enabled) saved.add(data.save);
    button.textContent = enabled ? 'Saved' : 'Save job';
    button.setAttribute('aria-pressed', enabled);
    toast(enabled ? 'Saved for this visit only.' : 'Removed from saved.');
  }

  if (data.page) {
    current = Number(data.page);
    renderJobs();
    $(`[data-page="${current}"]`).focus();
  }

  if ('eye' in data) {
    const input = $('input', button.parentElement);
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.textContent = show ? 'Hide password' : 'Show password';
  }

  if (data.say) toast(data.say);
});

for (const form of $$('form[novalidate]')) {
  form.addEventListener('input', (event) => {
    if (event.target.name === 'password' && $('#strength')) {
      const value = event.target.value;
      const score = [
        value.length >= 8,
        /[A-Z]/.test(value),
        /\d/.test(value),
        /\W/.test(value),
      ].filter(Boolean).length;
      $('#strength').textContent = 'Password strength: ' + ['Very weak', 'Weak', 'Fair', 'Good', 'Strong'][score];
    }
  });

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    let first;

    for (const input of $$('input[name]', form)) {
      const message = input.name === 'confirm' && input.value !== form.password.value
        ? 'Passwords do not match.'
        : input.name === 'password' && input.value && input.value.length < 8
          ? 'Use at least 8 characters.'
          : input.validationMessage;
      const error = $('[data-err]', input.closest('div') || form);
      if (error) error.textContent = message;
      input.setAttribute('aria-invalid', Boolean(message));
      if (message) first ??= input;
    }

    if (first) {
      first.focus();
      return;
    }

    const path = location.pathname;
    const registerWorker = path.includes('/register/worker.html');
    const registerEmployer = path.includes('/register/employer.html');
    const loginWorker = path.includes('/login/worker.html');
    const loginEmployer = path.includes('/login/employer.html');

    if (!(registerWorker || registerEmployer || loginWorker || loginEmployer) || !window.api) {
      toast('Form looks good. This demo sent nothing to a server.');
      return;
    }

    const email = form.elements.email.value;
    const password = form.elements.password.value;
    let response;

    if (registerWorker) {
      response = await api.registerWorker({
        name: form.elements.name.value,
        email,
        password,
        password_confirmation: form.elements.confirm.value,
        country: form.elements.country.value,
        professional_title: form.elements.title?.value || undefined,
        skills: form.elements.skills?.value ? form.elements.skills.value.split(',').map((skill) => skill.trim()) : [],
        terms: form.elements.terms.checked,
      });
    } else if (registerEmployer) {
      response = await api.registerEmployer({
        name: form.elements.name.value,
        email,
        password,
        password_confirmation: form.elements.confirm.value,
        country: form.elements.country.value,
        company_name: form.elements.company?.value || undefined,
        terms: form.elements.terms.checked,
      });
    } else if (loginWorker) {
      response = await api.loginWorker(email, password);
    } else {
      response = await api.loginEmployer(email, password);
    }

    if (!response.success) {
      toast(response.message || 'The request failed.');
      return;
    }

    setToken(response.data.access_token);
    setUser(response.data.user);
    window.location.href = registerWorker || loginWorker
      ? '../worker/dashboard.html'
      : '../employer/dashboard.html';
  });
}

window.lucide?.createIcons();
