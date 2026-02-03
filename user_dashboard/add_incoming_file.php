<?php
// add_incoming_file.php

$host = 'localhost';
$dbname = 'crm_dashboard';
$username = 'root';
$password = 'Admin@123';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die("DB Connection Failed");
}

$success = false;
$error = '';
$uploadedFileName = '';
$incomingFileId = 'IN-' . date('Ymd') . '-' . rand(100, 999);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $incoming_file_id = trim($_POST['incoming_file_id']);
        $project_id       = trim($_POST['project_id']);
        $number_of_inputs = (int) $_POST['number_of_inputs'];

        if (!$incoming_file_id || !$project_id || $number_of_inputs < 1) {
            throw new Exception("All required fields must be filled");
        }

        if (!isset($_FILES['input_file'])) {
            throw new Exception("No file uploaded");
        }

        if ($_FILES['input_file']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception("File upload error");
        }

        $allowed = ['pdf', 'doc', 'docx', 'txt', 'zip'];
        $fileName = $_FILES['input_file']['name'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed)) {
            throw new Exception("Invalid file type");
        }

        $uploadDir = __DIR__ . '/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $newFileName = uniqid('incoming_', true) . '.' . $ext;
        $filePath = $uploadDir . $newFileName;

        if (!move_uploaded_file($_FILES['input_file']['tmp_name'], $filePath)) {
            throw new Exception("File upload failed");
        }

        $stmt = $pdo->prepare("
            INSERT INTO project_incoming_files
            (incoming_file_id, project_id, input_file, number_of_inputs)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $incoming_file_id,
            $project_id,
            $newFileName,
            $number_of_inputs
        ]);

        $uploadedFileName = $fileName;
        $success = true;

    } catch (Exception $e) {
        $error = $e->getMessage();
        if (isset($filePath) && file_exists($filePath)) {
            unlink($filePath);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Incoming File</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
body {
    background: #f6f7fb;
    font-family: 'Segoe UI', sans-serif;
}
.card {
    border-radius: 18px;
    box-shadow: 0 10px 30px rgba(0,0,0,.1);
}
.file-box {
    border: 3px dashed #ccc;
    padding: 30px;
    text-align: center;
    cursor: pointer;
    border-radius: 12px;
}
.file-box:hover {
    border-color: #667eea;
    background: #f8f9ff;
}
#inputFile {
    opacity: 0;
    position: absolute;
    inset: 0;
}
</style>
</head>

<body>

<div class="container mt-5">
<div class="card">
<div class="card-header text-center bg-primary text-white">
    <h4><i class="fas fa-file-upload"></i> Add Incoming File</h4>
</div>

<div class="card-body">

<form method="POST" enctype="multipart/form-data" id="uploadForm">

<div class="row">
<div class="col-md-6">

<div class="mb-3">
<label class="form-label">Incoming File ID</label>
<input type="text" name="incoming_file_id" class="form-control" readonly value="<?= $incomingFileId ?>">
</div>

<div class="mb-3">
<label class="form-label">Project ID *</label>
<input type="text" name="project_id" class="form-control" required>
</div>

<div class="mb-3">
<label class="form-label">Number of Inputs *</label>
<input type="number" name="number_of_inputs" min="1" class="form-control" required>
</div>

</div>

<div class="col-md-6">
<label class="form-label">Upload File *</label>
<div class="position-relative">
<div class="file-box" id="fileBox">
    <input type="file" name="input_file" id="inputFile" required>
    <i class="fas fa-cloud-upload-alt fa-3x text-primary"></i>
    <p id="fileText">Click or Drag file here</p>
    <small>PDF, DOC, DOCX, TXT, ZIP</small>
</div>
</div>
</div>
</div>

<div class="text-end mt-4">
<button type="submit" class="btn btn-primary px-4">
    <i class="fas fa-save"></i> Submit
</button>
</div>

</form>

</div>
</div>
</div>

<script>
const fileInput = document.getElementById('inputFile');
const fileText = document.getElementById('fileText');

fileInput.addEventListener('change', () => {
    if (fileInput.files[0]) {
        fileText.innerHTML = `<b>${fileInput.files[0].name}</b>`;
    }
});

document.getElementById('uploadForm').addEventListener('submit', () => {
    Swal.fire({
        title: 'Uploading...',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });
});
</script>

<?php if ($success): ?>
<script>
Swal.fire({
    icon: 'success',
    title: 'Upload Successful!',
    html: `
        <b>File:</b> <?= htmlspecialchars($uploadedFileName) ?><br>
        <b>ID:</b> <?= htmlspecialchars($incoming_file_id) ?>
    `,
    confirmButtonColor: '#667eea'
}).then(() => {
    window.location.href = 'employee_incoming_files.php';
});
</script>
<?php endif; ?>

<?php if ($error): ?>
<script>
Swal.fire({
    icon: 'error',
    title: 'Upload Failed',
    text: '<?= htmlspecialchars($error) ?>',
    confirmButtonColor: '#dc3545'
});
</script>
<?php endif; ?>

</body>
</html>
