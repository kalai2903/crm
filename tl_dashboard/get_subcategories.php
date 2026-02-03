<?php
header('Content-Type: application/json');

$pdo = new PDO(
    "mysql:host=localhost;dbname=crm_dashboard;charset=utf8mb4",
    "root",
    "Admin@123",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

if (isset($_POST['category_id'])) {
    $category_id = $_POST['category_id'];
    
    $stmt = $pdo->prepare("SELECT id, subcategory_name FROM subcategories WHERE category_id = ? ORDER BY subcategory_name");
    $stmt->execute([$category_id]);
    
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} else {
    echo json_encode([]);
}