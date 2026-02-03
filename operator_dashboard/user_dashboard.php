<?php
session_start();
require 'config.php';
requireLogin();

$id = $_SESSION['user_id'];

// Pagination settings
$records_per_page = 5;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

// Get total count of tasks for pagination
$total_tasks_query = $conn->query("SELECT COUNT(*) as count FROM tasks WHERE assigned_to=$id");
$total_records = $total_tasks_query->fetch_assoc()['count'];
$total_pages = ceil($total_records / $records_per_page);

// Get tasks with project and file information
$tasks = $conn->query("SELECT tasks.*, 
                              projects.project_name,
                              project_incoming_files.input_file
                       FROM tasks 
                       LEFT JOIN projects ON tasks.projects_id = projects.id
                       LEFT JOIN project_incoming_files ON tasks.file_id = project_incoming_files.id
                       WHERE tasks.assigned_to=$id 
                       GROUP BY tasks.id
                       ORDER BY tasks.id DESC 
                       LIMIT $records_per_page OFFSET $offset");

// Get user statistics
$totalTasks = $conn->query("SELECT COUNT(*) as count FROM tasks WHERE assigned_to=$id")->fetch_assoc()['count'];
$completedTasks = $conn->query("SELECT COUNT(*) as count FROM tasks WHERE assigned_to=$id AND status='Completed'")->fetch_assoc()['count'];
$pendingTasks = $conn->query("SELECT COUNT(*) as count FROM tasks WHERE assigned_to=$id AND status='Pending'")->fetch_assoc()['count'];
$inProgressTasks = $conn->query("SELECT COUNT(*) as count FROM tasks WHERE assigned_to=$id AND status='In Progress'")->fetch_assoc()['count'];
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Tasks - Task Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #f8f9fa; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #212529; }
        .navbar-custom { background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,0.1); padding: 1rem 0; }
        .main-container { padding: 2rem 1.5rem; max-width: 1400px; margin: 0 auto; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.25rem; margin-bottom: 2rem; }
        .stat-card { background: #fff; border-radius: 0.5rem; padding: 1.5rem; border: 1px solid #e9ecef; }
        .stat-card.total { border-left: 4px solid #0d6efd; }
        .stat-card.progress { border-left: 4px solid #ffc107; }
        .stat-card.pending { border-left: 4px solid #dc3545; }
        .stat-card.completed { border-left: 4px solid #198754; }
        .stat-number { font-size: 2rem; font-weight: 700; }
        .card-custom { background: #fff; border-radius: 0.5rem; border: 1px solid #e9ecef; }
        .file-link { color: #0d6efd; text-decoration: none; font-weight: 600; }
        .file-link:hover { text-decoration: underline; }
        .badge-status { padding: 0.4rem 0.6rem; border-radius: 4px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; }
        .pending { background: #f8d7da; color: #842029; }
        .inprogress { background: #fff3cd; color: #664d03; }
        .completed { background: #d1e7dd; color: #0f5132; }
    </style>
</head>
<body>

<nav class="navbar navbar-custom">
    <div class="container-fluid px-4">
        <a class="navbar-brand" href="dashboard.php"><i class="fas fa-arrow-left me-2"></i>Back to Dashboard</a>
        <a href="../logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
    </div>
</nav>

<div class="main-container">
    
    <div class="stats-grid">
        <div class="stat-card total">
            <div class="small text-muted">Total Tasks</div>
            <div class="stat-number"><?=$totalTasks?></div>
        </div>
        <div class="stat-card inprogress">
            <div class="small text-muted">In Progress</div>
            <div class="stat-number"><?=$inProgressTasks?></div>
        </div>
        <div class="stat-card pending">
            <div class="small text-muted">Pending</div>
            <div class="stat-number"><?=$pendingTasks?></div>
        </div>
        <div class="stat-card completed">
            <div class="small text-muted">Completed</div>
            <div class="stat-number"><?=$completedTasks?></div>
        </div>
    </div>

    <div class="card-custom">
        <div class="p-3 border-bottom">
            <h5 class="mb-0"><i class="fas fa-list-check me-2 text-primary"></i>My Assignments</h5>
        </div>
        <div class="table-responsive">
            <table class="table mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Task / Project</th>
                        <th>Attachment (Download)</th>
                        <th>Status</th>
                        <th>Update Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($t = $tasks->fetch_assoc()): 
                        $statusClass = strtolower(str_replace(' ', '', $t['status']));
                        
                        // Navigating from 'operator_dashboard' up to root, then into 'tl_dashboard/uploads'
                        $relativeFilePath = "../tl_dashboard/uploads/" . $t['input_file'];
                    ?>
                    <tr>
                        <td>
                            <strong><?=htmlspecialchars($t['title'])?></strong><br>
                            <small class="text-muted"><i class="fas fa-folder me-1"></i><?=htmlspecialchars($t['project_name'] ?? 'No Project')?></small>
                        </td>
                        <td>
                            <?php if(!empty($t['input_file'])): ?>
                                <a href="<?=$relativeFilePath?>" download="<?=htmlspecialchars($t['input_file'])?>" class="file-link">
                                    <i class="fas fa-cloud-arrow-down me-2"></i><?=htmlspecialchars($t['input_file'])?>
                                </a>
                            <?php else: ?>
                                <span class="text-muted small">No file attached</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge-status <?=$statusClass?>"><?=$t['status']?></span>
                        </td>
                        <td>
                            <form action="update_task.php" method="post" class="d-flex gap-2">
                                <input type="hidden" name="task_id" value="<?=$t['id']?>">
                                <select name="status" class="form-select form-select-sm" style="width: 130px;">
                                    <option <?=$t['status']=='Pending'?'selected':''?>>Pending</option>
                                    <option <?=$t['status']=='In Progress'?'selected':''?>>In Progress</option>
                                    <option <?=$t['status']=='Completed'?'selected':''?>>Completed</option>
                                </select>
                                <button class="btn btn-sm btn-success" type="submit"><i class="fas fa-save"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>