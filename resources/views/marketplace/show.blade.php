@extends('layouts.app')
@section('title', 'Project Detail')
@section('content')
<div class="container">
  <div style="margin-bottom:1rem"><a href="{{ url('/marketplace') }}" style="color:#0284c7;font-size:0.875rem">← Back to Marketplace</a></div>
  <div id="content"></div>
</div>
{{-- Apply Modal --}}
<div id="applyModal" class="modal-backdrop modal-hidden">
  <div class="modal-box">
    <p class="modal-title">Apply to Project</p>
    <div id="applyAlert" class="alert alert-error" style="display:none"></div>
    <div class="form-group">
      <label class="form-label">Your Message</label>
      <textarea class="form-textarea" id="applyMessage" placeholder="Describe your experience…"></textarea>
    </div>
    <div class="form-group">
      <label class="form-label">Select Device</label>
      <select class="form-select" id="applyDevice"><option value="">— select —</option></select>
    </div>
    <div style="display:flex;gap:0.5rem;justify-content:flex-end;margin-top:1rem">
      <button class="btn btn-secondary" onclick="document.getElementById('applyModal').classList.add('modal-hidden')">Cancel</button>
      <button class="btn btn-primary" onclick="submitApply()" id="applyBtn">Apply</button>
    </div>
  </div>
</div>
@endsection
@push('scripts')
<script>
const projectId = {{ $projectId }};
async function load() {
  document.getElementById('content').innerHTML = spinner();
  const res = await api.project(projectId);
  if (!res.success) { document.getElementById('content').innerHTML = emptyState(res.message); return; }
  const p = res.data;
  const user = getUser();
  const isOwner = user && user.id === p.owner?.id;
  document.title = p.title + ' — MicroJob';
  document.getElementById('content').innerHTML = `
    <div class="card" style="margin-bottom:1.25rem">
      <div style="display:flex;justify-content:space-between;align-items:start;flex-wrap:wrap;gap:0.75rem;margin-bottom:1rem">
        <div>
          <span class="badge badge-blue" style="margin-bottom:0.5rem">${esc(p.category||'General')}</span>
          <h1 style="font-size:1.5rem;font-weight:800;margin:0">${esc(p.title)}</h1>
          <p style="color:#64748b;font-size:0.875rem;margin:0.25rem 0 0">by ${esc(p.owner?.name||'')} • ${fmtDate(p.created_at)}</p>
        </div>
        <div>${badge(p.status)}</div>
      </div>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:1rem;padding:1rem;background:#f8fafc;border-radius:0.5rem;margin-bottom:1rem">
        <div style="text-align:center"><div style="font-size:1.3rem;font-weight:800;color:#0369a1">${formatBDT(p.reward_per_tester)}</div><div style="font-size:0.75rem;color:#64748b">Reward / Tester</div></div>
        <div style="text-align:center"><div style="font-size:1.3rem;font-weight:800;color:#059669">${formatBDT(p.budget)}</div><div style="font-size:0.75rem;color:#64748b">Total Budget</div></div>
        <div style="text-align:center"><div style="font-size:1.3rem;font-weight:800">${p.accepted_count||0}/${p.max_testers}</div><div style="font-size:0.75rem;color:#64748b">Testers</div></div>
        <div style="text-align:center"><div style="font-size:1.3rem;font-weight:800">${p.duration_days}</div><div style="font-size:0.75rem;color:#64748b">Days</div></div>
      </div>
      <h3 style="font-weight:700;margin-bottom:0.5rem">Description</h3>
      <p style="color:#374151;line-height:1.6;white-space:pre-wrap">${esc(p.description||'')}</p>
      ${p.requirements ? `<h3 style="font-weight:700;margin-top:1rem;margin-bottom:0.5rem">Requirements</h3><p style="color:#374151;line-height:1.6;white-space:pre-wrap">${esc(p.requirements)}</p>` : ''}
      <div style="display:flex;gap:0.75rem;margin-top:1.25rem;flex-wrap:wrap">
        ${!isOwner && p.status==='active' ? `<button class="btn btn-primary" onclick="openApply()">Apply Now</button>` : ''}
        ${isOwner ? `<a href="/my-projects/${p.id}/applicants" class="btn btn-ghost">View Applicants</a>` : ''}
        ${isOwner && p.status==='draft' ? `<button class="btn btn-primary" onclick="fundProject()">Fund Project</button>` : ''}
      </div>
    </div>`;
}
async function openApply() {
  document.getElementById('applyMessage').value = ''; hideAlert('applyAlert');
  document.getElementById('applyModal').classList.remove('modal-hidden');
  const devRes = await api.devices();
  const sel = document.getElementById('applyDevice');
  sel.innerHTML = '<option value="">— select —</option>';
  if (devRes.success) devRes.data?.forEach(d => sel.innerHTML += `<option value="${d.id}">${esc(d.model)}</option>`);
}
async function submitApply() {
  const btn = document.getElementById('applyBtn');
  btn.disabled=true; btn.textContent='Applying…';
  const res = await api.applyProject(projectId, {
    message: document.getElementById('applyMessage').value,
    device_id: document.getElementById('applyDevice').value || undefined,
  });
  if (res.success) { document.getElementById('applyModal').classList.add('modal-hidden'); toastSuccess('Application submitted!'); }
  else showError('applyAlert', res.errors ? Object.values(res.errors).flat().join(' ') : res.message);
  btn.disabled=false; btn.textContent='Apply';
}
async function fundProject() {
  const res = await api.fundProject(projectId);
  if (res.success && res.data?.payment_url) window.location.href = res.data.payment_url;
  else toastError(res.message || 'Could not initiate payment');
}
window.openApply=openApply; window.submitApply=submitApply; window.fundProject=fundProject;
load();
</script>
@endpush
