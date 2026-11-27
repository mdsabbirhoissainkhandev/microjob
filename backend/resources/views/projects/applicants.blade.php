@extends('layouts.app')
@section('title', 'Applicants')
@section('content')
<div class="container">
  <div style="margin-bottom:1rem"><a href="{{ url('/my-projects') }}" style="color:#0284c7;font-size:0.875rem">← My Projects</a></div>
  <h1 class="page-title" id="pageTitle">📋 Applicants</h1>
  <div id="content"></div>
</div>
@endsection
@push('scripts')
<script>
const projectId = {{ $projectId }};
async function load() {
  document.getElementById('content').innerHTML = spinner();
  const [projRes, appRes] = await Promise.all([api.project(projectId), api.projectApplications(projectId)]);
  if (projRes.success) document.getElementById('pageTitle').textContent = `📋 Applicants — ${projRes.data.title}`;
  if (!appRes.success) { document.getElementById('content').innerHTML = emptyState(appRes.message); return; }
  const apps = appRes.data || [];
  if (!apps.length) { document.getElementById('content').innerHTML = emptyState('No applications yet.'); return; }
  document.getElementById('content').innerHTML = `
  <div class="card table-wrap">
    <table>
      <thead><tr><th>Tester</th><th>Device</th><th>Message</th><th>Status</th><th>Applied</th><th>Action</th></tr></thead>
      <tbody>${apps.map(a => `
        <tr>
          <td><strong>${esc(a.tester?.name||'')}</strong><br><span style="font-size:0.75rem;color:#64748b">${esc(a.tester?.email||'')}</span></td>
          <td style="font-size:0.82rem">${a.device?`${esc(a.device.model)}<br>${esc(a.device.type)} / ${esc(a.device.os_version)}`:'—'}</td>
          <td style="font-size:0.82rem;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="${esc(a.message||'')}">${esc(a.message||'—')}</td>
          <td>${badge(a.status)}</td>
          <td style="font-size:0.82rem">${fmtDate(a.created_at)}</td>
          <td style="display:flex;gap:0.3rem">${a.status==='pending'?`<button class="btn btn-primary btn-sm" onclick="accept(${a.id})">Accept</button><button class="btn btn-danger btn-sm" onclick="reject(${a.id})">Reject</button>`:'—'}</td>
        </tr>`).join('')}
      </tbody>
    </table>
  </div>`;
}
async function accept(id){const r=await api.acceptApplication(id);if(r.success){toastSuccess('Accepted — assignment created');load();}else toastError(r.message);}
async function reject(id){const r=await api.rejectApplication(id);if(r.success){toastSuccess('Rejected');load();}else toastError(r.message);}
window.accept=accept;window.reject=reject;
load();
</script>
@endpush
