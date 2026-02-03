<?php
session_start();
require 'config.php';
requireLogin();

// Check if task ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: tl_dashboard.php?error=invalid_task");
    exit;
}

$taskId = (int)$_GET['id'];
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

// Delete the task
$deleteQuery = "DELETE FROM tasks WHERE id = $taskId";

if ($conn->query($deleteQuery)) {
    // Success
    header("Location: tl_dashboard.php?page=$page&success=task_deleted");
    exit;
} else {
    // Error
    error_log("Task deletion error: " . $conn->error);
    header("Location: tl_dashboard.php?page=$page&error=db_error");
    exit;
}
?>