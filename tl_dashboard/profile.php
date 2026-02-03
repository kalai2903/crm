<?php
session_start();

// Database configuration
$host = 'localhost';
$dbname = 'crm_dashboard';
$username = 'root';
$password = 'Admin@123';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Get current user information
$user_id = $_SESSION['user_id'] ?? 1;

// Fetch full user details
$stmt = $pdo->prepare("
    SELECT 
        u.id,
        u.username,
        u.email_id,
        u.role,
        u.status,
        u.created_at,
        upi.full_name,
        upi.phone_no,
        upi.date_of_birth,
        upi.gender,
        upi.address,
        upi.city,
        upi.state,
        upi.pincode,
        usd.department,
        usd.designation,
        usd.net_salary,
        usd.joining_date
    FROM users u
    LEFT JOIN user_personal_info upi ON u.id = upi.user_id
    LEFT JOIN user_salary_details usd ON u.id = usd.user_id
    WHERE u.id = ?
");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User not found");
}

$user_initials = strtoupper(substr($user['full_name'] ?? $user['username'], 0, 2));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - TERAMED</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f8fafc;
            color: #1e293b;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: #ffffff;
            color: #667eea;
            border: 2px solid #667eea;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 30px;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            background: #667eea;
            color: white;
            transform: translateX(-5px);
        }

        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 20px;
            padding: 40px;
            margin-bottom: 30px;
            box-shadow: 0 10px 40px rgba(102, 126, 234, 0.3);
        }

        .profile-header-content {
            display: flex;
            align-items: center;
            gap: 30px;
        }

        .profile-avatar-large {
            width: 120px;
            height: 120px;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            border: 4px solid rgba(255, 255, 255, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 40px;
            flex-shrink: 0;
        }

        .profile-header-info {
            color: white;
            flex: 1;
        }

        .profile-header-info h1 {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .profile-header-info .subtitle {
            font-size: 16px;
            opacity: 0.9;
            margin-bottom: 20px;
        }

        .profile-badges {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .badge {
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .badge.status {
            background: rgba(16, 185, 129, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .badge.role {
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .profile-actions {
            margin-left: auto;
        }

        .btn-edit {
            padding: 12px 24px;
            background: white;
            color: #667eea;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .btn-edit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }

        .profile-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        .profile-card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f1f5f9;
        }

        .card-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        .card-header h2 {
            font-size: 18px;
            font-weight: 700;
            color: #1e293b;
        }

        .info-grid {
            display: grid;
            gap: 20px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .info-label {
            font-size: 13px;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            flex-shrink: 0;
            width: 140px;
        }

        .info-value {
            font-size: 15px;
            font-weight: 500;
            color: #1e293b;
            text-align: right;
            flex: 1;
        }

        .info-value.empty {
            color: #94a3b8;
            font-style: italic;
        }

        @media (max-width: 968px) {
            .profile-content {
                grid-template-columns: 1fr;
            }

            .profile-header-content {
                flex-direction: column;
                text-align: center;
            }

            .profile-actions {
                margin-left: 0;
            }
        }

        @media (max-width: 640px) {
            .profile-header {
                padding: 30px 20px;
            }

            .profile-header-info h1 {
                font-size: 24px;
            }

            .profile-avatar-large {
                width: 100px;
                height: 100px;
                font-size: 32px;
            }

            .info-row {
                flex-direction: column;
                gap: 8px;
            }

            .info-label {
                width: 100%;
            }

            .info-value {
                text-align: left;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i>
            Back to Dashboard
        </a>

        <div class="profile-header">
            <div class="profile-header-content">
                <div class="profile-avatar-large"><?php echo $user_initials; ?></div>
                <div class="profile-header-info">
                    <h1><?php echo htmlspecialchars($user['full_name'] ?? $user['username']); ?></h1>
                    <p class="subtitle"><?php echo htmlspecialchars($user['email_id']); ?></p>
                    <div class="profile-badges">
                        <span class="badge status">
                            <i class="fas fa-circle"></i>
                            <?php echo ucfirst($user['status']); ?>
                        </span>
                        <span class="badge role">
                            <i class="fas fa-user-tag"></i>
                            <?php echo ucfirst($user['role']); ?>
                        </span>
                        <?php if ($user['department']): ?>
                        <span class="badge role">
                            <i class="fas fa-building"></i>
                            <?php echo htmlspecialchars($user['department']); ?>
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="profile-actions">
                    <a href="edit_profile.php" class="btn-edit">
                        <i class="fas fa-edit"></i>
                        Edit Profile
                    </a>
                </div>
            </div>
        </div>

        <div class="profile-content">
            <!-- Personal Information -->
            <div class="profile-card">
                <div class="card-header">
                    <div class="card-icon">
                        <i class="fas fa-user"></i>
                    </div>
                    <h2>Personal Information</h2>
                </div>
                <div class="info-grid">
                    <div class="info-row">
                        <span class="info-label">Full Name</span>
                        <span class="info-value"><?php echo htmlspecialchars($user['full_name'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Username</span>
                        <span class="info-value"><?php echo htmlspecialchars($user['username']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Email</span>
                        <span class="info-value"><?php echo htmlspecialchars($user['email_id']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Phone</span>
                        <span class="info-value <?php echo !$user['phone_no'] ? 'empty' : ''; ?>">
                            <?php echo htmlspecialchars($user['phone_no'] ?? 'Not provided'); ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Date of Birth</span>
                        <span class="info-value <?php echo !$user['date_of_birth'] ? 'empty' : ''; ?>">
                            <?php echo $user['date_of_birth'] ? date('F d, Y', strtotime($user['date_of_birth'])) : 'Not provided'; ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Gender</span>
                        <span class="info-value <?php echo !$user['gender'] ? 'empty' : ''; ?>">
                            <?php echo htmlspecialchars(ucfirst($user['gender'] ?? 'Not provided')); ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Address Information -->
            <div class="profile-card">
                <div class="card-header">
                    <div class="card-icon">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <h2>Address Information</h2>
                </div>
                <div class="info-grid">
                    <div class="info-row">
                        <span class="info-label">Address</span>
                        <span class="info-value <?php echo !$user['address'] ? 'empty' : ''; ?>">
                            <?php echo htmlspecialchars($user['address'] ?? 'Not provided'); ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">City</span>
                        <span class="info-value <?php echo !$user['city'] ? 'empty' : ''; ?>">
                            <?php echo htmlspecialchars($user['city'] ?? 'Not provided'); ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">State</span>
                        <span class="info-value <?php echo !$user['state'] ? 'empty' : ''; ?>">
                            <?php echo htmlspecialchars($user['state'] ?? 'Not provided'); ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Pincode</span>
                        <span class="info-value <?php echo !$user['pincode'] ? 'empty' : ''; ?>">
                            <?php echo htmlspecialchars($user['pincode'] ?? 'Not provided'); ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Employment Information -->
            <div class="profile-card">
                <div class="card-header">
                    <div class="card-icon">
                        <i class="fas fa-briefcase"></i>
                    </div>
                    <h2>Employment Details</h2>
                </div>
                <div class="info-grid">
                    <div class="info-row">
                        <span class="info-label">Department</span>
                        <span class="info-value <?php echo !$user['department'] ? 'empty' : ''; ?>">
                            <?php echo htmlspecialchars($user['department'] ?? 'Not assigned'); ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Designation</span>
                        <span class="info-value <?php echo !$user['designation'] ? 'empty' : ''; ?>">
                            <?php echo htmlspecialchars($user['designation'] ?? 'Not assigned'); ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Role</span>
                        <span class="info-value"><?php echo ucfirst(htmlspecialchars($user['role'])); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Joining Date</span>
                        <span class="info-value <?php echo !$user['joining_date'] ? 'empty' : ''; ?>">
                            <?php echo $user['joining_date'] ? date('F d, Y', strtotime($user['joining_date'])) : 'Not available'; ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Salary</span>
                        <span class="info-value <?php echo !$user['net_salary'] ? 'empty' : ''; ?>">
                            <?php echo $user['net_salary'] ? '₹' . number_format($user['net_salary'], 2) : 'Not available'; ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Account Information -->
            <div class="profile-card">
                <div class="card-header">
                    <div class="card-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h2>Account Information</h2>
                </div>
                <div class="info-grid">
                    <div class="info-row">
                        <span class="info-label">User ID</span>
                        <span class="info-value">#<?php echo str_pad($user['id'], 6, '0', STR_PAD_LEFT); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Status</span>
                        <span class="info-value"><?php echo ucfirst(htmlspecialchars($user['status'])); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Account Created</span>
                        <span class="info-value">
                            <?php echo date('F d, Y', strtotime($user['created_at'])); ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Password</span>
                        <span class="info-value">
                            <a href="change_password.php" style="color: #667eea; text-decoration: none; font-weight: 600;">
                                Change Password <i class="fas fa-arrow-right"></i>
                            </a>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>