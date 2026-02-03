<?php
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

// 1. Get Project Data
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
$stmt->execute([$id]);
$project = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$project) {
    die("Project not found.");
}

// 2. Fetch Dropdown Data (Categories, Subcategories, and Users)
$categories = $pdo->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);
$subcategories = $pdo->query("SELECT * FROM subcategories")->fetchAll(PDO::FETCH_ASSOC);

// Assuming your users table is named 'users' with 'id' and 'username' columns
// If your column names are different (e.g., 'user_id'), please adjust below
$users = $pdo->query("SELECT id, username FROM users ORDER BY username ASC")->fetchAll(PDO::FETCH_ASSOC);

// 3. Handle Update Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $project_name = $_POST['project_name'];
    $category_id = $_POST['category_id'];
    $subcategory_id = $_POST['subcategory_id'];
    $updated_by_id = $_POST['updated_by']; // Takes the ID from the dropdown

    try {
        $updateSql = "UPDATE projects SET 
                        project_name = :name, 
                        category_id = :cat, 
                        subcategory_id = :sub, 
                        updated_by = :up_by,
                        updated_on = NOW() 
                      WHERE id = :id";
        
        $updateStmt = $pdo->prepare($updateSql);
        $success = $updateStmt->execute([
            ':name' => $project_name,
            ':cat' => $category_id,
            ':sub' => $subcategory_id,
            ':up_by' => $updated_by_id, // Now a dynamic Integer ID
            ':id' => $id
        ]);

        if ($success) {
            header("Location: project.php?updated=1");
            exit;
        }
    } catch (PDOException $e) {
        // This will catch the 1366 error if the ID is still somehow not an integer
        die("Update failed: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Project - HR System</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; background: #f8fafc; padding: 40px; }
        .form-card { 
            background: white; 
            padding: 30px; 
            border-radius: 16px; 
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            max-width: 600px;
            margin: auto;
        }
        .btn-primary { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            border: none;
            padding: 12px 25px;
            font-weight: 600;
        }
        .back-link { text-decoration: none; color: #64748b; margin-bottom: 20px; display: inline-block; transition: 0.3s; }
        .back-link:hover { color: #667eea; }
        .form-label { font-weight: 600; color: #475569; font-size: 14px; }
    </style>
</head>
<body>

<div class="container">
    <a href="project.php" class="back-link">
        <i class="fas fa-arrow-left"></i> Back to Project List
    </a>
    
    <div class="form-card">
        <h2 class="mb-2">Edit Project Details</h2>
        <p class="text-muted mb-4">Update record for ID: #<?php echo $id; ?></p>
        
        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Project Name</label>
                <input type="text" name="project_name" class="form-control" 
                       value="<?php echo htmlspecialchars($project['project_name']); ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Category</label>
                <select name="category_id" class="form-select" required>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['category_id']; ?>" 
                            <?php echo ($cat['category_id'] == $project['category_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['category_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Subcategory</label>
                <select name="subcategory_id" class="form-select" required>
                    <?php foreach ($subcategories as $sub): ?>
                        <option value="<?php echo $sub['id']; ?>" 
                            <?php echo ($sub['id'] == $project['subcategory_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($sub['subcategory_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-4">
                <label class="form-label">Assign Editor (User ID)</label>
                <select name="updated_by" class="form-select" required>
                    <option value="">Select User</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?php echo $user['id']; ?>" 
                            <?php echo ($user['id'] == $project['updated_by']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($user['username']); ?> (ID: <?php echo $user['id']; ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">Select the user responsible for this update.</div>
            </div>

            <hr class="my-4">
            
            <div class="d-flex justify-content-end gap-2">
                <a href="project.php" class="btn btn-light border">Cancel</a>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

</body> 
</html>