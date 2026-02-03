<?php
// get_attendance_for_payroll.php - Helper function to fetch attendance data for payroll

require_once('../db_connect.php');

/**
 * Get attendance summary for a specific employee and month
 * Used by payroll.php to calculate salary
 */
function getAttendanceForPayroll($user_id, $month, $year, $pdo) {
    // First, try to get from monthly_attendance_summary table (faster)
    $summary_query = $pdo->prepare("
        SELECT * FROM monthly_attendance_summary
        WHERE user_id = :user_id 
          AND month = :month 
          AND year = :year
    ");
    $summary_query->execute([
        ':user_id' => $user_id,
        ':month' => $month,
        ':year' => $year
    ]);
    $summary = $summary_query->fetch(PDO::FETCH_ASSOC);
    
    // If summary doesn't exist, calculate it now
    if (!$summary) {
        // Call stored procedure to calculate summary
        $calc_proc = $pdo->prepare("CALL sp_calculate_monthly_summary(:user_id, :month, :year)");
        $calc_proc->execute([
            ':user_id' => $user_id,
            ':month' => $month,
            ':year' => $year
        ]);
        
        // Fetch the newly calculated summary
        $summary_query->execute([
            ':user_id' => $user_id,
            ':month' => $month,
            ':year' => $year
        ]);
        $summary = $summary_query->fetch(PDO::FETCH_ASSOC);
    }
    
    // Get detailed breakdown
    $details_query = $pdo->prepare("
        SELECT 
            DATE(login_time) as date,
            status,
            TIME_FORMAT(login_time, '%h:%i %p') as login_time,
            TIME_FORMAT(logout_time, '%h:%i %p') as logout_time,
            working_hours,
            overtime_hours,
            late_by_minutes
        FROM attendance
        WHERE user_id = :user_id
          AND MONTH(login_time) = :month
          AND YEAR(login_time) = :year
        ORDER BY login_time ASC
    ");
    $details_query->execute([
        ':user_id' => $user_id,
        ':month' => $month,
        ':year' => $year
    ]);
    $details = $details_query->fetchAll(PDO::FETCH_ASSOC);
    
    return [
        'summary' => $summary,
        'details' => $details
    ];
}

/**
 * Calculate payroll deductions and bonuses based on attendance
 */
function calculatePayrollAdjustments($user_id, $month, $year, $pdo) {
    // Get user's salary details
    $salary_query = $pdo->prepare("
        SELECT basic_salary, hra, allowances, deductions, gross_salary, net_salary
        FROM user_salary_details
        WHERE user_id = :user_id
    ");
    $salary_query->execute([':user_id' => $user_id]);
    $salary = $salary_query->fetch(PDO::FETCH_ASSOC);
    
    if (!$salary) {
        return null;
    }
    
    // Get attendance summary
    $attendance = getAttendanceForPayroll($user_id, $month, $year, $pdo);
    $summary = $attendance['summary'];
    
    if (!$summary) {
        return null;
    }
    
    // Calculate per-day salary
    $working_days = $summary['working_days_in_month'];
    $per_day_salary = $salary['basic_salary'] / $working_days;
    $hourly_rate = $per_day_salary / 9.25; // Based on 9.25 hour work day
    
    // Calculate deductions
    $absent_deduction = $summary['total_absent_days'] * $per_day_salary;
    $half_day_deduction = $summary['total_half_days'] * ($per_day_salary / 2);
    $late_penalty = $summary['total_late_days'] * 100; // ₹100 per late day
    
    // Calculate overtime bonus (1.5x hourly rate)
    $overtime_bonus = $summary['total_overtime_hours'] * $hourly_rate * 1.5;
    
    // Calculate total adjustments
    $total_deductions = $absent_deduction + $half_day_deduction + $late_penalty + $salary['deductions'];
    $total_additions = $overtime_bonus;
    
    // Calculate final salary
    $adjusted_gross = $salary['gross_salary'] + $total_additions;
    $adjusted_net = $adjusted_gross - $total_deductions;
    
    return [
        'salary_breakdown' => $salary,
        'attendance_summary' => $summary,
        'attendance_details' => $attendance['details'],
        'adjustments' => [
            'per_day_salary' => round($per_day_salary, 2),
            'hourly_rate' => round($hourly_rate, 2),
            'absent_deduction' => round($absent_deduction, 2),
            'half_day_deduction' => round($half_day_deduction, 2),
            'late_penalty' => round($late_penalty, 2),
            'overtime_bonus' => round($overtime_bonus, 2),
            'total_deductions' => round($total_deductions, 2),
            'total_additions' => round($total_additions, 2)
        ],
        'final_salary' => [
            'gross_salary' => round($adjusted_gross, 2),
            'net_salary' => round($adjusted_net, 2)
        ]
    ];
}

/**
 * Get attendance summary for all employees for a given month
 */
function getAllEmployeesAttendance($month, $year, $pdo) {
    $employees_query = $pdo->query("
        SELECT id FROM users WHERE status = 'active'
    ");
    $employees = $employees_query->fetchAll(PDO::FETCH_ASSOC);
    
    $all_data = [];
    foreach ($employees as $employee) {
        $data = calculatePayrollAdjustments($employee['id'], $month, $year, $pdo);
        if ($data) {
            $all_data[$employee['id']] = $data;
        }
    }
    
    return $all_data;
}

// If called directly (for testing)
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    header('Content-Type: application/json');
    
    $user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
    $month = isset($_GET['month']) ? intval($_GET['month']) : date('n');
    $year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
    
    if ($user_id > 0) {
        $result = calculatePayrollAdjustments($user_id, $month, $year, $pdo);
        echo json_encode($result, JSON_PRETTY_PRINT);
    } else {
        echo json_encode(['error' => 'Invalid user_id']);
    }
}
?>