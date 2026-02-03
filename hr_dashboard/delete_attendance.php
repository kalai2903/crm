<?php
// delete_attendance.php
date_default_timezone_set('Asia/Kolkata');
require_once('../check_session.php');
require_once('../db_connect.php');
checkRole(['hr', 'admin']);

$attendance_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($attendance_id === 0) {
    header('Location: attendance.php?error=invalid_id');
    exit;
}

// Fetch attendance record details before deletion (for logging)
$check_query = $pdo->prepare("
    SELECT 
        a.*,
        u.username,
        upi.full_name
    FROM attendance a
    INNER JOIN users u ON a.user_id = u.id
    LEFT JOIN user_personal_info upi ON u.id = upi.user_id
    WHERE a.id = :id
");
$check_query->execute([':id' => $attendance_id]);
$record = $check_query->fetch(PDO::FETCH_ASSOC);

if (!$record) {
    header('Location: attendance.php?error=not_found');
    exit;
}

// Delete the attendance record
$delete_query = $pdo->prepare("DELETE FROM attendance WHERE id = :id");
$delete_query->execute([':id' => $attendance_id]);

// Optional: Log the deletion (only if table exists)
try {
    // Check if activity_logs table exists
    $check_table = $pdo->query("SHOW TABLES LIKE 'activity_logs'");
    if ($check_table->rowCount() > 0) {
        $log_query = $pdo->prepare("
            INSERT INTO activity_logs (user_id, action, description, created_at)
            VALUES (:user_id, 'delete_attendance', :description, NOW())
        ");
        
        $description = "Deleted attendance record for " . ($record['full_name'] ?? $record['username']) . 
                       " on " . date('d-M-Y', strtotime($record['login_time']));
        
        $log_query->execute([
            ':user_id' => $_SESSION['user_id'],
            ':description' => $description
        ]);
    }
} catch (PDOException $e) {
    // Table doesn't exist or error logging, continue anyway
}

// Redirect back to attendance page with success message
header('Location: attendance.php?msg=deleted');
exit;
?>