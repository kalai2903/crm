<?php
session_start();
require 'config.php';
requireLogin();

$id=$_SESSION['user_id'];

$tasks=$conn->query("SELECT * FROM tasks WHERE assigned_to=$id ORDER BY id DESC");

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
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: #f8f9fa;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            color: #212529;
        }
        
        /* Navbar */
        .navbar-custom {
            background: #fff;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            padding: 1rem 0;
        }
        
        .navbar-custom .navbar-brand {
            color: #212529;
            font-weight: 600;
            font-size: 1.25rem;
        }
        
        .navbar-custom .navbar-brand i {
            color: #0d6efd;
        }
        
        .navbar-custom .user-info {
            color: #6c757d;
            font-size: 0.9rem;
            margin-right: 1rem;
        }
        
        .navbar-custom .btn-logout {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            color: #495057;
            padding: 0.5rem 1rem;
            border-radius: 0.375rem;
            font-size: 0.875rem;
            transition: all 0.2s;
        }
        
        .navbar-custom .btn-logout:hover {
            background: #e9ecef;
            border-color: #adb5bd;
        }
        
        /* Container */
        .main-container {
            padding: 2rem 1.5rem;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        /* Statistics Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.25rem;
            margin-bottom: 2rem;
        }
        
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
            }
        }
        
        @media (max-width: 576px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .stat-card {
            background: #fff;
            border-radius: 0.5rem;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border: 1px solid #e9ecef;
            transition: all 0.2s;
        }
        
        .stat-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .stat-card .stat-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.75rem;
        }
        
        .stat-card .stat-label {
            color: #6c757d;
            font-size: 0.875rem;
            font-weight: 500;
            white-space: nowrap;
        }
        
        .stat-card .stat-icon {
            width: 40px;
            height: 40px;
            border-radius: 0.375rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.125rem;
        }
        
        .stat-card.total .stat-icon {
            background: #e7f1ff;
            color: #0d6efd;
        }
        
        .stat-card.completed .stat-icon {
            background: #d1e7dd;
            color: #198754;
        }
        
        .stat-card.progress .stat-icon {
            background: #fff3cd;
            color: #ffc107;
        }
        
        .stat-card.pending .stat-icon {
            background: #f8d7da;
            color: #dc3545;
        }
        
        .stat-card .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #212529;
        }
        
        /* Card */
        .card-custom {
            background: #fff;
            border-radius: 0.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border: 1px solid #e9ecef;
        }
        
        .card-header-custom {
            padding: 1.25rem;
            border-bottom: 1px solid #e9ecef;
        }
        
        .card-header-custom h4 {
            margin: 0;
            font-size: 1.125rem;
            font-weight: 600;
            color: #212529;
        }
        
        .card-body-custom {
            padding: 1.5rem;
        }
        
        /* Task Card */
        .task-card {
            background: #fff;
            border: 1px solid #e9ecef;
            border-radius: 0.5rem;
            padding: 1.5rem;
            margin-bottom: 1.25rem;
            transition: all 0.2s;
        }
        
        .task-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .task-card:last-child {
            margin-bottom: 0;
        }
        
        .task-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
            gap: 1rem;
        }
        
        .task-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: #212529;
            margin: 0 0 0.5rem 0;
        }
        
        .task-description {
            color: #6c757d;
            font-size: 0.9375rem;
            margin-bottom: 1rem;
            line-height: 1.5;
        }
        
        .task-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 1.25rem;
            margin-bottom: 1rem;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
            color: #6c757d;
        }
        
        .meta-item i {
            color: #0d6efd;
        }
        
        /* Badges */
        .badge-priority {
            padding: 0.375rem 0.625rem;
            border-radius: 0.25rem;
            font-weight: 500;
            font-size: 0.75rem;
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
        }
        
        .badge-priority.low {
            background: #cfe2ff;
            color: #084298;
        }
        
        .badge-priority.medium {
            background: #fff3cd;
            color: #664d03;
        }
        
        .badge-priority.high {
            background: #f8d7da;
            color: #842029;
        }
        
        .current-status {
            padding: 0.5rem 0.875rem;
            border-radius: 0.375rem;
            font-weight: 500;
            font-size: 0.8125rem;
            white-space: nowrap;
        }
        
        .current-status.pending {
            background: #f8d7da;
            color: #842029;
        }
        
        .current-status.inprogress {
            background: #fff3cd;
            color: #664d03;
        }
        
        .current-status.completed {
            background: #d1e7dd;
            color: #0f5132;
        }
        
        /* Status Update Form */
        .status-update-form {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 0.375rem;
            margin-top: 1rem;
        }
        
        .status-update-form form {
            display: flex;
            gap: 0.75rem;
            align-items: center;
        }
        
        .form-select {
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
            padding: 0.625rem 0.75rem;
            font-size: 0.9375rem;
            flex: 1;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        
        .form-select:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.2rem rgba(13,110,253,0.15);
            outline: none;
        }
        
        .btn-update {
            background: #198754;
            border: none;
            color: white;
            padding: 0.625rem 1.25rem;
            border-radius: 0.375rem;
            font-weight: 500;
            font-size: 0.9375rem;
            white-space: nowrap;
            transition: background 0.2s;
        }
        
        .btn-update:hover {
            background: #157347;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 1rem;
            color: #6c757d;
        }
        
        .empty-state i {
            font-size: 3.5rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        .empty-state h5 {
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
            color: #495057;
        }
        
        .empty-state p {
            margin: 0;
        }
        
        /* Responsive Adjustments */
        @media (max-width: 768px) {
            .main-container {
                padding: 1rem;
            }
            
            .stat-card {
                padding: 1rem;
            }
            
            .stat-card .stat-number {
                font-size: 1.5rem;
            }
            
            .card-header-custom, .card-body-custom {
                padding: 1rem;
            }
            
            .task-card {
                padding: 1rem;
            }
            
            .task-header {
                flex-direction: column;
            }
            
            .task-title {
                font-size: 1rem;
            }
            
            .task-meta {
                gap: 0.75rem;
            }
            
            .status-update-form form {
                flex-direction: column;
            }
            
            .btn-update {
                width: 100%;
            }
        }
        
        @media (max-width: 576px) {
            .navbar-custom .user-info {
                display: none;
            }
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-custom">
    <div class="container-fluid px-3 px-md-4">
        <a class="navbar-brand" href="#">
            <i class="fas fa-tasks me-2"></i>Task Manager
        </a>
        <div class="d-flex align-items-center">
            <span class="user-info">
                <i class="fas fa-user me-1"></i>My Dashboard
            </span>
            <a href="logout.php" class="btn btn-logout">
                <i class="fas fa-sign-out-alt me-2"></i>Logout
            </a>
        </div>
    </div>
</nav>

<div class="main-container">
    
    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card total">
            <div class="stat-header">
                <span class="stat-label">Total Tasks</span>
                <div class="stat-icon">
                    <i class="fas fa-clipboard-list"></i>
                </div>
            </div>
            <div class="stat-number"><?=$totalTasks?></div>
        </div>
        
        <div class="stat-card completed">
            <div class="stat-header">
                <span class="stat-label">Completed</span>
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>
            <div class="stat-number"><?=$completedTasks?></div>
        </div>
        
        <!-- <div class="stat-card progress">
            <div class="stat-header">
                <span class="stat-label">In Progress</span>
                <div class="stat-icon">
                    <i class="fas fa-hourglass-half"></i>
                </div>
            </div>
            <div class="stat-number"><?=$inProgressTasks?></div>
        </div> -->
        
        <div class="stat-card pending">
            <div class="stat-header">
                <span class="stat-label">Pending</span>
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
            <div class="stat-number"><?=$pendingTasks?></div>
        </div>
    </div>

    <!-- Tasks Section -->
    <div class="card-custom">
        <div class="card-header-custom">
            <h4><i class="fas fa-list-check me-2"></i>Your Tasks</h4>
        </div>
        <div class="card-body-custom">
            <?php if($tasks->num_rows > 0){ ?>
                <?php while($t=$tasks->fetch_assoc()){ 
                    $priorityClass = strtolower($t['priority']);
                    $statusClass = strtolower(str_replace(' ', '', $t['status']));
                ?>
                <div class="task-card">
                    <div class="task-header">
                        <div>
                            <h5 class="task-title"><?=$t['title']?></h5>
                            <span class="badge-priority <?=$priorityClass?>">
                                <i class="fas fa-flag"></i><?=$t['priority']?> Priority
                            </span>
                        </div>
                        <span class="current-status <?=$statusClass?>">
                            <?=$t['status']?>
                        </span>
                    </div>
                    
                    <p class="task-description"><?=$t['description']?></p>
                    
                    <div class="task-meta">
                        <div class="meta-item">
                            <i class="far fa-calendar"></i>
                            <span>Due: <?=date('M d, Y', strtotime($t['due_date']))?></span>
                        </div>
                        <div class="meta-item">
                            <i class="far fa-clock"></i>
                            <span>Created: <?=date('M d, Y', strtotime($t['created_at']))?></span>
                        </div>
                    </div>
                    
                    <div class="status-update-form">
                        <form action="update_task_status.php" method="post">
                            <input type="hidden" name="task_id" value="<?=$t['id']?>">
                            
                            <select name="status" class="form-select">
                                <option <?=$t['status']=='Pending'?'selected':''?>>Pending</option>
                                <option <?=$t['status']=='In Progress'?'selected':''?>>In Progress</option>
                                <option <?=$t['status']=='Completed'?'selected':''?>>Completed</option>
                            </select>
                            
                            <button class="btn btn-update" type="submit">
                                <i class="fas fa-check me-2"></i>Update Status
                            </button>
                        </form>
                    </div>
                </div>
                <?php } ?>
            <?php } else { ?>
                <div class="empty-state">
                    <i class="fas fa-tasks"></i>
                    <h5>No Tasks Assigned</h5>
                    <p>You don't have any tasks assigned yet. Check back later!</p>
                </div>
            <?php } ?>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>