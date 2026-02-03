<?php
date_default_timezone_set('Asia/Kolkata');
session_start();

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome - Teramed</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .welcome-container {
            background: white;
            border-radius: 20px;
            padding: 50px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 600px;
            width: 100%;
            text-align: center;
        }
        
        .success-icon {
            width: 80px;
            height: 80px;
            background: #10b981;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            animation: scaleIn 0.5s ease-out;
        }
        
        .success-icon svg {
            width: 50px;
            height: 50px;
            stroke: white;
            stroke-width: 3;
            fill: none;
        }
        
        h1 {
            color: #1e293b;
            margin-bottom: 15px;
            font-size: 32px;
        }
        
        .user-info {
            background: #f8fafc;
            padding: 20px;
            border-radius: 10px;
            margin: 25px 0;
        }
        
        .user-info p {
            margin: 10px 0;
            color: #475569;
            font-size: 16px;
        }
        
        .user-info strong {
            color: #1e293b;
        }
        
        .role-badge {
            display: inline-block;
            padding: 8px 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 20px;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 14px;
            margin-top: 10px;
        }
        
        .btn {
            display: inline-block;
            padding: 15px 40px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            margin: 10px;
            transition: transform 0.3s ease;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #ef4444;
        }
        
        .message {
            background: #d1fae5;
            color: #065f46;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 25px;
            border: 1px solid #10b981;
        }
        
        @keyframes scaleIn {
            from {
                transform: scale(0);
            }
            to {
                transform: scale(1);
            }
        }
        
        .dashboard-info {
            margin-top: 30px;
            padding: 20px;
            background: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 10px;
            color: #856404;
        }
        
        .dashboard-info h3 {
            margin-bottom: 10px;
            color: #856404;
        }
    </style>
</head>
<body>
    <div class="welcome-container">
        <div class="success-icon">
            <svg viewBox="0 0 24 24">
                <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
        </div>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="message">
                <?php 
                echo htmlspecialchars($_SESSION['success']); 
                unset($_SESSION['success']);
                ?>
            </div>
        <?php endif; ?>
        
        <h1>Login Successful! </h1>
        <p style="color: #64748b; margin-bottom: 20px;">You have successfully logged into Teramed</p>
        
        <div class="user-info">
            <p><strong>Username:</strong> <?php echo htmlspecialchars($_SESSION['username']); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($_SESSION['email']); ?></p>
            <!-- <p><strong>User ID:</strong> <?php echo htmlspecialchars($_SESSION['user_id']); ?></p> -->
            <div class="role-badge">
                <?php echo htmlspecialchars(strtoupper($_SESSION['role'])); ?>
            </div>
        </div>
        
        <div class="dashboard-info">
            <h3>Dashboard Not Found</h3>
                    </div>
        
        <div style="margin-top: 30px;">
            <a href="logout.php" class="btn btn-secondary">Logout</a>
        </div>
        
        <div style="margin-top: 20px; font-size: 14px; color: #64748b;">
            <p><strong>Session Active:</strong> Yes ✓</p>
            <p><strong>Login Time:</strong> <?php echo date('Y-m-d H:i:s', $_SESSION['last_activity']); ?></p>
        </div>
    </div>
</body>
</html>