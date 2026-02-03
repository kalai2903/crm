<?php
session_start();
$_SESSION['user_id'] = $_SESSION['user_id'] ?? 1;

$pdo = new PDO(
    "mysql:host=localhost;dbname=crm_dashboard;charset=utf8mb4",
    "root",
    "Admin@123",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$success = false;
$error = '';
$project = null;

// Get project ID from URL
$project_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$project_id) {
    header("Location: project.php");
    exit;
}

// Fetch project data
try {
    $stmt = $pdo->prepare("
        SELECT p.*, c.category_name 
        FROM projects p
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE p.id = ?
    ");
    $stmt->execute([$project_id]);
    $project = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$project) {
        header("Location: project.php");
        exit;
    }
} catch (Exception $e) {
    $error = "Error fetching project: " . $e->getMessage();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $project_name = $_POST['project_name'] ?? '';
        $category_id  = $_POST['category_id'] ?? '';
        $user_id      = $_SESSION['user_id'];

        if (empty($project_name) || empty($category_id)) {
            throw new Exception("Required fields missing");
        }

        $stmt = $pdo->prepare("
            UPDATE projects 
            SET project_name = ?, 
                category_id = ?, 
                updated_on = NOW(), 
                updated_by = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $project_name,
            $category_id,
            $user_id,
            $project_id
        ]);

        header("Location: project.php?updated=1");
        exit;

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Project - TERAMED</title>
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

        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-error {
            background: #fee2e2;
            border: 1px solid #ef4444;
            color: #991b1b;
        }

        .form-container {
            background: #ffffff;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .form-section {
            margin-bottom: 40px;
        }

        .section-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f5f9;
        }

        .section-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
        }

        .section-header h2 {
            font-size: 20px;
            font-weight: 700;
            color: #1e293b;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group label {
            font-size: 13px;
            color: #64748b;
            font-weight: 600;
        }

        .form-group label .required {
            color: #ef4444;
            margin-left: 3px;
        }

        .form-control {
            padding: 12px 15px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            color: #1e293b;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 30px;
            padding-top: 30px;
            border-top: 2px solid #f1f5f9;
        }

        @media (max-width: 1024px) {
            .form-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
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
                <h1>Edit Project</h1>
                <p>Update project information below</p>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-container">
                <div class="form-section">
                    <div class="section-header">
                        <div class="section-icon">
                            <i class="fas fa-briefcase"></i>
                        </div>
                        <h2>Project Information</h2>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Project ID</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($project['id']); ?>" readonly>
                        </div>

                        <div class="form-group">
                            <label>Project Name <span class="required">*</span></label>
                            <select name="project_name" id="project_name" class="form-control"
                                onchange="updateCategory()" required>
                                <option value="">Select project</option>
                                <option value="Straive" <?php echo $project['project_name'] == 'Straive' ? 'selected' : ''; ?>>Straive</option>
                                <option value="Head and Tail" <?php echo $project['project_name'] == 'Head and Tail' ? 'selected' : ''; ?>>Head and Tail</option>
                                <option value="APDF conversion" <?php echo $project['project_name'] == 'APDF conversion' ? 'selected' : ''; ?>>PDF conversion</option>
                                <option value="VLC" <?php echo $project['project_name'] == 'VLC' ? 'selected' : ''; ?>>VLC</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Category Name</label>
                            <input type="text" id="category_name" class="form-control" 
                                   value="<?php echo htmlspecialchars($project['category_name']); ?>" readonly>
                        </div>

                        <div class="form-group">
                            <label>Category ID</label>
                            <input type="text" name="category_id" id="category_id" class="form-control" 
                                   value="<?php echo htmlspecialchars($project['category_id']); ?>" readonly>
                        </div>

                        <div class="form-group">
                            <label>Created On</label>
                            <input type="text" class="form-control" 
                                   value="<?php echo date('d M Y, h:i A', strtotime($project['created_on'])); ?>" readonly>
                        </div>

                        <div class="form-group">
                            <label>Last Updated</label>
                            <input type="text" class="form-control" 
                                   value="<?php echo date('d M Y, h:i A', strtotime($project['updated_on'])); ?>" readonly>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="project.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i>
                        Cancel
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        Update Project
                    </button>
                </div>
            </div>
        </form>
    </main>

    <script>
        const projectCategoryMap = {
            "Straive": { id: 1, name: "XML" },
            "Head and Tail": { id: 2, name: "XML" },
            "APDF conversion": { id: 3, name: "PDF" },
            "VLC": { id: 4, name: "WORD" }
        };

        function updateCategory() {
            const project = document.getElementById("project_name").value;

            if (projectCategoryMap[project]) {
                document.getElementById("category_id").value =
                    projectCategoryMap[project].id;
                document.getElementById("category_name").value =
                    projectCategoryMap[project].name;
            } else {
                document.getElementById("category_id").value = "";
                document.getElementById("category_name").value = "";
            }
        }
    </script>
</body>

</html>