const API_BASE = '/api/v1';

const getToken = () => localStorage.getItem('mj_token');
const setToken = (token) => localStorage.setItem('mj_token', token);
const clearToken = () => localStorage.removeItem('mj_token');
const getUser = () => {
  try {
    return JSON.parse(localStorage.getItem('mj_user') || 'null');
  } catch {
    return null;
  }
};
const setUser = (user) => localStorage.setItem('mj_user', JSON.stringify(user));
const clearUser = () => localStorage.removeItem('mj_user');

async function request(method, path, body = null) {
  const headers = {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  };
  const token = getToken();
  if (token) headers.Authorization = `Bearer ${token}`;

  try {
    const response = await fetch(API_BASE + path, {
      method,
      headers,
      body: body ? JSON.stringify(body) : undefined,
    });
    const data = await response.json().catch(() => ({
      success: false,
      message: 'Invalid server response.',
    }));

    if (response.status === 401) {
      clearToken();
      clearUser();
      window.location.href = '/frontend/login/worker.html';
    }

    return data;
  } catch {
    return {
      success: false,
      message: 'Unable to reach the Laravel API.',
    };
  }
}

const api = {
  get: (path) => request('GET', path),
  post: (path, body) => request('POST', path, body),
  projects: (params = {}) => api.get('/projects?' + new URLSearchParams(params).toString()),
  registerWorker: (data) => api.post('/auth/register/worker', data),
  registerEmployer: (data) => api.post('/auth/register/employer', data),
  loginWorker: (email, password) => api.post('/auth/login/worker', { email, password }),
  loginEmployer: (email, password) => api.post('/auth/login/employer', { email, password }),
  me: () => api.get('/me'),
};

Object.assign(window, {
  api,
  getToken,
  setToken,
  clearToken,
  getUser,
  setUser,
  clearUser,
});
