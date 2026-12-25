/**
 * MicroJob — Utility helpers
 * Auth is handled server-side by Laravel middleware.
 * These helpers are for UI convenience only.
 */

// ── Currency ───────────────────────────────────────────────────────────────────
function formatBDT(poisha) {
  return '৳ ' + ((poisha || 0) / 100).toLocaleString('en-BD', {
    minimumFractionDigits: 2, maximumFractionDigits: 2
  });
}

// ── Date/Time ──────────────────────────────────────────────────────────────────
function fmtDate(str) {
  if (!str) return '—';
  return new Date(str).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
}
function fmtDateTime(str) {
  if (!str) return '—';
  return new Date(str).toLocaleString('en-US', {
    year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit'
  });
}

// ── Toast notifications ────────────────────────────────────────────────────────
function toast(msg, type = 'info') {
  let c = document.getElementById('toast-container');
  if (!c) { c = document.createElement('div'); c.id = 'toast-container'; document.body.appendChild(c); }
  const el = document.createElement('div');
  el.className = `toast toast-${type}`;
  el.textContent = msg;
  c.appendChild(el);
  setTimeout(() => el.remove(), 3500);
}
const toastSuccess = m => toast(m, 'success');
const toastError   = m => toast(m, 'error');
const toastInfo    = m => toast(m, 'info');

// ── Auth helpers (soft checks for JS-driven UI only, NOT for route protection) ─
// Route protection is done server-side via Laravel `auth` middleware.
function requireAdmin() {
  const u = getUser();
  if (!u || (u.role !== 'admin' && u.role !== 'finance')) {
    window.location.href = '/marketplace';
    return false;
  }
  return true;
}

// ── Status badge ───────────────────────────────────────────────────────────────
const STATUS_COLORS = {
  // Project / Job
  draft: 'gray', pending_funding: 'yellow', funded: 'blue',
  pending_approval: 'yellow', active: 'green', completed: 'purple',
  cancelled: 'red', rejected: 'red', open: 'green', in_progress: 'blue', expired: 'gray',
  // Application / Proposal
  pending: 'yellow', accepted: 'green', withdrawn: 'gray',
  // Assignment / Contract
  completion_requested: 'yellow', approved: 'green',
  delivered: 'blue', revision_requested: 'yellow',
  // Reward / Withdrawal
  released: 'green', frozen: 'red', requested: 'yellow', processed: 'green',
  // Dispute
  open: 'yellow', under_review: 'blue', resolved: 'green',
  // Submitted
  submitted: 'blue', resubmit_requested: 'yellow',
};
function badge(status) {
  const color = STATUS_COLORS[status] || 'gray';
  return `<span class="badge badge-${color}">${(status || '—').replace(/_/g, ' ')}</span>`;
}

// ── Form helpers ───────────────────────────────────────────────────────────────
function showError(id, msg) {
  const el = document.getElementById(id);
  if (el) { el.textContent = msg; el.className = 'alert alert-error'; el.style.display = 'block'; }
}
function hideAlert(id) {
  const el = document.getElementById(id);
  if (el) el.style.display = 'none';
}

// ── Loading states ─────────────────────────────────────────────────────────────
function spinner() {
  return `<div style="display:flex;justify-content:center;padding:3rem"><div class="spinner"></div></div>`;
}
function emptyState(msg) {
  return `<div style="text-align:center;padding:3rem;color:#94a3b8;font-size:0.95rem">${msg}</div>`;
}
function renderPagination(meta, fn) {
  if (!meta || meta.last_page <= 1) return '';
  let html = '<div style="display:flex;gap:0.4rem;justify-content:center;margin-top:1.5rem;flex-wrap:wrap">';
  for (let p = 1; p <= meta.last_page; p++)
    html += `<button onclick="${fn}(${p})" class="btn btn-sm ${p === meta.current_page ? 'btn-primary' : 'btn-secondary'}">${p}</button>`;
  return html + '</div>';
}
function esc(s) {
  const d = document.createElement('div');
  d.textContent = s;
  return d.innerHTML;
}

// ── Logout via form (session-based, no JS needed) ──────────────────────────────
// Kept for compatibility if any JS calls it, but prefer the HTML form in the navbar
async function doLogout() {
  const form = document.createElement('form');
  form.method = 'POST';
  form.action = '/logout';
  const csrf = document.createElement('input');
  csrf.type = 'hidden';
  csrf.name = '_token';
  csrf.value = document.querySelector('meta[name="csrf-token"]')?.content || '';
  form.appendChild(csrf);
  document.body.appendChild(form);
  form.submit();
}
window.doLogout = doLogout;

// ── Expose all globals ─────────────────────────────────────────────────────────
Object.assign(window, {
  formatBDT, fmtDate, fmtDateTime,
  toast, toastSuccess, toastError, toastInfo,
  requireAdmin,
  badge, showError, hideAlert, spinner, emptyState, renderPagination, esc,
});
