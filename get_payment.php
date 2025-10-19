<?php
// get_payment.php
session_start();
require 'db.php';
header('Content-Type: application/json; charset=utf-8');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400); echo json_encode(['status'=>'error','message'=>'Missing id']); exit;
}
$id = (int)$_GET['id'];
$stmt = $conn->prepare("SELECT p.id AS payment_id, p.tenant_id, p.amount, p.date, p.description, t.name AS tenant_name, t.house_no, t.contact
                        FROM payments p LEFT JOIN tenants t ON p.tenant_id=t.id WHERE p.id=? LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();
if (!$row) { http_response_code(404); echo json_encode(['status'=>'error','message'=>'Not found']); exit; }
echo json_encode(['status'=>'ok','data'=>$row]);
$stmt->close();
$conn->close();
