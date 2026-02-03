<?php
// tl_dashboard.php - Complete Team Leader Dashboard for Project Assignment
session_start();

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

// Handle AJAX requests
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    switch ($_GET['action']) {
        case 'assignProject':
            try {
                $projectId = $_POST['project_id'] ?? 0;
                $userId = $_POST['user_id'] ?? 0;
                $pages = $_POST['pages'] ?? 0;
                $priority = $_POST['priority'] ?? 'normal';
                $notes = $_POST['notes'] ?? '';
                $deadline = $_POST['deadline'] ?? null;
                
                // Get project name
                $stmt = $pdo->prepare("SELECT project_name FROM projects WHERE project_id = ?");
                $stmt->execute([$projectId]);
                $project = $stmt->fetch(PDO::FETCH_ASSOC);
                $projectName = $project['project_name'] ?? 'Unknown Project';
                
                if ($projectId && $userId && $pages) {
                    $pdo->beginTransaction();
                    
                    // Insert assignment
                    $stmt = $pdo->prepare("
                        INSERT INTO project_assignments 
                        (project_id, user_id, assigned_by, project_name, number_of_pages, priority, notes, deadline, assigned_date, status) 
                        VALUES (?, ?, 1, ?, ?, ?, ?, ?, NOW(), 'pending')
                    ");
                    $stmt->execute([$projectId, $userId, $projectName, $pages, $priority, $notes, $deadline]);
                    
                    // Create notification
                    $notifStmt = $pdo->prepare("
                        INSERT INTO notifications 
                        (user_id, type, title, message, related_id, related_type) 
                        VALUES (?, 'assignment', 'New Project Assigned', ?, ?, 'project_assignment')
                    ");
                    $notifMessage = "You have been assigned to '$projectName' - $pages pages";
                    $assignmentId = $pdo->lastInsertId();
                    $notifStmt->execute([$userId, $notifMessage, $assignmentId]);
                    
                    $pdo->commit();
                    echo json_encode(['success' => true, 'message' => 'Project assigned successfully!']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Invalid data provided']);
                }
            } catch (Exception $e) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
            }
            exit;
            
        case 'getProjectDetails':
            $projectId = $_GET['project_id'] ?? 0;
            if ($projectId) {
                $stmt = $pdo->prepare("
                    SELECT p.*, c.category_name,
                    (SELECT COUNT(*) FROM project_assignments WHERE project_id = p.project_id) as assignment_count,
                    (SELECT SUM(number_of_pages) FROM project_assignments WHERE project_id = p.project_id) as assigned_pages
                    FROM projects p
                    LEFT JOIN categories c ON p.category_id = c.category_id
                    WHERE p.project_id = ?
                ");
                $stmt->execute([$projectId]);
                $project = $stmt->fetch(PDO::FETCH_ASSOC);
                echo json_encode($project);
            }
            exit;
            
        case 'updateAssignmentStatus':
            $assignmentId = $_POST['assignment_id'] ?? 0;
            $status = $_POST['status'] ?? '';
            if ($assignmentId && $status) {
                $stmt = $pdo->prepare("UPDATE project_assignments SET status = ?, updated_on = NOW() WHERE assignment_id = ?");
                $stmt->execute([$status, $assignmentId]);
                echo json_encode(['success' => true, 'message' => 'Status updated']);
            }
            exit;
    }
}

// Get statistics
$statsQuery = $pdo->query("
    SELECT 
        (SELECT COUNT(*) FROM projects) as total_projects,
        (SELECT COUNT(*) FROM projects WHERE status = 'active') as active_projects,
        (SELECT COUNT(*) FROM projects WHERE status = 'completed') as completed_projects,
        (SELECT COUNT(*) FROM project_assignments WHERE status IN ('pending', 'in_progress')) as pending_assignments,
        (SELECT COUNT(*) FROM users WHERE role = 'operator' AND status = 'active') as active_operators
");
$stats = $statsQuery->fetch(PDO::FETCH_ASSOC);

// Get all operators
$operatorsQuery = $pdo->query("
    SELECT 
        u.id,
        u.username,
        u.email_id,
        upi.full_name,
        usd.employee_id,
        usd.department,
        usd.designation,
        ow.active_assignments,
        ow.total_pages,
        ow.efficiency_score
    FROM users u
    LEFT JOIN user_personal_info upi ON u.id = upi.user_id
    LEFT JOIN user_salary_details usd ON u.id = usd.user_id
    LEFT JOIN operator_workload ow ON u.id = ow.user_id
    WHERE u.role = 'operator' AND u.status = 'active'
    ORDER BY upi.full_name ASC
");
$operators = $operatorsQuery->fetchAll(PDO::FETCH_ASSOC);

// Get active projects
$projectsQuery = $pdo->query("
    SELECT 
        p.*,
        c.category_name,
        u.username as created_by_name,
        (SELECT COUNT(*) FROM project_assignments WHERE project_id = p.project_id) as assignment_count,
        (SELECT SUM(number_of_pages) FROM project_assignments WHERE project_id = p.project_id) as assigned_pages,
        (SELECT COUNT(*) FROM project_incoming_files WHERE project_id = p.project_id) as files_count
    FROM projects p
    LEFT JOIN categories c ON p.category_id = c.category_id
    LEFT JOIN users u ON p.created_by = u.id
    WHERE p.status IN ('active', 'on_hold')
    ORDER BY 
        CASE p.priority 
            WHEN 'urgent' THEN 1
            WHEN 'high' THEN 2
            WHEN 'normal' THEN 3
            WHEN 'low' THEN 4
        END,
        p.created_on DESC
");
$projects = $projectsQuery->fetchAll(PDO::FETCH_ASSOC);

// Get recent assignments
$assignmentsQuery = $pdo->query("
    SELECT 
        pa.*,
        p.project_name,
        c.category_name,
        u.username as operator_name,
        upi.full_name as operator_full_name,
        usd.employee_id,
        DATEDIFF(pa.deadline, CURDATE()) as days_remaining
    FROM project_assignments pa
    LEFT JOIN projects p ON pa.project_id = p.project_id
    LEFT JOIN categories c ON p.category_id = c.category_id
    LEFT JOIN users u ON pa.user_id = u.id
    LEFT JOIN user_personal_info upi ON u.id = upi.user_id
    LEFT JOIN user_salary_details usd ON u.id = usd.user_id
    ORDER BY pa.assigned_date DESC
    LIMIT 15
");
$recentAssignments = $assignmentsQuery->fetchAll(PDO::FETCH_ASSOC);

// Get priority stats
$priorityStats = $pdo->query("
    SELECT 
        priority,
        COUNT(*) as count
    FROM project_assignments
    WHERE status IN ('pending', 'in_progress')
    GROUP BY priority
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TL Dashboard - Project Assignment System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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
            overflow-y: auto;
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

        .main-content {
            margin-left: 280px;
            padding: 30px;
            min-height: 100vh;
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

        .btn-secondary {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
            margin-left: 10px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #ffffff;
            padding: 25px;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .stat-icon.blue { background: rgba(102, 126, 234, 0.1); color: #667eea; }
        .stat-icon.green { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .stat-icon.orange { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        .stat-icon.purple { background: rgba(139, 92, 246, 0.1); color: #8b5cf6; }
        .stat-icon.cyan { background: rgba(6, 182, 212, 0.1); color: #06b6d4; }

        .stat-label {
            color: #64748b;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
        }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #1e293b;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }

        .card {
            background: #ffffff;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f5f9;
        }

        .card-header h2 {
            font-size: 20px;
            font-weight: 700;
            color: #1e293b;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 8px;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .project-list {
            max-height: 450px;
            overflow-y: auto;
        }

        .project-item {
            padding: 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            margin-bottom: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
        }

        .project-item:hover {
            border-color: #667eea;
            background: #f8fafc;
            transform: translateX(5px);
        }

        .project-item.selected {
            border-color: #667eea;
            background: rgba(102, 126, 234, 0.05);
        }

        .project-priority {
            position: absolute;
            top: 10px;
            right: 10px;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .priority-urgent { background: #fee2e2; color: #991b1b; }
        .priority-high { background: #fed7aa; color: #9a3412; }
        .priority-normal { background: #dbeafe; color: #1e40af; }
        .priority-low { background: #f3f4f6; color: #6b7280; }

        .project-name {
            font-size: 15px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 8px;
            padding-right: 80px;
        }

        .project-meta {
            font-size: 12px;
            color: #64748b;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .project-meta span {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .recent-assignments {
            grid-column: 1 / -1;
        }

        .assignment-table {
            width: 100%;
            border-collapse: collapse;
        }

        .assignment-table thead th {
            background: #f8fafc;
            color: #64748b;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 12px;
            padding: 12px;
            text-align: left;
        }

        .assignment-table tbody td {
            padding: 15px 12px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 14px;
        }

        .assignment-table tbody tr:hover {
            background: #f8fafc;
        }

        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .badge.pending { background: #fef3c7; color: #92400e; }
        .badge.in_progress { background: #dbeafe; color: #1e40af; }
        .badge.completed { background: #d1fae5; color: #065f46; }
        .badge.on_hold { background: #fee2e2; color: #991b1b; }

        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: none;
            align-items: center;
            gap: 12px;
        }

        .alert.success {
            background: #d1fae5;
            border: 1px solid #10b981;
            color: #065f46;
        }

        .alert.error {
            background: #fee2e2;
            border: 1px solid #ef4444;
            color: #991b1b;
        }

        .operator-info {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            color: #64748b;
            margin-top: 5px;
        }

        .workload-indicator {
            width: 100%;
            height: 6px;
            background: #f1f5f9;
            border-radius: 3px;
            overflow: hidden;
            margin-top: 5px;
        }

        .workload-bar {
            height: 100%;
            border-radius: 3px;
            transition: width 0.3s ease;
        }

        .workload-low { background: #10b981; }
        .workload-medium { background: #f59e0b; }
        .workload-high { background: #ef4444; }

        @media (max-width: 1200px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
            .stats-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .main-content {
                margin-left: 0;
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }

        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="logo">
            <h2>TL Dashboard</h2>
            <p>Project Assignment System</p>
        </div>
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="tl_dashboard.php" class="nav-link active">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="tl_projects.php" class="nav-link">
                    <i class="fas fa-briefcase"></i>
                    <span>All Projects</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="tl_operators.php" class="nav-link">
                    <i class="fas fa-users"></i>
                    <span>Operators</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="tl_assignments.php" class="nav-link">
                    <i class="fas fa-tasks"></i>
                    <span>Assignments</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="tl_reports.php" class="nav-link">
                    <i class="fas fa-chart-line"></i>
                    <span>Reports</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link">
                    <i class="fas fa-arrow-left"></i>
                    <span>Back to Main</span>
                </a>
            </li>
        </ul>
    </aside>

    <main class="main-content">
        <div class="top-bar">
            <div class="page-title">
                <h1>Team Leader Dashboard</h1>
                <p>Assign projects to operators and monitor progress</p>
            </div>
            <div>
                <button class="btn btn-secondary" onclick="window.location.reload()">
                    <i class="fas fa-sync-alt"></i>
                    Refresh
                </button>
                <button class="btn btn-primary" onclick="window.location.href='create_project.php'">
                    <i class="fas fa-plus"></i>
                    New Project
                </button>
            </div>
        </div>

        <div id="alertBox" class="alert"></div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon blue">
                        <i class="fas fa-briefcase"></i>
                    </div>
                </div>
                <div class="stat-label">Total Projects</div>
                <div class="stat-value"><?php echo $stats['total_projects']; ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon green">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                <div class="stat-label">Active Projects</div>
                <div class="stat-value"><?php echo $stats['active_projects']; ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon orange">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
                <div class="stat-label">Pending Assignments</div>
                <div class="stat-value"><?php echo $stats['pending_assignments']; ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon purple">
                        <i class="fas fa-tasks"></i>
                    </div>
                </div>
                <div class="stat-label">Completed</div>
                <div class="stat-value"><?php echo $stats['completed_projects']; ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon cyan">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                <div class="stat-label">Active Operators</div>
                <div class="stat-value"><?php echo $stats['active_operators']; ?></div>
            </div>
        </div>

        <div class="content-grid">
            <div class="card">
                <div class="card-header">
                    <h2>Available Projects</h2>
                    <span class="badge in_progress"><?php echo count($projects); ?> Active</span>
                </div>
                <div class="project-list">
                    <?php if (count($projects) > 0): ?>
                        <?php foreach($projects as $project): ?>
                        <div class="project-item" onclick="selectProject(<?php echo $project['project_id']; ?>, '<?php echo htmlspecialchars(addslashes($project['project_name'])); ?>')">
                            <span class="project-priority priority-<?php echo $project['priority'] ?? 'normal'; ?>">
                                <?php echo strtoupper($project['priority'] ?? 'NORMAL'); ?>
                            </span>
                            <div class="project-name">
                                <i class="fas fa-folder" style="color: #667eea; margin-right: 8px;"></i>
                                <?php echo htmlspecialchars($project['project_name']); ?>
                            </div>
                            <div class="project-meta">
                                <span><i class="fas fa-tag"></i> <?php echo htmlspecialchars($project['category_name'] ?? 'N/A'); ?></span>
                                <span><i class="fas fa-file"></i> <?php echo $project['files_count']; ?> Files</span>
                                <span><i class="fas fa-users"></i> <?php echo $project['assignment_count']; ?> Assignments</span>
                                <?php if ($project['deadline']): ?>
                                <span><i class="fas fa-calendar"></i> Due: <?php echo date('M d', strtotime($project['deadline'])); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="text-align: center; color: #64748b; padding: 60px 20px;">
                            <i class="fas fa-inbox" style="font-size: 48px; display: block; margin-bottom: 15px; opacity: 0.5;"></i>
                            No active projects available
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Assign Project</h2>
                    <i class="fas fa-user-plus" style="color: #667eea;"></i>
                </div>
                <form id="assignmentForm" onsubmit="assignProject(event)">
                    <input type="hidden" id="selectedProjectId" name="project_id">
                    <input type="hidden" id="selectedProjectName" name="project_name">
                    
                    <div class="form-group">
                        <label><i class="fas fa-folder"></i> Selected Project</label>
                        <input type="text" class="form-control" id="displayProjectName" readonly placeholder="Click a project to select" style="background: #f8fafc;">
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Select Operator <span style="color: #ef4444;">*</span></label>
                        <select class="form-control" name="user_id" required id="operatorSelect" onchange="updateOperatorInfo(this)">
                            <option value="">Choose an operator...</option>
                            <?php foreach($operators as $operator): 
                                $workload =  $workload = $operator['active_assignments'] ?? 0;
                                $workloadClass = $workload < 3 ? 'low' : ($workload < 6 ? 'medium' : 'high');
                                $workloadPercent = min(100, ($workload / 10) * 100);
                            ?>
                            <option value="<?php echo $operator['id']; ?>" 
                                    data-workload="<?php echo $workload; ?>"
                                    data-pages="<?php echo $operator['total_pages'] ?? 0; ?>"
                                    data-efficiency="<?php echo $operator['efficiency_score'] ?? 0; ?>"
                                    data-name="<?php echo htmlspecialchars($operator['full_name'] ?? $operator['username']); ?>"
                                    data-empid="<?php echo htmlspecialchars($operator['employee_id'] ?? 'N/A'); ?>">
                                <?php echo htmlspecialchars($operator['full_name'] ?? $operator['username']); ?> 
                                (<?php echo $operator['employee_id'] ?? 'N/A'; ?>) - <?php echo $workload; ?> active
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <div id="operatorInfoBox" style="display:none; margin-top: 10px; padding: 10px; background: #f8fafc; border-radius: 8px; font-size: 12px;">
                            <div class="operator-info">
                                <span><i class="fas fa-id-badge"></i> <strong>EMP:</strong> <span id="opEmpId"></span></span>
                                <span><i class="fas fa-tasks"></i> <strong>Active:</strong> <span id="opWorkload"></span></span>
                                <span><i class="fas fa-file-alt"></i> <strong>Pages:</strong> <span id="opPages"></span></span>
                            </div>
                            <div class="workload-indicator">
                                <div class="workload-bar" id="workloadBar" style="width: 0%"></div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-file-alt"></i> Number of Pages <span style="color: #ef4444;">*</span></label>
                        <input type="number" class="form-control" name="pages" required min="1" placeholder="Enter number of pages">
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-exclamation-circle"></i> Priority</label>
                        <select class="form-control" name="priority">
                            <option value="normal">Normal</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                            <option value="low">Low</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-calendar-alt"></i> Deadline</label>
                        <input type="date" class="form-control" name="deadline" min="<?php echo date('Y-m-d'); ?>">
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-sticky-note"></i> Notes (Optional)</label>
                        <textarea class="form-control" name="notes" rows="3" placeholder="Add any special instructions or notes..."></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        <i class="fas fa-check"></i>
                        Assign Project
                    </button>
                </form>
            </div>
        </div>

        <div class="card recent-assignments">
            <div class="card-header">
                <h2>Recent Assignments</h2>
                <span class="badge pending"><?php echo count($recentAssignments); ?> Total</span>
            </div>
            <div style="overflow-x: auto;">
                <table class="assignment-table">
                    <thead>
                        <tr>
                            <th>Project</th>
                            <th>Operator</th>
                            <th>Pages</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Assigned</th>
                            <th>Deadline</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($recentAssignments) > 0): ?>
                            <?php foreach($recentAssignments as $assignment): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($assignment['project_name']); ?></strong><br>
                                    <small style="color: #64748b;"><?php echo htmlspecialchars($assignment['category_name'] ?? 'N/A'); ?></small>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($assignment['operator_full_name'] ?? $assignment['operator_name']); ?></strong><br>
                                    <small style="color: #64748b;">ID: <?php echo htmlspecialchars($assignment['employee_id'] ?? 'N/A'); ?></small>
                                </td>
                                <td><?php echo $assignment['number_of_pages']; ?></td>
                                <td>
                                    <span class="project-priority priority-<?php echo $assignment['priority']; ?>">
                                        <?php echo strtoupper($assignment['priority']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?php echo $assignment['status']; ?>">
                                        <?php echo str_replace('_', ' ', $assignment['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($assignment['assigned_date'])); ?></td>
                                <td>
                                    <?php if ($assignment['deadline']): ?>
                                        <?php 
                                            $daysRemaining = $assignment['days_remaining'];
                                            $deadlineColor = $daysRemaining < 0 ? '#ef4444' : ($daysRemaining < 3 ? '#f59e0b' : '#10b981');
                                        ?>
                                        <span style="color: <?php echo $deadlineColor; ?>; font-weight: 600;">
                                            <?php 
                                                if ($daysRemaining < 0) {
                                                    echo abs($daysRemaining) . ' days overdue';
                                                } elseif ($daysRemaining == 0) {
                                                    echo 'Due today';
                                                } else {
                                                    echo $daysRemaining . ' days left';
                                                }
                                            ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color: #64748b;">No deadline</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <select class="form-control" style="padding: 5px; font-size: 12px;" 
                                            onchange="updateStatus(<?php echo $assignment['assignment_id']; ?>, this.value)">
                                        <option value="pending" <?php echo $assignment['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="in_progress" <?php echo $assignment['status'] == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                        <option value="completed" <?php echo $assignment['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                        <option value="on_hold" <?php echo $assignment['status'] == 'on_hold' ? 'selected' : ''; ?>>On Hold</option>
                                    </select>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center; color: #64748b; padding: 40px;">
                                    <i class="fas fa-inbox" style="font-size: 36px; display: block; margin-bottom: 10px; opacity: 0.5;"></i>
                                    No assignments yet
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script>
        let selectedProjectId = null;

        function selectProject(projectId, projectName) {
            // Remove previous selection
            document.querySelectorAll('.project-item').forEach(item => {
                item.classList.remove('selected');
            });
            
            // Add selection to clicked project
            event.currentTarget.classList.add('selected');
            
            selectedProjectId = projectId;
            document.getElementById('selectedProjectId').value = projectId;
            document.getElementById('selectedProjectName').value = projectName;
            document.getElementById('displayProjectName').value = projectName;
        }

        function updateOperatorInfo(select) {
            const option = select.options[select.selectedIndex];
            if (option.value) {
                const workload = option.dataset.workload;
                const pages = option.dataset.pages;
                const empId = option.dataset.empid;
                
                document.getElementById('opEmpId').textContent = empId;
                document.getElementById('opWorkload').textContent = workload + ' assignments';
                document.getElementById('opPages').textContent = pages + ' pages';
                
                const workloadPercent = Math.min(100, (workload / 10) * 100);
                const workloadBar = document.getElementById('workloadBar');
                workloadBar.style.width = workloadPercent + '%';
                
                if (workload < 3) {
                    workloadBar.className = 'workload-bar workload-low';
                } else if (workload < 6) {
                    workloadBar.className = 'workload-bar workload-medium';
                } else {
                    workloadBar.className = 'workload-bar workload-high';
                }
                
                document.getElementById('operatorInfoBox').style.display = 'block';
            } else {
                document.getElementById('operatorInfoBox').style.display = 'none';
            }
        }

        function assignProject(event) {
            event.preventDefault();
            
            if (!selectedProjectId) {
                showAlert('error', 'Please select a project first!');
                return;
            }
            
            const formData = new FormData(event.target);
            
            $.ajax({
                url: 'tl_dashboard.php?action=assignProject',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        showAlert('success', response.message);
                        event.target.reset();
                        document.getElementById('displayProjectName').value = '';
                        document.getElementById('operatorInfoBox').style.display = 'none';
                        document.querySelectorAll('.project-item').forEach(item => {
                            item.classList.remove('selected');
                        });
                        selectedProjectId = null;
                        setTimeout(() => window.location.reload(), 1500);
                    } else {
                        showAlert('error', response.message);
                    }
                },
                error: function() {
                    showAlert('error', 'An error occurred while assigning the project');
                }
            });
        }

        function updateStatus(assignmentId, status) {
            $.ajax({
                url: 'tl_dashboard.php?action=updateAssignmentStatus',
                type: 'POST',
                data: {
                    assignment_id: assignmentId,
                    status: status
                },
                success: function(response) {
                    if (response.success) {
                        showAlert('success', 'Status updated successfully');
                        setTimeout(() => window.location.reload(), 1000);
                    } else {
                        showAlert('error', 'Failed to update status');
                    }
                },
                error: function() {
                    showAlert('error', 'An error occurred');
                }
            });
        }

        function showAlert(type, message) {
            const alertBox = document.getElementById('alertBox');
            alertBox.className = 'alert ' + type;
            alertBox.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
                <span>${message}</span>
            `;
            alertBox.style.display = 'flex';
            
            setTimeout(() => {
                alertBox.style.display = 'none';
            }, 5000);
        }

        // Auto-hide alerts
        document.addEventListener('DOMContentLoaded', function() {
            const alert = document.getElementById('alertBox');
            if (alert.style.display === 'flex') {
                setTimeout(() => {
                    alert.style.display = 'none';
                }, 5000);
            }
        });
    </script>
</body>
</html>