<?php
// master_conn.php
// Connection to the master registry database (all clients info)

// Database credentials
$host = 'localhost';
$user = 'root';
$password = ''; // change if your MySQL root has a password
$master_db = 'master_registry'; // the database that stores all clients

// Create connection
$master_conn = new mysqli($host, $user, $password, $master_db);

// Check connection
if ($master_conn->connect_error) {
    die("Connection to master registry failed: " . $master_conn->connect_error);
}
?>
