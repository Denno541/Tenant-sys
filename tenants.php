<?php
// tenants.php
session_start();
require 'db.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // list tenants
    $q = $conn->query("SELECT id, name, house_no, contact, created_at FROM tenants ORDER BY name ASC");
    $rows = [];
    while ($r = $q->fetch_assoc()) $rows[] = $r;
    echo json_encode(['status'=>'ok','data'=>$rows]);
    exit;
}

if ($method === 'POST') {
    // add tenant
    $name = $_POST['name'] ?? '';
    $house = $_POST['house_no'] ?? '';
    $contact = $_POST['contact'] ?? '';
    if (!$name || !$house) { http_response_code(400); echo json_encode(['status'=>'error','message'=>'Missing fields']); exit; }
    $stmt = $conn->prepare("INSERT INTO tenants (name, house_no, contact, created_at) VALUES (?, ?, ?, NOW())");
    $stmt->bind_param('sss', $name, $house, $contact);
    if ($stmt->execute()) {
        echo json_encode(['status'=>'ok','insert_id'=>$stmt->insert_id]);
    } else {
        http_response_code(500);
        echo json_encode(['status'=>'error','message'=>'DB error']);
    }
    $stmt->close();
    exit;
}

if ($method === 'PUT') {
    parse_str(file_get_contents('php://input'), $put);
    $id = $put['id'] ?? null;
    $name = $put['name'] ?? null;
    $house = $put['house_no'] ?? null;
    $contact = $put['contact'] ?? null;
    if (!$id || !$name || !$house) { http_response_code(400); echo json_encode(['status'=>'error','message'=>'Missing fields']); exit; }
    $stmt = $conn->prepare("UPDATE tenants SET name=?, house_no=?, contact=? WHERE id=?");
    $stmt->bind_param('sssi', $name, $house, $contact, $id);
    if ($stmt->execute()) echo json_encode(['status'=>'ok']);
    else { http_response_code(500); echo json_encode(['status'=>'error','message'=>'DB error']); }
    $stmt->close();
    exit;
}

if ($method === 'DELETE') {
    parse_str(file_get_contents('php://input'), $del);
    $id = $del['id'] ?? null;
    if (!$id) { http_response_code(400); echo json_encode(['status'=>'error','message'=>'Missing id']); exit; }
    $stmt = $conn->prepare("DELETE FROM tenants WHERE id=?");
    $stmt->bind_param('i', $id);
    if ($stmt->execute()) echo json_encode(['status'=>'ok']);
    else { http_response_code(500); echo json_encode(['status'=>'error','message'=>'DB error']); }
    $stmt->close();
    exit;
}
