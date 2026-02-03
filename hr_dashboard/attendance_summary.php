<?php
date_default_timezone_set('Asia/Kolkata');
require_once('../check_session.php');
require_once('../db_connect.php');
checkRole(['hr', 'admin']);

// 1. Get Filter Parameters (Default to Current Month/Year)
$selected_month = isset($_GET['month']) ? $_GET['month'] : date('m');
$selected_year = isset($_GET['year']) ? $_GET['year'] : date('Y');
$selected_department = isset($_GET['department']) ? $_GET['department'] : '';

// 2. Fetch Departments for Filter (from user_salary_details table)
$departments_query = $pdo->query("
    SELECT DISTINCT department 
    FROM user_salary_details 
    WHERE department IS NOT NULL 
    ORDER BY department ASC
");
$departments = $departments_query->fetchAll(PDO::FETCH_ASSOC);

// 3. Detect the correct date column in attendance table
$date_column = 'date'; // Default assumption
try {
    $columns_check = $pdo->query("SHOW COLUMNS FROM attendance");
    $columns = $columns_check->fetchAll(PDO::FETCH_COLUMN);
    
    // Check for common date column names in order of preference
    if (in_array('attendance_date', $columns)) {
        $date_column = 'attendance_date';
    } elseif (in_array('date', $columns)) {
        $date_column = 'date';
    } elseif (in_array('check_in_time', $columns)) {
        $date_column = 'check_in_time';
    } elseif (in_array('created_at', $columns)) {
        $date_column = 'created_at';
    }
} catch(PDOException $e) {
    // If detection fails, keep default
    error_log("Could not detect attendance date column: " . $e->getMessage());
}

// 4. Build the Main Query
$sql = "
SELECT 
    u.id AS user_id,
    u.username,
    upi.full_name,
    usd.employee_id,
    usd.department,
    usd.designation,
    COUNT(DISTINCT a.id) AS total_days_attended,
    SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) AS count_present,
    SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) AS count_late,
    SUM(CASE WHEN a.status = 'half_day' THEN 1 ELSE 0 END) AS count_half_day,
    SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) AS count_absent
FROM users u
LEFT JOIN user_personal_info upi ON u.id = upi.user_id
LEFT JOIN user_salary_details usd ON u.id = usd.user_id
LEFT JOIN attendance a ON u.id = a.user_id 
    AND MONTH(a.$date_column) = :month 
    AND YEAR(a.$date_column) = :year
WHERE u.status = 'active'
";

// Apply Department Filter if selected
if (!empty($selected_department)) {
    $sql .= " AND usd.department = :department";
}

$sql .= " GROUP BY u.id, u.username, upi.full_name, usd.employee_id, usd.department, usd.designation
          ORDER BY total_days_attended DESC, upi.full_name ASC";

$stmt = $pdo->prepare($sql);
$params = [':month' => $selected_month, ':year' => $selected_year];
if (!empty($selected_department)) {
    $params[':department'] = $selected_department;
}
$stmt->execute($params);
$summary_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 5. Calculate total working days passed in the month (for percentage calculation)
$total_days_in_month = cal_days_in_month(CAL_GREGORIAN, $selected_month, $selected_year);

// If viewing current month, only count days up to today. If past month, count all days.
if ($selected_month == date('m') && $selected_year == date('Y')) {
    $days_passed = date('d'); 
} else {
    $days_passed = $total_days_in_month;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Summary - TERAMED HR</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f8fafc; color: #1e293b; }

        /* Sidebar Styles (Same as your dashboard) */
        .sidebar { position: fixed; left: 0; top: 0; height: 100vh; width: 280px; background: #ffffff; border-right: 1px solid #e2e8f0; padding: 30px 0; z-index: 1000; overflow-y: auto; }
        .logo { padding: 0 30px; margin-bottom: 40px; }
        .logo h2 { font-size: 24px; font-weight: 700; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
        .nav-menu { list-style: none; }
        .nav-link { display: flex; align-items: center; padding: 15px 30px; color: #64748b; text-decoration: none; transition: all 0.3s ease; position: relative; }
        .nav-link:hover { color: #667eea; background: #f8fafc; }
        .nav-link.active { color: #667eea; background: linear-gradient(90deg, rgba(102,126,234,0.1) 0%, transparent 100%); }
        .nav-link.active::before { content: ''; position: absolute; left: 0; height: 100%; width: 4px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .nav-link i { margin-right: 15px; font-size: 18px; }

        /* Main Layout */
        .main-content { margin-left: 280px; padding: 30px; min-height: 100vh; }
        .back-button { display: inline-flex; align-items: center; gap: 8px; color: #667eea; text-decoration: none; font-weight: 500; margin-bottom: 20px; transition: all 0.3s ease; }
        .back-button:hover { gap: 12px; color: #764ba2; }

        /* Header & Filters */
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; background: #ffffff; padding: 25px 30px; border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .page-title h1 { font-size: 28px; font-weight: 700; color: #1e293b; margin-bottom: 5px; }
        .page-title p { color: #64748b; font-size: 14px; }

        /* View Switcher Buttons */
        .view-switcher { display: flex; background: #f1f5f9; padding: 5px; border-radius: 10px; gap: 5px; }
        .view-btn { padding: 8px 16px; border-radius: 8px; text-decoration: none; font-size: 14px; font-weight: 600; color: #64748b; transition: all 0.3s; }
        .view-btn.active { background: #ffffff; color: #667eea; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .view-btn:hover:not(.active) { color: #1e293b; }

        .filters-section { background: #ffffff; padding: 25px; border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .filters-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; }
        .filter-group { display: flex; flex-direction: column; gap: 8px; }
        .filter-group label { font-size: 13px; font-weight: 600; color: #64748b; text-transform: uppercase; }
        .filter-group select { padding: 10px 15px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px; }

        /* Table Styles */
        .table-container { background: #ffffff; border-radius: 16px; padding: 25px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        thead th { background: #f8fafc; color: #64748b; font-weight: 700; text-transform: uppercase; font-size: 12px; padding: 15px; text-align: left; }
        tbody td { padding: 18px 15px; border-bottom: 1px solid #f1f5f9; font-size: 14px; }
        tbody tr:hover { background: #f8fafc; }

        /* UI Elements */
        .department-badge { background: #f1f5f9; color: #475569; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .count-badge { font-weight: 700; color: #1e293b; font-size: 16px; }
        
        .progress-container { display: flex; align-items: center; gap: 10px; }
        .progress-bar-bg { flex: 1; height: 6px; background: #e2e8f0; border-radius: 3px; min-width: 80px; }
        .progress-bar-fill { height: 100%; border-radius: 3px; }
        
        .high-attendance { background: #10b981; } /* Green */
        .med-attendance { background: #f59e0b; }  /* Orange */
        .low-attendance { background: #ef4444; }  /* Red */
        
        .debug-info { background: #fef3c7; border: 1px solid #fde047; padding: 10px; border-radius: 8px; margin-bottom: 20px; font-size: 12px; }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="logo"><h2>TERAMED</h2></div>
        <ul class="nav-menu">
            <li class="nav-item"><a href="dashboard.php" class="nav-link"><i class="fas fa-home"></i><span>Dashboard</span></a></li>
            <li class="nav-item"><a href="employees.php" class="nav-link"><i class="fas fa-users"></i><span>Employees</span></a></li>
            <li class="nav-item"><a href="payroll.php" class="nav-link"><i class="fas fa-money-bill-wave"></i><span>Payroll</span></a></li>
            <li class="nav-item"><a href="attendance.php" class="nav-link active"><i class="fa-regular fa-address-book"></i><span>Attendance</span></a></li>
            <li class="nav-item"><a href="settings.php" class="nav-link"><i class="fas fa-cog"></i><span>Settings</span></a></li>
        </ul>
    </aside>

    <main class="main-content">
        <a href="dashboard.php" class="back-button"><i class="fas fa-arrow-left"></i>Back to Dashboard</a>

        <!-- Debug info - remove after confirming it works -->
        <?php if(isset($_GET['debug'])): ?>
        <div class="debug-info">
            <strong>Debug Info:</strong> Using date column: <code><?php echo htmlspecialchars($date_column); ?></code>
        </div>
        <?php endif; ?>

        <div class="top-bar">
            <div class="page-title">
                <h1>Attendance Summary</h1>
                <p>Monthly overview of employee presence</p>
            </div>
            <div class="view-switcher">
                <a href="attendance.php" class="view-btn">Daily Log</a>
                <a href="attendance_summary.php" class="view-btn active">Monthly Report</a>
            </div>
        </div>

        <div class="filters-section">
            <form method="GET" action="" id="summaryForm">
                <div class="filters-grid">
                    <div class="filter-group">
                        <label>Month</label>
                        <select name="month" onchange="document.getElementById('summaryForm').submit()">
                            <?php 
                            for($m=1; $m<=12; $m++){
                                $monthName = date('F', mktime(0, 0, 0, $m, 10));
                                $selected = ($m == $selected_month) ? 'selected' : '';
                                echo "<option value='$m' $selected>$monthName</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Year</label>
                        <select name="year" onchange="document.getElementById('summaryForm').submit()">
                            <?php 
                            $currentYear = date('Y');
                            for($y=$currentYear; $y >= $currentYear-2; $y--){
                                $selected = ($y == $selected_year) ? 'selected' : '';
                                echo "<option value='$y' $selected>$y</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Department</label>
                        <select name="department" onchange="document.getElementById('summaryForm').submit()">
                            <option value="">All Departments</option>
                            <?php foreach($departments as $dept): ?>
                                <option value="<?php echo htmlspecialchars($dept['department']); ?>" <?php echo ($selected_department == $dept['department']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($dept['department']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </form>
        </div>

        <div class="table-container">
            <div class="table-header" style="display:flex; justify-content:space-between; margin-bottom:15px; border-bottom:1px solid #f1f5f9; padding-bottom:15px;">
                <div>
                    <h2>Report for <?php echo date('F Y', mktime(0,0,0, $selected_month, 10, $selected_year)); ?></h2>
                    <div style="font-size:13px; color:#64748b; margin-top:5px;">
                        Tracking <strong><?php echo $days_passed; ?></strong> days so far
                    </div>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>ID</th>
                        <th>Department</th>
                        <th>Total Attended</th>
                        <th>Present</th>
                        <th>Late</th>
                        <th>Half Day</th>
                        <th>Absent</th>
                        <th>Attendance Rate</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($summary_data) > 0): ?>
                        <?php foreach($summary_data as $row): ?>
                            <?php 
                                // Percentage Calculation based on Days Passed vs Days Attended
                                $percentage = 0;
                                if($days_passed > 0) {
                                    $percentage = round(($row['total_days_attended'] / $days_passed) * 100);
                                    if($percentage > 100) $percentage = 100; // Cap at 100%
                                }
                                
                                // Color Logic
                                $colorClass = 'high-attendance';
                                if($percentage < 75) $colorClass = 'low-attendance';
                                elseif($percentage < 90) $colorClass = 'med-attendance';
                            ?>
                            <tr>
                                <td>
                                    <div style="font-weight:600; color:#1e293b;">
                                        <?php echo htmlspecialchars($row['full_name'] ?? $row['username']); ?>
                                    </div>
                                    <div style="font-size:12px; color:#64748b;">
                                        <?php echo htmlspecialchars($row['designation'] ?? ''); ?>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($row['employee_id'] ?? '-'); ?></td>
                                <td><span class="department-badge"><?php echo htmlspecialchars($row['department'] ?? '-'); ?></span></td>
                                
                                <td class="count-badge">
                                    <?php echo $row['total_days_attended']; ?>
                                </td>
                                
                                <td style="color:#059669; font-weight:500;">
                                    <?php echo $row['count_present'] > 0 ? $row['count_present'] : '-'; ?>
                                </td>
                                
                                <td style="color:#d97706;">
                                    <?php echo $row['count_late'] > 0 ? $row['count_late'] : '-'; ?>
                                </td>

                                <td style="color:#b45309;">
                                    <?php echo $row['count_half_day'] > 0 ? $row['count_half_day'] : '-'; ?>
                                </td>

                                <td style="color:#ef4444;">
                                    <?php echo $row['count_absent'] > 0 ? $row['count_absent'] : '-'; ?>
                                </td>

                                <td>
                                    <div class="progress-container">
                                        <div class="progress-bar-bg">
                                            <div class="progress-bar-fill <?php echo $colorClass; ?>" style="width: <?php echo $percentage; ?>%;"></div>
                                        </div>
                                        <span style="font-size:12px; font-weight:600; min-width:35px; text-align:right;"><?php echo $percentage; ?>%</span>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="9" style="text-align:center; padding:30px; color:#64748b;">No active employees found for this period.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </main>
</body>
</html>