<!-- admin_view_reports.php -->
<h3>View Reports 📊</h3>
<div class="card">
    <?php
    // Example: fetch some report data from database
    // Replace with your actual report queries
    $stmt = $conn->prepare("SELECT id, email, created_at FROM users ORDER BY created_at DESC");
    $stmt->execute();
    $result = $stmt->get_result();

    echo "<table border='1' cellpadding='8' cellspacing='0' style='width:100%; border-collapse:collapse;'>";
    echo "<tr><th>ID</th><th>Email</th><th>Registered At</th></tr>";

    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "<td>{$row['created_at']}</td>";
        echo "</tr>";
    }

    echo "</table>";
    ?>
</div>
