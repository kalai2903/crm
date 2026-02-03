<?php
// Start session for user authentication
session_start();

// For demonstration, set a default user ID if not logged in
// In production, redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1; // Default user for testing
}

$loggedInUserId = $_SESSION['user_id'];

// Database connection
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

// Handle AJAX requests for Bootstrap Table
if (isset($_GET['action'])) {
    header('Content-Type: application/json');

    switch ($_GET['action']) {
        case 'getData':
            $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;
            $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
            $search = isset($_GET['search']) ? $_GET['search'] : '';
            $sort = isset($_GET['sort']) ? $_GET['sort'] : 'category_id';
            $order = isset($_GET['order']) ? $_GET['order'] : 'DESC';

            $allowedSort = ['category_id', 'category_name', 'created_on'];

            if (!in_array($sort, $allowedSort)) {
                $sort = 'category_id';
            }

            $sql = "SELECT c.category_id, c.category_name, c.created_by, c.created_on, c.updated_by, c.updated_on, u.username AS created_by_name FROM categories c LEFT JOIN users u ON c.created_by = u.id WHERE 1=1";

            $params = [];

            if ($search) {
                $sql .= " AND (c.category_name LIKE :search)";
                $params[':search'] = "%$search%";
            }

            $countStmt = $pdo->prepare($sql);
            $countStmt->execute($params);
            $total = $countStmt->rowCount();

            $sql .= " ORDER BY c.$sort $order LIMIT :limit OFFSET :offset";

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

        case 'delete':
            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            if ($id) {
                try {
                    $checkStmt = $pdo->prepare("SELECT category_id FROM categories WHERE category_id = ?");
                    $checkStmt->execute([$id]);

                    if ($checkStmt->rowCount() > 0) {
                        $stmt = $pdo->prepare("DELETE FROM categories WHERE category_id = ?");
                        $stmt->execute([$id]);
                        echo json_encode(['success' => true, 'message' => 'Category deleted successfully']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Category not found']);
                    }
                } catch (PDOException $e) {
                    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid ID']);
            }
            exit;

        case 'bulkDelete':
            $ids = isset($_POST['ids']) ? json_decode($_POST['ids']) : [];
            if (!empty($ids)) {
                try {
                    $placeholders = str_repeat('?,', count($ids) - 1) . '?';
                    $stmt = $pdo->prepare("DELETE FROM categories WHERE category_id IN ($placeholders)");
                    $stmt->execute($ids);
                    echo json_encode(['success' => true, 'message' => count($ids) . ' categories deleted']);
                } catch (PDOException $e) {
                    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'No categories selected']);
            }
            exit;

        case 'getCategory':
            $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
            if ($id) {
                $stmt = $pdo->prepare("SELECT c.*, u.username as created_by_name FROM categories c LEFT JOIN users u ON c.created_by = u.id WHERE c.category_id = ?");
                $stmt->execute([$id]);
                $category = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($category) {
                    echo json_encode(['success' => true, 'data' => $category]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Category not found']);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid ID']);
            }
            exit;

        case 'update':
            $id = intval($_POST['category_id'] ?? 0);
            $category_name = trim($_POST['category_name'] ?? '');

            if ($id && $category_name) {
                try {
                    $stmt = $pdo->prepare("UPDATE categories SET category_name = ?, updated_by = ?, updated_on = NOW() WHERE category_id = ?");
                    $stmt->execute([$category_name, $loggedInUserId, $id]);
                    echo json_encode(['success' => true, 'message' => 'Category updated successfully']);
                } catch (PDOException $e) {
                    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Missing required fields']);
            }
            exit;

        case 'create':
            $category_name = trim($_POST['category_name'] ?? '');

            if ($category_name) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO categories (category_name, created_by, created_on) VALUES (?, ?, NOW())");
                    $stmt->execute([$category_name, $loggedInUserId]);
                    echo json_encode(['success' => true, 'message' => 'Category created successfully']);
                } catch (PDOException $e) {
                    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Category name is required']);
            }
            exit;
    }
}

// Get statistics
$statsStmt = $pdo->query("SELECT COUNT(*) as total, COUNT(DISTINCT created_by) as users FROM categories");
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Category Management - HR System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-table@1.22.0/dist/bootstrap-table.min.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-table@1.22.0/dist/bootstrap-table.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/tableexport.jquery.plugin@1.28.0/tableExport.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-table@1.22.0/dist/extensions/export/bootstrap-table-export.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f8fafc; color: #1e293b; }
        .main-content { padding: 30px; min-height: 100vh; max-width: 1400px; margin: 0 auto; }
        .back-button { display: inline-flex; align-items: center; gap: 8px; color: #667eea; text-decoration: none; font-weight: 500; margin-bottom: 20px; transition: all 0.3s ease; }
        .back-button:hover { gap: 12px; color: #764ba2; }
        .back-button i { font-size: 18px; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; background: #ffffff; padding: 25px 30px; border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .page-title h1 { font-size: 28px; font-weight: 700; color: #1e293b; margin-bottom: 5px; }
        .page-title p { color: #64748b; font-size: 14px; }
        .btn { padding: 12px 24px; border-radius: 10px; border: none; cursor: pointer; font-size: 14px; font-weight: 500; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; box-shadow: 0 4px 12px rgba(102,126,234,0.3); }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(102,126,234,0.4); color: white; }
        .btn-danger { background: #ef4444; color: white; }
        .btn-danger:hover { background: #dc2626; }
        .btn-secondary { background: #475569; color: #ffffff; border: 0px solid #e2e8f0; }
        .btn-secondary:hover { background: #475569; }
        .stats-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-mini { background: #ffffff; padding: 20px; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); display: flex; align-items: center; gap: 15px; transition: all 0.3s ease; }
        .stat-mini:hover { transform: translateY(-3px); box-shadow: 0 6px 20px rgba(0,0,0,0.1); }
        .stat-mini-icon { width: 45px; height: 45px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        .stat-mini-icon.blue { background: rgba(102,126,234,0.1); color: #667eea; }
        .stat-mini-icon.green { background: rgba(16,185,129,0.1); color: #10b981; }
        .stat-mini-icon.red { background: rgba(239,68,68,0.1); color: #ef4444; }
        .stat-mini-icon.orange { background: rgba(245,158,11,0.1); color: #f59e0b; }
        .stat-mini-content h4 { font-size: 12px; color: #64748b; font-weight: 600; margin-bottom: 5px; text-transform: uppercase; }
        .stat-mini-content p { font-size: 24px; font-weight: 700; color: #1e293b; }
        .table-container { background: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1); padding: 25px; }
        .bootstrap-table .fixed-table-toolbar { margin-bottom: 20px; }
        .bootstrap-table .search input { border: 1px solid #413e3e; border-radius: 8px; padding: 10px 15px; }
        .bootstrap-table .fixed-table-container { border: none; }
        .table { width: 100%; border-collapse: collapse !important; margin: 0; }
        .table thead th { background: #f8fafc; color: #64748b; font-weight: 700; text-transform: uppercase; font-size: 12px; letter-spacing: 0.5px; padding: 10px 12px; border: none !important; white-space: nowrap; }
        .table tbody td { padding: 10px 12px; vertical-align: middle; border-bottom: 1px solid #f1f5f9; white-space: nowrap; }
        .table tbody tr:hover { background: #f8fafc; }
        .bootstrap-table .fixed-table-container { padding: 0 !important; }
        .bootstrap-table .fixed-table-body { margin: 0 !important; }
        .bootstrap-table table { border-spacing: 0 !important; }
        .bootstrap-table .bs-checkbox, .bootstrap-table .detail { padding: 0 !important; width: 30px; }
        .action-btn { width: 32px; height: 32px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; border: none; cursor: pointer; transition: all 0.3s ease; font-size: 14px; margin: 0 3px; }
        .btn-view { background: rgba(6,182,212,0.1); color: #06b6d4; }
        .btn-view:hover { background: rgba(6,182,212,0.2); }
        .btn-edit { background: rgba(102,126,234,0.1); color: #667eea; }
        .btn-edit:hover { background: rgba(102,126,234,0.2); }
        .btn-delete { background: rgba(239,68,68,0.1); color: #ef4444; }
        .btn-delete:hover { background: rgba(239,68,68,0.2); }
        .category-cell { display: flex; align-items: center; gap: 12px; }
        .category-avatar { width: 40px; height: 40px; border-radius: 10px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; font-size: 14px; flex-shrink: 0; }
        .category-info h4 { font-size: 14px; font-weight: 600; color: #1e293b; margin: 0; }
        .category-info p { font-size: 12px; color: #64748b; margin: 0; }
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: #020202; }
        ::-webkit-scrollbar-thumb { background: #000000; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #000000; }
        @media (max-width: 1024px) { .stats-row { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 768px) { .main-content { padding: 20px; } .top-bar { flex-direction: column; align-items: flex-start; gap: 20px; } .stats-row { grid-template-columns: 1fr; } }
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
                <h1>Category Management</h1>
                <p>Manage all category records with advanced CRUD operations</p>
            </div>
            <div>
                <a href="#" class="btn btn-primary" onclick="showAddModal(); return false;">
                    <i class="fas fa-plus"></i>
                    Add New Category
                </a>
            </div>
        </div>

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
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-mini-content">
                    <h4>Contributors</h4>
                    <p><?php echo $stats['users']; ?></p>
                </div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-icon orange">
                    <i class="fas fa-file-alt"></i>
                </div>
                <div class="stat-mini-content">
                    <h4>Active</h4>
                    <p><?php echo $stats['total']; ?></p>
                </div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-icon red">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-mini-content">
                    <h4>This Month</h4>
                    <p><?php echo $stats['total']; ?></p>
                </div>
            </div>
        </div>

        <div class="table-container">
            <div id="toolbar">
                <button id="remove" class="btn btn-danger" disabled>
                    <i class="fas fa-trash"></i> Delete
                </button>
            </div>

            <table id="categoryTable" data-toolbar="#toolbar" data-search="true" data-show-refresh="true" data-show-toggle="true" data-show-export="true" data-detail-view="true" data-click-to-select="true" data-show-columns="true" data-detail-formatter="detailFormatter" data-minimum-count-columns="2" data-show-pagination-switch="true" data-pagination="true" data-id-field="category_id" data-page-list="[10, 25, 50, 100, All]" data-show-footer="false" data-side-pagination="server" data-url="?action=getData" data-response-handler="responseHandler" data-icons-prefix="bi" data-icons='{"refresh": "bi-arrow-clockwise", "toggle": "bi-list", "columns": "bi-columns", "export": "bi-download", "detailOpen": "bi-plus", "detailClose": "bi-dash"}'>
            </table>
        </div>
    </main>

    <script>
    const $table = $('#categoryTable');
    const $remove = $('#remove');
    let selections = [];

    function showAddModal() {
        const modalContent = '<div class="modal fade" id="addModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content"><div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;"><h5 class="modal-title"><i class="fas fa-plus-circle"></i> Add New Category</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><form id="addForm"><div class="modal-body"><div class="row g-3"><div class="col-md-12"><label class="form-label">Category Name <span class="text-danger">*</span></label><input type="text" class="form-control" name="category_name" required placeholder="Enter category name"></div></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create Category</button></div></form></div></div></div>';
        
        $('#addModal').remove();
        $('body').append(modalContent);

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
                error: function() {
                    alert('Error creating category');
                }
            });
        });
        $('#addModal').modal('show');
    }

    function getIdSelections() {
        return $.map($table.bootstrapTable('getSelections'), function(row) {
            return row.category_id;
        });
    }

    function responseHandler(res) {
        $.each(res.rows, function(i, row) {
            row.state = $.inArray(row.category_id, selections) !== -1;
        });
        return res;
    }

    function detailFormatter(index, row) {
        const html = [];
        html.push('<div style="padding: 20px;">');
        html.push('<h5 style="color: #667eea; margin-bottom: 15px;">Category Details</h5>');
        html.push('<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px;">');
        Object.keys(row).forEach(function(key) {
            if (key !== 'state') {
                html.push('<div><strong style="color: #64748b; text-transform: uppercase; font-size: 11px;">' + key + ':</strong><br><span style="color: #1e293b;">' + (row[key] || 'N/A') + '</span></div>');
            }
        });
        html.push('</div></div>');
        return html.join('');
    }

    function nameFormatter(value, row) {
        const initials = (row.category_name || 'UN').substring(0, 2).toUpperCase();
        return '<div class="category-cell"><div class="category-avatar">' + initials + '</div><div class="category-info"><h4>' + row.category_name + '</h4><p>ID: ' + row.category_id + '</p></div></div>';
    }

    function dateFormatter(value) {
        if (!value) return 'N/A';
        const date = new Date(value);
        return date.toLocaleDateString('en-IN') + ' ' + date.toLocaleTimeString('en-IN');
    }

    function actionFormatter(value, row) {
        return '<div style="white-space: nowrap;"><button class="action-btn btn-view" onclick="viewCategory(' + row.category_id + ')" title="View"><i class="fas fa-eye"></i></button><button class="action-btn btn-edit" onclick="editCategory(' + row.category_id + ')" title="Edit"><i class="fas fa-edit"></i></button><button class="action-btn btn-delete" onclick="deleteCategory(' + row.category_id + ')" title="Delete"><i class="fas fa-trash"></i></button></div>';
    }

    function viewCategory(id) {
        $.ajax({
            url: '?action=getCategory',
            method: 'GET',
            data: {id: id},
            success: function(response) {
                if (response.success) {
                    showViewModal(response.data);
                } else {
                    alert('Error: ' + response.message);
                }
            },
            error: function() {
                alert('Error fetching category details');
            }
        });
    }

    function showViewModal(data) {
        const modalContent = '<div class="modal fade" id="viewModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content"><div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;"><h5 class="modal-title"><i class="fas fa-eye"></i> Category Details</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="row g-3"><div class="col-md-6"><label class="form-label fw-bold text-muted">Category ID</label><p class="form-control-plaintext">' + data.category_id + '</p></div><div class="col-md-6"><label class="form-label fw-bold text-muted">Category Name</label><p class="form-control-plaintext">' + data.category_name + '</p></div><div class="col-md-6"><label class="form-label fw-bold text-muted">Created By</label><p class="form-control-plaintext">' + (data.created_by_name || 'User ID: ' + data.created_by) + '</p></div><div class="col-md-6"><label class="form-label fw-bold text-muted">Created On</label><p class="form-control-plaintext">' + (data.created_on ? new Date(data.created_on).toLocaleString() : 'N/A') + '</p></div><div class="col-md-6"><label class="form-label fw-bold text-muted">Updated By</label><p class="form-control-plaintext">' + (data.updated_by ? 'User ID: ' + data.updated_by : 'N/A') + '</p></div><div class="col-md-6"><label class="form-label fw-bold text-muted">Updated On</label><p class="form-control-plaintext">' + (data.updated_on ? new Date(data.updated_on).toLocaleString() : 'N/A') + '</p></div></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button><button type="button" class="btn btn-primary" onclick="editCategory(' + data.category_id + ')"><i class="fas fa-edit"></i> Edit</button></div></div></div></div>';
        
        $('#viewModal').remove();
        $('body').append(modalContent);
        $('#viewModal').modal('show');
    }

    function editCategory(id) {
        $('#viewModal').modal('hide');
        $.ajax({
            url: '?action=getCategory',
            method: 'GET',
            data: {id: id},
            success: function(response) {
                if (response.success) {
                    showEditModal(response.data);
                } else {
                    alert('Error: ' + response.message);
                }
            },
            error: function() {
                alert('Error fetching category details');
            }
        });
    }

    function showEditModal(data) {
        const modalContent = '<div class="modal fade" id="editModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content"><div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;"><h5 class="modal-title"><i class="fas fa-edit"></i> Edit Category</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><form id="editForm"><div class="modal-body"><input type="hidden" name="category_id" value="' + data.category_id + '"><div class="row g-3"><div class="col-md-12"><label class="form-label">Category Name <span class="text-danger">*</span></label><input type="text" class="form-control" name="category_name" value="' + data.category_name + '" required></div></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button></div></form></div></div></div>';
        
        $('#editModal').remove();
        $('body').append(modalContent);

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
                    alert('Error updating category');
                }
            });
        });

        $('#editModal').modal('show');
    }

    function deleteCategory(id) {
        if (!confirm('Are you sure you want to delete this category? This action cannot be undone.')) return;

        $.ajax({
            url: '?action=delete',
            method: 'POST',
            data: {id: id},
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    alert(response.message);
                    $table.bootstrapTable('refresh');
                } else {
                    alert('Error: ' + response.message);
                }
            },
            error: function() {
                alert('Error deleting category');
            }
        });
    }

    $(function() {
        $table.bootstrapTable({
            columns: [
                {field: 'state', checkbox: true, align: 'center', valign: 'middle'},
                {field: 'category_id', title: 'ID', sortable: true, align: 'center'},
                {field: 'category_name', title: 'Category', sortable: true, formatter: nameFormatter},
                {field: 'created_by_name', title: 'Created By', sortable: false},
                {field: 'created_on', title: 'Created On', sortable: true, formatter: dateFormatter},
                {field: 'updated_on', title: 'Updated On', sortable: true, formatter: dateFormatter},
                {field: 'operate', title: 'Actions', align: 'center', clickToSelect: false, formatter: actionFormatter}
            ]
        });

        $table.on('check.bs.table uncheck.bs.table check-all.bs.table uncheck-all.bs.table', function() {
            $remove.prop('disabled', !$table.bootstrapTable('getSelections').length);
            selections = getIdSelections();
        });

        $remove.click(function() {
            const ids = getIdSelections();
            if (!confirm('Delete ' + ids.length + ' selected category(ies)?')) return;

            $.ajax({
                url: '?action=bulkDelete',
                method: 'POST',
                data: {ids: JSON.stringify(ids)},
                success: function(response) {
                    if (response.success) {
                        alert(response.message);
                        $table.bootstrapTable('refresh');
                        $remove.prop('disabled', true);
                    }
                },
                error: function() {
                    alert('Error deleting categories');
                }
            });
        });
    });
    </script>
</body>
</html>