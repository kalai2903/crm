<?php

// -------------------- DATABASE CONFIG --------------------

$host     = 'localhost';
$dbname   = 'crm_dashboard';
$username = 'root';
$password = 'Admin@123';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}


// -------------------- AJAX REQUEST HANDLER --------------------

if (isset($_GET['action'])) {

    header('Content-Type: application/json');

    switch ($_GET['action']) {

        // ---------- FETCH DATA ----------
        case 'getData':

            $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;
            $limit  = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
            $search = $_GET['search'] ?? '';
            $sort   = $_GET['sort'] ?? 'id';
            $order  = $_GET['order'] ?? 'DESC';

            $sql = "
                SELECT 
                    pif.id,
                    pif.input_file,
                    pif.project_id,
                    p.project_name,
                    pif.number_of_inputs,
                    pif.input_type,
                    pif.created_by,
                    pif.created_on,
                    pif.updated_by,
                    pif.updated_on,
                    u1.username AS created_by_name,
                    u2.username AS updated_by_name
                FROM project_incoming_files pif
                LEFT JOIN projects p ON pif.project_id = p.id
                LEFT JOIN users u1 ON pif.created_by = u1.id
                LEFT JOIN users u2 ON pif.updated_by = u2.id
                WHERE 1=1
            ";

            $params = [];

            if (!empty($search)) {
                $sql .= "
                    AND (
                        pif.input_file LIKE :search
                        OR p.project_name LIKE :search
                        OR pif.id LIKE :search
                    )
                ";
                $params[':search'] = "%$search%";
            }

            // Total count
            $countStmt = $pdo->prepare($sql);
            $countStmt->execute($params);
            $total = $countStmt->rowCount();

            // Pagination
            $sql .= " ORDER BY pif.$sort $order LIMIT :limit OFFSET :offset";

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
                'rows'  => $rows
            ]);

            exit;


        // ---------- DELETE SINGLE ----------
        case 'delete':

            $id = intval($_POST['id'] ?? 0);

            if ($id) {

                $stmt = $pdo->prepare(
                    "DELETE FROM project_incoming_files WHERE id = ?"
                );

                $stmt->execute([$id]);

                echo json_encode([
                    'success' => true,
                    'message' => 'Incoming file deleted successfully'
                ]);

            } else {

                echo json_encode([
                    'success' => false,
                    'message' => 'Invalid ID'
                ]);

            }

            exit;


        // ---------- BULK DELETE ----------
        case 'bulkDelete':

            $ids = json_decode($_POST['ids'] ?? '[]', true);

            if (!empty($ids)) {

                $placeholders = implode(',', array_fill(0, count($ids), '?'));

                $stmt = $pdo->prepare(
                    "DELETE FROM project_incoming_files WHERE id IN ($placeholders)"
                );

                $stmt->execute($ids);

                echo json_encode([
                    'success' => true,
                    'message' => count($ids) . ' incoming files deleted'
                ]);
            }

            exit;
    }
}


// -------------------- PAGE DATA --------------------

// Projects
$projectStmt = $pdo->query("
    SELECT DISTINCT id, project_name 
    FROM projects 
    ORDER BY project_name
");

$projects = $projectStmt->fetchAll(PDO::FETCH_ASSOC);


// Stats
$statsStmt = $pdo->query("
    SELECT 
        COUNT(*) AS total,
        SUM(number_of_inputs) AS total_inputs,
        COUNT(DISTINCT project_id) AS total_projects
    FROM project_incoming_files
");

$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);


// Today uploads
$recentStmt = $pdo->query("
    SELECT COUNT(*) AS recent_count
    FROM project_incoming_files
    WHERE DATE(created_on) = CURDATE()
");

$recentStats = $recentStmt->fetch(PDO::FETCH_ASSOC);

?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Incoming Files Management - HR System</title>
    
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
            font-weight: 500;
            margin-bottom: 20px;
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
            margin-bottom: 5px;
        }

        .page-title p {
            color: #64748b;
            font-size: 14px;
        }

        .top-bar-buttons {
            display: flex;
            gap: 15px;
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

        .btn-secondary {
            background: #64748b;
            color: white;
            box-shadow: 0 4px 12px rgba(100, 116, 139, 0.3);
        }

        .btn-secondary:hover {
            background: #475569;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(100, 116, 139, 0.4);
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

        /* Table Container */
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

        .file-cell {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .file-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 16px;
            flex-shrink: 0;
        }

        .file-info h4 {
            font-size: 14px;
            font-weight: 600;
            color: #1e293b;
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 200px;
        }

        .file-info p {
            font-size: 12px;
            color: #64748b;
            margin: 0;
        }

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

        @media (max-width: 768px) {
            .stats-row {
                grid-template-columns: repeat(2, 1fr);
            }

            .top-bar {
                flex-direction: column;
                align-items: flex-start;
                gap: 20px;
            }

            .top-bar-buttons {
                width: 100%;
            }

            .top-bar-buttons .btn {
                flex: 1;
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
                <h1>Incoming Files Management</h1>
            </div>
            <div class="top-bar-buttons">
                <a href="add_incoming_file.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i>
                    Add New File
                </a>
            </div>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span>Incoming file added successfully!</span>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['updated'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span>Incoming file updated successfully!</span>
            </div>
        <?php endif; ?>

        <!-- Stats Row -->
        <div class="stats-row">
            <div class="stat-mini">
                <div class="stat-mini-icon blue">
                    <i class="fas fa-file-alt"></i>
                </div>
                <div class="stat-mini-content">
                    <h4>Total Files</h4>
                    <p><?php echo $stats['total']; ?></p>
                </div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-icon green">
                    <i class="fas fa-list-ol"></i>
                </div>
                <div class="stat-mini-content">
                    <h4>Total Inputs</h4>
                    <p><?php echo $stats['total_inputs'] ?? 0; ?></p>
                </div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-icon orange">
                    <i class="fas fa-briefcase"></i>
                </div>
                <div class="stat-mini-content">
                    <h4>Projects</h4>
                    <p><?php echo $stats['total_projects']; ?></p>
                </div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-icon red">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="stat-mini-content">
                    <h4>Today's Uploads</h4>
                    <p><?php echo $recentStats['recent_count']; ?></p>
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
                id="filesTable"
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
        const $table = $('#filesTable');
        const $remove = $('#remove');
        let selections = [];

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
            html.push('<h5 style="color: #667eea; margin-bottom: 15px;">File Details</h5>');
            html.push('<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px;">');
            
            Object.keys(row).forEach(key => {
                if (key !== 'state') {
                    html.push(`<div><strong style="color: #64748b; text-transform: uppercase; font-size: 11px;">${key}:</strong><br><span style="color: #1e293b;">${row[key] || 'N/A'}</span></div>`);
                }
            });
            
            html.push('</div></div>');
            return html.join('');
        }

        function fileFormatter(value, row) {
            const fileExtension = value ? value.split('.').pop().toUpperCase() : 'FILE';
            return `
                <div class="file-cell">
                    <div class="file-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="file-info">
                        <h4 title="${value}">${value || 'Unknown File'}</h4>
                        <p>ID: ${row.id}</p>
                    </div>
                </div>
            `;
        }

        function projectFormatter(value, row) {
            return `<span class="badge bg-primary">${value || 'N/A'}</span>`;
        }

        function inputCountFormatter(value) {
            return `<span class="badge bg-info">${value || 0} inputs</span>`;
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
                    <button class="action-btn btn-view" onclick="viewFile(${row.id})" title="View">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button class="action-btn btn-edit" onclick="editFile(${row.id})" title="Edit">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="action-btn btn-delete" onclick="deleteFile(${row.id})" title="Delete">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            `;
        }

        function viewFile(id) {
            window.location.href = 'view_incoming_file.php?id=' + id;
        }

        function editFile(id) {
            window.location.href = 'edit_incoming_file.php?id=' + id;
        }

        function deleteFile(id) {
            if (!confirm('Are you sure you want to delete this incoming file?')) return;
            
            $.ajax({
                url: '?action=delete',
                method: 'POST',
                data: { id: id },
                success: function(response) {
                    if (response.success) {
                        alert(response.message);
                        $table.bootstrapTable('refresh');
                    } else {
                        alert('Error: ' + response.message);
                    }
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
                        field: 'id',
                        title: 'File ID',
                        sortable: true,
                        align: 'center'
                    },
                    {
                        field: 'input_file',
                        title: 'Input File',
                        sortable: true,
                        formatter: fileFormatter
                    },
                    {
                        field: 'project_name',
                        title: 'Project',
                        sortable: true,
                        formatter: projectFormatter
                    },
                    {
                        field: 'number_of_inputs',
                        title: 'No. of Inputs',
                        sortable: true,
                        align: 'center',
                        formatter: inputCountFormatter
                    },
                    {
                        field: 'input_type',
                        title: 'Input Type',
                        sortable: true,
                        align: 'center',
                        formatter: inputCountFormatter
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
                        field: 'updated_by_name',
                        title: 'Updated By',
                        sortable: false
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
                
                if (!confirm('Delete ' + ids.length + ' selected file(s)?')) return;
                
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
                    }
                });
            });
        });
    </script>
</body>
</html>