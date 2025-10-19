<?php
session_start();
include 'master_conn.php'; // master registry connection

// ✅ Only admins can access
if (!isset($_SESSION['user_id']) || empty($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: login.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $client_name = trim($_POST['client_name']);
    $db_name = trim($_POST['db_name']);

    // Generate a unique client code (8 characters)
    $client_code = substr(md5(uniqid()), 0, 8);

    // Insert into master registry
    $stmt = $master_conn->prepare("INSERT INTO clients (client_name, client_code, db_name) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $client_name, $client_code, $db_name);
    if($stmt->execute()){
        $success = "Client added successfully! Client code: <b>$client_code</b>";
    } else {
        $error = "Error: " . $stmt->error;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Client</title>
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

.container {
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
    margin: 10px auto;
    border-radius: 8px;
    border: 1px solid #ccc;
    font-size: 15px;
    display: block;
    transition: 0.3s;
    box-sizing: border-box;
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
    margin-top: 15px;
}

button:hover {
    background: #5590e6;
}

.success {
    background: #d4edda;
    color: #155724;
    padding: 10px;
    border-radius: 8px;
    margin-bottom: 10px;
}

.error {
    background: #f8d7da;
    color: #721c24;
    padding: 10px;
    border-radius: 8px;
    margin-bottom: 10px;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-15px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>
</head>
<body>
<div class="container">
    <h2>Add New Client</h2>

    <?php if(isset($success)) echo "<div class='success'>$success</div>"; ?>
    <?php if(isset($error)) echo "<div class='error'>$error</div>"; ?>

    <form method="POST">
        <div class="input-container" style="position:relative;">
            <input type="text" name="client_name" placeholder="Client Name" required>
        </div>
        <div class="input-container" style="position:relative;">
            <input type="text" name="db_name" placeholder="Client Database Name" required>
        </div>
        <button type="submit">Add Client</button>
    </form>
</div>
</body>
</html>
