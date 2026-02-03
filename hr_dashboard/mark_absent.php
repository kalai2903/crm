<?php
// mark_absent.php - Mark employees as absent who didn't login
session_start();
require_once('../db_connect.php');

// Check HR permission
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['hr', 'admin'])) {
    $_SESSION['error'] = 'Unauthorized access';
    header('Location: attendance.php');
    exit();
}

$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

try {
    // Get all active employees who didn't login on the specified date
    $absent_employees_query = $pdo->prepare("
        SELECT 
            u.id,
            u.username,
            upi.full_name,
            usd.employee_id,
            usd.department
        FROM users u
        LEFT JOIN user_personal_info upi ON u.id = upi.user_id
        LEFT JOIN user_salary_details usd ON u.id = usd.user_id
        WHERE u.status = 'active'
          AND u.id NOT IN (
              SELECT DISTINCT user_id 
              FROM attendance 
              WHERE DATE(login_time) = :date
          )
    ");
    $absent_employees_query->execute([':date' => $date]);
    $absent_employees = $absent_employees_query->fetchAll(PDO::FETCH_ASSOC);
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_mark_absent'])) {
        $marked_count = 0;
        
        foreach ($absent_employees as $employee) {
            // Insert absent record for each employee
            $insert = $pdo->prepare("
                INSERT INTO attendance (
                    user_id, 
                    login_time, 
                    logout_time, 
                    status, 
                    notes,
                    created_at,
                    updated_at
                ) VALUES (
                    :user_id,
                    :login_time,
                    :logout_time,
                    'absent',
                    'Marked absent by HR',
                    NOW(),
                    NOW()
                )
            ");
            
            $insert->execute([
                ':user_id' => $employee['id'],
                ':login_time' => $date . ' 00:00:00',
                ':logout_time' => $date . ' 23:59:59'
            ]);
            
            $marked_count++;
        }
        
        $_SESSION['success'] = "$marked_count employees marked as absent for " . date('F j, Y', strtotime($date));
        header('Location: attendance.php?date=' . $date);
        exit();
    }
    
} catch (Exception $e) {
    $_SESSION['error'] = 'Error: ' . $e->getMessage();
    header('Location: attendance.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mark Absent - TERAMED HR</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f8fafc; color: #1e293b; padding: 40px; }
        
        .container { max-width: 800px; margin: 0 auto; }
        .card { background: #ffffff; padding: 40px; border-radius: 16px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .header { text-align: center; margin-bottom: 40px; }
        .header h1 { font-size: 28px; font-weight: 700; color: #1e293b; margin-bottom: 10px; }
        .header p { color: #64748b; font-size: 14px; }
        
        .date-display { background: #f1f5f9; padding: 15px; border-radius: 8px; text-align: center; margin-bottom: 30px; font-weight: 600; color: #475569; }
        
        .employee-list { margin-bottom: 30px; }
        .employee-item { padding: 15px; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; }
        .employee-info { display: flex; align-items: center; gap: 15px; }
        .employee-avatar { width: 40px; height: 40px; border-radius: 8px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 16px; }
        .employee-details h4 { font-size: 16px; font-weight: 600; color: #1e293b; margin-bottom: 3px; }
        .employee-details p { font-size: 12px; color: #64748b; }
        
        .empty-state { text-align: center; padding: 60px 20px; color: #64748b; }
        .empty-state i { font-size: 48px; margin-bottom: 20px; color: #cbd5e1; }
        .empty-state h3 { font-size: 20px; font-weight: 600; margin-bottom: 10px; }
        
        .btn-group { display: flex; gap: 15px; justify-content: center; }
        .btn { padding: 14px 32px; border-radius: 10px; border: none; cursor: pointer; font-size: 15px; font-weight: 600; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 10px; text-decoration: none; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; box-shadow: 0 4px 12px rgba(102,126,234,0.3); }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(102,126,234,0.4); }
        .btn-secondary { background: #f1f5f9; color: #475569; }
        .btn-secondary:hover { background: #e2e8f0; }
        
        .warning-box { background: #fef3c7; border: 2px solid #fbbf24; border-radius: 8px; padding: 20px; margin-bottom: 30px; display: flex; align-items: flex-start; gap: 15px; }
        .warning-box i { color: #f59e0b; font-size: 24px; }
        .warning-content h4 { font-size: 16px; font-weight: 600; color: #92400e; margin-bottom: 5px; }
        .warning-content p { font-size: 14px; color: #78350f; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="header">
                <h1>Mark Absent Employees</h1>
                <p>Review and confirm absent employees for the selected date</p>
            </div>
            
            <div class="date-display">
                <i class="fas fa-calendar"></i> 
                <?php echo date('l, F j, Y', strtotime($date)); ?>
            </div>
            
            <?php if (count($absent_employees) > 0): ?>
                <div class="warning-box">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div class="warning-content">
                        <h4>Confirmation Required</h4>
                        <p>You are about to mark <?php echo count($absent_employees); ?> employee(s) as absent. This action will create attendance records with "absent" status.</p>
                    </div>
                </div>
                
                <div class="employee-list">
                    <h3 style="font-size: 18px; font-weight: 700; margin-bottom: 20px; color: #1e293b;">Employees to Mark Absent (<?php echo count($absent_employees); ?>)</h3>
                    <?php foreach ($absent_employees as $employee): ?>
                    <div class="employee-item">
                        <div class="employee-info">
                            <div class="employee-avatar">
                                <?php echo strtoupper(substr($employee['full_name'] ?? $employee['username'], 0, 2)); ?>
                            </div>
                            <div class="employee-details">
                                <h4><?php echo htmlspecialchars($employee['full_name'] ?? $employee['username']); ?></h4>
                                <p><?php echo htmlspecialchars($employee['employee_id'] ?? 'N/A'); ?> • <?php echo htmlspecialchars($employee['department'] ?? 'N/A'); ?></p>
                            </div>
                        </div>
                        <span style="color: #ef4444; font-weight: 600;">Absent</span>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <form method="POST">
                    <div class="btn-group">
                        <a href="attendance.php?date=<?php echo $date; ?>" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <button type="submit" name="confirm_mark_absent" class="btn btn-primary">
                            <i class="fas fa-check"></i> Confirm & Mark Absent
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-check-circle"></i>
                    <h3>All Employees Accounted For</h3>
                    <p>All active employees have attendance records for this date.</p>
                    <br>
                    <a href="attendance.php?date=<?php echo $date; ?>" class="btn btn-primary">
                        <i class="fas fa-arrow-left"></i> Back to Attendance
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>