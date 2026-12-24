/**
 * MicroJob API Client — Vanilla JS
 * Base: /api/v1  •  Bearer token from localStorage (injected by Blade layout on login)
 *
 * NOTE: Page-level auth is handled by Laravel session middleware, NOT by JS.
 * JS only handles API data fetching. 401 means token expired — refresh the page.
 */

const API_BASE = '/api/v1';

function getToken()  { return localStorage.getItem('mj_token'); }
function setToken(t) { localStorage.setItem('mj_token', t); }
function clearToken(){ localStorage.removeItem('mj_token'); }
function getUser()   {
  try { return JSON.parse(localStorage.getItem('mj_user') || 'null'); } catch { return null; }
}
function setUser(u)  { localStorage.setItem('mj_user', JSON.stringify(u)); }
function clearUser() { localStorage.removeItem('mj_user'); }

async function request(method, path, body = null, isFormData = false) {
  const headers = {};
  const token = getToken();
  if (token) headers['Authorization'] = `Bearer ${token}`;
  if (!isFormData) headers['Content-Type'] = 'application/json';
  headers['Accept'] = 'application/json';
  headers['X-Requested-With'] = 'XMLHttpRequest';

  const opts = { method, headers };
  if (body) opts.body = isFormData ? body : JSON.stringify(body);

  try {
    const res = await fetch(API_BASE + path, opts);

    // 401 → token expired; reload page so Laravel session middleware redirects properly
    if (res.status === 401) {
      // Don't clear token or redirect from JS — let the server handle it
      // Just return an error so the page can show a message
      return { success: false, message: 'Session expired. Please refresh the page.', code: 401 };
    }

    // 403 → unauthorized action
    if (res.status === 403) {
      return { success: false, message: 'You are not authorized to perform this action.', code: 403 };
    }

    return await res.json().catch(() => ({ success: false, message: 'Invalid server response.' }));
  } catch (err) {
    return { success: false, message: 'Network error. Please check your connection.' };
  }
}

const api = {
  get:      (path)       => request('GET', path),
  post:     (path, body) => request('POST', path, body),
  patch:    (path, body) => request('PATCH', path, body),
  delete:   (path)       => request('DELETE', path),
  postForm: (path, fd)   => request('POST', path, fd, true),
  patchForm:(path, fd)   => request('PATCH', path, fd, true),

  // ── Auth ────────────────────────────────────────────────────────────────────
  me: () => api.get('/me'),
  register: (data) => api.post('/auth/register', data),
  login: (email, password) => api.post('/auth/login', { email, password }),
  logout: () => api.post('/auth/logout'),
  forgotPassword: (email) => api.post('/auth/forgot-password', { email }),
  registerWorker: (data) => api.post('/auth/register/worker', data),
  registerEmployer: (data) => api.post('/auth/register/employer', data),
  loginWorker: (email, password) => api.post('/auth/login/worker', { email, password }),
  loginEmployer: (email, password) => api.post('/auth/login/employer', { email, password }),

  // ── Projects / Jobs ─────────────────────────────────────────────────────────
  projects:      (p = {}) => api.get('/projects' + toQuery(p)),
  freelancers:   (p = {}) => api.get('/freelancers' + toQuery(p)),
  myProjects:    ()       => api.get('/projects/mine'),
  project:       (id)     => api.get(`/projects/${id}`),
  createProject: (data)   => api.post('/projects', data),
  updateProject: (id, d)  => api.patch(`/projects/${id}`, d),
  submitProject: (id)     => api.post(`/projects/${id}/submit`),
  cancelProject: (id)     => api.post(`/projects/${id}/cancel`),
  deleteProject: (id)     => api.delete(`/projects/${id}`),
  fundProject:   (id)     => api.post(`/projects/${id}/fund`),

  // ── Applications / Proposals ─────────────────────────────────────────────────
  applyProject:        (id, d) => api.post(`/projects/${id}/apply`, d),
  projectApplications: (id)    => api.get(`/projects/${id}/applicants`),
  myApplications:      ()      => api.get('/applications/mine'),
  acceptApplication:   (id)    => api.post(`/applications/${id}/accept`),
  rejectApplication:   (id)    => api.post(`/applications/${id}/reject`),
  withdrawApplication: (id)    => api.post(`/applications/${id}/withdraw`),

  // ── Assignments / Contracts ───────────────────────────────────────────────────
  myAssignments:     ()            => api.get('/assignments/mine'),
  assignment:        (id)          => api.get(`/assignments/${id}`),
  startAssignment:   (id)          => api.post(`/assignments/${id}/start`),
  submitDay:         (aid, did, fd)=> api.postForm(`/assignments/${aid}/days/${did}/submit`, fd),
  requestCompletion: (id)          => api.post(`/assignments/${id}/complete`),
  approveAssignment: (id)          => api.post(`/assignments/${id}/approve`),
  reviewDay:         (aid, did, d) => api.post(`/assignments/${aid}/days/${did}/review`, d),

  // ── Bugs ─────────────────────────────────────────────────────────────────────
  reportBug: (aid, d)         => api.post(`/assignments/${aid}/bugs`, d),
  reviewBug: (_aid, bid, d)   => api.post(`/bugs/${bid}/review`, d),

  // ── Wallet & Withdrawals ──────────────────────────────────────────────────────
  wallet:         () => api.get('/wallet'),
  ledger:         () => api.get('/wallet/transactions'),
  requestWithdraw:(d)=> api.post('/withdrawals', d),
  myWithdrawals:  () => api.get('/withdrawals/mine'),

  // ── Notifications ─────────────────────────────────────────────────────────────
  notifications:  () => api.get('/notifications'),
  markNotifRead:  (id)=> api.patch(`/notifications/${id}/read`),
  markAllRead:    () => api.post('/notifications/read-all'),

  // ── Reviews & Disputes ────────────────────────────────────────────────────────
  submitReview:  (aid, d) => api.post('/reviews', { assignment_id: aid, ...d }),
  myDisputes:    ()       => api.get('/disputes/mine'),
  openDispute:   (d)      => d instanceof FormData
    ? api.postForm('/disputes', d)
    : api.post('/disputes', d),

  // ── Profile & Devices ────────────────────────────────────────────────────────
  updateProfile: (d)  => api.patch('/me', d),
  devices:       ()   => api.get('/me/devices'),
  addDevice:     (d)  => api.post('/me/devices', d),
  deleteDevice:  (id) => api.delete(`/me/devices/${id}`),

  // ── Admin ─────────────────────────────────────────────────────────────────────
  admin: {
    stats:             ()        => api.get('/admin/stats'),
    pendingProjects:   ()        => api.get('/admin/projects?status=pending_approval'),
    approveProject:    (id, n)   => api.post(`/admin/projects/${id}/approve`, { action: 'approve', moderation_notes: n }),
    rejectProject:     (id, n)   => api.post(`/admin/projects/${id}/approve`, { action: 'reject', moderation_notes: n }),
    users:             ()        => api.get('/admin/users'),
    suspendUser:       (id)      => api.post(`/admin/users/${id}/suspend`, { action: 'suspend' }),
    activateUser:      (id)      => api.post(`/admin/users/${id}/suspend`, { action: 'reinstate' }),
    pendingRewards:    ()        => api.get('/admin/rewards'),
    releaseReward:     (id)      => api.post(`/admin/rewards/${id}/release`),
    withdrawals:       ()        => api.get('/admin/withdrawals'),
    processWithdrawal: (id, d)   => api.post(`/admin/withdrawals/${id}/process`, d),
    disputes:          ()        => api.get('/admin/disputes'),
    resolveDispute:    (id, d)   => api.post(`/admin/disputes/${id}/resolve`, d),
  },
};

function toQuery(params) {
  const q = new URLSearchParams(
    Object.fromEntries(Object.entries(params).filter(([, v]) => v !== undefined && v !== null && v !== ''))
  ).toString();
  return q ? '?' + q : '';
}

// ── Expose globals ─────────────────────────────────────────────────────────────
Object.assign(window, { api, getToken, setToken, clearToken, getUser, setUser, clearUser });
