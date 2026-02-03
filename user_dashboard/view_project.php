<?php
$pdo = new PDO(
    "mysql:host=localhost;dbname=crm_dashboard;charset=utf8mb4",
    "root",
    "Admin@123",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$project_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$project_id) {
    header("Location: project.php");
    exit;
}

// Fetch project details with all related information
try {
    $stmt = $pdo->prepare("
        SELECT 
            p.*,
            c.category_name,
            u1.username as created_by_name,
            u1.email_id as created_by_email,
            u2.username as updated_by_name,
            u2.email_id as updated_by_email
        FROM projects p
        LEFT JOIN categories c ON p.category_id = c.category_id
        LEFT JOIN users u1 ON p.created_by = u1.id
        LEFT JOIN users u2 ON p.updated_by = u2.id
        WHERE p.id = ?
    ");
    $stmt->execute([$project_id]);
    $project = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$project) {
        header("Location: project.php");
        exit;
    }
} catch (Exception $e) {
    die("Error fetching project: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Project - TERAMED</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            max-width: 1400px;
            margin: 0 auto;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #667eea;
            text-decoration: none;
            font-size: 15px;
            font-weight: 500;
            margin-bottom: 25px;
            transition: all 0.2s ease;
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

        .btn-secondary {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
        }

        .btn-secondary:hover {
            background: #e2e8f0;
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

        .project-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 16px;
            padding: 40px;
            margin-bottom: 30px;
            color: white;
            box-shadow: 0 4px 20px rgba(102, 126, 234, 0.3);
        }

        .project-header h1 {
            font-size: 32px;
            margin-bottom: 10px;
        }

        .project-meta {
            display: flex;
            gap: 30px;
            font-size: 14px;
            opacity: 0.9;
        }

        .project-meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 20px;
        }

        .detail-card {
            background: #ffffff;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .detail-section {
            margin-bottom: 30px;
        }

        .detail-section:last-child {
            margin-bottom: 0;
        }

        .section-title {
            font-size: 16px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title i {
            width: 32px;
            height: 32px;
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
        }

        .detail-row {
            display: grid;
            grid-template-columns: 180px 1fr;
            padding: 15px 0;
            border-bottom: 1px solid #f1f5f9;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-label {
            font-size: 13px;
            color: #64748b;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .detail-value {
            font-size: 14px;
            color: #1e293b;
            font-weight: 500;
        }

        .badge {
            padding: 6px 14px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            display: inline-block;
        }

        .badge.bg-primary {
            background: #ddd6fe;
            color: #5b21b6;
        }

        .badge.bg-warning {
            background: #fef3c7;
            color: #92400e;
        }

        .badge.bg-info {
            background: #dbeafe;
            color: #1e40af;
        }

        .badge.bg-success {
            background: #d1fae5;
            color: #065f46;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }

        @media (max-width: 768px) {
            .details-grid {
                grid-template-columns: 1fr;
            }

            .project-meta {
                flex-direction: column;
                gap: 10px;
            }

            .top-bar {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
        }
    </style>
</head>

<body>
    <main class="main-content">
        <a href="project.php" class="back-link">
            <i class="fas fa-arrow-left"></i>
            Back to Projects
        </a>

        <div class="top-bar">
            <div class="page-title">
                <h1>Project Details</h1>
                <p>View complete project information</p>
            </div>
            <div style="display: flex; gap: 10px;">
                <a href="edit_project.php?id=<?php echo $project['id']; ?>" class="btn btn-primary">
                    <i class="fas fa-edit"></i>
                    Edit Project
                </a>
            </div>
        </div>

        <div class="project-header">
            <h1><?php echo htmlspecialchars($project['project_name']); ?></h1>
            <div class="project-meta">
                <div class="project-meta-item">
                    <i class="fas fa-hashtag"></i>
                    <span>ID: <?php echo $project['id']; ?></span>
                </div>
                <div class="project-meta-item">
                    <i class="fas fa-layer-group"></i>
                    <span>Category: <?php echo htmlspecialchars($project['category_name']); ?></span>
                </div>
                <div class="project-meta-item">
                    <i class="fas fa-calendar"></i>
                    <span>Created: <?php echo date('d M Y', strtotime($project['created_on'])); ?></span>
                </div>
            </div>
        </div>

        <div class="details-grid">
            <div class="detail-card">
                <div class="detail-section">
                    <div class="section-title">
                        <i class="fas fa-info-circle"></i>
                        Project Information
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Project ID</div>
                        <div class="detail-value">#<?php echo str_pad($project['id'], 4, '0', STR_PAD_LEFT); ?></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Project Name</div>
                        <div class="detail-value"><?php echo htmlspecialchars($project['project_name']); ?></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Category ID</div>
                        <div class="detail-value"><?php echo $project['category_id']; ?></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Category Name</div>
                        <div class="detail-value">
                            <?php
                            $badgeClass = 'bg-primary';
                            if ($project['category_name'] == 'PDF') $badgeClass = 'bg-warning';
                            if ($project['category_name'] == 'WORD') $badgeClass = 'bg-info';
                            ?>
                            <span class="badge <?php echo $badgeClass; ?>">
                                <?php echo htmlspecialchars($project['category_name']); ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="detail-card">
                <div class="detail-section">
                    <div class="section-title">
                        <i class="fas fa-clock"></i>
                        Timeline Information
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Created On</div>
                        <div class="detail-value">
                            <?php echo date('d M Y, h:i A', strtotime($project['created_on'])); ?>
                        </div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Created By</div>
                        <div class="detail-value">
                            <?php echo htmlspecialchars($project['created_by_name'] ?? 'N/A'); ?>
                            <?php if ($project['created_by_email']): ?>
                                <br><small style="color: #64748b;"><?php echo htmlspecialchars($project['created_by_email']); ?></small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Last Updated</div>
                        <div class="detail-value">
                            <?php echo date('d M Y, h:i A', strtotime($project['updated_on'])); ?>
                        </div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Updated By</div>
                        <div class="detail-value">
                            <?php echo htmlspecialchars($project['updated_by_name'] ?? 'N/A'); ?>
                            <?php if ($project['updated_by_email']): ?>
                                <br><small style="color: #64748b;"><?php echo htmlspecialchars($project['updated_by_email']); ?></small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="action-buttons">
            <a href="edit_project.php?id=<?php echo $project['id']; ?>" class="btn btn-primary">
                <i class="fas fa-edit"></i>
                Edit Project
            </a>
            <button onclick="deleteProject(<?php echo $project['id']; ?>)" class="btn btn-danger">
                <i class="fas fa-trash"></i>
                Delete Project
            </button>
        </div>
    </main>

    <script>
        function deleteProject(id) {
            if (!confirm('Are you sure you want to delete this project? This action cannot be undone.')) {
                return;
            }

            fetch('project.php?action=delete', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'id=' + id
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    window.location.href = 'project.php';
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Error deleting project');
                console.error('Error:', error);
            });
        }
    </script>
</body>

</html>