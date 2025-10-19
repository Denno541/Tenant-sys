<?php
include 'db.php';

session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE email=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {

            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['is_admin'] = isset($user['is_admin']) ? (int)$user['is_admin'] : 0;

            // --- LOG THE LOGIN ACTIVITY ---
            $activity = "Logged in";
            $stmt2 = $conn->prepare("INSERT INTO activities (user_id, activity) VALUES (?, ?)");
            $stmt2->bind_param("is", $_SESSION['user_id'], $activity);
            $stmt2->execute();
            $stmt2->close();
            // ------------------------------

            // Redirect to system
            header("Location: System.php");
            exit();
        } else {
            echo "<script>alert('Invalid password');</script>";
        }
    } else {
        echo "<script>alert('No account found');</script>";
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login</title>
  <style>
    body {
      font-family: 'Poppins', sans-serif;
      background: linear-gradient(135deg, #89f7fe, #66a6ff);
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
      margin: 0;
    }

    .login-container {
      background: #fff;
      padding: 40px;
      border-radius: 15px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.1);
      width: 100%;
      max-width: 380px;
      text-align: center;
      animation: fadeIn 0.8s ease-in-out;
    }

    h2 {
      color: #333;
      margin-bottom: 20px;
    }

    input {
      width: 90%;
      padding: 12px;
      margin: 10px 0;
      border: 1px solid #ccc;
      border-radius: 8px;
      font-size: 15px;
      transition: 0.3s;
    }

    input:focus {
      border-color: #66a6ff;
      outline: none;
    }

    button {
      background: #66a6ff;
      color: white;
      border: none;
      padding: 12px 25px;
      border-radius: 8px;
      cursor: pointer;
      transition: 0.3s;
      width: 100%;
      font-size: 16px;
    }

    button:hover {
      background: #5590e6;
    }

    a {
      color: #66a6ff;
      text-decoration: none;
      font-weight: 500;
    }

    a:hover {
      text-decoration: underline;
    }

    p {
      margin-top: 15px;
      font-size: 14px;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(-15px); }
      to { opacity: 1; transform: translateY(0); }
    }
  </style>
</head>
<body>
  <div class="login-container">
    <h2>Login</h2>
    <form method="POST" action="">
 <!-- Email input wrapped in container -->
<div class="input-container" style="position:relative; width:90%; margin:10px auto;">
  <input type="email" name="email" placeholder="Email" required
         style="width:100%; padding:12px; border:1px solid #ccc; border-radius:8px; font-size:15px; box-sizing: border-box;
">
</div>

<!-- Password input with toggle -->
<div class="input-container" style="position:relative; width:90%; margin:10px auto;">
  <input type="password" id="password" name="password" placeholder="Enter your password"
         style="width:100%; padding:12px 40px 12px 12px; border:1px solid #ccc; border-radius:8px; font-size:15px; box-sizing: border-box;
">
  <span id="togglePassword"
        style="position:absolute; right:10px; top:50%; transform:translateY(-50%); cursor:pointer; font-size:18px; user-select:none;">🙈</span>
</div>


      <button type="submit">Login</button>
    </form>
    <p>Don’t have an account? <a href="register.php">Create one</a></p>
    <p><a href="forgot_password.php">Forgot your password?</a></p>
  </div>
  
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
