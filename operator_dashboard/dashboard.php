<?php
session_start();

// Database configuration
$host = 'localhost';
$dbname = 'crm_dashboard';
$username = 'root';
$password = 'Admin@123';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Get current user information (assuming user_id is stored in session)
$current_user = [
    'id' => $_SESSION['user_id'] ?? 1,
    'username' => $_SESSION['username'] ?? 'Admin User',
    'email' => $_SESSION['email'] ?? 'admin@teramed.com',
    'role' => $_SESSION['role'] ?? 'user'
];

// Fetch full user details
$stmt = $pdo->prepare("
    SELECT 
        u.id,
        u.username,
        u.email_id,
        u.role,
        upi.full_name,
        upi.phone_no
    FROM users u
    LEFT JOIN user_personal_info upi ON u.id = upi.user_id
    WHERE u.id = ?
");
$stmt->execute([$current_user['id']]);
$user_details = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user_details) {
    $current_user = array_merge($current_user, $user_details);
}

// Get user initials for avatar
$user_initials = strtoupper(substr($current_user['full_name'] ?? $current_user['username'], 0, 2));

// Fetch dashboard statistics
$stats = [];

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

// Average salary
$stmt = $pdo->query("SELECT AVG(net_salary) as avg_salary FROM user_salary_details WHERE status = 'active'");
$stats['avg_salary'] = $stmt->fetch(PDO::FETCH_ASSOC)['avg_salary'] ?? 0;

// Department breakdown
$stmt = $pdo->query("
    SELECT department, COUNT(*) as count 
    FROM user_salary_details 
    WHERE department IS NOT NULL 
    GROUP BY department
");
$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Gender distribution
$stmt = $pdo->query("
    SELECT gender, COUNT(*) as count 
    FROM user_personal_info 
    WHERE gender IS NOT NULL 
    GROUP BY gender
");
$gender_dist = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
$recent_employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
    <title>TERAMED - Operator Dashboard</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            overflow-x: hidden;
        }

        /* Sidebar */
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
            overflow-x: hidden;
            overflow-y: auto;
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
            background-clip: text;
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
            position: relative;
        }

        .nav-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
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

        .nav-link-content {
            display: flex;
            align-items: center;
            flex: 1;
        }

        .nav-link i {
            margin-right: 15px;
            font-size: 18px;
            width: 20px;
        }

        .nav-link .dropdown-icon {
            margin-right: 0;
            margin-left: auto;
            font-size: 12px;
            transition: transform 0.3s ease;
        }

        .nav-link.has-dropdown.active .dropdown-icon {
            transform: rotate(180deg);
        }

        /* Dropdown Menu */
        .dropdown-menu {
            display: none;
            background: #f8fafc;
            border-left: 3px solid #667eea;
            margin: 5px 0 5px 30px;
            border-radius: 8px;
            overflow: hidden;
            animation: slideDown 0.3s ease;
        }

        .dropdown-menu.show {
            display: block;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .dropdown-item {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: #64748b;
            text-decoration: none;
            transition: all 0.2s ease;
            font-size: 14px;
            position: relative;
        }

        .dropdown-item:hover {
            color: #667eea;
            background: rgba(102, 126, 234, 0.05);
            padding-left: 25px;
        }

        .dropdown-item i {
            margin-right: 12px;
            font-size: 14px;
            width: 16px;
        }

        .dropdown-divider {
            height: 1px;
            background: #e2e8f0;
            margin: 5px 15px;
        }

        /* Main Content */
        .main-content {
            margin-left: 280px;
            padding: 30px;
            min-height: 100vh;
        }

        /* Top Bar */
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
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

        .top-actions {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .btn {
            padding: 12px 24px;
            border-radius: 10px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
        }

        .btn-secondary:hover {
            background: #e2e8f0;
        }

        .btn-logout {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .btn-logout:hover {
            background: #fecaca;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.2);
        }

        /* Profile Dropdown */
        .profile-dropdown {
            position: relative;
        }

        .profile-btn {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 16px;
            background: #ffffff;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .profile-btn:hover {
            border-color: #667eea;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.15);
        }

        .profile-avatar {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 14px;
        }

        .profile-info {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }

        .profile-name {
            font-size: 14px;
            font-weight: 600;
            color: #1e293b;
            line-height: 1.2;
        }

        .profile-role {
            font-size: 11px;
            color: #64748b;
            text-transform: capitalize;
        }

        .profile-chevron {
            font-size: 12px;
            color: #64748b;
            transition: transform 0.3s ease;
        }

        .profile-btn.active .profile-chevron {
            transform: rotate(180deg);
        }

        .profile-dropdown-menu {
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            width: 280px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .profile-dropdown-menu.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .profile-dropdown-header {
            padding: 20px;
            border-bottom: 1px solid #f1f5f9;
        }

        .profile-dropdown-user {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
        }

        .profile-dropdown-avatar {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 18px;
        }

        .profile-dropdown-details h4 {
            font-size: 15px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 2px;
        }

        .profile-dropdown-details p {
            font-size: 12px;
            color: #64748b;
        }

        .profile-dropdown-email {
            font-size: 12px;
            color: #64748b;
            padding: 8px 12px;
            background: #f8fafc;
            border-radius: 6px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .profile-dropdown-email i {
            color: #667eea;
        }

        .profile-dropdown-body {
            padding: 8px 0;
        }

        .profile-dropdown-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 20px;
            color: #64748b;
            text-decoration: none;
            transition: all 0.2s ease;
            font-size: 14px;
        }

        .profile-dropdown-link:hover {
            background: #f8fafc;
            color: #667eea;
        }

        .profile-dropdown-link i {
            width: 18px;
            font-size: 16px;
        }

        .profile-dropdown-footer {
            padding: 8px;
            border-top: 1px solid #f1f5f9;
        }

        .profile-dropdown-logout {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px;
            background: #fee2e2;
            color: #991b1b;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            width: 100%;
            transition: all 0.2s ease;
        }

        .profile-dropdown-logout:hover {
            background: #fecaca;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #ffffff;
            padding: 25px;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border-left: 4px solid;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .stat-card.blue {
            border-left-color: #667eea;
        }

        .stat-card.green {
            border-left-color: #10b981;
        }

        .stat-card.red {
            border-left-color: #ef4444;
        }

        .stat-card.orange {
            border-left-color: #f59e0b;
        }

        .stat-card.cyan {
            border-left-color: #06b6d4;
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .stat-card.blue .stat-icon {
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
        }

        .stat-card.green .stat-icon {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
        }

        .stat-card.red .stat-icon {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }

        .stat-card.orange .stat-icon {
            background: rgba(245, 158, 11, 0.1);
            color: #f59e0b;
        }

        .stat-card.cyan .stat-icon {
            background: rgba(6, 182, 212, 0.1);
            color: #06b6d4;
        }

        .stat-trend {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 12px;
            font-weight: 600;
            color: #10b981;
        }

        .stat-trend.down {
            color: #ef4444;
        }

        .stat-label {
            color: #64748b;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
        }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #1e293b;
            line-height: 1;
        }

        /* Charts Section */
        .charts-section {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }

        .chart-card {
            background: #ffffff;
            padding: 25px;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }

        .chart-container.small {
            height: 280px;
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

        .chart-filter {
            display: flex;
            gap: 8px;
        }

        .filter-btn {
            padding: 6px 14px;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            color: #64748b;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .filter-btn.active,
        .filter-btn:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        /* Employee Cards */
        .employees-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .employee-card {
            background: #ffffff;
            padding: 20px;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .employee-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }

        .employee-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 18px;
            padding-bottom: 15px;
            border-bottom: 1px solid #f1f5f9;
        }

        .employee-avatar {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 18px;
            flex-shrink: 0;
        }

        .employee-info h4 {
            font-size: 16px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 4px;
        }

        .employee-info p {
            font-size: 12px;
            color: #64748b;
        }

        .employee-details {
            display: grid;
            gap: 12px;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .detail-label {
            font-size: 13px;
            color: #64748b;
            font-weight: 500;
        }

        .detail-value {
            font-size: 13px;
            font-weight: 600;
            color: #1e293b;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .status-badge.active {
            background: #d1fae5;
            color: #065f46;
        }

        .status-badge.inactive {
            background: #fee2e2;
            color: #991b1b;
        }

        .role-badge {
            background: #ddd6fe;
            color: #5b21b6;
        }

        /* Section Header */
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: #1e293b;
        }

        .view-all-link {
            color: #667eea;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .view-all-link:hover {
            text-decoration: underline;
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .charts-section {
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

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .employees-grid {
                grid-template-columns: 1fr;
            }

            .top-bar {
                flex-direction: column;
                gap: 20px;
                align-items: flex-start;
            }

            .top-actions {
                flex-wrap: wrap;
                width: 100%;
            }

            .profile-dropdown-menu {
                right: auto;
                left: 0;
            }
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }

        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="logo">
            <h2>TERAMED</h2>
        </div>
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link active">
                    <div class="nav-link-content">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </div>
                </a>
            </li>
            <!-- <li class="nav-item">
                <a href="#" class="nav-link">
                    <div class="nav-link-content">
                        <i class="fas fa-cog"></i>
                        <span>Attendance</span>
                    </div>
                </a>
            </li> -->
            <li class="nav-item">
                <a class="nav-link has-dropdown" onclick="toggleDropdown('projectsDropdown')">
                   <div class="nav-link-content">
                        <i class="fas fa-briefcase"></i>
                        <span>Tasks</span>
                    </div>
                    <i class="fas fa-chevron-down dropdown-icon"></i>
                </a>
                <div class="dropdown-menu" id="projectsDropdown">
                    <a href="#" class="dropdown-item">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Task Dashboard</span>
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="user_dashboard.php" class="dropdown-item">
                        <i class="fas fa-tags"></i>
                        <span>Assigned tasks</span>
                    </a>
                    <a href="#" class="dropdown-item">
                        <i class="fas fa-folder-open"></i>
                        <span>Completed Tasks</span>
                    </a>
                </div>
            </li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Top Bar -->
        <div class="top-bar">
            <div class="page-title">
                <h1>Dashboard Overview</h1>
                <p>Welcome back! Here's what's happening with your projects today.</p>
            </div>
            <div class="top-actions">
                <button class="btn btn-secondary">
                    <i class="fas fa-download"></i>
                    Export Report
                </button>
                <a href="add_project.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i>
                    Add Project
                </a>
                
                <!-- Profile Dropdown -->
                <div class="profile-dropdown">
                    <button class="profile-btn" onclick="toggleProfileDropdown()">
                        <div class="profile-avatar"><?php echo $user_initials; ?></div>
                        <div class="profile-info">
                            <div class="profile-name"><?php echo htmlspecialchars($current_user['full_name'] ?? $current_user['username']); ?></div>
                            <div class="profile-role"><?php echo htmlspecialchars($current_user['role']); ?></div>
                        </div>
                        <i class="fas fa-chevron-down profile-chevron"></i>
                    </button>
                    
                    <div class="profile-dropdown-menu" id="profileDropdownMenu">
                        <div class="profile-dropdown-header">
                            <div class="profile-dropdown-user">
                                <div class="profile-dropdown-avatar"><?php echo $user_initials; ?></div>
                                <div class="profile-dropdown-details">
                                    <h4><?php echo htmlspecialchars($current_user['full_name'] ?? $current_user['username']); ?></h4>
                                    <p><?php echo htmlspecialchars($current_user['role']); ?></p>
                                </div>
                            </div>
                            <div class="profile-dropdown-email">
                                <i class="fas fa-envelope"></i>
                                <?php echo htmlspecialchars($current_user['email_id'] ?? $current_user['email']); ?>
                            </div>
                        </div>
                        
                        <div class="profile-dropdown-body">
                            <a href="employee_profile.php?id=<?= $_SESSION['user_id'] ?>" class="profile-dropdown-link">
    <i class="fas fa-user"></i>
    <span>View Profile</span>
</a>
                            <!-- <a href="edit_profile.php?id=<?php echo $current_user['id']; ?>" class="profile-dropdown-link">
                                <i class="fas fa-edit"></i>
                                <span>Edit Profile</span>
                            </a> -->
                            <a href="settings.php" class="profile-dropdown-link">
                                <i class="fas fa-cog"></i>
                                <span>Settings</span>
                            </a>
                            <a href="change_password.php?id=<?php echo $current_user['id']; ?>" class="profile-dropdown-link">
                                <i class="fas fa-key"></i>
                                <span>Change Password</span>
                            </a>
                        </div>
                        
                        <div class="profile-dropdown-footer">
                            <button class="profile-dropdown-logout" onclick="logout()">
                                <i class="fas fa-sign-out-alt"></i>
                                <span>Logout</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card blue">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-trend">
                        <i class="fas fa-arrow-up"></i>
                        <span>12%</span>
                    </div>
                </div>
                <div class="stat-label">Total Employees</div>
                <div class="stat-value"><?php echo number_format($stats['total_employees']); ?></div>
            </div>

            <div class="stat-card green">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <div class="stat-trend">
                        <i class="fas fa-arrow-up"></i>
                        <span>8%</span>
                    </div>
                </div>
                <div class="stat-label">Active Projects</div>
                <div class="stat-value"><?php echo number_format($stats['active_employees']); ?></div>
            </div>

            <div class="stat-card red">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-user-times"></i>
                    </div>
                    <div class="stat-trend down">
                        <i class="fas fa-arrow-down"></i>
                        <span>3%</span>
                    </div>
                </div>
                <div class="stat-label">Inactive Projects</div>
                <div class="stat-value"><?php echo number_format($stats['inactive_employees']); ?></div>
            </div>

            <div class="stat-card orange">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <div class="stat-trend">
                        <i class="fas fa-arrow-up"></i>
                        <span>5%</span>
                    </div>
                </div>
                <div class="stat-label">Total Payroll</div>
                <div class="stat-value">₹<?php echo number_format($stats['total_salary'] / 1000, 0); ?>K</div>
            </div>

            <div class="stat-card cyan">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    <div class="stat-trend">
                        <i class="fas fa-arrow-up"></i>
                        <span>2%</span>
                    </div>
                </div>
                <div class="stat-label">Avg. Salary</div>
                <div class="stat-value">₹<?php echo number_format($stats['avg_salary'] / 1000, 0); ?>K</div>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="charts-section">
            <div class="chart-card">
                <div class="chart-header">
                    <h3>Salary Trends</h3>
                    <div class="chart-filter">
                        <button class="filter-btn active">6M</button>
                        <button class="filter-btn">1Y</button>
                        <button class="filter-btn">All</button>
                    </div>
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

        <!-- Employee Cards Section -->
        <!-- <div class="section-header">
            <h2 class="section-title">Recent Employees</h2>
            <a href="employees.php" class="view-all-link">
                View All <i class="fas fa-arrow-right"></i>
            </a>
        </div> -->

        <!-- <div class="employees-grid">
            <?php foreach($recent_employees as $emp): ?>
            <div class="employee-card" onclick="window.location.href='employee_profile.php?id=<?php echo $emp['id']; ?>'">
                <div class="employee-header">
                    <div class="employee-avatar">
                        <?php echo strtoupper(substr($emp['full_name'] ?? $emp['username'], 0, 2)); ?>
                    </div>
                    <div class="employee-info">
                        <h4><?php echo htmlspecialchars($emp['full_name'] ?? $emp['username']); ?></h4>
                        <p><?php echo htmlspecialchars($emp['email_id']); ?></p>
                    </div>
                </div>
                <div class="employee-details">
                    <div class="detail-row">
                        <span class="detail-label">Department</span>
                        <span class="detail-value"><?php echo htmlspecialchars($emp['department'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Designation</span>
                        <span class="detail-value"><?php echo htmlspecialchars($emp['designation'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Salary</span>
                        <span class="detail-value">₹<?php echo number_format($emp['net_salary'] ?? 0, 0); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Role</span>
                        <span class="status-badge role-badge">
                            <?php echo htmlspecialchars($emp['role']); ?>
                        </span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Status</span>
                        <span class="status-badge <?php echo $emp['status'] === 'active' ? 'active' : 'inactive'; ?>">
                            <?php echo ucfirst($emp['status']); ?>
                        </span>
                    </div>
                </div>
            </div>
           <?php endforeach; ?>
        </div> -->
    </main>

    <!-- JavaScript for Dropdowns and Charts -->
    <script>
        // Toggle sidebar dropdown menus
        function toggleDropdown(id) {
            const dropdown = document.getElementById(id);
            const link = dropdown.previousElementSibling;
            dropdown.classList.toggle('show');
            link.classList.toggle('active');
        }

        // Toggle profile dropdown
        function toggleProfileDropdown() {
            const menu = document.getElementById('profileDropdownMenu');
            const btn = document.querySelector('.profile-btn');
            menu.classList.toggle('show');
            btn.classList.toggle('active');
        }

        // Close profile dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const profileDropdown = document.querySelector('.profile-dropdown');
            if (profileDropdown && !profileDropdown.contains(event.target)) {
                const menu = document.getElementById('profileDropdownMenu');
                const btn = document.querySelector('.profile-btn');
                menu.classList.remove('show');
                btn.classList.remove('active');
            }
        });

        // Logout function
        function logout() {
            if (confirm('Are you sure you want to logout?')) {
                window.location.href = '../logout.php';
            }
        }

        // Initialize Chart.js charts
        document.addEventListener('DOMContentLoaded', function () {
            // Salary Trend Chart (Line)
            const salaryCtx = document.getElementById('salaryTrendChart').getContext('2d');
            const salaryData = {
                labels: <?php echo json_encode(array_column($salary_trend, 'month')); ?>,
                datasets: [{
                    label: 'Monthly Payroll (₹)',
                    data: <?php echo json_encode(array_column($salary_trend, 'amount')); ?>,
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.3
                }]
            };
            new Chart(salaryCtx, {
                type: 'line',
                data: salaryData,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: false,
                            ticks: {
                                callback: function(value) {
                                    return '₹' + (value / 1000).toFixed(0) + 'K';
                                }
                            }
                        }
                    }
                }
            });

            // Department Distribution Chart (Doughnut)
            const deptCtx = document.getElementById('departmentChart').getContext('2d');
            const deptLabels = <?php echo json_encode(array_column($departments, 'department')); ?>;
            const deptData = <?php echo json_encode(array_column($departments, 'count')); ?>;
            const colors = [
                '#667eea', '#764ba2', '#f59e0b', '#10b981', '#ef4444', 
                '#06b6d4', '#8b5cf6', '#ec4899', '#f97316', '#0ea5e9'
            ];
            new Chart(deptCtx, {
                type: 'doughnut',
                data: {
                    labels: deptLabels,
                    datasets: [{
                        data: deptData,
                        backgroundColor: colors.slice(0, deptData.length),
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                boxWidth: 12,
                                padding: 15,
                                font: { size: 11 }
                            }
                        }
                    },
                    cutout: '65%'
                }
            });
        });
    </script>
</body>
</html>