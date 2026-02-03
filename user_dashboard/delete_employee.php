<?php
// delete_employee.php - Delete Employee Handler
// Database configuration
$host = 'localhost';
$dbname = 'crm_dashboard';
$username = 'root';
$password = 'Admin@123';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $id = $_GET['id'] ?? 0;
    
    if ($id) {
        // Delete user - cascade will automatically delete related records
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);
        
        // Redirect with success message
        header('Location: employees.php?deleted=success');
    } else {
        header('Location: employees.php?error=invalid_id');
    }
    exit;
    
} catch(PDOException $e) {
    // Redirect with error message
    header('Location: employees.php?error=' . urlencode($e->getMessage()));
    exit;
}
?>