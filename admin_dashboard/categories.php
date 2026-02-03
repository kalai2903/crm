<?php
// categories.php - Category Management Page with Bootstrap Table CRUD Operations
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

// Handle AJAX requests for Bootstrap Table
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    switch ($_GET['action']) {
        case 'getData':
            $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;
            $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
            $search = isset($_GET['search']) ? $_GET['search'] : '';
            $sort = isset($_GET['sort']) ? $_GET['sort'] : 'id';
            $order = isset($_GET['order']) ? $_GET['order'] : 'DESC';
            
            // Build query with JOIN to get project name
            $sql = "SELECT 
                c.id,
                c.category_name,
                c.project_id,
                p.project_name,
                c.created_on,
                c.created_by
            FROM categories c
            LEFT JOIN projects p ON c.project_id = p.id
            WHERE 1=1";
            
            $params = [];
            
            if ($search) {
                $sql .= " AND (c.category_name LIKE :search OR p.project_name LIKE :search OR c.created_by LIKE :search)";
                $params[':search'] = "%$search%";
            }
            
            // Get total count
            $countStmt = $pdo->prepare($sql);
            $countStmt->execute($params);
            $total = $countStmt->rowCount();
            
            // Add sorting and pagination
            $sql .= " ORDER BY $sort $order LIMIT :limit OFFSET :offset";
            
            $stmt = $pdo->prepare($sql);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'total' => $total,
                'rows' => $rows
            ]);
            exit;
            
        case 'add':
            $category_name = isset($_POST['category_name']) ? trim($_POST['category_name']) : '';
            $project_id = isset($_POST['project_id']) ? intval($_POST['project_id']) : 0;
            $created_by = isset($_POST['created_by']) ? trim($_POST['created_by']) : '';
            
            if ($category_name && $project_id && $created_by) {
                $stmt = $pdo->prepare("INSERT INTO categories (category_name, project_id, created_by, created_on) VALUES (?, ?, ?, NOW())");
                $stmt->execute([$category_name, $project_id, $created_by]);
                echo json_encode(['success' => true, 'message' => 'Category added successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'All fields are required']);
            }
            exit;
            
        case 'update':
            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            $category_name = isset($_POST['category_name']) ? trim($_POST['category_name']) : '';
            $project_id = isset($_POST['project_id']) ? intval($_POST['project_id']) : 0;
            $created_by = isset($_POST['created_by']) ? trim($_POST['created_by']) : '';
            
            if ($id && $category_name && $project_id && $created_by) {
                $stmt = $pdo->prepare("UPDATE categories SET category_name = ?, project_id = ?, created_by = ? WHERE id = ?");
                $stmt->execute([$category_name, $project_id, $created_by, $id]);
                echo json_encode(['success' => true, 'message' => 'Category updated successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid data']);
            }
            exit;
            
        case 'delete':
            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            if ($id) {
                $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
                $stmt->execute([$id]);
                echo json_encode(['success' => true, 'message' => 'Category deleted successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid ID']);
            }
            exit;
            
        case 'bulkDelete':
            $ids = isset($_POST['ids']) ? json_decode($_POST['ids']) : [];
            if (!empty($ids)) {
                $placeholders = str_repeat('?,', count($ids) - 1) . '?';
                $stmt = $pdo->prepare("DELETE FROM categories WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                echo json_encode(['success' => true, 'message' => count($ids) . ' categories deleted']);
            }
            exit;
            
        case 'getCategory':
            $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
            if ($id) {
                $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
                $stmt->execute([$id]);
                $category = $stmt->fetch(PDO::FETCH_ASSOC);
                echo json_encode($category);
            }
            exit;
            
        case 'getProjects':
            $stmt = $pdo->query("SELECT id, project_name FROM projects ORDER BY project_name");
            $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($projects);
            exit;
    }
}

// Get statistics
$statsStmt = $pdo->query("
    SELECT 
        COUNT(*) as total,
        COUNT(DISTINCT project_id) as unique_projects,
        COUNT(DISTINCT created_by) as unique_creators
    FROM categories
");
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

// Get recent categories
$recentStmt = $pdo->query("SELECT COUNT(*) as recent FROM categories WHERE created_on >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
$recentCount = $recentStmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Category Management - HR System</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Bootstrap -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Bootstrap Table -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-table@1.22.0/dist/bootstrap-table.min.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-table@1.22.0/dist/bootstrap-table.min.js"></script>
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
    <!-- TableExport -->
    <script src="https://cdn.jsdelivr.net/npm/tableexport.jquery.plugin@1.28.0/tableExport.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-table@1.22.0/dist/extensions/export/bootstrap-table-export.min.js"></script>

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

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-danger {
            background: #ef4444;
            color: white;
        }

        .btn-danger:hover {
            background: #dc2626;
        }

        /* Stats Row */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-mini {
            background: #ffffff;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            gap: 15px;
            transition: all 0.3s ease;
        }

        .stat-mini:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
        }

        .stat-mini-icon {
            width: 45px;
            height: 45px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .stat-mini-icon.blue {
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
        }

        .stat-mini-icon.green {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
        }

        .stat-mini-icon.purple {
            background: rgba(139, 92, 246, 0.1);
            color: #8b5cf6;
        }

        .stat-mini-icon.orange {
            background: rgba(245, 158, 11, 0.1);
            color: #f59e0b;
        }

        .stat-mini-content h4 {
            font-size: 12px;
            color: #64748b;
            font-weight: 600;
            margin-bottom: 5px;
            text-transform: uppercase;
        }

        .stat-mini-content p {
            font-size: 24px;
            font-weight: 700;
            color: #1e293b;
        }

        /* Table Container */
        .table-container {
            background: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            padding: 25px;
        }

        .bootstrap-table .fixed-table-toolbar .bs-bars,
        .bootstrap-table .fixed-table-toolbar .search .search-input,
        .bootstrap-table .fixed-table-toolbar .columns {
            display: inline-flex !important;
            align-items: center;
            gap: 8px;
        }

        button[name="refresh"] i,
        button[name="toggle"] i,
        .keep-open i,
        .export i {
            display: inline-block !important;
            font-size: 14px;
        }

        .bootstrap-table .fixed-table-toolbar {
            margin-bottom: 20px;
        }

        .bootstrap-table .search input {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 15px;
        }

        .bootstrap-table .fixed-table-container {
            border: none;
        }

        .table {
            border-collapse: collapse;
        }

        .table thead th {
            background: #f8fafc;
            color: #64748b;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 0.5px;
            padding: 15px;
            border: none;
        }

        .table tbody td {
            padding: 18px 15px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
        }

        .table tbody tr:hover {
            background: #f8fafc;
        }

        .badge {
            padding: 5px 12px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .badge.bg-primary {
            background: #ddd6fe !important;
            color: #5b21b6 !important;
        }

        .badge.bg-success {
            background: #d1fae5 !important;
            color: #065f46 !important;
        }

        .action-btn {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
            margin: 0 3px;
        }

        .btn-edit {
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
        }

        .btn-edit:hover {
            background: rgba(102, 126, 234, 0.2);
        }

        .btn-delete {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }

        .btn-delete:hover {
            background: rgba(239, 68, 68, 0.2);
        }

        /* Modal Styles */
        .modal-content {
            border-radius: 16px;
            border: none;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }

        .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 16px 16px 0 0;
            padding: 20px 30px;
        }

        .modal-title {
            font-weight: 600;
        }

        .btn-close {
            filter: brightness(0) invert(1);
        }

        .modal-body {
            padding: 30px;
        }

        .form-label {
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 8px;
        }

        .form-control, .form-select {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 15px;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        /* Category Cell */
        .category-cell {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .category-icon {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 16px;
        }

        .category-info h4 {
            font-size: 14px;
            font-weight: 600;
            color: #1e293b;
            margin: 0;
        }

        .category-info p {
            font-size: 12px;
            color: #64748b;
            margin: 2px 0 0 0;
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
                <a href="categories.php" class="nav-link active">
                    <i class="fas fa-briefcase"></i>
                    <span>Category</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="projects.php" class="nav-link">
                    <i class="fas fa-chart-line"></i>
                    <span>Projects</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="incoming.php" class="nav-link">
                    <i class="fas fa-inbox"></i>
                    <span>Incoming Files</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="converted.php" class="nav-link">
                    <i class="fas fa-cog"></i>
                    <span>Converted Pages</span>    
                </a>
            </li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Top Bar -->
        <div class="top-bar">
            <div class="page-title">
                <h1>Category Management</h1>
                <p>Manage all categories with advanced CRUD operations</p>
            </div>
            <div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#categoryModal" onclick="openAddModal()">
                    <i class="fas fa-plus"></i>
                    Add New Category
                </button>
            </div>
        </div>

        <!-- Stats Row -->
        <div class="stats-row">
            <div class="stat-mini">
                <div class="stat-mini-icon blue">
                    <i class="fas fa-layer-group"></i>
                </div>
                <div class="stat-mini-content">
                    <h4>Total Categories</h4>
                    <p><?php echo $stats['total']; ?></p>
                </div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-icon green">
                    <i class="fas fa-plus-circle"></i>
                </div>
                <div class="stat-mini-content">
                    <h4>Added This Week</h4>
                    <p><?php echo $recentCount['recent']; ?></p>
                </div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-icon purple">
                    <i class="fas fa-project-diagram"></i>
                </div>
                <div class="stat-mini-content">
                    <h4>Unique Projects</h4>
                    <p><?php echo $stats['unique_projects']; ?></p>
                </div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-icon orange">
                    <i class="fas fa-user-edit"></i>
                </div>
                <div class="stat-mini-content">
                    <h4>Creators</h4>
                    <p><?php echo $stats['unique_creators']; ?></p>
                </div>
            </div>
        </div>

        <!-- Table Container -->
        <div class="table-container">
            <div id="toolbar">
                <button id="remove" class="btn btn-danger" disabled>
                    <i class="fas fa-trash"></i> Delete Selected
                </button>
            </div>
            
            <table
                id="categoryTable"
                data-toolbar="#toolbar"
                data-search="true"
                data-show-refresh="true"
                data-show-toggle="true"
                data-show-columns="true"
                data-show-export="true"
                data-click-to-select="true"
                data-detail-view="true"
                data-detail-formatter="detailFormatter"
                data-minimum-count-columns="2"
                data-show-pagination-switch="true"
                data-pagination="true"
                data-id-field="id"
                data-page-list="[10, 25, 50, 100, All]"
                data-show-footer="false"
                data-side-pagination="server"
                data-url="?action=getData"
                data-response-handler="responseHandler"
                data-icons-prefix="bi"
                data-icons="{
                    refresh: 'bi-arrow-clockwise',
                    toggle: 'bi-list',
                    columns: 'bi-columns',
                    export: 'bi-download',
                    detailOpen: 'bi-plus',
                    detailClose: 'bi-dash'
                }">
            </table>
        </div>
    </main>

    <!-- Add/Edit Category Modal -->
    <div class="modal fade" id="categoryModal" tabindex="-1" aria-labelledby="categoryModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="categoryModalLabel">Add New Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="categoryForm">
                        <input type="hidden" id="id" name="id">
                        
                        <div class="mb-3">
                            <label for="category_name" class="form-label">Category Name</label>
                            <input type="text" class="form-control" id="category_name" name="category_name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="project_id" class="form-label">Project Name</label>
                            <select class="form-select" id="project_id" name="project_id" required>
                                <option value="">Select Project</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="created_by" class="form-label">Created By</label>
                            <input type="text" class="form-control" id="created_by" name="created_by" required>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Category
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        const $table = $('#categoryTable');
        const $remove = $('#remove');
        let selections = [];
        let isEditMode = false;

        // Load projects for dropdown
        function loadProjects() {
            $.ajax({
                url: '?action=getProjects',
                method: 'GET',
                success: function(projects) {
                    const $select = $('#project_id');
                    $select.find('option:not(:first)').remove();
                    
                    projects.forEach(project => {
                        $select.append(`<option value="${project.id}">${project.project_name}</option>`);
                    });
                }
            });
        }

        function getIdSelections() {
            return $.map($table.bootstrapTable('getSelections'), function (row) {
                return row.id;
            });
        }

        function responseHandler(res) {
            $.each(res.rows, function (i, row) {
                row.state = $.inArray(row.id, selections) !== -1;
            });
            return res;
        }

        function detailFormatter(index, row) {
            const html = [];
            html.push('<div style="padding: 20px;">');
            html.push('<h5 style="color: #667eea; margin-bottom: 15px;">Category Details</h5>');
            html.push('<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px;">');
            
            Object.keys(row).forEach(key => {
                if (key !== 'state') {
                    html.push(`<div><strong style="color: #64748b; text-transform: uppercase; font-size: 11px;">${key}:</strong><br><span style="color: #1e293b;">${row[key] || 'N/A'}</span></div>`);
                }
            });
            
            html.push('</div></div>');