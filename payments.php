<?php
// payments.php
session_start();
require 'db.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // params: optional from, to, method
    $from = $_GET['from'] ?? null;
    $to = $_GET['to'] ?? null;
    $paymethod = $_GET['method'] ?? null;

    $sql = "SELECT p.id, p.tenant_id, p.amount, p.date, p.description, t.name AS tenant_name, t.house_no, t.contact
            FROM payments p
            LEFT JOIN tenants t ON p.tenant_id = t.id
            WHERE 1=1 ";
    $types = ''; $params = [];
    if ($from) { $sql .= " AND p.date >= ? "; $types .= 's'; $params[] = $from; }
    if ($to)   { $sql .= " AND p.date <= ? "; $types .= 's'; $params[] = $to; }
    if ($paymethod && $paymethod !== 'all') { $sql .= " AND p.description = ? "; $types .= 's'; $params[] = $paymethod; }

    $sql .= " ORDER BY p.date ASC, p.id ASC";
    $stmt = $conn->prepare($sql);
    if ($types) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = [];
    while ($r = $res->fetch_assoc()) $rows[] = $r;
    echo json_encode(['status'=>'ok','data'=>$rows]);
    $stmt->close();
    exit;
}

if ($method === 'POST') {
    // create payment
    $tenant_id = $_POST['tenant_id'] ?? null;
    $amount = $_POST['amount'] ?? null;
    $date = $_POST['date'] ?? null;
    $description = $_POST['description'] ?? null;
    if (!$tenant_id || !$amount || !$date) { http_response_code(400); echo json_encode(['status'=>'error','message'=>'Missing fields']); exit; }

    $stmt = $conn->prepare("INSERT INTO payments (tenant_id, amount, date, description) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('idss', $tenant_id, $amount, $date, $description);
    if ($stmt->execute()) {
        echo json_encode(['status'=>'ok','insert_id'=>$stmt->insert_id]);
    } else {
        http_response_code(500); echo json_encode(['status'=>'error','message'=>'DB error']);
    }
    $stmt->close();
    exit;
}

if ($method === 'PUT') {
    parse_str(file_get_contents('php://input'), $put);
    $id = $put['id'] ?? null;
    $tenant_id = $put['tenant_id'] ?? null;
    $amount = $put['amount'] ?? null;
    $date = $put['date'] ?? null;
    $description = $put['description'] ?? null;
    if (!$id || !$tenant_id || !$amount || !$date) { http_response_code(400); echo json_encode(['status'=>'error','message'=>'Missing fields']); exit; }
    $stmt = $conn->prepare("UPDATE payments SET tenant_id=?, amount=?, date=?, description=? WHERE id=?");
    $stmt->bind_param('idssi', $tenant_id, $amount, $date, $description, $id);
    if ($stmt->execute()) echo json_encode(['status'=>'ok']);
    else { http_response_code(500); echo json_encode(['status'=>'error','message'=>'DB error']); }
    $stmt->close();
    exit;
}

if ($method === 'DELETE') {
    parse_str(file_get_contents('php://input'), $del);
    $id = $del['id'] ?? null;
    if (!$id) { http_response_code(400); echo json_encode(['status'=>'error','message'=>'Missing id']); exit; }
    $stmt = $conn->prepare("DELETE FROM payments WHERE id=?");
    $stmt->bind_param('i', $id);
    if ($stmt->execute()) echo json_encode(['status'=>'ok']);
    else { http_response_code(500); echo json_encode(['status'=>'error','message'=>'DB error']); }
    $stmt->close();
    exit;
}
