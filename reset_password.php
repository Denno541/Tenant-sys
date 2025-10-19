<?php
include 'db.php';

session_start();

if (!isset($_GET['email']) || !isset($_GET['token'])) {
    die("Invalid password reset link.");
}

$email = $_GET['email'];
$token = $_GET['token'];

// Check if token is valid
$sql = "SELECT * FROM users WHERE email=? AND reset_token=? AND token_expiry > NOW()";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $email, $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Invalid or expired token.");
}

// Update password when form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $new_password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $update_sql = "UPDATE users SET password=?, reset_token=NULL, token_expiry=NULL WHERE email=?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("ss", $new_password, $email);

    if ($update_stmt->execute()) {
        echo "<script>alert('Password has been reset successfully! You can now log in.'); window.location='login.php';</script>";
    } else {
        echo "<script>alert('Something went wrong. Please try again.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reset Password</title>
  <style>
    body {
      background: linear-gradient(135deg, #a1c4fd, #c2e9fb);
      font-family: Arial, sans-serif;
      text-align: center;
      margin-top: 100px;
    }
    form {
      background: #fff;
      padding: 20px;
      display: inline-block;
      border-radius: 10px;
      box-shadow: 0px 4px 10px rgba(0,0,0,0.1);
    }
    input {
      width: 250px;
      padding: 10px;
      margin: 10px 0;
      border-radius: 5px;
      border: 1px solid #ccc;
    }
    button {
      background: #007bff;
      color: #fff;
      border: none;
      padding: 10px 20px;
      border-radius: 5px;
      cursor: pointer;
    }
    button:hover {
      background: #0056b3;
    }
  </style>
</head>
<body>
  <h2>Reset Your Password</h2>
  <form method="POST">
    <!-- Password input with toggle -->
<div class="input-container" style="position:relative; width:90%; margin:10px auto;">
  <input type="password" id="password" name="password" placeholder="Enter your password"
         style="width:100%; padding:12px 40px 12px 12px; border:1px solid #ccc; border-radius:8px; font-size:15px; box-sizing: border-box;
">
  <span id="togglePassword"
        style="position:absolute; right:10px; top:50%; transform:translateY(-50%); cursor:pointer; font-size:18px; user-select:none;">🙈</span>
</div>
    <button type="submit">Reset Password</button>
  </form>
  <script>
const password = document.getElementById('password');
const toggle = document.getElementById('togglePassword');

toggle.addEventListener('click', () => {
    // toggle the type attribute
    const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
    password.setAttribute('type', type);

    // optional: change the icon
    toggle.textContent = type === 'password' ? '🙈' : '👁️';
});
</script>
</body>
</html>
