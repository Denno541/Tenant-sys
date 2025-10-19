<?php
session_start();
?>
<div class="top-links">
  <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1): ?>
    <a href="admin.php">Admin Panel</a>
  <?php endif; ?>

  <?php if(isset($_SESSION['user_id'])): ?>
    <a href="System.php">Dashboard</a>
    <a href="logout.php">Logout</a>
  <?php endif; ?>
</div>

<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db.php';

// Maintenance check (same as you had)
$maintenance_file = $maintenance_file ?? 'maintenance.flag';
$maintenance = file_exists($maintenance_file) ? intval(file_get_contents($maintenance_file)) : 0;
if ($maintenance && (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1)) {
    die('⚠ The site is under maintenance. Please check back later.');
}
?>

<?php
// Ensure session is started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database connection
include 'db.php';

// Default name
$user_email = "Guest";

// Check if a management user is logged in
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];

    // Prepare and execute query safely
    $stmt = $conn->prepare("SELECT email FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($email);
    if ($stmt->fetch()) {
        $user_email = $email; // Set actual email
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Tenant Management System</title>

  <!-- Libraries -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>

  <style>
    /* keep your original styling (trimmed where convenient) */
    body { margin:0; font-family:Arial, sans-serif; display:flex; min-height:100vh; background:#f4f6f9; }
    .top-links {
    position: fixed;
    top: 10px;
    right: 20px;
    z-index: 1000;

    display: flex;          /* horizontal layout */
    gap: 15px;              /* spacing between links */
    flex-wrap: nowrap;       /* keep them in one line */
}

.top-links a {
    text-decoration: none;
    color: #333;
    font-weight: bold;
    background: #f0f0f0;    /* optional, makes links visible */
    padding: 6px 10px;
    border-radius: 4px;
    white-space: nowrap;     /* prevent breaking mid-link */
}

    .sidebar { width:250px; background:#2c3e50; color:#fff; display:flex; flex-direction:column; padding-top:20px; min-height:100vh; }
    .sidebar h2{ text-align:center; margin-bottom:30px; }
    .sidebar a{ padding:15px 20px; text-decoration:none; color:#fff; display:block; transition:background .25s;}
    .sidebar a:hover,.sidebar a.active{ background:#1abc9c; color:#fff; }
    .page{ flex:1; padding:20px; overflow-y:auto; display:none; box-sizing:border-box; }
    .page.active{ display:block; }
    .card{ background:#fff; padding:20px; margin-bottom:20px; border-radius:10px; box-shadow:0 2px 5px rgba(0,0,0,.1); }
    table{ width:100%; border-collapse:collapse; margin-top:15px; }
    table th, table td{ border:1px solid #ddd; padding:12px; text-align:left; }
    table th{ background:#2c3e50; color:#fff; }
    .btn{ background:#1abc9c; color:#fff; padding:6px 12px; border:none; border-radius:5px; cursor:pointer; margin:2px; }
    .btn:hover{ background:#16a085; }
    .btn-danger{ background:#e74c3c; }
    .btn-danger:hover{ background:#c0392b; }
    .search-box{ margin:10px 0; padding:8px; width:100%; border:1px solid #ccc; border-radius:5px; }
    .modal{ display:none; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,.5); justify-content:center; align-items:center; }
    .modal .modal-content{ background:#fff; padding:20px; width:400px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,.2); }
    .close-btn{ float:right; font-size:20px; cursor:pointer; color:#888; }
    .close-btn:hover{ color:#000; }
    @media (max-width:768px){ body{ flex-direction:column; } .sidebar{ width:100%; flex-direction:row; overflow-x:auto; } .sidebar h2{ display:none; } .sidebar a{ flex:1; text-align:center; } .modal .modal-content{ width:90%; } table{ display:block; overflow-x:auto; } }
    #maintenanceBanner { position: fixed; top:0; left:0; width:100%; display:none; z-index:999; padding:8px; text-align:center; color:#fff; background:#c0392b; }
    @media (max-width: 600px) {
  .input-container {
    width: 95% !important;
  }
  input[type="password"] {
    font-size: 14px !important;
    padding: 10px !important;
  }
  button.btn {
    width: 95%;
    font-size: 15px;
    padding: 10px;
  }
}
/* ===== Dark Mode ===== */
body.dark-mode {
  background: #121212;
  color: #eee;
}

body.dark-mode .card {
  background: #1e1e1e;
  color: #eee;
  box-shadow: 0 2px 5px rgba(255,255,255,0.1);
}

body.dark-mode .btn {
  background: #ff9800;
  color: #222;
}
body.dark-mode .btn:hover {
  background: #e68900;
}
/* Link default */
a {
  color: #007bff; /* Blue for light mode */
  text-decoration: none; /* No underline normally */
  transition: color 0.3s, text-decoration 0.3s;
}

/* Link hover */
a:hover {
  color: #0056b3; /* Darker blue on hover */
}

/* Dark mode links */
body.dark-mode a {
  color: #66b0ff; /* Light blue for dark mode */
}

body.dark-mode a:hover {
  color: #99cfff; /* Lighter blue on hover */

}

body.dark-mode p {
  color: #ccc;
}
#loggedInUser {
    font-weight: bold;
    margin: 10px 0;
    color: #333;
}

  </style>

</head>
<body>
<div id="maintenanceBanner">⚠ Site in Maintenance Mode</div>

<div class="top-links">
  <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1): ?>
    <a href="admin.php">Go to Admin Panel</a>
  <?php endif; ?>
  <?php if(isset($_SESSION['user_id'])): ?>
    <a href="System.php">Dashboard</a>
    <a href="logout.php">Logout</a>
  <?php endif; ?>
</div>

<div class="sidebar">
  <h2>Tenant System</h2>
  <a href="#" data-page="dashboard" class="active" onclick="showPage('dashboard', event)">Dashboard</a>
  <a href="#" data-page="tenants" onclick="showPage('tenants', event)">Tenants</a>
  <a href="#" data-page="payments" onclick="showPage('payments', event)">Payments</a>
  <a href="#" data-page="reports" onclick="showPage('reports', event)">Reports</a>
  <a href="#" data-page="settings" onclick="showPage('settings', event)">Settings</a>
</div>

<!-- Dashboard -->
<div id="dashboard" class="page active">
  <h2>Dashboard</h2>
  <div class="card">
    <h3>Welcome to the Tenant Management System</h3>
    <div style="margin-top:15px;">
      <button class="btn" onclick="openTenantModal()">+ Add Tenant</button>
      <button class="btn" onclick="openPaymentModal()">+ Record Payment</button>
      <button class="btn" onclick="showPage('reports', null)">View Reports</button>
    </div>
  </div>

  <div class="card">
    <h3>Statistics</h3>
    <p>Total Tenants: <span id="tenantCount">0</span></p>
    <p>Total Payments: <span id="dashboardPaymentTotal">Ksh 0</span></p>
  </div>

  <div class="card">
    <h3>Outstanding Balance</h3>
    <p id="outstandingBalance">Ksh 51,000</p>
  </div>

  <div class="card">
    <h3>Recent Payments</h3>
    <table><thead><tr style="background:#eee;"><th>Tenant</th><th>Amount</th><th>Date</th></tr></thead>
      <tbody id="recentPayments"></tbody>
    </table>
  </div>

  <div class="card">
    <h3>Monthly Payments</h3>
    <canvas id="paymentsChart" style="width:100%; max-height:300px;"></canvas>
  </div>

  <div class="card">
    <h3>Collected vs Pending</h3>
    <canvas id="summaryChart" style="width:100%; max-height:300px;"></canvas>
  </div>

  
</div>

<!-- Tenants -->
<div id="tenants" class="page">
  <div class="card">
    <h3>Tenants</h3>
    <input type="text" id="tenantSearch" class="search-box" placeholder="Search tenants...">
    <button class="btn" onclick="openTenantModal()">+ Add Tenant</button>
    <table id="tenantTable"><tr><th>Name</th><th>House No.</th><th>Contact</th><th>Action</th></tr></table>
  </div>
</div>

<!-- Payments -->
<div id="payments" class="page">
  <div class="card">
    <h3>Payments</h3>
    <input type="text" id="paymentSearch" class="search-box" placeholder="Search payments...">
    <button class="btn" onclick="openPaymentModal()">+ Record Payment</button>
    <table id="paymentTable"><tr><th>Tenant</th><th>Amount</th><th>Date</th><th>Method</th><th>Action</th></tr></table>
    <p style="margin-top:10px;">Total Collected: <b id="paymentTotal">Ksh 0</b></p>
  </div>
</div>

<!-- Reports -->
<div id="reports" class="page">
  <div class="card">
    <h3>Reports</h3>
    <div style="display:flex; gap:15px; margin-bottom:15px;">
      <div class="card" style="flex:1; text-align:center;"><h4>Total Tenants</h4><p id="reportTenantCount">0</p></div>
      <div class="card" style="flex:1; text-align:center;"><h4>Total Payments</h4><p id="reportPaymentTotal">Ksh 0</p></div>
      <div class="card" style="flex:1; text-align:center;"><h4>Outstanding Balance</h4><p id="reportOutstanding">Ksh 0</p></div>
    </div>

    <div style="margin-bottom:15px;">
      <label>From: <input type="date" id="reportFrom"></label>
      <label>To: <input type="date" id="reportTo"></label>
      <label>Method:
        <select id="reportMethod">
          <option value="all">All</option>
          <option value="Cash">Cash</option>
          <option value="MPESA">MPESA</option>
          <option value="Bank Transfer">Bank Transfer</option>
        </select>
      </label>
      <button class="btn" onclick="generateReport()">Generate</button>
      <button class="btn" onclick="exportToCSV()">Export to CSV</button>
      <button class="btn" onclick="downloadReportPDF()">Download PDF</button>
    </div>

    <table id="reportTable"><tr><th>Date</th><th>Tenant</th><th>Amount</th><th>Method</th></tr></table>
  </div>
</div>

<!-- Settings -->
<div id="settings" class="page">
  <h3>My Settings ⚙</h3>
  <div class="card">
    <p>👤 Logged in as: <?php echo htmlspecialchars($user_email); ?></p>
    <h3>Change Password 🔑</h3>
    <div class="input-container" style="position:relative; width:90%; margin:10px auto;">
      <input type="password" id="oldPassword" placeholder="Old Password" style="width:100%; padding:12px 40px 12px 12px; border:1px solid #ccc; border-radius:8px; font-size:15px;">
      <span id="toggleOldPw" style="position:absolute; right:10px; top:50%; transform:translateY(-50%); cursor:pointer; font-size:18px; user-select:none;">🙈</span>
    </div>
    <div class="input-container" style="position:relative; width:90%; margin:10px auto;">
      <input type="password" id="newPassword" placeholder="New Password" style="width:100%; padding:12px 40px 12px 12px; border:1px solid #ccc; border-radius:8px; font-size:15px;">
      <span id="toggleNewPw" style="position:absolute; right:10px; top:50%; transform:translateY(-50%); cursor:pointer; font-size:18px; user-select:none;">🙈</span>
    </div>
    <button class="btn" onclick="changePassword()">Update Password</button>
    <p id="pwStatus" style="margin-top:10px; font-size:14px;"></p>
  </div>

  <div style="margin-top:10px;">
    <input type="number" id="balanceInput" placeholder="Enter new balance (Ksh)" style="padding:8px; width:70%; border-radius:6px; border:1px solid #ccc;">
    <button onclick="setOutstandingBalance()" style="padding:8px 14px; border:none; background:#28a745; color:white; border-radius:6px; cursor:pointer;">Update Balance</button>
  </div>

  <div class="card">
    <h3>Appearance 🎨</h3>
    <button class="btn" onclick="toggleTheme()">Toggle Light/Dark Mode</button>
  </div>

  <div class="card">
    <h3>Session 🔒</h3>
    <button class="btn" onclick="window.location.href='logout.php'">Logout</button>
  </div>
</div>

<!-- Modals -->
<div id="tenantModal" class="modal"><div class="modal-content">
  <span class="close-btn" onclick="closeModal('tenantModal')">&times;</span>
  <h3 id="tenantModalTitle">Add Tenant</h3>
  <input type="hidden" id="tenantId">
  <input type="text" id="tenantName" placeholder="Tenant Name" />
  <input type="text" id="tenantHouse" placeholder="House Number" />
  <input type="text" id="tenantContact" placeholder="Contact Number" />
  <div style="text-align:right;"><button class="btn" onclick="saveTenant()">Save Tenant</button></div>
</div></div>

<div id="paymentModal" class="modal"><div class="modal-content">
  <span class="close-btn" onclick="closeModal('paymentModal')">&times;</span>
  <h3 id="paymentModalTitle">Record Payment</h3>
  <input type="hidden" id="paymentId">
  <select id="paymentTenant"><option value="">Select Tenant</option></select>
  <input type="number" id="paymentAmount" placeholder="Amount" />
  <input type="date" id="paymentDate" />
  <input type="text" id="paymentDesc" placeholder="Method/Description (e.g. MPESA, Cash)" />
  <div style="text-align:right;"><button class="btn" onclick="savePayment()">Save Payment</button></div>
</div></div>

<script>
/* ------------------------
   Helpers & state
------------------------ */
let tenants = [];     // loaded from server
let payments = [];    // loaded from server
let activities = [];
let outstandingBalance = 51000;

// small helpers
function qsel(id){ return document.getElementById(id); }
function escapeHtml(str){ return String(str||'').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch])); }
function sanitizeFilename(s){ return (s||'file').replace(/[^a-z0-9_\\-\\.]/gi,'_'); }

/* ------------------------
   Fetch data from server
------------------------ */
async function loadTenants(){
  const r = await fetch('tenants.php');
  const j = await r.json();
  if (j.status==='ok') { tenants = j.data; renderTenantsTable(); renderTenantSelect(); updateCounts(); }
}
async function loadPayments(){
  const r = await fetch('payments.php');
  const j = await r.json();
  if (j.status==='ok') { payments = j.data; renderPaymentsTable(); updateCounts(); updateCharts(); }
}

/* ------------------------
   Rendering functions
------------------------ */
function renderTenantSelect(){
  const sel = qsel('paymentTenant');
  sel.innerHTML = '<option value="">Select Tenant</option>';
  tenants.forEach(t => { const o = document.createElement('option'); o.value = t.id; o.text = t.name; sel.add(o); });
}
function renderTenantsTable(){
  const tbl = qsel('tenantTable');
  tbl.innerHTML = `<tr><th>Name</th><th>House No.</th><th>Contact</th><th>Action</th></tr>`;
  tenants.forEach(t=>{
    const row = tbl.insertRow();
    row.innerHTML = `<td>${escapeHtml(t.name)}</td><td>${escapeHtml(t.house_no)}</td><td>${escapeHtml(t.contact)}</td>
      <td>
        <button class="btn" onclick="startEditTenant(${t.id})">Edit</button>
        <button class="btn btn-danger" onclick="deleteTenant(${t.id})">Delete</button>
      </td>`;
  });
  qsel('tenantCount').textContent = tenants.length;
  qsel('reportTenantCount').textContent = tenants.length;
}
function renderPaymentsTable(){
  const tbl = qsel('paymentTable');
  tbl.innerHTML = `<tr><th>Tenant</th><th>Amount</th><th>Date</th><th>Method</th><th>Action</th></tr>`;
  let total = 0;
  payments.forEach(p=>{
    total += Number(p.amount);
    const row = tbl.insertRow();
    row.innerHTML = `<td>${escapeHtml(p.tenant_name||'')}</td>
      <td>Ksh ${Number(p.amount).toLocaleString()}</td>
      <td>${escapeHtml(p.date)}</td>
      <td>${escapeHtml(p.description||'')}</td>
      <td>
        <button class="btn" onclick="startEditPayment(${p.id})">Edit</button>
        <button class="btn btn-danger" onclick="deletePayment(${p.id})">Delete</button>
        <button class="btn" onclick="printReceipt(${p.id})">Receipt</button>
      </td>`;
  });
  qsel('dashboardPaymentTotal').textContent = 'Ksh ' + Number(total).toLocaleString();
  qsel('paymentTotal').textContent = 'Ksh ' + Number(total).toLocaleString();
  qsel('reportPaymentTotal').textContent = 'Ksh ' + Number(total).toLocaleString();
}

/* Recent payments */
function updateRecentPayments(){
  const tbody = qsel('recentPayments');
  tbody.innerHTML = '';
  const recent = payments.slice(-5).reverse();
  if (recent.length === 0) {
    const tr = document.createElement('tr');
    tr.innerHTML = `<td colspan="3" style="padding:6px; border:1px solid #ddd;">No payments yet.</td>`;
    tbody.appendChild(tr);
    return;
  }
  recent.forEach(p=>{
    const tr = document.createElement('tr');
    tr.innerHTML = `<td style="padding:6px; border:1px solid #ddd;">${escapeHtml(p.tenant_name)}</td>
      <td style="padding:6px; border:1px solid #ddd;">Ksh ${Number(p.amount).toLocaleString()}</td>
      <td style="padding:6px; border:1px solid #ddd;">${escapeHtml(p.date)}</td>`;
    tbody.appendChild(tr);
  });
}

/* ------------------------
   Tenant CRUD (calls tenants.php)
------------------------ */
function openTenantModal(){ qsel('tenantId').value=''; qsel('tenantName').value=''; qsel('tenantHouse').value=''; qsel('tenantContact').value=''; qsel('tenantModal').style.display='flex'; qsel('tenantModalTitle').innerText='Add Tenant'; }
function closeModal(id){ qsel(id).style.display='none'; }

async function saveTenant(){
  const id = qsel('tenantId').value;
  const name = qsel('tenantName').value.trim();
  const house = qsel('tenantHouse').value.trim();
  const contact = qsel('tenantContact').value.trim();
  if (!name || !house) return alert('Please fill required fields.');

  if (!id) {
    // create
    const fd = new FormData();
    fd.append('name', name); fd.append('house_no', house); fd.append('contact', contact);
    const r = await fetch('tenants.php', { method:'POST', body: fd });
    const j = await r.json();
    if (j.status==='ok') { await loadTenants(); closeModal('tenantModal'); }
    else alert('Error creating tenant');
  } else {
    // update (PUT)
    const body = `id=${encodeURIComponent(id)}&name=${encodeURIComponent(name)}&house_no=${encodeURIComponent(house)}&contact=${encodeURIComponent(contact)}`;
    const r = await fetch('tenants.php', { method:'PUT', body: body, headers:{'Content-Type':'application/x-www-form-urlencoded'} });
    const j = await r.json();
    if (j.status==='ok') { await loadTenants(); closeModal('tenantModal'); }
    else alert('Error updating tenant');
  }
}

async function startEditTenant(id){
  // find tenant
  const t = tenants.find(x=>Number(x.id)===Number(id));
  if (!t) return alert('Tenant not found');
  qsel('tenantId').value = t.id;
  qsel('tenantName').value = t.name;
  qsel('tenantHouse').value = t.house_no;
  qsel('tenantContact').value = t.contact;
  qsel('tenantModalTitle').innerText = 'Edit Tenant';
  qsel('tenantModal').style.display='flex';
}

async function deleteTenant(id){
  if (!confirm('Delete tenant? This will remove related payments.')) return;
  const body = `id=${encodeURIComponent(id)}`;
  const r = await fetch('tenants.php', { method:'DELETE', body: body, headers:{'Content-Type':'application/x-www-form-urlencoded'} });
  const j = await r.json();
  if (j.status==='ok') await loadTenants();
  else alert('Error deleting tenant');
}

/* ------------------------
   Payments CRUD
------------------------ */
function openPaymentModal(){ qsel('paymentId').value=''; qsel('paymentTenant').value=''; qsel('paymentAmount').value=''; qsel('paymentDate').value=''; qsel('paymentDesc').value=''; qsel('paymentModal').style.display='flex'; qsel('paymentModalTitle').innerText='Record Payment'; }
async function savePayment(){
  const id = qsel('paymentId').value;
  const tenant_id = qsel('paymentTenant').value;
  const amount = qsel('paymentAmount').value;
  const date = qsel('paymentDate').value;
  const desc = qsel('paymentDesc').value;
  if (!tenant_id || !amount || !date) return alert('Please fill tenant, amount and date.');

  if (!id) {
    const fd = new FormData();
    fd.append('tenant_id', tenant_id); fd.append('amount', amount); fd.append('date', date); fd.append('description', desc);
    const r = await fetch('payments.php', { method:'POST', body: fd });
    const j = await r.json();
    if (j.status==='ok') { await loadPayments(); closeModal('paymentModal'); }
    else alert('Error saving payment');
  } else {
    const body = `id=${encodeURIComponent(id)}&tenant_id=${encodeURIComponent(tenant_id)}&amount=${encodeURIComponent(amount)}&date=${encodeURIComponent(date)}&description=${encodeURIComponent(desc)}`;
    const r = await fetch('payments.php', { method:'PUT', body: body, headers:{'Content-Type':'application/x-www-form-urlencoded'} });
    const j = await r.json();
    if (j.status==='ok') { await loadPayments(); closeModal('paymentModal'); }
    else alert('Error updating payment');
  }
}

async function startEditPayment(id){
  const p = payments.find(x=>Number(x.id)===Number(id));
  if (!p) return alert('Payment not found');
  qsel('paymentId').value = p.id;
  qsel('paymentTenant').value = p.tenant_id;
  qsel('paymentAmount').value = p.amount;
  qsel('paymentDate').value = p.date;
  qsel('paymentDesc').value = p.description || '';
  qsel('paymentModalTitle').innerText = 'Edit Payment';
  qsel('paymentModal').style.display='flex';
}

async function deletePayment(id){
  if (!confirm('Delete this payment?')) return;
  const body = `id=${encodeURIComponent(id)}`;
  const r = await fetch('payments.php', { method:'DELETE', body: body, headers:{'Content-Type':'application/x-www-form-urlencoded'} });
  const j = await r.json();
  if (j.status==='ok') await loadPayments();
  else alert('Error deleting payment');
}

/* ------------------------
   Receipts & printing
------------------------ */
async function printReceipt(paymentId){
  // create permanent receipt row
  // First, fetch payment to get tenant_id
  const resp = await fetch('get_payment.php?id=' + encodeURIComponent(paymentId));
  const j = await resp.json();
  if (!j || j.status !== 'ok') return alert('Payment not found');
  const p = j.data;

  // create receipt on server
  const fd = new FormData();
  fd.append('payment_id', paymentId);
  fd.append('tenant_id', p.tenant_id);
  const r = await fetch('create_receipt.php', { method:'POST', body: fd });
  const jr = await r.json();
  if (!jr || !jr.success) return alert('Failed to create receipt: ' + (jr.message || ''));

  const receiptNumber = jr.receipt_number;

  // generate receipt PDF (jsPDF)
  const { jsPDF } = window.jspdf;
  const doc = new jsPDF({ orientation: 'portrait', unit: 'mm', format: [80, 200] });
  let y = 8;
  doc.setFontSize(12); doc.setFont('helvetica','bold'); doc.text('Tenant Management System', 40, y, {align:'center'}); y += 6;
  doc.setFontSize(9); doc.setFont('helvetica','normal'); doc.text('Official Payment Receipt', 40, y, {align:'center'}); y += 6;
  doc.setFontSize(9); doc.text(`Receipt No: ${receiptNumber}`, 40, y, {align:'center'}); y += 6;
  doc.text('------------------------------', 40, y, {align:'center'}); y += 6;
  doc.setFontSize(9);
  doc.text(`Tenant : ${p.tenant_name}`, 10, y); y += 5;
  doc.text(`House  : ${p.house_no || '-'}`, 10, y); y += 5;
  doc.text(`Contact: ${p.contact || '-'}`, 10, y); y += 5;
  doc.text(`Amount : Ksh ${Number(p.amount).toLocaleString()}`, 10, y); y += 6;
  doc.text(`Date   : ${p.date}`, 10, y); y += 6;
  doc.text(`Method : ${p.description || '-'}`, 10, y); y += 8;
  doc.text('------------------------------', 40, y, {align:'center'}); y += 8;
  doc.setFontSize(8); doc.text('Thank you for your payment!', 40, y, {align:'center'}); y += 5;
  doc.text('Tenant Management System', 40, y, {align:'center'});

  doc.save(`${receiptNumber}_${sanitizeFilename(p.tenant_name)}_receipt.pdf`);
}

/* ------------------------
   Reports & exports
------------------------ */
function buildQS(obj){ return Object.keys(obj).map(k => encodeURIComponent(k) + '=' + encodeURIComponent(obj[k]||'')).join('&'); }

async function generateReport(){
  const from = qsel('reportFrom').value || '';
  const to   = qsel('reportTo').value || '';
  const method = qsel('reportMethod').value || 'all';
  const qs = buildQS({from,to,method});
  const r = await fetch('payments.php?' + qs);
  const j = await r.json();
  if (!j || j.status !== 'ok') return alert('Failed');
  // populate table
  const table = qsel('reportTable');
  table.innerHTML = `<tr><th>Date</th><th>Tenant</th><th>Amount</th><th>Method</th></tr>`;
  let total=0;
  j.data.forEach(p=>{
    total += Number(p.amount);
    const row = table.insertRow();
    row.innerHTML = `<td>${escapeHtml(p.date)}</td><td>${escapeHtml(p.tenant_name)}</td><td>Ksh ${Number(p.amount).toLocaleString()}</td><td>${escapeHtml(p.description||'')}</td>`;
  });
  qsel('reportPaymentTotal').textContent = 'Ksh ' + Number(total).toLocaleString();
  qsel('reportTenantCount').textContent = tenants.length;
  qsel('reportOutstanding').textContent = 'Ksh ' + Number(outstandingBalance).toLocaleString();
}

function exportToCSV(){
  const from = qsel('reportFrom').value || '';
  const to   = qsel('reportTo').value || '';
  const method = qsel('reportMethod').value || 'all';
  const qs = buildQS({from,to,method});
  window.location = 'export_report_csv.php?' + qs;
}

async function downloadReportPDF(){
  const from = qsel('reportFrom').value || '';
  const to   = qsel('reportTo').value || '';
  const method = qsel('reportMethod').value || 'all';
  const qs = buildQS({from,to,method});
  const r = await fetch('payments.php?' + qs);
  const j = await r.json();
  if (!j || j.status !== 'ok') return alert('No data');

  const { jsPDF } = window.jspdf;
  const doc = new jsPDF('p','pt','a4');
  doc.setFontSize(14); doc.text('Tenant Management System - Payments Report', 40, 40);
  doc.setFontSize(10); doc.text(`Generated: ${new Date().toLocaleString()}`, 40, 56);
  const body = j.data.map(x => [x.date, x.tenant_name || '', Number(x.amount).toLocaleString(), x.description || '']);
  doc.autoTable({ head:[['Date','Tenant','Amount (Ksh)','Method']], body, startY:80, styles:{fontSize:10, cellPadding:4} });
  doc.save('payments_report_' + (new Date()).toISOString().slice(0,19).replace(/[:T]/g,'_') + '.pdf');
}

/* ------------------------
   Charts
------------------------ */
let paymentsChart = null;
let summaryChart = null;
function updateCharts(){
  const months = ["Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec"];
  const monthlyTotals = new Array(12).fill(0);
  payments.forEach(p => {
    const d = new Date(p.date);
    if (!isNaN(d)) monthlyTotals[d.getMonth()] += Number(p.amount) || 0;
  });
  const paymentsCanvas = qsel('paymentsChart');
  if (paymentsCanvas) {
    const ctx = paymentsCanvas.getContext('2d');
    if (paymentsChart) paymentsChart.destroy();
    paymentsChart = new Chart(ctx, { type:'bar', data:{ labels: months, datasets:[{ label:'Payments (Ksh)', data: monthlyTotals }] }, options:{ responsive:true, plugins:{legend:{display:false}}, scales:{ y:{ beginAtZero:true } } } });
  }
  const totalCollected = payments.reduce((s,p)=>s+Number(p.amount||0),0);
  const pending = outstandingBalance - totalCollected;
  const summaryCanvas = qsel('summaryChart');
  if (summaryCanvas) {
    const ctx2 = summaryCanvas.getContext('2d');
    if (summaryChart) summaryChart.destroy();
    summaryChart = new Chart(ctx2, { type:'pie', data:{ labels:['Collected','Pending'], datasets:[{ data:[totalCollected, pending>0?pending:0] }] }, options:{ responsive:true } });
  }
}

/* ------------------------
   Utilities & UI
------------------------ */
function updateCounts(){ qsel('tenantCount').textContent = tenants.length; }
function setOutstandingBalance(){ const v = qsel('balanceInput').value; if (v===''||isNaN(v)) return alert('Enter a valid number'); outstandingBalance = Number(v); qsel('outstandingBalance').textContent = 'Ksh ' + Number(outstandingBalance).toLocaleString(); updateCharts(); alert('Outstanding updated'); }

/* Navigation */
function showPage(pageId, ev){
  document.querySelectorAll('.page').forEach(p=>p.classList.remove('active'));
  const el = document.getElementById(pageId); if (el) el.classList.add('active');
  document.querySelectorAll('.sidebar a').forEach(a=>a.classList.toggle('active', a.getAttribute('data-page')===pageId));
  if (pageId==='reports') generateReport();
  if (pageId==='dashboard') updateCharts();
  if (ev && ev.preventDefault) ev.preventDefault();
}

/* Filters */
function attachFilters(){
  const tenantSearch = qsel('tenantSearch');
  if (tenantSearch) tenantSearch.addEventListener('input', function(){
    const filter = this.value.toLowerCase();
    document.querySelectorAll('#tenantTable tr:not(:first-child)').forEach(r=> r.style.display = r.textContent.toLowerCase().includes(filter) ? '' : 'none');
  });
  const paymentSearch = qsel('paymentSearch');
  if (paymentSearch) paymentSearch.addEventListener('input', function(){
    const filter = this.value.toLowerCase();
    document.querySelectorAll('#paymentTable tr:not(:first-child)').forEach(r=> r.style.display = r.textContent.toLowerCase().includes(filter) ? '' : 'none');
  });
}

/* Password toggle (simple) */
document.addEventListener('click', (e)=>{
  if (e.target && e.target.id === 'toggleOldPw'){ const el = qsel('oldPassword'); if(!el) return; el.type = el.type==='password'?'text':'password'; e.target.textContent = el.type==='password'?'🙈':'👁️'; }
  if (e.target && e.target.id === 'toggleNewPw'){ const el = qsel('newPassword'); if(!el) return; el.type = el.type==='password'?'text':'password'; e.target.textContent = el.type==='password'?'🙈':'👁️'; }
});

/* ------------------------
   Init
------------------------ */
document.addEventListener('DOMContentLoaded', async ()=>{
  attachFilters();
  await loadTenants();
  await loadPayments();
  updateRecentPayments();
  renderActivityUI();
  updateOutstandingBalanceUI();
  showPage('dashboard', null);
});

/* Activity log minimal rendering */
function addActivity(msg){ activities.unshift({ time: new Date().toLocaleString(), msg }); if (activities.length>40) activities.length=40; renderActivityUI(); }
function renderActivityUI(){ const ul=qsel('recentActivity'); ul.innerHTML=''; activities.forEach(a=>{ const li=document.createElement('li'); li.textContent = `${a.time}: ${a.msg}`; ul.appendChild(li); }); }

/* Update outstanding UI left as function */
function updateOutstandingBalanceUI(){ qsel('outstandingBalance').textContent = 'Ksh ' + Number(outstandingBalance).toLocaleString(); qsel('reportOutstanding').textContent = 'Ksh ' + Number(outstandingBalance).toLocaleString(); }

// --------------------
// Password update logic
// --------------------
async function changePassword() {
  const oldPassword = document.getElementById("oldPassword").value.trim();
  const newPassword = document.getElementById("newPassword").value.trim();
  const status = document.getElementById("pwStatus");

  if (!oldPassword || !newPassword) {
    status.textContent = "Please fill in both fields.";
    status.style.color = "red";
    return;
  }

  const response = await fetch("update_password.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ oldPassword, newPassword })
  });

  const result = await response.json();

  if (result.status === "success") {
    status.textContent = result.message;
    status.style.color = "green";
    document.getElementById("oldPassword").value = "";
    document.getElementById("newPassword").value = "";
  } else {
    status.textContent = result.message;
    status.style.color = "red";
  }
}
// Toggle theme
function toggleTheme() {
  document.body.classList.toggle("dark-mode");

  // Optional: Save preference to localStorage
  if (document.body.classList.contains("dark-mode")) {
    localStorage.setItem("theme", "dark");
  } else {
    localStorage.setItem("theme", "light");
  }
}

// Load saved theme on page load
window.addEventListener("DOMContentLoaded", () => {
  if (localStorage.getItem("theme") === "dark") {
    document.body.classList.add("dark-mode");
  }
});

</script>
</body>
</html>
