<?php
if(session_status() == PHP_SESSION_NONE) session_start();
include 'config.php';

if(!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1){
    die('Access denied');
}

if(isset($_POST['status'])){
    $status = $_POST['status'] == 1 ? 1 : 0;
    file_put_contents($maintenance_file, $status);
    echo 'success'; // your admin JS handles it silently
}
?>
