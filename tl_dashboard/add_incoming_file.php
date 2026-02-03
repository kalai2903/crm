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

/* FETCH PROJECT LIST */
$projects = $pdo->query(
    "SELECT id, project_name FROM projects ORDER BY project_name ASC"
)->fetchAll();

$success = false;
$error = '';
$uploadedFileName = '';
$incomingFileId = 'IN-' . date('Ymd') . '-' . rand(100, 999);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        $id = trim($_POST['id']);
        $project_id       = trim($_POST['project_id']);
        $custom_file_name = trim($_POST['custom_file_name']);
        // Use null or default values if the fields weren't filled out
$number_of_inputs = !empty($_POST['number_of_inputs']) ? (int)$_POST['number_of_inputs'] : 0;
$input_type       = !empty($_POST['input_type']) ? trim($_POST['input_type']) : 'N/A';

        if (
            !$id ||
            !$project_id ||
            !$custom_file_name ||
            !$input_type ||
            $number_of_inputs < 1
        ) {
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

        $safeFileName = preg_replace("/[^a-zA-Z0-9_-]/", "_", $custom_file_name);

        $newFileName = $safeFileName . '_' . time() . '.' . $ext;

        $filePath = $uploadDir . $newFileName;

        if (!move_uploaded_file($_FILES['input_file']['tmp_name'], $filePath)) {
            throw new Exception("File upload failed");
        }

        /* INSERT DATA */

        $stmt = $pdo->prepare(
            "INSERT INTO project_incoming_files
            (id, project_id, input_file, number_of_inputs, input_type)
            VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            $id,
            $project_id,
            $newFileName,
            $number_of_inputs,
            $input_type
        ]);

        $uploadedFileName = $newFileName;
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


.required {
    color: red;
    font-weight: bold;
}


</style>

</head>

<body>

<div class="container mt-5">

<div class="card">

<!-- HEADER -->

<div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">

<h4 class="mb-0">
<i class="fas fa-file-upload"></i> Add Incoming File
</h4>

<a href="dashboard.php" class="btn btn-light btn-sm">
<i class="fas fa-arrow-left"></i> Back To Dashboard
</a>

</div>

<!-- BODY -->

<div class="card-body">

<form method="POST" enctype="multipart/form-data" id="uploadForm">

<div class="row">

<!-- LEFT SIDE -->

<div class="col-md-6">

<div class="mb-3">
<label class="form-label">Incoming File ID</label>
<input type="text" name="id" class="form-control" readonly value="<?= $incomingFileId ?>">
</div>

<div class="mb-3">
<label class="form-label">Project Name <span class="required">*</span></label>

<select name="project_id" class="form-select" required>
<option value="">-- Select Project --</option>

<?php foreach ($projects as $project): ?>

<option value="<?= $project['id'] ?>">
<?= htmlspecialchars($project['project_name']) ?>
</option>

<?php endforeach; ?>

</select>
</div>

<div class="mb-3">
<label class="form-label">File Name <span class="required">*</span></label>
<input type="text" name="custom_file_name" class="form-control" required>
</div>

<div class="row">

<div class="col-md-6 mb-3">
<label>Number of Inputs <span class="required">*</span></label>
<input type="number" name="number_of_inputs" min="1" class="form-control" required>
</div>

<div class="col-md-6 mb-3">
<label>Type <span class="required">*</span></label>

<select name="input_type" class="form-select" required>
<option value="">Select</option>
<option value="Chapter">Chapter</option>
<option value="Page">Page</option>
<option value="Book">Book</option>
<option value="Article">Article</option>
</select>

</div>

</div>

</div>

<!-- RIGHT SIDE -->

<div class="col-md-6">

<label class="form-label">Upload File <span class="required">*</span></label>

<div class="position-relative">

<div class="file-box">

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
const fileNameInput = document.querySelector('[name="custom_file_name"]');

fileInput.addEventListener('change', () => {

    if (fileInput.files[0]) {

        const originalName =
            fileInput.files[0].name.split('.').slice(0, -1).join('.');

        fileNameInput.value = originalName;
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


document.getElementById('projectSelect').addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    const subcategory = selectedOption.getAttribute('data-subcategory');
    
    const publishingFields = document.getElementById('publishingFields');
    const numInputs = document.getElementById('numInputs');
    const inputType = document.getElementById('inputType');

    if (subcategory === 'Publishing') {
        // Show fields
        publishingFields.classList.remove('d-none');
        numInputs.setAttribute('required', 'required');
        inputType.setAttribute('required', 'required');
    } else {
        // Hide fields
        publishingFields.classList.add('d-none');
        numInputs.removeAttribute('required');
        inputType.removeAttribute('required');
        
        // Clear values so they don't submit accidentally
        numInputs.value = '';
        inputType.value = '';
    }
});
</script>

<?php if ($success): ?>

<script>

Swal.fire({

icon: 'success',
title: 'Upload Successful!',
html: `
<b>File:</b> <?= htmlspecialchars($uploadedFileName) ?><br>
<b>ID:</b> <?= htmlspecialchars($id) ?>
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
