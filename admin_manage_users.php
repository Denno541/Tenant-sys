<!-- admin_manage_users.php -->
<h3>Manage Users 👥</h3>
<div class="card">
    <?php
    // Fetch all users from DB
    $stmt = $conn->prepare("SELECT id, email, is_admin FROM users ORDER BY id ASC");
    $stmt->execute();
    $result = $stmt->get_result();

    echo "<table border='1' cellpadding='8' cellspacing='0' style='width:100%; border-collapse:collapse;'>";
    echo "<tr><th>ID</th><th>Email</th><th>Admin</th><th>Actions</th></tr>";

    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "<td>" . ($row['is_admin'] ? 'Yes' : 'No') . "</td>";
        echo "<td>";
        echo "<a href='admin.php?page=manage_users&delete={$row['id']}' style='color:red;'>Delete</a>";
        echo "</td>";
        echo "</tr>";
    }
    echo "</table>";

    // Delete user if requested
    if (isset($_GET['delete'])) {
        $delete_id = intval($_GET['delete']);
        if ($delete_id !== $user_id) { // prevent deleting self
            $stmt_del = $conn->prepare("DELETE FROM users WHERE id=?");
            $stmt_del->bind_param("i", $delete_id);
            $stmt_del->execute();
            echo "<script>window.location='admin.php?page=manage_users';</script>";
        } else {
            echo "<p style='color:red;'>You cannot delete your own admin account!</p>";
        }
    }
    ?>
</div>
