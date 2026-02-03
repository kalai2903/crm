<?php
// converted_pages.php - Fixed version with project dropdown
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

// Get logged in user ID (modify this based on your session structure)
$logged_in_user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 1; // Default to 1 for testing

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
            
            $allowedSort = [
                'id',
                'project_id',
                'project_name',
                'number_of_pages',
                'created_on'
            ];
            
            if (!in_array($sort, $allowedSort)) {
                $sort = 'id';
            }
            
            $sql = "SELECT 
                cp.id,
                cp.project_id,
                cp.project_name,
                cp.number_of_pages,
                cp.category_id,
                cp.created_by,
                cp.created_on,
                cp.updated_by,
                cp.updated_on,
                u.username as created_by_name,
                c.category_name
            FROM converted_pages cp
            LEFT JOIN users u ON cp.created_by = u.id
            LEFT JOIN categories c ON cp.category_id = c.category_id
            WHERE 1=1";
            
            $params = [];
            
            if ($search) {
                $sql .= " AND (cp.project_name LIKE :search OR cp.id LIKE :search OR cp.project_id LIKE :search)";
                $params[':search'] = "%$search%";
            }
            
            $countStmt = $pdo->prepare($sql);
            $countStmt->execute($params);
            $total = $countStmt->rowCount();
            
            $sql .= " ORDER BY cp.$sort $order LIMIT :limit OFFSET :offset";
            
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
            
        case 'delete':
            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            if ($id) {
                try {
                    $checkStmt = $pdo->prepare("SELECT id FROM converted_pages WHERE id = ?");
                    $checkStmt->execute([$id]);
                    
                    if ($checkStmt->rowCount() > 0) {
                        $stmt = $pdo->prepare("DELETE FROM converted_pages WHERE id = ?");
                        $stmt->execute([$id]);
                        echo json_encode(['success' => true, 'message' => 'Converted page deleted successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Converted page not found']);
                    }
                } catch(PDOException $e) {
                    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid ID']);
            }
            exit;
            
        case 'bulkDelete':
            $ids = isset($_POST['ids']) ? json_decode($_POST['ids']) : [];
            if (!empty($ids)) {
                $placeholders = str_repeat('?,', count($ids) - 1) . '?';
                $stmt = $pdo->prepare("DELETE FROM converted_pages WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                echo json_encode(['success' => true, 'message' => count($ids) . ' converted pages deleted']);
            }
            exit;
            
        case 'getConvertedPage':
            $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
            if ($id) {
                $stmt = $pdo->prepare("
                    SELECT cp.*, u.username as created_by_name, c.category_name 
                    FROM converted_pages cp 
                    LEFT JOIN users u ON cp.created_by = u.id 
                    LEFT JOIN categories c ON cp.category_id = c.category_id
                    WHERE cp.id = ?
                ");
                $stmt->execute([$id]);
                $page = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($page) {
                    echo json_encode(['success' => true, 'data' => $page]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Converted page not found']);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid ID']);
            }
            exit;
            
        case 'getProjects':
            try {
                $columnsStmt = $pdo->query("SHOW COLUMNS FROM projects");
                $columns = $columnsStmt->fetchAll(PDO::FETCH_COLUMN);
                
                $projectIdCol = 'project_id';
                $projectNameCol = 'project_name';
                
                if (in_array('id', $columns)) {
                    $projectIdCol = 'id';
                } elseif (in_array('projectId', $columns)) {
                    $projectIdCol = 'projectId';
                } elseif (in_array('project_id', $columns)) {
                    $projectIdCol = 'project_id';
                }
                
                if (in_array('name', $columns)) {
                    $projectNameCol = 'name';
                } elseif (in_array('projectName', $columns)) {
                    $projectNameCol = 'projectName';
                } elseif (in_array('title', $columns)) {
                    $projectNameCol = 'title';
                } elseif (in_array('project_name', $columns)) {
                    $projectNameCol = 'project_name';
                }
                
                $sql = "SELECT $projectIdCol as project_id, $projectNameCol as project_name FROM projects ORDER BY $projectNameCol";
                $stmt = $pdo->query($sql);
                $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'success' => true, 
                    'projects' => $projects
                ]);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
            }
            exit;
            
        case 'create':
            $project_id = isset($_POST['project_id']) ? intval($_POST['project_id']) : 0;
            $number_of_pages = isset($_POST['number_of_pages']) ? intval($_POST['number_of_pages']) : 0;
            $category_id = isset($_POST['category_id']) ? intval($_POST['category_id']) : null;
            
            if ($project_id) {
                try {
                    $columnsStmt = $pdo->query("SHOW COLUMNS FROM projects");
                    $columns = $columnsStmt->fetchAll(PDO::FETCH_COLUMN);
                    
                    $projectIdCol = 'project_id';
                    $projectNameCol = 'project_name';
                    
                    if (in_array('id', $columns)) {
                        $projectIdCol = 'id';
                    } elseif (in_array('projectId', $columns)) {
                        $projectIdCol = 'projectId';
                    }
                    
                    if (in_array('name', $columns)) {
                        $projectNameCol = 'name';
                    } elseif (in_array('projectName', $columns)) {
                        $projectNameCol = 'projectName';
                    } elseif (in_array('title', $columns)) {
                        $projectNameCol = 'title';
                    }
                    
                    $projectStmt = $pdo->prepare("SELECT $projectNameCol as project_name FROM projects WHERE $projectIdCol = ?");
                    $projectStmt->execute([$project_id]);
                    $project = $projectStmt->fetch(PDO::FETCH_ASSOC);
                    
                    if (!$project) {
                        echo json_encode(['success' => false, 'message' => 'Project not found']);
                        exit;
                    }
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO converted_pages 
                        (project_id, project_name, number_of_pages, category_id, created_by, created_on) 
                        VALUES (?, ?, ?, ?, ?, NOW())
                    ");
                    $stmt->execute([
                        $project_id,
                        $project['project_name'],
                        $number_of_pages,
                        $category_id,
                        $logged_in_user_id
                    ]);
                    
                    echo json_encode(['success' => true, 'message' => 'Converted page created successfully']);
                } catch(PDOException $e) {
                    echo json_encode(['success' => false, 'message' => 'Error creating: ' . $e->getMessage()]);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Project ID is required']);
            }
            exit;
            
        case 'update':
            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            $project_id = isset($_POST['project_id']) ? intval($_POST['project_id']) : 0;
            $number_of_pages = isset($_POST['number_of_pages']) ? intval($_POST['number_of_pages']) : 0;
            $category_id = isset($_POST['category_id']) ? intval($_POST['category_id']) : null;
            
            if ($id && $project_id) {
                try {
                    $columnsStmt = $pdo->query("SHOW COLUMNS FROM projects");
                    $columns = $columnsStmt->fetchAll(PDO::FETCH_COLUMN);
                    
                    $projectIdCol = 'project_id';
                    $projectNameCol = 'project_name';
                    
                    if (in_array('id', $columns)) {
                        $projectIdCol = 'id';
                    } elseif (in_array('projectId', $columns)) {
                        $projectIdCol = 'projectId';
                    }
                    
                    if (in_array('name', $columns)) {
                        $projectNameCol = 'name';
                    } elseif (in_array('projectName', $columns)) {
                        $projectNameCol = 'projectName';
                    } elseif (in_array('title', $columns)) {
                        $projectNameCol = 'title';
                    }
                    
                    $projectStmt = $pdo->prepare("SELECT $projectNameCol as project_name FROM projects WHERE $projectIdCol = ?");
                    $projectStmt->execute([$project_id]);
                    $project = $projectStmt->fetch(PDO::FETCH_ASSOC);
                    
                    if (!$project) {
                        echo json_encode(['success' => false, 'message' => 'Project not found']);
                        exit;
                    }
                    
                    $stmt = $pdo->prepare("
                        UPDATE converted_pages 
                        SET project_id = ?,
                            project_name = ?,
                            number_of_pages = ?,
                            category_id = ?,
                            updated_by = ?,
                            updated_on = NOW()
                        WHERE id = ?
                    ");
                    $stmt->execute([
                        $project_id,
                        $project['project_name'],
                        $number_of_pages,
                        $category_id,
                        $logged_in_user_id,
                        $id
                    ]);
                    
                    echo json_encode(['success' => true, 'message' => 'Converted page updated successfully']);
                } catch(PDOException $e) {
                    echo json_encode(['success' => false, 'message' => 'Error updating: ' . $e->getMessage()]);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Missing required fields']);
            }
            exit;
            
        case 'getCategories':
            try {
                $stmt = $pdo->query("SELECT category_id, category_name FROM categories ORDER BY category_name");
                $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode(['success' => true, 'categories' => $categories]);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
            }
            exit;
    }
}

// Get statistics
$statsStmt = $pdo->query("
    SELECT 
        COUNT(*) as total,
        COUNT(DISTINCT project_name) as projects,
        SUM(number_of_pages) as total_pages,
        COUNT(DISTINCT category_id) as categories
    FROM converted_pages
");
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Converted Pages Management - HR System</title>
    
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

        /* Main Content */
        .main-content {
            padding: 30px;
            min-height: 100vh;
        }

        /* Back Link */
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #667eea;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 25px;
            transition: all 0.3s ease;
        }

        .back-link:hover {
            color: #764ba2;
            gap: 12px;
        }

        /* Top Bar */
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            background: transparent;
            padding: 0;
            border-radius: 0;
            box-shadow: none;
        }

        .page-title h1 {
            font-size: 28px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 0;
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

        .btn-secondary {
            background: #64748b;
            color: white;
        }

        .btn-secondary:hover {
            background: #475569;
        }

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

        .stat-mini-icon.red {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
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

        .table-container {
            background: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            padding: 25px;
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

        .badge.bg-info {
            background: #dbeafe !important;
            color: #1e40af !important;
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

        .btn-view {
            background: rgba(6, 182, 212, 0.1);
            color: #06b6d4;
        }

        .btn-view:hover {
            background: rgba(6, 182, 212, 0.2);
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

        .page-cell {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .page-avatar {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 14px;
            flex-shrink: 0;
        }

        .page-info h4 {
            font-size: 14px;
            font-weight: 600;
            color: #1e293b;
            margin: 0;
        }

        .page-info p {
            font-size: 12px;
            color: #64748b;
            margin: 0;
        }

        select.form-select, select.form-control {
            cursor: pointer;
        }

        @media (max-width: 768px) {
            .stats-row {
                grid-template-columns: repeat(2, 1fr);
            }

            .top-bar {
                flex-direction: column;
                align-items: flex-start;
                gap: 20px;
            }

            .top-bar .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <!-- Main Content -->
    <main class="main-content">
        <!-- Back Link -->
        <a href="dashboard.php" class="back-link">
            <i class="fas fa-arrow-left"></i>
            Back to Dashboard
        </a>

        <!-- Top Bar -->
        <div class="top-bar">
            <div class="page-title">
                <h1>Converted Pages Management</h1>
            </div>
            <div>
                <a href="#" class="btn btn-primary" onclick="showAddModal(); return false;">
                    <i class="fas fa-plus"></i>
                    Add New Page
                </a>
            </div>
        </div>

        <!-- Stats Row -->
        <div class="stats-row">
            <div class="stat-mini">
                <div class="stat-mini-icon blue">
                    <i class="fas fa-file-alt"></i>
                </div>
                <div class="stat-mini-content">
                    <h4>Total Records</h4>
                    <p><?php echo $stats['total']; ?></p>
                </div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-icon green">
                    <i class="fas fa-project-diagram"></i>
                </div>
                <div class="stat-mini-content">
                    <h4>Projects</h4>
                    <p><?php echo $stats['projects']; ?></p>
                </div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-icon orange">
                    <i class="fas fa-file-pdf"></i>
                </div>
                <div class="stat-mini-content">
                    <h4>Total Pages</h4>
                    <p><?php echo number_format($stats['total_pages']); ?></p>
                </div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-icon red">
                    <i class="fas fa-layer-group"></i>
                </div>
                <div class="stat-mini-content">
                    <h4>Categories</h4>
                    <p><?php echo $stats['categories']; ?></p>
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
                id="convertedPageTable"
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

    <script>
        const $table = $('#convertedPageTable');
        const $remove = $('#remove');
        let selections = [];

        function showAddModal() {
            const modalContent = `
                <div class="modal fade" id="addModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                                <h5 class="modal-title"><i class="fas fa-plus-circle"></i> Add New Converted Page</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <form id="addForm">
                                <div class="modal-body">
                                    <div class="row g-3">
                                        <div class="col-md-12">
                                            <label class="form-label">Project <span class="text-danger">*</span></label>
                                            <select class="form-select" name="project_id" id="add_project_id" required>
                                                <option value="">Loading projects...</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Number of Pages <span class="text-danger">*</span></label>
                                            <input type="number" class="form-control" name="number_of_pages" required placeholder="0" min="0">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Category</label>
                                            <select class="form-select" name="category_id" id="add_category_id">
                                                <option value="">Loading categories...</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Create Record
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            `;
            
            $('#addModal').remove();
            $('body').append(modalContent);
            
            loadProjects('#add_project_id');
            loadCategories('#add_category_id');
            
            $('#addForm').on('submit', function(e) {
                e.preventDefault();
                
                $.ajax({
                    url: '?action=create',
                    method: 'POST',
                    data: $(this).serialize(),
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            alert(response.message);
                            $('#addModal').modal('hide');
                            $table.bootstrapTable('refresh');
                        } else {
                            alert('Error: ' + response.message);
                        }
                    },
                    error: function(xhr, status, error) {
                        alert('Error creating record: ' + error);
                    }
                });
            });
            
            $('#addModal').modal('show');
        }

        function loadProjects(selector) {
            $.ajax({
                url: '?action=getProjects',
                method: 'GET',
                dataType: 'json',
                success: function(response) {
                    if (response.success && response.projects && response.projects.length > 0) {
                        let options = '<option value="">Select a project</option>';
                        response.projects.forEach(function(project) {
                            options += `<option value="${project.project_id}">${project.project_name} (ID: ${project.project_id})</option>`;
                        });
                        $(selector).html(options);
                    } else {
                        $(selector).html('<option value="">No projects found</option>');
                    }
                },
                error: function(xhr, status, error) {
                    $(selector).html('<option value="">Error loading projects</option>');
                }
            });
        }

        function loadCategories(selector) {
            $.ajax({
                url: '?action=getCategories',
                method: 'GET',
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        let options = '<option value="">Select a category (optional)</option>';
                        response.categories.forEach(function(category) {
                            options += `<option value="${category.category_id}">${category.category_name}</option>`;
                        });
                        $(selector).html(options);
                    } else {
                        $(selector).html('<option value="">No categories found</option>');
                    }
                },
                error: function() {
                    $(selector).html('<option value="">Error loading categories</option>');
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
            html.push('<h5 style="color: #667eea; margin-bottom: 15px;">Converted Page Details</h5>');
            html.push('<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px;">');
            
            Object.keys(row).forEach(key => {
                if (key !== 'state') {
                    html.push(`<div><strong style="color: #64748b; text-transform: uppercase; font-size: 11px;">${key}:</strong><br><span style="color: #1e293b;">${row[key] || 'N/A'}</span></div>`);
                }
            });
            
            html.push('</div></div>');
            return html.join('');
        }

        function nameFormatter(value, row) {
            const initials = (row.project_name || 'UN').substring(0, 2).toUpperCase();
            return `
                <div class="page-cell">
                    <div class="page-avatar">${initials}</div>
                    <div class="page-info">
                        <h4>${row.project_name}</h4>
                        <p>Project ID: ${row.project_id}</p>
                    </div>
                </div>
            `;
        }

        function dateFormatter(value) {
            if (!value) return 'N/A';
            const date = new Date(value);
            return date.toLocaleDateString('en-IN') + ' ' + date.toLocaleTimeString('en-IN');
        }

        function actionFormatter(value, row) {
            return `
                <div style="white-space: nowrap;">
                    <button class="action-btn btn-view" onclick="viewConvertedPage(${row.id})" title="View">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button class="action-btn btn-edit" onclick="editConvertedPage(${row.id})" title="Edit">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="action-btn btn-delete" onclick="deleteConvertedPage(${row.id})" title="Delete">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            `;
        }

        function viewConvertedPage(id) {
            $.ajax({
                url: '?action=getConvertedPage',
                method: 'GET',
                data: { id: id },
                success: function(response) {
                    if (response.success) {
                        showViewModal(response.data);
                    } else {
                        alert('Error: ' + response.message);
                    }
                },
                error: function() {
                    alert('Error fetching details');
                }
            });
        }

        function showViewModal(data) {
            const modalContent = `
                <div class="modal fade" id="viewModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                                <h5 class="modal-title"><i class="fas fa-eye"></i> Converted Page Details</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold text-muted">ID</label>
                                        <p class="form-control-plaintext">${data.id}</p>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold text-muted">Project ID</label>
                                        <p class="form-control-plaintext">${data.project_id}</p>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold text-muted">Project Name</label>
                                        <p class="form-control-plaintext">${data.project_name}</p>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold text-muted">Number of Pages</label>
                                        <p class="form-control-plaintext">${data.number_of_pages}</p>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold text-muted">Category</label>
                                        <p class="form-control-plaintext">${data.category_name || 'N/A'}</p>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold text-muted">Created By</label>
                                        <p class="form-control-plaintext">${data.created_by_name || data.created_by}</p>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold text-muted">Created On</label>
                                        <p class="form-control-plaintext">${new Date(data.created_on).toLocaleString()}</p>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold text-muted">Updated By</label>
                                        <p class="form-control-plaintext">${data.updated_by || 'N/A'}</p>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold text-muted">Updated On</label>
                                        <p class="form-control-plaintext">${data.updated_on ? new Date(data.updated_on).toLocaleString() : 'N/A'}</p>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <button type="button" class="btn btn-primary" onclick="editConvertedPage(${data.id})">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            $('#viewModal').remove();
            $('body').append(modalContent);
            $('#viewModal').modal('show');
        }

        function editConvertedPage(id) {
            $('#viewModal').modal('hide');
            
            $.ajax({
                url: '?action=getConvertedPage',
                method: 'GET',
                data: { id: id },
                success: function(response) {
                    if (response.success) {
                        showEditModal(response.data);
                    } else {
                        alert('Error: ' + response.message);
                    }
                },
                error: function() {
                    alert('Error fetching details');
                }
            });
        }

        function showEditModal(data) {
            const modalContent = `
                <div class="modal fade" id="editModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                                <h5 class="modal-title"><i class="fas fa-edit"></i> Edit Converted Page</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <form id="editForm">
                                <div class="modal-body">
                                    <input type="hidden" name="id" value="${data.id}">
                                    <div class="row g-3">
                                        <div class="col-md-12">
                                            <label class="form-label">Project <span class="text-danger">*</span></label>
                                            <select class="form-select" name="project_id" id="edit_project_id" required>
                                                <option value="">Loading projects...</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Number of Pages</label>
                                            <input type="number" class="form-control" name="number_of_pages" value="${data.number_of_pages}" min="0">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Category</label>
                                            <select class="form-select" name="category_id" id="edit_category_id">
                                                <option value="">Loading categories...</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Save Changes
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            `;
            
            $('#editModal').remove();
            $('body').append(modalContent);
            
            $.ajax({
                url: '?action=getProjects',
                method: 'GET',
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        let options = '<option value="">Select a project</option>';
                        response.projects.forEach(function(project) {
                            const selected = project.project_id == data.project_id ? 'selected' : '';
                            options += `<option value="${project.project_id}" ${selected}>${project.project_name} (ID: ${project.project_id})</option>`;
                        });
                        $('#edit_project_id').html(options);
                    }
                }
            });
            
            $.ajax({
                url: '?action=getCategories',
                method: 'GET',
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        let options = '<option value="">Select a category (optional)</option>';
                        response.categories.forEach(function(category) {
                            const selected = category.category_id == data.category_id ? 'selected' : '';
                            options += `<option value="${category.category_id}" ${selected}>${category.category_name}</option>`;
                        });
                        $('#edit_category_id').html(options);
                    }
                }
            });
            
            $('#editForm').on('submit', function(e) {
                e.preventDefault();
                
                $.ajax({
                    url: '?action=update',
                    method: 'POST',
                    data: $(this).serialize(),
                    success: function(response) {
                        if (response.success) {
                            alert(response.message);
                            $('#editModal').modal('hide');
                            $table.bootstrapTable('refresh');
                        } else {
                            alert('Error: ' + response.message);
                        }
                    },
                    error: function() {
                        alert('Error updating record');
                    }
                });
            });
            
            $('#editModal').modal('show');
        }

        function deleteConvertedPage(id) {
            if (!confirm('Are you sure you want to delete this converted page? This action cannot be undone.')) return;
            
            $.ajax({
                url: '?action=delete',
                method: 'POST',
                data: { id: id },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert(response.message);
                        $table.bootstrapTable('refresh');
                    } else {
                        alert('Error: ' + response.message);
                    }
                },
                error: function(xhr, status, error) {
                    alert('Error deleting record. Please try again.');
                }
            });
        }

        $(function() {
            $table.bootstrapTable({
                columns: [
                    {
                        field: 'state',
                        checkbox: true,
                        align: 'center',
                        valign: 'middle'
                    },
                    {
                        field: 'number_of_pages',
                        title: 'NO. OF CONVERTED PAGES',
                        sortable: true,
                        align: 'center'
                    },
                    {
                        field: 'project_name',
                        title: 'Project',
                        sortable: true,
                        formatter: nameFormatter
                    },
                    {
                        field: 'project_id',
                        title: 'Project ID',
                        sortable: true,
                        align: 'center'
                    },
                    {
                        field: 'category_name',
                        title: 'Category',
                        sortable: false
                    },
                    {
                        field: 'created_by_name',
                        title: 'Created By',
                        sortable: false
                    },
                    {
                        field: 'created_on',
                        title: 'Created On',
                        sortable: true,
                        formatter: dateFormatter
                    },
                    {
                        field: 'updated_on',
                        title: 'Updated On',
                        sortable: true,
                        formatter: dateFormatter
                    },
                    {
                        field: 'operate',
                        title: 'Actions',
                        align: 'center',
                        clickToSelect: false,
                        formatter: actionFormatter
                    }
                ]
            });

            $table.on('check.bs.table uncheck.bs.table check-all.bs.table uncheck-all.bs.table',
                function () {
                    $remove.prop('disabled', !$table.bootstrapTable('getSelections').length);
                    selections = getIdSelections();
                }
            );

            $remove.click(function () {
                const ids = getIdSelections();
                
                if (!confirm('Delete ' + ids.length + ' selected record(s)?')) return;
                
                $.ajax({
                    url: '?action=bulkDelete',
                    method: 'POST',
                    data: { ids: JSON.stringify(ids) },
                    success: function(response) {
                        if (response.success) {
                            alert(response.message);
                            $table.bootstrapTable('refresh');
                            $remove.prop('disabled', true);
                        }
                    },
                    error: function() {
                        alert('Error deleting records');
                    }
                });
            });
        });
    </script>
</body>
</html>