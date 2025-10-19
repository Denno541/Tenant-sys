<?php
include 'db.php';
header('Content-Type: application/json');

$result = $conn->query("SELECT * FROM tenants ORDER BY id DESC");
$tenants = [];

while ($row = $result->fetch_assoc()) {
  $tenants[] = $row;
}

echo json_encode($tenants);
?>
