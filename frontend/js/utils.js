/**
 * MicroJob — Utility helpers
 */

// ── Currency ───────────────────────────────────────────────────────────────
function formatBDT(poisha) {
  const taka = (poisha || 0) / 100;
  return '৳ ' + taka.toLocaleString('en-BD', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// ── Date/Time ──────────────────────────────────────────────────────────────
function fmtDate(str) {
  if (!str) return '—';
  return new Date(str).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
}
function fmtDateTime(str) {
  if (!str) return '—';
  return new Date(str).toLocaleString('en-US', { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
}

// ── Toast ──────────────────────────────────────────────────────────────────
function toast(msg, type = 'info') {
  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    document.body.appendChild(container);
  }
  const el = document.createElement('div');
  el.className = `toast toast-${type}`;
  el.textContent = msg;
  container.appendChild(el);
  setTimeout(() => el.remove(), 3500);
}
const toastSuccess = (m) => toast(m, 'success');
const toastError   = (m) => toast(m, 'error');
const toastInfo    = (m) => toast(m, 'info');

// ── Auth guard ─────────────────────────────────────────────────────────────
function requireAuth() {
  if (!getToken()) {
    window.location.href = '/frontend/pages/login.html';
    return false;
  }
  return true;
}
function requireGuest() {
  if (getToken()) {
    window.location.href = '/frontend/pages/marketplace.html';
    return false;
  }
  return true;
}
function requireAdmin() {
  const u = getUser();
  if (!u || (u.role !== 'admin' && u.role !== 'finance')) {
    window.location.href = '/frontend/pages/marketplace.html';
    return false;
  }
  return true;
}

// ── Badge helpers ──────────────────────────────────────────────────────────
const STATUS_COLORS = {
  // Project
  draft: 'gray', pending_funding: 'yellow', funded: 'blue',
  pending_approval: 'yellow', active: 'green', completed: 'purple',
  cancelled: 'red', rejected: 'red',
  // Application
  pending: 'yellow', accepted: 'green', withdrawn: 'gray',
  // Assignment
  completion_requested: 'yellow', approved: 'green', expired: 'red',
  // Days
  submitted: 'blue', resubmit_requested: 'yellow',
  // Reward/Withdrawal
  released: 'green', frozen: 'red', requested: 'yellow', processed: 'green', completed: 'green',
  // Dispute
  open: 'yellow', under_review: 'blue', resolved: 'green',
};
function badge(status) {
  const color = STATUS_COLORS[status] || 'gray';
  const label = status?.replace(/_/g, ' ') || '—';
  return `<span class="badge badge-${color}">${label}</span>`;
}

// ── Error display ──────────────────────────────────────────────────────────
function showError(containerId, msg) {
  const el = document.getElementById(containerId);
  if (el) { el.textContent = msg; el.className = 'alert alert-error'; el.style.display = 'block'; }
}
function hideAlert(containerId) {
  const el = document.getElementById(containerId);
  if (el) el.style.display = 'none';
}

// ── Spinner ────────────────────────────────────────────────────────────────
function spinner() { return `<div class="spinner" style="margin:2rem auto;"></div>`; }
function emptyState(msg) {
  return `<div style="text-align:center;padding:3rem;color:#94a3b8;font-size:0.95rem">${msg}</div>`;
}

// ── Pagination ─────────────────────────────────────────────────────────────
function renderPagination(meta, onPage) {
  if (!meta || meta.last_page <= 1) return '';
  const { current_page, last_page } = meta;
  let html = '<div style="display:flex;gap:0.4rem;justify-content:center;margin-top:1.5rem;flex-wrap:wrap">';
  for (let p = 1; p <= last_page; p++) {
    html += `<button onclick="${onPage}(${p})"
      class="btn btn-sm ${p === current_page ? 'btn-primary' : 'btn-secondary'}">${p}</button>`;
  }
  html += '</div>';
  return html;
}

// ── Navbar loader ──────────────────────────────────────────────────────────
async function loadNavbar() {
  const user = getUser();
  const isAdmin = user && (user.role === 'admin' || user.role === 'finance');
  const html = `
  <nav id="navbar">
    <div class="nav-inner">
      <a class="nav-brand" href="/frontend/pages/marketplace.html">🔬 MicroJob</a>
      <div class="nav-links" id="navLinks">
        ${user ? `
          <a class="nav-link" href="/frontend/pages/marketplace.html">Marketplace</a>
          <a class="nav-link" href="/frontend/pages/my-projects.html">My Projects</a>
          <a class="nav-link" href="/frontend/pages/my-applications.html">Applications</a>
          <a class="nav-link" href="/frontend/pages/my-assignments.html">Assignments</a>
          <a class="nav-link" href="/frontend/pages/wallet.html">Wallet</a>
          <a class="nav-link" href="/frontend/pages/notifications.html">Notifications</a>
          <a class="nav-link" href="/frontend/pages/disputes.html">Disputes</a>
          ${isAdmin ? `<a class="nav-link" href="/frontend/pages/admin.html" style="color:#8b5cf6">Admin</a>` : ''}
          <a class="nav-link" href="/frontend/pages/profile.html">${user.name}</a>
          <button class="btn btn-sm btn-secondary" onclick="doLogout()">Logout</button>
        ` : `
          <a class="btn btn-sm btn-ghost" href="/frontend/pages/login.html">Login</a>
          <a class="btn btn-sm btn-primary" href="/frontend/pages/register.html">Register</a>
        `}
      </div>
    </div>
  </nav>`;
  document.body.insertAdjacentHTML('afterbegin', html);

  // Highlight current page
  const cur = window.location.pathname.split('/').pop();
  document.querySelectorAll('.nav-link').forEach(a => {
    if (a.getAttribute('href')?.endsWith(cur)) a.classList.add('active');
  });
}

async function doLogout() {
  await api.logout().catch(() => {});
  clearToken(); clearUser();
  window.location.href = '/frontend/pages/login.html';
}
window.doLogout = doLogout;

// ── Expose globals ─────────────────────────────────────────────────────────
Object.assign(window, {
  formatBDT, fmtDate, fmtDateTime,
  toast, toastSuccess, toastError, toastInfo,
  requireAuth, requireGuest, requireAdmin,
  badge, showError, hideAlert,
  spinner, emptyState, renderPagination, loadNavbar,
});
