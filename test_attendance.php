<?php
$host = 'localhost';
$dbname = 'crm_dashboard';
$username = 'root';
$password = 'Admin@123';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Test insert for user ID 1 (change to your user ID)
    $test_user_id = 1;
    $login_time = date('Y-m-d H:i:s');
    $status = 'present';
    $ip = '127.0.0.1';
    
    $stmt = $pdo->prepare("
        INSERT INTO attendance (user_id, login_time, status, ip_address)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$test_user_id, $login_time, $status, $ip]);
    
    echo "✅ SUCCESS! Attendance inserted with ID: " . $pdo->lastInsertId();
    echo "<br>User ID: " . $test_user_id;
    echo "<br>Login Time: " . $login_time;
    
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage();
}
?> 