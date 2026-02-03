<?php
session_start();
require 'config.php';
// requireLogin(); // Ensure this function exists in config.php

// Enable error logging
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: tl_dashboard.php");
    exit();
}

// Get and validate task_id (Primary Key of tasks table is usually int)
$task_id = isset($_POST['task_id']) ? (int)$_POST['task_id'] : 0;
$page = isset($_POST['page']) ? (int)$_POST['page'] : 1;

if (empty($task_id)) {
    header("Location: tl_dashboard.php?error=invalid_task&page=$page");
    exit();
}

// Get form data - Note: file_id is kept as string to support "IN-XXXX" format
$title = isset($_POST['title']) ? trim($_POST['title']) : '';
$description = isset($_POST['description']) ? trim($_POST['description']) : '';
$projects_id = isset($_POST['projects_id']) ? (int)$_POST['projects_id'] : 0;
$file_id = isset($_POST['file_id']) ? trim($_POST['file_id']) : ''; 
$assigned_to = isset($_POST['assigned_to']) ? (int)$_POST['assigned_to'] : 0;
$priority = isset($_POST['priority']) ? trim($_POST['priority']) : 'Medium';
$due_date = isset($_POST['due_date']) ? trim($_POST['due_date']) : '';

// Validation logic... (Title, Desc, etc. - Keep your existing redirects)

// 1. Verify file exists and belongs to project
// Change "i" to "s" because file_id is "IN-XXXX"
$verify_stmt = $conn->prepare("SELECT id, project_id FROM project_incoming_files WHERE id = ?");
$verify_stmt->bind_param("s", $file_id); 
$verify_stmt->execute();
$file_result = $verify_stmt->get_result();

if ($file_result->num_rows === 0) {
    header("Location: tl_dashboard.php?edit=$task_id&error=invalid_file&page=$page");
    exit();
}

$file_data = $file_result->fetch_assoc();
if ($file_data['project_id'] != $projects_id) {
    header("Location: tl_dashboard.php?edit=$task_id&error=project_mismatch&page=$page");
    exit();
}

// 2. Check if file is already assigned to another active task
$check_stmt = $conn->prepare("
    SELECT t.id FROM tasks t 
    WHERE t.file_id = ? AND t.id != ? AND t.status != 'Completed' LIMIT 1
");
$check_stmt->bind_param("si", $file_id, $task_id); // "si" = string, integer
$check_stmt->execute();
if ($check_stmt->get_result()->num_rows > 0) {
    header("Location: tl_dashboard.php?edit=$task_id&error=file_already_assigned&page=$page");
    exit();
}

// 3. Final Update
$update_stmt = $conn->prepare("
    UPDATE tasks 
    SET title = ?, description = ?, projects_id = ?, file_id = ?, assigned_to = ?, priority = ?, due_date = ?
    WHERE id = ?
");

// Binding parameters: s=string, i=int. 
// Format: title(s), desc(s), proj(i), file(s), assigned(i), priority(s), date(s), task_id(i)
$update_stmt->bind_param("ssisissi", 
    $title, 
    $description, 
    $projects_id, 
    $file_id, 
    $assigned_to, 
    $priority, 
    $due_date,
    $task_id
);

if ($update_stmt->execute()) {
    header("Location: tl_dashboard.php?success=1&page=$page");
} else {
    header("Location: tl_dashboard.php?edit=$task_id&error=db_error&page=$page");
}
exit();
?>