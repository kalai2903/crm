<?php
session_start();
require 'config.php';
requireLogin();

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $task_id = (int)$_POST['task_id'];
    $status = $conn->real_escape_string($_POST['status']);
    $user_id = $_SESSION['user_id'];
    $page = isset($_POST['page']) ? (int)$_POST['page'] : 1;
    
    // Verify that this task is assigned to the current user
    $verify = $conn->query("SELECT id FROM tasks WHERE id = $task_id AND assigned_to = $user_id");
    
    if($verify && $verify->num_rows > 0) {
        $sql = "UPDATE tasks SET status = '$status' WHERE id = $task_id AND assigned_to = $user_id";
        
        if($conn->query($sql)) {
            header("Location: user_dashboard.php?success=1&page=$page");
        } else {
            header("Location: user_dashboard.php?error=1&page=$page");
        }
    } else {
        // Unauthorized access attempt
        header("Location: user_dashboard.php?error=1&page=$page");
    }
} else {
    header('Location: user_dashboard.php');
}
?>