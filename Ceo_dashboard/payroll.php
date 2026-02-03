<?php
/**
 * payroll_ceo_view.php - Combined Executive Overview (Payroll & Attendance)
 * Designed for CEO Dashboard Integration with Real-time Updates
 */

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

// --- DATA FETCHING: PAYROLL ---
$payStatsQuery = $pdo->query("
    SELECT 
        COUNT(*) as total_employees,
        SUM(gross_salary) as total_gross,
        SUM(deductions) as total_deductions,
        SUM(net_salary) as total_net
    FROM user_salary_details usd
    INNER JOIN users u ON usd.user_id = u.id
    WHERE u.status = 'active'
");
$payStats = $payStatsQuery->fetch(PDO::FETCH_ASSOC);

$payrollQuery = $pdo->query("
    SELECT 
        u.id, upi.full_name, usd.employee_id, usd.department, usd.designation,
        usd.gross_salary, usd.deductions, usd.net_salary
    FROM users u
    INNER JOIN user_personal_info upi ON u.id = upi.user_id
    INNER JOIN user_salary_details usd ON u.id = usd.user_id
    WHERE u.status = 'active'
    ORDER BY usd.net_salary DESC
");
$payrollData = $payrollQuery->fetchAll(PDO::FETCH_ASSOC);

// --- DATA FETCHING: ATTENDANCE (TODAY) ---
$today = date('Y-m-d');
$attStatsQuery = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT user_id) as present,
        SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late,
        SUM(CASE WHEN status = 'half_day' THEN 1 ELSE 0 END) as half_day
    FROM attendance 
    WHERE DATE(login_time) = :today
");
$attStatsQuery->execute([':today' => $today]);
$attStats = $attStatsQuery->fetch(PDO::FETCH_ASSOC);

// Calculate Absent
$totalActive = $payStats['total_employees'];
$absentCount = $totalActive - ($attStats['present'] ?? 0);

$attendanceQuery = $pdo->prepare("
    SELECT 
        upi.full_name, usd.department, a.login_time, a.status,
        CASE WHEN a.logout_time IS NULL THEN 'Working' ELSE TIME_FORMAT(a.logout_time, '%h:%i %p') END as logout_status
    FROM attendance a
    INNER JOIN users u ON a.user_id = u.id
    INNER JOIN user_personal_info upi ON u.id = upi.user_id
    INNER JOIN user_salary_details usd ON u.id = usd.user_id
    WHERE DATE(a.login_time) = :today
    ORDER BY a.login_time DESC
");
$attendanceQuery->execute([':today' => $today]);
$attendanceData = $attendanceQuery->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Executive Overview - TERAMED</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        
        :root {
            --ceo-primary: #1e293b;
            --ceo-accent: #6366f1;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --bg: #f8fafc;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: var(--bg); color: #334155; }

        .container { padding: 25px; max-width: 1600px; margin: 0 auto; }

        /* Navigation & Tabs */
        .top-nav { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .back-link { display: flex; align-items: center; gap: 8px; color: #64748b; text-decoration: none; font-weight: 500; }
        .back-link:hover { color: var(--ceo-accent); }

        .tab-switcher { display: flex; background: #e2e8f0; padding: 4px; border-radius: 12px; gap: 4px; }
        .tab-btn { padding: 10px 24px; border-radius: 10px; border: none; cursor: pointer; font-weight: 600; font-size: 14px; color: #64748b; background: transparent; transition: all 0.2s; }
        .tab-btn.active { background: white; color: var(--ceo-accent); shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1); }

        /* Header Card */
        .ceo-header { background: white; padding: 25px 30px; border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; }
        .header-title h1 { font-size: 24px; font-weight: 700; color: var(--ceo-primary); }
        .refresh-tag { font-size: 12px; color: var(--success); background: #ecfdf5; padding: 4px 12px; border-radius: 20px; font-weight: 600; display: flex; align-items: center; gap: 6px; }
        .refresh-tag i { animation: spin 4s linear infinite; }
        @keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }

        /* Dashboard Sections */
        .dashboard-section { display: none; }
        .dashboard-section.active { display: block; animation: fadeIn 0.3s ease-in; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

        /* Stats Grid */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom: 25px; }
        .stat-card { background: white; padding: 25px; border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border-left: 5px solid var(--ceo-accent); }
        .stat-card.green { border-left-color: var(--success); }
        .stat-card.red { border-left-color: var(--danger); }
        .stat-card.orange { border-left-color: var(--warning); }
        
        .stat-label { font-size: 13px; font-weight: 600; color: #64748b; text-transform: uppercase; margin-bottom: 10px; display: block; }
        .stat-value { font-size: 32px; font-weight: 800; color: var(--ceo-primary); }

        /* Table Area */
        .content-card { background: white; border-radius: 16px; padding: 25px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .search-box { position: relative; width: 350px; }
        .search-box i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #94a3b8; }
        .search-box input { width: 100%; padding: 12px 15px 12px 45px; border: 1px solid #e2e8f0; border-radius: 10px; font-size: 14px; }

        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; background: #f8fafc; color: #64748b; font-size: 11px; text-transform: uppercase; letter-spacing: 0.1em; border-bottom: 1px solid #f1f5f9; }
        td { padding: 18px 15px; border-bottom: 1px solid #f1f5f9; font-size: 14px; color: #475569; }
        tr:hover { background: #f8fafc; }

        /* Badges */
        .badge { padding: 6px 14px; border-radius: 30px; font-size: 12px; font-weight: 700; text-transform: capitalize; }
        .badge-present { background: #dcfce7; color: #15803d; }
        .badge-late { background: #fef3c7; color: #b45309; }
        .badge-working { background: #dbeafe; color: #1d4ed8; }

        .amt-bold { font-weight: 700; color: var(--ceo-primary); }

        @media print { .top-nav, .tab-switcher, .search-box { display: none; } }
    </style>
</head>
<body>

<div class="container">
    <!-- Navigation -->
    <div class="top-nav">
        <a href="dashboard.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        <div class="tab-switcher">
            <button class="tab-btn active" onclick="switchTab('payroll')"><i class="fas fa-money-check-alt"></i> Payroll</button>
            <button class="tab-btn" onclick="switchTab('attendance')"><i class="fas fa-user-clock"></i> Attendance</button>
        </div>
    </div>

    <!-- Header -->
    <div class="ceo-header">
        <div class="header-title">
            <h1>Executive Dashboard</h1>
            <p>Real-time Company Performance Indicators</p>
        </div>
        <div class="refresh-tag">
            <i class="fas fa-sync-alt"></i> Live Monitoring Enabled
        </div>
    </div>

    <!-- PAYROLL SECTION -->
    <div id="payroll" class="dashboard-section active">
        <div class="stats-grid">
            <div class="stat-card">
                <span class="stat-label">Headcount</span>
                <div class="stat-value"><?php echo number_format($payStats['total_employees']); ?></div>
            </div>
            <div class="stat-card">
                <span class="stat-label">Gross Commitment</span>
                <div class="stat-value">₹<?php echo number_format($payStats['total_gross'], 0); ?></div>
            </div>
            <div class="stat-card red">
                <span class="stat-label">Total Deductions</span>
                <div class="stat-value">₹<?php echo number_format($payStats['total_deductions'], 0); ?></div>
            </div>
            <div class="stat-card green">
                <span class="stat-label">Net Disbursement</span>
                <div class="stat-value">₹<?php echo number_format($payStats['total_net'], 0); ?></div>
            </div>
        </div>

        <div class="content-card">
            <div class="card-header">
                <h2 style="font-size: 18px;">Salary Distribution</h2>
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" onkeyup="filterTable(this, 'payrollTable')" placeholder="Search by name, ID or department...">
                </div>
            </div>
            <table id="payrollTable">
                <thead>
                    <tr>
                        <th>Employee ID</th>
                        <th>Name</th>
                        <th>Department</th>
                        <th>Gross</th>
                        <th>Deductions</th>
                        <th>Net Payable</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($payrollData as $row): ?>
                    <tr>
                        <td style="font-weight: 500;"><?php echo htmlspecialchars($row['employee_id']); ?></td>
                        <td style="font-weight: 600; color: var(--ceo-primary);"><?php echo htmlspecialchars($row['full_name']); ?></td>
                        <td><span style="background: #f1f5f9; padding: 4px 10px; border-radius: 6px; font-size: 12px;"><?php echo htmlspecialchars($row['department']); ?></span></td>
                        <td>₹<?php echo number_format($row['gross_salary'], 2); ?></td>
                        <td style="color: var(--danger);">₹<?php echo number_format($row['deductions'], 2); ?></td>
                        <td class="amt-bold" style="color: var(--success);">₹<?php echo number_format($row['net_salary'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ATTENDANCE SECTION -->
    <div id="attendance" class="dashboard-section">
        <div class="stats-grid">
            <div class="stat-card green">
                <span class="stat-label">Present Today</span>
                <div class="stat-value"><?php echo $attStats['present'] ?? 0; ?></div>
            </div>
            <div class="stat-card orange">
                <span class="stat-label">Late Arrivals</span>
                <div class="stat-value"><?php echo $attStats['late'] ?? 0; ?></div>
            </div>
            <div class="stat-card">
                <span class="stat-label">Half Day</span>
                <div class="stat-value"><?php echo $attStats['half_day'] ?? 0; ?></div>
            </div>
            <div class="stat-card red">
                <span class="stat-label">Absent</span>
                <div class="stat-value"><?php echo $absentCount; ?></div>
            </div>
        </div>

        <div class="content-card">
            <div class="card-header">
                <h2 style="font-size: 18px;">Today's Activity Log</h2>
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" onkeyup="filterTable(this, 'attendanceTable')" placeholder="Search active employees...">
                </div>
            </div>
            <table id="attendanceTable">
                <thead>
                    <tr>
                        <th>Employee Name</th>
                        <th>Department</th>
                        <th>Check-In</th>
                        <th>Check-Out</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($attendanceData) > 0): ?>
                        <?php foreach($attendanceData as $row): ?>
                        <tr>
                            <td style="font-weight: 600; color: var(--ceo-primary);"><?php echo htmlspecialchars($row['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['department']); ?></td>
                            <td style="font-weight: 500;"><?php echo date('h:i A', strtotime($row['login_time'])); ?></td>
                            <td><?php echo $row['logout_status']; ?></td>
                            <td><span class="badge badge-<?php echo $row['status']; ?>"><?php echo $row['status']; ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align: center; padding: 40px; color: #94a3b8;">No attendance data found for today yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    // Tab Switching Logic
    function switchTab(tabId) {
        document.querySelectorAll('.dashboard-section').forEach(section => section.classList.remove('active'));
        document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
        
        document.getElementById(tabId).classList.add('active');
        event.currentTarget.classList.add('active');
        
        // Save current tab to local storage to persist on auto-refresh
        localStorage.setItem('ceo_last_tab', tabId);
    }

    // Persist tab on refresh
    window.onload = function() {
        const lastTab = localStorage.getItem('ceo_last_tab');
        if(lastTab) {
            const btn = Array.from(document.querySelectorAll('.tab-btn')).find(b => b.innerText.toLowerCase().includes(lastTab));
            if(btn) btn.click();
        }
    }

    // Live Filtering Logic
    function filterTable(input, tableId) {
        let filter = input.value.toLowerCase();
        let rows = document.querySelectorAll(`#${tableId} tbody tr`);

        rows.forEach(row => {
            let text = row.innerText.toLowerCase();
            row.style.display = text.includes(filter) ? '' : 'none';
        });
    }

    // Auto-Refresh Every 30 Seconds
    setInterval(() => {
        window.location.reload();
    }, 300000); // 300000ms = 5 minutes. Set to 30000 for 30 seconds.
</script>

</body>
</html>