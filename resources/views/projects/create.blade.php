@extends('layouts.app')
@section('title', 'Create Project')
@section('content')
<div class="container">
  <div style="max-width:640px;margin:0 auto">
    <div style="margin-bottom:1rem"><a href="{{ url('/my-projects') }}" style="color:#0284c7;font-size:0.875rem">← My Projects</a></div>
    <h1 class="page-title">🚀 Create New Project</h1>
    <div class="card">
      <div id="alert" class="alert alert-error" style="display:none"></div>
      <form id="createForm">
        <div class="form-group">
          <label class="form-label">Project Title *</label>
          <input class="form-input" id="title" placeholder="e.g. Test My Android Shopping App" required>
        </div>
        <div class="form-group">
          <label class="form-label">Category *</label>
          <select class="form-select" id="category" required>
            <option value="">— select —</option>
            <option>Mobile App</option><option>Web App</option><option>Desktop App</option>
            <option>Game</option><option>API</option><option>Other</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Description *</label>
          <textarea class="form-textarea" id="description" required style="min-height:120px" placeholder="Describe your app and what needs testing…"></textarea>
        </div>
        <div class="form-group">
          <label class="form-label">Requirements (optional)</label>
          <textarea class="form-textarea" id="requirements" placeholder="Device specs, OS versions, steps…"></textarea>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
          <div class="form-group">
            <label class="form-label">Reward per Tester (BDT) *</label>
            <input class="form-input" type="number" id="reward" min="1" step="1" placeholder="500" required>
          </div>
          <div class="form-group">
            <label class="form-label">Max Testers *</label>
            <input class="form-input" type="number" id="maxTesters" min="1" max="100" value="5" required>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Duration (days)</label>
          <input class="form-input" type="number" id="duration" value="14" min="1" max="90">
        </div>
        <div class="alert alert-info" style="display:block;margin-bottom:1rem">
          <strong>Total Budget</strong>: <span id="budgetPreview">0.00</span> BDT
        </div>
        <button class="btn btn-primary" type="submit" id="submitBtn" style="width:100%">Create & Fund Project</button>
      </form>
    </div>
  </div>
</div>
@endsection
@push('scripts')
<script>
function updateBudget() {
  const r = parseFloat(document.getElementById('reward').value)||0;
  const m = parseInt(document.getElementById('maxTesters').value)||0;
  document.getElementById('budgetPreview').textContent = (r*m).toLocaleString('en-BD',{minimumFractionDigits:2});
}
document.getElementById('reward').addEventListener('input', updateBudget);
document.getElementById('maxTesters').addEventListener('input', updateBudget);
document.getElementById('createForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const btn = document.getElementById('submitBtn');
  btn.disabled=true; btn.textContent='Creating…'; hideAlert('alert');
  const res = await api.createProject({
    title:              document.getElementById('title').value,
    category:           document.getElementById('category').value,
    description:        document.getElementById('description').value,
    requirements:       document.getElementById('requirements').value||null,
    reward_per_tester:  Math.round(parseFloat(document.getElementById('reward').value)*100),
    max_testers:        parseInt(document.getElementById('maxTesters').value),
    duration_days:      parseInt(document.getElementById('duration').value),
  });
  if (res.success) {
    toastSuccess('Project created!');
    const fundRes = await api.fundProject(res.data.id);
    window.location.href = (fundRes.success && fundRes.data?.payment_url) ? fundRes.data.payment_url : '/my-projects';
  } else {
    showError('alert', res.errors ? Object.values(res.errors).flat().join(' ') : (res.message||'Failed'));
    btn.disabled=false; btn.textContent='Create & Fund Project';
  }
});
</script>
@endpush
