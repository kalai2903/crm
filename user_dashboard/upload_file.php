<?php
session_start();
include("db_connect.php");

$user_id = $_SESSION['user_id'] ?? 0;

if ($user_id == 0) {
    echo json_encode(["status" => "error", "message" => "User not logged in"]);
    exit;
}

if (!isset($_FILES['file'])) {
    echo json_encode(["status" => "error", "message" => "No file received"]);
    exit;
}

$uploadDir = "uploads/";
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$fileName = time() . "_" . basename($_FILES['file']['name']);
$filePath = $uploadDir . $fileName;

if (move_uploaded_file($_FILES['file']['tmp_name'], $filePath)) {

    $stmt = $pdo->prepare(
        "INSERT INTO project_incoming_files (user_id, input_file)
         VALUES (?, ?)"
    );
    $stmt->execute([$user_id, $fileName]);

    echo json_encode([
        "status" => "success",
        "file" => $fileName
    ]);

} else {
    echo json_encode([
        "status" => "error",
        "message" => "File upload failed"
    ]);
}
