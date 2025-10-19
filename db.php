<?php
$host = "localhost";     // or your hosting server
$user = "root";          // your DB username
$pass = "";              // your DB password
$dbname = "gallery_db";  // your database name

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>