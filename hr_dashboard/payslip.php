<?php

// payslip_backup.php - Corrected Logic

session_start();
 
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
 
$employee_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$print_mode = isset($_GET['print']) ? true : false;

$edit_mode = isset($_GET['edit']) ? true : false;
 
if ($employee_id === 0) {

    die('Invalid employee ID');

}
 
// FIX: Improved POST handler to CREATE the record if it doesn't exist yet

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_payslip'])) {

    $update_query = $pdo->prepare("

        INSERT INTO user_salary_details (user_id, basic_salary, hra, allowances, deductions, gross_salary, net_salary)

        VALUES (:user_id, :basic_salary, :hra, :allowances, :deductions, :gross_salary, :net_salary)

        ON DUPLICATE KEY UPDATE 

            basic_salary = VALUES(basic_salary),

            hra = VALUES(hra),

            allowances = VALUES(allowances),

            deductions = VALUES(deductions),

            gross_salary = VALUES(gross_salary),

            net_salary = VALUES(net_salary)

    ");

    $basic = floatval($_POST['basic_salary']);

    $hra = floatval($_POST['hra']);

    $allowances = floatval($_POST['allowances']);

    $deductions = floatval($_POST['deductions']);

    $gross = $basic + $hra + $allowances;

    $net = $gross - $deductions;

    $update_query->execute([

        ':basic_salary' => $basic,

        ':hra' => $hra,

        ':allowances' => $allowances,

        ':deductions' => $deductions,

        ':gross_salary' => $gross,

        ':net_salary' => $net,

        ':user_id' => $employee_id

    ]);

    header("Location: payslip_backup.php?id=" . $employee_id);

    exit;

}
 
$selected_month = isset($_GET['month']) ? intval($_GET['month']) : date('n');

$selected_year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
 
// FIX: Use LEFT JOIN so we find the user even if they have NO salary record yet

$emp_query = $pdo->prepare("

    SELECT 

        u.id, u.username, u.email_id, u.created_at as join_date,

        upi.full_name, upi.phone_no, upi.pancard_no,

        usd.employee_id, usd.department, usd.designation,

        usd.basic_salary, usd.hra, usd.allowances, usd.deductions,

        ubd.bank_name, ubd.account_number, ubd.ifsc_code

    FROM users u

    LEFT JOIN user_personal_info upi ON u.id = upi.user_id

    LEFT JOIN user_salary_details usd ON u.id = usd.user_id

    LEFT JOIN user_bank_details ubd ON u.id = ubd.user_id

    WHERE u.id = :id

");

$emp_query->execute([':id' => $employee_id]);

$employee = $emp_query->fetch(PDO::FETCH_ASSOC);
 
// Check if user exists in the core users table

if (!$employee) {

    die("Error: Employee with ID $employee_id does not exist in the system.");

}
 
// FIX: Remove the 'die' on empty basic_salary and provide defaults

$employee['basic_salary'] = $employee['basic_salary'] ?? 0;

$employee['hra'] = $employee['hra'] ?? 0;

$employee['allowances'] = $employee['allowances'] ?? 0;

$employee['deductions'] = $employee['deductions'] ?? 0;

$employee['employee_id'] = $employee['employee_id'] ?? 'NEW';
 
$month_name = date('F Y', mktime(0, 0, 0, $selected_month, 1, $selected_year));

?>
 
 

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payslip - <?php echo htmlspecialchars($employee['full_name']); ?> - <?php echo $month_name; ?></title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', Arial, sans-serif;
            background: #ffffff;
            color: #000;
            line-height: 1.3;
            font-size: 11px;
        }
        
        .no-print {
            text-align: center;
            padding: 15px;
            background: #f5f5f5;
            margin-bottom: 15px;
        }
        
        .btn {
            padding: 8px 16px;
            margin: 0 4px;
            border: 1px solid #000;
            background: #fff;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            color: #000;
            transition: all 0.2s ease;
        }
        
        .btn:hover {
            background: #000;
            color: #fff;
        }
        
        .payslip-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 0;
        }
        
        .payslip-border {
            border: 2px double #000;
            padding: 18px;
            position: relative;
        }
        
        /* Header */
        .payslip-header {
            display: flex;
            align-items: start;
            justify-content: space-between;
            gap: -15px;
            margin-bottom: 12px;
        }
        
        .company-logo {
            width: 80px;
            height: auto;
        }
        
        .company-info {
            flex: 1;
            text-align: center;margin-left: ;
            padding: 0 10px;
        }
        
        .company-info h1 {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .company-address {
            font-size: 9px;
            line-height: 1.3;
        }
        
        .payslip-title {
            text-align: center;
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 6px;
            text-decoration: underline;
        }
        
        .pay-period {
            text-align: center;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 12px;
        }
        
        /* Employee Info */
        .employee-info {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 4px 15px;
            margin-bottom: 12px;
            padding: 8px;
            border: 1px solid #000;
            font-size: 10.5px;
        }
        
        .info-row {
            display: flex;
        }
        
        .info-label {
            font-weight: 600;
            min-width: 110px;
        }
        
        .info-value {
            font-weight: 400;
        }
        
        /* Attendance Summary */
        .attendance-summary {
            border: 1px solid #000;
            padding: 8px;
            margin-bottom: 12px;
        }
        
        .attendance-summary h3 {
            font-size: 11px;
            font-weight: 700;
            margin-bottom: 6px;
            text-align: center;
            text-decoration: underline;
        }
        
        .attendance-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 4px;
            font-size: 10px;
        }
        
        .attendance-item {
            text-align: center;
        }
        
        .attendance-item .label {
            font-weight: 600;
            margin-bottom: 2px;
        }
        
        .attendance-item .value {
            font-size: 13px;
            font-weight: 700;
        }
        
        /* Salary Tables */
        .salary-tables {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 12px;
        }
        
        .salary-table table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.5px;
        }
        
        .salary-table th {
            background: #000;
            color: #fff;
            padding: 6px 8px;
            text-align: left;
            font-weight: 700;
        }
        
        .salary-table td {
            padding: 5px 8px;
            border-bottom: 1px solid #ccc;
        }
        
        .salary-table tr:last-child td {
            border-bottom: none;
        }
        
        .amount-col {
            text-align: right;
            font-weight: 600;
        }
        
        .total-row {
            background: #f0f0f0;
            font-weight: 700;
        }
        
        .grand-total-row {
            background: #000;
            color: #fff;
        }
        
        .grand-total-row td {
            color: #fff;
            font-weight: 700;
        }
        
        /* Net Salary Box */
        .net-salary-box {
            border: 2px double #000;
            padding: 12px;
            text-align: center;
            margin-bottom: 12px;
        }
        
        .net-salary-label {
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 4px;
        }
        
        .net-salary-amount {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 4px;
        }
        
        .net-salary-words {
            font-size: 10px;
            font-style: italic;
        }
        
        /* Bank Details */
        .bank-details {
            border: 1px solid #000;
            padding: 8px;
            margin-bottom: 15px;
            font-size: 10.5px;
        }
        
        .bank-details h3 {
            font-size: 11px;
            font-weight: 700;
            margin-bottom: 6px;
            text-decoration: underline;
        }
        
        .bank-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4px;
        }
        
        /* Signatures */
        .signatures {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-top: 15px;
            margin-bottom: 10px;
        }
        
        .signature-box {
            text-align: center;
            font-size: 10.5px;
        }
        
        .signature-line {
            border-top: 1px solid #000;
            margin: 25px 0 5px;
        }
        
        /* Footer */
        .footer {
            text-align: center;
            font-size: 9px;
            font-style: italic;
            padding-top: 8px;
            border-top: 1px solid #000;
        }
        
        .payslip-id {
            font-size: 8px;
            color: #666;
            margin-top: 2px;
        }

        /* Edit Form */
        .edit-form {
            background: #f9f9f9;
            border: 1px solid #000;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .edit-form h2 {
            font-size: 16px;
            margin-bottom: 12px;
        }
        
        .form-group {
            margin-bottom: 12px;
        }
        
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 4px;
            font-size: 12px;
        }
        
        .form-group input {
            width: 100%;
            padding: 6px;
            border: 1px solid #000;
            font-size: 12px;
        }
        
        /* PRINT-SPECIFIC STYLES */
        @media print {
            body {
                padding: 0;
                margin: 0;
                background: white;
                font-size: 11px;
            }
            
            .no-print {
                display: none !important;
            }
            
            .payslip-container {
                padding: 0;
                max-width: 100% !important;
            }
            
            .payslip-border {
                padding: 16px;
                box-shadow: none;
            }
            
            /* Force single page */
            @page {
                size: A4;
                margin: 8mm;
            }
            
            html, body {
                width: 210mm;
                height: 297mm;
                margin: 0;
                padding: 0;
            }
            
            .payslip-container {
                page-break-inside: avoid;
            }
            
            /* Prevent any element from causing overflow */
            * {
                page-break-inside: avoid;
                page-break-after: auto;
            }
        }
    </style>
</head>
<body>
    <?php if (!$print_mode): ?>
    <div class="no-print">
        <button onclick="window.print()" class="btn">🖨️ Print / Save as PDF</button>
        <a href="payslip.php?id=<?php echo $employee_id; ?>&edit=1" class="btn">✏️ Edit Salary</a>
        <a href="payroll.php" class="btn">← Back</a>
    </div>
    <?php endif; ?>

    <?php if ($edit_mode && !$print_mode): ?>
    <div class="payslip-container">
        <div class="edit-form">
            <h2>Edit Salary Details</h2>
            <form method="POST" action="payslip.php?id=<?php echo $employee_id; ?>">
                <div class="form-group">
                    <label>Basic Salary (₹):</label>
                    <input type="number" name="basic_salary" step="0.01" value="<?php echo $employee['basic_salary']; ?>" required>
                </div>
                <div class="form-group">
                    <label>HRA (₹):</label>
                    <input type="number" name="hra" step="0.01" value="<?php echo $employee['hra']; ?>" required>
                </div>
                <div class="form-group">
                    <label>Special Allowances (₹):</label>
                    <input type="number" name="allowances" step="0.01" value="<?php echo $employee['allowances']; ?>" required>
                </div>
                <div class="form-group">
                    <label>Other Deductions (₹):</label>
                    <input type="number" name="deductions" step="0.01" value="<?php echo $employee['deductions']; ?>" required>
                </div>
                <div class="form-actions">
                    <button type="submit" name="update_payslip" class="btn">💾 Save Changes</button>
                    <a href="payslip.php?id=<?php echo $employee_id; ?>" class="btn">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    <?php else: ?>
    <!-- PAYSLIP CONTENT -->
    <div class="payslip-container">
        <div class="payslip-border">
            <div class="payslip-header">
                <div class="company-logo">
                    <img src="logo.png" alt="Company Logo" style="width: 100%; height: auto;">
                </div>
                <div class="company-info">
                    <h1>TeraMed</h1>
                    <div class="company-address">
                        No.11, Maduvankari, Alandur<br>
                        Chennai - 600016, Tamil Nadu, India<br>
                        Email: info@teramed.in | Phone: +91-XXXXXXXXXX
                    </div>
                </div>
            </div>
            
            <div class="payslip-title">SALARY SLIP</div>
            <div class="pay-period">Pay Period: <?php echo $month_name; ?></div>
            
            <div class="employee-info">
                <div class="info-row"><span class="info-label">Employee ID:</span><span class="info-value"><?php echo htmlspecialchars($employee['employee_id'] ?? 'N/A'); ?></span></div>
                <div class="info-row"><span class="info-label">Employee Name:</span><span class="info-value"><?php echo htmlspecialchars($employee['full_name'] ?? $employee['username']); ?></span></div>
                <div class="info-row"><span class="info-label">Department:</span><span class="info-value"><?php echo htmlspecialchars($employee['department'] ?? 'N/A'); ?></span></div>
                <div class="info-row"><span class="info-label">Designation:</span><span class="info-value"><?php echo htmlspecialchars($employee['designation'] ?? 'N/A'); ?></span></div>
                <div class="info-row"><span class="info-label">Date of Joining:</span><span class="info-value"><?php echo date('d-M-Y', strtotime($employee['join_date'])); ?></span></div>
                <div class="info-row"><span class="info-label">PAN Number:</span><span class="info-value"><?php echo htmlspecialchars($employee['pancard_no'] ?? 'N/A'); ?></span></div>
                <div class="info-row"><span class="info-label">UAN Number:</span><span class="info-value"><?php echo htmlspecialchars($employee['uan_number'] ?? 'N/A'); ?></span></div>
                <div class="info-row"><span class="info-label">PF Number:</span><span class="info-value"><?php echo htmlspecialchars($employee['pf_number'] ?? 'N/A'); ?></span></div>
            </div>
            
            <div class="attendance-summary">
                <h3>Attendance Summary</h3>
                <div class="attendance-grid">
                    <div class="attendance-item"><div class="label">Total Days</div><div class="value"><?php echo $working_days_per_month; ?></div></div>
                    <div class="attendance-item"><div class="label">Present</div><div class="value"><?php echo $present_days; ?></div></div>
                    <div class="attendance-item"><div class="label">Absent</div><div class="value"><?php echo $absent_days; ?></div></div>
                    <div class="attendance-item"><div class="label">Late Days</div><div class="value"><?php echo $late_days; ?></div></div>
                    <div class="attendance-item"><div class="label">LOP Days</div><div class="value"><?php echo number_format($lop_days, 1); ?></div></div>
                </div>
            </div>
            
            <div class="salary-tables">
                <div class="salary-table">
                    <table>
                        <thead><tr><th colspan="2">EARNINGS</th></tr></thead>
                        <tbody>
                            <tr><td>Basic Salary</td><td class="amount-col">₹<?php echo number_format($basic_pay_payable, 2); ?></td></tr>
                            <tr><td>House Rent Allowance (HRA)</td><td class="amount-col">₹<?php echo number_format($hra_payable, 2); ?></td></tr>
                            <tr><td>Special Allowance</td><td class="amount-col">₹<?php echo number_format($allowances_payable, 2); ?></td></tr>
                            <?php if ($overtime_pay > 0): ?>
                            <tr><td>Overtime Pay (<?php echo number_format($total_overtime_hours, 2); ?> hrs)</td><td class="amount-col">₹<?php echo number_format($overtime_pay, 2); ?></td></tr>
                            <?php endif; ?>
                            <tr class="grand-total-row"><td>GROSS EARNINGS</td><td class="amount-col">₹<?php echo number_format($total_earnings, 2); ?></td></tr>
                        </tbody>
                    </table>
                </div>
                
                <div class="salary-table">
                    <table>
                        <thead><tr><th colspan="2">DEDUCTIONS</th></tr></thead>
                        <tbody>
                            <tr><td>Provident Fund (PF)</td><td class="amount-col">₹<?php echo number_format($pf_deduction, 2); ?></td></tr>
                            <tr><td>Professional Tax (PT)</td><td class="amount-col">₹<?php echo number_format($professional_tax, 2); ?></td></tr>
                            <?php if ($tds_monthly > 0): ?>
                            <tr><td>Tax Deducted at Source (TDS)</td><td class="amount-col">₹<?php echo number_format($tds_monthly, 2); ?></td></tr>
                            <?php endif; ?>
                            <?php if ($late_penalty > 0): ?>
                            <tr><td>Late Penalty (<?php echo $late_days; ?> days)</td><td class="amount-col">₹<?php echo number_format($late_penalty, 2); ?></td></tr>
                            <?php endif; ?>
                            <?php if ($lop_deduction > 0): ?>
                            <tr><td>Loss of Pay (<?php echo number_format($lop_days, 1); ?> days)</td><td class="amount-col">₹<?php echo number_format($lop_deduction, 2); ?></td></tr>
                            <?php endif; ?>
                            <?php if ($other_deductions > 0): ?>
                            <tr><td>Other Deductions</td><td class="amount-col">₹<?php echo number_format($other_deductions, 2); ?></td></tr>
                            <?php endif; ?>
                            <tr class="total-row"><td><strong>TOTAL DEDUCTIONS</strong></td><td class="amount-col"><strong>₹<?php echo number_format($total_deductions, 2); ?></strong></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div class="net-salary-box">
                <div class="net-salary-label">NET SALARY PAYABLE</div>
                <div class="net-salary-amount">₹<?php echo number_format($net_salary, 2); ?></div>
                <div class="net-salary-words">(<?php echo htmlspecialchars($net_salary_words); ?>)</div>
            </div>
            
            <div class="bank-details">
                <h3>BANK DETAILS FOR CREDIT</h3>
                <div class="bank-grid">
                    <div class="info-row"><span class="info-label">Bank Name:</span><span class="info-value"><?php echo htmlspecialchars($employee['bank_name'] ?? 'N/A'); ?></span></div>
                    <div class="info-row"><span class="info-label">Account Number:</span><span class="info-value"><?php echo maskAccountNumber($employee['account_number']); ?></span></div>
                    <div class="info-row"><span class="info-label">IFSC Code:</span><span class="info-value"><?php echo htmlspecialchars($employee['ifsc_code'] ?? 'N/A'); ?></span></div>
                    <div class="info-row"><span class="info-label">Branch:</span><span class="info-value"><?php echo htmlspecialchars($employee['branch_name'] ?? 'N/A'); ?></span></div>
                </div>
            </div>
            
            <div class="signatures">
                <div class="signature-box">
                    <div class="signature-line"></div>
                    <div class="signature-label">Employee Signature</div>
                </div>
                <div class="signature-box">
                    <div class="signature-line"></div>
                    <div class="signature-label">Authorized Signature</div>
                </div>
            </div>
            
            <div class="footer">
                This is a system-generated payslip and does not require a physical signature.<br>
                Generated on: <?php echo date('d-M-Y H:i'); ?>
                <div class="payslip-id">Payslip ID: PS-<?php echo $employee_id . '-' . $selected_year . str_pad($selected_month, 2, '0', STR_PAD_LEFT); ?></div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script>
        function downloadPDF() {
            alert("💡 Use 'Print → Save as PDF' for best results.");
        }
    </script>
</body>
</html>