<!-- admin_add_admin.php -->
<h3>Add New Admin 👑</h3>
<div class="card">
  <form method="POST">
    <input type="email" name="email" placeholder="Admin Email" required style="width: 100%; padding: 8px; margin:5px 0;">
    <input type="password" name="password" placeholder="Password" required style="width: 100%; padding: 8px; margin:5px 0;">
    <button type="submit" style="padding:10px 15px; margin-top:5px;">Add Admin</button>
  </form>

  <?php
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $email = $_POST['email'];
      $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

      $stmt = $conn->prepare("INSERT INTO users (email, password, is_admin) VALUES (?, ?, 1)");
      $stmt->bind_param("ss", $email, $password);

      if ($stmt->execute()) {
          echo "<p style='color:green;'>New admin added successfully!</p>";
      } else {
          echo "<p style='color:red;'>Error: Email may already exist.</p>";
      }
  }
  ?>
</div>
