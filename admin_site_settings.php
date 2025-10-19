<?php
// Only start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

include 'config.php';

// Only admins can access
if(!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1){
    header("Location: login.php");
    exit;
}

// Get current maintenance status from config.php
$maintenance = $maintenance_mode ?? 0;
?>

<h3>Settings ⚙️</h3>
<div class="card">
  <h3>Maintenance Mode</h3>
  <button id="maintenanceBtn" class="btn <?php echo $maintenance ? 'on' : 'off'; ?>">
    Maintenance: <?php echo $maintenance ? 'ON' : 'OFF'; ?>
  </button>
</div>

<style>
  .btn.on { background-color: green; color: white; }
  .btn.off { background-color: red; color: white; }
</style>

<script>
const btn = document.getElementById('maintenanceBtn');

btn.addEventListener('click', () => {
    // Determine new status
    const newStatus = btn.classList.contains('off') ? 1 : 0;

    fetch('toggle_maintenance.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: 'status=' + newStatus
})
.then(res => res.text())
.then(data => {
    if(data === 'success'){
        if(newStatus){
            btn.textContent = 'Maintenance: ON';
            btn.classList.replace('off', 'on');
        } else {
            btn.textContent = 'Maintenance: OFF';
            btn.classList.replace('on', 'off');
        }
    }
});

});
</script>
