<?php
header('Content-Type: application/json');
include('../db_connect.php'); // Make sure path is correct

// Use category_id as unique ID instead of id
$stmt = $pdo->query("SELECT category_id, category_name, project_name, updated_by, updated_on, created_by, created_on FROM categories");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['total' => count($rows), 'rows' => $rows]);
?>
