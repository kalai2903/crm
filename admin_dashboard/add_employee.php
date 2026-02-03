<?php
// add_employee.php - Add New Employee Form (Light Mode)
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

$success = false;
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        
        // Insert into users table
        $stmt = $pdo->prepare("INSERT INTO users (username, email_id, role, status) VALUES (?, ?, ?, ?)");
        $stmt->execute([
            $_POST['username'],
            $_POST['email_id'],
            $_POST['role'],
            $_POST['status']
        ]);
        $user_id = $pdo->lastInsertId();
        
        // Insert into user_personal_info table
        $stmt = $pdo->prepare("INSERT INTO user_personal_info (
            user_id, full_name, phone_no, alternate_phone, dob, gender, blood_group,
            marital_status, aadhaar_no, pancard_no, nationality, present_address,
            permanent_address, city, state, country, pincode, emergency_contact_name, emergency_contact_no
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $user_id,
            $_POST['full_name'],
            $_POST['phone_no'],
            $_POST['alternate_phone'],
            $_POST['dob'],
            $_POST['gender'],
            $_POST['blood_group'],
            $_POST['marital_status'],
            $_POST['aadhaar_no'],
            $_POST['pancard_no'],
            $_POST['nationality'],
            $_POST['present_address'],
            $_POST['permanent_address'],
            $_POST['city'],
            $_POST['state'],
            $_POST['country'],
            $_POST['pincode'],
            $_POST['emergency_contact_name'],
            $_POST['emergency_contact_no']
        ]);
        
        // Insert into user_education table
        if (!empty($_POST['qualification'])) {
            $stmt = $pdo->prepare("INSERT INTO user_education (
                user_id, qualification, degree, specialization, institution_name,
                university, year_of_passing, percentage
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $user_id,
                $_POST['qualification'],
                $_POST['degree'],
                $_POST['specialization'],
                $_POST['institution_name'],
                $_POST['university'],
                $_POST['year_of_passing'],
                $_POST['percentage']
            ]);
        }
        
        // Insert into user_salary_details table
        $stmt = $pdo->prepare("INSERT INTO user_salary_details (
            user_id, employee_id, department, designation, salary_type, basic_salary,
            hra, allowances, deductions, gross_salary, net_salary, payment_mode,
            pf_number, uan_number, esic_number, tax_slab, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $user_id,
            $_POST['employee_id'],
            $_POST['department'],
            $_POST['designation'],
            $_POST['salary_type'],
            $_POST['basic_salary'],
            $_POST['hra'],
            $_POST['allowances'],
            $_POST['deductions'],
            $_POST['gross_salary'],
            $_POST['net_salary'],
            $_POST['payment_mode'],
            $_POST['pf_number'],
            $_POST['uan_number'],
            $_POST['esic_number'],
            $_POST['tax_slab'],
            $_POST['salary_status']
        ]);
        
        // Insert into user_bank_details table
        if (!empty($_POST['account_number'])) {
            $stmt = $pdo->prepare("INSERT INTO user_bank_details (
                user_id, account_holder_name, bank_name, branch_name, account_number,
                ifsc_code, bank_address, bank_pincode, account_type, verification_status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $user_id,
                $_POST['account_holder_name'],
                $_POST['bank_name'],
                $_POST['branch_name'],
                $_POST['account_number'],
                $_POST['ifsc_code'],
                $_POST['bank_address'],
                $_POST['bank_pincode'],
                $_POST['account_type'],
                $_POST['verification_status']
            ]);
        }
        
        $pdo->commit();
        $success = true;
        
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
    <title>Add New Employee - HR System</title>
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

        /* Form Container */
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

        .form-grid-2 {
            grid-template-columns: repeat(2, 1fr);
        }

        .form-grid-full {
            grid-template-columns: 1fr;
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

        .form-group label .required {
            color: #ef4444;
            margin-left: 3px;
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

        .form-control option {
            background: #ffffff;
            color: #1e293b;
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

        /* Responsive */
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

            .form-grid,
            .form-grid-2 {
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
                <h1>Add New Employee</h1>
                <p>Fill in the employee information below</p>
            </div>
            <div>
                <a href="employees.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Back to List
                </a>
            </div>
        </div>

        <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <span>Employee added successfully! <a href="employees.php" style="color: #065f46; text-decoration: underline; font-weight: 600;">View all employees</a></span>
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
        <?php endif; ?>

        <!-- Form -->
        <form method="POST" action="" enctype="multipart/form-data">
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
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Email <span class="required">*</span></label>
                            <input type="email" name="email_id" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Role <span class="required">*</span></label>
                            <select name="role" class="form-control" required>
                                <option value="">Select Role</option>
                                <option value="admin">Admin</option>
                                <option value="operator">Operator</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Status <span class="required">*</span></label>
                            <select name="status" class="form-control" required>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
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
                            <input type="text" name="full_name" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Phone Number <span class="required">*</span></label>
                            <input type="tel" name="phone_no" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Alternate Phone</label>
                            <input type="tel" name="alternate_phone" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Date of Birth</label>
                            <input type="date" name="dob" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Gender</label>
                            <select name="gender" class="form-control">
                                <option value="">Select Gender</option>
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Blood Group</label>
                            <input type="text" name="blood_group" class="form-control" placeholder="e.g., O+">
                        </div>
                        <div class="form-group">
                            <label>Marital Status</label>
                            <select name="marital_status" class="form-control">
                                <option value="">Select Status</option>
                                <option value="single">Single</option>
                                <option value="married">Married</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Aadhaar Number</label>
                            <input type="text" name="aadhaar_no" class="form-control" maxlength="12">
                        </div>
                        <div class="form-group">
                            <label>PAN Card Number</label>
                            <input type="text" name="pancard_no" class="form-control" maxlength="10">
                        </div>
                        <div class="form-group">
                            <label>Nationality</label>
                            <input type="text" name="nationality" class="form-control" value="Indian">
                        </div>
                        <div class="form-group">
                            <label>City</label>
                            <input type="text" name="city" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>State</label>
                            <input type="text" name="state" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Country</label>
                            <input type="text" name="country" class="form-control" value="India">
                        </div>
                        <div class="form-group">
                            <label>Pincode</label>
                            <input type="text" name="pincode" class="form-control" maxlength="6">
                        </div>
                        <div class="form-group">
                            <label>Emergency Contact Name</label>
                            <input type="text" name="emergency_contact_name" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Emergency Contact Number</label>
                            <input type="tel" name="emergency_contact_no" class="form-control">
                        </div>
                        <div class="form-group full-width">
                            <label>Present Address</label>
                            <textarea name="present_address" class="form-control"></textarea>
                        </div>
                        <div class="form-group full-width">
                            <label>Permanent Address</label>
                            <textarea name="permanent_address" class="form-control"></textarea>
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
                            <input type="text" name="qualification" class="form-control" placeholder="e.g., Bachelor">
                        </div>
                        <div class="form-group">
                            <label>Degree</label>
                            <input type="text" name="degree" class="form-control" placeholder="e.g., B.Tech">
                        </div>
                        <div class="form-group">
                            <label>Specialization</label>
                            <input type="text" name="specialization" class="form-control" placeholder="e.g., Computer Science">
                        </div>
                        <div class="form-group">
                            <label>Institution Name</label>
                            <input type="text" name="institution_name" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>University</label>
                            <input type="text" name="university" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Year of Passing</label>
                            <input type="text" name="year_of_passing" class="form-control" placeholder="e.g., 2020">
                        </div>
                        <div class="form-group">
                            <label>Percentage/CGPA</label>
                            <input type="text" name="percentage" class="form-control" placeholder="e.g., 85% or 8.5">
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
                            <input type="text" name="employee_id" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Department <span class="required">*</span></label>
                            <input type="text" name="department" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Designation <span class="required">*</span></label>
                            <input type="text" name="designation" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Salary Type</label>
                            <select name="salary_type" class="form-control">
                                <option value="monthly">Monthly</option>
                                <option value="hourly">Hourly</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Basic Salary <span class="required">*</span></label>
                            <input type="number" step="0.01" name="basic_salary" class="form-control" id="basic_salary" required>
                        </div>
                        <div class="form-group">
                            <label>HRA</label>
                            <input type="number" step="0.01" name="hra" class="form-control" id="hra" value="0">
                        </div>
                        <div class="form-group">
                            <label>Allowances</label>
                            <input type="number" step="0.01" name="allowances" class="form-control" id="allowances" value="0">
                        </div>
                        <div class="form-group">
                            <label>Deductions</label>
                            <input type="number" step="0.01" name="deductions" class="form-control" id="deductions" value="0">
                        </div>
                        <div class="form-group">
                            <label>Gross Salary</label>
                            <input type="number" step="0.01" name="gross_salary" class="form-control" id="gross_salary" readonly>
                        </div>
                        <div class="form-group">
                            <label>Net Salary <span class="required">*</span></label>
                            <input type="number" step="0.01" name="net_salary" class="form-control" id="net_salary" readonly required>
                        </div>
                        <div class="form-group">
                            <label>Payment Mode</label>
                            <select name="payment_mode" class="form-control">
                                <option value="bank">Bank</option>
                                <option value="cash">Cash</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Tax Slab</label>
                            <input type="text" name="tax_slab" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>PF Number</label>
                            <input type="text" name="pf_number" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>UAN Number</label>
                            <input type="text" name="uan_number" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>ESIC Number</label>
                            <input type="text" name="esic_number" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Salary Status</label>
                            <select name="salary_status" class="form-control">
                                <option value="active">Active</option>
                                <option value="hold">Hold</option>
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
                            <input type="text" name="account_holder_name" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Bank Name</label>
                            <input type="text" name="bank_name" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Branch Name</label>
                            <input type="text" name="branch_name" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Account Number</label>
                            <input type="text" name="account_number" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>IFSC Code</label>
                            <input type="text" name="ifsc_code" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Account Type</label>
                            <select name="account_type" class="form-control">
                                <option value="">Select Type</option>
                                <option value="savings">Savings</option>
                                <option value="current">Current</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Bank Pincode</label>
                            <input type="text" name="bank_pincode" class="form-control" maxlength="6">
                        </div>
                        <div class="form-group">
                            <label>Verification Status</label>
                            <select name="verification_status" class="form-control">
                                <option value="pending">Pending</option>
                                <option value="verified">Verified</option>
                            </select>
                        </div>
                        <div class="form-group full-width">
                            <label>Bank Address</label>
                            <textarea name="bank_address" class="form-control"></textarea>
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
                        <i class="fas fa-check"></i>
                        Save Employee
                    </button>
                </div>
            </div>
        </form>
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
    </script>
</body>
</html>