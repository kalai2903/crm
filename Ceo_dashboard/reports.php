<?php
// reports.php - Reports and Analytics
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

// Department-wise employee count
$deptQuery = $pdo->query("
    SELECT department, COUNT(*) as count 
    FROM user_salary_details 
    WHERE department IS NOT NULL 
    GROUP BY department
");
$departments = $deptQuery->fetchAll(PDO::FETCH_ASSOC);

// Gender distribution
$genderQuery = $pdo->query("
    SELECT gender, COUNT(*) as count 
    FROM user_personal_info 
    WHERE gender IS NOT NULL 
    GROUP BY gender
");
$genderDist = $genderQuery->fetchAll(PDO::FETCH_ASSOC);

// Salary range distribution
$salaryRangeQuery = $pdo->query("
    SELECT 
        CASE 
            WHEN net_salary < 20000 THEN '0-20K'
            WHEN net_salary BETWEEN 20000 AND 40000 THEN '20-40K'
            WHEN net_salary BETWEEN 40000 AND 60000 THEN '40-60K'
            WHEN net_salary BETWEEN 60000 AND 80000 THEN '60-80K'
            ELSE '80K+'
        END as salary_range,
        COUNT(*) as count,
        MIN(net_salary) as min_salary
    FROM user_salary_details
    GROUP BY salary_range
    ORDER BY min_salary
");

$salaryRanges = $salaryRangeQuery->fetchAll(PDO::FETCH_ASSOC);

// Top earners
$topEarnersQuery = $pdo->query("
    SELECT 
        upi.full_name,
        u.username,
        usd.employee_id,
        usd.department,
        usd.designation,
        usd.net_salary
    FROM users u
    LEFT JOIN user_personal_info upi ON u.id = upi.user_id
    LEFT JOIN user_salary_details usd ON u.id = usd.user_id
    WHERE usd.net_salary IS NOT NULL
    ORDER BY usd.net_salary DESC
    LIMIT 10
");
$topEarners = $topEarnersQuery->fetchAll(PDO::FETCH_ASSOC);

// Recent hires
$recentHiresQuery = $pdo->query("
    SELECT 
        upi.full_name,
        u.username,
        usd.employee_id,
        usd.department,
        usd.designation,
        u.created_at
    FROM users u
    LEFT JOIN user_personal_info upi ON u.id = upi.user_id
    LEFT JOIN user_salary_details usd ON u.id = usd.user_id
    ORDER BY u.created_at DESC
    LIMIT 10
");
$recentHires = $recentHiresQuery->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - HR System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f8fafc;
            color: #1e293b;
        }

        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: 280px;
            background: #ffffff;
            border-right: 1px solid #e2e8f0;
            padding: 30px 0;
            z-index: 1000;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.05);
        }

        .logo {
            padding: 0 30px;
            margin-bottom: 40px;
        }

        .logo h2 {
            font-size: 24px;
            font-weight: 700;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .logo p {
            font-size: 12px;
            color: #64748b;
            margin-top: 5px;
        }

        .nav-menu {
            list-style: none;
        }

        .nav-item {
            margin: 5px 0;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 15px 30px;
            color: #64748b;
            text-decoration: none;
            transition: all 0.3s ease;
            position: relative;
        }

        .nav-link:hover {
            color: #667eea;
            background: #f8fafc;
        }

        .nav-link.active {
            color: #667eea;
            background: linear-gradient(90deg, rgba(102, 126, 234, 0.1) 0%, transparent 100%);
        }

        .nav-link.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 4px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .nav-link i {
            margin-right: 15px;
            font-size: 18px;
            width: 20px;
        }

        .main-content {
            margin-left: 280px;
            padding: 30px;
            min-height: 100vh;
        }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            background: #ffffff;
            padding: 25px 30px;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .page-title h1 {
            font-size: 28px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 5px;
        }

        .page-title p {
            color: #64748b;
            font-size: 14px;
        }

        .btn {
            padding: 12px 24px;
            border-radius: 10px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        .btn-secondary {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
            margin-left: 10px;
        }

        .charts-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .chart-card {
            background: #ffffff;
            padding: 25px;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .chart-card.full {
            grid-column: 1 / -1;
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f5f9;
        }

        .chart-header h3 {
            font-size: 18px;
            font-weight: 700;
            color: #1e293b;
        }

        .chart-container {
            position: relative;
            height: 300px;
        }

        .chart-container.small {
            height: 250px;
        }

        .tables-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .report-table-card {
            background: #ffffff;
            padding: 25px;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f5f9;
        }

        .table-header h3 {
            font-size: 18px;
            font-weight: 700;
            color: #1e293b;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
        }

        .report-table thead th {
            background: #f8fafc;
            color: #64748b;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.5px;
            padding: 12px;
            text-align: left;
        }

        .report-table tbody td {
            padding: 15px 12px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 13px;
        }

        .report-table tbody tr:hover {
            background: #f8fafc;
        }

        .employee-name {
            font-weight: 600;
            color: #1e293b;
        }

        .salary-highlight {
            font-weight: 700;
            color: #10b981;
        }

        .rank-badge {
            width: 24px;
            height: 24px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 700;
        }

        .rank-1 {
            background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
            color: white;
        }

        .rank-2 {
            background: linear-gradient(135deg, #94a3b8 0%, #64748b 100%);
            color: white;
        }

        .rank-3 {
            background: linear-gradient(135deg, #fb923c 0%, #ea580c 100%);
            color: white;
        }

        .rank-other {
            background: #f1f5f9;
            color: #64748b;
        }

        @media (max-width: 1024px) {
            .charts-grid,
            .tables-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="logo">
            <h2>CEO Analytics</h2>
            <p>Statistics</p>
        </div>
        <ul class="nav-menu">
            <!-- <li class="nav-item">
                <a href="dashboard.php" class="nav-link">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="employees.php" class="nav-link">
                    <i class="fas fa-users"></i>
                    <span>Employees</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="payroll.php" class="nav-link">
                    <i class="fas fa-money-bill-wave"></i>
                    <span>Payroll</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="projects.php" class="nav-link">
                    <i class="fas fa-briefcase"></i>
                    <span>Projects</span>
                </a>
            </li>
             --><li class="nav-item">
                <a href="reports.php" class="nav-link active">
                    <i class="fas fa-chart-line"></i>
                    <span>Reports</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="settings.php" class="nav-link">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
            </li>
        </ul>
    </aside>

    <main class="main-content">
        <div class="top-bar">
            <div class="page-title">
                <h1>Reports & Analytics</h1>
                <p>Comprehensive insights and data visualization</p>
            </div>
            <div>
                <button class="btn btn-secondary" onclick="window.print()">
                    <i class="fas fa-print"></i>
                    Print Report
                </button>
                <button class="btn btn-primary">
                    <i class="fas fa-file-pdf"></i>
                    Export PDF
                </button>
                 <a href="../logout.php" class="btn btn-logout" onclick="return confirm('Are you sure you want to logout?')">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </div>
        </div>

        <div class="charts-grid">
            <div class="chart-card">
                <div class="chart-header">
                    <h3>Department Distribution</h3>
                    <i class="fas fa-building" style="color: #667eea;"></i>
                </div>
                <div class="chart-container small">
                    <canvas id="departmentChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <div class="chart-header">
                    <h3>Gender Distribution</h3>
                    <i class="fas fa-users" style="color: #10b981;"></i>
                </div>
                <div class="chart-container small">
                    <canvas id="genderChart"></canvas>
                </div>
            </div>

            <div class="chart-card full">
                <div class="chart-header">
                    <h3>Salary Range Distribution</h3>
                    <i class="fas fa-chart-bar" style="color: #f59e0b;"></i>
                </div>
                <div class="chart-container">
                    <canvas id="salaryChart"></canvas>
                </div>
            </div>
        </div>

        <div class="tables-grid">
            <div class="report-table-card">
                <div class="table-header">
                    <h3>Top 10 Earners</h3>
                    <i class="fas fa-trophy" style="color: #fbbf24;"></i>
                </div>
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Employee</th>
                            <th>Department</th>
                            <th>Net Salary</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($topEarners as $index => $emp): ?>
                        <tr>
                            <td>
                                <span class="rank-badge rank-<?php echo $index < 3 ? ($index + 1) : 'other'; ?>">
                                    <?php echo $index + 1; ?>
                                </span>
                            </td>
                            <td class="employee-name"><?php echo htmlspecialchars($emp['full_name'] ?? $emp['username']); ?></td>
                            <td><?php echo htmlspecialchars($emp['department'] ?? 'N/A'); ?></td>
                            <td class="salary-highlight">₹<?php echo number_format($emp['net_salary'], 0); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="report-table-card">
                <div class="table-header">
                    <h3>Recent Hires</h3>
                    <i class="fas fa-user-plus" style="color: #06b6d4;"></i>
                </div>
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Department</th>
                            <th>Designation</th>
                            <th>Join Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($recentHires as $emp): ?>
                        <tr>
                            <td class="employee-name"><?php echo htmlspecialchars($emp['full_name'] ?? $emp['username']); ?></td>
                            <td><?php echo htmlspecialchars($emp['department'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($emp['designation'] ?? 'N/A'); ?></td>
                            <td><?php echo date('M d, Y', strtotime($emp['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script>
        // Department Chart
        const deptCtx = document.getElementById('departmentChart').getContext('2d');
        new Chart(deptCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_column($departments, 'department')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($departments, 'count')); ?>,
                    backgroundColor: [
                        '#667eea',
                        '#10b981',
                        '#f59e0b',
                        '#06b6d4',
                        '#ec4899',
                        '#8b5cf6'
                    ],
                    borderWidth: 3,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 15,
                            font: { size: 12, weight: '600' }
                        }
                    }
                }
            }
        });

        // Gender Chart
        const genderCtx = document.getElementById('genderChart').getContext('2d');
        new Chart(genderCtx, {
            type: 'pie',
            data: {
                labels: <?php echo json_encode(array_map('ucfirst', array_column($genderDist, 'gender'))); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($genderDist, 'count')); ?>,
                    backgroundColor: ['#667eea', '#10b981', '#f59e0b'],
                    borderWidth: 3,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 15,
                            font: { size: 12, weight: '600' }
                        }
                    }
                }
            }
        });

        // Salary Range Chart
        const salaryCtx = document.getElementById('salaryChart').getContext('2d');
        new Chart(salaryCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($salaryRanges, 'salary_range')); ?>,
                datasets: [{
                    label: 'Number of Employees',
                    data: <?php echo json_encode(array_column($salaryRanges, 'count')); ?>,
                    backgroundColor: 'rgba(102, 126, 234, 0.8)',
                    borderColor: '#667eea',
                    borderWidth: 2,
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: '#f1f5f9' },
                        ticks: { stepSize: 1 }
                    },
                    x: {
                        grid: { display: false }
                    }
                }
            }
        });
    </script>
</body>
</html>