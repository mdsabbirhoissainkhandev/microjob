@extends('layouts.dashboard')
@section('title', 'Admin Panel')
@section('content')
<div class="container">
  <h1 class="page-title">🛡️ Admin Panel</h1>

  {{-- Stats --}}
  <div id="statsRow" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:1rem;margin-bottom:1.5rem"></div>

  {{-- Tabs --}}
  <div style="display:flex;gap:0.4rem;flex-wrap:wrap;margin-bottom:1.25rem">
    <button class="btn btn-primary btn-sm"   onclick="showTab('projects')">Projects</button>
    <button class="btn btn-secondary btn-sm" onclick="showTab('rewards')">Rewards</button>
    <button class="btn btn-secondary btn-sm" onclick="showTab('withdrawals')">Withdrawals</button>
    <button class="btn btn-secondary btn-sm" onclick="showTab('users')">Users</button>
    <button class="btn btn-secondary btn-sm" onclick="showTab('disputes')">Disputes</button>
  </div>
  <div id="tabContent"></div>
</div>

{{-- Reject Project Modal --}}
<div id="rejectProjModal" class="modal-backdrop modal-hidden">
  <div class="modal-box">
    <p class="modal-title">Reject Project</p>
    <div class="form-group"><label class="form-label">Notes / Reason *</label><textarea class="form-textarea" id="rejectNotes"></textarea></div>
    <input type="hidden" id="rejectProjId">
    <div style="display:flex;gap:0.5rem;justify-content:flex-end;margin-top:1rem">
      <button class="btn btn-secondary" onclick="document.getElementById('rejectProjModal').classList.add('modal-hidden')">Cancel</button>
      <button class="btn btn-danger" onclick="doRejectProject()">Reject</button>
    </div>
  </div>
</div>

{{-- Resolve Dispute Modal --}}
<div id="resolveDisputeModal" class="modal-backdrop modal-hidden">
  <div class="modal-box">
    <p class="modal-title">Resolve Dispute</p>
    <input type="hidden" id="resolveDisputeId">
    <div class="form-group"><label class="form-label">Resolution *</label>
      <select class="form-select" id="resolveType">
        <option value="release">Release (to tester)</option>
        <option value="refund">Refund (to owner)</option>
        <option value="split">Split 50/50</option>
        <option value="dismissed">Dismissed</option>
      </select></div>
    <div class="form-group"><label class="form-label">Notes</label><textarea class="form-textarea" id="resolveNotes"></textarea></div>
    <div style="display:flex;gap:0.5rem;justify-content:flex-end;margin-top:1rem">
      <button class="btn btn-secondary" onclick="document.getElementById('resolveDisputeModal').classList.add('modal-hidden')">Cancel</button>
      <button class="btn btn-primary" onclick="doResolveDispute()">Resolve</button>
    </div>
  </div>
</div>

{{-- Process Withdrawal Modal --}}
<div id="processWdModal" class="modal-backdrop modal-hidden">
  <div class="modal-box">
    <p class="modal-title">Process Withdrawal</p>
    <input type="hidden" id="processWdId">
    <div class="form-group"><label class="form-label">Action *</label>
      <select class="form-select" id="processWdAction">
        <option value="completed">Mark Completed</option>
        <option value="rejected">Reject</option>
      </select></div>
    <div class="form-group"><label class="form-label">Transaction Reference</label><input class="form-input" id="processWdTxn" placeholder="TXN-…"></div>
    <div class="form-group"><label class="form-label">Notes / Reason</label><input class="form-input" id="processWdNote"></div>
    <div style="display:flex;gap:0.5rem;justify-content:flex-end;margin-top:1rem">
      <button class="btn btn-secondary" onclick="document.getElementById('processWdModal').classList.add('modal-hidden')">Cancel</button>
      <button class="btn btn-primary" onclick="doProcessWd()">Submit</button>
    </div>
  </div>
</div>
@endsection
@push('scripts')
<script>

async function loadStats() {
  const res = await api.admin.stats();
  if (!res.success) return;
  const s = res.data;
  document.getElementById('statsRow').innerHTML = [
    ['Total Users', s.total_users ?? '—'],
    ['Active Projects', s.active_projects ?? '—'],
    ['Pending Approval', s.pending_project_approvals ?? '—'],
    ['Pending Rewards', s.pending_rewards ?? '—'],
  ].map(([label, val]) => `
    <div class="card" style="text-align:center;border-top:3px solid #0284c7">
      <div style="font-size:1.5rem;font-weight:800">${typeof val==='number' ? val.toLocaleString() : val}</div>
      <div style="font-size:0.78rem;color:#64748b;margin-top:0.2rem">${label}</div>
    </div>`).join('');
}

let activeTab = 'projects';
function showTab(tab) {
  activeTab = tab;
  document.querySelectorAll('[onclick^="showTab"]').forEach(b => {
    b.className = b.getAttribute('onclick').includes(`'${tab}'`) ? 'btn btn-primary btn-sm' : 'btn btn-secondary btn-sm';
  });
  loadTab(tab);
}
async function loadTab(tab) {
  document.getElementById('tabContent').innerHTML = spinner();
  if (tab==='projects')    await renderProjects();
  if (tab==='rewards')     await renderRewards();
  if (tab==='withdrawals') await renderWithdrawals();
  if (tab==='users')       await renderUsers();
  if (tab==='disputes')    await renderDisputes();
}

/* ── PROJECTS ── */
async function renderProjects() {
  const res = await api.admin.pendingProjects();
  if (!res.success) { document.getElementById('tabContent').innerHTML = emptyState(res.message); return; }
  const list = res.data || [];
  document.getElementById('tabContent').innerHTML = list.length ? `
  <div class="card table-wrap"><table>
    <thead><tr><th>Project</th><th>Owner</th><th>Budget</th><th>Testers</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>${list.map(p => `<tr>
      <td><strong>${esc(p.title)}</strong><br><span class="badge badge-blue" style="font-size:0.65rem">${esc(p.category)}</span></td>
      <td style="font-size:0.82rem">${esc(p.owner?.name||'')}</td>
      <td>${formatBDT(p.budget)}</td>
      <td>${p.max_testers}</td>
      <td>${badge(p.status)}</td>
      <td style="display:flex;gap:0.3rem">
        <button class="btn btn-primary btn-sm" onclick="approveProject(${p.id})">Approve</button>
        <button class="btn btn-danger btn-sm"  onclick="openRejectProject(${p.id})">Reject</button>
      </td>
    </tr>`).join('')}</tbody>
  </table></div>` : emptyState('No projects pending approval.');
}
async function approveProject(id) {
  const res = await api.admin.approveProject(id, 'Approved');
  if (res.success) { toastSuccess('Project approved!'); loadTab('projects'); } else toastError(res.message);
}
function openRejectProject(id) {
  document.getElementById('rejectProjId').value = id;
  document.getElementById('rejectNotes').value = '';
  document.getElementById('rejectProjModal').classList.remove('modal-hidden');
}
async function doRejectProject() {
  const id = document.getElementById('rejectProjId').value;
  const res = await api.admin.rejectProject(id, document.getElementById('rejectNotes').value);
  if (res.success) { document.getElementById('rejectProjModal').classList.add('modal-hidden'); toastSuccess('Rejected'); loadTab('projects'); }
  else toastError(res.message);
}

/* ── REWARDS ── */
async function renderRewards() {
  const res = await api.admin.pendingRewards();
  if (!res.success) { document.getElementById('tabContent').innerHTML = emptyState(res.message); return; }
  const list = res.data || [];
  document.getElementById('tabContent').innerHTML = list.length ? `
  <div class="card table-wrap"><table>
    <thead><tr><th>Tester</th><th>Project</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>${list.map(r => `<tr>
      <td>${esc(r.user?.name||'')}</td>
      <td style="font-size:0.82rem">${esc(r.assignment?.project?.title || `Assignment #${r.assignment_id}`)}</td>
      <td><strong>${formatBDT(r.amount)}</strong></td>
      <td>${badge(r.status)}</td>
      <td>${r.status==='approved' ? `<button class="btn btn-primary btn-sm" onclick="releaseReward(${r.id})">Release to Wallet</button>` : '—'}</td>
    </tr>`).join('')}</tbody>
  </table></div>` : emptyState('No pending rewards.');
}
async function releaseReward(id) {
  const res = await api.admin.releaseReward(id);
  if (res.success) { toastSuccess('Reward released!'); loadTab('rewards'); } else toastError(res.message);
}

/* ── WITHDRAWALS ── */
async function renderWithdrawals() {
  const res = await api.admin.withdrawals();
  if (!res.success) { document.getElementById('tabContent').innerHTML = emptyState(res.message); return; }
  const list = res.data || [];
  document.getElementById('tabContent').innerHTML = list.length ? `
  <div class="card table-wrap"><table>
    <thead><tr><th>User</th><th>Amount</th><th>Method</th><th>Account</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>${list.map(w => `<tr>
      <td>${esc(w.user?.name||'')}</td>
      <td><strong>${formatBDT(w.amount)}</strong></td>
      <td><span class="badge badge-blue">${w.payout_method}</span></td>
      <td style="font-size:0.78rem;max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${esc(JSON.stringify(w.account_details||{}))}</td>
      <td>${badge(w.status)}</td>
      <td>${w.status==='requested' ? `<button class="btn btn-primary btn-sm" onclick="openProcessWd(${w.id})">Process</button>` : '—'}</td>
    </tr>`).join('')}</tbody>
  </table></div>` : emptyState('No withdrawal requests.');
}
function openProcessWd(id) {
  document.getElementById('processWdId').value = id;
  document.getElementById('processWdTxn').value = '';
  document.getElementById('processWdNote').value = '';
  document.getElementById('processWdModal').classList.remove('modal-hidden');
}
async function doProcessWd() {
  const id = document.getElementById('processWdId').value;
  const res = await api.admin.processWithdrawal(id, {
    status:        document.getElementById('processWdAction').value,
    txn_reference: document.getElementById('processWdTxn').value,
    notes:         document.getElementById('processWdNote').value,
  });
  if (res.success) { document.getElementById('processWdModal').classList.add('modal-hidden'); toastSuccess('Withdrawal processed'); loadTab('withdrawals'); }
  else toastError(res.message);
}

/* ── USERS ── */
async function renderUsers() {
  const res = await api.admin.users();
  if (!res.success) { document.getElementById('tabContent').innerHTML = emptyState(res.message); return; }
  const list = res.data || [];
  document.getElementById('tabContent').innerHTML = list.length ? `
  <div class="card table-wrap"><table>
    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th><th>Action</th></tr></thead>
    <tbody>${list.map(u => `<tr>
      <td><strong>${esc(u.name)}</strong></td>
      <td style="font-size:0.82rem">${esc(u.email)}</td>
      <td><span class="badge badge-purple">${u.role}</span></td>
      <td>${badge(u.status)}</td>
      <td style="font-size:0.82rem">${fmtDate(u.created_at)}</td>
      <td>${u.status==='active'
        ? `<button class="btn btn-danger btn-sm"  onclick="suspendUser(${u.id})">Suspend</button>`
        : `<button class="btn btn-primary btn-sm" onclick="activateUser(${u.id})">Activate</button>`}</td>
    </tr>`).join('')}</tbody>
  </table></div>` : emptyState('No users found.');
}
async function suspendUser(id) {
  if (!confirm('Suspend this user?')) return;
  const res = await api.admin.suspendUser(id);
  if (res.success) { toastSuccess('User suspended'); loadTab('users'); } else toastError(res.message);
}
async function activateUser(id) {
  const res = await api.admin.activateUser(id);
  if (res.success) { toastSuccess('User activated'); loadTab('users'); } else toastError(res.message);
}

/* ── DISPUTES ── */
async function renderDisputes() {
  const res = await api.admin.disputes();
  if (!res.success) { document.getElementById('tabContent').innerHTML = emptyState(res.message); return; }
  const list = res.data || [];
  document.getElementById('tabContent').innerHTML = list.length ? `
  <div style="display:flex;flex-direction:column;gap:0.75rem">${list.map(d => `
    <div class="card">
      <div style="display:flex;justify-content:space-between;align-items:start;flex-wrap:wrap;gap:0.5rem">
        <div>
          <div style="display:flex;gap:0.4rem;margin-bottom:0.3rem">${badge(d.status)}${d.freeze_reward?'<span class="badge badge-red">Frozen</span>':''}</div>
          <h3 style="margin:0;font-size:0.95rem">${esc(d.reason)}</h3>
          <p style="font-size:0.82rem;color:#64748b;margin:0">By ${esc(d.opener?.name||'')} • Project #${d.project_id} • ${fmtDate(d.created_at)}</p>
          <p style="font-size:0.82rem;margin:0.4rem 0 0">${esc(d.description)}</p>
        </div>
        ${d.status!=='resolved' ? `<button class="btn btn-primary btn-sm" onclick="openResolve(${d.id})">Resolve</button>` : ''}
      </div>
    </div>`).join('')}
  </div>` : emptyState('No disputes.');
}
function openResolve(id) {
  document.getElementById('resolveDisputeId').value = id;
  document.getElementById('resolveNotes').value = '';
  document.getElementById('resolveDisputeModal').classList.remove('modal-hidden');
}
async function doResolveDispute() {
  const id = document.getElementById('resolveDisputeId').value;
  const res = await api.admin.resolveDispute(id, {
    resolution: document.getElementById('resolveType').value,
    resolution_notes: document.getElementById('resolveNotes').value,
  });
  if (res.success) { document.getElementById('resolveDisputeModal').classList.add('modal-hidden'); toastSuccess('Dispute resolved'); loadTab('disputes'); }
  else toastError(res.message);
}

Object.assign(window, { showTab, approveProject, openRejectProject, doRejectProject, releaseReward,
  openProcessWd, doProcessWd, suspendUser, activateUser, openResolve, doResolveDispute });

loadStats();
showTab('projects');
</script>
@endpush
