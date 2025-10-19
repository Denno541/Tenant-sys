<?php
session_start();
include 'db.php';
include 'config.php';

// ✅ Only admins can access
if (!isset($_SESSION['user_id']) || empty($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: login.php");
    exit();
}

// Optional: get admin info
$user_id = $_SESSION['user_id'];
$query = $conn->prepare("SELECT email FROM users WHERE id = ?");
$query->bind_param("i", $user_id);
$query->execute();
$result = $query->get_result();
$admin = $result->fetch_assoc();

// Determine which page to load
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Panel</title>
  <style>
    body {
      font-family: 'Poppins', sans-serif;
      background: linear-gradient(135deg, #89f7fe, #66a6ff);
      display: flex;
      justify-content: center;
      align-items: flex-start;
      min-height: 100vh;
      margin: 0;
      padding: 20px;
    }
    .sidebar {
      width: 220px;
      background: #fff;
      border-radius: 12px;
      padding: 20px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.1);
      margin-right: 20px;
    }
    .sidebar h2 { font-size: 18px; margin-bottom: 15px; }
    .sidebar a {
      display: block;
      margin: 10px 0;
      color: #66a6ff;
      text-decoration: none;
      font-weight: 500;
      padding: 8px;
      border-radius: 6px;
      transition: background 0.3s;
    }
    .sidebar a:hover { background: #5590e6; color: white; }
    .sidebar .logout { background: #f44336; color: white; }
    .sidebar .logout:hover { background: #e03127; }

    .content {
      flex: 1;
      background: #fff;
      border-radius: 12px;
      padding: 20px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.1);
      min-height: 400px;
    }
    .maintenance-banner {
    position: fixed;
    top: 10px;
    right: 10px;
    background: orange;
    color: white;
    font-weight: bold;
    padding: 10px 15px;
    border-radius: 8px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.2);
    z-index: 9999;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.05); }
}


    h3 { margin-top: 0; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
    th { background: #f0f0f0; }
  </style>
</head>
<body>

  <div class="sidebar">
    <h2>👑 Admin Panel</h2>
    <p><b><?php echo htmlspecialchars($admin['email']); ?></b></p>
    <a href="admin.php?page=dashboard">Dashboard</a>
    <a href="admin.php?page=manage_users">Manage Users</a>
    <a href="admin.php?page=add_admin">Add Admin</a>
    <a href="admin.php?page=site_settings">Site Settings</a>
    <a href="admin.php?page=view_reports">View Reports</a>
    <a href="logout.php" class="logout">Logout</a>
  </div>

  <div class="content">
    <?php
    switch($page) {
        case 'manage_users':
            include 'admin_manage_users.php';
            break;
        case 'site_settings':
            include 'admin_site_settings.php';
            break;
             case 'add_admin':          // ✅ New admin page
        include 'admin_add_admin.php';
        break;
        case 'view_reports':
            include 'admin_view_reports.php';
            break;
        case 'dashboard':
default:
    ?>
    <h3 style="margin-bottom: 20px; font-size:1.8em;">Dashboard Overview</h3>

    <!-- Cards Section -->
    <div style="display: flex; flex-wrap: wrap; gap: 20px;" class="dashboard-cards">
        <!-- Total Users Card -->
        <div class="dashboard-card" style="background: linear-gradient(to right, #00f2fe, #4facfe);">
            <h4>👥 Total Users</h4>
            <p class="card-number">
                <?php
                $result = $conn->query("SELECT COUNT(*) as total FROM users");
                $row = $result->fetch_assoc();
                echo $row['total'];
                ?>
            </p>
        </div>

        <!-- Total Admins Card -->
        <div class="dashboard-card" style="background: linear-gradient(to right, #38f9d7, #43e97b);">
            <h4>👑 Admins</h4>
            <p class="card-number">
                <?php
                $result = $conn->query("SELECT COUNT(*) as total FROM users WHERE is_admin=1");
                $row = $result->fetch_assoc();
                echo $row['total'];
                ?>
            </p>
        </div>
    </div>

    <!-- Quick Info Panel -->
    <div class="quick-info">
        <h4>Quick Info</h4>
        <ul>
            <li>👤Logged in as: <b><?php echo htmlspecialchars($admin['email']); ?></b></li>
            <li>Maintenance Mode: <b><?php echo (isset($maintenance_mode) && $maintenance_mode==1) ? 'ON' : 'OFF'; ?></b></li>
            <li>Total Users: <b><?php
                $result = $conn->query("SELECT COUNT(*) as total FROM users");
                $row = $result->fetch_assoc();
                echo $row['total'];
            ?></b></li>
            <li>Total Admins: <b><?php
                $result = $conn->query("SELECT COUNT(*) as total FROM users WHERE is_admin=1");
                $row = $result->fetch_assoc();
                echo $row['total'];
            ?></b></li>
        </ul>
    </div>

    <!-- Recent Users Table -->
    <div class="recent-users">
        <h4>Recent Users</h4>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Email</th>
                        <th>Role</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $result = $conn->query("SELECT id, email, is_admin FROM users ORDER BY id DESC LIMIT 5");
                    $rowCount = 0;
                    while($user = $result->fetch_assoc()):
                        $rowBg = $rowCount % 2 === 0 ? '#f9f9f9' : '#ffffff';
                        $rowCount++;
                    ?>
                    <tr style="background: <?php echo $rowBg; ?>;">
                        <td><?php echo $user['id']; ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><?php echo $user['is_admin'] ? 'Admin' : 'User'; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Styles for fully responsive dashboard -->
    <style>
        /* Card styling */
        .dashboard-card {
            flex: 1;
            min-width: 180px;
            color: #fff;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .dashboard-card:hover {
            transform: translateY(-5px);
        }
        .card-number {
            font-size: 26px;
            font-weight: bold;
            margin-top: 10px;
        }

        /* Quick Info styling */
        .quick-info {
            margin-top: 30px;
            background: #f9f9f9;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 6px 15px rgba(0,0,0,0.05);
        }
        .quick-info ul {
            list-style: none;
            padding: 0;
            line-height: 1.8;
        }

        /* Recent Users table styling */
        .recent-users {
            margin-top: 30px;
        }
        .recent-users h4 {
            margin-bottom: 15px;
        }
        .table-container {
            overflow-x:auto;
            border-radius:12px;
            box-shadow:0 6px 15px rgba(0,0,0,0.05);
        }
        .table-container table {
            width:100%;
            border-collapse: separate;
            border-spacing:0;
            border-radius:12px;
            overflow:hidden;
        }
        .table-container th {
            padding:12px;
            text-align:left;
            background: linear-gradient(to right, #43e97b, #38f9d7);
            color: #f0f0f0;
            font-weight:bold;
        }
        .table-container td {
            padding:10px;
        }

        /* Responsive styling */
        @media (max-width: 1024px) {
            .dashboard-card {
                min-width: 45%;
            }
        }
        @media (max-width: 768px) {
            .dashboard-cards {
                flex-direction: column;
            }
            .dashboard-card {
                width: 100%;
            }
            h3 { font-size: 1.5em; }
            .card-number { font-size: 22px; }
            .quick-info, .recent-users { padding: 15px; }
            .table-container th, .table-container td { padding: 8px; font-size: 14px; }
        }
        @media (max-width: 480px) {
            h3 { font-size: 1.3em; }
            .card-number { font-size: 20px; }
            .table-container th, .table-container td { padding: 6px; font-size: 12px; }
        }
    </style>
    <?php
    break;


    }
    ?>
    <?php if(isset($maintenance_mode) && $maintenance_mode == 1): ?>
  <div class="maintenance-banner">
    ⚠️ Maintenance Mode is ON
  </div>
<?php endif; ?>
  </div>
  
</body>
</html>
