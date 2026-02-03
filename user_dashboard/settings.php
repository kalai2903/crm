<?php
// settings.php - System Settings Management
session_start();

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

$success = false;
$error = '';

// Get current user (modify based on your session structure)
$current_user_id = $_SESSION['user_id'] ?? 1;

// Fetch current user data
$stmt = $pdo->prepare("
    SELECT u.*, upi.full_name, upi.phone_no 
    FROM users u
    LEFT JOIN user_personal_info upi ON u.id = upi.user_id
    WHERE u.id = ?
");
$stmt->execute([$current_user_id]);
$current_user = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'update_profile':
                    $stmt = $pdo->prepare("UPDATE users SET username = ?, email_id = ? WHERE id = ?");
                    $stmt->execute([
                        $_POST['username'],
                        $_POST['email_id'],
                        $current_user_id
                    ]);
                    
                    $stmt = $pdo->prepare("UPDATE user_personal_info SET full_name = ?, phone_no = ? WHERE user_id = ?");
                    $stmt->execute([
                        $_POST['full_name'],
                        $_POST['phone_no'],
                        $current_user_id
                    ]);
                    
                    $success = true;
                    break;
                    
                case 'change_password':
                    if (!empty($_POST['new_password']) && $_POST['new_password'] === $_POST['confirm_password']) {
                        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                        $stmt->execute([
                            $_POST['new_password'],
                            $current_user_id
                        ]);
                        $success = true;
                    } else {
                        $error = "Passwords do not match";
                    }
                    break;
            }
            
            // Refresh user data
            $stmt = $pdo->prepare("
                SELECT u.*, upi.full_name, upi.phone_no 
                FROM users u
                LEFT JOIN user_personal_info upi ON u.id = upi.user_id
                WHERE u.id = ?
            ");
            $stmt->execute([$current_user_id]);
            $current_user = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Get system statistics
$stats = [];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
$stats['total_users'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM projects");
$stats['total_projects'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM categories");
$stats['total_categories'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - TERAMED</title>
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

        /* Main Content */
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

        /* Alert Messages */
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-success {
            background: #d1fae5;
            border: 1px solid #10b981;
            color: #065f46;
        }

        .alert-error {
            background: #fee2e2;
            border: 1px solid #ef4444;
            color: #991b1b;
        }

        /* Settings Container */
        .settings-grid {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }

        /* Settings Menu */
        .settings-menu {
            background: #ffffff;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            height: fit-content;
            position: sticky;
            top: 30px;
        }

        .settings-menu-item {
            display: flex;
            align-items: center;
            padding: 15px;
            color: #64748b;
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.3s ease;
            cursor: pointer;
            margin-bottom: 5px;
        }

        .settings-menu-item:hover {
            background: #f8fafc;
            color: #667eea;
        }

        .settings-menu-item.active {
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
        }

        .settings-menu-item i {
            margin-right: 12px;
            font-size: 18px;
            width: 20px;
        }

        /* Settings Content */
        .settings-content {
            background: #ffffff;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .settings-section {
            display: none;
        }

        .settings-section.active {
            display: block;
        }

        .section-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f5f9;
        }

        .section-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
        }

        .section-header h2 {
            font-size: 20px;
            font-weight: 700;
            color: #1e293b;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            font-size: 13px;
            color: #64748b;
            font-weight: 600;
        }

        .required {
            color: #ef4444;
        }

        .form-control {
            padding: 12px 15px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            color: #1e293b;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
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

        .btn-danger {
            background: #ef4444;
            color: white;
        }

        .btn-danger:hover {
            background: #dc2626;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #ffffff;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            gap: 15px;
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

        .stat-icon.blue {
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
        }

        .stat-icon.green {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
        }

        .stat-icon.orange {
            background: rgba(245, 158, 11, 0.1);
            color: #f59e0b;
        }

        .stat-content h4 {
            font-size: 12px;
            color: #64748b;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 5px;
        }

        .stat-content p {
            font-size: 24px;
            font-weight: 700;
            color: #1e293b;
        }

        /* Profile Avatar */
        .profile-avatar-section {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
            padding: 20px;
            background: #f8fafc;
            border-radius: 12px;
        }

        .profile-avatar {
            width: 80px;
            height: 80px;
            border-radius: 16px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 32px;
            font-weight: 700;
        }

        .profile-avatar-info h3 {
            font-size: 20px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 5px;
        }

        .profile-avatar-info p {
            color: #64748b;
            font-size: 14px;
        }

        /* Toggle Switch */
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 26px;
        }

        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #cbd5e1;
            transition: .4s;
            border-radius: 34px;
        }

        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }

        input:checked + .toggle-slider {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        input:checked + .toggle-slider:before {
            transform: translateX(24px);
        }

        .setting-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #f1f5f9;
        }

        .setting-item:last-child {
            border-bottom: none;
        }

        .setting-info h4 {
            font-size: 14px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 3px;
        }

        .setting-info p {
            font-size: 12px;
            color: #64748b;
        }

        @media (max-width: 1024px) {
            .settings-grid {
                grid-template-columns: 1fr;
            }

            .settings-menu {
                position: relative;
                top: 0;
            }

            .form-grid {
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
        }

        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }

        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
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
            <li class="nav-item">
                <a href="reports.php" class="nav-link">
                    <i class="fas fa-chart-line"></i>
                    <span>Reports</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="settings.php" class="nav-link active">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
            </li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <div class="top-bar">
            <div class="page-title">
                <h1>Settings</h1>
                <p>Manage your account and system preferences</p>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span>Settings updated successfully!</span>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <div class="settings-grid">
            <!-- Settings Menu -->
            <div class="settings-menu">
                <div class="settings-menu-item active" onclick="switchSection('profile')">
                    <i class="fas fa-user"></i>
                    <span>Profile</span>
                </div>
                <div class="settings-menu-item" onclick="switchSection('security')">
                    <i class="fas fa-lock"></i>
                    <span>Security</span>
                </div>
                <div class="settings-menu-item" onclick="switchSection('notifications')">
                    <i class="fas fa-bell"></i>
                    <span>Notifications</span>
                </div>
                <div class="settings-menu-item" onclick="switchSection('system')">
                    <i class="fas fa-server"></i>
                    <span>System</span>
                </div>
                <div class="settings-menu-item" onclick="switchSection('about')">
                    <i class="fas fa-info-circle"></i>
                    <span>About</span>
                </div>
            </div>

            <!-- Settings Content -->
            <div class="settings-content">
                <!-- Profile Section -->
                <div id="profile-section" class="settings-section active">
                    <div class="section-header">
                        <div class="section-icon">
                            <i class="fas fa-user"></i>
                        </div>
                        <h2>Profile Settings</h2>
                    </div>

                    <div class="profile-avatar-section">
                        <div class="profile-avatar">
                            <?php echo strtoupper(substr($current_user['full_name'] ?? $current_user['username'], 0, 2)); ?>
                        </div>
                        <div class="profile-avatar-info">
                            <h3><?php echo htmlspecialchars($current_user['full_name'] ?? $current_user['username']); ?></h3>
                            <p><?php echo htmlspecialchars($current_user['email_id']); ?></p>
                        </div>
                    </div>

                    <form method="POST" action="">
                        <input type="hidden" name="action" value="update_profile">
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Username <span class="required">*</span></label>
                                <input type="text" name="username" class="form-control" 
                                    value="<?php echo htmlspecialchars($current_user['username']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Email Address <span class="required">*</span></label>
                                <input type="email" name="email_id" class="form-control" 
                                    value="<?php echo htmlspecialchars($current_user['email_id']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Full Name</label>
                                <input type="text" name="full_name" class="form-control" 
                                    value="<?php echo htmlspecialchars($current_user['full_name'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label>Phone Number</label>
                                <input type="tel" name="phone_no" class="form-control" 
                                    value="<?php echo htmlspecialchars($current_user['phone_no'] ?? ''); ?>">
                            </div>
                        </div>
                        <div style="margin-top: 20px;">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i>
                                Save Changes
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Security Section -->
                <div id="security-section" class="settings-section">
                    <div class="section-header">
                        <div class="section-icon">
                            <i class="fas fa-lock"></i>
                        </div>
                        <h2>Security Settings</h2>
                    </div>

                    <form method="POST" action="">
                        <input type="hidden" name="action" value="change_password">
                        <div class="form-grid">
                            <div class="form-group">
                                <label>New Password <span class="required">*</span></label>
                                <input type="password" name="new_password" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Confirm Password <span class="required">*</span></label>
                                <input type="password" name="confirm_password" class="form-control" required>
                            </div>
                        </div>
                        <div style="margin-top: 20px;">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-key"></i>
                                Update Password
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Notifications Section -->
                <div id="notifications-section" class="settings-section">
                    <div class="section-header">
                        <div class="section-icon">
                            <i class="fas fa-bell"></i>
                        </div>
                        <h2>Notification Preferences</h2>
                    </div>

                    <div class="setting-item">
                        <div class="setting-info">
                            <h4>Email Notifications</h4>
                            <p>Receive email notifications for important updates</p>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" checked>
                            <span class="toggle-slider"></span>
                        </label>
                    </div>

                    <div class="setting-item">
                        <div class="setting-info">
                            <h4>Project Updates</h4>
                            <p>Get notified when projects are updated</p>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" checked>
                            <span class="toggle-slider"></span>
                        </label>
                    </div>

                    <div class="setting-item">
                        <div class="setting-info">
                            <h4>Employee Changes</h4>
                            <p>Notifications for employee record changes</p>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox">
                            <span class="toggle-slider"></span>
                        </label>
                    </div>

                    <div class="setting-item">
                        <div class="setting-info">
                            <h4>Payroll Alerts</h4>
                            <p>Get alerts for payroll processing</p>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" checked>
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                </div>

                <!-- System Section -->
                <div id="system-section" class="settings-section">
                    <div class="section-header">
                        <div class="section-icon">
                            <i class="fas fa-server"></i>
                        </div>
                        <h2>System Information</h2>
                    </div>

                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon blue">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-content">
                                <h4>Total Users</h4>
                                <p><?php echo $stats['total_users']; ?></p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon green">
                                <i class="fas fa-briefcase"></i>
                            </div>
                            <div class="stat-content">
                                <h4>Total Projects</h4>
                                <p><?php echo $stats['total_projects']; ?></p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon orange">
                                <i class="fas fa-layer-group"></i>
                            </div>
                            <div class="stat-content">
                                <h4>Categories</h4>
                                <p><?php echo $stats['total_categories']; ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="setting-item">
                        <div class="setting-info">
                            <h4>Database</h4>
                            <p>MySQL Database</p>
                        </div>
                        <span class="badge" style="background: #d1fae5; color: #065f46; padding: 5px 12px; border-radius: 6px; font-size: 11px; font-weight: 700;">CONNECTED</span>
                    </div>

                    <div class="setting-item">
                        <div class="setting-info">
                            <h4>System Version</h4>
                            <p>TERAMED HR System v1.0</p>
                        </div>
                    </div>

                    <div class="setting-item">
                        <div class="setting-info">
                            <h4>Last Backup</h4>
                            <p><?php echo date('M d, Y h:i A'); ?></p>
                        </div>
                        <button class="btn btn-secondary">
                            <i class="fas fa-download"></i>
                            Backup Now
                        </button>
                    </div>
                </div>

                <!-- About Section -->
                <div id="about-section" class="settings-section">
                    <div class="section-header">
                        <div class="section-icon">
                            <i class="fas fa-info-circle"></i>
                        </div>
                        <h2>About System</h2>
                    </div>

                    <div style="text-align: center; padding: 40px 20px;">
                        <div style="width: 100px; height: 100px; margin: 0 auto 20px; border-radius: 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-hospital" style="font-size: 48px; color: white;"></i>
                        </div>
                        <h2 style="font-size: 32px; font-weight: 700; color: #1e293b; margin-bottom: 10px;">TERAMED</h2>
                        <p style="color: #64748b; font-size: 16px; margin-bottom: 30px;">HR Management System</p>
                        
                        <div style="background: #f8fafc; padding: 30px; border-radius: 12px; margin-bottom: 30px; text-align: left;">
                            <div style="margin-bottom: 20px;">
                                <h4 style="font-size: 14px; color: #64748b; margin-bottom: 5px;">Version</h4>
                                <p style="font-size: 18px; font-weight: 600; color: #1e293b;">1.0.0</p>
                            </div>
                            <div style="margin-bottom: 20px;">
                                <h4 style="font-size: 14px; color: #64748b; margin-bottom: 5px;">Release Date</h4>
                                <p style="font-size: 18px; font-weight: 600; color: #1e293b;">January 2026</p>
                            </div>
                            <div style="margin-bottom: 20px;">
                                <h4 style="font-size: 14px; color: #64748b; margin-bottom: 5px;">Database</h4>
                                <p style="font-size: 18px; font-weight: 600; color: #1e293b;">MySQL (crm_dashboard)</p>
                            </div>
                            <div>
                                <h4 style="font-size: 14px; color: #64748b; margin-bottom: 5px;">Technology Stack</h4>
                                <p style="font-size: 18px; font-weight: 600; color: #1e293b;">PHP, MySQL, JavaScript, Bootstrap</p>
                            </div>
                        </div>

                        <div style="display: flex; gap: 15px; justify-content: center;">
                            <a href="#" class="btn btn-primary">
                                <i class="fas fa-book"></i>
                                Documentation
                            </a>
                            <a href="#" class="btn btn-secondary">
                                <i class="fas fa-question-circle"></i>
                                Support
                            </a>
                        </div>
                    </div>

                    <div style="margin-top: 30px; padding-top: 30px; border-top: 2px solid #f1f5f9; text-align: center; color: #64748b; font-size: 13px;">
                        <p>&copy; 2026 TERAMED. All rights reserved.</p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        function switchSection(sectionName) {
            // Hide all sections
            document.querySelectorAll('.settings-section').forEach(section => {
                section.classList.remove('active');
            });

            // Remove active class from all menu items
            document.querySelectorAll('.settings-menu-item').forEach(item => {
                item.classList.remove('active');
            });

            // Show selected section
            document.getElementById(sectionName + '-section').classList.add('active');

            // Add active class to clicked menu item
            event.currentTarget.classList.add('active');
        }

        // Form validation for password change
        document.querySelector('form[action=""][method="POST"]').addEventListener('submit', function(e) {
            const action = this.querySelector('input[name="action"]').value;
            
            if (action === 'change_password') {
                const newPassword = this.querySelector('input[name="new_password"]').value;
                const confirmPassword = this.querySelector('input[name="confirm_password"]').value;

                if (newPassword !== confirmPassword) {
                    e.preventDefault();
                    alert('Passwords do not match!');
                    return false;
                }

                if (newPassword.length < 6) {
                    e.preventDefault();
                    alert('Password must be at least 6 characters long!');
                    return false;
                }
            }
        });

        // Auto-hide success/error messages
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s ease';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>