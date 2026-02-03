<?php
// edit_attendance.php
date_default_timezone_set('Asia/Kolkata');
require_once('../check_session.php');
require_once('../db_connect.php');
checkRole(['hr', 'admin']);

$attendance_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($attendance_id === 0) {
    header('Location: attendance.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_time = $_POST['login_time'];
    $logout_time = !empty($_POST['logout_time']) ? $_POST['logout_time'] : null;
    $status = $_POST['status'];
    $late_by_minutes = intval($_POST['late_by_minutes']);
    $overtime_hours = floatval($_POST['overtime_hours']);
    
    // Calculate working hours if both login and logout are set
    $working_hours = 0;
    if ($logout_time) {
        $login_dt = new DateTime($login_time);
        $logout_dt = new DateTime($logout_time);
        $interval = $login_dt->diff($logout_dt);
        $working_hours = $interval->h + ($interval->i / 60);
    }
    
    $is_overtime = ($overtime_hours > 0) ? 1 : 0;
    
    $update_query = $pdo->prepare("
        UPDATE attendance 
        SET login_time = :login_time,
            logout_time = :logout_time,
            status = :status,
            late_by_minutes = :late_by_minutes,
            working_hours = :working_hours,
            overtime_hours = :overtime_hours,
            is_overtime = :is_overtime,
            updated_at = NOW()
        WHERE id = :id
    ");
    
    $update_query->execute([
        ':login_time' => $login_time,
        ':logout_time' => $logout_time,
        ':status' => $status,
        ':late_by_minutes' => $late_by_minutes,
        ':working_hours' => $working_hours,
        ':overtime_hours' => $overtime_hours,
        ':is_overtime' => $is_overtime,
        ':id' => $attendance_id
    ]);
    
    header('Location: attendance.php?msg=updated');
    exit;
}

// Fetch attendance record
$query = $pdo->prepare("
    SELECT 
        a.*,
        u.username,
        upi.full_name,
        usd.employee_id,
        usd.department,
        usd.designation
    FROM attendance a
    INNER JOIN users u ON a.user_id = u.id
    LEFT JOIN user_personal_info upi ON u.id = upi.user_id
    LEFT JOIN user_salary_details usd ON u.id = usd.user_id
    WHERE a.id = :id
");
$query->execute([':id' => $attendance_id]);
$record = $query->fetch(PDO::FETCH_ASSOC);

if (!$record) {
    header('Location: attendance.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Attendance - TERAMED HR</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f8fafc; color: #1e293b; padding: 20px; }
        
        .container { max-width: 800px; margin: 0 auto; }
        .back-button { display: inline-flex; align-items: center; gap: 8px; color: #667eea; text-decoration: none; font-weight: 500; margin-bottom: 20px; }
        .back-button:hover { gap: 12px; color: #764ba2; }
        
        .card { background: #ffffff; padding: 30px; border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .card-header { margin-bottom: 25px; padding-bottom: 15px; border-bottom: 2px solid #f1f5f9; }
        .card-header h2 { font-size: 24px; font-weight: 700; color: #1e293b; }
        .card-header p { color: #64748b; font-size: 14px; margin-top: 5px; }
        
        .employee-info { background: #f8fafc; padding: 20px; border-radius: 12px; margin-bottom: 25px; }
        .info-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; }
        .info-item { font-size: 14px; }
        .info-label { font-weight: 600; color: #64748b; margin-bottom: 3px; }
        .info-value { color: #1e293b; }
        
        .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-bottom: 20px; }
        .form-group { display: flex; flex-direction: column; gap: 8px; }
        .form-group.full { grid-column: 1 / -1; }
        .form-group label { font-size: 13px; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-group input, .form-group select { padding: 12px 15px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px; transition: all 0.3s ease; }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #667eea; box-shadow: 0 0 0 3px rgba(102,126,234,0.1); }
        
        .form-actions { display: flex; gap: 10px; justify-content: flex-end; margin-top: 30px; padding-top: 20px; border-top: 2px solid #f1f5f9; }
        .btn { padding: 12px 24px; border-radius: 10px; border: none; cursor: pointer; font-size: 14px; font-weight: 600; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; box-shadow: 0 4px 12px rgba(102,126,234,0.3); }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(102,126,234,0.4); }
        .btn-secondary { background: #f1f5f9; color: #475569; }
        .btn-secondary:hover { background: #e2e8f0; }
        
        .helper-text { font-size: 12px; color: #64748b; margin-top: 5px; font-style: italic; }
    </style>
</head>
<body>
    <div class="container">
        <a href="attendance.php" class="back-button"><i class="fas fa-arrow-left"></i>Back to Attendance</a>
        
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-edit"></i> Edit Attendance Record</h2>
                <p>Update attendance details for this employee</p>
            </div>
            
            <div class="employee-info">
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Employee Name</div>
                        <div class="info-value"><strong><?php echo htmlspecialchars($record['full_name'] ?? $record['username']); ?></strong></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Employee ID</div>
                        <div class="info-value"><?php echo htmlspecialchars($record['employee_id'] ?? 'N/A'); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Department</div>
                        <div class="info-value"><?php echo htmlspecialchars($record['department'] ?? 'N/A'); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Designation</div>
                        <div class="info-value"><?php echo htmlspecialchars($record['designation'] ?? 'N/A'); ?></div>
                    </div>
                </div>
            </div>
            
            <form method="POST" action="">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Login Time <span style="color: red;">*</span></label>
                        <input type="datetime-local" name="login_time" value="<?php echo date('Y-m-d\TH:i', strtotime($record['login_time'])); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Logout Time</label>
                        <input type="datetime-local" name="logout_time" value="<?php echo $record['logout_time'] ? date('Y-m-d\TH:i', strtotime($record['logout_time'])) : ''; ?>">
                        <span class="helper-text">Leave empty if still working</span>
                    </div>
                    
                    <div class="form-group">
                        <label>Status <span style="color: red;">*</span></label>
                        <select name="status" required>
                            <option value="present" <?php echo ($record['status'] == 'present') ? 'selected' : ''; ?>>Present</option>
                            <option value="late" <?php echo ($record['status'] == 'late') ? 'selected' : ''; ?>>Late</option>
                            <option value="half_day" <?php echo ($record['status'] == 'half_day') ? 'selected' : ''; ?>>Half Day</option>
                            <option value="absent" <?php echo ($record['status'] == 'absent') ? 'selected' : ''; ?>>Absent</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Late By (Minutes)</label>
                        <input type="number" name="late_by_minutes" value="<?php echo $record['late_by_minutes']; ?>" min="0">
                        <span class="helper-text">Set to 0 if on time</span>
                    </div>
                    
                    <div class="form-group">
                        <label>Overtime Hours</label>
                        <input type="number" name="overtime_hours" step="0.01" value="<?php echo $record['overtime_hours']; ?>" min="0">
                        <span class="helper-text">Extra hours worked beyond regular time</span>
                    </div>
                </div>
                
                <div class="form-actions">
                    <a href="attendance.php" class="btn btn-secondary"><i class="fas fa-times"></i> Cancel</a>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Attendance</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>