<?php
// attendance_ajax.php - AJAX handler for real-time attendance updates
header('Content-Type: application/json');
require_once('../check_session.php');
require_once('../db_connect.php');

$action = isset($_GET['action']) ? $_GET['action'] : '';
$response = ['success' => false, 'message' => '', 'data' => null];

try {
    switch($action) {
        case 'get_stats':
            $date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
            
            $stats_query = $pdo->prepare("
                SELECT 
                    COUNT(DISTINCT a.user_id) as total_present,
                    SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as total_on_time,
                    SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as total_late,
                    SUM(CASE WHEN a.status = 'half_day' THEN 1 ELSE 0 END) as total_half_day,
                    SUM(CASE WHEN a.is_overtime = 1 THEN 1 ELSE 0 END) as total_overtime,
                    ROUND(AVG(CASE WHEN a.logout_time IS NOT NULL THEN a.working_hours ELSE NULL END), 2) as avg_working_hours
                FROM attendance a
                WHERE DATE(a.login_time) = :date
            ");
            $stats_query->execute([':date' => $date]);
            $stats = $stats_query->fetch(PDO::FETCH_ASSOC);
            
            $total_active = $pdo->query("SELECT COUNT(*) as total FROM users WHERE status = 'active'")->fetch(PDO::FETCH_ASSOC)['total'];
            $stats['total_absent'] = $total_active - $stats['total_present'];
            
            $response['success'] = true;
            $response['data'] = $stats;
            break;
            
        case 'get_records':
            $date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
            $employee = isset($_GET['employee']) ? $_GET['employee'] : '';
            $status = isset($_GET['status']) ? $_GET['status'] : '';
            $department = isset($_GET['department']) ? $_GET['department'] : '';
            
            $where_conditions = ["DATE(a.login_time) = :date"];
            $params = [':date' => $date];
            
            if (!empty($employee)) {
                $where_conditions[] = "a.user_id = :employee";
                $params[':employee'] = $employee;
            }
            if (!empty($status)) {
                $where_conditions[] = "a.status = :status";
                $params[':status'] = $status;
            }
            if (!empty($department)) {
                $where_conditions[] = "usd.department = :department";
                $params[':department'] = $department;
            }
            
            $where_clause = implode(' AND ', $where_conditions);
            
            $query = $pdo->prepare("
                SELECT 
                    a.*,
                    u.username,
                    upi.full_name,
                    usd.employee_id,
                    usd.department,
                    usd.designation,
                    CASE 
                        WHEN a.logout_time IS NULL THEN 
                            ROUND(TIMESTAMPDIFF(SECOND, a.login_time, NOW()) / 3600, 2)
                        ELSE a.working_hours
                    END as calculated_working_hours
                FROM attendance a
                INNER JOIN users u ON a.user_id = u.id
                LEFT JOIN user_personal_info upi ON u.id = upi.user_id
                LEFT JOIN user_salary_details usd ON u.id = usd.user_id
                WHERE $where_clause
                ORDER BY a.login_time DESC
            ");
            $query->execute($params);
            $records = $query->fetchAll(PDO::FETCH_ASSOC);
            
            $response['success'] = true;
            $response['data'] = $records;
            break;
            
        case 'update_record':
            // Update attendance record (for edit functionality)
            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            $login_time = isset($_POST['login_time']) ? $_POST['login_time'] : '';
            $logout_time = isset($_POST['logout_time']) ? $_POST['logout_time'] : '';
            $status = isset($_POST['status']) ? $_POST['status'] : '';
            $notes = isset($_POST['notes']) ? $_POST['notes'] : '';
            
            if ($id > 0) {
                $update = $pdo->prepare("
                    UPDATE attendance 
                    SET login_time = :login_time,
                        logout_time = :logout_time,
                        status = :status,
                        notes = :notes,
                        edited_by = :edited_by,
                        updated_at = NOW()
                    WHERE id = :id
                ");
                
                $update->execute([
                    ':login_time' => $login_time,
                    ':logout_time' => $logout_time ?: null,
                    ':status' => $status,
                    ':notes' => $notes,
                    ':edited_by' => $_SESSION['user_id'],
                    ':id' => $id
                ]);
                
                // Recalculate working hours if logout time provided
                if ($logout_time) {
                    $calc = $pdo->prepare("
                        UPDATE attendance 
                        SET working_hours = ROUND(TIMESTAMPDIFF(SECOND, login_time, logout_time) / 3600, 2),
                            overtime_hours = CASE 
                                WHEN ROUND(TIMESTAMPDIFF(SECOND, login_time, logout_time) / 3600, 2) > 9.25 
                                THEN ROUND(TIMESTAMPDIFF(SECOND, login_time, logout_time) / 3600, 2) - 9.25
                                ELSE 0.00
                            END,
                            is_overtime = CASE 
                                WHEN ROUND(TIMESTAMPDIFF(SECOND, login_time, logout_time) / 3600, 2) > 9.25 
                                THEN 1 
                                ELSE 0
                            END
                        WHERE id = :id
                    ");
                    $calc->execute([':id' => $id]);
                }
                
                $response['success'] = true;
                $response['message'] = 'Attendance record updated successfully';
            } else {
                $response['message'] = 'Invalid record ID';
            }
            break;
            
        case 'delete_record':
            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            
            if ($id > 0) {
                $delete = $pdo->prepare("DELETE FROM attendance WHERE id = :id");
                $delete->execute([':id' => $id]);
                
                $response['success'] = true;
                $response['message'] = 'Attendance record deleted successfully';
            } else {
                $response['message'] = 'Invalid record ID';
            }
            break;
            
        default:
            $response['message'] = 'Invalid action';
    }
    
} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);
?>