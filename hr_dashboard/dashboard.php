<?php
// dashboard.php - Integrated HR & Project Dashboard
session_start();

// Check if user is logged in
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
$password = ''; // Keeping your provided credentials

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Fetch dashboard statistics
$stats = [];

// Total employees
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
$stats['total_employees'] = $stmt->fetch()['total'];

// Active employees
$stmt = $pdo->query("SELECT COUNT(*) as active FROM users WHERE status = 'active'");
$stats['active_employees'] = $stmt->fetch()['active'];

// Inactive employees
$stmt = $pdo->query("SELECT COUNT(*) as inactive FROM users WHERE status = 'inactive'");
$stats['inactive_employees'] = $stmt->fetch()['inactive'];

// Total salary payout
$stmt = $pdo->query("SELECT SUM(net_salary) as total_salary FROM user_salary_details WHERE status = 'active'");
$stats['total_salary'] = $stmt->fetch()['total_salary'] ?? 0;

// Average salary
$stmt = $pdo->query("SELECT AVG(net_salary) as avg_salary FROM user_salary_details WHERE status = 'active'");
$stats['avg_salary'] = $stmt->fetch()['avg_salary'] ?? 0;

// Department breakdown
$stmt = $pdo->query("
    SELECT department, COUNT(*) as count 
    FROM user_salary_details 
    WHERE department IS NOT NULL 
    GROUP BY department
");
$departments = $stmt->fetchAll();

// Recent employees with details
$stmt = $pdo->query("
    SELECT 
        u.id,
        u.username,
        u.email_id,
        u.role,
        u.status,
        upi.full_name,
        upi.phone_no,
        usd.department,
        usd.designation,
        usd.net_salary,
        u.created_at
    FROM users u
    LEFT JOIN user_personal_info upi ON u.id = upi.user_id
    LEFT JOIN user_salary_details usd ON u.id = usd.user_id
    ORDER BY u.created_at DESC
    LIMIT 8
");
$recent_employees = $stmt->fetchAll();

// Monthly salary trend (simulated data)
$months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'];
$salary_trend = [];
foreach($months as $month) {
    $salary_trend[] = ['month' => $month, 'amount' => rand(800000, 1200000)];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - TERAMED CRM</title>
    
    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        /* --- RESET & BASE STYLES --- */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f8fafc; color: #1e293b; line-height: 1.5; }

        /* --- SIDEBAR STYLES (Matched to Attendance) --- */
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
        .header-actions { display: flex; gap: 10px; align-items: center; }
        .btn { padding: 10px 20px; border-radius: 10px; border: none; cursor: pointer; font-size: 14px; font-weight: 500; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; box-shadow: 0 4px 12px rgba(102,126,234,0.3); }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 15px rgba(102,126,234,0.4); }
        .btn-secondary { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }
        .btn-secondary:hover { background: #e2e8f0; color: #1e293b; }

        /* --- STATS GRID --- */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: #ffffff; padding: 20px; border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #f1f5f9; transition: transform 0.2s; display: flex; flex-direction: column; }
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        
        .stat-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px; }
        .stat-icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        .stat-label { color: #64748b; font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-value { font-size: 28px; font-weight: 700; color: #0f172a; margin-top: auto; line-height: 1.2; }
        
        .stat-trend { font-size: 12px; font-weight: 600; display: flex; align-items: center; gap: 4px; }
        .stat-trend.up { color: #10b981; }
        .stat-trend.down { color: #ef4444; }

        /* Stat Colors */
        .stat-card.blue .stat-icon { background: #eff6ff; color: #3b82f6; }
        .stat-card.green .stat-icon { background: #ecfdf5; color: #10b981; }
        .stat-card.orange .stat-icon { background: #fff7ed; color: #f97316; }
        .stat-card.red .stat-icon { background: #fef2f2; color: #ef4444; }
        .stat-card.purple .stat-icon { background: #f5f3ff; color: #8b5cf6; }
        .stat-card.cyan .stat-icon { background: #ecfeff; color: #06b6d4; }

        /* --- CHARTS SECTION --- */
        .charts-section { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 30px; }
        .chart-card { background: #fff; padding: 25px; border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #f1f5f9; }
        .chart-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid #f1f5f9; }
        .chart-header h3 { font-size: 16px; font-weight: 700; color: #0f172a; margin: 0; }
        .chart-container { position: relative; height: 300px; width: 100%; }
        .chart-container.small { height: 280px; }

        /* --- EMPLOYEE CARDS --- */
        .employees-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .employee-card { background: #fff; padding: 20px; border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #f1f5f9; transition: all 0.3s ease; cursor: pointer; }
        .employee-card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
        
        .employee-header { display: flex; align-items: center; gap: 15px; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid #f1f5f9; }
        .employee-avatar { width: 48px; height: 48px; border-radius: 12px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 18px; }
        .employee-info h4 { font-size: 15px; font-weight: 700; color: #0f172a; margin-bottom: 2px; }
        .employee-info p { font-size: 12px; color: #64748b; }
        
        .detail-row { display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 13px; }
        .detail-label { color: #64748b; font-weight: 500; }
        .detail-value { color: #1e293b; font-weight: 600; }
        
        /* Status Badges */
        .status-badge { padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
        .status-badge.active { background: #dcfce7; color: #166534; }
        .status-badge.inactive { background: #fee2e2; color: #991b1b; }
        .role-badge { background: #f1f5f9; color: #475569; padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 600; text-transform: capitalize; }

        .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .section-title { font-size: 18px; font-weight: 700; color: #0f172a; }
        .view-all { font-size: 13px; color: #3b82f6; font-weight: 600; text-decoration: none; }

        /* User Profile Dropdown */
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

        @media (max-width: 1024px) { .charts-section { grid-template-columns: 1fr; } }
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .main-content { margin-left: 0; padding: 20px; }
            .stats-grid { grid-template-columns: 1fr 1fr; }
            .header-area { flex-direction: column; align-items: start; gap: 15px; }
            .header-actions { width: 100%; justify-content: space-between; flex-wrap: wrap; }
            .profile-dropdown { right: 0; left: auto; }
        }
    </style>
</head>
<body>

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="logo">
            <h2>TERAMED</h2>
            <p>HR Dashboard</p>
        </div>
        <ul class="nav-menu">
            <li class="nav-category">Overview</li>
            <li class="nav-item"><a href="dashboard.php" class="nav-link active"><i class="fas fa-home"></i><span>Dashboard</span></a></li>
            
            <li class="nav-category">Human Resources</li>
            <li class="nav-item"><a href="employees.php" class="nav-link"><i class="fas fa-users"></i><span>Employees</span></a></li>
            <li class="nav-item"><a href="attendance.php" class="nav-link"><i class="fas fa-clock"></i><span>Attendance</span></a></li>
            <li class="nav-item"><a href="payroll_backup.php" class="nav-link"><i class="fas fa-money-bill-wave"></i><span>Payroll</span></a></li>
            
            <li class="nav-category">Work Management</li>
            <li class="nav-item"><a href="projects.php" class="nav-link"><i class="fas fa-briefcase"></i><span>Projects</span></a></li>
            <li class="nav-item"><a href="tasks.php" class="nav-link"><i class="fas fa-tasks"></i><span>Tasks</span></a></li>
            <li class="nav-item"><a href="reports.php" class="nav-link"><i class="fas fa-chart-line"></i><span>Reports</span></a></li>

            <li class="nav-category">System</li>
            <li class="nav-item"><a href="#" class="nav-link"><i class="fas fa-cog"></i><span>Settings</span></a></li>
        </ul>
    </aside>

    <main class="main-content">
        <!-- HEADER -->
        <div class="header-area">
            <div class="page-title">
                <h1>Dashboard Overview</h1>
                <p>Welcome back! Here's what's happening with your employees today.</p>
            </div>
            <div class="header-actions">
                <button class="btn btn-secondary">
                    <i class="fas fa-download"></i> Export
                </button>
                <a href="add_employee.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Employee
                </a>
                
                <!-- User Profile Dropdown -->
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
                            <a href="employee_profile.php?id=<?= $_SESSION['user_id'] ?>" class="dropdown-item">
                                <i class="fas fa-user"></i>
                                <span>View Profile</span>
                            </a>
                            <!-- <a href="edit_profile.php" class="dropdown-item">
                                <i class="fas fa-edit"></i>
                                <span>Edit Profile</span>
                            </a> -->
                            <a href="#" class="dropdown-item">
                                <i class="fas fa-cog"></i>
                                <span>Settings</span>
                            </a>
                            <a href="#" class="dropdown-item">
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
        </div>

        <!-- STATS GRID -->
        <div class="stats-grid">
            <div class="stat-card blue">
                <div class="stat-header">
                    <span class="stat-label">Total Employees</span>
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                </div>
                <div class="stat-value"><?php echo number_format($stats['total_employees']); ?></div>
                <div class="stat-trend up"><i class="fas fa-arrow-up"></i> 12% vs last month</div>
            </div>

            <div class="stat-card green">
                <div class="stat-header">
                    <span class="stat-label">Active Employees</span>
                    <div class="stat-icon"><i class="fas fa-user-check"></i></div>
                </div>
                <div class="stat-value"><?php echo number_format($stats['active_employees']); ?></div>
                <div class="stat-trend up"><i class="fas fa-arrow-up"></i> 8% growth</div>
            </div>

            <div class="stat-card red">
                <div class="stat-header">
                    <span class="stat-label">Inactive</span>
                    <div class="stat-icon"><i class="fas fa-user-times"></i></div>
                </div>
                <div class="stat-value"><?php echo number_format($stats['inactive_employees']); ?></div>
                <div class="stat-trend down"><i class="fas fa-arrow-down"></i> 3% decrease</div>
            </div>

            <div class="stat-card orange">
                <div class="stat-header">
                    <span class="stat-label">Total Payroll</span>
                    <div class="stat-icon"><i class="fas fa-wallet"></i></div>
                </div>
                <div class="stat-value">₹<?php echo number_format($stats['total_salary'] / 1000, 0); ?>K</div>
                <div class="stat-trend up"><i class="fas fa-arrow-up"></i> Monthly est.</div>
            </div>

            <div class="stat-card cyan">
                <div class="stat-header">
                    <span class="stat-label">Avg. Salary</span>
                    <div class="stat-icon"><i class="fas fa-chart-bar"></i></div>
                </div>
                <div class="stat-value">₹<?php echo number_format($stats['avg_salary'] / 1000, 0); ?>K</div>
                <div class="stat-trend"><i class="fas fa-minus"></i> Stable</div>
            </div>
        </div>

        <!-- CHARTS SECTION -->
        <div class="charts-section">
            <div class="chart-card">
                <div class="chart-header">
                    <h3>Salary Trends</h3>
                </div>
                <div class="chart-container">
                    <canvas id="salaryTrendChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <div class="chart-header">
                    <h3>Department Distribution</h3>
                </div>
                <div class="chart-container small">
                    <canvas id="departmentChart"></canvas>
                </div>
            </div>
        </div>

        <!-- RECENT EMPLOYEES -->
        <div class="section-header">
            <h2 class="section-title">Recent Employees</h2>
            <a href="employees.php" class="view-all">View All <i class="fas fa-arrow-right"></i></a>
        </div>

        <div class="employees-grid">
            <?php foreach($recent_employees as $emp): ?>
            <div class="employee-card" onclick="window.location.href='employee_profile.php?id=<?php echo $emp['id']; ?>'">
                <div class="employee-header">
                    <div class="employee-avatar">
                        <?php echo strtoupper(substr($emp['full_name'] ?? $emp['username'], 0, 1)); ?>
                    </div>
                    <div class="employee-info">
                        <h4><?php echo htmlspecialchars($emp['full_name'] ?? $emp['username']); ?></h4>
                        <p><?php echo htmlspecialchars($emp['email_id']); ?></p>
                    </div>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Dept</span>
                    <span class="detail-value"><?php echo htmlspecialchars($emp['department'] ?? 'N/A'); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Role</span>
                    <span class="role-badge"><?php echo htmlspecialchars($emp['role']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Status</span>
                    <span class="status-badge <?php echo $emp['status'] === 'active' ? 'active' : 'inactive'; ?>">
                        <?php echo ucfirst($emp['status']); ?>
                    </span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </main>

    <script>
    /* Salary Trend Chart */
    const salaryCtx = document.getElementById('salaryTrendChart').getContext('2d');
    new Chart(salaryCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode(array_column($salary_trend, 'month')); ?>,
            datasets: [{
                label: 'Monthly Payout',
                data: <?php echo json_encode(array_column($salary_trend, 'amount')); ?>,
                borderColor: '#667eea',
                backgroundColor: 'rgba(102, 126, 234, 0.1)',
                fill: true,
                tension: 0.4,
                pointRadius: 4,
                pointBackgroundColor: '#667eea'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: value => '₹' + (value / 1000) + 'K' }
                },
                x: { grid: { display: false } }
            }
        }
    });

    /* Department Chart */
    const deptCtx = document.getElementById('departmentChart').getContext('2d');
    new Chart(deptCtx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode(array_column($departments, 'department')); ?>,
            datasets: [{
                data: <?php echo json_encode(array_column($departments, 'count')); ?>,
                backgroundColor: ['#667eea', '#10b981', '#f59e0b', '#ef4444', '#06b6d4', '#8b5cf6'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } }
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