<?php
// Database configuration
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

// Handle AJAX requests for Table Data
if (isset($_GET['action']) && $_GET['action'] == 'getData') {
    header('Content-Type: application/json');
    
    $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
    $search = isset($_GET['search']) ? $_GET['search'] : '';
    $sort = isset($_GET['sort']) ? $_GET['sort'] : 'id';
    $order = isset($_GET['order']) ? $_GET['order'] : 'DESC';
    
    // Base Query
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
    
    // Search Logic
    if ($search) {
        $sql .= " AND (u.username LIKE :search OR u.email_id LIKE :search OR upi.full_name LIKE :search OR usd.employee_id LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    // Count Total for Pagination
    $countStmt = $pdo->prepare($sql);
    $countStmt->execute($params);
    $total = $countStmt->rowCount();
    
    // Add Sorting and Pagination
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee List | CEO View</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-table@1.22.0/dist/bootstrap-table.min.css">
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-table@1.22.0/dist/bootstrap-table.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/tableexport.jquery.plugin@1.28.0/tableExport.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-table@1.22.0/dist/extensions/export/bootstrap-table-export.min.js"></script>

    <style>
        body { background: #f8fafc; font-family: 'Inter', sans-serif; color: #1e293b; padding: 30px; }
        
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .back-btn { display: flex; align-items: center; gap: 8px; color: #64748b; text-decoration: none; font-weight: 500; margin-bottom: 20px; transition: 0.2s; }
        .back-btn:hover { color: #4f46e5; }
        
        .table-container { background: white; border-radius: 12px; padding: 25px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; }
        
        /* Table Styling */
        .bootstrap-table .fixed-table-toolbar { margin-bottom: 15px; }
        .badge { padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; text-transform: uppercase; }
        .bg-success { background: #dcfce7 !important; color: #166534 !important; }
        .bg-danger { background: #fee2e2 !important; color: #991b1b !important; }
        
        .emp-cell { display: flex; align-items: center; gap: 12px; }
        .emp-avatar { width: 35px; height: 35px; background: #4f46e5; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; }
    </style>
</head>
<body>

    <a href="dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>

    <div class="page-header">
        <div>
            <h1 style="font-size: 24px; font-weight: 700; margin:0;">Employee Master List</h1>
            <p style="color: #64748b; margin-top:5px; font-size:14px;">Live roster with details and export options.</p>
        </div>
    </div>

    <div class="table-container">
        <div id="toolbar">
            <h5 style="margin:0; font-weight:700; color:#475569;">All Records</h5>
        </div>
        
        <table
            id="employeeTable"
            data-toggle="table"
            data-toolbar="#toolbar"
            data-search="true"
            data-show-refresh="true"
            data-show-toggle="true"
            data-show-columns="true"
            data-show-export="true"
            data-pagination="true"
            data-page-list="[10, 25, 50, 100, All]"
            data-side-pagination="server"
            data-url="?action=getData"
            data-classes="table table-hover table-borderless"
            data-icons-prefix="fa"
            data-icons="icons">
            <thead>
                <tr>
                    <th data-field="full_name" data-formatter="nameFormatter" data-sortable="true">Employee Name</th>
                    <th data-field="employee_id" data-sortable="true">Employee ID</th>
                    <th data-field="department" data-sortable="true">Department</th>
                    <th data-field="designation" data-sortable="true">Role</th>
                    <th data-field="phone_no">Phone</th>
                    <th data-field="net_salary" data-formatter="salaryFormatter" data-sortable="true">Net Salary</th>
                    <th data-field="status" data-formatter="statusFormatter" data-sortable="true" data-align="center">Status</th>
                </tr>
            </thead>
        </table>
    </div>

<script>
    // Icons configuration for Bootstrap Table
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