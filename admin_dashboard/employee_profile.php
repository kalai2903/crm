<?php
// employee_profile.php - View Employee Profile (Light Mode)
// Database configuration
$host = 'localhost';
$dbname = 'employees';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

$employee_id = $_GET['id'] ?? 0;

// Fetch employee data
$stmt = $pdo->prepare("
    SELECT 
        u.*,
        upi.*,
        ue.*,
        usd.*,
        ubd.*,
        u.id as user_id,
        u.created_at as join_date
    FROM users u
    LEFT JOIN user_personal_info upi ON u.id = upi.user_id
    LEFT JOIN user_education ue ON u.id = ue.user_id
    LEFT JOIN user_salary_details usd ON u.id = usd.user_id
    LEFT JOIN user_bank_details ubd ON u.id = ubd.user_id
    WHERE u.id = ?
");
$stmt->execute([$employee_id]);
$employee = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$employee) {
    header('Location: employees.php');
    exit;
}

// Fetch work experience
$stmt = $pdo->prepare("SELECT * FROM user_work_experience WHERE user_id = ? ORDER BY start_date DESC");
$stmt->execute([$employee_id]);
$work_experience = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Profile - <?php echo htmlspecialchars($employee['full_name'] ?? $employee['username']); ?></title>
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

        /* Top Bar */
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

        .btn-secondary {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
        }

        .btn-secondary:hover {
            background: #e2e8f0;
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

        .top-actions {
            display: flex;
            gap: 10px;
        }

        /* Profile Header */
        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 40px;
            border-radius: 16px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(102, 126, 234, 0.3);
        }

        .profile-content {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            gap: 30px;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 20px;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            font-weight: 700;
            color: #667eea;
            border: 5px solid rgba(255, 255, 255, 0.3);
            flex-shrink: 0;
        }

        .profile-info {
            flex: 1;
            color: white;
        }

        .profile-info h1 {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 15px;
            color: white;
        }

        .profile-meta {
            display: flex;
            gap: 25px;
            flex-wrap: wrap;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: rgba(255, 255, 255, 0.95);
            font-size: 14px;
            font-weight: 500;
        }

        .meta-item i {
            color: rgba(255, 255, 255, 0.8);
        }

        .badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .badge.active {
            background: #d1fae5;
            color: #065f46;
        }

        .badge.inactive {
            background: #fee2e2;
            color: #991b1b;
        }

        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .info-card {
            background: #ffffff;
            padding: 25px;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .info-card.full {
            grid-column: 1 / -1;
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f5f9;
        }

        .card-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        .card-icon.blue {
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
        }

        .card-icon.green {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
        }

        .card-icon.orange {
            background: rgba(245, 158, 11, 0.1);
            color: #f59e0b;
        }

        .card-icon.purple {
            background: rgba(139, 92, 246, 0.1);
            color: #8b5cf6;
        }

        .card-header h3 {
            font-size: 18px;
            font-weight: 700;
            color: #1e293b;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .info-item {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .info-label {
            font-size: 12px;
            color: #64748b;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .info-value {
            font-size: 14px;
            color: #1e293b;
            font-weight: 500;
        }

        .info-value.empty {
            color: #94a3b8;
            font-style: italic;
        }

        /* Work Experience Timeline */
        .timeline {
            position: relative;
            padding-left: 30px;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #e2e8f0;
        }

        .timeline-item {
            position: relative;
            padding-bottom: 30px;
        }

        .timeline-item:last-child {
            padding-bottom: 0;
        }

        .timeline-item::before {
            content: '';
            position: absolute;
            left: -35px;
            top: 5px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #667eea;
            border: 3px solid #f8fafc;
        }

        .timeline-content {
            background: #f8fafc;
            padding: 15px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
        }

        .timeline-content h4 {
            font-size: 16px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 5px;
        }

        .timeline-content p {
            font-size: 13px;
            color: #64748b;
            margin-bottom: 10px;
        }

        .timeline-meta {
            display: flex;
            gap: 15px;
            font-size: 12px;
            color: #94a3b8;
        }

        .empty-timeline {
            text-align: center;
            padding: 40px 20px;
            color: #94a3b8;
        }

        .empty-timeline i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .content-grid {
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

            .profile-content {
                flex-direction: column;
                text-align: center;
            }

            .info-grid {
                grid-template-columns: 1fr;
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
            <h2>HR Analytics</h2>
            <p>Employee Management System</p>
        </div>
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="employees.php" class="nav-link active">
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
                <a href="settings.php" class="nav-link">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
            </li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Top Bar -->
        <div class="top-bar">
            <div class="page-title">
                <h1>Employee Profile</h1>
                <p>View complete employee information</p>
            </div>
            <div class="top-actions">
                <a href="employees.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Back to List
                </a>
                <a href="edit_employee.php?id=<?php echo $employee['user_id']; ?>" class="btn btn-primary">
                    <i class="fas fa-edit"></i>
                    Edit Profile
                </a>
            </div>
        </div>

        <!-- Profile Header -->
        <div class="profile-header">
            <div class="profile-content">
                <div class="profile-avatar">
                    <?php echo strtoupper(substr($employee['full_name'] ?? $employee['username'], 0, 2)); ?>
                </div>
                <div class="profile-info">
                    <h1><?php echo htmlspecialchars($employee['full_name'] ?? $employee['username']); ?></h1>
                    <div class="profile-meta">
                        <div class="meta-item">
                            <i class="fas fa-id-badge"></i>
                            <span><?php echo htmlspecialchars($employee['employee_id'] ?? 'N/A'); ?></span>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-briefcase"></i>
                            <span><?php echo htmlspecialchars($employee['designation'] ?? 'N/A'); ?></span>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-building"></i>
                            <span><?php echo htmlspecialchars($employee['department'] ?? 'N/A'); ?></span>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-envelope"></i>
                            <span><?php echo htmlspecialchars($employee['email_id']); ?></span>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-phone"></i>
                            <span><?php echo htmlspecialchars($employee['phone_no'] ?? 'N/A'); ?></span>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-calendar"></i>
                            <span>Joined <?php echo date('M d, Y', strtotime($employee['join_date'])); ?></span>
                        </div>
                        <div class="meta-item">
                            <span class="badge <?php echo $employee['status']; ?>">
                                <?php echo strtoupper($employee['status']); ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Content Grid -->
        <div class="content-grid">
            <!-- Personal Information -->
            <div class="info-card">
                <div class="card-header">
                    <div class="card-icon blue">
                        <i class="fas fa-user"></i>
                    </div>
                    <h3>Personal Information</h3>
                </div>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Date of Birth</span>
                        <span class="info-value"><?php echo $employee['dob'] ? date('M d, Y', strtotime($employee['dob'])) : '<span class="empty">Not provided</span>'; ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Gender</span>
                        <span class="info-value"><?php echo htmlspecialchars(ucfirst($employee['gender'] ?? 'Not provided')); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Blood Group</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee['blood_group'] ?? '<span class="empty">Not provided</span>'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Marital Status</span>
                        <span class="info-value"><?php echo htmlspecialchars(ucfirst($employee['marital_status'] ?? 'Not provided')); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Aadhaar Number</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee['aadhaar_no'] ?? '<span class="empty">Not provided</span>'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">PAN Number</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee['pancard_no'] ?? '<span class="empty">Not provided</span>'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Nationality</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee['nationality'] ?? 'Not provided'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">City</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee['city'] ?? 'Not provided'); ?></span>
                    </div>
                </div>
            </div>

            <!-- Salary Information -->
            <div class="info-card">
                <div class="card-header">
                    <div class="card-icon green">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <h3>Salary Information</h3>
                </div>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Basic Salary</span>
                        <span class="info-value">₹<?php echo number_format($employee['basic_salary'] ?? 0, 2); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">HRA</span>
                        <span class="info-value">₹<?php echo number_format($employee['hra'] ?? 0, 2); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Allowances</span>
                        <span class="info-value">₹<?php echo number_format($employee['allowances'] ?? 0, 2); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Deductions</span>
                        <span class="info-value">₹<?php echo number_format($employee['deductions'] ?? 0, 2); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Gross Salary</span>
                        <span class="info-value">₹<?php echo number_format($employee['gross_salary'] ?? 0, 2); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Net Salary</span>
                        <span class="info-value" style="color: #10b981; font-size: 16px; font-weight: 700;">₹<?php echo number_format($employee['net_salary'] ?? 0, 2); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Payment Mode</span>
                        <span class="info-value"><?php echo htmlspecialchars(ucfirst($employee['payment_mode'] ?? 'Not specified')); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Tax Slab</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee['tax_slab'] ?? 'Not specified'); ?></span>
                    </div>
                </div>
            </div>

            <!-- Education Information -->
            <div class="info-card">
                <div class="card-header">
                    <div class="card-icon orange">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <h3>Education</h3>
                </div>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Qualification</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee['qualification'] ?? '<span class="empty">Not provided</span>'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Degree</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee['degree'] ?? '<span class="empty">Not provided</span>'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Specialization</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee['specialization'] ?? '<span class="empty">Not provided</span>'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Institution</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee['institution_name'] ?? '<span class="empty">Not provided</span>'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">University</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee['university'] ?? '<span class="empty">Not provided</span>'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Year of Passing</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee['year_of_passing'] ?? '<span class="empty">Not provided</span>'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Percentage</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee['percentage'] ?? '<span class="empty">Not provided</span>'); ?></span>
                    </div>
                </div>
            </div>

            <!-- Bank Information -->
            <div class="info-card">
                <div class="card-header">
                    <div class="card-icon purple">
                        <i class="fas fa-university"></i>
                    </div>
                    <h3>Bank Details</h3>
                </div>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Account Holder Name</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee['account_holder_name'] ?? '<span class="empty">Not provided</span>'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Bank Name</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee['bank_name'] ?? '<span class="empty">Not provided</span>'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Branch Name</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee['branch_name'] ?? '<span class="empty">Not provided</span>'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Account Number</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee['account_number'] ?? '<span class="empty">Not provided</span>'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">IFSC Code</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee['ifsc_code'] ?? '<span class="empty">Not provided</span>'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Account Type</span>
                        <span class="info-value"><?php echo htmlspecialchars(ucfirst($employee['account_type'] ?? 'Not specified')); ?></span>
                    </div>
                </div>
            </div>

            <!-- Address Information -->
            <div class="info-card full">
                <div class="card-header">
                    <div class="card-icon blue">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <h3>Address & Contact</h3>
                </div>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Present Address</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee['present_address'] ?? '<span class="empty">Not provided</span>'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Permanent Address</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee['permanent_address'] ?? '<span class="empty">Not provided</span>'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Emergency Contact</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee['emergency_contact_name'] ?? '<span class="empty">Not provided</span>'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Emergency Phone</span>
                        <span class="info-value"><?php echo htmlspecialchars($employee['emergency_contact_no'] ?? '<span class="empty">Not provided</span>'); ?></span>
                    </div>
                </div>
            </div>

            <!-- Work Experience -->
            <div class="info-card full">
                <div class="card-header">
                    <div class="card-icon green">
                        <i class="fas fa-briefcase"></i>
                    </div>
                    <h3>Work Experience</h3>
                </div>
                <?php if (count($work_experience) > 0): ?>
                <div class="timeline">
                    <?php foreach($work_experience as $exp): ?>
                    <div class="timeline-item">
                        <div class="timeline-content">
                            <h4><?php echo htmlspecialchars($exp['designation']); ?></h4>
                            <p><?php echo htmlspecialchars($exp['company_name']); ?></p>
                            <div class="timeline-meta">
                                <span><i class="fas fa-calendar"></i> <?php echo date('M Y', strtotime($exp['start_date'])); ?> - <?php echo $exp['currently_working'] == 'yes' ? 'Present' : date('M Y', strtotime($exp['end_date'])); ?></span>
                                <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($exp['location'] ?? 'Not specified'); ?></span>
                                <span><i class="fas fa-clock"></i> <?php echo htmlspecialchars(ucfirst($exp['employment_type'])); ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="empty-timeline">
                    <i class="fas fa-briefcase"></i>
                    <p>No work experience added yet</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>
</html>