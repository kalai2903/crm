<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1; 
}

$loggedInUserId = $_SESSION['user_id'];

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

// --- AJAX Actions ---
if (isset($_GET['action'])) {
    header('Content-Type: application/json');

    switch ($_GET['action']) {
        case 'getData':
            $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;
            $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
            $search = isset($_GET['search']) ? $_GET['search'] : '';
            $sort = isset($_GET['sort']) ? $_GET['sort'] : 'id';
            $order = isset($_GET['order']) ? $_GET['order'] : 'DESC';

            $allowedSort = ['id', 'subcategory_name', 'category_id', 'created_on', 'updated_on'];
            if (!in_array($sort, $allowedSort)) { $sort = 'id'; }

            $sql = "SELECT sc.id, sc.subcategory_name, sc.category_id, c.category_name, 
                    sc.created_by, sc.created_on, sc.updated_by, sc.updated_on, u.username AS created_by_name 
                    FROM subcategories sc 
                    LEFT JOIN categories c ON sc.category_id = c.category_id
                    LEFT JOIN users u ON sc.created_by = u.id 
                    WHERE 1=1";

            $params = [];
            if ($search) {
                $sql .= " AND (sc.subcategory_name LIKE :search OR c.category_name LIKE :search)";
                $params[':search'] = "%$search%";
            }

            $countStmt = $pdo->prepare($sql);
            $countStmt->execute($params);
            $total = $countStmt->rowCount();

            $sql .= " ORDER BY sc.$sort $order LIMIT :limit OFFSET :offset";
            $stmt = $pdo->prepare($sql);
            foreach ($params as $key => $value) { $stmt->bindValue($key, $value); }
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            echo json_encode(['total' => $total, 'rows' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            exit;

        case 'getCategories':
            $stmt = $pdo->query("SELECT category_id, category_name FROM categories ORDER BY category_name ASC");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            exit;

        case 'delete':
            $id = intval($_POST['id'] ?? 0);
            if ($id) {
                $stmt = $pdo->prepare("DELETE FROM subcategories WHERE id = ?");
                $stmt->execute([$id]);
                echo json_encode(['success' => true]);
            }
            exit;

        case 'bulkDelete':
            $ids = isset($_POST['ids']) ? json_decode($_POST['ids']) : [];
            if (!empty($ids)) {
                $placeholders = str_repeat('?,', count($ids) - 1) . '?';
                $stmt = $pdo->prepare("DELETE FROM subcategories WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                echo json_encode(['success' => true]);
            }
            exit;

        case 'getSubcategory':
            $id = intval($_GET['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT sc.*, c.category_name FROM subcategories sc LEFT JOIN categories c ON sc.category_id = c.category_id WHERE sc.id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true, 'data' => $stmt->fetch(PDO::FETCH_ASSOC)]);
            exit;

        case 'update':
            $id = intval($_POST['id'] ?? 0);
            $name = trim($_POST['subcategory_name'] ?? '');
            $cat = intval($_POST['category_id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE subcategories SET subcategory_name = ?, category_id = ?, updated_by = ?, updated_on = NOW() WHERE id = ?");
            $stmt->execute([$name, $cat, $loggedInUserId, $id]);
            echo json_encode(['success' => true]);
            exit;

        case 'create':
            $name = trim($_POST['subcategory_name'] ?? '');
            $cat = intval($_POST['category_id'] ?? 0);
            $stmt = $pdo->prepare("INSERT INTO subcategories (subcategory_name, category_id, created_by, created_on) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$name, $cat, $loggedInUserId]);
            echo json_encode(['success' => true]);
            exit;
    }
}

$statsStmt = $pdo->query("SELECT COUNT(*) as total FROM subcategories");
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subcategory Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-table@1.22.0/dist/bootstrap-table.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap');
        
        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background: #f4f7fe; 
            color: #2b3674; 
        }

        .main-content { padding: 40px 20px; max-width: 1300px; margin: 0 auto; }

        /* Navigation */
        .back-button { 
            display: inline-flex; align-items: center; gap: 8px; 
            color: #a3aed0; text-decoration: none; font-weight: 600; 
            margin-bottom: 20px; transition: 0.3s;
        }
        .back-button:hover { color: #4318ff; transform: translateX(-5px); }

        /* Header Card */
        .top-bar { 
            display: flex; justify-content: space-between; align-items: center; 
            margin-bottom: 30px; background: #fff; padding: 25px; 
            border-radius: 20px; box-shadow: 0 4px 25px -5px rgba(0,0,0,0.05);
        }
        .page-title h1 { font-size: 24px; font-weight: 800; margin: 0; color: #1b2559; }
        .page-title p { color: #a3aed0; margin: 5px 0 0 0; font-size: 14px; }

        /* Stats Card */
        .stat-mini { 
            background: #fff; padding: 20px; border-radius: 20px; 
            display: flex; align-items: center; gap: 15px; width: fit-content;
            box-shadow: 0 4px 25px -5px rgba(0,0,0,0.05);
        }
        .stat-mini-icon { 
            width: 50px; height: 50px; border-radius: 50%; 
            display: flex; align-items: center; justify-content: center; 
            background: #f4f7fe; color: #4318ff; font-size: 20px;
        }

        /* Table Styling */
        .table-container { 
            background: #fff; border-radius: 20px; 
            padding: 20px; box-shadow: 0 4px 25px -5px rgba(0,0,0,0.05);
        }
        .category-avatar { 
            width: 40px; height: 40px; border-radius: 12px; 
            background: #e9edf7; color: #4318ff; 
            display: flex; align-items: center; justify-content: center; 
            font-weight: 700; font-size: 14px;
        }
        .category-badge { 
            padding: 5px 12px; background: #e2e8f0; 
            color: #475569; border-radius: 8px; 
            font-size: 11px; font-weight: 700; text-transform: uppercase;
        }

        /* Buttons */
        .btn-primary { 
            background: #4318ff; border: none; padding: 10px 20px; 
            border-radius: 12px; font-weight: 600; transition: 0.3s;
        }
        .btn-primary:hover { background: #3311db; transform: translateY(-2px); box-shadow: 0 10px 20px -5px rgba(67, 24, 255, 0.4); }
        
        .action-btn { 
            width: 35px; height: 35px; border-radius: 10px; 
            display: inline-flex; align-items: center; justify-content: center;
            border: none; transition: 0.2s;
        }
        .action-btn:hover { transform: scale(1.1); }

        /* Form Labels */
        .form-label { font-weight: 600; color: #1b2559; margin-bottom: 8px; font-size: 14px; }
        .form-control, .form-select { border-radius: 10px; padding: 12px; border: 1px solid #d1d9e8; }
    </style>
</head>
<body>

    <main class="main-content">
        <a href="dashboard.php" class="back-button"><i class="fas fa-chevron-left"></i> Back to Dashboard</a>

        <div class="top-bar">
            <div class="page-title">
                <h1>Subcategories</h1>
                <p>Track and manage your product hierarchy</p>
            </div>
            <button class="btn btn-primary" onclick="showAddModal()">
                <i class="fas fa-plus me-2"></i> Add Subcategory
            </button>
        </div>

        <div class="stat-mini mb-4">
            <div class="stat-mini-icon"><i class="fas fa-layer-group"></i></div>
            <div>
                <h4 class="m-0" style="font-weight: 800;"><?php echo $stats['total']; ?></h4>
                <p class="m-0 text-muted" style="font-size: 12px;">Total Records</p>
            </div>
        </div>

        <div class="table-container">
            <div id="toolbar" class="d-flex gap-2">
                <button id="remove" class="btn btn-danger btn-sm" disabled>
                    <i class="fas fa-trash me-1"></i> Delete Selected
                </button>
            </div>
            <table id="subcategoryTable" 
                   data-toolbar="#toolbar" 
                   data-search="true" 
                   data-pagination="true" 
                   data-side-pagination="server" 
                   data-url="?action=getData" 
                   data-id-field="id"
                   class="table table-borderless align-middle">
            </table>
        </div>
    </main>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-table@1.22.0/dist/bootstrap-table.min.js"></script>

    <script>
    const $table = $('#subcategoryTable');
    const $remove = $('#remove');

    function nameFormatter(value, row) {
        const initials = (row.subcategory_name || '??').substring(0, 2).toUpperCase();
        return `
            <div class="d-flex align-items-center">
                <div class="category-avatar me-3">${initials}</div>
                <div>
                    <div style="font-weight:700; color:#1b2559;">${row.subcategory_name}</div>
                    <div style="font-size:11px; color:#a3aed0;">Ref ID: #${row.id}</div>
                </div>
            </div>`;
    }

    function actionFormatter(value, row) {
        return `
            <div class="d-flex justify-content-center gap-2">
                <button class="action-btn bg-info-subtle text-info" onclick="editSubcategory(${row.id})"><i class="fas fa-pen text-primary"></i></button>
                <button class="action-btn bg-danger-subtle text-danger" onclick="deleteSubcategory(${row.id})"><i class="fas fa-trash"></i></button>
            </div>`;
    }

    $(function() {
        $table.bootstrapTable({
            columns: [
                {field: 'state', checkbox: true},
                {field: 'subcategory_name', title: 'Subcategory', sortable: true, formatter: nameFormatter},
                {field: 'category_name', title: 'Category', formatter: (v) => `<span class="category-badge">${v || 'Uncategorized'}</span>`},
                {field: 'created_on', title: 'Date Created', sortable: true, class: 'text-muted'},
                {field: 'operate', title: 'Actions', align: 'center', formatter: actionFormatter}
            ]
        });

        $table.on('check.bs.table uncheck.bs.table check-all.bs.table uncheck-all.bs.table', function() {
            $remove.prop('disabled', !$table.bootstrapTable('getSelections').length);
        });
    });

    function showAddModal() {
        $.getJSON('?action=getCategories', function(res) {
            let options = res.data.map(c => `<option value="${c.category_id}">${c.category_name}</option>`).join('');
            const modalHtml = `
                <div class="modal fade" id="addModal" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content border-0 shadow-lg" style="border-radius:20px;">
                            <div class="modal-header border-0 pb-0">
                                <h5 class="modal-title fw-bold">New Subcategory</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form id="addForm">
                                <div class="modal-body p-4">
                                    <div class="mb-3">
                                        <label class="form-label text-muted small text-uppercase">Select Category</label>
                                        <select class="form-select" name="category_id">${options}</select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label text-muted small text-uppercase">Subcategory Name</label>
                                        <input type="text" class="form-control" name="subcategory_name" placeholder="e.g. Smartwatches" required>
                                    </div>
                                </div>
                                <div class="modal-footer border-0 pt-0">
                                    <button type="submit" class="btn btn-primary w-100 py-3">Create Subcategory</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>`;
            $('#addModal').remove();
            $('body').append(modalHtml);
            $('#addForm').on('submit', function(e) {
                e.preventDefault();
                $.post('?action=create', $(this).serialize(), function() { 
                    $('#addModal').modal('hide'); 
                    $table.bootstrapTable('refresh'); 
                });
            });
            $('#addModal').modal('show');
        });
    }

    function editSubcategory(id) {
        $.getJSON('?action=getSubcategory', {id: id}, function(res) {
            let data = res.data;
            $.getJSON('?action=getCategories', function(catRes) {
                let options = catRes.data.map(c => `<option value="${c.category_id}" ${c.category_id == data.category_id ? 'selected' : ''}>${c.category_name}</option>`).join('');
                const modalHtml = `
                    <div class="modal fade" id="editModal" tabindex="-1">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content border-0 shadow-lg" style="border-radius:20px;">
                                <div class="modal-header border-0 pb-0">
                                    <h5 class="modal-title fw-bold">Update Details</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form id="editForm">
                                    <input type="hidden" name="id" value="${data.id}">
                                    <div class="modal-body p-4">
                                        <div class="mb-3">
                                            <label class="form-label">Category</label>
                                            <select class="form-select" name="category_id">${options}</select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Name</label>
                                            <input type="text" class="form-control" name="subcategory_name" value="${data.subcategory_name}" required>
                                        </div>
                                    </div>
                                    <div class="modal-footer border-0 pt-0">
                                        <button type="submit" class="btn btn-primary w-100 py-3">Save Changes</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>`;
                $('#editModal').remove();
                $('body').append(modalHtml);
                $('#editForm').on('submit', function(e) {
                    e.preventDefault();
                    $.post('?action=update', $(this).serialize(), function() { 
                        $('#editModal').modal('hide'); 
                        $table.bootstrapTable('refresh'); 
                    });
                });
                $('#editModal').modal('show');
            });
        });
    }

    function deleteSubcategory(id) {
        if(confirm('Are you sure you want to remove this record?')) {
            $.post('?action=delete', {id: id}, () => $table.bootstrapTable('refresh'));
        }
    }

    $remove.click(function() {
        const ids = $.map($table.bootstrapTable('getSelections'), row => row.id);
        if(confirm(`Delete ${ids.length} item(s)?`)) {
            $.post('?action=bulkDelete', {ids: JSON.stringify(ids)}, () => $table.bootstrapTable('refresh'));
        }
    });
    </script>
</body>
</html>