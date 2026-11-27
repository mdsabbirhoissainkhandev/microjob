@extends('layouts.app')
@section('title', 'My Assignments')
@section('content')
<div class="container">
  <h1 class="page-title">📝 My Assignments</h1>
  <div id="content"></div>
</div>
@endsection
@push('scripts')
<script>
async function load() {
  document.getElementById('content').innerHTML = spinner();
  const res = await api.myAssignments();
  if (!res.success) { document.getElementById('content').innerHTML = emptyState(res.message); return; }
  const list = res.data || [];
  if (!list.length) { document.getElementById('content').innerHTML = emptyState('No assignments yet. Apply to a project to get started!'); return; }
  document.getElementById('content').innerHTML = `<div style="display:flex;flex-direction:column;gap:0.75rem">${list.map(a => {
    const pct = a.progress ? Math.round((a.progress.approved_days/a.progress.total_days)*100) : 0;
    return `<div class="card">
      <div style="display:flex;justify-content:space-between;align-items:start;flex-wrap:wrap;gap:0.75rem">
        <div style="flex:1;min-width:0">
          <div style="display:flex;gap:0.5rem;margin-bottom:0.25rem">${badge(a.status)}</div>
          <h3 style="margin:0;font-size:1rem;font-weight:700">${esc(a.project?.title||'Project')}</h3>
          <p style="margin:0.25rem 0 0;font-size:0.82rem;color:#64748b">${fmtDate(a.start_date)} → ${fmtDate(a.end_date)} • Reward: <strong>${formatBDT(a.project?.reward_per_tester)}</strong></p>
          ${a.progress?`<div style="margin-top:0.75rem"><div style="display:flex;justify-content:space-between;font-size:0.78rem;color:#64748b;margin-bottom:0.3rem"><span>${a.progress.approved_days}/${a.progress.total_days} days approved</span><span>${pct}%</span></div><div class="progress-bar"><div class="progress-fill" style="width:${pct}%"></div></div></div>`:''}
        </div>
        <div style="display:flex;gap:0.5rem;flex-direction:column;align-items:flex-end">
          <a href="/assignments/${a.id}" class="btn btn-primary btn-sm">Open</a>
          ${a.status==='active'&&a.progress?.is_completable?`<button class="btn btn-ghost btn-sm" onclick="reqCompletion(${a.id})">Request Completion</button>`:''}
        </div>
      </div>
    </div>`;
  }).join('')}`;
}
async function reqCompletion(id){const r=await api.requestCompletion(id);if(r.success){toastSuccess('Completion requested!');load();}else toastError(r.message);}
window.reqCompletion=reqCompletion;
load();
</script>
@endpush
