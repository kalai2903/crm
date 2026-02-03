<?php
// ==========================================
// 1. BACKEND LOGIC (Database & AJAX)
// ==========================================
$host = 'localhost';
$dbname = 'crm_dashboard';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database Connection failed: " . $e->getMessage());
}

// --- AJAX HANDLER FOR TABLE DATA (From employees.php) ---
if (isset($_GET['action']) && $_GET['action'] == 'getData') {
    header('Content-Type: application/json');
    
    $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
    $search = isset($_GET['search']) ? $_GET['search'] : '';
    $sort = isset($_GET['sort']) ? $_GET['sort'] : 'id';
    $order = isset($_GET['order']) ? $_GET['order'] : 'DESC';
    
    // Build query
    $sql = "SELECT 
        u.id,
        u.username,
        u.email_id,
        u.role,
        u.status,
        upi.full_name,
        upi.phone_no,
        usd.employee_id,
        usd.department,
        usd.designation,
        usd.net_salary,
        u.created_at
    FROM users u
    LEFT JOIN user_personal_info upi ON u.id = upi.user_id
    LEFT JOIN user_salary_details usd ON u.id = usd.user_id
    WHERE 1=1";
    
    $params = [];
    
    if ($search) {
        $sql .= " AND (u.username LIKE :search OR u.email_id LIKE :search OR upi.full_name LIKE :search OR usd.employee_id LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    // Get total count
    $countStmt = $pdo->prepare($sql);
    $countStmt->execute($params);
    $total = $countStmt->rowCount();
    
    // Add sorting and pagination
    $sql .= " ORDER BY u.$sort $order LIMIT :limit OFFSET :offset";
    
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['total' => $total, 'rows' => $rows]);
    exit;
}

// --- DASHBOARD METRICS CALCULATION ---

// [Employee Stats]
$stmt = $pdo->query("SELECT COUNT(*) as total, SUM(CASE WHEN status='active' THEN 1 ELSE 0 END) as active FROM users");
$emp_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// [Payroll Stats]
$stmt = $pdo->query("SELECT SUM(net_salary) as total_payroll FROM user_salary_details WHERE status = 'active'");
$payroll = $stmt->fetch(PDO::FETCH_ASSOC);

// [Attendance Stats - Today]
$stmt = $pdo->query("SELECT COUNT(DISTINCT user_id) as present, SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late FROM attendance WHERE DATE(login_time) = CURDATE()");
$attendance = $stmt->fetch(PDO::FETCH_ASSOC);

// [Production & Finance Simulation]
$stmt = $pdo->query("SELECT SUM(number_of_pages) as total_pages FROM converted_pages");
$prod = $stmt->fetch(PDO::FETCH_ASSOC);
$total_pages = $prod['total_pages'] ?? 0;
$est_revenue = $total_pages * 45; 
$est_expenses = $payroll['total_payroll'] * 1.2; 
$gross_profit = $est_revenue - $est_expenses;
$net_profit = $gross_profit * 0.85;

// [Accounts Stats]
$stmt = $pdo->query("SELECT COUNT(*) as total_projects FROM projects");
$projects = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TERAMED | CEO Dashboard</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-table@1.22.0/dist/bootstrap-table.min.css">
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-table@1.22.0/dist/bootstrap-table.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/tableexport.jquery.plugin@1.28.0/tableExport.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-table@1.22.0/dist/extensions/export/bootstrap-table-export.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root {
            --primary: #4f46e5;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --dark: #1e293b;
            --light: #f8fafc;
            --border: #e2e8f0;
        }
        
        /* Reset & Base */
        * { box-sizing: border-box; }
        body { background: var(--light); color: var(--dark); font-family: 'Inter', sans-serif; }
        a { text-decoration: none; }
        
        /* Dashboard Layout */
        .wrapper { display: flex; width: 100%; }
        
        /* Sidebar */
        .sidebar { width: 260px; background: white; border-right: 1px solid var(--border); height: 100vh; position: fixed; z-index: 1000; overflow-y: auto; }
        .logo { padding: 25px; font-size: 20px; font-weight: 800; color: var(--primary); border-bottom: 1px solid var(--border); }
        .menu-header { padding: 25px 25px 10px; font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #94a3b8; font-weight: 700; }
        .menu-item { display: flex; align-items: center; padding: 15px 25px; color: #64748b; font-weight: 500; transition: 0.2s; border-left: 3px solid transparent; }
        .menu-item:hover, .menu-item.active { background: #f1f5f9; color: var(--primary); border-left-color: var(--primary); }
        .menu-item i { width: 25px; }

        /* Main Content */
        .main { margin-left: 260px; padding: 30px; width: calc(100% - 260px); }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .page-title h1 { font-size: 24px; font-weight: 700; margin: 0; }
        
        /* Sections */
        .branch-section { margin-bottom: 50px; }
        .branch-header { display: flex; align-items: center; gap: 10px; margin-bottom: 20px; }
        .branch-line { height: 2px; flex-grow: 1; background: var(--border); }
        .branch-title { font-size: 18px; font-weight: 700; color: #475569; white-space: nowrap; }

        /* Cards */
        .dashboard-card { background: white; padding: 24px; border-radius: 12px; border: 1px solid var(--border); box-shadow: 0 1px 3px rgba(0,0,0,0.05); transition: transform 0.2s; height: 100%; }
        .dashboard-card:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(0,0,0,0.05); }
        .card-icon { width: 45px; height: 45px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 20px; margin-bottom: 15px; }
        .val { font-size: 26px; font-weight: 700; color: var(--dark); }
        .lbl { font-size: 13px; color: #64748b; font-weight: 500; text-transform: uppercase; margin-top: 5px; }
        
        /* Grids */
        .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; margin-bottom: 24px; }
        .grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 24px; }
        .grid-6 { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 20px; }

        /* Colors */
        .bg-blue { background: #e0e7ff; color: var(--primary); }
        .bg-green { background: #dcfce7; color: var(--success); }
        .bg-orange { background: #ffedd5; color: var(--warning); }
        .bg-red { background: #fee2e2; color: var(--danger); }
        .text-green { color: var(--success); }
        .text-red { color: var(--danger); }

        /* Table Styling Overrides to match Dashboard */
        .bootstrap-table .fixed-table-container { border: 1px solid var(--border); border-radius: 12px; background: white; }
        .bootstrap-table .fixed-table-toolbar { background: white; padding: 15px; border-radius: 12px 12px 0 0; border: 1px solid var(--border); border-bottom: none; margin-bottom: 0; }
        .table thead th { background: #f8fafc; color: #64748b; font-weight: 600; font-size: 12px; text-transform: uppercase; border-bottom: 1px solid var(--border); }
        .badge { padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; }
        .badge.bg-success { background: #d1fae5 !important; color: #065f46 !important; }
        .badge.bg-danger { background: #fee2e2 !important; color: #991b1b !important; }
        .badge.bg-warning { background: #fef3c7 !important; color: #92400e !important; }
        
        /* Avatar for Table */
        .emp-avatar { width: 35px; height: 35px; background: var(--primary); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; margin-right: 10px; }
        .emp-cell { display: flex; align-items: center; }

        @media (max-width: 992px) { .sidebar { display: none; } .main { margin-left: 0; width: 100%; } .grid-3, .grid-4 { grid-template-columns: 1fr 1fr; } }
    </style>
</head>
<body>

<div class="wrapper">
    <div class="sidebar">
        <div class="logo"><i class="fas fa-sitemap"></i> TERAMED CEO</div>
        
        <div class="menu-header">Structure</div>
        <a href="#informations" class="menu-item active"><i class="fas fa-info-circle"></i> Informations</a>
        <a href="#finance" class="menu-item"><i class="fas fa-chart-line"></i> Finance</a>
        <a href="#accounts" class="menu-item"><i class="fas fa-file-invoice"></i> Accounts</a>
        <a href="#reports" class="menu-item"><i class="fas fa-print"></i> Reports</a>
    </div>

    <div class="main">
        <div class="header">
            <div class="page-title">
                <h1>Executive Dashboard</h1>
                <p style="color:#64748b;">Live Overview & Employee Management</p>
            </div>
            <div>
                <button class="btn btn-outline-primary"><i class="fas fa-sync"></i> Refresh Data</button>
            </div>
        </div>

        <div id="informations" class="branch-section">
            <div class="branch-header">
                <span class="branch-title">1. INFORMATIONS (HR & Operations)</span>
                <div class="branch-line"></div>
            </div>
            
            <div class="grid-3">
                <div class="dashboard-card">
                    <div class="card-icon bg-blue"><i class="fas fa-users"></i></div>
                    <div class="val"><?php echo $emp_stats['total']; ?></div>
                    <div class="lbl">Total Employees</div>
                    <div class="text-green" style="font-size:12px; margin-top:5px;"><i class="fas fa-check"></i> <?php echo $emp_stats['active']; ?> Active</div>
                </div>
                <div class="dashboard-card">
                    <div class="card-icon bg-green"><i class="fas fa-money-bill-wave"></i></div>
                    <div class="val">₹<?php echo number_format($payroll['total_payroll']/100000, 2); ?>L</div>
                    <div class="lbl">Monthly Payroll</div>
                    <div class="text-green" style="font-size:12px; margin-top:5px;">Processed</div>
                </div>
                <div class="dashboard-card">
                    <div class="card-icon bg-orange"><i class="fas fa-clock"></i></div>
                    <div class="val"><?php echo $attendance['present'] ?? 0; ?></div>
                    <div class="lbl">Present Today</div>
                    <div class="text-red" style="font-size:12px; margin-top:5px;"><?php echo $attendance['late'] ?? 0; ?> Late</div>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-body p-0">
                    <div id="toolbar">
                        <h5 style="margin:0; color:#475569; font-weight:700;">Employee Roster</h5>
                    </div>
                    <table
                        id="employeeTable"
                        data-toolbar="#toolbar"
                        data-search="true"
                        data-show-refresh="true"
                        data-show-toggle="false"
                        data-show-columns="true"
                        data-show-export="true"
                        data-pagination="true"
                        data-page-list="[5, 10, 20]"
                        data-page-size="5"
                        data-side-pagination="server"
                        data-url="?action=getData"
                        data-classes="table table-hover table-borderless"
                        data-icons-prefix="fa"
                        data-icons="icons">
                        <thead>
                            <tr>
                                <th data-field="full_name" data-formatter="nameFormatter">Employee Name</th>
                                <th data-field="employee_id">ID</th>
                                <th data-field="department">Department</th>
                                <th data-field="designation">Role</th>
                                <th data-field="net_salary" data-formatter="salaryFormatter">Salary</th>
                                <th data-field="status" data-formatter="statusFormatter">Status</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>

        <div id="finance" class="branch-section">
            <div class="branch-header">
                <span class="branch-title">2. FINANCE</span>
                <div class="branch-line"></div>
            </div>
            <div class="grid-6">
                <div class="dashboard-card">
                    <div class="lbl">Gross Margin</div>
                    <div class="val text-green">42.5%</div>
                </div>
                <div class="dashboard-card">
                    <div class="lbl">Net Margin</div>
                    <div class="val text-green">18.2%</div>
                </div>
                <div class="dashboard-card">
                    <div class="lbl">Runway</div>
                    <div class="val text-red">14 Mo</div>
                </div>
                <div class="dashboard-card">
                    <div class="lbl">Cash Flow</div>
                    <div class="val">₹<?php echo number_format($net_profit/100000, 1); ?>L</div>
                </div>
                 <div class="dashboard-card">
                    <div class="lbl">Est. Revenue</div>
                    <div class="val">₹<?php echo number_format($est_revenue/100000, 1); ?>L</div>
                </div>
                <div class="dashboard-card">
                    <div class="lbl">CAC / LTV</div>
                    <div class="val">1 : 4</div>
                </div>
            </div>
        </div>

        <div id="accounts" class="branch-section">
            <div class="branch-header">
                <span class="branch-title">3. ACCOUNTS</span>
                <div class="branch-line"></div>
            </div>
            <div class="grid-4">
                <div class="dashboard-card">
                    <div class="card-icon bg-red"><i class="fas fa-receipt"></i></div>
                    <div class="val">₹<?php echo number_format($est_expenses/100000, 2); ?>L</div>
                    <div class="lbl">Total Expenses</div>
                </div>
                <div class="dashboard-card">
                    <div class="card-icon bg-blue"><i class="fas fa-file-invoice"></i></div>
                    <div class="val">₹<?php echo number_format($net_profit/100000, 2); ?>L</div>
                    <div class="lbl">Net P&L</div>
                </div>
                <div class="dashboard-card">
                    <div class="card-icon bg-orange"><i class="fas fa-briefcase"></i></div>
                    <div class="val"><?php echo $projects['total_projects']; ?></div>
                    <div class="lbl">Active Clients</div>
                </div>
                <div class="dashboard-card">
                    <div class="card-icon bg-green"><i class="fas fa-wallet"></i></div>
                    <div class="val"><?php echo $emp_stats['total']; ?></div>
                    <div class="lbl">Payroll Accounts</div>
                </div>
            </div>
        </div>

        <div id="reports" class="branch-section">
            <div class="branch-header">
                <span class="branch-title">4. REPORTS</span>
                <div class="branch-line"></div>
            </div>
            <div class="dashboard-card" style="display:flex; gap:15px; align-items:center;">
                 <button class="btn btn-primary"><i class="fas fa-download"></i> Monthly P&L</button>
                 <button class="btn btn-outline-secondary"><i class="fas fa-users"></i> HR Report</button>
                 <button class="btn btn-outline-secondary"><i class="fas fa-file-invoice"></i> Tax Summary</button>
            </div>
        </div>

    </div>
</div>

<script>
    // --- Table Formatters ---
    window.icons = {
        refresh: 'fa-sync',
        toggle: 'fa-list',
        columns: 'fa-columns',
        export: 'fa-download'
    };

    function nameFormatter(value, row) {
        var name = row.full_name || row.username;
        var initials = name.substring(0,2).toUpperCase();
        return `<div class="emp-cell">
                    <div class="emp-avatar">${initials}</div>
                    <div>
                        <div style="font-weight:600; color:#1e293b;">${name}</div>
                        <div style="font-size:11px; color:#64748b;">${row.email_id}</div>
                    </div>
                </div>`;
    }

    function salaryFormatter(value) {
        return value ? '₹' + parseFloat(value).toLocaleString('en-IN') : '-';
    }

    function statusFormatter(value) {
        var cls = value === 'active' ? 'bg-success' : 'bg-danger';
        return `<span class="badge ${cls}">${value}</span>`;
    }
</script>

</body>
</html>