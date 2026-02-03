<?php
session_start();
require 'config.php';
requireLogin();

// Get users with username column and role='operator'
$users = $conn->query("SELECT id, username FROM users WHERE role='operator'");

// Check if query was successful
if (!$users) {
    die("Query failed: " . $conn->error);
}

// Get projects for dropdown
$projects = $conn->query("SELECT id, project_name FROM projects ORDER BY project_name ASC");
if (!$projects) {
    die("Query failed: " . $conn->error);
}

// Pagination settings
$limit = 5; // tasks per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = ($page < 1) ? 1 : $page;

$offset = ($page - 1) * $limit;

// Get tasks with username, project name, and file name
// UPDATED: Added GROUP BY tasks.id to prevent duplicates and handled joins safely
$tasks = $conn->query("SELECT tasks.*, 
                              users.username,
                              projects.project_name,
                              project_incoming_files.input_file
                       FROM tasks 
                       JOIN users ON tasks.assigned_to = users.id 
                       LEFT JOIN projects ON tasks.projects_id = projects.id
                       LEFT JOIN project_incoming_files ON tasks.file_id = project_incoming_files.id
                       GROUP BY tasks.id
                       ORDER BY tasks.id DESC 
                       LIMIT $limit OFFSET $offset");

if (!$tasks) {
    die("Query failed: " . $conn->error);
}

// Get statistics
$totalTasks = $conn->query("SELECT COUNT(*) as count FROM tasks")->fetch_assoc()['count'];
$completedTasks = $conn->query("SELECT COUNT(*) as count FROM tasks WHERE status='Completed'")->fetch_assoc()['count'];
$pendingTasks = $conn->query("SELECT COUNT(*) as count FROM tasks WHERE status='Pending'")->fetch_assoc()['count'];

$totalRecordsResult = $conn->query("SELECT COUNT(*) AS total FROM tasks");
$totalRecords = $totalRecordsResult->fetch_assoc()['total'];

$totalPages = ceil($totalRecords / $limit);

// Get task for editing if edit parameter exists
$editTask = null;
$editFiles = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $editResult = $conn->query("SELECT * FROM tasks WHERE id = $editId");
    if ($editResult && $editResult->num_rows > 0) {
        $editTask = $editResult->fetch_assoc();
        
        // Get files for selected project when editing
        if ($editTask['projects_id']) {
            $editFiles = $conn->query("SELECT id, input_file FROM project_incoming_files WHERE project_id = {$editTask['projects_id']} ORDER BY input_file ASC");
        }
    }
}

// Handle error messages
$errorMessage = '';
if(isset($_GET['error'])) {
    switch($_GET['error']) {
        case 'file_already_assigned':
            $assignedTo = isset($_GET['assigned_to']) ? htmlspecialchars($_GET['assigned_to']) : 'another user';
            $errorMessage = "This file is already assigned to <strong>$assignedTo</strong> in an active task. Please choose a different file or wait for the current task to be completed.";
            break;
        case 'missing_title': $errorMessage = 'Task title is required.'; break;
        case 'missing_description': $errorMessage = 'Task description is required.'; break;
        case 'missing_project': $errorMessage = 'Please select a project.'; break;
        case 'missing_file': $errorMessage = 'Please select a file.'; break;
        case 'missing_operator': $errorMessage = 'Please assign the task to an operator.'; break;
        case 'invalid_file': $errorMessage = 'Selected file does not belong to the chosen project.'; break;
        case 'db_error': $errorMessage = 'Database error occurred. Please try again.'; break;
        default: $errorMessage = 'An error occurred. Please try again.';
    }
}
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leader Dashboard - Task Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #f8f9fa; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; color: #212529; }
        .navbar-custom { background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,0.1); padding: 1rem 0; }
        .navbar-custom .navbar-brand { color: #212529; font-weight: 600; font-size: 1.25rem; }
        .navbar-custom .navbar-brand i { color: #0d6efd; }
        .navbar-custom .user-info { color: #6c757d; font-size: 0.9rem; margin-right: 1rem; }
        .navbar-custom .btn-logout { background: #f8f9fa; border: 1px solid #dee2e6; color: #495057; padding: 0.5rem 1rem; border-radius: 0.375rem; font-size: 0.875rem; transition: all 0.2s; }
        .navbar-custom .btn-logout:hover { background: #e9ecef; border-color: #adb5bd; }
        .main-container { padding: 2rem 1.5rem; max-width: 1400px; margin: 0 auto; }
        .alert { border-radius: 0.5rem; margin-bottom: 1.5rem; }
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.25rem; margin-bottom: 2rem; }
        @media (max-width: 1200px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 768px) { .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 1rem; } }
        @media (max-width: 576px) { .stats-grid { grid-template-columns: 1fr; } }
        .stat-card { background: #fff; border-radius: 0.5rem; padding: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border: 1px solid #e9ecef; transition: all 0.2s; }
        .stat-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .stat-card .stat-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem; }
        .stat-card .stat-label { color: #6c757d; font-size: 0.875rem; font-weight: 500; white-space: nowrap; }
        .stat-card .stat-icon { width: 40px; height: 40px; border-radius: 0.375rem; display: flex; align-items: center; justify-content: center; font-size: 1.125rem; }
        .stat-card.total .stat-icon { background: #e7f1ff; color: #0d6efd; }
        .stat-card.completed .stat-icon { background: #d1e7dd; color: #198754; }
        .stat-card.pending .stat-icon { background: #f8d7da; color: #dc3545; }
        .stat-card .stat-number { font-size: 2rem; font-weight: 700; color: #212529; }
        .content-grid { display: grid; grid-template-columns: 1fr 2fr; gap: 1.5rem; }
        @media (max-width: 992px) { .content-grid { grid-template-columns: 1fr; } }
        .card-custom { background: #fff; border-radius: 0.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border: 1px solid #e9ecef; }
        .card-header-custom { padding: 1.25rem; border-bottom: 1px solid #e9ecef; }
        .card-header-custom h5 { margin: 0; font-size: 1.125rem; font-weight: 600; color: #212529; }
        .card-body-custom { padding: 1.5rem; max-height: 600px; overflow-y: auto; }
        .form-label { font-weight: 500; color: #495057; margin-bottom: 0.5rem; font-size: 0.875rem; }
        .form-control, .form-select { border: 1px solid #ced4da; border-radius: 0.375rem; padding: 0.625rem 0.75rem; font-size: 0.9375rem; transition: border-color 0.2s, box-shadow 0.2s; }
        .form-control:focus, .form-select:focus { border-color: #0d6efd; box-shadow: 0 0 0 0.2rem rgba(13,110,253,0.15); outline: none; }
        .btn-create { background: #0d6efd; border: none; color: white; padding: 0.625rem 1rem; border-radius: 0.375rem; font-weight: 500; font-size: 0.9375rem; transition: background 0.2s; }
        .btn-create:hover { background: #0b5ed7; }
        .btn-update { background: #198754; border: none; color: white; padding: 0.625rem 1rem; border-radius: 0.375rem; font-weight: 500; font-size: 0.9375rem; transition: background 0.2s; }
        .btn-update:hover { background: #157347; }
        .btn-cancel { background: #6c757d; border: none; color: white; padding: 0.625rem 1rem; border-radius: 0.375rem; font-weight: 500; font-size: 0.9375rem; transition: background 0.2s; margin-left: 0.5rem; }
        .btn-cancel:hover { background: #5c636a; }
        .table-responsive { overflow-x: auto; }
        .table-custom { margin: 0; font-size: 0.875rem; }
        .table-custom thead { background: #f8f9fa; }
        .table-custom th { border: none; padding: 1rem; font-weight: 600; color: #495057; white-space: nowrap; }
        .table-custom td { padding: 1rem; vertical-align: middle; border-bottom: 1px solid #e9ecef; }
        .table-custom tbody tr:hover { background: #f8f9fa; }
        .table-custom tbody tr:last-child td { border-bottom: none; }
        .badge-priority, .badge-status { padding: 0.375rem 0.625rem; border-radius: 0.25rem; font-weight: 500; font-size: 0.75rem; display: inline-block; }
        .badge-priority.low { background: #cfe2ff; color: #084298; }
        .badge-priority.medium { background: #fff3cd; color: #664d03; }
        .badge-priority.high { background: #f8d7da; color: #842029; }
        .badge-status.pending { background: #f8d7da; color: #842029; }
        .badge-status.inprogress { background: #fff3cd; color: #664d03; }
        .badge-status.completed { background: #d1e7dd; color: #0f5132; }
        .back-link { display: inline-flex; align-items: center; gap: 8px; color: #667eea; text-decoration: none; font-weight: 500; font-size: 14px; margin-bottom: 20px; transition: all 0.3s ease; }
        .back-link:hover { color: #764ba2; gap: 12px; }
        .back-link i { font-size: 16px; }
        .btn-edit { background: #fff; color: #0d6efd; border: 1px solid #0d6efd; padding: 0.5rem 0.875rem; border-radius: 0.375rem; font-weight: 500; font-size: 0.8125rem; transition: all 0.2s; margin-right: 0.5rem; }
        .btn-edit:hover { background: #0d6efd; color: white; }
        .btn-delete { background: #fff; color: #dc3545; border: 1px solid #dc3545; padding: 0.5rem 0.875rem; border-radius: 0.375rem; font-weight: 500; font-size: 0.8125rem; transition: all 0.2s; }
        .btn-delete:hover { background: #dc3545; color: white; }
        .task-title-cell { max-width: 200px; }
        .task-title-cell strong { display: block; color: #212529; margin-bottom: 0.25rem; }
        .task-title-cell small { color: #6c757d; display: block; }
        .empty-state { text-align: center; padding: 3rem 1rem; color: #6c757d; }
        .empty-state i { font-size: 3rem; margin-bottom: 1rem; opacity: 0.5; }
        .empty-state h5 { font-size: 1.125rem; margin-bottom: 0.5rem; color: #495057; }
        @media (max-width: 768px) { .main-container { padding: 1rem; } .stat-card { padding: 1rem; } .stat-card .stat-number { font-size: 1.5rem; } .card-header-custom, .card-body-custom { padding: 1rem; } .table-custom th, .table-custom td { padding: 0.75rem 0.5rem; } .btn-delete, .btn-edit { padding: 0.375rem 0.625rem; font-size: 0.75rem; } }
        @media (max-width: 576px) { .navbar-custom .user-info { display: none; } }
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
    
    <?php if(isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i>
        <?php echo $editTask ? 'Task updated successfully!' : 'Task created successfully!'; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
    <?php if($errorMessage): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i>
        <?php echo $errorMessage; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
    <div class="stats-grid">
        <div class="stat-card total">
            <div class="stat-header">
                <span class="stat-label">Total Tasks</span>
                <div class="stat-icon"><i class="fas fa-clipboard-list"></i></div>
            </div>
            <div class="stat-number"><?=$totalTasks?></div>
        </div>
        
        <div class="stat-card completed">
            <div class="stat-header">
                <span class="stat-label">Completed</span>
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
            </div>
            <div class="stat-number"><?=$completedTasks?></div>
        </div>
        
        <div class="stat-card pending">
            <div class="stat-header">
                <span class="stat-label">Pending</span>
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
            </div>
            <div class="stat-number"><?=$pendingTasks?></div>
        </div>
    </div>

    <div class="content-grid">
        <!-- CREATE/EDIT TASK -->
        <div>
            <div class="card-custom">
                <div class="card-header-custom">
                    <h5>
                        <i class="fas fa-<?=$editTask ? 'edit' : 'plus-circle'?> me-2"></i>
                        <?=$editTask ? 'Edit Task' : 'Create New Task'?>
                    </h5>
                </div>
                <div class="card-body-custom">
                    <form action="<?=$editTask ? 'update_task.php' : 'create_task.php'?>" method="post">
                        <?php if($editTask): ?>
                        <input type="hidden" name="task_id" value="<?=$editTask['id']?>">
                        <input type="hidden" name="page" value="<?=$page?>">
                        <input type="hidden" id="edit_file_id" value="<?=$editTask['file_id']?>">
                        <?php endif; ?>
                        
                        <div class="mb-3">
                            <label class="form-label">Task Title</label>
                            <input name="title" class="form-control" placeholder="Enter task title" 
                                   value="<?=$editTask ? htmlspecialchars($editTask['title']) : ''?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="3" 
                                      placeholder="Enter task description" required><?=$editTask ? htmlspecialchars($editTask['description']) : ''?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Project</label>
                            <select name="projects_id" id="projects_id" class="form-select" required>
                                <option value="">Select Project</option>
                                <?php 
                                if($projects->num_rows > 0) {
                                    $projects->data_seek(0);
                                    while($p = $projects->fetch_assoc()){ 
                                        $selected = ($editTask && $editTask['projects_id'] == $p['id']) ? 'selected' : '';
                                ?>
                                    <option value="<?=htmlspecialchars($p['id'])?>" <?=$selected?>>
                                        <?=htmlspecialchars($p['project_name'])?>
                                    </option>
                                <?php 
                                    }
                                } else {
                                ?>
                                    <option disabled>No projects found</option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Filter Files by Date (Optional)</label>
                            <input type="date" id="file_date_filter" class="form-control" placeholder="Select date to filter files">
                            <small class="text-muted">Leave empty to see all files</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">File <span id="file_count" class="text-muted"></span></label>
                            <select name="file_id" id="file_id" class="form-select" required>
                                <option value="">Select Project First</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Assign To (Operator)</label>
                            <select name="assigned_to" class="form-select" required>
                                <option value="">Select Operator</option>
                                <?php 
                                if($users->num_rows > 0) {
                                    $users->data_seek(0);
                                    while($u = $users->fetch_assoc()){ 
                                        $selected = ($editTask && $editTask['assigned_to'] == $u['id']) ? 'selected' : '';
                                ?>
                                    <option value="<?=htmlspecialchars($u['id'])?>" <?=$selected?>>
                                        <?=htmlspecialchars($u['username'])?>
                                    </option>
                                <?php 
                                    }
                                } else {
                                ?>
                                    <option disabled>No operators found</option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Priority</label>
                            <select name="priority" class="form-select">
                                <option <?=($editTask && $editTask['priority']=='Low')?'selected':''?>>Low</option>
                                <option <?=($editTask && $editTask['priority']=='Medium')?'selected':(!$editTask?'selected':'')?>>Medium</option>
                                <option <?=($editTask && $editTask['priority']=='High')?'selected':''?>>High</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Due Date</label>
                            <input type="date" name="due_date" class="form-control" 
                                   value="<?=$editTask ? $editTask['due_date'] : ''?>" required>
                        </div>

                        <div class="d-flex">
                            <button class="btn <?=$editTask ? 'btn-update' : 'btn-create'?> flex-grow-1" 
                                    <?=($users->num_rows == 0 || $projects->num_rows == 0) ? 'disabled' : ''?>>
                                <i class="fas fa-<?=$editTask ? 'save' : 'paper-plane'?> me-2"></i>
                                <?=$editTask ? 'Update Task' : 'Create Task'?>
                            </button>
                            <?php if($editTask): ?>
                            <a href="tl_dashboard.php?page=<?=$page?>" class="btn btn-cancel">
                                <i class="fas fa-times me-2"></i>Cancel
                            </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- TASK LIST -->
        <div>
            <div class="card-custom">
                <div class="card-header-custom">
                    <h5><i class="fas fa-list me-2"></i>All Tasks</h5>
                </div>
                <div class="p-0">
                    <?php if($tasks->num_rows > 0){ ?>
                    <div class="table-responsive">
                        <table class="table table-custom">
                            <thead>
                                <tr>
                                    <th>Task</th>
                                    <th>Project</th>
                                    <th>File</th>
                                    <th>Assigned To</th>
                                    <th>Priority</th>
                                    <th>Status</th>
                                    <th>Due Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $tasks->data_seek(0);
                                while($t = $tasks->fetch_assoc()){ 
                                    $priorityClass = strtolower($t['priority']);
                                    $statusClass = strtolower(str_replace(' ', '', $t['status']));
                                ?>
                                <tr>
                                    <td class="task-title-cell">
                                        <strong><?=htmlspecialchars($t['title'])?></strong>
                                        <small><?=htmlspecialchars(substr($t['description'], 0, 30))?>...</small>
                                    </td>
                                    <td>
                                        <i class="fas fa-folder me-1"></i><?=htmlspecialchars($t['project_name'] ?? 'N/A')?>
                                    </td>
                                    <td>
                                        <i class="fas fa-file me-1"></i><?=htmlspecialchars($t['input_file'] ?? 'N/A')?>
                                    </td>
                                    <td>
                                        <i class="fas fa-user me-1"></i><?=htmlspecialchars($t['username'])?>
                                    </td>
                                    <td>
                                        <span class="badge-priority <?=$priorityClass?>">
                                            <?=htmlspecialchars($t['priority'])?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge-status <?=$statusClass?>">
                                            <?=htmlspecialchars($t['status'])?>
                                        </span>
                                    </td>
                                    <td>
                                        <?=date('M d, Y', strtotime($t['due_date']))?>
                                    </td>
                                    <td>
                                        <a href="tl_dashboard.php?edit=<?=$t['id']?>&page=<?=$page?>" 
                                           class="btn btn-edit">
                                            <i class="fas fa-edit me-1"></i>Edit
                                        </a>
                                        <a href="delete_task.php?id=<?=$t['id']?>&page=<?=$page?>" 
                                           class="btn btn-delete"
                                           onclick="return confirm('Are you sure you want to delete this task?')">
                                            <i class="fas fa-trash-alt me-1"></i>Delete
                                        </a>
                                    </td>
                                </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                        <?php if($totalPages > 1): ?>
                        <nav class="p-3">
                            <ul class="pagination justify-content-center">
                                <li class="page-item <?=($page <= 1) ? 'disabled' : ''?>">
                                    <a class="page-link" href="?page=<?=($page-1)?>">Previous</a>
                                </li>
                                <?php for($i = 1; $i <= $totalPages; $i++): ?>
                                    <li class="page-item <?=($page == $i) ? 'active' : ''?>">
                                        <a class="page-link" href="?page=<?=$i?>"><?=$i?></a>
                                    </li>
                                <?php endfor; ?>
                                <li class="page-item <?=($page >= $totalPages) ? 'disabled' : ''?>">
                                    <a class="page-link" href="?page=<?=($page+1)?>">Next</a>
                                </li>
                            </ul>
                        </nav>
                        <?php endif; ?>
                    </div>
                    <?php } else { ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h5>No Tasks Yet</h5>
                        <p>Create your first task to get started</p>
                    </div>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const taskIdInput = document.querySelector('input[name="task_id"]');
const taskId = taskIdInput ? taskIdInput.value : 0;
const editFileIdInput = document.getElementById('edit_file_id');
const editFileId = editFileIdInput ? editFileIdInput.value : null;

let allFiles = []; 
let filesByDate = {}; 

function populateFiles(files, groupByDate = false, selectFileId = null) {
    const fileSelect = document.getElementById('file_id');
    const fileCount = document.getElementById('file_count');
    fileSelect.innerHTML = '<option value="">Select File</option>';
    
    if (!files || files.length === 0) {
        fileSelect.innerHTML = '<option value="">No files available</option>';
        fileSelect.disabled = true;
        fileCount.textContent = '';
        return;
    }
    
    if (groupByDate && Object.keys(filesByDate).length > 0) {
        const dates = Object.keys(filesByDate).sort().reverse();
        dates.forEach(date => {
            const optgroup = document.createElement('optgroup');
            const dateObj = new Date(date);
            optgroup.label = dateObj.toLocaleDateString('en-US', { weekday: 'short', year: 'numeric', month: 'short', day: 'numeric' });
            filesByDate[date].forEach(file => {
                const option = document.createElement('option');
                option.value = file.id;
                option.textContent = file.input_file;
                optgroup.appendChild(option);
            });
            fileSelect.appendChild(optgroup);
        });
    } else {
        files.forEach(file => {
            const option = document.createElement('option');
            option.value = file.id;
            option.textContent = file.input_file;
            if (file.formatted_date) option.textContent += ' (' + file.formatted_date + ')';
            fileSelect.appendChild(option);
        });
    }
    
    fileSelect.disabled = false;
    fileCount.textContent = `(${files.length} file${files.length !== 1 ? 's' : ''} available)`;
    
    // Select the file if we're in edit mode
    if (selectFileId) {
        fileSelect.value = selectFileId;
        if (!fileSelect.value) {
            console.warn('File ID ' + selectFileId + ' not found in the loaded files');
        }
    }
}

function loadFiles(projectId, selectedDate = '', fileIdToSelect = null) {
    const fileSelect = document.getElementById('file_id');
    const fileCount = document.getElementById('file_count');
    fileSelect.innerHTML = '<option value="">Loading...</option>';
    fileSelect.disabled = true;
    fileCount.textContent = '';
    
    if (!projectId) {
        fileSelect.innerHTML = '<option value="">Select Project First</option>';
        return;
    }
    
    let url = 'get_project_files.php?projects_id=' + projectId;
    if (taskId) url += '&task_id=' + taskId;
    if (selectedDate) url += '&selected_date=' + selectedDate;
    
    fetch(url)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.files) {
                allFiles = data.files;
                filesByDate = data.filesByDate || {};
                const groupByDate = !selectedDate && Object.keys(filesByDate).length > 1;
                populateFiles(data.files, groupByDate, fileIdToSelect);
            } else {
                const errorMsg = data.error || 'No files available';
                fileSelect.innerHTML = '<option value="">' + errorMsg + '</option>';
                fileSelect.disabled = true;
                fileCount.textContent = '';
            }
        })
        .catch(error => {
            console.error('Error loading files:', error);
            fileSelect.innerHTML = '<option value="">Error loading files</option>';
            fileSelect.disabled = true;
            fileCount.textContent = '';
        });
}

document.getElementById('projects_id').addEventListener('change', function() {
    const projectId = this.value;
    const dateFilter = document.getElementById('file_date_filter');
    if (dateFilter) dateFilter.value = '';
    
    // Don't pass editFileId when user manually changes project
    loadFiles(projectId);
});

const dateFilterInput = document.getElementById('file_date_filter');
if (dateFilterInput) {
    dateFilterInput.addEventListener('change', function() {
        const projectId = document.getElementById('projects_id').value;
        const selectedDate = this.value;
        if (projectId) {
            // Pass editFileId in case it's still relevant after date filtering
            loadFiles(projectId, selectedDate, editFileId);
        }
    });
}

window.addEventListener('DOMContentLoaded', function() {
    const projectSelect = document.getElementById('projects_id');
    
    // If editing, load files with the selected file ID
    if (projectSelect.value && editFileId) {
        loadFiles(projectSelect.value, '', editFileId);
    } else if (projectSelect.value) {
        loadFiles(projectSelect.value);
    }
    
    const dueDateInput = document.querySelector('input[name="due_date"]');
    if (dueDateInput && !dueDateInput.value) {
        const today = new Date().toISOString().split('T')[0];
        dueDateInput.min = today;
    }
    
    const fileFilterInput = document.getElementById('file_date_filter');
    if (fileFilterInput) {
        const today = new Date();
        const pastDate = new Date();
        pastDate.setMonth(today.getMonth() - 6); 
        fileFilterInput.max = today.toISOString().split('T')[0];
        fileFilterInput.min = pastDate.toISOString().split('T')[0];
    }
});

document.querySelector('form').addEventListener('submit', function(e) {
    const fileSelect = document.getElementById('file_id');
    if (!fileSelect.value || fileSelect.value === '') {
        e.preventDefault();
        alert('Please select a file before submitting the form.');
        fileSelect.focus();
        return false;
    }
});
</script>
</body>
</html>