<?php
session_start();
require 'config.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get and sanitize form data
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $projects_id = (int)($_POST['projects_id'] ?? 0);
    $file_id = trim($_POST['file_id'] ?? '');
    $assigned_to = (int)($_POST['assigned_to'] ?? 0);
    $priority = trim($_POST['priority'] ?? 'Medium');
    $due_date = trim($_POST['due_date'] ?? '');
    
    // Validation
    if (empty($title)) {
        header("Location: tl_dashboard.php?error=missing_title");
        exit;
    }
    
    if (empty($description)) {
        header("Location: tl_dashboard.php?error=missing_description");
        exit;
    }
    
    if ($projects_id <= 0) {
        header("Location: tl_dashboard.php?error=missing_project");
        exit;
    }
    
    if (empty($file_id)) {
        header("Location: tl_dashboard.php?error=missing_file");
        exit;
    }
    
    if ($assigned_to <= 0) {
        header("Location: tl_dashboard.php?error=missing_operator");
        exit;
    }
    
    if (empty($due_date)) {
        header("Location: tl_dashboard.php?error=missing_due_date");
        exit;
    }
    
    // Verify that the file belongs to the selected project
    $fileCheckQuery = "SELECT id FROM project_incoming_files WHERE id = ? AND project_id = ?";
    $fileCheckStmt = $conn->prepare($fileCheckQuery);
    $fileCheckStmt->bind_param("si", $file_id, $projects_id);
    $fileCheckStmt->execute();
    $fileCheckResult = $fileCheckStmt->get_result();
    
    if ($fileCheckResult->num_rows === 0) {
        header("Location: tl_dashboard.php?error=invalid_file");
        exit;
    }
    
    // Check if the file is already assigned to another active task
    $assignmentCheckQuery = "SELECT tasks.id, users.username 
                            FROM tasks 
                            JOIN users ON tasks.assigned_to = users.id 
                            WHERE tasks.file_id = ? 
                            AND tasks.status != 'Completed'";
    $assignmentCheckStmt = $conn->prepare($assignmentCheckQuery);
    $assignmentCheckStmt->bind_param("s", $file_id);
    $assignmentCheckStmt->execute();
    $assignmentCheckResult = $assignmentCheckStmt->get_result();
    
    if ($assignmentCheckResult->num_rows > 0) {
        $existingAssignment = $assignmentCheckResult->fetch_assoc();
        header("Location: tl_dashboard.php?error=file_already_assigned&assigned_to=" . urlencode($existingAssignment['username']));
        exit;
    }
    
    // Insert the task
    $insertQuery = "INSERT INTO tasks (title, description, projects_id, file_id, assigned_to, priority, status, due_date, created_on) 
                    VALUES (?, ?, ?, ?, ?, ?, 'Pending', ?, NOW())";
    
    $insertStmt = $conn->prepare($insertQuery);
    
    if (!$insertStmt) {
        header("Location: tl_dashboard.php?error=db_error");
        exit;
    }
    
    // CORRECTED BIND PARAM: "ssisiss" (7 chars for 7 variables)
    // s - title
    // s - description
    // i - projects_id
    // s - file_id
    // i - assigned_to
    // s - priority
    // s - due_date
    $insertStmt->bind_param("ssisiss", $title, $description, $projects_id, $file_id, $assigned_to, $priority, $due_date);
    
    if ($insertStmt->execute()) {
        header("Location: tl_dashboard.php?success=1");
        exit;
    } else {
        error_log("Insert failed: " . $insertStmt->error);
        header("Location: tl_dashboard.php?error=db_error");
        exit;
    }
} else {
    header("Location: tl_dashboard.php");
    exit;
}
?>