@extends('layouts.app')
@section('title', 'Notifications')
@section('content')
<div class="container">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem">
    <h1 class="page-title" style="margin-bottom:0">🔔 Notifications</h1>
    <button class="btn btn-secondary btn-sm" onclick="markAll()">Mark All Read</button>
  </div>
  <div id="content"></div>
</div>
@endsection
@push('scripts')
<script>
async function load() {
  document.getElementById('content').innerHTML = spinner();
  const res = await api.notifications();
  if (!res.success) { document.getElementById('content').innerHTML = emptyState(res.message); return; }
  const list = res.data || [];
  if (!list.length) { document.getElementById('content').innerHTML = emptyState('All caught up! No notifications.'); return; }
  document.getElementById('content').innerHTML = `<div class="card" style="padding:0">
    ${list.map(n => `
    <div style="padding:1rem;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:start;gap:1rem;background:${n.read_at?'#fff':'#f0f9ff'}">
      <div style="flex:1;min-width:0">
        <p style="margin:0;font-size:0.875rem;font-weight:${n.read_at?'400':'600'}">${esc(n.data?.message || (n.type||'').replace(/.*\\\\/,'').replace(/Notification$/,'') || 'Notification')}</p>
        <p style="margin:0.2rem 0 0;font-size:0.75rem;color:#94a3b8">${fmtDateTime(n.created_at)}</p>
      </div>
      ${!n.read_at ? `<button class="btn btn-ghost btn-sm" onclick="markRead('${n.id}')">Mark Read</button>` : ''}
    </div>`).join('')}
  </div>`;
}
async function markRead(id) { await api.markNotifRead(id); load(); }
async function markAll() { await api.markAllRead(); toastSuccess('All marked as read'); load(); }
window.markRead = markRead; window.markAll = markAll;
load();
</script>
@endpush
