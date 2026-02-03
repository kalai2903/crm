<?php
/**
 * attendance_ceo_view.php - Executive Attendance Dashboard
 * Provides Daily Logs and Monthly Summaries for CEO review.
 */

date_default_timezone_set('Asia/Kolkata');
$host = 'localhost';
$dbname = 'crm_dashboard';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// 1. Get Parameters
$view = isset($_GET['view']) ? $_GET['view'] : 'daily'; // 'daily' or 'monthly'
$selected_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$selected_month = isset($_GET['month']) ? $_GET['month'] : date('m');
$selected_year = isset($_GET['year']) ? $_GET['year'] : date('Y');

// 2. Fetch Global Stats (Headcount)
$total_active_query = $pdo->query("SELECT COUNT(*) as total FROM users WHERE status = 'active'");
$total_active = $total_active_query->fetch(PDO::FETCH_ASSOC)['total'];

// --- VIEW LOGIC: DAILY ---
if ($view === 'daily') {
    // Daily Stats
    $day_stats_query = $pdo->prepare("
        SELECT 
            COUNT(DISTINCT user_id) as present,
            SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late,
            SUM(CASE WHEN status = 'half_day' THEN 1 ELSE 0 END) as half_day
        FROM attendance 
        WHERE DATE(login_time) = :date
    ");
    $day_stats_query->execute([':date' => $selected_date]);
    $stats = $day_stats_query->fetch(PDO::FETCH_ASSOC);
    $stats['absent'] = $total_active - ($stats['present'] ?? 0);

    // Daily List
    $daily_query = $pdo->prepare("
        SELECT 
            upi.full_name, usd.employee_id, usd.department, usd.designation,
            a.login_time, a.status, a.late_by_minutes, a.working_hours,
            CASE WHEN a.logout_time IS NULL THEN 'Working' ELSE TIME_FORMAT(a.logout_time, '%h:%i %p') END as logout_display
        FROM attendance a
        INNER JOIN users u ON a.user_id = u.id
        INNER JOIN user_personal_info upi ON u.id = upi.user_id
        INNER JOIN user_salary_details usd ON u.id = usd.user_id
        WHERE DATE(a.login_time) = :date
        ORDER BY a.login_time DESC
    ");
    $daily_query->execute([':date' => $selected_date]);
    $records = $daily_query->fetchAll(PDO::FETCH_ASSOC);
} 
// --- VIEW LOGIC: MONTHLY ---
else {
    $monthly_query = $pdo->prepare("
        SELECT 
            upi.full_name, usd.employee_id, usd.department,
            COUNT(DISTINCT CASE WHEN a.status IN ('present', 'late', 'half_day') THEN DATE(a.login_time) END) as days_attended,
            SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as count_present,
            SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as count_late,
            SUM(CASE WHEN a.status = 'half_day' THEN 1 ELSE 0 END) as count_half_day
        FROM users u
        INNER JOIN user_personal_info upi ON u.id = upi.user_id
        INNER JOIN user_salary_details usd ON u.id = usd.user_id
        LEFT JOIN attendance a ON u.id = a.user_id 
            AND MONTH(a.login_time) = :month 
            AND YEAR(a.login_time) = :year
        WHERE u.status = 'active'
        GROUP BY u.id
        ORDER BY days_attended DESC
    ");
    $monthly_query->execute([':month' => $selected_month, ':year' => $selected_year]);
    $records = $monthly_query->fetchAll(PDO::FETCH_ASSOC);

    // Calculate Target Days
    if ($selected_month == date('m') && $selected_year == date('Y')) {
        $target_days = date('d');
    } else {
        $target_days = cal_days_in_month(CAL_GREGORIAN, $selected_month, $selected_year);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Executive Attendance - TERAMED</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        :root { --ceo-primary: #1e293b; --ceo-accent: #6366f1; --success: #10b981; --danger: #ef4444; --warning: #f59e0b; --bg: #f8fafc; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: var(--bg); color: #334155; line-height: 1.5; }
        .container { padding: 25px; max-width: 1600px; margin: 0 auto; }

        /* Top Bar */
        .top-nav { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .back-link { display: flex; align-items: center; gap: 8px; color: #64748b; text-decoration: none; font-weight: 500; }
        .tab-switcher { display: flex; background: #e2e8f0; padding: 4px; border-radius: 12px; gap: 4px; }
        .tab-btn { padding: 10px 24px; border-radius: 10px; border: none; cursor: pointer; font-weight: 600; font-size: 14px; color: #64748b; background: transparent; transition: all 0.2s; text-decoration: none; }
        .tab-btn.active { background: white; color: var(--ceo-accent); box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1); }

        /* Header Card */
        .header-card { background: white; padding: 25px 30px; border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; }
        .header-title h1 { font-size: 24px; font-weight: 700; color: var(--ceo-primary); }
        .header-title p { color: #64748b; font-size: 14px; }

        /* Stats Grid */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 25px; }
        .stat-card { background: white; padding: 25px; border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border-left: 5px solid var(--ceo-accent); }
        .stat-card.green { border-left-color: var(--success); }
        .stat-card.red { border-left-color: var(--danger); }
        .stat-card.orange { border-left-color: var(--warning); }
        .stat-label { font-size: 12px; font-weight: 600; color: #64748b; text-transform: uppercase; margin-bottom: 10px; display: block; }
        .stat-value { font-size: 28px; font-weight: 800; color: var(--ceo-primary); }

        /* Content Table */
        .content-card { background: white; border-radius: 16px; padding: 25px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid #f1f5f9; padding-bottom: 15px; }
        .filter-group { display: flex; gap: 10px; align-items: center; }
        select, input[type="date"] { padding: 8px 12px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px; outline: none; }

        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; background: #f8fafc; color: #64748b; font-size: 11px; text-transform: uppercase; letter-spacing: 0.1em; }
        td { padding: 16px 15px; border-bottom: 1px solid #f1f5f9; font-size: 14px; }
        .emp-name { font-weight: 600; color: var(--ceo-primary); }
        
        .badge { padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; text-transform: capitalize; }
        .badge-present { background: #dcfce7; color: #15803d; }
        .badge-late { background: #fef3c7; color: #b45309; }
        .badge-half_day { background: #fee2e2; color: #b91c1c; }
        .badge-working { background: #dbeafe; color: #1d4ed8; }

        /* Progress Bar */
        .progress-box { display: flex; align-items: center; gap: 10px; }
        .progress-bar { flex: 1; height: 6px; background: #e2e8f0; border-radius: 10px; overflow: hidden; }
        .progress-fill { height: 100%; border-radius: 10px; }
        .rate-text { font-weight: 700; font-size: 13px; min-width: 40px; }

        @media (max-width: 768px) { .stats-grid { grid-template-columns: 1fr 1fr; } .card-header { flex-direction: column; align-items: start; gap: 15px; } }
    </style>
</head>
<body>

<div class="container">
    <div class="top-nav">
        <a href="dashboard.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        <div class="tab-switcher">
            <a href="?view=daily" class="tab-btn <?php echo $view == 'daily' ? 'active' : ''; ?>">Daily Status</a>
            <a href="?view=monthly" class="tab-btn <?php echo $view == 'monthly' ? 'active' : ''; ?>">Monthly Summary</a>
        </div>
    </div>

    <div class="header-card">
        <div class="header-title">
            <h1>Attendance Intelligence</h1>
            <p><?php echo $view == 'daily' ? 'Live workforce tracking for ' . date('d M, Y', strtotime($selected_date)) : 'Monthly performance analysis'; ?></p>
        </div>
        <form method="GET" class="filter-group">
            <input type="hidden" name="view" value="<?php echo $view; ?>">
            <?php if($view == 'daily'): ?>
                <input type="date" name="date" value="<?php echo $selected_date; ?>" onchange="this.form.submit()">
            <?php else: ?>
                <select name="month" onchange="this.form.submit()">
                    <?php for($m=1; $m<=12; $m++) echo "<option value='".sprintf("%02d", $m)."' ".($selected_month == $m ? 'selected' : '').">".date('F', mktime(0,0,0,$m,1))."</option>"; ?>
                </select>
                <select name="year" onchange="this.form.submit()">
                    <?php for($y=date('Y'); $y>=date('Y')-2; $y--) echo "<option value='$y' ".($selected_year == $y ? 'selected' : '').">$y</option>"; ?>
                </select>
            <?php endif; ?>
        </form>
    </div>

    <?php if($view == 'daily'): ?>
    <!-- Daily Statistics -->
    <div class="stats-grid">
        <div class="stat-card green"><span class="stat-label">Present</span><div class="stat-value"><?php echo $stats['present'] ?? 0; ?></div></div>
        <div class="stat-card orange"><span class="stat-label">Late Arrivals</span><div class="stat-value"><?php echo $stats['late'] ?? 0; ?></div></div>
        <div class="stat-card"><span class="stat-label">Half Day</span><div class="stat-value"><?php echo $stats['half_day'] ?? 0; ?></div></div>
        <div class="stat-card red"><span class="stat-label">Absent</span><div class="stat-value"><?php echo $stats['absent']; ?></div></div>
    </div>

    <div class="content-card">
        <div class="card-header"><h2>Daily Activity Log</h2></div>
        <table>
            <thead>
                <tr>
                    <th>Employee Name</th>
                    <th>Department</th>
                    <th>Check-In</th>
                    <th>Check-Out</th>
                    <th>Status</th>
                    <th>Hours</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($records as $row): ?>
                <tr>
                    <td class="emp-name"><?php echo htmlspecialchars($row['full_name']); ?></td>
                    <td><span style="background:#f1f5f9; padding:4px 8px; border-radius:5px; font-size:12px;"><?php echo htmlspecialchars($row['department']); ?></span></td>
                    <td><?php echo date('h:i A', strtotime($row['login_time'])); ?></td>
                    <td><?php echo $row['logout_display']; ?></td>
                    <td><span class="badge badge-<?php echo $row['status']; ?>"><?php echo str_replace('_', ' ', $row['status']); ?></span></td>
                    <td style="font-weight:700;"><?php echo $row['working_hours'] ? number_format($row['working_hours'], 1).'h' : '-'; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php else: ?>
    <!-- Monthly Table -->
    <div class="content-card">
        <div class="card-header"><h2>Performance Overview (<?php echo date('F Y', mktime(0,0,0, $selected_month, 10)); ?>)</h2></div>
        <table>
            <thead>
                <tr>
                    <th>Employee Name</th>
                    <th>Department</th>
                    <th>Days Attended</th>
                    <th>Late Days</th>
                    <th>Attendance Rate</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($records as $row): 
                    $rate = ($target_days > 0) ? round(($row['days_attended'] / $target_days) * 100) : 0;
                    $color = ($rate > 90) ? 'var(--success)' : (($rate > 75) ? 'var(--warning)' : 'var(--danger)');
                ?>
                <tr>
                    <td class="emp-name"><?php echo htmlspecialchars($row['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['department']); ?></td>
                    <td style="font-weight:700;"><?php echo $row['days_attended']; ?> / <?php echo $target_days; ?></td>
                    <td style="color:var(--warning); font-weight:600;"><?php echo $row['count_late']; ?></td>
                    <td>
                        <div class="progress-box">
                            <div class="progress-bar"><div class="progress-fill" style="width:<?php echo $rate; ?>%; background:<?php echo $color; ?>;"></div></div>
                            <span class="rate-text" style="color:<?php echo $color; ?>;"><?php echo $rate; ?>%</span>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<script>
    // Live Auto-Refresh for Daily View
    <?php if($view == 'daily' && $selected_date == date('Y-m-d')): ?>
    setInterval(() => { window.location.reload(); }, 60000); // Refresh every 60 seconds
    <?php endif; ?>
</script>

</body>
</html>