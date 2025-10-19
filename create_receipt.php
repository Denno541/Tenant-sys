<?php
// create_receipt.php
session_start();
require 'db.php';
header('Content-Type: application/json; charset=utf-8');

$payment_id = $_POST['payment_id'] ?? null;
$tenant_id  = $_POST['tenant_id'] ?? null;

if (!$payment_id || !$tenant_id) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'Missing']); exit; }

$conn->begin_transaction();

try {
    // Insert placeholder to get auto-increment id
    $stmt = $conn->prepare("INSERT INTO receipts (receipt_number, payment_id, tenant_id) VALUES (?, ?, ?)");
    // create a temporary unique receipt_number using uniqid — we'll update with patterned number based on id
    $temp = 'TMP-' . bin2hex(random_bytes(4));
    $stmt->bind_param('sii', $temp, $payment_id, $tenant_id);
    if (!$stmt->execute()) throw new Exception('Insert failed');
    $rid = $stmt->insert_id;
    $stmt->close();

    // Build a nice receipt_number: RCT-YYYYMMDD-<rid padded>
    $date = new DateTime();
    $receipt_number = 'RCT-' . $date->format('Ymd') . '-' . str_pad($rid, 5, '0', STR_PAD_LEFT);

    // Update the row with formatted receipt_number
    $stmt2 = $conn->prepare("UPDATE receipts SET receipt_number=? WHERE id=?");
    $stmt2->bind_param('si', $receipt_number, $rid);
    if (!$stmt2->execute()) throw new Exception('Update failed');
    $stmt2->close();

    $conn->commit();
    echo json_encode(['success'=>true,'receipt_number'=>$receipt_number,'receipt_id'=>$rid]);
    exit;
} catch (Exception $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
    exit;
}
