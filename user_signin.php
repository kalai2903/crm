<?php
date_default_timezone_set('Asia/Kolkata');
session_start();

// Database configuration
$host = 'localhost';
$dbname = 'crm_dashboard';
$username = 'root';
$password = 'Admin@123';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Handle login form submission
if (isset($_POST['signin'])) {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    // Validate inputs
    if (empty($email) || empty($password)) {
        $_SESSION['error'] = "Please enter both email and password";
        header("Location: login.php");
        exit();
    }

    try {
        // Fetch user from database
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email_id = ? AND status = 'active' LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Check if password matches
            $passwordMatch = false;
            
            if (password_verify($password, $user['password'])) {
                $passwordMatch = true;
            } else if ($user['password'] === $password) {
                // Plain text password match (for backward compatibility)
                $passwordMatch = true;
            }

            if ($passwordMatch) {
                // Password is correct - set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email_id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['logged_in'] = true;
                $_SESSION['last_activity'] = time();

                // ============================================
                // AUTO-MARK ATTENDANCE ON LOGIN (UPDATED - 9:15 AM LOGIC)
                // ============================================
                try {
                    $today = date('Y-m-d');
                    $login_time = date('Y-m-d H:i:s');
                    $login_time_only = date('H:i:s');
                    $ip_address = $_SERVER['REMOTE_ADDR'];
                    
                    // Check if already logged in today
                    $check_stmt = $pdo->prepare("
                        SELECT id, logout_time FROM attendance 
                        WHERE user_id = ? AND DATE(login_time) = ?
                        ORDER BY id DESC LIMIT 1
                    ");
                    $check_stmt->execute([$user['id'], $today]);
                    $existing = $check_stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if (!$existing) {
                        // No attendance record for today - create new one
                        
                        // Determine status based on login time
                        // UPDATED: Present if login <= 9:15 AM, Late if after 9:15 AM
                        $status = ($login_time_only <= '09:15:00') ? 'present' : 'late';
                        
                        // Calculate late_by_minutes
                        $late_by_minutes = 0;
                        if ($status === 'late') {
                            $login_dt = new DateTime($login_time_only);
                            $standard_time = new DateTime('09:15:00');
                            $interval = $standard_time->diff($login_dt);
                            $late_by_minutes = ($interval->h * 60) + $interval->i;
                        }
                        
                        $attendance_stmt = $pdo->prepare("
                            INSERT INTO attendance (
                                user_id, login_time, status, ip_address, 
                                late_by_minutes, created_at, updated_at
                            )
                            VALUES (?, ?, ?, ?, ?, NOW(), NOW())
                        ");
                        $attendance_stmt->execute([
                            $user['id'], 
                            $login_time, 
                            $status, 
                            $ip_address,
                            $late_by_minutes
                        ]);
                        
                        $_SESSION['attendance_id'] = $pdo->lastInsertId();
                        
                        // Log for debugging
                        $status_emoji = ($status === 'present') ? '✅' : '🟡';
                        $late_info = ($status === 'late') ? " (Late by $late_by_minutes minutes)" : '';
                        error_log("$status_emoji ATTENDANCE: User ID {$user['id']} logged in at $login_time - Status: $status$late_info");
                        
                    } else if ($existing['logout_time'] === null) {
                        // Already logged in today and hasn't logged out
                        $_SESSION['attendance_id'] = $existing['id'];
                        error_log("ℹ️ EXISTING SESSION: User ID {$user['id']} already has an active session today");
                        
                    } else {
                        // Logged in before today and logged out - create new session
                        $status = ($login_time_only <= '09:15:00') ? 'present' : 'late';
                        
                        $late_by_minutes = 0;
                        if ($status === 'late') {
                            $login_dt = new DateTime($login_time_only);
                            $standard_time = new DateTime('09:15:00');
                            $interval = $standard_time->diff($login_dt);
                            $late_by_minutes = ($interval->h * 60) + $interval->i;
                        }
                        
                        $attendance_stmt = $pdo->prepare("
                            INSERT INTO attendance (
                                user_id, login_time, status, ip_address, 
                                late_by_minutes, created_at, updated_at
                            )
                            VALUES (?, ?, ?, ?, ?, NOW(), NOW())
                        ");
                        $attendance_stmt->execute([
                            $user['id'], 
                            $login_time, 
                            $status, 
                            $ip_address,
                            $late_by_minutes
                        ]);
                        
                        $_SESSION['attendance_id'] = $pdo->lastInsertId();
                        
                        $status_emoji = ($status === 'present') ? '✅' : '🟡';
                        $late_info = ($status === 'late') ? " (Late by $late_by_minutes minutes)" : '';
                        error_log("$status_emoji NEW SESSION: User ID {$user['id']} logged in at $login_time - Status: $status$late_info");
                    }
                } catch (Exception $e) {
                    // Log error but don't stop login
                    error_log("❌ ATTENDANCE ERROR: " . $e->getMessage());
                }
                // ============================================

                // Redirect based on role
                switch ($user['role']) {
                    case 'admin':
                        $redirect = "admin_dashboard/dashboard.php";
                        break;
                    case 'ceo':
                        $redirect = "Ceo_dashboard/dashboard.php";
                        break;
                    case 'manager':
                        $redirect = "manager_dashboard/dashboard.php";
                        break;
                    case 'tl':
                        $redirect = "tl_dashboard/dashboard.php";
                        break;
                    case 'operator':
                        $redirect = "operator_dashboard/dashboard.php";
                        break;
                    case 'hr':
                        $redirect = "hr_dashboard/dashboard.php";
                        break;
                    default:
                        $redirect = "user_dashboard/dashboard.php";
                        break;
                }
                
                // Check if the dashboard file exists
                if (!file_exists($redirect)) {
                    $_SESSION['success'] = "Login successful! Welcome " . $user['username'];
                    header("Location: welcome.php");
                    exit();
                } else {
                    header("Location: " . $redirect);
                    exit();
                }
            } else {
                $_SESSION['error'] = "Invalid email or password";
                header("Location: login.php");
                exit();
            }
        } else {
            $_SESSION['error'] = "Invalid email or password or account is inactive";
            header("Location: login.php");
            exit();
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "An error occurred. Please try again.";
        error_log("Login error: " . $e->getMessage());
        header("Location: login.php");
        exit();
    }
} else {
    // If accessed directly without POST request
    header("Location: login.php");
    exit();
}

$pdo = null;
?>