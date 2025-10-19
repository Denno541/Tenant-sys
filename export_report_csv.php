<?php
// export_report_csv.php
session_start();
require 'db.php';

// optional auth check

$from = isset($_GET['from']) && $_GET['from'] !== '' ? $_GET['from'] : null;
$to   = isset($_GET['to']) && $_GET['to'] !== '' ? $_GET['to'] : null;
$method = isset($_GET['method']) && $_GET['method'] !== 'all' ? $_GET['method'] : null;

$sql = "SELECT p.id AS payment_id, p.amount, p.date, p.description, p.tenant_id, t.name AS tenant_name, t.house_no, t.contact
        FROM payments p LEFT JOIN tenants t ON p.tenant_id = t.id WHERE 1=1 ";
$params=[]; $types='';

if ($from) { $sql .= " AND p.date >= ? "; $types.='s'; $params[]=$from; }
if ($to)   { $sql .= " AND p.date <= ? "; $types.='s'; $params[]=$to; }
if ($method) { $sql .= " AND p.description = ? "; $types.='s'; $params[]=$method; }
$sql .= " ORDER BY p.date ASC, p.id ASC";

$stmt = $conn->prepare($sql);
if ($types) $stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=payments_report_' . date('Ymd_His') . '.csv');

$out = fopen('php://output', 'w');
fputcsv($out, ['Payment ID','Date','Tenant','House','Contact','Amount','Description']);
while ($row = $res->fetch_assoc()) {
    fputcsv($out, [
      $row['payment_id'],
      $row['date'],
      $row['tenant_name'],
      $row['house_no'],
      $row['contact'],
      $row['amount'],
      $row['description']
    ]);
}
fclose($out);
$stmt->close();
$conn->close();
exit;
