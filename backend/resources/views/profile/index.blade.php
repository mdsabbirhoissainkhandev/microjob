@extends('layouts.app')
@section('title', 'Profile')
@section('content')
<div class="container" style="max-width:720px">
  <h1 class="page-title">👤 Profile</h1>
  <div id="profileCard" style="margin-bottom:1.25rem"></div>

  <div class="card" style="margin-bottom:1.25rem">
    <h2 style="font-size:1rem;font-weight:700;margin-bottom:1rem">Edit Profile</h2>
    <div id="profileAlert" class="alert" style="display:none"></div>
    <form id="profileForm">
      <div class="form-group"><label class="form-label">Name</label><input class="form-input" id="pName"></div>
      <div class="form-group"><label class="form-label">Country</label><input class="form-input" id="pCountry"></div>
      <div class="form-group"><label class="form-label">Bio</label><textarea class="form-textarea" id="pBio"></textarea></div>
      <div class="form-group"><label class="form-label">Skills (comma separated)</label><input class="form-input" id="pSkills" placeholder="Android, iOS, Web, QA"></div>
      <div class="form-group"><label class="form-label">Experience</label><input class="form-input" id="pExperience" placeholder="3 years QA testing…"></div>
      <button class="btn btn-primary" type="submit" id="profileBtn">Save Changes</button>
    </form>
  </div>

  <div class="card">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem">
      <h2 style="font-size:1rem;font-weight:700;margin:0">📱 My Devices</h2>
      <button class="btn btn-primary btn-sm" onclick="document.getElementById('addDeviceModal').classList.remove('modal-hidden')">+ Add Device</button>
    </div>
    <div id="devicesGrid"></div>
  </div>
</div>

{{-- Add Device Modal --}}
<div id="addDeviceModal" class="modal-backdrop modal-hidden">
  <div class="modal-box">
    <p class="modal-title">Add Device</p>
    <div id="devAlert" class="alert alert-error" style="display:none"></div>
    <div class="form-group"><label class="form-label">Type *</label>
      <select class="form-select" id="devType">
        <option value="phone">Phone</option><option value="tablet">Tablet</option>
        <option value="desktop">Desktop</option><option value="other">Other</option>
      </select></div>
    <div class="form-group"><label class="form-label">Model *</label><input class="form-input" id="devModel" placeholder="Samsung Galaxy S24" required></div>
    <div class="form-group"><label class="form-label">OS Version *</label><input class="form-input" id="devOS" placeholder="Android 14" required></div>
    <div style="display:flex;gap:0.5rem;justify-content:flex-end;margin-top:1rem">
      <button class="btn btn-secondary" onclick="document.getElementById('addDeviceModal').classList.add('modal-hidden')">Cancel</button>
      <button class="btn btn-primary" onclick="addDevice()" id="addDevBtn">Add</button>
    </div>
  </div>
</div>
@endsection
@push('scripts')
<script>
async function load() {
  const [meRes, devRes] = await Promise.all([api.me(), api.devices()]);
  if (meRes.success) {
    const u = meRes.data; setUser(u);
    document.getElementById('profileCard').innerHTML = `
    <div class="card" style="display:flex;align-items:center;gap:1.25rem;flex-wrap:wrap">
      <div style="width:64px;height:64px;border-radius:50%;background:#dbeafe;display:flex;align-items:center;justify-content:center;font-size:1.75rem">
        ${u.avatar ? `<img src="${esc(u.avatar)}" style="width:64px;height:64px;border-radius:50%;object-fit:cover">` : '👤'}
      </div>
      <div>
        <h2 style="margin:0;font-size:1.1rem;font-weight:700">${esc(u.name)}</h2>
        <p style="margin:0;color:#64748b;font-size:0.875rem">${esc(u.email)} • ${badge(u.status)} • <span class="badge badge-purple">${u.role}</span></p>
        <p style="margin:0.3rem 0 0;font-size:0.82rem;color:#64748b">Member since ${fmtDate(u.created_at)}</p>
      </div>
    </div>`;
    document.getElementById('pName').value       = u.name || '';
    document.getElementById('pCountry').value    = u.country || '';
    document.getElementById('pBio').value        = u.bio || '';
    document.getElementById('pSkills').value     = (u.skills || []).join(', ');
    document.getElementById('pExperience').value = u.experience || '';
    // Update navbar name
    const navName = document.getElementById('navName');
    if (navName) navName.textContent = u.name;
  }
  if (devRes.success) {
    const devs = devRes.data || [];
    document.getElementById('devicesGrid').innerHTML = devs.length
      ? `<div class="grid-cards">${devs.map(d => `
          <div style="border:1px solid #e2e8f0;border-radius:0.5rem;padding:0.75rem;display:flex;justify-content:space-between;align-items:center">
            <div><strong style="font-size:0.875rem">${esc(d.model)}</strong><div style="font-size:0.78rem;color:#64748b">${esc(d.type)} • ${esc(d.os_version)}</div></div>
            <button class="btn btn-danger btn-sm" onclick="removeDevice(${d.id})">Remove</button>
          </div>`).join('')}</div>`
      : emptyState('No devices. Add one to apply for projects.');
  }
}
document.getElementById('profileForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const btn = document.getElementById('profileBtn'); btn.disabled = true; btn.textContent = 'Saving…';
  const skills = document.getElementById('pSkills').value.split(',').map(s => s.trim()).filter(Boolean);
  const res = await api.updateProfile({
    name: document.getElementById('pName').value, country: document.getElementById('pCountry').value,
    bio: document.getElementById('pBio').value, skills, experience: document.getElementById('pExperience').value,
  });
  const alertEl = document.getElementById('profileAlert');
  if (res.success) {
    setUser(res.data); alertEl.className = 'alert alert-success'; alertEl.textContent = 'Profile updated!'; alertEl.style.display = 'block';
    setTimeout(() => hideAlert('profileAlert'), 3000);
  } else { alertEl.className = 'alert alert-error'; alertEl.textContent = res.message || 'Failed'; alertEl.style.display = 'block'; }
  btn.disabled = false; btn.textContent = 'Save Changes';
});
async function addDevice() {
  const btn = document.getElementById('addDevBtn'); btn.disabled = true; btn.textContent = 'Adding…';
  const res = await api.addDevice({ type: document.getElementById('devType').value, model: document.getElementById('devModel').value, os_version: document.getElementById('devOS').value });
  if (res.success) { document.getElementById('addDeviceModal').classList.add('modal-hidden'); toastSuccess('Device added!'); load(); }
  else showError('devAlert', res.message);
  btn.disabled = false; btn.textContent = 'Add';
}
async function removeDevice(id) {
  if (!confirm('Remove this device?')) return;
  const res = await api.deleteDevice(id);
  if (res.success) { toastSuccess('Device removed'); load(); } else toastError(res.message);
}
window.addDevice = addDevice; window.removeDevice = removeDevice;
load();
</script>
@endpush
