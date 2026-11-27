@extends('layouts.app')
@section('title', 'Marketplace')
@section('content')
<div class="container">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem">
    <h1 class="page-title" style="margin-bottom:0">🔎 Marketplace</h1>
    <div style="display:flex;gap:0.5rem;flex-wrap:wrap">
      <input class="form-input" id="searchInput" placeholder="Search projects…" style="max-width:200px">
      <select class="form-select" id="catFilter" style="max-width:160px">
        <option value="">All Categories</option>
        <option>Mobile App</option><option>Web App</option><option>Desktop App</option>
        <option>Game</option><option>API</option><option>Other</option>
      </select>
      <button class="btn btn-secondary btn-sm" onclick="loadProjects(1)">Search</button>
    </div>
  </div>
  <div id="projectsGrid"></div>
  <div id="pagination"></div>
</div>

{{-- Apply Modal --}}
<div id="applyModal" class="modal-backdrop modal-hidden">
  <div class="modal-box">
    <p class="modal-title">Apply to Project</p>
    <div id="applyAlert" class="alert alert-error" style="display:none"></div>
    <input type="hidden" id="applyProjectId">
    <div class="form-group">
      <label class="form-label">Your Message</label>
      <textarea class="form-textarea" id="applyMessage" placeholder="Tell the owner about yourself…"></textarea>
    </div>
    <div class="form-group">
      <label class="form-label">Select Device</label>
      <select class="form-select" id="applyDevice"><option value="">— select —</option></select>
    </div>
    <div style="display:flex;gap:0.5rem;justify-content:flex-end;margin-top:1rem">
      <button class="btn btn-secondary" onclick="closeApply()">Cancel</button>
      <button class="btn btn-primary" onclick="submitApply()" id="applyBtn">Apply</button>
    </div>
  </div>
</div>
@endsection
@push('scripts')
<script>
let currentPage = 1;
async function loadProjects(page=1) {
  currentPage = page;
  document.getElementById('projectsGrid').innerHTML = spinner();
  document.getElementById('pagination').innerHTML = '';
  const params = {page, status:'active'};
  const q = document.getElementById('searchInput').value.trim();
  const cat = document.getElementById('catFilter').value;
  if (q) params.search = q;
  if (cat) params.category = cat;
  const res = await api.projects(params);
  if (!res.success) { document.getElementById('projectsGrid').innerHTML = emptyState(res.message); return; }
  const projects = res.data || [];
  if (!projects.length) { document.getElementById('projectsGrid').innerHTML = emptyState('No active projects found.'); return; }
  document.getElementById('projectsGrid').innerHTML = `<div class="grid-cards">${projects.map(projectCard).join('')}</div>`;
  document.getElementById('pagination').innerHTML = renderPagination(res.meta, 'loadProjects');
}
function projectCard(p) {
  return `<div class="card" style="display:flex;flex-direction:column;gap:0.75rem">
    <div style="display:flex;justify-content:space-between;align-items:start">
      <span class="badge badge-blue">${esc(p.category||'General')}</span>${badge(p.status)}
    </div>
    <h3 style="font-size:1rem;font-weight:700;margin:0;line-height:1.3">${esc(p.title)}</h3>
    <p style="font-size:0.85rem;color:#64748b;margin:0;overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical">${esc(p.description||'')}</p>
    <div style="display:flex;justify-content:space-between;font-size:0.82rem;color:#475569">
      <span>💰 <strong>${formatBDT(p.reward_per_tester)}</strong></span>
      <span>👥 ${p.accepted_count||0}/${p.max_testers} testers</span>
    </div>
    <div style="display:flex;justify-content:space-between;font-size:0.82rem;color:#475569">
      <span>📅 ${p.duration_days} days</span>
      <span>by ${esc(p.owner?.name||'Owner')}</span>
    </div>
    <div style="display:flex;gap:0.5rem;margin-top:auto">
      <a href="/marketplace/${p.id}" class="btn btn-ghost btn-sm" style="flex:1;text-align:center">View</a>
      <button class="btn btn-primary btn-sm" style="flex:1" onclick="openApply(${p.id})">Apply</button>
    </div>
  </div>`;
}
async function openApply(projectId) {
  document.getElementById('applyProjectId').value = projectId;
  document.getElementById('applyMessage').value = '';
  hideAlert('applyAlert');
  document.getElementById('applyModal').classList.remove('modal-hidden');
  const devRes = await api.devices();
  const sel = document.getElementById('applyDevice');
  sel.innerHTML = '<option value="">— select —</option>';
  if (devRes.success && devRes.data?.length)
    devRes.data.forEach(d => sel.innerHTML += `<option value="${d.id}">${esc(d.model)} (${d.type})</option>`);
  else sel.innerHTML = '<option value="">No devices — add one in Profile</option>';
}
function closeApply() { document.getElementById('applyModal').classList.add('modal-hidden'); }
document.getElementById('applyModal').addEventListener('click', e => { if(e.target===document.getElementById('applyModal')) closeApply(); });
async function submitApply() {
  const pid = document.getElementById('applyProjectId').value;
  const btn = document.getElementById('applyBtn');
  btn.disabled=true; btn.textContent='Applying…'; hideAlert('applyAlert');
  const res = await api.applyProject(pid, {
    message: document.getElementById('applyMessage').value,
    device_id: document.getElementById('applyDevice').value || undefined,
  });
  if (res.success) { closeApply(); toastSuccess('Application submitted!'); }
  else showError('applyAlert', res.errors ? Object.values(res.errors).flat().join(' ') : res.message);
  btn.disabled=false; btn.textContent='Apply';
}
window.openApply=openApply; window.closeApply=closeApply; window.submitApply=submitApply; window.loadProjects=loadProjects;
loadProjects();
</script>
@endpush
