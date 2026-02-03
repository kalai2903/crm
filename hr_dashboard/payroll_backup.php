<?php
// payroll.php - Payroll Management System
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

// Get payroll statistics
$statsQuery = $pdo->query("
    SELECT 
        COUNT(*) as total_employees,
        SUM(gross_salary) as total_gross,
        SUM(deductions) as total_deductions,
        SUM(net_salary) as total_net,
        AVG(net_salary) as avg_salary
    FROM user_salary_details usd
    INNER JOIN users u ON usd.user_id = u.id
    WHERE u.status = 'active'
");
$stats = $statsQuery->fetch(PDO::FETCH_ASSOC);

// Get payroll data - FIXED: Only show employees that exist in users table
$payrollQuery = $pdo->query("
    SELECT 
        u.id,
        upi.full_name,
        u.username,
        usd.*,
        u.status as user_status
    FROM users u
    INNER JOIN user_personal_info upi ON u.id = upi.user_id
    INNER JOIN user_salary_details usd ON u.id = usd.user_id
    WHERE u.status = 'active'
    ORDER BY upi.full_name ASC
");
$payrollData = $payrollQuery->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payroll Management - HR System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f8fafc; color: #1e293b; }
        .main-content { padding: 30px; min-height: 100vh; max-width: 1400px; margin: 0 auto; }
        .back-button { display: inline-flex; align-items: center; gap: 8px; color: #667eea; text-decoration: none; font-weight: 500; margin-bottom: 20px; transition: all 0.3s ease; }
        .back-button:hover { gap: 12px; color: #764ba2; }
        .back-button i { font-size: 19px; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; background: #ffffff; padding: 25px 30px; border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .page-title h1 { font-size: 28px; font-weight: 700; color: #1e293b; margin-bottom: 5px; }
        .page-title p { color: #64748b; font-size: 14px; }
        .btn { padding: 12px 24px; border-radius: 10px; border: none; cursor: pointer; font-size: 14px; font-weight: 500; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; box-shadow: 0 4px 12px rgba(102,126,234,0.3); }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(102,126,234,0.4); }
        .btn-secondary { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }
        .btn-secondary:hover { background: #e2e8f0; }
        .button-group { display: flex; gap: 12px; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: #ffffff; padding: 25px; border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); transition: all 0.3s ease; }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .stat-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px; }
        .stat-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 24px; }
        .stat-icon.blue { background: rgba(102,126,234,0.1); color: #667eea; }
        .stat-icon.green { background: rgba(16,185,129,0.1); color: #10b981; }
        .stat-icon.orange { background: rgba(245,158,11,0.1); color: #f59e0b; }
        .stat-icon.purple { background: rgba(139,92,246,0.1); color: #8b5cf6; }
        .stat-label { color: #64748b; font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 10px; }
        .stat-value { font-size: 32px; font-weight: 700; color: #1e293b; line-height: 1; }
        .payroll-table-container { background: #ffffff; border-radius: 16px; padding: 25px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .table-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f1f5f9; }
        .table-header h2 { font-size: 20px; font-weight: 700; color: #1e293b; }
        .search-box { position: relative; }
        .search-box input { padding: 10px 15px 10px 40px; border: 1px solid #e2e8f0; border-radius: 8px; width: 300px; font-size: 14px; transition: all 0.3s ease; }
        .search-box input:focus { outline: none; border-color: #667eea; box-shadow: 0 0 0 3px rgba(102,126,234,0.1); }
        .search-box i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #64748b; }
        .payroll-table { width: 100%; border-collapse: collapse; }
        .payroll-table thead th { background: #f8fafc; color: #64748b; font-weight: 700; text-transform: uppercase; font-size: 12px; letter-spacing: 0.5px; padding: 15px; text-align: left; border: none; cursor: pointer; user-select: none; }
        .payroll-table thead th:hover { background: #f1f5f9; }
        .payroll-table tbody td { padding: 18px 15px; border-bottom: 1px solid #f1f5f9; font-size: 14px; }
        .payroll-table tbody tr:hover { background: #f8fafc; }
        .employee-name { font-weight: 600; color: #1e293b; }
        .salary-amount { font-weight: 700; color: #10b981; }
        .deduction-amount { font-weight: 600; color: #ef4444; }
        .action-buttons { display: flex; gap: 8px; }
        .icon-btn { width: 32px; height: 32px; border-radius: 8px; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.3s ease; }
        .icon-btn.view { background: rgba(6,182,212,0.1); color: #06b6d4; }
        .icon-btn.view:hover { background: rgba(6,182,212,0.2); transform: scale(1.1); }
        .icon-btn.print { background: rgba(102,126,234,0.1); color: #667eea; }
        .icon-btn.print:hover { background: rgba(102,126,234,0.2); transform: scale(1.1); }
        @media (max-width: 1024px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } .button-group { flex-direction: column; } }
        @media (max-width: 768px) { .main-content { padding: 20px; } .top-bar { flex-direction: column; align-items: flex-start; gap: 20px; } .stats-grid { grid-template-columns: 1fr; } .search-box input { width: 100%; } .payroll-table { font-size: 12px; } .payroll-table tbody td { padding: 12px 8px; } }
    </style>
</head>
<body>
    <main class="main-content">
        <a href="dashboard.php" class="back-button">
            <i class="fas fa-arrow-left"></i>
            Back to Dashboard
        </a>

        <div class="top-bar">
            <div class="page-title">
                <h1>Payroll Management</h1>
                <p>Manage employee salaries and payroll processing</p>
            </div>
            <div class="button-group">
                <button class="btn btn-secondary" id="printBtn">
                    <i class="fas fa-print"></i>
                    Print Payroll
                </button>
                <button class="btn btn-primary" id="exportBtn">
                    <i class="fas fa-file-excel"></i>
                    Export to Excel
                </button>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon blue"><i class="fas fa-users"></i></div>
                </div>
                <div class="stat-label">Total Employees</div>
                <div class="stat-value"><?php echo number_format($stats['total_employees']); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon green"><i class="fas fa-wallet"></i></div>
                </div>
                <div class="stat-label">Total Gross Salary</div>
                <div class="stat-value">₹<?php echo number_format($stats['total_gross'], 0); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon orange"><i class="fas fa-minus-circle"></i></div>
                </div>
                <div class="stat-label">Total Deductions</div>
                <div class="stat-value">₹<?php echo number_format($stats['total_deductions'], 0); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon purple"><i class="fas fa-money-check-alt"></i></div>
                </div>
                <div class="stat-label">Net Payroll</div>
                <div class="stat-value">₹<?php echo number_format($stats['total_net'], 0); ?></div>
            </div>
        </div>

        <div class="payroll-table-container">
            <div class="table-header">
                <h2>Employee Payroll Details</h2>
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Search employees...">
                </div>
            </div>
            <table class="payroll-table">
                <thead>
                    <tr>
                        <th>Employee ID</th>
                        <th>Name</th>
                        <th>Department</th>
                        <th>Designation</th>
                        <th>Basic Salary</th>
                        <th>HRA</th>
                        <th>Allowances</th>
                        <th>Gross Salary</th>
                        <th>Deductions</th>
                        <th>Net Salary</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="payrollTableBody">
                    <?php if (count($payrollData) > 0): ?>
                        <?php foreach($payrollData as $emp): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($emp['employee_id'] ?? 'N/A'); ?></td>
                            <td class="employee-name"><?php echo htmlspecialchars($emp['full_name'] ?? $emp['username']); ?></td>
                            <td><?php echo htmlspecialchars($emp['department'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($emp['designation'] ?? 'N/A'); ?></td>
                            <td>₹<?php echo number_format($emp['basic_salary'] ?? 0, 2); ?></td>
                            <td>₹<?php echo number_format($emp['hra'] ?? 0, 2); ?></td>
                            <td>₹<?php echo number_format($emp['allowances'] ?? 0, 2); ?></td>
                            <td class="salary-amount">₹<?php echo number_format($emp['gross_salary'] ?? 0, 2); ?></td>
                            <td class="deduction-amount">₹<?php echo number_format($emp['deductions'] ?? 0, 2); ?></td>
                            <td class="salary-amount">₹<?php echo number_format($emp['net_salary'] ?? 0, 2); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <button class="icon-btn view" onclick="viewPayslip(<?php echo $emp['id']; ?>)" title="View Payslip">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="icon-btn print" onclick="printPayslip(<?php echo $emp['id']; ?>)" title="Print Payslip">
                                        <i class="fas fa-print"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="11" style="text-align: center; padding: 40px; color: #64748b;">
                                <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 15px; display: block;"></i>
                                <strong>No employees found</strong><br>
                                <small>There are no active employees with complete salary details.</small>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        setupSearch();
        setupTableSorting();
        setupExportButtons();
    });

    function setupSearch() {
        let searchTimeout;
        const searchInput = document.getElementById('searchInput');
        
        searchInput.addEventListener('keyup', function() {
            clearTimeout(searchTimeout);
            const searchTerm = this.value.toLowerCase();
            
            searchTimeout = setTimeout(function() {
                filterTable(searchTerm);
            }, 300);
        });
    }

    function filterTable(searchTerm) {
        const rows = document.querySelectorAll('#payrollTableBody tr');
        let visibleCount = 0;
        
        rows.forEach(function(row) {
            if (row.classList.contains('empty-state')) return;
            
            const text = row.textContent.toLowerCase();
            const isVisible = text.includes(searchTerm);
            row.style.display = isVisible ? '' : 'none';
            if (isVisible) visibleCount++;
        });
        
        if (visibleCount === 0) {
            showNoResults();
        } else {
            removeNoResults();
        }
    }

    function showNoResults() {
        const tbody = document.getElementById('payrollTableBody');
        if (!tbody.querySelector('.empty-state')) {
            const tr = document.createElement('tr');
            tr.className = 'empty-state';
            tr.innerHTML = '<td colspan="11" style="text-align: center; padding: 40px; color: #64748b;"><i class="fas fa-inbox" style="font-size: 24px;"></i><div>No employees found</div></td>';
            tbody.appendChild(tr);
        }
    }

    function removeNoResults() {
        const emptyState = document.querySelector('.empty-state');
        if (emptyState) {
            emptyState.remove();
        }
    }

    function setupTableSorting() {
        const headers = document.querySelectorAll('.payroll-table thead th');
        headers.forEach(function(header, index) {
            header.addEventListener('click', function() {
                sortTable(index);
            });
        });
    }

    function sortTable(columnIndex) {
        const tbody = document.getElementById('payrollTableBody');
        const rows = Array.from(tbody.querySelectorAll('tr:not(.empty-state)'));
        
        let isAscending = true;
        if (tbody.dataset.sortColumn == columnIndex) {
            isAscending = tbody.dataset.sortOrder === 'asc' ? false : true;
        }
        
        rows.sort(function(a, b) {
            const aValue = a.querySelectorAll('td')[columnIndex].textContent.trim();
            const bValue = b.querySelectorAll('td')[columnIndex].textContent.trim();
            
            const aNum = parseFloat(aValue.replace(/[^0-9.-]/g, ''));
            const bNum = parseFloat(bValue.replace(/[^0-9.-]/g, ''));
            
            if (!isNaN(aNum) && !isNaN(bNum)) {
                return isAscending ? aNum - bNum : bNum - aNum;
            }
            
            return isAscending ? 
                aValue.localeCompare(bValue) : 
                bValue.localeCompare(aValue);
        });
        
        rows.forEach(function(row) {
            tbody.appendChild(row);
        });
        
        tbody.dataset.sortColumn = columnIndex;
        tbody.dataset.sortOrder = isAscending ? 'asc' : 'desc';
    }

    function setupExportButtons() {
        document.getElementById('exportBtn').addEventListener('click', exportToExcel);
        document.getElementById('printBtn').addEventListener('click', printPayroll);
    }

    function exportToExcel() {
        const table = document.querySelector('.payroll-table');
        const rows = table.querySelectorAll('tr');
        let csvContent = 'data:text/csv;charset=utf-8,';
        
        rows.forEach(function(row) {
            const cols = row.querySelectorAll('td, th');
            const rowData = Array.from(cols)
                .slice(0, -1) // Exclude the Actions column
                .map(function(col) {
                    let text = col.textContent.trim();
                    text = text.replace(/"/g, '""');
                    return text.includes(',') ? '"' + text + '"' : text;
                })
                .join(',');
            csvContent += rowData + '\n';
        });
        
        const link = document.createElement('a');
        link.setAttribute('href', encodeURI(csvContent));
        link.setAttribute('download', 'payroll_' + new Date().toISOString().split('T')[0] + '.csv');
        link.click();
    }

    function printPayroll() {
        const printContent = document.querySelector('.payroll-table-container').innerHTML;
        
        const printWindow = window.open('', '', 'width=1200,height=800');
        printWindow.document.write('<!DOCTYPE html><html><head><title>Payroll Report</title><style>body{font-family:Arial,sans-serif;margin:20px;background:white}table{width:100%;border-collapse:collapse}th{background:#f0f0f0;padding:12px;text-align:left;border:1px solid #ddd}td{padding:10px;border:1px solid #ddd}.action-buttons{display:none}</style></head><body><h1>Payroll Report - ' + new Date().toLocaleDateString() + '</h1>' + printContent + '</body></html>');
        printWindow.document.close();
        printWindow.print();
    }

    function viewPayslip(employeeId) {
        window.location.href = 'payslip_backup.php?id=' + employeeId;
    }

    function printPayslip(employeeId) {
        window.open('payslip_backup.php?id=' + employeeId + '&print=1', '_blank');
    }
    </script>
</body>
</html>