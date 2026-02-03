<?php
// Database connection
$host = 'localhost';
$dbname = 'crm_dashboard';
$username = 'root';
$password = 'Admin@123';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Handle AJAX requests
if (isset($_GET['action'])) {
    header('Content-Type: application/json');

    switch ($_GET['action']) {
        case 'getData':
            $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;
            $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
            $search = isset($_GET['search']) ? $_GET['search'] : '';
            $sort = isset($_GET['sort']) ? $_GET['sort'] : 'id';
            $order = isset($_GET['order']) ? $_GET['order'] : 'DESC';

            $params = [];
            
            $sql = "SELECT 
                p.id, p.project_name, p.category_id, c.category_name,
                p.subcategory_id, sc.subcategory_name, p.created_on,
                p.created_by, p.updated_on, p.updated_by
            FROM projects p
            LEFT JOIN categories c ON p.category_id = c.category_id
            LEFT JOIN subcategories sc ON p.subcategory_id = sc.id
            WHERE 1=1";

            if (!empty($search)) {
                $sql .= " AND (p.project_name LIKE :search OR c.category_name LIKE :search OR sc.subcategory_name LIKE :search)";
                $params[':search'] = "%$search%";
            }

            // Get total count
            $countSql = "SELECT COUNT(*) as total FROM projects p WHERE 1=1";
            if (!empty($search)) {
                $countSql = "SELECT COUNT(*) as total FROM projects p
                    LEFT JOIN categories c ON p.category_id = c.category_id
                    LEFT JOIN subcategories sc ON p.subcategory_id = sc.id
                    WHERE (p.project_name LIKE :search OR c.category_name LIKE :search OR sc.subcategory_name LIKE :search)";
            }
            
            $countStmt = $pdo->prepare($countSql);
            if (!empty($search)) {
                $countStmt->bindValue(':search', "%$search%");
            }
            $countStmt->execute();
            $totalResult = $countStmt->fetch(PDO::FETCH_ASSOC);
            $total = $totalResult['total'];

            // Validate Sort column
            $allowedSort = ['id', 'project_name', 'category_name', 'subcategory_name', 'created_on', 'updated_on', 'created_by', 'updated_by'];
            if (!in_array($sort, $allowedSort)) { 
                $sort = 'id'; 
            }
            
            // Apply sorting and pagination
            $sortColumn = ($sort == 'category_name') ? 'c.category_name' : 
                         (($sort == 'subcategory_name') ? 'sc.subcategory_name' : "p.$sort");
            $sql .= " ORDER BY $sortColumn $order LIMIT :limit OFFSET :offset";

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
                $stmt = $pdo->prepare("DELETE FROM projects WHERE id = ?");
                $stmt->execute([$id]);
                echo json_encode(['success' => true, 'message' => 'Project deleted successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid ID']);
            }
            exit;

        case 'bulkDelete':
            $ids = isset($_POST['ids']) ? json_decode($_POST['ids'], true) : [];
            if (!empty($ids)) {
                $placeholders = str_repeat('?,', count($ids) - 1) . '?';
                $stmt = $pdo->prepare("DELETE FROM projects WHERE id IN ($placeholders)");
                $stmt->execute($ids);
                echo json_encode(['success' => true, 'message' => count($ids) . ' projects deleted']);
            } else {
                echo json_encode(['success' => false, 'message' => 'No IDs provided']);
            }
            exit;
    }
}

// Get statistics
$statsStmt = $pdo->query("
    SELECT 
        COUNT(*) as total_projects,
        COUNT(DISTINCT category_id) as total_categories
    FROM projects
");
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

// Get category-wise count
$categoryStats = $pdo->query("
    SELECT 
        c.category_name,
        COUNT(p.id) as project_count
    FROM categories c
    LEFT JOIN projects p ON c.category_id = p.category_id
    GROUP BY c.category_id, c.category_name
    ORDER BY project_count DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Management - HR System</title>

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

        .main-content {
            padding: 30px;
            min-height: 100vh;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid #a7f3d0;
        }

        .alert-info {
            background: #dbeafe;
            color: #1e40af;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid #bfdbfe;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
            font-size: 14px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }

        .back-link:hover {
            color: #764ba2;
            gap: 12px;
        }

        .back-link i {
            font-size: 16px;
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

        .bootstrap-table .btn-group > .btn,
        .bootstrap-table .btn-group > .btn:hover {
            background: #475569 !important;
            border-color: #475569 !important;
            color: white;
            transition: all 0.3s ease;
        }

        .bootstrap-table .btn-group > .btn:hover {
            background: #4a5a77 !important;
            border-color: #4a5a77 !important;
        }

        .bootstrap-table .btn-group > .btn i {
            color: white;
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

        .badge.bg-success {
            background: #d1fae5 !important;
            color: #065f46 !important;
        }

        .badge.bg-primary {
            background: #ddd6fe !important;
            color: #5b21b6 !important;
        }

        .badge.bg-warning {
            background: #fef3c7 !important;
            color: #92400e !important;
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
    <main class="main-content">
        <a href="dashboard.php" class="back-link">
            <i class="fas fa-arrow-left"></i>
            Back to Dashboard
        </a>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert-success">
                <i class="fas fa-check-circle"></i>
                <span>Project created successfully!</span>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['updated'])): ?>
            <div class="alert-info">
                <i class="fas fa-check-circle"></i>
                <span>Project updated successfully!</span>
            </div>
        <?php endif; ?>

        <div class="top-bar">
            <div class="page-title">
                <h1>Project Management</h1>
                <p>Manage all project records with advanced CRUD operations</p>
            </div>
            <div>
                <a href="add_project.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i>
                    Add New Project
                </a>
            </div>
        </div>

        <div class="stats-row">
            <div class="stat-mini">
                <div class="stat-mini-icon blue">
                    <i class="fas fa-briefcase"></i>
                </div>
                <div class="stat-mini-content">
                    <h4>Total Projects</h4>
                    <p><?php echo $stats['total_projects']; ?></p>
                </div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-icon green">
                    <i class="fas fa-layer-group"></i>
                </div>
                <div class="stat-mini-content">
                    <h4>Categories</h4>
                    <p><?php echo $stats['total_categories']; ?></p>
                </div>
            </div>
            <?php foreach (array_slice($categoryStats, 0, 2) as $idx => $cat): ?>
                <div class="stat-mini">
                    <div class="stat-mini-icon <?php echo $idx == 0 ? 'orange' : 'red'; ?>">
                        <i class="fas fa-folder"></i>
                    </div>
                    <div class="stat-mini-content">
                        <h4><?php echo htmlspecialchars($cat['category_name']); ?></h4>
                        <p><?php echo $cat['project_count']; ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="table-container">
            <div id="toolbar">
                <button id="remove" class="btn btn-danger" disabled>
                    <i class="fas fa-trash"></i> Delete Selected
                </button>
            </div>

            <table id="projectTable" 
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
                   data-query-params="queryParams"
                   data-icons-prefix="bi" 
                   data-icons='{
                       "refresh": "bi-arrow-clockwise",
                       "toggle": "bi-list",
                       "columns": "bi-columns",
                       "export": "bi-download",
                       "detailOpen": "bi-plus",
                       "detailClose": "bi-dash"
                   }'>
            </table>
        </div>
    </main>

    <script>
        const $table = $('#projectTable');
        const $remove = $('#remove');
        let selections = [];

        function queryParams(params) {
            console.log('Query params:', params);
            return params;
        }

        function getIdSelections() {
            return $.map($table.bootstrapTable('getSelections'), function (row) {
                return row.id;
            });
        }

        function responseHandler(res) {
            console.log('Response received:', res);
            $.each(res.rows, function (i, row) {
                row.state = $.inArray(row.id, selections) !== -1;
            });
            return res;
        }

        function detailFormatter(index, row) {
            const html = [];
            html.push('<div style="padding: 20px;">');
            html.push('<h5 style="color: #667eea; margin-bottom: 15px;">Project Details</h5>');
            html.push('<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px;">');

            Object.keys(row).forEach(key => {
                if (key !== 'state') {
                    html.push(`<div><strong style="color: #64748b; text-transform: uppercase; font-size: 11px;">${key}:</strong><br><span style="color: #1e293b;">${row[key] || 'N/A'}</span></div>`);
                }
            });

            html.push('</div></div>');
            return html.join('');
        }

        function categoryFormatter(value) {
            const badges = {
                'XML': 'bg-primary',
                'PDF': 'bg-warning',
                'WORD': 'bg-info',
                'PUBLISHING': 'bg-warning',
                'IT': 'bg-primary',
                'default': 'bg-success'
            };
            const badgeClass = badges[value] || badges['default'];
            return `<span class="badge ${badgeClass}">${value || 'N/A'}</span>`;
        }

        function dateFormatter(value) {
            if (!value) return 'N/A';
            const date = new Date(value);
            return date.toLocaleDateString('en-IN', {
                year: 'numeric',
                month: 'short',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        }

        function actionFormatter(value, row) {
            return `
                <div style="white-space: nowrap;">
                    <button class="action-btn btn-view" onclick="viewProject(${row.id}); return false;" title="View">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button class="action-btn btn-edit" onclick="editProject(${row.id}); return false;" title="Edit">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="action-btn btn-delete" onclick="deleteProject(${row.id}); return false;" title="Delete">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            `;
        }

        // Make functions globally accessible
        window.viewProject = function(id) {
            console.log('View project:', id);
            window.location.href = 'view_project.php?id=' + id;
        };

        window.editProject = function(id) {
            console.log('Edit project:', id);
            window.location.href = 'edit_project.php?id=' + id;
        };

        window.deleteProject = function(id) {
            console.log('Delete project:', id);
            if (!confirm('Are you sure you want to delete this project?')) return;

            $.ajax({
                url: '?action=delete',
                method: 'POST',
                data: { id: id },
                dataType: 'json',
                success: function (response) {
                    if (response.success) {
                        alert(response.message);
                        $table.bootstrapTable('refresh');
                    } else {
                        alert('Error: ' + response.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Delete error:', error);
                    alert('Error deleting project: ' + error);
                }
            });
        };

        $(function () {
            $table.bootstrapTable({
                columns: [
                    {
                        field: 'state',
                        checkbox: true,
                        align: 'center',
                        valign: 'middle'
                    },
                    {
                        field: 'id',
                        title: 'ID',
                        sortable: true,
                        align: 'center'
                    },
                    {
                        field: 'project_name',
                        title: 'Project Name',
                        sortable: true
                    },
                    {
                        field: 'category_name',
                        title: 'Category',
                        sortable: true,
                        formatter: categoryFormatter
                    },
                    {
                        field: 'subcategory_name',
                        title: 'Subcategory',
                        sortable: true,
                        formatter: categoryFormatter
                    },
                    {
                        field: 'created_by',
                        title: 'Created By',
                        sortable: true
                    },
                    {
                        field: 'created_on',
                        title: 'Created On',
                        sortable: true,
                        formatter: dateFormatter
                    },
                    {
                        field: 'updated_by',
                        title: 'Updated By',
                        sortable: true
                    },
                    {
                        field: 'updated_on',
                        title: 'Updated On',
                        sortable: true,
                        formatter: dateFormatter
                    },
                    {
                        field: 'action',
                        title: 'Actions',
                        align: 'center',
                        formatter: actionFormatter,
                        events: {
                            'click .btn-view': function (e, value, row, index) {
                                e.stopPropagation();
                                viewProject(row.id);
                            },
                            'click .btn-edit': function (e, value, row, index) {
                                e.stopPropagation();
                                editProject(row.id);
                            },
                            'click .btn-delete': function (e, value, row, index) {
                                e.stopPropagation();
                                deleteProject(row.id);
                            }
                        }
                    }
                ]
            });

            setTimeout(function() {
                $table.bootstrapTable('refresh');
            }, 100);

            $table.on('check.bs.table uncheck.bs.table check-all.bs.table uncheck-all.bs.table',
                function () {
                    $remove.prop('disabled', !$table.bootstrapTable('getSelections').length);
                    selections = getIdSelections();
                }
            );

            $table.on('load-error.bs.table', function (e, status, res) {
                console.error('Table load error:', status, res);
            });

            $remove.click(function () {
                const ids = getIdSelections();

                if (!confirm('Delete ' + ids.length + ' selected project(s)?')) return;

                $.ajax({
                    url: '?action=bulkDelete',
                    method: 'POST',
                    data: { ids: JSON.stringify(ids) },
                    dataType: 'json',
                    success: function (response) {
                        if (response.success) {
                            alert(response.message);
                            $table.bootstrapTable('refresh');
                            $remove.prop('disabled', true);
                        } else {
                            alert('Error: ' + (response.message || 'Unknown error'));
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('Bulk delete error:', error);
                        alert('Error deleting projects: ' + error);
                    }
                });
            });
        });
    </script>
</body>

</html>