<?php
date_default_timezone_set('Asia/Kolkata');
session_start();

// ============================================
// AUTO-MARK ATTENDANCE LOGOUT (FIXED)
// ============================================
if (isset($_SESSION['user_id'])) {
    try {
        $host = 'localhost';
        $dbname = 'crm_dashboard';
        $username = 'root';
        $password = 'Admin@123';
        
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $today = date('Y-m-d');
        $user_id = $_SESSION['user_id'];
        
        // Find today's attendance record without logout
        $stmt = $pdo->prepare("
            SELECT id, login_time FROM attendance 
            WHERE user_id = ? 
            AND DATE(login_time) = ? 
            AND logout_time IS NULL
            ORDER BY login_time DESC
            LIMIT 1
        ");
        $stmt->execute([$user_id, $today]);
        $attendance = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($attendance) {
            $logout_time = date('Y-m-d H:i:s');
            $logout_hour = (int)date('H');
            
            // Calculate work duration in seconds
            $login_dt = new DateTime($attendance['login_time']);
            $logout_dt = new DateTime($logout_time);
            $work_seconds = $logout_dt->getTimestamp() - $login_dt->getTimestamp();
            
            // Determine if half day based on logout time
            // If logout before 2 PM (14:00), mark as half_day
            $final_status = ($logout_hour < 14) ? 'half_day' : null;
            
            // Update attendance with logout time
            if ($final_status) {
                $logout_stmt = $pdo->prepare("
                    UPDATE attendance 
                    SET logout_time = ?,
                        status = ?,
                        updated_at = NOW()
                    WHERE id = ?
                ");
                $logout_stmt->execute([$logout_time, $final_status, $attendance['id']]);
            } else {
                $logout_stmt = $pdo->prepare("
                    UPDATE attendance 
                    SET logout_time = ?,
                        updated_at = NOW()
                    WHERE id = ?
                ");
                $logout_stmt->execute([$logout_time, $attendance['id']]);
            }
            
            // Calculate hours and minutes
            $hours = floor($work_seconds / 3600);
            $minutes = floor(($work_seconds % 3600) / 60);
            
            error_log("✅ LOGOUT RECORDED: User ID $user_id logged out at $logout_time (worked {$hours}h {$minutes}m)");
        } else {
            error_log("⚠️ NO ACTIVE SESSION: User ID $user_id has no active attendance record for today");
        }
        
        $pdo = null;
    } catch (Exception $e) {
        // Log error but don't stop logout
        error_log("❌ ATTENDANCE LOGOUT ERROR: " . $e->getMessage());
    }
}
// ============================================

// Unset all session variables
$_SESSION = array();

// Destroy the session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Destroy the session
session_destroy();

// Redirect to login page
header("Location: login.php");
exit();
?>