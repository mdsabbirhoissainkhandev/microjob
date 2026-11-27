@extends('layouts.app')
@section('title', 'Assignment')
@section('content')
<div class="container">
  <div style="margin-bottom:1rem"><a href="{{ url('/my-assignments') }}" style="color:#0284c7;font-size:0.875rem">← My Assignments</a></div>
  <div id="header"></div>
  <div style="display:grid;grid-template-columns:1fr 320px;gap:1.25rem;margin-top:1.25rem">
    <div>
      <h2 style="font-size:1rem;font-weight:700;margin-bottom:0.75rem">📅 Daily Submissions</h2>
      <div id="daysGrid"></div>
    </div>
    <div id="sidebar"></div>
  </div>
</div>
{{-- Submit Day Modal --}}
<div id="submitModal" class="modal-backdrop modal-hidden">
  <div class="modal-box">
    <p class="modal-title">Submit Day <span id="submitDayNum"></span></p>
    <div id="submitAlert" class="alert alert-error" style="display:none"></div>
    <input type="hidden" id="submitDayId">
    <div class="form-group"><label class="form-label">Screenshot *</label><input class="form-input" type="file" id="screenshot" accept="image/*" required></div>
    <div class="form-group"><label class="form-label">Feedback *</label><textarea class="form-textarea" id="submitFeedback" placeholder="What did you test today?…" required></textarea></div>
    <div style="display:flex;gap:0.5rem;justify-content:flex-end;margin-top:1rem">
      <button class="btn btn-secondary" onclick="closeSubmit()">Cancel</button>
      <button class="btn btn-primary" onclick="doSubmitDay()" id="submitBtn">Submit</button>
    </div>
  </div>
</div>
{{-- Bug Modal --}}
<div id="bugModal" class="modal-backdrop modal-hidden">
  <div class="modal-box">
    <p class="modal-title">Report Bug</p>
    <div id="bugAlert" class="alert alert-error" style="display:none"></div>
    <div class="form-group"><label class="form-label">Title *</label><input class="form-input" id="bugTitle" required></div>
    <div class="form-group"><label class="form-label">Description *</label><textarea class="form-textarea" id="bugDesc" required></textarea></div>
    <div class="form-group"><label class="form-label">Severity</label>
      <select class="form-select" id="bugSeverity"><option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option><option value="critical">Critical</option></select></div>
    <div class="form-group"><label class="form-label">Steps to Reproduce</label><textarea class="form-textarea" id="bugSteps" style="min-height:70px"></textarea></div>
    <div style="display:flex;gap:0.5rem;justify-content:flex-end;margin-top:1rem">
      <button class="btn btn-secondary" onclick="closeBug()">Cancel</button>
      <button class="btn btn-danger" onclick="doReportBug()" id="bugBtn">Report</button>
    </div>
  </div>
</div>
@endsection
@push('scripts')
<script>
const assignmentId = {{ $assignmentId }};
let aData = null;
async function load() {
  document.getElementById('header').innerHTML = spinner();
  const res = await api.assignment(assignmentId);
  if (!res.success) { document.getElementById('header').innerHTML = emptyState(res.message); return; }
  aData = res.data; renderAll();
}
function renderAll() {
  const a = aData, user = getUser(), isOwner = user && a.project?.owner_id === user.id;
  document.getElementById('header').innerHTML = `
  <div class="card" style="display:flex;justify-content:space-between;align-items:start;flex-wrap:wrap;gap:1rem">
    <div>
      <div style="margin-bottom:0.3rem">${badge(a.status)}</div>
      <h1 style="font-size:1.3rem;font-weight:800;margin:0">${esc(a.project?.title||'Assignment')}</h1>
      <p style="margin:0.25rem 0 0;font-size:0.82rem;color:#64748b">Tester: <strong>${esc(a.tester?.name||'')}</strong> • ${fmtDate(a.start_date)} → ${fmtDate(a.end_date)}</p>
      ${a.progress?`<div style="margin-top:0.75rem;max-width:300px"><div style="display:flex;justify-content:space-between;font-size:0.78rem;color:#64748b;margin-bottom:0.3rem"><span>${a.progress.approved_days}/${a.progress.total_days} days approved</span></div><div class="progress-bar"><div class="progress-fill" style="width:${Math.round((a.progress.approved_days/a.progress.total_days)*100)}%"></div></div></div>`:''}
    </div>
    <div style="display:flex;gap:0.5rem;flex-wrap:wrap">
      ${!isOwner&&a.status==='active'&&a.progress?.is_completable?`<button class="btn btn-primary btn-sm" onclick="reqCompletion()">Request Completion</button>`:''}
      ${!isOwner&&a.status==='active'?`<button class="btn btn-danger btn-sm" onclick="document.getElementById('bugModal').classList.remove('modal-hidden')">Report Bug</button>`:''}
      ${isOwner&&a.status==='completion_requested'?`<button class="btn btn-primary btn-sm" onclick="approveAssignment()">Approve Completion</button><button class="btn btn-danger btn-sm" onclick="rejectAssignmentPrompt()">Reject</button>`:''}
    </div>
  </div>`;
  renderDays(isOwner); renderSidebar(isOwner);
}
function renderDays(isOwner) {
  const days = aData.days || [];
  if (!days.length) { document.getElementById('daysGrid').innerHTML = emptyState('No days loaded.'); return; }
  document.getElementById('daysGrid').innerHTML = days.map(d => {
    const canSubmit = !isOwner && (d.status==='pending'||d.status==='resubmit_requested');
    return `<div class="card" style="margin-bottom:0.75rem">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.5rem"><strong style="font-size:0.9rem">Day ${d.day_number}</strong>${badge(d.status)}</div>
      ${d.screenshot_url?`<img src="${d.screenshot_url}" alt="Screenshot" style="width:100%;border-radius:0.5rem;max-height:200px;object-fit:cover;margin-bottom:0.5rem">`:''}
      ${d.feedback?`<p style="font-size:0.82rem;background:#f8fafc;padding:0.5rem;border-radius:0.4rem;margin:0 0 0.5rem">${esc(d.feedback)}</p>`:''}
      ${d.review_feedback?`<p style="font-size:0.82rem;color:#dc2626;background:#fee2e2;padding:0.5rem;border-radius:0.4rem;margin:0 0 0.5rem">Review: ${esc(d.review_feedback)}</p>`:''}
      <div style="display:flex;gap:0.4rem;flex-wrap:wrap">
        ${canSubmit?`<button class="btn btn-primary btn-sm" onclick="openSubmit(${d.id},${d.day_number})">Submit</button>`:''}
        ${isOwner&&d.status==='submitted'?`<button class="btn btn-primary btn-sm" onclick="reviewDay(${d.id},'approved','')">Approve</button><button class="btn btn-danger btn-sm" onclick="reviewDayReject(${d.id})">Request Resubmit</button>`:''}
      </div>
    </div>`;
  }).join('');
}
function renderSidebar(isOwner) {
  const bugs = aData.bugs || [];
  document.getElementById('sidebar').innerHTML = `<div class="card"><h3 style="font-weight:700;font-size:0.9rem;margin-bottom:0.75rem">🐛 Bug Reports (${bugs.length})</h3>
    ${bugs.length ? bugs.map(b => `<div style="border-bottom:1px solid #f1f5f9;padding:0.6rem 0;font-size:0.82rem">
      <div style="display:flex;justify-content:space-between;margin-bottom:0.2rem"><strong>${esc(b.title)}</strong>${badge(b.status)}</div>
      <span class="badge badge-${b.severity==='critical'?'red':b.severity==='high'?'yellow':'gray'}">${b.severity}</span>
      <p style="color:#64748b;margin:0.25rem 0 0">${esc(b.description)}</p>
      ${isOwner&&b.status==='reported'?`<div style="display:flex;gap:0.3rem;margin-top:0.3rem"><button class="btn btn-primary btn-sm" onclick="reviewBug(${b.id},'accepted')">Accept</button><button class="btn btn-danger btn-sm" onclick="reviewBug(${b.id},'rejected')">Reject</button></div>`:''}
    </div>`).join('') : emptyState('No bugs reported')}
  </div>`;
}
function openSubmit(dayId, dayNum) {
  document.getElementById('submitDayId').value=dayId; document.getElementById('submitDayNum').textContent=dayNum;
  document.getElementById('submitFeedback').value=''; document.getElementById('screenshot').value='';
  hideAlert('submitAlert'); document.getElementById('submitModal').classList.remove('modal-hidden');
}
function closeSubmit(){document.getElementById('submitModal').classList.add('modal-hidden');}
async function doSubmitDay() {
  const btn=document.getElementById('submitBtn');btn.disabled=true;btn.textContent='Uploading…';
  const fd=new FormData();
  fd.append('feedback',document.getElementById('submitFeedback').value);
  const f=document.getElementById('screenshot').files[0];if(f)fd.append('screenshot',f);
  const res=await api.submitDay(assignmentId,document.getElementById('submitDayId').value,fd);
  if(res.success){closeSubmit();toastSuccess('Day submitted!');await load();}
  else showError('submitAlert',res.errors?Object.values(res.errors).flat().join(' '):res.message);
  btn.disabled=false;btn.textContent='Submit';
}
async function reviewDay(dayId,status,feedback){const r=await api.reviewDay(assignmentId,dayId,{status,review_feedback:feedback});if(r.success){toastSuccess('Reviewed');load();}else toastError(r.message);}
async function reviewDayReject(dayId){const fb=prompt('Reason for resubmission:');if(fb===null)return;await reviewDay(dayId,'resubmit_requested',fb);}
async function reqCompletion(){const r=await api.requestCompletion(assignmentId);if(r.success){toastSuccess('Completion requested!');load();}else toastError(r.message);}
async function approveAssignment(){const r=await api.approveAssignment(assignmentId);if(r.success){toastSuccess('Assignment approved!');load();}else toastError(r.message);}
async function rejectAssignmentPrompt(){const reason=prompt('Rejection reason:');if(reason===null)return;const r=await api.rejectAssignment(assignmentId,reason);if(r.success){toastSuccess('Rejected');load();}else toastError(r.message);}
function closeBug(){document.getElementById('bugModal').classList.add('modal-hidden');}
async function doReportBug(){
  const btn=document.getElementById('bugBtn');btn.disabled=true;btn.textContent='Reporting…';
  const r=await api.reportBug(assignmentId,{title:document.getElementById('bugTitle').value,description:document.getElementById('bugDesc').value,severity:document.getElementById('bugSeverity').value,steps_to_reproduce:document.getElementById('bugSteps').value});
  if(r.success){closeBug();toastSuccess('Bug reported!');load();}else showError('bugAlert',r.message);
  btn.disabled=false;btn.textContent='Report';
}
async function reviewBug(bugId,status){const comment=status==='accepted'?'':prompt('Comment:')||'';const r=await api.reviewBug(assignmentId,bugId,{status,review_comment:comment});if(r.success){toastSuccess('Reviewed');load();}else toastError(r.message);}
Object.assign(window,{openSubmit,closeSubmit,doSubmitDay,reviewDay,reviewDayReject,reqCompletion,approveAssignment,rejectAssignmentPrompt,closeBug,doReportBug,reviewBug});
load();
</script>
@endpush
