<?php
// Start session to access user data
session_start();

// Check if user is logged in, redirect to login if not
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get logged-in user information
$logged_in_user = [
    'username' => $_SESSION['username'] ?? 'User',
    'email' => $_SESSION['email_id'] ?? '',
    'role' => $_SESSION['role'] ?? 'User'
];

// Database configuration
$host = 'localhost';
$dbname = 'crm_dashboard';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    // For demo purposes, we won't die here if DB fails, so you can see the UI
    // die("Connection failed: " . $e->getMessage());
}

// --- DATA FETCHING ---
$stats = [];
$recent_employees = [];
$salary_trend = [];
$departments = [];

// 1. INFORMATIONS BRANCH (HR Data) - Existing Logic
if (isset($pdo)) {
    // Total employees
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
    $stats['total_employees'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Active employees
    $stmt = $pdo->query("SELECT COUNT(*) as active FROM users WHERE status = 'active'");
    $stats['active_employees'] = $stmt->fetch(PDO::FETCH_ASSOC)['active'];

    // Inactive employees
    $stmt = $pdo->query("SELECT COUNT(*) as inactive FROM users WHERE status = 'inactive'");
    $stats['inactive_employees'] = $stmt->fetch(PDO::FETCH_ASSOC)['inactive'];

    // Total salary payout
    $stmt = $pdo->query("SELECT SUM(net_salary) as total_salary FROM user_salary_details WHERE status = 'active'");
    $stats['total_salary'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_salary'] ?? 0;
    
    // Recent employees
    $stmt = $pdo->query("
        SELECT u.id, u.username, u.email_id, u.role, u.status, upi.full_name, usd.department, usd.designation, usd.net_salary
        FROM users u
        LEFT JOIN user_personal_info upi ON u.id = upi.user_id
        LEFT JOIN user_salary_details usd ON u.id = usd.user_id
        ORDER BY u.created_at DESC LIMIT 4
    ");
    $recent_employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Department breakdown
    $stmt = $pdo->query("SELECT department, COUNT(*) as count FROM user_salary_details WHERE department IS NOT NULL GROUP BY department");
    $departments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Fallback data if DB fails
    $stats = ['total_employees' => 150, 'active_employees' => 142, 'inactive_employees' => 8, 'total_salary' => 4500000];
}

// 2. FINANCE BRANCH (Simulated Data based on Diagram)
// In a real app, these would come from a 'financial_metrics' table
$finance = [
    'revenue_growth' => 18.5,        // %
    'gross_profit_margin' => 42.0,   // %
    'net_profit_margin' => 15.2,     // %
    'runway' => 14,                  // Months
    'cac' => 4200,                   // Customer Acquisition Cost (₹)
    'ltv' => 85000,                  // Lifetime Value (₹)
    'cash_flow_op' => 1250000        // Operating Cash Flow (₹)
];

// 3. ACCOUNTS BRANCH (Simulated Data based on Diagram)
$accounts = [
    'expenses' => 850000,            // Total Monthly Expenses
    'pnl_net' => 400000,             // Net P&L
    'clients_active' => 45,          // Active Clients
    'vendor_pending' => 12           // Pending Vendor Invoices
];

// 4. ATTENDANCE (New addition for "Informations")
$attendance = [
    'present' => 138,
    'absent' => 4,
    'late' => 8
];

// Chart Data Simulation
$months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'];
$salary_trend = array_map(function($m) { return ['month' => $m, 'amount' => rand(800000, 1200000)]; }, $months);
$revenue_trend = array_map(function($m) { return ['month' => $m, 'amount' => rand(1500000, 2200000)]; }, $months);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TERAMED | CEO Dashboard</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f8fafc; color: #1e293b; }
        
        /* Layout Structure */
        .sidebar { position: fixed; left: 0; top: 0; height: 100vh; width: 280px; background: #fff; border-right: 1px solid #e2e8f0; padding: 30px 0; z-index: 1000; overflow-y: auto; }
        .main-content { margin-left: 280px; padding: 30px; min-height: 100vh; }

        /* Typography & Colors */
        .text-success { color: #10b981; }
        .text-danger { color: #ef4444; }
        .text-warning { color: #f59e0b; }
        .bg-gradient-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        
        /* Sidebar Components */
        .logo { padding: 0 30px 40px; }
        .logo h2 { font-size: 24px; font-weight: 700; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .nav-link { display: flex; align-items: center; padding: 15px 30px; color: #64748b; text-decoration: none; transition: 0.3s; }
        .nav-link:hover, .nav-link.active { color: #667eea; background: #f8fafc; border-right: 3px solid #667eea; }
        .nav-link i { width: 25px; margin-right: 10px; }
        .section-label { padding: 20px 30px 10px; font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #94a3b8; font-weight: 700; }

        /* Dashboard Components */
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; background: #fff; padding: 20px 30px; border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .page-title h1 { font-size: 24px; font-weight: 700; }
        
        /* User Profile Section */
        .user-profile-section { position: relative; display: flex; align-items: center; }
        .profile-trigger { display: flex; align-items: center; gap: 12px; padding: 8px 12px; background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; cursor: pointer; transition: 0.3s; }
        .profile-trigger:hover { background: #f8fafc; border-color: #667eea; }
        .user-avatar { width: 42px; height: 42px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 16px; }
        .user-info { display: flex; flex-direction: column; }
        .user-name { font-weight: 600; font-size: 14px; color: #0f172a; }
        .user-role { font-size: 12px; color: #64748b; text-transform: capitalize; }
        .dropdown-arrow { color: #94a3b8; font-size: 12px; transition: 0.3s; }
        .profile-trigger:hover .dropdown-arrow { color: #667eea; }
        
        /* Dropdown Menu */
        .profile-dropdown { position: absolute; top: calc(100% + 10px); right: 0; width: 280px; background: #fff; border-radius: 12px; box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15); padding: 12px 0; opacity: 0; visibility: hidden; transform: translateY(-10px); transition: all 0.3s; z-index: 1001; }
        .profile-dropdown.active { opacity: 1; visibility: visible; transform: translateY(0); }
        
        .dropdown-header { padding: 16px 20px; border-bottom: 1px solid #f1f5f9; }
        .dropdown-user-info { display: flex; align-items: center; gap: 12px; }
        .dropdown-avatar { width: 48px; height: 48px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 18px; }
        .dropdown-user-details { flex: 1; }
        .dropdown-user-name { font-weight: 600; font-size: 15px; color: #0f172a; margin-bottom: 2px; }
        .dropdown-user-role { font-size: 12px; color: #64748b; text-transform: capitalize; }
        .dropdown-user-email { font-size: 11px; color: #94a3b8; margin-top: 2px; }
        
        .dropdown-menu { padding: 8px 0; }
        .dropdown-item { display: flex; align-items: center; gap: 12px; padding: 12px 20px; color: #475569; text-decoration: none; transition: 0.2s; cursor: pointer; }
        .dropdown-item:hover { background: #f8fafc; color: #667eea; }
        .dropdown-item i { width: 18px; font-size: 14px; }
        .dropdown-item.logout { color: #ef4444; border-top: 1px solid #f1f5f9; margin-top: 8px; }
        .dropdown-item.logout:hover { background: #fef2f2; }
        
        /* Grid Systems */
        .dashboard-grid { display: grid; gap: 24px; margin-bottom: 30px; }
        .cols-4 { grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); }
        .cols-2 { grid-template-columns: 1fr 1fr; }
        .cols-3 { grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); }

        /* Cards */
        .card { background: #fff; padding: 24px; border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border-left: 4px solid transparent; transition: transform 0.2s; }
        .card:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(0,0,0,0.05); }
        
        /* Stat Card Variations */
        .card-blue { border-left-color: #667eea; }
        .card-green { border-left-color: #10b981; }
        .card-purple { border-left-color: #8b5cf6; }
        .card-orange { border-left-color: #f59e0b; }
        .card-red { border-left-color: #ef4444; }

        .stat-header { display: flex; justify-content: space-between; margin-bottom: 15px; }
        .stat-icon { width: 45px; height: 45px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        .bg-light-blue { background: rgba(102, 126, 234, 0.1); color: #667eea; }
        .bg-light-green { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .bg-light-orange { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        .bg-light-red { background: rgba(239, 68, 68, 0.1); color: #ef4444; }
        .bg-light-purple { background: rgba(139, 92, 246, 0.1); color: #8b5cf6; }

        .stat-value { font-size: 28px; font-weight: 700; color: #0f172a; margin-bottom: 5px; }
        .stat-label { font-size: 13px; color: #64748b; font-weight: 500; }
        .stat-meta { font-size: 12px; margin-top: 10px; display: flex; align-items: center; gap: 5px; }

        /* Chart & Tables */
        .chart-container { position: relative; height: 250px; width: 100%; margin-top: 20px; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600; border-bottom: 1px solid #e2e8f0; }
        td { padding: 15px; border-bottom: 1px solid #f1f5f9; font-size: 14px; color: #334155; }
        .badge { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; text-transform: uppercase; }
        .badge-active { background: #dcfce7; color: #15803d; }
        .badge-inactive { background: #fee2e2; color: #b91c1c; }

        /* Responsive */
        @media (max-width: 1024px) { .cols-2, .cols-3 { grid-template-columns: 1fr; } }
        @media (max-width: 768px) { 
            .sidebar { transform: translateX(-100%); } 
            .main-content { margin-left: 0; }
            .top-bar { flex-direction: column; align-items: flex-start; gap: 15px; }
            .profile-dropdown { right: 0; left: auto; }
        }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="logo">
        <h2>TERAMED</h2>
        <p style="font-size: 12px; color: #94a3b8;">CEO DASHBOARD</p>
    </div>
    
    <div class="section-label">Informations</div>
    <a href="dashboard.php" class="nav-link active"><i class="fas fa-home"></i> Overview</a>
    <a href="employee_list.php" class="nav-link"><i class="fas fa-users"></i> Employees</a>
    <a href="payroll.php" class="nav-link"><i class="fas fa-money-bill-wave"></i> Payroll</a>
    <a href="attendance.php" class="nav-link"><i class="fas fa-clock"></i> Attendance</a>

    <div class="section-label">Finance</div>
    <a href="#" class="nav-link"><i class="fas fa-chart-line"></i> Revenue & Growth</a>
    <a href="#" class="nav-link"><i class="fas fa-wallet"></i> Cash Flow</a>
    <a href="#" class="nav-link"><i class="fas fa-file-invoice-dollar"></i> Profit & Loss</a>

    <div class="section-label">Accounts</div>
    <a href="#" class="nav-link"><i class="fas fa-receipt"></i> Expenses</a>
    <a href="#" class="nav-link"><i class="fas fa-briefcase"></i> Clients & Vendors</a>
    <a href="#" class="nav-link"><i class="fas fa-hand-holding-usd"></i> Investors</a>
</aside>

<main class="main-content">
    
    <div class="top-bar">
        <div class="page-title">
            <h1>Executive Overview</h1>
            <p style="color: #64748b;">Real-time snapshot of HR, Finance, and Accounts.</p>
        </div>
        <div class="user-profile-section">
            <div class="profile-trigger" onclick="toggleProfileDropdown()">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($logged_in_user['username'], 0, 1)); ?>
                </div>
                <div class="user-info">
                    <div class="user-name"><?php echo htmlspecialchars($logged_in_user['username']); ?></div>
                    <div class="user-role"><?php echo htmlspecialchars($logged_in_user['role']); ?></div>
                </div>
                <i class="fas fa-chevron-down dropdown-arrow"></i>
            </div>
            
            <div class="profile-dropdown" id="profileDropdown">
                <div class="dropdown-header">
                    <div class="dropdown-user-info">
                        <div class="dropdown-avatar">
                            <?php echo strtoupper(substr($logged_in_user['username'], 0, 1)); ?>
                        </div>
                        <div class="dropdown-user-details">
                            <div class="dropdown-user-name"><?php echo htmlspecialchars($logged_in_user['username']); ?></div>
                            <div class="dropdown-user-role"><?php echo htmlspecialchars($logged_in_user['role']); ?></div>
                            <?php if(!empty($logged_in_user['email'])): ?>
                            <div class="dropdown-user-email"><?php echo htmlspecialchars($logged_in_user['email']); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="dropdown-menu">
                    <!-- <a href="employee_profile.php" class="dropdown-item">
                        <i class="fas fa-user"></i>
                        <span>View Profile</span>
                    </a>
                    <a href="edit_profile.php" class="dropdown-item">
                        <i class="fas fa-edit"></i>
                        <span>Edit Profile</span>
                    </a> -->
                    <a href="settings.php" class="dropdown-item">
                        <i class="fas fa-cog"></i>
                        <span>Settings</span>
                    </a>
                    <a href="change_password.php" class="dropdown-item">
                        <i class="fas fa-key"></i>
                        <span>Change Password</span>
                    </a>
                    <a href="../logout.php" class="dropdown-item logout" onclick="logout(event)">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <h3 style="margin-bottom: 15px; font-size: 18px; color: #475569;">Finance & Growth</h3>
    <div class="dashboard-grid cols-4">
        <div class="card card-purple">
            <div class="stat-header">
                <div class="stat-icon bg-light-purple"><i class="fas fa-rocket"></i></div>
                <div class="text-success" style="font-size: 13px; font-weight: 600;">+<?php echo $finance['revenue_growth']; ?>% <i class="fas fa-arrow-up"></i></div>
            </div>
            <div class="stat-value"><?php echo $finance['revenue_growth']; ?>%</div>
            <div class="stat-label">Revenue Growth Rate</div>
        </div>

        <div class="card card-green">
            <div class="stat-header">
                <div class="stat-icon bg-light-green"><i class="fas fa-coins"></i></div>
            </div>
            <div class="stat-value"><?php echo $finance['gross_profit_margin']; ?>%</div>
            <div class="stat-label">Gross Profit Margin</div>
            <div class="stat-meta">Net Margin: <strong><?php echo $finance['net_profit_margin']; ?>%</strong></div>
        </div>

        <div class="card card-blue">
            <div class="stat-header">
                <div class="stat-icon bg-light-blue"><i class="fas fa-stream"></i></div>
            </div>
            <div class="stat-value">₹<?php echo number_format($finance['cash_flow_op'] / 100000, 1); ?>L</div>
            <div class="stat-label">Operating Cash Flow</div>
        </div>

        <div class="card card-orange">
            <div class="stat-header">
                <div class="stat-icon bg-light-orange"><i class="fas fa-road"></i></div>
                <div class="text-warning" style="font-size: 13px; font-weight: 600;">Critical</div>
            </div>
            <div class="stat-value"><?php echo $finance['runway']; ?> Mo</div>
            <div class="stat-label">Runway</div>
        </div>
    </div>

    <h3 style="margin-bottom: 15px; font-size: 18px; color: #475569;">Operations & Workforce</h3>
    <div class="dashboard-grid cols-4">
        <div class="card card-blue">
            <div class="stat-header">
                <div class="stat-icon bg-light-blue"><i class="fas fa-users"></i></div>
            </div>
            <div class="stat-value"><?php echo $stats['total_employees']; ?></div>
            <div class="stat-label">Total Employees</div>
            <div class="stat-meta text-success"><?php echo $stats['active_employees']; ?> Active</div>
        </div>

        <div class="card card-green">
            <div class="stat-header">
                <div class="stat-icon bg-light-green"><i class="fas fa-file-invoice-dollar"></i></div>
            </div>
            <div class="stat-value">₹<?php echo number_format($stats['total_salary'] / 100000, 1); ?>L</div>
            <div class="stat-label">Monthly Payroll</div>
        </div>

        <div class="card card-purple">
            <div class="stat-header">
                <div class="stat-icon bg-light-purple"><i class="fas fa-user-clock"></i></div>
                <div class="text-success" style="font-size: 13px; font-weight: 600;"><?php echo round(($attendance['present']/$stats['total_employees'])*100); ?>%</div>
            </div>
            <div class="stat-value"><?php echo $attendance['present']; ?></div>
            <div class="stat-label">Present Today</div>
            <div class="stat-meta text-danger"><?php echo $attendance['absent']; ?> Absent, <?php echo $attendance['late']; ?> Late</div>
        </div>

        <div class="card card-orange">
            <div class="stat-header">
                <div class="stat-icon bg-light-orange"><i class="fas fa-balance-scale"></i></div>
            </div>
            <div class="stat-label">CAC vs LTV</div>
            <div style="margin-top: 5px;">
                <div style="display:flex; justify-content:space-between; font-size:12px; margin-bottom: 2px;">
                    <span>CAC</span> <span>₹<?php echo number_format($finance['cac']); ?></span>
                </div>
                <div style="height:4px; background:#f1f5f9; border-radius:2px; margin-bottom:8px;"><div style="width:20%; height:100%; background:#f59e0b; border-radius:2px;"></div></div>
                <div style="display:flex; justify-content:space-between; font-size:12px; margin-bottom: 2px;">
                    <span>LTV</span> <span>₹<?php echo number_format($finance['ltv']); ?></span>
                </div>
                <div style="height:4px; background:#f1f5f9; border-radius:2px;"><div style="width:80%; height:100%; background:#10b981; border-radius:2px;"></div></div>
            </div>
        </div>
    </div>

    <div class="dashboard-grid cols-2">
        <div class="card">
            <div class="stat-header">
                <h3>Revenue vs Expenses</h3>
            </div>
            <div class="chart-container">
                <canvas id="financeChart"></canvas>
            </div>
        </div>

        <div style="display: flex; flex-direction: column; gap: 24px;">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div class="card card-red" style="padding: 20px;">
                    <div class="stat-label">Expense Accounts</div>
                    <div class="stat-value" style="font-size: 22px;">₹<?php echo number_format($accounts['expenses']/1000); ?>K</div>
                </div>
                <div class="card card-green" style="padding: 20px;">
                    <div class="stat-label">Net P&L</div>
                    <div class="stat-value" style="font-size: 22px;">₹<?php echo number_format($accounts['pnl_net']/1000); ?>K</div>
                </div>
                <div class="card card-blue" style="padding: 20px;">
                    <div class="stat-label">Active Clients</div>
                    <div class="stat-value" style="font-size: 22px;"><?php echo $accounts['clients_active']; ?></div>
                </div>
                <div class="card card-orange" style="padding: 20px;">
                    <div class="stat-label">Vendor Pending</div>
                    <div class="stat-value" style="font-size: 22px;"><?php echo $accounts['vendor_pending']; ?></div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card">
        <h3 style="margin-bottom: 20px;">Recent Employees</h3>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Role</th>
                        <th>Department</th>
                        <th>Salary</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($recent_employees as $emp): ?>
                    <tr>
                        <td>
                            <div style="display:flex; align-items:center; gap:10px;">
                                <div style="width:30px; height:30px; background:#e0e7ff; color:#4f46e5; border-radius:50%; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:12px;">
                                    <?php echo strtoupper(substr($emp['username'], 0, 1)); ?>
                                </div>
                                <div>
                                    <div style="font-weight:600;"><?php echo htmlspecialchars($emp['full_name'] ?? $emp['username']); ?></div>
                                    <div style="font-size:11px; color:#94a3b8;"><?php echo htmlspecialchars($emp['email_id']); ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($emp['role']); ?></td>
                        <td><?php echo htmlspecialchars($emp['department'] ?? '-'); ?></td>
                        <td>₹<?php echo number_format($emp['net_salary'] ?? 0); ?></td>
                        <td>
                            <span class="badge <?php echo $emp['status'] === 'active' ? 'badge-active' : 'badge-inactive'; ?>">
                                <?php echo ucfirst($emp['status']); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</main>

<script>
// Finance Chart (Revenue vs Expenses)
const ctx = document.getElementById('financeChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_column($revenue_trend, 'month')); ?>,
        datasets: [
            {
                label: 'Revenue',
                data: <?php echo json_encode(array_column($revenue_trend, 'amount')); ?>,
                backgroundColor: '#667eea',
                borderRadius: 4
            },
            {
                label: 'Expenses',
                data: <?php echo json_encode(array_column($salary_trend, 'amount')); ?>, // Using salary trend as proxy for expenses
                backgroundColor: '#ef4444',
                borderRadius: 4
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'bottom' }
        },
        scales: {
            y: { grid: { borderDash: [5, 5] }, ticks: { callback: v => '₹' + (v/100000) + 'L' } },
            x: { grid: { display: false } }
        }
    }
});

// Toggle profile dropdown
function toggleProfileDropdown() {
    const dropdown = document.getElementById('profileDropdown');
    dropdown.classList.toggle('active');
}

// Close dropdown when clicking outside
document.addEventListener('click', function(event) {
    const profileSection = document.querySelector('.user-profile-section');
    const dropdown = document.getElementById('profileDropdown');
    
    if (!profileSection.contains(event.target)) {
        dropdown.classList.remove('active');
    }
});

// Logout function
function logout(event) {
    event.preventDefault();
    if (confirm('Are you sure you want to logout?')) {
        window.location.href = '../logout.php';
    }
}
</script>

</body>
</html>