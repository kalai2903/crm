<?php
$host = 'localhost';
$dbname = 'crm_dashboard';
$username = 'root';
$password = 'Admin@123';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

$success = false;
$error = '';
$employee = null;

// Get employee ID from URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: employees.php');
    exit;
}

$user_id = intval($_GET['id']);

// Fetch employee data
try {
    $stmt = $pdo->prepare("
    SELECT 
        u.id, u.username, u.email_id, u.role, u.status,
        upi.full_name, upi.phone_no, upi.alternate_phone, upi.dob, upi.gender,
        upi.blood_group, upi.marital_status, upi.aadhaar_no, upi.pancard_no,
        upi.nationality, upi.present_address, upi.permanent_address, upi.city,
        upi.state, upi.country, upi.pincode, upi.emergency_contact_name, upi.emergency_contact_no,
        ue.qualification, ue.degree, ue.specialization, ue.institution_name,
        ue.university, ue.year_of_passing, ue.percentage,
        usd.employee_id, usd.department, usd.designation, usd.salary_type,
        usd.basic_salary, usd.hra, usd.allowances, usd.deductions,
        usd.gross_salary, usd.net_salary, usd.payment_mode, usd.pf_number,
        usd.uan_number, usd.esic_number, usd.tax_slab, usd.status as salary_status,
        ubd.account_holder_name, ubd.bank_name, ubd.branch_name, ubd.account_number,
        ubd.ifsc_code, ubd.bank_address, ubd.bank_pincode, ubd.account_type, ubd.verification_status,
        uwe.company_name, uwe.designation as work_designation, uwe.years_of_experience,
        uwe.employment_type, uwe.previous_work_location, uwe.start_date,
        uwe.end_date, uwe.skills, uwe.job_description
    FROM users u
    LEFT JOIN user_personal_info upi ON u.id = upi.user_id
    LEFT JOIN user_education ue ON u.id = ue.user_id
    LEFT JOIN user_salary_details usd ON u.id = usd.user_id
    LEFT JOIN user_bank_details ubd ON u.id = ubd.user_id
    LEFT JOIN user_work_experience uwe ON u.id = uwe.user_id
    WHERE u.id = ?
");
    $stmt->execute([$user_id]);
    $employee = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$employee) {
        header('Location: employees.php');
        exit;
    }
} catch (Exception $e) {
    $error = "Error fetching employee data: " . $e->getMessage();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        // Update users table
        $stmt = $pdo->prepare("UPDATE users SET username = ?, email_id = ?, role = ?, status = ? WHERE id = ?");
        $stmt->execute([
            $_POST['username'],
            $_POST['email_id'],
            $_POST['role'],
            $_POST['status'],
            $user_id
        ]);

        // Update password only if provided
        if (!empty($_POST['password'])) {
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([
                $_POST['password'],
                $user_id
            ]);
        }

        // Check if personal info exists
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM user_personal_info WHERE user_id = ?");
        $checkStmt->execute([$user_id]);
        $personalExists = $checkStmt->fetchColumn() > 0;

        if ($personalExists) {
            // Update user_personal_info table
            $stmt = $pdo->prepare("UPDATE user_personal_info SET 
                full_name = ?, phone_no = ?, alternate_phone = ?, dob = ?, gender = ?, 
                blood_group = ?, marital_status = ?, aadhaar_no = ?, pancard_no = ?, 
                nationality = ?, present_address = ?, permanent_address = ?, city = ?, 
                state = ?, country = ?, pincode = ?, emergency_contact_name = ?, emergency_contact_no = ?
                WHERE user_id = ?");
            $stmt->execute([
                $_POST['full_name'],
                $_POST['phone_no'],
                $_POST['alternate_phone'] ?? null,
                $_POST['dob'] ?? null,
                $_POST['gender'] ?? null,
                $_POST['blood_group'] ?? null,
                $_POST['marital_status'] ?? null,
                $_POST['aadhaar_no'] ?? null,
                $_POST['pancard_no'] ?? null,
                $_POST['nationality'] ?? 'Indian',
                $_POST['present_address'] ?? null,
                $_POST['permanent_address'] ?? null,
                $_POST['city'] ?? null,
                $_POST['state'] ?? null,
                $_POST['country'] ?? 'India',
                $_POST['pincode'] ?? null,
                $_POST['emergency_contact_name'] ?? null,
                $_POST['emergency_contact_no'] ?? null,
                $user_id
            ]);
        } else {
            // Insert user_personal_info
            $stmt = $pdo->prepare("INSERT INTO user_personal_info (
                user_id, full_name, phone_no, alternate_phone, dob, gender, 
                blood_group, marital_status, aadhaar_no, pancard_no, 
                nationality, present_address, permanent_address, city, 
                state, country, pincode, emergency_contact_name, emergency_contact_no
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $user_id,
                $_POST['full_name'],
                $_POST['phone_no'],
                $_POST['alternate_phone'] ?? null,
                $_POST['dob'] ?? null,
                $_POST['gender'] ?? null,
                $_POST['blood_group'] ?? null,
                $_POST['marital_status'] ?? null,
                $_POST['aadhaar_no'] ?? null,
                $_POST['pancard_no'] ?? null,
                $_POST['nationality'] ?? 'Indian',
                $_POST['present_address'] ?? null,
                $_POST['permanent_address'] ?? null,
                $_POST['city'] ?? null,
                $_POST['state'] ?? null,
                $_POST['country'] ?? 'India',
                $_POST['pincode'] ?? null,
                $_POST['emergency_contact_name'] ?? null,
                $_POST['emergency_contact_no'] ?? null
            ]);
        }

        // Update user_education table
        if (!empty($_POST['qualification'])) {
            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM user_education WHERE user_id = ?");
            $checkStmt->execute([$user_id]);
            $eduExists = $checkStmt->fetchColumn() > 0;

            if ($eduExists) {
                $stmt = $pdo->prepare("UPDATE user_education SET 
                    qualification = ?, degree = ?, specialization = ?, institution_name = ?,
                    university = ?, year_of_passing = ?, percentage = ?
                    WHERE user_id = ?");
                $stmt->execute([
                    $_POST['qualification'] ?? null,
                    $_POST['degree'] ?? null,
                    $_POST['specialization'] ?? null,
                    $_POST['institution_name'] ?? null,
                    $_POST['university'] ?? null,
                    $_POST['year_of_passing'] ?? null,
                    $_POST['percentage'] ?? null,
                    $user_id
                ]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO user_education (
                    user_id, qualification, degree, specialization, institution_name,
                    university, year_of_passing, percentage
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $user_id,
                    $_POST['qualification'] ?? null,
                    $_POST['degree'] ?? null,
                    $_POST['specialization'] ?? null,
                    $_POST['institution_name'] ?? null,
                    $_POST['university'] ?? null,
                    $_POST['year_of_passing'] ?? null,
                    $_POST['percentage'] ?? null
                ]);
            }
        }

        // Check if salary details exist
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM user_salary_details WHERE user_id = ?");
        $checkStmt->execute([$user_id]);
        $salaryExists = $checkStmt->fetchColumn() > 0;

        if ($salaryExists) {
            // Update user_salary_details table
            $stmt = $pdo->prepare("UPDATE user_salary_details SET 
                employee_id = ?, department = ?, designation = ?, salary_type = ?, 
                basic_salary = ?, hra = ?, allowances = ?, deductions = ?, 
                gross_salary = ?, net_salary = ?, payment_mode = ?, pf_number = ?,
                uan_number = ?, esic_number = ?, tax_slab = ?, status = ?
                WHERE user_id = ?");
            $stmt->execute([
                $_POST['employee_id'],
                $_POST['department'],
                $_POST['designation'],
                $_POST['salary_type'] ?? 'monthly',
                $_POST['basic_salary'] ?? 0,
                $_POST['hra'] ?? 0,
                $_POST['allowances'] ?? 0,
                $_POST['deductions'] ?? 0,
                $_POST['gross_salary'] ?? 0,
                $_POST['net_salary'] ?? 0,
                $_POST['payment_mode'] ?? 'bank',
                $_POST['pf_number'] ?? null,
                $_POST['uan_number'] ?? null,
                $_POST['esic_number'] ?? null,
                $_POST['tax_slab'] ?? null,
                $_POST['salary_status'] ?? 'active',
                $user_id
            ]);
        } else {
            // Insert user_salary_details
            $stmt = $pdo->prepare("INSERT INTO user_salary_details (
                user_id, employee_id, department, designation, salary_type, 
                basic_salary, hra, allowances, deductions, gross_salary, 
                net_salary, payment_mode, pf_number, uan_number, esic_number, 
                tax_slab, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $user_id,
                $_POST['employee_id'],
                $_POST['department'],
                $_POST['designation'],
                $_POST['salary_type'] ?? 'monthly',
                $_POST['basic_salary'] ?? 0,
                $_POST['hra'] ?? 0,
                $_POST['allowances'] ?? 0,
                $_POST['deductions'] ?? 0,
                $_POST['gross_salary'] ?? 0,
                $_POST['net_salary'] ?? 0,
                $_POST['payment_mode'] ?? 'bank',
                $_POST['pf_number'] ?? null,
                $_POST['uan_number'] ?? null,
                $_POST['esic_number'] ?? null,
                $_POST['tax_slab'] ?? null,
                $_POST['salary_status'] ?? 'active'
            ]);
        }

        // Update user_bank_details table
        if (!empty($_POST['account_number'])) {
            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM user_bank_details WHERE user_id = ?");
            $checkStmt->execute([$user_id]);
            $bankExists = $checkStmt->fetchColumn() > 0;

            if ($bankExists) {
                $stmt = $pdo->prepare("UPDATE user_bank_details SET 
                    account_holder_name = ?, bank_name = ?, branch_name = ?, 
                    account_number = ?, ifsc_code = ?, bank_address = ?, 
                    bank_pincode = ?, account_type = ?, verification_status = ?
                    WHERE user_id = ?");
                $stmt->execute([
                    $_POST['account_holder_name'] ?? null,
                    $_POST['bank_name'] ?? null,
                    $_POST['branch_name'] ?? null,
                    $_POST['account_number'],
                    $_POST['ifsc_code'] ?? null,
                    $_POST['bank_address'] ?? null,
                    $_POST['bank_pincode'] ?? null,
                    $_POST['account_type'] ?? null,
                    $_POST['verification_status'] ?? 'pending',
                    $user_id
                ]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO user_bank_details (
                    user_id, account_holder_name, bank_name, branch_name, account_number,
                    ifsc_code, bank_address, bank_pincode, account_type, verification_status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $user_id,
                    $_POST['account_holder_name'] ?? null,
                    $_POST['bank_name'] ?? null,
                    $_POST['branch_name'] ?? null,
                    $_POST['account_number'],
                    $_POST['ifsc_code'] ?? null,
                    $_POST['bank_address'] ?? null,
                    $_POST['bank_pincode'] ?? null,
                    $_POST['account_type'] ?? null,
                    $_POST['verification_status'] ?? 'pending'
                ]);
            }
        }

        // Update user_work_experience table
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM user_work_experience WHERE user_id = ?");
        $checkStmt->execute([$user_id]);
        $workExists = $checkStmt->fetchColumn() > 0;

        if ($workExists) {
            $stmt = $pdo->prepare("UPDATE user_work_experience SET 
                company_name = ?, designation = ?, years_of_experience = ?, 
                employment_type = ?, previous_work_location = ?, start_date = ?,
                end_date = ?, skills = ?, job_description = ?
                WHERE user_id = ?");
            $stmt->execute([
                $_POST['company_name'] ?? null,
                $_POST['work_designation'] ?? null,
                $_POST['years_of_experience'] ?? 0,
                $_POST['employment_type'],
                $_POST['previous_work_location'] ?? null,
                $_POST['start_date'] ?? null,
                $_POST['end_date'] ?? null,
                $_POST['skills'] ?? null,
                $_POST['job_description'] ?? null,
                $user_id
            ]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO user_work_experience (
                user_id, company_name, designation, years_of_experience, employment_type, 
                previous_work_location, start_date, end_date, skills, job_description
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $user_id,
                $_POST['company_name'] ?? null,
                $_POST['work_designation'] ?? null,
                $_POST['years_of_experience'] ?? 0,
                $_POST['employment_type'],
                $_POST['previous_work_location'] ?? null,
                $_POST['start_date'] ?? null,
                $_POST['end_date'] ?? null,
                $_POST['skills'] ?? null,
                $_POST['job_description'] ?? null
            ]);
        }

        $pdo->commit();
        $success = true;

        // Refresh employee data
        $stmt = $pdo->prepare("
    SELECT 
        u.id, u.username, u.email_id, u.role, u.status,
        upi.full_name, upi.phone_no, upi.alternate_phone, upi.dob, upi.gender,
        upi.blood_group, upi.marital_status, upi.aadhaar_no, upi.pancard_no,
        upi.nationality, upi.present_address, upi.permanent_address, upi.city,
        upi.state, upi.country, upi.pincode, upi.emergency_contact_name, upi.emergency_contact_no,
        ue.qualification, ue.degree, ue.specialization, ue.institution_name,
        ue.university, ue.year_of_passing, ue.percentage,
        usd.employee_id, usd.department, usd.designation, usd.salary_type,
        usd.basic_salary, usd.hra, usd.allowances, usd.deductions,
        usd.gross_salary, usd.net_salary, usd.payment_mode, usd.pf_number,
        usd.uan_number, usd.esic_number, usd.tax_slab, usd.status as salary_status,
        ubd.account_holder_name, ubd.bank_name, ubd.branch_name, ubd.account_number,
        ubd.ifsc_code, ubd.bank_address, ubd.bank_pincode, ubd.account_type, ubd.verification_status,
        uwe.company_name, uwe.designation as work_designation, uwe.years_of_experience,
        uwe.employment_type, uwe.previous_work_location, uwe.start_date,
        uwe.end_date, uwe.skills, uwe.job_description
    FROM users u
    LEFT JOIN user_personal_info upi ON u.id = upi.user_id
    LEFT JOIN user_education ue ON u.id = ue.user_id
    LEFT JOIN user_salary_details usd ON u.id = usd.user_id
    LEFT JOIN user_bank_details ubd ON u.id = ubd.user_id
    LEFT JOIN user_work_experience uwe ON u.id = uwe.user_id
    WHERE u.id = ?
");
        $stmt->execute([$user_id]);
        $employee = $stmt->fetch(PDO::FETCH_ASSOC);

    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Employee - HR System</title>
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
            overflow-y: auto;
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

        .btn-secondary {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
        }

        .btn-secondary:hover {
            background: #e2e8f0;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }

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

        .form-container {
            background: #ffffff;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .form-section {
            margin-bottom: 40px;
        }

        .form-section:last-child {
            margin-bottom: 0;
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
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            margin-bottom: 8px;
            font-weight: 500;
            color: #475569;
            font-size: 14px;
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
            font-family: 'Inter', sans-serif;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 30px;
            padding-top: 30px;
            border-top: 2px solid #f1f5f9;
        }

        @media (max-width: 1024px) {
            .form-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main-content {
                margin-left: 0;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }
        }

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

    <main class="main-content">
        <div class="top-bar">
            <div class="page-title">
                <h1>Edit Employee</h1>
                <p>Update employee information below</p>
            </div>
            <div>
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Back to List
                </a>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span>Employee updated successfully!</span>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($employee): ?>
        <form method="POST" action="">
            <div class="form-container">
                <!-- Basic Information -->
                <div class="form-section">
                    <div class="section-header">
                        <div class="section-icon">
                            <i class="fas fa-user"></i>
                        </div>
                        <h2>Basic Information</h2>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Username <span class="required">*</span></label>
                            <input type="text" name="username" class="form-control"
                                value="<?php echo htmlspecialchars($employee['username'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Password (leave blank to keep current)</label>
                            <input type="password" name="password" class="form-control" placeholder="Leave blank to keep current">
                        </div>
                        <div class="form-group">
                            <label>Email <span class="required">*</span></label>
                            <input type="email" name="email_id" class="form-control"
                                value="<?php echo htmlspecialchars($employee['email_id'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Role <span class="required">*</span></label>
                            <select name="role" class="form-control" required>
                                <option value="">Select Role</option>
                                <option value="admin" <?php echo ($employee['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                <option value="operator" <?php echo ($employee['role'] ?? '') === 'operator' ? 'selected' : ''; ?>>Operator</option>
                                <option value="tl" <?php echo ($employee['role'] ?? '') === 'tl' ? 'selected' : ''; ?>>TL</option>
                                <option value="ceo" <?php echo ($employee['role'] ?? '') === 'ceo' ? 'selected' : ''; ?>>CEO</option>
                                <option value="hr" <?php echo ($employee['role'] ?? '') === 'hr' ? 'selected' : ''; ?>>HR</option>
                                <option value="manager" <?php echo ($employee['role'] ?? '') === 'manager' ? 'selected' : ''; ?>>Manager</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Status <span class="required">*</span></label>
                            <select name="status" class="form-control" required>
                                <option value="active" <?php echo ($employee['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo ($employee['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Personal Information -->
                <div class="form-section">
                    <div class="section-header">
                        <div class="section-icon">
                            <i class="fas fa-id-card"></i>
                        </div>
                        <h2>Personal Information</h2>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Full Name <span class="required">*</span></label>
                            <input type="text" name="full_name" class="form-control"
                                value="<?php echo htmlspecialchars($employee['full_name'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Phone Number <span class="required">*</span></label>
                            <input type="tel" name="phone_no" class="form-control"
                                value="<?php echo htmlspecialchars($employee['phone_no'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Alternate Phone</label>
                            <input type="tel" name="alternate_phone" class="form-control"
                                value="<?php echo htmlspecialchars($employee['alternate_phone'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Date of Birth</label>
                            <input type="date" name="dob" class="form-control"
                                value="<?php echo htmlspecialchars($employee['dob'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Gender</label>
                            <select name="gender" class="form-control">
                                <option value="">Select Gender</option>
                                <option value="male" <?php echo ($employee['gender'] ?? '') === 'male' ? 'selected' : ''; ?>>Male</option>
                                <option value="female" <?php echo ($employee['gender'] ?? '') === 'female' ? 'selected' : ''; ?>>Female</option>
                                <option value="other" <?php echo ($employee['gender'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Blood Group</label>
                            <input type="text" name="blood_group" class="form-control"
                                value="<?php echo htmlspecialchars($employee['blood_group'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Marital Status</label>
                            <select name="marital_status" class="form-control">
                                <option value="">Select Status</option>
                                <option value="single" <?php echo ($employee['marital_status'] ?? '') === 'single' ? 'selected' : ''; ?>>Single</option>
                                <option value="married" <?php echo ($employee['marital_status'] ?? '') === 'married' ? 'selected' : ''; ?>>Married</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Aadhaar Number</label>
                            <input type="text" name="aadhaar_no" class="form-control" maxlength="12"
                                value="<?php echo htmlspecialchars($employee['aadhaar_no'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>PAN Card Number</label>
                            <input type="text" name="pancard_no" class="form-control" maxlength="10"
                                value="<?php echo htmlspecialchars($employee['pancard_no'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Nationality</label>
                            <input type="text" name="nationality" class="form-control"
                                value="<?php echo htmlspecialchars($employee['nationality'] ?? 'Indian'); ?>">
                        </div>
                        <div class="form-group">
                            <label>City</label>
                            <input type="text" name="city" class="form-control"
                                value="<?php echo htmlspecialchars($employee['city'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>State</label>
                            <input type="text" name="state" class="form-control"
                                value="<?php echo htmlspecialchars($employee['state'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Country</label>
                            <input type="text" name="country" class="form-control"
                                value="<?php echo htmlspecialchars($employee['country'] ?? 'India'); ?>">
                        </div>
                        <div class="form-group">
                            <label>Pincode</label>
                            <input type="text" name="pincode" class="form-control" maxlength="6"
                            value="<?php echo htmlspecialchars($employee['pincode'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Emergency Contact Name</label>
                            <input type="text" name="emergency_contact_name" class="form-control"
                                value="<?php echo htmlspecialchars($employee['emergency_contact_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Emergency Contact Number</label>
                            <input type="tel" name="emergency_contact_no" class="form-control"
                                value="<?php echo htmlspecialchars($employee['emergency_contact_no'] ?? ''); ?>">
                        </div>
                        <div class="form-group full-width">
                            <label>Present Address</label>
                            <textarea name="present_address"
                                class="form-control"><?php echo htmlspecialchars($employee['present_address'] ?? ''); ?></textarea>
                        </div>
                        <div class="form-group full-width">
                            <label>Permanent Address</label>
                            <textarea name="permanent_address"
                                class="form-control"><?php echo htmlspecialchars($employee['permanent_address'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Education Information -->
                <div class="form-section">
                    <div class="section-header">
                        <div class="section-icon">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <h2>Education Information</h2>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Qualification</label>
                            <input type="text" name="qualification" class="form-control"
                                value="<?php echo htmlspecialchars($employee['qualification'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Degree</label>
                            <input type="text" name="degree" class="form-control"
                                value="<?php echo htmlspecialchars($employee['degree'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Specialization</label>
                            <input type="text" name="specialization" class="form-control"
                                value="<?php echo htmlspecialchars($employee['specialization'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Institution Name</label>
                            <input type="text" name="institution_name" class="form-control"
                                value="<?php echo htmlspecialchars($employee['institution_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>University</label>
                            <input type="text" name="university" class="form-control"
                                value="<?php echo htmlspecialchars($employee['university'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Year of Passing</label>
                            <input type="text" name="year_of_passing" class="form-control"
                                value="<?php echo htmlspecialchars($employee['year_of_passing'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Percentage/CGPA</label>
                            <input type="text" name="percentage" class="form-control"
                                value="<?php echo htmlspecialchars($employee['percentage'] ?? ''); ?>">
                        </div>
                    </div>
                </div>

                <!-- Salary Details -->
                <div class="form-section">
                    <div class="section-header">
                        <div class="section-icon">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <h2>Salary Details</h2>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Employee ID <span class="required">*</span></label>
                            <input type="text" name="employee_id" class="form-control"
                                value="<?php echo htmlspecialchars($employee['employee_id'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Department <span class="required">*</span></label>
                            <input type="text" name="department" class="form-control"
                                value="<?php echo htmlspecialchars($employee['department'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Designation <span class="required">*</span></label>
                            <input type="text" name="designation" class="form-control"
                                value="<?php echo htmlspecialchars($employee['designation'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Salary Type</label>
                            <select name="salary_type" class="form-control">
                                <option value="monthly" <?php echo ($employee['salary_type'] ?? 'monthly') === 'monthly' ? 'selected' : ''; ?>>Monthly</option>
                                <option value="hourly" <?php echo ($employee['salary_type'] ?? '') === 'hourly' ? 'selected' : ''; ?>>Hourly</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Basic Salary <span class="required">*</span></label>
                            <input type="number" step="0.01" name="basic_salary" class="form-control" id="basic_salary"
                                value="<?php echo htmlspecialchars($employee['basic_salary'] ?? '0'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>HRA</label>
                            <input type="number" step="0.01" name="hra" class="form-control" id="hra"
                                value="<?php echo htmlspecialchars($employee['hra'] ?? '0'); ?>">
                        </div>
                        <div class="form-group">
                            <label>Allowances</label>
                            <input type="number" step="0.01" name="allowances" class="form-control" id="allowances"
                                value="<?php echo htmlspecialchars($employee['allowances'] ?? '0'); ?>">
                        </div>
                        <div class="form-group">
                            <label>Deductions</label>
                            <input type="number" step="0.01" name="deductions" class="form-control" id="deductions"
                                value="<?php echo htmlspecialchars($employee['deductions'] ?? '0'); ?>">
                        </div>
                        <div class="form-group">
                            <label>Gross Salary</label>
                            <input type="number" step="0.01" name="gross_salary" class="form-control" id="gross_salary"
                                value="<?php echo htmlspecialchars($employee['gross_salary'] ?? '0'); ?>" readonly>
                        </div>
                        <div class="form-group">
                            <label>Net Salary <span class="required">*</span></label>
                            <input type="number" step="0.01" name="net_salary" class="form-control" id="net_salary"
                                value="<?php echo htmlspecialchars($employee['net_salary'] ?? '0'); ?>" readonly
                                required>
                        </div>
                        <div class="form-group">
                            <label>Payment Mode</label>
                            <select name="payment_mode" class="form-control">
                                <option value="bank" <?php echo ($employee['payment_mode'] ?? 'bank') === 'bank' ? 'selected' : ''; ?>>Bank</option>
                                <option value="cash" <?php echo ($employee['payment_mode'] ?? '') === 'cash' ? 'selected' : ''; ?>>Cash</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Tax Slab</label>
                            <input type="text" name="tax_slab" class="form-control"
                                value="<?php echo htmlspecialchars($employee['tax_slab'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>PF Number</label>
                            <input type="text" name="pf_number" class="form-control"
                                value="<?php echo htmlspecialchars($employee['pf_number'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>UAN Number</label>
                            <input type="text" name="uan_number" class="form-control"
                                value="<?php echo htmlspecialchars($employee['uan_number'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>ESIC Number</label>
                            <input type="text" name="esic_number" class="form-control"
                                value="<?php echo htmlspecialchars($employee['esic_number'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Salary Status</label>
                            <select name="salary_status" class="form-control">
                                <option value="active" <?php echo ($employee['salary_status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="hold" <?php echo ($employee['salary_status'] ?? '') === 'hold' ? 'selected' : ''; ?>>Hold</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Bank Details -->
                <div class="form-section">
                    <div class="section-header">
                        <div class="section-icon">
                            <i class="fas fa-university"></i>
                        </div>
                        <h2>Bank Details</h2>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Account Holder Name</label>
                            <input type="text" name="account_holder_name" class="form-control"
                                value="<?php echo htmlspecialchars($employee['account_holder_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Bank Name</label>
                            <input type="text" name="bank_name" class="form-control"
                                value="<?php echo htmlspecialchars($employee['bank_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Branch Name</label>
                            <input type="text" name="branch_name" class="form-control"
                                value="<?php echo htmlspecialchars($employee['branch_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Account Number</label>
                            <input type="text" name="account_number" class="form-control"
                                value="<?php echo htmlspecialchars($employee['account_number'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>IFSC Code</label>
                            <input type="text" name="ifsc_code" class="form-control"
                                value="<?php echo htmlspecialchars($employee['ifsc_code'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Account Type</label>
                            <select name="account_type" class="form-control">
                                <option value="">Select Type</option>
                                <option value="savings" <?php echo ($employee['account_type'] ?? '') === 'savings' ? 'selected' : ''; ?>>Savings</option>
                                <option value="current" <?php echo ($employee['account_type'] ?? '') === 'current' ? 'selected' : ''; ?>>Current</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Bank Pincode</label>
                            <input type="text" name="bank_pincode" class="form-control" maxlength="6"
                                value="<?php echo htmlspecialchars($employee['bank_pincode'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Verification Status</label>
                            <select name="verification_status" class="form-control">
                                <option value="pending" <?php echo ($employee['verification_status'] ?? 'pending') === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="verified" <?php echo ($employee['verification_status'] ?? '') === 'verified' ? 'selected' : ''; ?>>Verified</option>
                            </select>
                        </div>
                        <div class="form-group full-width">
                            <label>Bank Address</label>
                            <textarea name="bank_address"
                                class="form-control"><?php echo htmlspecialchars($employee['bank_address'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Work Experience -->
                <div class="form-section">
                    <div class="section-header">
                        <div class="section-icon">
                            <i class="fas fa-briefcase"></i>
                        </div>
                        <h2>Work Experience</h2>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Company Name</label>
                            <input type="text" name="company_name" class="form-control"
                                value="<?php echo htmlspecialchars($employee['company_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Designation</label>
                            <input type="text" name="work_designation" class="form-control"
                                value="<?php echo htmlspecialchars($employee['work_designation'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Years of Experience <span class="required">*</span></label>
                            <input type="number" name="years_of_experience" class="form-control"
                                value="<?php echo htmlspecialchars($employee['years_of_experience'] ?? '0'); ?>" min="0"
                                step="0.5" required>
                        </div>
                        <div class="form-group">
                            <label>Employment Type <span class="required">*</span></label>
                            <select name="employment_type" class="form-control" required>
                                <option value="">Select Type</option>
                                <option value="full_time" <?php echo ($employee['employment_type'] ?? '') === 'full_time' ? 'selected' : ''; ?>>Full Time</option>
                                <option value="part_time" <?php echo ($employee['employment_type'] ?? '') === 'part_time' ? 'selected' : ''; ?>>Part Time</option>
                                <option value="contract" <?php echo ($employee['employment_type'] ?? '') === 'contract' ? 'selected' : ''; ?>>Contract</option>
                                <option value="internship" <?php echo ($employee['employment_type'] ?? '') === 'internship' ? 'selected' : ''; ?>>Internship</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Previous Work Location</label>
                            <input type="text" name="previous_work_location" class="form-control"
                                value="<?php echo htmlspecialchars($employee['previous_work_location'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>Start Date</label>
                            <input type="date" name="start_date" class="form-control"
                                value="<?php echo htmlspecialchars($employee['start_date'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label>End Date</label>
                            <input type="date" name="end_date" class="form-control"
                                value="<?php echo htmlspecialchars($employee['end_date'] ?? ''); ?>">
                        </div>
                        <div class="form-group full-width">
                            <label>Skills Used</label>
                            <input type="text" name="skills" class="form-control"
                                value="<?php echo htmlspecialchars($employee['skills'] ?? ''); ?>">
                        </div>
                        <div class="form-group full-width">
                            <label>Job Description / Responsibilities</label>
                            <textarea name="job_description"
                                class="form-control"><?php echo htmlspecialchars($employee['job_description'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Form Actions -->
                <div class="form-actions">
                    <a href="employees.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i>
                        Cancel
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        Update Employee
                    </button>
                </div>
            </div>
        </form>
        <?php endif; ?>
    </main>

    <script>
        // Auto-calculate salary
        function calculateSalary() {
            const basic = parseFloat(document.getElementById('basic_salary').value) || 0;
            const hra = parseFloat(document.getElementById('hra').value) || 0;
            const allowances = parseFloat(document.getElementById('allowances').value) || 0;
            const deductions = parseFloat(document.getElementById('deductions').value) || 0;

            const gross = basic + hra + allowances;
            const net = gross - deductions;

            document.getElementById('gross_salary').value = gross.toFixed(2);
            document.getElementById('net_salary').value = net.toFixed(2);
        }

        // Add event listeners
        document.getElementById('basic_salary').addEventListener('input', calculateSalary);
        document.getElementById('hra').addEventListener('input', calculateSalary);
        document.getElementById('allowances').addEventListener('input', calculateSalary);
        document.getElementById('deductions').addEventListener('input', calculateSalary);

        // Calculate on page load
        calculateSalary();
    </script>
</body>

</html>