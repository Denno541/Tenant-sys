<?php
include 'db.php';


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];

    $sql = "SELECT * FROM users WHERE email=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $token = bin2hex(random_bytes(32)); // secure token

        // ✅ ADD THIS LINE (token valid for 1 hour)
        $expiry = date("Y-m-d H:i:s", strtotime("+1 hour"));

        // ✅ INCLUDE expiry in your UPDATE query
        $update = $conn->prepare("UPDATE users SET reset_token=?, token_expiry=? WHERE email=?");
        $update->bind_param("sss", $token, $expiry, $email);
        $update->execute();

        $reset_link = "reset_password.php?email=$email&token=$token";
        echo "<script>alert('Password reset link generated!');</script>";
        echo "<div style='text-align:center;margin-top:50px;'>
                <h2>Reset Link Created ✅</h2>
                <p>Copy this link to reset your password:</p>
                <a href='$reset_link' style='color:#007bff;'>$reset_link</a><br><br>
                <a href='login.php' style='text-decoration:none;color:#555;'>Back to Login</a>
              </div>";
        exit();
    } else {
        echo "<script>alert('No account found with that email.');</script>";
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Forgot Password</title>
  <style>
    body {
      margin: 0;
      font-family: 'Poppins', sans-serif;
      height: 100vh;
      background: linear-gradient(135deg, #89f7fe, #66a6ff);
      display: flex;
      justify-content: center;
      align-items: center;
    }
    .box {
      background: #fff;
      border-radius: 18px;
      box-shadow: 0 12px 35px rgba(0,0,0,0.1);
      padding: 40px;
      text-align: center;
      width: 90%;
      max-width: 380px;
      transition: transform 0.3s ease;
    }
    .box:hover {
      transform: translateY(-5px);
    }
    h2 {
      color: #333;
      margin-bottom: 20px;
    }
    input {
      width: 85%;
      padding: 12px;
      border: 1px solid #ccc;
      border-radius: 8px;
      font-size: 15px;
      margin-bottom: 15px;
      outline: none;
    }
    button {
      background: #66a6ff;
      color: white;
      border: none;
      padding: 12px;
      border-radius: 8px;
      width: 100%;
      font-size: 16px;
      cursor: pointer;
      transition: background 0.3s;
    }
    button:hover {
      background: #5595ff;
    }
    a {
      display: inline-block;
      margin-top: 10px;
      color: #66a6ff;
      text-decoration: none;
      font-size: 14px;
    }
    a:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>
  <div class="box">
    <h2>Forgot Password</h2>
    <form method="POST">
      <input type="email" name="email" placeholder="Enter your email" required><br>
      <button type="submit">Send Reset Link</button>
    </form>
    <a href="login.php">← Back to Login</a>
  </div>
</body>
</html>
