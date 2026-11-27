@extends('layouts.app')
@section('title', 'My Applications')
@section('content')
<div class="container">
  <h1 class="page-title">📨 My Applications</h1>
  <div id="content"></div>
</div>
@endsection
@push('scripts')
<script>
async function load() {
  document.getElementById('content').innerHTML = spinner();
  const res = await api.myApplications();
  if (!res.success) { document.getElementById('content').innerHTML = emptyState(res.message); return; }
  const list = res.data || [];
  if (!list.length) { document.getElementById('content').innerHTML = emptyState('You have not applied to any projects yet.'); return; }
  document.getElementById('content').innerHTML = `<div style="display:flex;flex-direction:column;gap:0.75rem">${list.map(a => {
    const p = a.project || {};
    return `<div class="card">
      <div style="display:flex;justify-content:space-between;align-items:start;flex-wrap:wrap;gap:0.75rem">
        <div>
          <div style="display:flex;gap:0.5rem;margin-bottom:0.25rem">${badge(a.status)}</div>
          <h3 style="margin:0;font-size:1rem;font-weight:700">${esc(p.title||'Project')}</h3>
          <p style="margin:0.25rem 0 0;font-size:0.82rem;color:#64748b">Reward: <strong>${formatBDT(p.reward_per_tester)}</strong> • Applied: ${fmtDate(a.created_at)}</p>
          ${a.message?`<p style="margin:0.5rem 0 0;font-size:0.82rem;font-style:italic">"${esc(a.message)}"</p>`:''}
        </div>
        <div style="display:flex;gap:0.5rem">
          <a href="/marketplace/${p.id}" class="btn btn-ghost btn-sm">View</a>
          ${a.status==='pending'?`<button class="btn btn-secondary btn-sm" onclick="withdraw(${a.id})">Withdraw</button>`:''}
        </div>
      </div>
    </div>`;
  }).join('')}</div>`;
}
async function withdraw(id) {
  if(!confirm('Withdraw this application?')) return;
  const r = await api.withdrawApplication(id);
  if(r.success){toastSuccess('Withdrawn');load();}else toastError(r.message);
}
window.withdraw=withdraw;
load();
</script>
@endpush
