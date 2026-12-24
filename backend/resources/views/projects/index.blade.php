@extends('layouts.app')
@section('title', 'My Projects')
@section('content')
<div class="container">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem">
    <h1 class="page-title" style="margin-bottom:0">📁 My Projects</h1>
    <a href="{{ url('/my-projects/create') }}" class="btn btn-primary">+ New Project</a>
  </div>
  <div id="content"></div>
</div>
{{-- Edit Modal --}}
<div id="editModal" class="modal-backdrop modal-hidden">
  <div class="modal-box">
    <p class="modal-title">Edit Project</p>
    <div id="editAlert" class="alert alert-error" style="display:none"></div>
    <input type="hidden" id="editId">
    <div class="form-group"><label class="form-label">Title</label><input class="form-input" id="editTitle"></div>
    <div class="form-group"><label class="form-label">Description</label><textarea class="form-textarea" id="editDesc"></textarea></div>
    <div class="form-group"><label class="form-label">Requirements</label><textarea class="form-textarea" id="editReqs" style="min-height:70px"></textarea></div>
    <div style="display:flex;gap:0.5rem;justify-content:flex-end;margin-top:1rem">
      <button class="btn btn-secondary" onclick="closeEdit()">Cancel</button>
      <button class="btn btn-primary" onclick="saveEdit()" id="editBtn">Save</button>
    </div>
  </div>
</div>
@endsection
@push('scripts')
<script>
async function load() {
  document.getElementById('content').innerHTML = spinner();
  const res = await api.myProjects();
  if (!res.success) { document.getElementById('content').innerHTML = emptyState(res.message); return; }
  const list = res.data || [];
  if (!list.length) { document.getElementById('content').innerHTML = emptyState('No projects yet. Create one!'); return; }
  document.getElementById('content').innerHTML = `<div style="display:flex;flex-direction:column;gap:1rem">${list.map(row).join('')}</div>`;
}
function row(p) {
  return `<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:start;flex-wrap:wrap;gap:0.75rem">
      <div style="flex:1;min-width:0">
        <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;margin-bottom:0.3rem">${badge(p.status)}<span class="badge badge-gray">${esc(p.category)}</span></div>
        <h3 style="font-size:1rem;font-weight:700;margin:0 0 0.25rem">${esc(p.title)}</h3>
        <p style="font-size:0.82rem;color:#64748b;margin:0">Budget: <strong>${formatBDT(p.budget)}</strong> • Reward: <strong>${formatBDT(p.reward_per_tester)}</strong> • ${p.accepted_count||0}/${p.max_testers} testers • ${p.applicant_count||0} applications</p>
      </div>
      <div style="display:flex;gap:0.5rem;flex-wrap:wrap">
        ${p.status==='draft' ? `<button class="btn btn-ghost btn-sm" onclick='openEdit(${JSON.stringify(p)})'>Edit</button><button class="btn btn-primary btn-sm" onclick="submitProject(${p.id})">Submit for Approval</button>` : ''}
        <a href="/my-projects/${p.id}/applicants" class="btn btn-secondary btn-sm">Applicants</a>
        ${(p.status==='draft'||p.status==='cancelled') ? `<button class="btn btn-danger btn-sm" onclick="deleteProject(${p.id})">Delete</button>` : ''}
      </div>
    </div>
  </div>`;
}
function openEdit(p) {
  document.getElementById('editId').value=p.id; document.getElementById('editTitle').value=p.title;
  document.getElementById('editDesc').value=p.description; document.getElementById('editReqs').value=p.requirements||'';
  hideAlert('editAlert'); document.getElementById('editModal').classList.remove('modal-hidden');
}
function closeEdit() { document.getElementById('editModal').classList.add('modal-hidden'); }
async function saveEdit() {
  const btn=document.getElementById('editBtn'); btn.disabled=true; btn.textContent='Saving…';
  const res = await api.updateProject(document.getElementById('editId').value, {
    title: document.getElementById('editTitle').value,
    description: document.getElementById('editDesc').value,
    requirements: document.getElementById('editReqs').value,
  });
  if (res.success) { closeEdit(); toastSuccess('Updated!'); load(); }
  else showError('editAlert', res.message||'Failed');
  btn.disabled=false; btn.textContent='Save';
}
async function submitProject(id) {
  const res = await api.submitProject(id);
  if (res.success) { toastSuccess('Submitted for approval!'); load(); }
  else toastError(res.message||'Could not submit project');
}
async function deleteProject(id) {
  if(!confirm('Delete this project?')) return;
  const res = await api.deleteProject(id);
  if(res.success){toastSuccess('Deleted');load();}else toastError(res.message);
}
window.openEdit=openEdit;window.closeEdit=closeEdit;window.saveEdit=saveEdit;window.submitProject=submitProject;window.deleteProject=deleteProject;
load();
</script>
@endpush
