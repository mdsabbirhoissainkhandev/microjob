@extends('layouts.app')
@section('title', 'Wallet')
@section('content')
<div class="container">
  <h1 class="page-title">💰 Wallet</h1>
  <div id="walletCard"></div>
  <div style="display:grid;grid-template-columns:1fr 320px;gap:1.25rem;margin-top:1.25rem">
    <div>
      <h2 style="font-size:1rem;font-weight:700;margin-bottom:0.75rem">📒 Ledger History</h2>
      <div id="ledger"></div>
    </div>
    <div>
      <div class="card" style="margin-bottom:1rem">
        <h3 style="font-weight:700;font-size:0.95rem;margin-bottom:1rem">Withdraw Funds</h3>
        <div id="withdrawAlert" class="alert alert-error" style="display:none"></div>
        <div class="form-group"><label class="form-label">Amount (BDT) *</label><input class="form-input" type="number" id="withdrawAmount" min="1" step="1" placeholder="e.g. 500"></div>
        <div class="form-group"><label class="form-label">Method *</label>
          <select class="form-select" id="withdrawMethod" onchange="updateMethodFields()">
            <option value="bkash">bKash</option><option value="nagad">Nagad</option><option value="bank">Bank Transfer</option>
          </select></div>
        <div id="methodFields"></div>
        <button class="btn btn-primary" style="width:100%" onclick="doWithdraw()" id="withdrawBtn">Request Withdrawal</button>
      </div>
      <div class="card"><h3 style="font-weight:700;font-size:0.95rem;margin-bottom:0.75rem">Withdrawal History</h3><div id="withdrawals"></div></div>
    </div>
  </div>
</div>
@endsection
@push('scripts')
<script>
async function load() {
  document.getElementById('walletCard').innerHTML = spinner();
  const [wRes,lRes,wdRes] = await Promise.all([api.wallet(),api.ledger(),api.myWithdrawals()]);
  if(wRes.success){const w=wRes.data;document.getElementById('walletCard').innerHTML=`<div class="card" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:1rem"><div style="text-align:center;padding:1rem;background:#f0f9ff;border-radius:0.5rem"><div style="font-size:1.5rem;font-weight:800;color:#0369a1">${formatBDT(w.available_balance)}</div><div style="font-size:0.78rem;color:#64748b;margin-top:0.25rem">Available</div></div><div style="text-align:center;padding:1rem;background:#fef9c3;border-radius:0.5rem"><div style="font-size:1.5rem;font-weight:800;color:#92400e">${formatBDT(w.pending_balance)}</div><div style="font-size:0.78rem;color:#64748b;margin-top:0.25rem">Pending</div></div></div>`;}
  if(lRes.success){const entries=lRes.data||[];document.getElementById('ledger').innerHTML=entries.length?`<div class="card table-wrap"><table><thead><tr><th>Date</th><th>Type</th><th>Direction</th><th>Amount</th><th>Balance After</th></tr></thead><tbody>${entries.map(e=>`<tr><td style="font-size:0.8rem">${fmtDateTime(e.created_at)}</td><td><span class="badge badge-gray">${esc(e.type?.replace(/_/g,' '))}</span></td><td>${e.direction==='credit'?'<span style="color:#059669;font-weight:700">↑ Credit</span>':'<span style="color:#dc2626;font-weight:700">↓ Debit</span>'}</td><td style="font-weight:700">${formatBDT(e.amount)}</td><td style="color:#64748b">${formatBDT(e.balance_after)}</td></tr>`).join('')}</tbody></table></div>`:emptyState('No transactions yet.');}
  if(wdRes.success){const wds=wdRes.data||[];document.getElementById('withdrawals').innerHTML=wds.length?wds.map(w=>`<div style="border-bottom:1px solid #f1f5f9;padding:0.6rem 0;font-size:0.82rem"><div style="display:flex;justify-content:space-between"><strong>${formatBDT(w.amount)}</strong>${badge(w.status)}</div><div style="color:#64748b">${esc(w.payout_method)} • ${fmtDate(w.created_at)}</div>${w.txn_reference?`<div style="color:#059669">Ref: ${esc(w.txn_reference)}</div>`:''}</div>`).join(''):emptyState('No withdrawals yet.');}
}
function updateMethodFields() {
  const m=document.getElementById('withdrawMethod').value;
  document.getElementById('methodFields').innerHTML=m==='bkash'||m==='nagad'
    ?`<div class="form-group"><label class="form-label">Mobile Number *</label><input class="form-input" id="accountNumber" placeholder="01XXXXXXXXX" required></div>`
    :`<div class="form-group"><label class="form-label">Account Name *</label><input class="form-input" id="accountName" required></div><div class="form-group"><label class="form-label">Account Number *</label><input class="form-input" id="accountNumber" required></div><div class="form-group"><label class="form-label">Bank Name *</label><input class="form-input" id="bankName" required></div><div class="form-group"><label class="form-label">Branch *</label><input class="form-input" id="branchName" required></div>`;
}
async function doWithdraw() {
  const btn=document.getElementById('withdrawBtn');btn.disabled=true;btn.textContent='Processing…';hideAlert('withdrawAlert');
  const method=document.getElementById('withdrawMethod').value;
  const account_details={account_number:document.getElementById('accountNumber')?.value};
  if(method==='bank'){account_details.account_name=document.getElementById('accountName')?.value;account_details.bank_name=document.getElementById('bankName')?.value;account_details.branch=document.getElementById('branchName')?.value;}
  const res=await api.requestWithdraw({amount:Math.round(parseFloat(document.getElementById('withdrawAmount').value)*100),payout_method:method,account_details});
  if(res.success){toastSuccess('Withdrawal request submitted!');load();}else showError('withdrawAlert',res.errors?Object.values(res.errors).flat().join(' '):res.message);
  btn.disabled=false;btn.textContent='Request Withdrawal';
}
window.updateMethodFields=updateMethodFields;window.doWithdraw=doWithdraw;
updateMethodFields();load();
</script>
@endpush
