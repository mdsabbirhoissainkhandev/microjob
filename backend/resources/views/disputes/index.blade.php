@extends('layouts.app')
@section('title', 'Disputes')
@section('content')
<div class="container">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem">
    <h1 class="page-title" style="margin-bottom:0">⚖️ Disputes</h1>
    <button class="btn btn-primary" onclick="document.getElementById('openModal').classList.remove('modal-hidden')">Open Dispute</button>
  </div>
  <div id="content"></div>
</div>

{{-- Open Dispute Modal --}}
<div id="openModal" class="modal-backdrop modal-hidden">
  <div class="modal-box">
    <p class="modal-title">Open a Dispute</p>
    <div id="openAlert" class="alert alert-error" style="display:none"></div>
    <div class="form-group"><label class="form-label">Project ID *</label>
      <input class="form-input" type="number" id="dProjectId" placeholder="Project ID"></div>
    <div class="form-group"><label class="form-label">Assignment ID (optional)</label>
      <input class="form-input" type="number" id="dAssignmentId" placeholder="Assignment ID"></div>
    <div class="form-group"><label class="form-label">Reason *</label>
      <input class="form-input" id="dReason" placeholder="Brief reason…"></div>
    <div class="form-group"><label class="form-label">Description *</label>
      <textarea class="form-textarea" id="dDesc"></textarea></div>
    <div class="form-group"><label class="form-label">Freeze Reward?</label>
      <select class="form-select" id="dFreeze"><option value="0">No</option><option value="1">Yes</option></select></div>
    <div style="display:flex;gap:0.5rem;justify-content:flex-end;margin-top:1rem">
      <button class="btn btn-secondary" onclick="document.getElementById('openModal').classList.add('modal-hidden')">Cancel</button>
      <button class="btn btn-primary" onclick="doOpenDispute()" id="openBtn">Submit</button>
    </div>
  </div>
</div>
@endsection
@push('scripts')
<script>
async function load() {
  document.getElementById('content').innerHTML = spinner();
  const res = await api.myDisputes();
  if (!res.success) { document.getElementById('content').innerHTML = emptyState(res.message); return; }
  const list = res.data || [];
  if (!list.length) { document.getElementById('content').innerHTML = emptyState('No disputes opened.'); return; }
  document.getElementById('content').innerHTML = `<div style="display:flex;flex-direction:column;gap:0.75rem">${list.map(d => `
    <div class="card">
      <div style="display:flex;justify-content:space-between;align-items:start;flex-wrap:wrap;gap:0.5rem">
        <div>
          <div style="display:flex;gap:0.4rem;margin-bottom:0.3rem">${badge(d.status)}${d.freeze_reward?'<span class="badge badge-red">Frozen</span>':''}</div>
          <h3 style="margin:0;font-size:0.95rem;font-weight:700">${esc(d.reason)}</h3>
          <p style="margin:0.2rem 0 0;font-size:0.82rem;color:#64748b">Project #${d.project_id}${d.assignment_id?' • Assignment #'+d.assignment_id:''} • ${fmtDate(d.created_at)}</p>
          <p style="margin:0.4rem 0 0;font-size:0.82rem">${esc(d.description)}</p>
          ${d.resolution?`<p style="margin:0.3rem 0 0;font-size:0.82rem;color:#059669;font-weight:600">Resolution: ${d.resolution}${d.resolution_notes?' — '+esc(d.resolution_notes):''}</p>`:''}
        </div>
      </div>
    </div>`).join('')}</div>`;
}
async function doOpenDispute() {
  const btn = document.getElementById('openBtn');
  btn.disabled = true; btn.textContent = 'Submitting…';
  const res = await api.openDispute({
    project_id:    parseInt(document.getElementById('dProjectId').value),
    assignment_id: parseInt(document.getElementById('dAssignmentId').value) || undefined,
    reason:        document.getElementById('dReason').value,
    description:   document.getElementById('dDesc').value,
    freeze_reward: document.getElementById('dFreeze').value === '1',
  });
  if (res.success) {
    document.getElementById('openModal').classList.add('modal-hidden');
    toastSuccess('Dispute submitted'); load();
  } else showError('openAlert', res.errors ? Object.values(res.errors).flat().join(' ') : res.message);
  btn.disabled = false; btn.textContent = 'Submit';
}
window.doOpenDispute = doOpenDispute;
load();
</script>
@endpush
