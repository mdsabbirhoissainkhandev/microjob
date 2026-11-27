/**
 * MicroJob API Client — Vanilla JS
 * Base: /api/v1  •  Bearer token from localStorage
 */

const API_BASE = '/api/v1';

function getToken() { return localStorage.getItem('mj_token'); }
function setToken(t) { localStorage.setItem('mj_token', t); }
function clearToken() { localStorage.removeItem('mj_token'); }
function getUser()  { try { return JSON.parse(localStorage.getItem('mj_user') || 'null'); } catch { return null; } }
function setUser(u) { localStorage.setItem('mj_user', JSON.stringify(u)); }
function clearUser(){ localStorage.removeItem('mj_user'); }

async function request(method, path, body = null, isFormData = false) {
  const headers = {};
  const token = getToken();
  if (token) headers['Authorization'] = `Bearer ${token}`;
  if (!isFormData) headers['Content-Type'] = 'application/json';
  headers['Accept'] = 'application/json';

  const opts = { method, headers };
  if (body) opts.body = isFormData ? body : JSON.stringify(body);

  const res = await fetch(API_BASE + path, opts);

  if (res.status === 401) {
    clearToken(); clearUser();
    if (!window.location.pathname.endsWith('login.html') && !window.location.pathname === '/') {
      window.location.href = '/frontend/pages/login.html';
    }
    return { success: false, message: 'Unauthenticated.' };
  }

  const data = await res.json().catch(() => ({ success: false, message: 'Invalid server response' }));
  return data;
}

const api = {
  get:    (path)        => request('GET', path),
  post:   (path, body)  => request('POST', path, body),
  patch:  (path, body)  => request('PATCH', path, body),
  delete: (path)        => request('DELETE', path),
  postForm: (path, fd)  => request('POST', path, fd, true),
  patchForm:(path, fd)  => request('PATCH', path, fd, true),

  // Auth
  login:    (email, password)        => api.post('/auth/login', { email, password }),
  register: (data)                   => api.post('/auth/register', data),
  logout:   ()                       => api.post('/auth/logout'),
  me:       ()                       => api.get('/me'),

  // Projects
  projects:        (params = {})     => api.get('/projects' + toQuery(params)),
  myProjects:      ()                => api.get('/projects/mine'),
  project:         (id)              => api.get(`/projects/${id}`),
  createProject:   (data)            => api.post('/projects', data),
  updateProject:   (id, data)        => api.patch(`/projects/${id}`, data),
  deleteProject:   (id)              => api.delete(`/projects/${id}`),
  fundProject:     (id)              => api.post(`/projects/${id}/fund`),

  // Applications
  applyProject:       (id, data)     => api.post(`/projects/${id}/applications`, data),
  projectApplications:(id)           => api.get(`/projects/${id}/applications`),
  myApplications:     ()             => api.get('/applications/mine'),
  acceptApplication:  (id)           => api.patch(`/applications/${id}/accept`),
  rejectApplication:  (id)           => api.patch(`/applications/${id}/reject`),
  withdrawApplication:(id)           => api.patch(`/applications/${id}/withdraw`),

  // Assignments
  myAssignments:         ()          => api.get('/assignments/mine'),
  assignment:            (id)        => api.get(`/assignments/${id}`),
  submitDay:             (aid, did, fd) => api.postForm(`/assignments/${aid}/days/${did}/submit`, fd),
  requestCompletion:     (id)        => api.post(`/assignments/${id}/request-completion`),
  approveAssignment:     (id)        => api.patch(`/assignments/${id}/approve`),
  rejectAssignment:      (id, r)     => api.patch(`/assignments/${id}/reject`, { reason: r }),
  reviewDay:             (aid, did, data) => api.patch(`/assignments/${aid}/days/${did}/review`, data),

  // Bugs
  reportBug:   (aid, data)           => api.post(`/assignments/${aid}/bugs`, data),
  assignmentBugs:(aid)               => api.get(`/assignments/${aid}/bugs`),
  reviewBug:   (aid, bid, data)      => api.patch(`/assignments/${aid}/bugs/${bid}/review`, data),

  // Wallet
  wallet:          ()                => api.get('/wallet'),
  ledger:          ()                => api.get('/wallet/ledger'),
  requestWithdraw: (data)            => api.post('/wallet/withdraw', data),
  myWithdrawals:   ()                => api.get('/wallet/withdrawals'),

  // Notifications
  notifications:   ()                => api.get('/notifications'),
  markNotifRead:   (id)              => api.patch(`/notifications/${id}/read`),
  markAllRead:     ()                => api.post('/notifications/read-all'),

  // Reviews
  submitReview:    (aid, data)       => api.post(`/assignments/${aid}/review`, data),

  // Disputes
  myDisputes:      ()                => api.get('/disputes'),
  openDispute:     (data)            => api.post('/disputes', data),
  dispute:         (id)              => api.get(`/disputes/${id}`),

  // Profile / Devices
  updateProfile:   (data)            => api.patch('/profile', data),
  devices:         ()                => api.get('/devices'),
  addDevice:       (data)            => api.post('/devices', data),
  deleteDevice:    (id)              => api.delete(`/devices/${id}`),

  // Admin
  admin: {
    stats:              ()           => api.get('/admin/stats'),
    pendingProjects:    ()           => api.get('/admin/projects/pending'),
    approveProject:     (id, notes)  => api.patch(`/admin/projects/${id}/approve`, { notes }),
    rejectProject:      (id, notes)  => api.patch(`/admin/projects/${id}/reject`, { notes }),
    users:              ()           => api.get('/admin/users'),
    suspendUser:        (id)         => api.patch(`/admin/users/${id}/suspend`),
    activateUser:       (id)         => api.patch(`/admin/users/${id}/activate`),
    pendingRewards:     ()           => api.get('/admin/rewards/pending'),
    releaseReward:      (id)         => api.patch(`/admin/rewards/${id}/release`),
    withdrawals:        ()           => api.get('/admin/withdrawals'),
    processWithdrawal:  (id, data)   => api.patch(`/admin/withdrawals/${id}/process`, data),
    disputes:           ()           => api.get('/admin/disputes'),
    resolveDispute:     (id, data)   => api.patch(`/admin/disputes/${id}/resolve`, data),
  },
};

function toQuery(params) {
  const q = new URLSearchParams(params).toString();
  return q ? '?' + q : '';
}

// Expose globals
window.api      = api;
window.getToken = getToken;
window.setToken = setToken;
window.clearToken = clearToken;
window.getUser  = getUser;
window.setUser  = setUser;
window.clearUser= clearUser;
