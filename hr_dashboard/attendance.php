<?php
date_default_timezone_set('Asia/Kolkata');
require_once('../check_session.php');
require_once('../db_connect.php');
checkRole(['hr', 'admin']);

// Get filter parameters
$filter_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$filter_employee = isset($_GET['employee']) ? $_GET['employee'] : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
$filter_department = isset($_GET['department']) ? $_GET['department'] : '';

// Build WHERE clause
$where_conditions = ["DATE(a.login_time) = :filter_date"];
$params = [':filter_date' => $filter_date];

if (!empty($filter_employee)) {
    $where_conditions[] = "a.user_id = :employee_id";
    $params[':employee_id'] = $filter_employee;
}

if (!empty($filter_status)) {
    $where_conditions[] = "a.status = :status";
    $params[':status'] = $filter_status;
}

if (!empty($filter_department)) {
    $where_conditions[] = "usd.department = :department";
    $params[':department'] = $filter_department;
}

$where_clause = implode(' AND ', $where_conditions);

// Get today's statistics
$stats_query = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT a.user_id) as total_present,
        SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as total_on_time,
        SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as total_late,
        SUM(CASE WHEN a.status = 'half_day' THEN 1 ELSE 0 END) as total_half_day,
        SUM(CASE WHEN a.is_overtime = 1 THEN 1 ELSE 0 END) as total_overtime,
        ROUND(AVG(CASE WHEN a.logout_time IS NOT NULL THEN a.working_hours ELSE NULL END), 2) as avg_working_hours
    FROM attendance a
    WHERE DATE(a.login_time) = :filter_date
");
$stats_query->execute([':filter_date' => $filter_date]);
$stats = $stats_query->fetch(PDO::FETCH_ASSOC);

// Calculate total absent (active employees - present today)
$total_active_query = $pdo->query("SELECT COUNT(*) as total FROM users WHERE status = 'active'");
$total_active = $total_active_query->fetch(PDO::FETCH_ASSOC)['total'];
$stats['total_absent'] = $total_active - $stats['total_present'];

// Get attendance records
$attendance_query = $pdo->prepare("
    SELECT 
        a.*,
        u.username,
        u.email_id,
        upi.full_name,
        usd.employee_id,
        usd.department,
        usd.designation,
        CASE 
            WHEN a.logout_time IS NULL THEN 'Currently Working'
            ELSE TIME_FORMAT(a.logout_time, '%h:%i %p')
        END as logout_display,
        CASE 
            WHEN a.logout_time IS NULL THEN 
                ROUND(TIMESTAMPDIFF(SECOND, a.login_time, NOW()) / 3600, 2)
            ELSE a.working_hours
        END as calculated_working_hours
    FROM attendance a
    INNER JOIN users u ON a.user_id = u.id
    LEFT JOIN user_personal_info upi ON u.id = upi.user_id
    LEFT JOIN user_salary_details usd ON u.id = usd.user_id
    WHERE $where_clause
    ORDER BY a.login_time DESC
");
$attendance_query->execute($params);
$attendance_records = $attendance_query->fetchAll(PDO::FETCH_ASSOC);

// Get all employees for filter
$employees_query = $pdo->query("
    SELECT u.id, u.username, upi.full_name 
    FROM users u 
    LEFT JOIN user_personal_info upi ON u.id = upi.user_id
    WHERE u.status = 'active'
    ORDER BY upi.full_name ASC
");
$employees = $employees_query->fetchAll(PDO::FETCH_ASSOC);

// Get all departments for filter
$departments_query = $pdo->query("
    SELECT DISTINCT department 
    FROM user_salary_details 
    WHERE department IS NOT NULL 
    ORDER BY department ASC
");
$departments = $departments_query->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance - TERAMED CRM</title>
    
    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        /* --- RESET & BASE STYLES --- */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f8fafc; color: #1e293b; line-height: 1.5; }

        /* --- SIDEBAR STYLES --- */
        .sidebar { position: fixed; left: 0; top: 0; height: 100vh; width: 280px; background: #ffffff; border-right: 1px solid #e2e8f0; padding: 30px 0; z-index: 1000; box-shadow: 2px 0 10px rgba(0,0,0,0.05); overflow-y: auto; }
        .logo { padding: 0 30px; margin-bottom: 40px; }
        .logo h2 { font-size: 24px; font-weight: 700; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
        .logo p { font-size: 12px; color: #64748b; margin-top: 5px; }
        
        .nav-menu { list-style: none; padding: 0; margin: 0; }
        .nav-item { margin: 5px 0; }
        .nav-category { font-size: 11px; font-weight: 700; color: #94a3b8; text-transform: uppercase; padding: 15px 30px 5px; letter-spacing: 0.5px; }
        
        .nav-link { display: flex; align-items: center; padding: 15px 30px; color: #64748b; text-decoration: none; transition: all 0.3s ease; font-weight: 500; }
        .nav-link:hover { color: #667eea; background: #f8fafc; }
        .nav-link.active { color: #667eea; background: linear-gradient(90deg, rgba(102,126,234,0.1) 0%, transparent 100%); border-left: 4px solid #667eea; }
        .nav-link i { margin-right: 15px; font-size: 18px; width: 20px; text-align: center; }

        /* --- MAIN CONTENT --- */
        .main-content { margin-left: 280px; padding: 30px; min-height: 100vh; }
        
        /* Header Area */
        .header-area { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; background: #fff; padding: 20px; border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .page-title h1 { font-size: 24px; font-weight: 700; color: #0f172a; margin-bottom: 4px; }
        .page-title p { color: #64748b; font-size: 14px; }
        
        /* Action Buttons */
        .header-actions { display: flex; gap: 10px; }
        .btn { padding: 10px 20px; border-radius: 10px; border: none; cursor: pointer; font-size: 14px; font-weight: 500; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; box-shadow: 0 4px 12px rgba(102,126,234,0.3); }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 15px rgba(102,126,234,0.4); }
        .btn-secondary { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }
        .btn-secondary:hover { background: #e2e8f0; color: #1e293b; }
        .btn-outline { background: transparent; border: 1px solid #e2e8f0; color: #64748b; }
        .btn-outline.active { background: #eff6ff; color: #3b82f6; border-color: #3b82f6; }

        /* --- FILTERS --- */
        .filters-section { background: #ffffff; padding: 20px; border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .filters-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; }
        .filter-group { display: flex; flex-direction: column; gap: 8px; }
        .filter-group label { font-size: 12px; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; }
        .filter-group input, .filter-group select, .filter-group textarea { padding: 10px 12px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px; color: #334155; transition: border-color 0.2s; background: #fff; width: 100%; font-family: 'Inter', sans-serif; }
        .filter-group input:focus, .filter-group select:focus, .filter-group textarea:focus { outline: none; border-color: #667eea; ring: 2px rgba(102,126,234,0.1); }

        /* --- STATS GRID --- */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: #ffffff; padding: 20px; border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #f1f5f9; transition: transform 0.2s; display: flex; flex-direction: column; }
        .stat-card:hover { transform: translateY(-3px); }
        
        .stat-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px; }
        .stat-icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        .stat-label { color: #64748b; font-size: 13px; font-weight: 500; }
        .stat-value { font-size: 28px; font-weight: 700; color: #0f172a; margin-top: auto; }

        /* Stat Colors */
        .stat-card.blue .stat-icon { background: #eff6ff; color: #3b82f6; }
        .stat-card.green .stat-icon { background: #ecfdf5; color: #10b981; }
        .stat-card.orange .stat-icon { background: #fff7ed; color: #f97316; }
        .stat-card.red .stat-icon { background: #fef2f2; color: #ef4444; }
        .stat-card.purple .stat-icon { background: #f5f3ff; color: #8b5cf6; }
        .stat-card.cyan .stat-icon { background: #ecfeff; color: #06b6d4; }

        /* --- TABLE --- */
        .table-container { background: #ffffff; border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); overflow: hidden; border: 1px solid #f1f5f9; }
        .table-header { padding: 20px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; background: #fff; }
        .table-header h2 { font-size: 18px; font-weight: 700; color: #0f172a; margin: 0; }
        
        .table-wrapper { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f8fafc; color: #475569; font-weight: 600; text-transform: uppercase; font-size: 12px; padding: 16px; text-align: left; border-bottom: 1px solid #e2e8f0; white-space: nowrap; }
        td { padding: 16px; border-bottom: 1px solid #f1f5f9; font-size: 14px; color: #334155; vertical-align: middle; }
        tr:last-child td { border-bottom: none; }
        tr:hover { background: #f8fafc; }

        /* Status Badges */
        .status-badge { padding: 6px 12px; border-radius: 9999px; font-size: 12px; font-weight: 600; display: inline-block; text-transform: capitalize; }
        .status-badge.present { background: #dcfce7; color: #166534; }
        .status-badge.late { background: #fef3c7; color: #92400e; }
        .status-badge.half_day { background: #fee2e2; color: #991b1b; }
        .status-badge.absent { background: #f3f4f6; color: #374151; }
        .status-badge.working { background: #dbeafe; color: #1e40af; display: flex; align-items: center; gap: 6px; width: fit-content; }
        
        .pulse { width: 6px; height: 6px; background: currentColor; border-radius: 50%; animation: pulse 1.5s infinite; }
        @keyframes pulse { 0% { opacity: 1; } 50% { opacity: 0.4; } 100% { opacity: 1; } }

        /* Action Icons */
        .icon-btn { width: 32px; height: 32px; border-radius: 8px; border: none; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; transition: all 0.2s; margin-right: 4px; }
        .icon-btn.edit { background: #f1f5f9; color: #3b82f6; }
        .icon-btn.edit:hover { background: #eff6ff; color: #2563eb; }
        .icon-btn.delete { background: #f1f5f9; color: #ef4444; }
        .icon-btn.delete:hover { background: #fef2f2; color: #dc2626; }

        /* --- ALERTS --- */
        .alert { padding: 15px 20px; border-radius: 12px; margin-bottom: 20px; display: flex; align-items: center; gap: 12px; font-weight: 500; animation: slideDown 0.3s ease; }
        .alert-success { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert-error { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }

        /* --- MODAL --- */
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.6); z-index: 2000; backdrop-filter: blur(4px); justify-content: center; align-items: center; }
        .modal-content { background: white; padding: 30px; border-radius: 20px; width: 100%; max-width: 500px; position: relative; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); animation: modalFade 0.3s ease; }
        @keyframes modalFade { from { opacity: 0; transform: scale(0.95); } to { opacity: 1; transform: scale(1); } }
        .close-modal { position: absolute; right: 25px; top: 25px; font-size: 24px; color: #cbd5e1; cursor: pointer; transition: color 0.2s; }
        .close-modal:hover { color: #64748b; }

        /* Auto-refresh indicator */
        .refresh-indicator { font-size: 13px; color: #64748b; display: flex; align-items: center; gap: 6px; background: #f1f5f9; padding: 6px 12px; border-radius: 6px; }
        .refresh-indicator.active { color: #166534; background: #dcfce7; }

        @media (max-width: 1024px) {
            .filters-grid { grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); transition: transform 0.3s ease; }
            .main-content { margin-left: 0; padding: 20px; }
            .filters-grid { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: 1fr 1fr; }
            .header-area { flex-direction: column; align-items: start; gap: 15px; }
            .header-actions { width: 100%; justify-content: space-between; }
        }
    </style>
</head>
<body>

    <!-- SIDEBAR (Integrated Style) -->
    <aside class="sidebar">
        <div class="logo">
            <h2>TERAMED</h2>
            <p>Admin Dashboard</p>
        </div>
        <ul class="nav-menu">
            <li class="nav-category">Overview</li>
            <li class="nav-item"><a href="dashboard.php" class="nav-link"><i class="fas fa-home"></i><span>Dashboard</span></a></li>
            
            <li class="nav-category">Human Resources</li>
            <li class="nav-item"><a href="employees.php" class="nav-link"><i class="fas fa-users"></i><span>Employees</span></a></li>
            <li class="nav-item"><a href="attendance.php" class="nav-link active"><i class="fas fa-clock"></i><span>Attendance</span></a></li>
            <li class="nav-item"><a href="payroll.php" class="nav-link"><i class="fas fa-money-bill-wave"></i><span>Payroll</span></a></li>
            
            <li class="nav-category">Work Management</li>
            <li class="nav-item"><a href="projects.php" class="nav-link"><i class="fas fa-briefcase"></i><span>Projects</span></a></li>
            <li class="nav-item"><a href="tasks.php" class="nav-link"><i class="fas fa-tasks"></i><span>Tasks</span></a></li>
            <li class="nav-item"><a href="reports.php" class="nav-link"><i class="fas fa-chart-line"></i><span>Reports</span></a></li>

            <li class="nav-category">System</li>
            <li class="nav-item"><a href="settings.php" class="nav-link"><i class="fas fa-cog"></i><span>Settings</span></a></li>
            <li class="nav-item"><a href="logout.php" class="nav-link" style="color: #ef4444;"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a></li>
        </ul>
    </aside>

    <main class="main-content">
        <!-- HEADER WITH ACTIONS -->
        <div class="header-area">
            <div class="page-title">
                <h1>Attendance Management</h1>
                <p>Monitor employee check-ins and hours in real-time.</p>
            </div>
            <div class="header-actions">
                <a href="attendance.php" class="btn btn-outline active"><i class="fas fa-list"></i> Daily Log</a>
                <a href="attendance_summary.php" class="btn btn-outline"><i class="fas fa-calendar-alt"></i> Monthly Report</a>
            </div>
        </div>
        
        <!-- ALERTS -->
        <?php if(isset($_GET['msg'])): ?>
            <div class="alert alert-<?php echo ($_GET['msg'] == 'deleted' || $_GET['msg'] == 'updated') ? 'success' : 'error'; ?>" id="alertMsg">
                <?php 
                    if($_GET['msg'] == 'deleted') echo '<i class="fas fa-check-circle"></i> Attendance record deleted successfully!';
                    elseif($_GET['msg'] == 'updated') echo '<i class="fas fa-check-circle"></i> Attendance record updated successfully!';
                    else echo '<i class="fas fa-exclamation-circle"></i> An error occurred!';
                ?>
            </div>
        <?php endif; ?>

        <?php if(isset($_GET['error'])): ?>
            <div class="alert alert-error" id="alertMsg">
                <i class="fas fa-exclamation-circle"></i> 
                <?php 
                    if($_GET['error'] == 'invalid_id') echo 'Invalid attendance ID!';
                    elseif($_GET['error'] == 'not_found') echo 'Attendance record not found!';
                    else echo 'An error occurred!';
                ?>
            </div>
        <?php endif; ?>

        <!-- FILTERS -->
        <div class="filters-section">
            <form method="GET" action="" id="filterForm">
                <div class="filters-grid">
                    <div class="filter-group">
                        <label>Date</label>
                        <input type="date" name="date" value="<?php echo htmlspecialchars($filter_date); ?>" onchange="document.getElementById('filterForm').submit()">
                    </div>
                    <div class="filter-group">
                        <label>Employee</label>
                        <select name="employee" onchange="document.getElementById('filterForm').submit()">
                            <option value="">All Employees</option>
                            <?php foreach($employees as $emp): ?>
                            <option value="<?php echo $emp['id']; ?>" <?php echo ($filter_employee == $emp['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($emp['full_name'] ?? $emp['username']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Department</label>
                        <select name="department" onchange="document.getElementById('filterForm').submit()">
                            <option value="">All Departments</option>
                            <?php foreach($departments as $dept): ?>
                            <option value="<?php echo htmlspecialchars($dept['department']); ?>" <?php echo ($filter_department == $dept['department']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($dept['department']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Status</label>
                        <select name="status" onchange="document.getElementById('filterForm').submit()">
                            <option value="">All Status</option>
                            <option value="present" <?php echo ($filter_status == 'present') ? 'selected' : ''; ?>>Present</option>
                            <option value="late" <?php echo ($filter_status == 'late') ? 'selected' : ''; ?>>Late</option>
                            <option value="half_day" <?php echo ($filter_status == 'half_day') ? 'selected' : ''; ?>>Half Day</option>
                            <option value="absent" <?php echo ($filter_status == 'absent') ? 'selected' : ''; ?>>Absent</option>
                        </select>
                    </div>
                </div>
            </form>
        </div>

        <!-- STATS CARDS -->
        <div class="stats-grid">
            <div class="stat-card blue">
                <div class="stat-header">
                    <span class="stat-label">Total Present</span>
                    <div class="stat-icon"><i class="fas fa-user-check"></i></div>
                </div>
                <div class="stat-value"><?php echo $stats['total_present']; ?></div>
            </div>
            <div class="stat-card green">
                <div class="stat-header">
                    <span class="stat-label">On Time</span>
                    <div class="stat-icon"><i class="fas fa-clock"></i></div>
                </div>
                <div class="stat-value"><?php echo $stats['total_on_time']; ?></div>
            </div>
            <div class="stat-card orange">
                <div class="stat-header">
                    <span class="stat-label">Late Arrivals</span>
                    <div class="stat-icon"><i class="fas fa-hourglass-half"></i></div>
                </div>
                <div class="stat-value"><?php echo $stats['total_late']; ?></div>
            </div>
            <div class="stat-card red">
                <div class="stat-header">
                    <span class="stat-label">Absent</span>
                    <div class="stat-icon"><i class="fas fa-user-times"></i></div>
                </div>
                <div class="stat-value"><?php echo $stats['total_absent']; ?></div>
            </div>
            <div class="stat-card purple">
                <div class="stat-header">
                    <span class="stat-label">Overtime</span>
                    <div class="stat-icon"><i class="fas fa-business-time"></i></div>
                </div>
                <div class="stat-value"><?php echo $stats['total_overtime']; ?></div>
            </div>
            <div class="stat-card cyan">
                <div class="stat-header">
                    <span class="stat-label">Avg Hours</span>
                    <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                </div>
                <div class="stat-value"><?php echo $stats['avg_working_hours'] ?? '0'; ?></div>
            </div>
        </div>

        <!-- MAIN TABLE -->
        <div class="table-container">
            <div class="table-header">
                <h2>Attendance Records</h2>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <div class="refresh-indicator" id="refreshIndicator">
                        <i class="fas fa-sync-alt"></i>
                        <span>Auto-refresh: 20s</span>
                    </div>
                    <button class="btn btn-secondary" onclick="exportToCSV()" title="Export CSV"><i class="fas fa-download"></i></button>
                    <button class="btn btn-secondary" onclick="markAbsent()" title="Mark Absent"><i class="fas fa-user-times"></i></button>
                    <button class="btn btn-primary" onclick="openAddModal()"><i class="fas fa-plus"></i> Add Entry</button>
                </div>
            </div>
            <div class="table-wrapper">
                <table id="attendanceTable">
                    <thead>
                        <tr>
                            <th>S.No</th>
                            <th>Employee ID</th>
                            <th>Name</th>
                            <th>Department</th>
                            <th>Login Time</th>
                            <th>Logout Time</th>
                            <th>Status</th>
                            <th>Work Hrs</th>
                            <th>Overtime</th>
                            <th>Late By</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($attendance_records) > 0): ?>
                            <?php foreach($attendance_records as $index => $record): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td style="color: #64748b;"><?php echo htmlspecialchars($record['employee_id'] ?? 'N/A'); ?></td>
                                <td>
                                    <div style="font-weight: 600; color: #0f172a;"><?php echo htmlspecialchars($record['full_name'] ?? $record['username']); ?></div>
                                    <div style="font-size: 12px; color: #64748b;"><?php echo htmlspecialchars($record['designation'] ?? 'Employee'); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($record['department'] ?? 'N/A'); ?></td>
                                <td style="font-weight: 500;"><?php echo date('h:i A', strtotime($record['login_time'])); ?></td>
                                <td>
                                    <?php if($record['logout_time']): ?>
                                        <span style="font-weight: 500;"><?php echo date('h:i A', strtotime($record['logout_time'])); ?></span>
                                    <?php else: ?>
                                        <span class="status-badge working"><span class="pulse"></span> Working</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="status-badge <?php echo $record['status']; ?>"><?php echo ucfirst(str_replace('_', ' ', $record['status'])); ?></span></td>
                                <td style="font-weight: 600;"><?php echo number_format($record['calculated_working_hours'], 2); ?>h</td>
                                <td><?php echo ($record['overtime_hours'] > 0) ? '<span style="color:#8b5cf6; font-weight:600;">' . number_format($record['overtime_hours'], 2) . 'h</span>' : '-'; ?></td>
                                <td><?php echo ($record['late_by_minutes'] > 0) ? '<span style="color:#f59e0b; font-weight:600;">' . $record['late_by_minutes'] . 'm</span>' : '-'; ?></td>
                                <td style="text-align: right;">
                                    <button class="icon-btn edit" onclick="editAttendance(<?php echo $record['id']; ?>)" title="Edit"><i class="fas fa-edit"></i></button>
                                    <button class="icon-btn delete" onclick="deleteAttendance(<?php echo $record['id']; ?>)" title="Delete"><i class="fas fa-trash"></i></button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="11" style="text-align: center; padding: 40px; color: #94a3b8;">No attendance records found for selected filters</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- MANUAL ENTRY MODAL -->
    <div id="addAttendanceModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="document.getElementById('addAttendanceModal').style.display='none'">&times;</span>
            <h2 style="margin-bottom:20px; font-size: 1.25rem; font-weight: 700; color: #1e293b;">Add Manual Attendance</h2>
            
            <form action="process_manual_attendance.php" method="POST">
                <div class="filter-group" style="margin-bottom:15px;">
                    <label>Employee Name</label>
                    <select name="user_id" required>
                        <option value="">Select Employee</option>
                        <?php foreach($employees as $emp): ?>
                            <option value="<?php echo $emp['id']; ?>"><?php echo htmlspecialchars($emp['full_name'] ?? $emp['username']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group" style="margin-bottom:15px;">
                    <label>Date</label>
                    <input type="date" name="attendance_date" required max="<?php echo date('Y-m-d'); ?>">
                </div>

                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px; margin-bottom:15px;">
                    <div class="filter-group">
                        <label>Login Time</label>
                        <input type="time" name="login_time" required>
                    </div>
                    <div class="filter-group">
                        <label>Logout Time</label>
                        <input type="time" name="logout_time">
                    </div>
                </div>

                <div class="filter-group" style="margin-bottom:25px;">
                    <label>Reason for Manual Entry</label>
                    <textarea name="notes" placeholder="e.g. Biometric device error" rows="3"></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%; justify-content: center;">Save Record</button>
            </form>
        </div>
    </div>

    <script>
        // Auto-hide alert messages
        setTimeout(function() {
            const alert = document.getElementById('alertMsg');
            if(alert) {
                alert.style.transition = 'opacity 0.5s ease';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            }
        }, 5000);
        
        // Auto-refresh logic
        let countdown = 20;
        let refreshInterval = setInterval(() => {
            countdown--;
            if(countdown <= 0) {
                countdown = 20;
                refreshAttendance();
            }
            document.querySelector('#refreshIndicator span').textContent = `Auto-refresh: ${countdown}s`;
        }, 1000);

        function refreshAttendance() {
            const indicator = document.getElementById('refreshIndicator');
            indicator.classList.add('active');
            indicator.querySelector('i').classList.add('fa-spin');
            indicator.querySelector('span').textContent = 'Refreshing...';
            
            setTimeout(() => {
                window.location.reload();
            }, 500);
        }
        
        function exportToCSV() {
            window.location.href = 'attendance_export.php?date=<?php echo $filter_date; ?>';
        }
        
        function markAbsent() {
            if(confirm('Mark all absent employees for today?')) {
                window.location.href = 'mark_absent.php?date=<?php echo $filter_date; ?>';
            }
        }
        
        function editAttendance(id) {
            window.location.href = 'edit_attendance.php?id=' + id;
        }
        
        function deleteAttendance(id) {
            if(confirm('Are you sure you want to delete this attendance record?')) {
                window.location.href = 'delete_attendance.php?id=' + id;
            }
        }

        // Modal Logic
        function openAddModal() {
            document.getElementById('addAttendanceModal').style.display = 'flex';
        }

        window.onclick = function(event) {
            const modal = document.getElementById('addAttendanceModal');
            if (event.target == modal) {
                modal.style.display = "none";
            }
        }
    </script>
</body>
</html>