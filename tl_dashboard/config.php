<?php
$conn = new mysqli("localhost","root","Admin@123","crm_dashboard");

if($conn->connect_error){
    die("DB Error");
}

function requireLogin(){
    if(!isset($_SESSION['user_id'])){
        header("Location: login.php");
        exit();
    }
}

function requireRole($role)
{
    if (!isset($_SESSION['role'])) {
        header("Location: ../login.php");
        exit();
    }

    if ($_SESSION['role'] !== $role) {
        header("Location: ../login.php");
        exit();
    }
}
?>
