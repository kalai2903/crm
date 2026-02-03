<?php
session_start();
require 'config.php';
requireLogin();

header('Content-Type: application/json');

$response = ['success' => false, 'files' => [], 'AfilesByDate' => []];

try {
    if (!isset($_GET['projects_id']) || empty($_GET['projects_id'])) {
        $response['error'] = 'Project ID is required';
        echo json_encode($response);
        exit;
    }

    $projectId = (int)$_GET['projects_id'];
    $taskId = isset($_GET['task_id']) ? (int)$_GET['task_id'] : 0;
    $selectedDate = isset($_GET['selected_date']) ? $_GET['selected_date'] : '';

    // Base query to get files from project_incoming_files table
    // Using created_on column instead of upload_date
    $query = "SELECT id, input_file, created_on 
              FROM project_incoming_files 
              WHERE project_id = " . $projectId;

    // Add date filter if provided
    if (!empty($selectedDate)) {
        $query .= " AND DATE(created_on) = '" . $conn->real_escape_string($selectedDate) . "'";
    }

    // Exclude files already assigned to active tasks (except current task if editing)
    $query .= " AND id NOT IN (
        SELECT file_id 
        FROM tasks 
        WHERE projects_id = " . $projectId . " 
        AND status != 'Completed'";

    if ($taskId > 0) {
        $query .= " AND id != " . $taskId;
    }

    $query .= ")";

    $query .= " ORDER BY created_on DESC, input_file ASC";

    $result = $conn->query($query);

    if (!$result) {
        $response['error'] = 'Database query failed: ' . $conn->error;
        echo json_encode($response);
        exit;
    }

    if ($result->num_rows > 0) {
        $files = [];
        $filesByDate = [];
        
        while ($row = $result->fetch_assoc()) {
            // Format the date
            $createdOn = $row['created_on'];
            if ($createdOn) {
                $dateObj = new DateTime($createdOn);
                $formattedDate = $dateObj->format('M d, Y');
                $dateKey = $dateObj->format('Y-m-d');
            } else {
                $formattedDate = 'No date';
                $dateKey = 'no-date';
            }
            
            $fileData = [
                'id' => $row['id'],
                'input_file' => $row['input_file'],
                'created_on' => $createdOn,
                'formatted_date' => $formattedDate
            ];
            
            $files[] = $fileData;
            
            // Group by date
            if (!isset($filesByDate[$dateKey])) {
                $filesByDate[$dateKey] = [];
            }
            $filesByDate[$dateKey][] = $fileData;
        }
        
        $response['success'] = true;
        $response['files'] = $files;
        $response['filesByDate'] = $filesByDate;
    } else {
        $response['error'] = 'No available files found for this project';
    }

} catch (Exception $e) {
    $response['error'] = 'Exception occurred: ' . $e->getMessage();
}

echo json_encode($response);
?>