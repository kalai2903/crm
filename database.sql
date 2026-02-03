-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 29, 2026 at 02:04 PM
-- Server version: 9.3.0
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `crm_dashboard`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_calculate_monthly_summary` (IN `p_user_id` INT, IN `p_month` INT, IN `p_year` INT)   BEGIN
    DECLARE v_working_days INT DEFAULT 26;
    DECLARE v_present_days INT;
    DECLARE v_late_days INT;
    DECLARE v_half_days INT;
    DECLARE v_absent_days INT;
    DECLARE v_total_working_hours DECIMAL(8,2);
    DECLARE v_total_overtime_hours DECIMAL(8,2);
    DECLARE v_attendance_pct DECIMAL(5,2);
    DECLARE v_punctuality_pct DECIMAL(5,2);
    DECLARE v_late_penalty DECIMAL(10,2);
    DECLARE v_absent_penalty DECIMAL(10,2);
    DECLARE v_overtime_bonus DECIMAL(10,2);
    DECLARE v_per_day_salary DECIMAL(10,2);
    DECLARE v_hourly_rate DECIMAL(10,2);
    
    -- Get user's basic salary
    SELECT basic_salary / 26 INTO v_per_day_salary
    FROM user_salary_details
    WHERE user_id = p_user_id
    LIMIT 1;
    
    SET v_hourly_rate = v_per_day_salary / 9.25;
    
    -- Count present days
    SELECT COUNT(DISTINCT DATE(login_time)) INTO v_present_days
    FROM attendance
    WHERE user_id = p_user_id
      AND MONTH(login_time) = p_month
      AND YEAR(login_time) = p_year
      AND status IN ('present', 'late', 'half_day');
    
    -- Count late days
    SELECT COUNT(*) INTO v_late_days
    FROM attendance
    WHERE user_id = p_user_id
      AND MONTH(login_time) = p_month
      AND YEAR(login_time) = p_year
      AND status = 'late';
    
    -- Count half days
    SELECT COUNT(*) INTO v_half_days
    FROM attendance
    WHERE user_id = p_user_id
      AND MONTH(login_time) = p_month
      AND YEAR(login_time) = p_year
      AND status = 'half_day';
    
    -- Calculate absent days
    SET v_absent_days = v_working_days - v_present_days;
    
    -- Sum working hours
    SELECT 
        COALESCE(SUM(working_hours), 0),
        COALESCE(SUM(overtime_hours), 0)
    INTO v_total_working_hours, v_total_overtime_hours
    FROM attendance
    WHERE user_id = p_user_id
      AND MONTH(login_time) = p_month
      AND YEAR(login_time) = p_year;
    
    -- Calculate percentages
    SET v_attendance_pct = ROUND((v_present_days / v_working_days) * 100, 2);
    SET v_punctuality_pct = ROUND(((v_present_days - v_late_days) / v_working_days) * 100, 2);
    
    -- Calculate penalties and bonuses
    SET v_late_penalty = v_late_days * 100; -- ₹100 per late day
    SET v_absent_penalty = v_absent_days * v_per_day_salary;
    SET v_overtime_bonus = ROUND(v_total_overtime_hours * v_hourly_rate * 1.5, 2); -- 1.5x rate
    
    -- Insert or update summary
    INSERT INTO monthly_attendance_summary (
        user_id, month, year,
        working_days_in_month,
        total_present_days,
        total_late_days,
        total_half_days,
        total_absent_days,
        total_working_hours,
        total_overtime_hours,
        attendance_percentage,
        punctuality_percentage,
        late_penalty_amount,
        absent_penalty_amount,
        overtime_bonus
    ) VALUES (
        p_user_id, p_month, p_year,
        v_working_days,
        v_present_days,
        v_late_days,
        v_half_days,
        v_absent_days,
        v_total_working_hours,
        v_total_overtime_hours,
        v_attendance_pct,
        v_punctuality_pct,
        v_late_penalty,
        v_absent_penalty,
        v_overtime_bonus
    )
    ON DUPLICATE KEY UPDATE
        total_present_days = v_present_days,
        total_late_days = v_late_days,
        total_half_days = v_half_days,
        total_absent_days = v_absent_days,
        total_working_hours = v_total_working_hours,
        total_overtime_hours = v_total_overtime_hours,
        attendance_percentage = v_attendance_pct,
        punctuality_percentage = v_punctuality_pct,
        late_penalty_amount = v_late_penalty,
        absent_penalty_amount = v_absent_penalty,
        overtime_bonus = v_overtime_bonus,
        last_calculated = NOW();
    
    -- Return the summary
    SELECT * FROM monthly_attendance_summary
    WHERE user_id = p_user_id 
      AND month = p_month 
      AND year = p_year;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_mark_absent_auto` ()   BEGIN
    DECLARE v_today DATE;
    DECLARE v_marked_count INT DEFAULT 0;
    
    SET v_today = CURDATE();
    
    -- Insert absent records for active employees who didn't login today
    INSERT INTO attendance (
        user_id, 
        login_time, 
        logout_time, 
        status, 
        notes,
        created_at,
        updated_at
    )
    SELECT 
        u.id,
        CONCAT(v_today, ' 00:00:00'),
        CONCAT(v_today, ' 23:59:59'),
        'absent',
        'Auto-marked by system',
        NOW(),
        NOW()
    FROM users u
    WHERE u.status = 'active'
      AND u.id NOT IN (
          SELECT DISTINCT user_id 
          FROM attendance 
          WHERE DATE(login_time) = v_today
      );
    
    SET v_marked_count = ROW_COUNT();
    
    SELECT 
        v_marked_count AS employees_marked_absent,
        v_today AS for_date,
        NOW() AS marked_at;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_mark_attendance_login` (IN `p_user_id` INT, IN `p_ip_address` VARCHAR(45))   BEGIN
    DECLARE v_today DATE;
    DECLARE v_existing_count INT;
    DECLARE v_login_time TIME;
    DECLARE v_status VARCHAR(20);
    DECLARE v_late_by_minutes INT;
    
    SET v_today = CURDATE();
    SET v_login_time = CURTIME();
    
    -- Check if already logged in today
    SELECT COUNT(*) INTO v_existing_count
    FROM attendance
    WHERE user_id = p_user_id 
      AND DATE(login_time) = v_today;
    
    -- Only insert if not already logged in today
    IF v_existing_count = 0 THEN
        -- Determine status based on login time
        -- Present: Login at or before 9:15 AM
        -- Late: Login after 9:15 AM
        IF v_login_time <= '09:15:00' THEN
            SET v_status = 'present';
            SET v_late_by_minutes = 0;
        ELSE
            SET v_status = 'late';
            SET v_late_by_minutes = TIMESTAMPDIFF(MINUTE, '09:15:00', v_login_time);
        END IF;
        
        INSERT INTO attendance (
            user_id, 
            login_time, 
            status, 
            ip_address,
            late_by_minutes,
            created_at,
            updated_at
        ) VALUES (
            p_user_id, 
            NOW(), 
            v_status, 
            p_ip_address,
            v_late_by_minutes,
            NOW(),
            NOW()
        );
        
        SELECT 'Attendance marked successfully' AS message, v_status AS status;
    ELSE
        SELECT 'Already logged in today' AS message, 'existing' AS status;
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_mark_attendance_logout` (IN `p_user_id` INT)   BEGIN
    DECLARE v_today DATE;
    DECLARE v_attendance_id INT;
    DECLARE v_login_time DATETIME;
    DECLARE v_logout_time DATETIME;
    DECLARE v_work_seconds INT;
    DECLARE v_working_hours DECIMAL(5,2);
    DECLARE v_overtime_hours DECIMAL(5,2);
    DECLARE v_is_overtime TINYINT(1);
    DECLARE v_logout_time_only TIME;
    DECLARE v_early_departure_minutes INT;
    DECLARE v_final_status VARCHAR(20);
    
    SET v_today = CURDATE();
    SET v_logout_time = NOW();
    SET v_logout_time_only = CURTIME();
    
    -- Find today's attendance record without logout
    SELECT id, login_time, status 
    INTO v_attendance_id, v_login_time, v_final_status
    FROM attendance
    WHERE user_id = p_user_id 
      AND DATE(login_time) = v_today 
      AND logout_time IS NULL
    ORDER BY login_time DESC
    LIMIT 1;
    
    -- Update logout time if record exists
    IF v_attendance_id IS NOT NULL THEN
        -- Calculate work duration
        SET v_work_seconds = TIMESTAMPDIFF(SECOND, v_login_time, v_logout_time);
        SET v_working_hours = ROUND(v_work_seconds / 3600, 2);
        
        -- Calculate overtime (if working_hours > 9.25)
        IF v_working_hours > 9.25 THEN
            SET v_overtime_hours = ROUND(v_working_hours - 9.25, 2);
            SET v_is_overtime = 1;
        ELSE
            SET v_overtime_hours = 0.00;
            SET v_is_overtime = 0;
        END IF;
        
        -- Check for half day (logout before 2:00 PM)
        IF v_logout_time_only < '14:00:00' THEN
            SET v_final_status = 'half_day';
        END IF;
        
        -- Calculate early departure (if logout before 6:30 PM)
        IF v_logout_time_only < '18:30:00' THEN
            SET v_early_departure_minutes = TIMESTAMPDIFF(MINUTE, v_logout_time_only, '18:30:00');
        ELSE
            SET v_early_departure_minutes = 0;
        END IF;
        
        -- Update attendance record
        UPDATE attendance 
        SET logout_time = v_logout_time,
            status = v_final_status,
            working_hours = v_working_hours,
            overtime_hours = v_overtime_hours,
            is_overtime = v_is_overtime,
            early_departure_minutes = v_early_departure_minutes,
            updated_at = NOW()
        WHERE id = v_attendance_id;
        
        SELECT 
            'Logout marked successfully' AS message,
            v_working_hours AS working_hours,
            v_overtime_hours AS overtime_hours,
            v_final_status AS status;
    ELSE
        SELECT 'No active session found' AS message;
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_update_operator_workload` (IN `oper_id` INT)   BEGIN
    INSERT INTO operator_workload (user_id, total_assignments, active_assignments, completed_assignments, total_pages, completed_pages, efficiency_score)
    SELECT 
        oper_id,
        COUNT(*) as total_assignments,
        SUM(CASE WHEN status IN ('pending', 'in_progress') THEN 1 ELSE 0 END) as active_assignments,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_assignments,
        SUM(number_of_pages) as total_pages,
        SUM(completed_pages) as completed_pages,
        CASE 
            WHEN SUM(number_of_pages) > 0 
            THEN ROUND((SUM(completed_pages) / SUM(number_of_pages)) * 100, 2)
            ELSE 0 
        END as efficiency_score
    FROM project_assignments
    WHERE user_id = oper_id
    ON DUPLICATE KEY UPDATE
        total_assignments = VALUES(total_assignments),
        active_assignments = VALUES(active_assignments),
        completed_assignments = VALUES(completed_assignments),
        total_pages = VALUES(total_pages),
        completed_pages = VALUES(completed_pages),
        efficiency_score = VALUES(efficiency_score),
        last_updated = NOW();
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_update_project_progress` (IN `proj_id` INT)   BEGIN
    UPDATE projects p
    SET 
        completed_pages = (
            SELECT COALESCE(SUM(completed_pages), 0) 
            FROM project_assignments 
            WHERE project_id = proj_id
        ),
        updated_on = NOW()
    WHERE p.id = proj_id;  -- ✅ FIXED
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `active_sessions`
--

CREATE TABLE `active_sessions` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `session_id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `session_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `user_agent` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `login_time` datetime NOT NULL,
  `last_activity` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `active_sessions`
--

INSERT INTO `active_sessions` (`id`, `user_id`, `session_id`, `session_name`, `ip_address`, `user_agent`, `login_time`, `last_activity`, `created_at`) VALUES
(2, 13, 'ittgvk1pjm1fjrlmmkrtc3pp14', 'teramed_operator_13_6ee73468d964b99b', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '2026-01-22 14:09:57', '2026-01-22 14:11:49', '2026-01-22 08:39:57');

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `login_time` datetime NOT NULL,
  `logout_time` datetime DEFAULT NULL,
  `status` enum('present','late','half_day','absent') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'present',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `working_hours` decimal(5,2) DEFAULT '0.00' COMMENT 'Total hours worked',
  `overtime_hours` decimal(5,2) DEFAULT '0.00' COMMENT 'Hours beyond 9.25 hours',
  `is_overtime` tinyint(1) DEFAULT '0' COMMENT '1 if overtime exists',
  `late_by_minutes` int DEFAULT '0' COMMENT 'Minutes late from 9:15 AM',
  `early_departure_minutes` int DEFAULT '0' COMMENT 'Minutes early before 6:30 PM',
  `edited_by` int DEFAULT NULL COMMENT 'User ID who edited this record',
  `edit_reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci COMMENT 'Reason for manual edit',
  `work_date` date GENERATED ALWAYS AS (cast(`login_time` as date)) STORED COMMENT 'Auto-calculated work date'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `user_id`, `login_time`, `logout_time`, `status`, `notes`, `ip_address`, `created_at`, `updated_at`, `working_hours`, `overtime_hours`, `is_overtime`, `late_by_minutes`, `early_departure_minutes`, `edited_by`, `edit_reason`) VALUES
(93, 10, '2026-01-07 09:00:00', '2026-01-07 18:30:00', 'present', NULL, '::1', '2026-01-22 12:34:16', '2026-01-22 12:34:16', 9.50, 0.25, 1, 0, 0, NULL, NULL),
(94, 10, '2026-01-08 09:00:00', '2026-01-08 18:30:00', 'present', NULL, '::1', '2026-01-22 12:34:16', '2026-01-22 12:34:16', 9.50, 0.25, 1, 0, 0, NULL, NULL),
(95, 10, '2026-01-09 09:00:00', '2026-01-09 18:30:00', 'present', NULL, '::1', '2026-01-22 12:34:16', '2026-01-22 12:34:16', 9.50, 0.25, 1, 0, 0, NULL, NULL),
(96, 10, '2026-01-12 09:00:00', '2026-01-12 18:30:00', 'present', NULL, '::1', '2026-01-22 12:34:16', '2026-01-22 12:34:16', 9.50, 0.25, 1, 0, 0, NULL, NULL),
(97, 10, '2026-01-13 09:00:00', '2026-01-13 18:30:00', 'present', NULL, '::1', '2026-01-22 12:34:16', '2026-01-22 12:34:16', 9.50, 0.25, 1, 0, 0, NULL, NULL),
(98, 10, '2026-01-14 00:00:00', '2026-01-14 00:00:00', 'absent', NULL, '::1', '2026-01-22 12:34:16', '2026-01-22 12:34:16', 0.00, 0.00, 0, 0, 0, NULL, NULL),
(99, 10, '2026-01-15 00:00:00', '2026-01-15 00:00:00', 'absent', NULL, '::1', '2026-01-22 12:34:16', '2026-01-22 12:34:16', 0.00, 0.00, 0, 0, 0, NULL, NULL),
(100, 10, '2026-01-16 09:00:00', '2026-01-16 18:30:00', 'present', NULL, '::1', '2026-01-22 12:34:16', '2026-01-22 12:34:16', 9.50, 0.25, 1, 0, 0, NULL, NULL),
(101, 10, '2026-01-17 09:00:00', '2026-01-17 14:00:00', 'half_day', NULL, '::1', '2026-01-22 12:34:16', '2026-01-22 12:34:16', 5.00, 0.00, 0, 0, 0, NULL, NULL),
(102, 10, '2026-01-19 09:00:00', '2026-01-19 18:30:00', 'present', NULL, '::1', '2026-01-22 12:34:16', '2026-01-22 12:34:16', 9.50, 0.25, 1, 0, 0, NULL, NULL),
(103, 10, '2026-01-20 09:00:00', '2026-01-20 18:30:00', 'present', NULL, '::1', '2026-01-22 12:34:16', '2026-01-22 12:34:16', 9.50, 0.25, 1, 0, 0, NULL, NULL),
(104, 10, '2026-01-21 09:00:00', '2026-01-21 18:30:00', 'present', NULL, '::1', '2026-01-22 12:34:16', '2026-01-22 12:34:16', 9.50, 0.25, 1, 0, 0, NULL, NULL),
(105, 10, '2026-01-22 09:00:00', '2026-01-22 18:30:00', 'present', NULL, '::1', '2026-01-22 12:34:16', '2026-01-22 12:34:16', 9.50, 0.25, 1, 0, 0, NULL, NULL),
(108, 1, '2026-01-23 09:27:26', '2026-01-23 12:04:21', 'half_day', NULL, '::1', '2026-01-23 03:57:26', '2026-01-23 06:34:21', 2.60, 0.00, 0, 12, 385, NULL, NULL),
(109, 5, '2026-01-23 09:28:04', '2026-01-23 15:51:45', 'late', NULL, '::1', '2026-01-23 03:58:04', '2026-01-23 10:21:45', 6.38, 0.00, 0, 13, 158, NULL, NULL),
(110, 1, '2026-01-27 09:17:25', '2026-01-27 09:19:15', 'half_day', NULL, '::1', '2026-01-27 08:17:25', '2026-01-27 08:19:15', 0.00, 0.00, 0, 2, 0, NULL, NULL),
(111, 5, '2026-01-27 09:22:33', NULL, 'late', NULL, '::1', '2026-01-27 08:22:33', '2026-01-27 08:22:33', 0.00, 0.00, 0, 7, 0, NULL, NULL),
(112, 1, '2026-01-27 14:45:38', '2026-01-27 14:48:15', 'late', NULL, '::1', '2026-01-27 09:15:38', '2026-01-27 09:18:15', 0.03, 0.00, 0, 330, 221, NULL, NULL),
(113, 1, '2026-01-27 16:00:29', '2026-01-27 16:08:15', 'late', NULL, '::1', '2026-01-27 10:30:29', '2026-01-27 10:38:15', 0.12, 0.00, 0, 405, 141, NULL, NULL),
(114, 5, '2026-01-28 14:04:56', NULL, 'late', NULL, '::1', '2026-01-28 13:04:56', '2026-01-28 13:04:56', 0.00, 0.00, 0, 289, 0, NULL, NULL),
(115, 16, '2026-01-28 14:09:03', '2026-01-28 14:09:37', 'late', NULL, '::1', '2026-01-28 13:09:03', '2026-01-28 13:09:37', 0.00, 0.00, 0, 294, 0, NULL, NULL),
(116, 4, '2026-01-28 14:10:03', NULL, 'late', NULL, '::1', '2026-01-28 13:10:03', '2026-01-28 13:10:03', 0.00, 0.00, 0, 295, 0, NULL, NULL),
(117, 1, '2026-01-29 04:57:23', '2026-01-29 12:05:45', 'half_day', NULL, '::1', '2026-01-29 03:57:23', '2026-01-29 06:35:45', 0.00, 0.00, 0, 0, 0, NULL, NULL),
(118, 5, '2026-01-29 04:58:27', '2026-01-29 05:24:46', 'half_day', NULL, '::1', '2026-01-29 03:58:27', '2026-01-29 04:24:46', 0.00, 0.00, 0, 0, 0, NULL, NULL),
(119, 5, '2026-01-29 05:25:02', '2026-01-29 05:25:11', 'half_day', NULL, '::1', '2026-01-29 04:25:02', '2026-01-29 04:25:11', 0.00, 0.00, 0, 0, 0, NULL, NULL),
(120, 26, '2026-01-29 05:31:47', '2026-01-29 10:11:03', 'half_day', NULL, '::1', '2026-01-29 04:31:47', '2026-01-29 04:41:03', 0.00, 0.00, 0, 0, 0, NULL, NULL),
(121, 4, '2026-01-29 05:33:46', NULL, 'present', NULL, '::1', '2026-01-29 04:33:46', '2026-01-29 04:33:46', 0.00, 0.00, 0, 0, 0, NULL, NULL),
(122, 26, '2026-01-29 10:12:46', '2026-01-29 10:19:24', 'half_day', NULL, '::1', '2026-01-29 04:42:46', '2026-01-29 04:49:24', 0.00, 0.00, 0, 57, 0, NULL, NULL),
(123, 26, '2026-01-29 10:19:38', '2026-01-29 11:33:38', 'half_day', NULL, '::1', '2026-01-29 04:49:38', '2026-01-29 06:03:38', 0.00, 0.00, 0, 64, 0, NULL, NULL),
(124, 13, '2026-01-29 11:35:23', NULL, 'late', NULL, '::1', '2026-01-29 06:05:23', '2026-01-29 06:05:23', 0.00, 0.00, 0, 140, 0, NULL, NULL),
(125, 5, '2026-01-29 11:45:12', '2026-01-29 11:52:47', 'half_day', NULL, '::1', '2026-01-29 06:15:12', '2026-01-29 06:22:47', 0.00, 0.00, 0, 150, 0, NULL, NULL),
(126, 5, '2026-01-29 11:53:07', NULL, 'late', NULL, '::1', '2026-01-29 06:23:07', '2026-01-29 06:23:07', 0.00, 0.00, 0, 158, 0, NULL, NULL),
(127, 1, '2026-01-29 12:06:21', NULL, 'late', NULL, '192.168.1.21', '2026-01-29 06:36:21', '2026-01-29 06:36:21', 0.00, 0.00, 0, 171, 0, NULL, NULL),
(128, 16, '2026-01-29 12:08:33', '2026-01-29 12:11:54', 'half_day', NULL, '::1', '2026-01-29 06:38:33', '2026-01-29 06:41:54', 0.00, 0.00, 0, 173, 0, NULL, NULL),
(129, 33, '2026-01-29 12:45:16', NULL, 'late', NULL, '::1', '2026-01-29 07:15:16', '2026-01-29 07:15:16', 0.00, 0.00, 0, 210, 0, NULL, NULL),
(130, 34, '2026-01-29 14:51:01', NULL, 'late', NULL, '::1', '2026-01-29 09:21:01', '2026-01-29 09:21:01', 0.00, 0.00, 0, 336, 0, NULL, NULL),
(131, 37, '2026-01-29 15:07:12', NULL, 'late', NULL, '::1', '2026-01-29 09:37:12', '2026-01-29 09:37:12', 0.00, 0.00, 0, 352, 0, NULL, NULL),
(132, 36, '2026-01-29 16:57:21', '2026-01-29 18:34:03', 'late', NULL, '::1', '2026-01-29 11:27:21', '2026-01-29 13:04:03', 0.00, 0.00, 0, 462, 0, NULL, NULL),
(133, 38, '2026-01-29 17:34:31', '2026-01-29 18:25:42', 'late', NULL, '::1', '2026-01-29 12:04:31', '2026-01-29 12:55:42', 0.00, 0.00, 0, 499, 0, NULL, NULL),
(134, 38, '2026-01-29 18:34:16', NULL, 'late', NULL, '::1', '2026-01-29 13:04:16', '2026-01-29 13:04:16', 0.00, 0.00, 0, 559, 0, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `attendance_settings`
--

CREATE TABLE `attendance_settings` (
  `id` int NOT NULL,
  `setting_key` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `setting_value` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int NOT NULL,
  `category_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `created_by` int NOT NULL,
  `created_on` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_by` int DEFAULT NULL,
  `updated_on` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`, `created_by`, `created_on`, `updated_by`, `updated_on`) VALUES
(20, 'IT', 37, '2026-01-29 09:37:25', 37, '2026-01-29 09:37:51'),
(21, 'Publishing', 36, '2026-01-29 11:31:31', NULL, '2026-01-29 11:31:31');

-- --------------------------------------------------------

--
-- Table structure for table `converted_pages`
--

CREATE TABLE `converted_pages` (
  `id` int NOT NULL,
  `project_id` int NOT NULL,
  `project_name` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `number_of_pages` int NOT NULL,
  `created_by` int NOT NULL,
  `created_on` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_by` int DEFAULT NULL,
  `updated_on` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `category_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Triggers `converted_pages`
--
DELIMITER $$
CREATE TRIGGER `trg_converted_pages_after_insert` AFTER INSERT ON `converted_pages` FOR EACH ROW BEGIN
    INSERT INTO audit_log (
        table_name,
        record_id,
        action_type,
        old_values,
        new_values,
        changed_by
    ) VALUES (
        'converted_pages',
        NEW.id,
        'INSERT',
        NULL,
        JSON_OBJECT(
            'id', NEW.id,
            'project_id', NEW.project_id,
            'project_name', NEW.project_name,
            'number_of_pages', NEW.number_of_pages,
            'category_id', NEW.category_id,
            'created_by', NEW.created_by,
            'created_on', NEW.created_on
        ),
        NEW.created_by
    );
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Stand-in structure for view `daily_attendance_summary`
-- (See below for the actual view)
--
CREATE TABLE `daily_attendance_summary` (
`attendance_date` date
,`total_present` bigint
,`on_time` decimal(23,0)
,`late` decimal(23,0)
,`half_day` decimal(23,0)
,`avg_work_seconds` decimal(24,4)
);

-- --------------------------------------------------------

--
-- Table structure for table `leaves`
--

CREATE TABLE `leaves` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `leave_type` enum('sick','casual','earned','unpaid','half_day','work_from_home') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `total_days` decimal(3,1) NOT NULL,
  `reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `status` enum('pending','approved','rejected','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'pending',
  `approved_by` int DEFAULT NULL,
  `approved_date` datetime DEFAULT NULL,
  `rejection_reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `monthly_attendance_summary`
--

CREATE TABLE `monthly_attendance_summary` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `month` int NOT NULL,
  `year` int NOT NULL,
  `working_days_in_month` int DEFAULT '26',
  `total_present_days` int DEFAULT '0',
  `total_late_days` int DEFAULT '0',
  `total_half_days` int DEFAULT '0',
  `total_absent_days` int DEFAULT '0',
  `total_working_hours` decimal(10,2) DEFAULT '0.00',
  `total_overtime_hours` decimal(10,2) DEFAULT '0.00',
  `attendance_percentage` decimal(5,2) DEFAULT '0.00',
  `punctuality_percentage` decimal(5,2) DEFAULT '0.00',
  `late_penalty_amount` decimal(10,2) DEFAULT '0.00',
  `absent_penalty_amount` decimal(10,2) DEFAULT '0.00',
  `overtime_bonus` decimal(10,2) DEFAULT '0.00',
  `last_calculated` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` int NOT NULL,
  `user_id` int NOT NULL,
  `type` enum('assignment','deadline','completion','update') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `related_id` int DEFAULT NULL,
  `related_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT '0',
  `created_on` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `operator_workload`
--

CREATE TABLE `operator_workload` (
  `workload_id` int NOT NULL,
  `user_id` int NOT NULL,
  `total_assignments` int DEFAULT '0',
  `active_assignments` int DEFAULT '0',
  `completed_assignments` int DEFAULT '0',
  `total_pages` int DEFAULT '0',
  `completed_pages` int DEFAULT '0',
  `efficiency_score` decimal(5,2) DEFAULT '0.00',
  `last_updated` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `projects`
--

CREATE TABLE `projects` (
  `id` int NOT NULL,
  `project_name` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `category_id` int NOT NULL,
  `subcategory_id` int DEFAULT NULL,
  `created_on` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_on` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int NOT NULL,
  `updated_by` int DEFAULT NULL,
  `subcategory` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `projects`
--

INSERT INTO `projects` (`id`, `project_name`, `category_id`, `subcategory_id`, `created_on`, `updated_on`, `created_by`, `updated_by`, `subcategory`) VALUES
(28, 'Midrate--IT', 20, 18, '2026-01-29 10:35:56', '2026-01-29 10:35:56', 1, 1, NULL),
(29, 'Head and Tail', 21, 19, '2026-01-29 11:33:18', '2026-01-29 11:33:18', 1, 1, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `project_incoming_files`
--

CREATE TABLE `project_incoming_files` (
  `id` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `input_file` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `project_id` int NOT NULL,
  `number_of_inputs` int NOT NULL,
  `input_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_on` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_by` int DEFAULT NULL,
  `updated_on` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `project_incoming_files`
--

INSERT INTO `project_incoming_files` (`id`, `input_file`, `project_id`, `number_of_inputs`, `input_type`, `created_by`, `created_on`, `updated_by`, `updated_on`) VALUES
('IN-20260129-303', 'Scope_of_Work_Professional_1769685949.pdf', 28, 0, 'N/A', NULL, '2026-01-29 11:25:49', NULL, '2026-01-29 11:25:49'),
('IN-20260129-482', 'edgd_1769687890.zip', 29, 0, 'N/A', NULL, '2026-01-29 11:58:10', NULL, '2026-01-29 11:58:10'),
('IN-20260129-689', 'rtchat-ci_1769688202.zip', 29, 457, 'Chapter', NULL, '2026-01-29 12:03:22', NULL, '2026-01-29 12:03:22');

-- --------------------------------------------------------

--
-- Table structure for table `subcategories`
--

CREATE TABLE `subcategories` (
  `id` int NOT NULL,
  `subcategory_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `category_id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `created_on` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_on` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subcategories`
--

INSERT INTO `subcategories` (`id`, `subcategory_name`, `category_id`, `created_at`, `updated_at`, `created_by`, `created_on`, `updated_on`, `updated_by`) VALUES
(18, 'Development', 20, '2026-01-29 09:38:23', '2026-01-29 09:38:28', 37, '2026-01-29 09:38:23', '2026-01-29 09:38:28', 37),
(19, 'XML', 21, '2026-01-29 11:32:53', '2026-01-29 11:32:53', 36, '2026-01-29 11:32:53', '2026-01-29 11:32:53', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tasks`
--

CREATE TABLE `tasks` (
  `id` int NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `projects_id` int DEFAULT NULL,
  `file_id` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `assigned_to` int NOT NULL,
  `created_by` int DEFAULT NULL,
  `priority` enum('Low','Medium','High') DEFAULT 'Medium',
  `status` enum('Pending','In Progress','Completed') DEFAULT 'Pending',
  `due_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_on` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tasks`
--

INSERT INTO `tasks` (`id`, `title`, `description`, `projects_id`, `file_id`, `assigned_to`, `created_by`, `priority`, `status`, `due_date`, `created_at`, `updated_at`, `created_on`) VALUES
(36, 'dhsakl', 'dag', 28, 'IN-20260129-303', 36, NULL, 'High', 'Pending', '2026-01-30', '2026-01-29 12:21:21', '2026-01-29 13:00:12', '2026-01-29 12:21:21'),
(37, 'XML', 'dsag', 29, 'IN-20260129-689', 38, NULL, 'High', 'Pending', '2026-01-30', '2026-01-29 13:03:53', '2026-01-29 13:03:53', '2026-01-29 13:03:53');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `role` enum('operator','admin','ceo','hr','tl','manager') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `email_id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `role`, `email_id`, `status`, `created_at`, `updated_at`, `password`) VALUES
(34, 'Subash', 'hr', 'hr@teramed.in', 'active', '2026-01-29 07:22:45', '2026-01-29 07:22:45', '$2y$10$cIqhTIP4to9PDPol8RS6F.5XVpL3Y4YEl9nHkfUjQ7DSaJ53lCpa2'),
(36, 'KALAISELVI S', 'operator', 'kalaiselvis@teramed.in', 'active', '2026-01-29 08:45:15', '2026-01-29 08:45:15', 'bala@123'),
(37, 'Bala', 'tl', 'balasaravanans@teramed.in', 'active', '2026-01-29 08:51:54', '2026-01-29 08:53:17', 'bala@123'),
(38, 'Arun', 'operator', 'aruns@teramed.in', 'active', '2026-01-29 09:10:03', '2026-01-29 09:10:03', 'bala@123'),
(39, 'DEEPAK RAJENDRAN', 'ceo', 'deepak@teramed.in', 'inactive', '2026-01-29 09:16:16', '2026-01-29 09:19:48', 'bala@123');

-- --------------------------------------------------------

--
-- Table structure for table `users_1`
--

CREATE TABLE `users_1` (
  `id` int NOT NULL,
  `username` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `role` enum('admin','ceo','manager','team_leader','operator','hr') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `email_id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_bank_details`
--

CREATE TABLE `user_bank_details` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `account_holder_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `bank_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `branch_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `account_number` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `ifsc_code` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `bank_address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `bank_pincode` varchar(6) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `account_type` enum('savings','current') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `cancelled_cheque` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `verification_status` enum('pending','verified') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_bank_details`
--

INSERT INTO `user_bank_details` (`id`, `user_id`, `account_holder_name`, `bank_name`, `branch_name`, `account_number`, `ifsc_code`, `bank_address`, `bank_pincode`, `account_type`, `cancelled_cheque`, `verification_status`, `created_at`) VALUES
(1, 34, 'SUBASH', 'Indian Overseas Bank', 'TRIPLICANE', '438924675467', 'THJK34457TY', '16/33 karpaga kanniyamman koil Street', '600005', 'savings', NULL, 'verified', '2026-01-29 08:41:04'),
(2, 36, 'KALAISELVI S', 'Indian Overseas Bank', 'TRIPLICANE', '438924865467', 'THJK34567TY', '16/33 karpaga kanniyamman koil Street', '600005', 'savings', NULL, 'verified', '2026-01-29 08:45:15'),
(3, 37, 'BALA ', 'Indian Overseas Bank', 'TRIPLICANE', '438924675467', 'THJK34457TY', '16/33 karpaga kanniyamman koil Street', '600005', 'savings', NULL, 'verified', '2026-01-29 08:51:54'),
(4, 38, 'Arun', 'Indian Overseas Bank', 'Vridhachalam', '438924345467', 'THJK3445776', '16/33 karpaga kanniyamman koil Street', '600005', 'savings', NULL, 'verified', '2026-01-29 09:10:03'),
(5, 39, 'DEEPAK RAJENDRAN', 'Indian Overseas Bank', 'TRIPLICANE', '438924345467', 'THJK3445776', '16/33 karpaga kanniyamman koil Street', '600005', 'savings', NULL, 'verified', '2026-01-29 09:16:16');

-- --------------------------------------------------------

--
-- Table structure for table `user_education`
--

CREATE TABLE `user_education` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `qualification` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `degree` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `specialization` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `institution_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `university` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `year_of_passing` year DEFAULT NULL,
  `percentage` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `certificate_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_education`
--

INSERT INTO `user_education` (`id`, `user_id`, `qualification`, `degree`, `specialization`, `institution_name`, `university`, `year_of_passing`, `percentage`, `certificate_path`, `created_at`) VALUES
(1, 34, 'Bachelor', 'BE', 'CSE', 'st.joseph engineering college', 'Anna', '2015', '9.4', NULL, '2026-01-29 08:41:04'),
(3, 36, 'Bachelor', 'BE', 'CSE', 'st.joseph engineering college', 'Anna', '2024', '97%', NULL, '2026-01-29 08:45:15'),
(4, 37, 'Bachelor', 'BE', 'CSE', 'st.joseph engineering college', 'Anna', '2015', '9.4', NULL, '2026-01-29 08:51:54'),
(5, 38, 'Bachelor', 'BE', 'CSE', 'st.joseph engineering college', 'Anna', '2015', '9.8', NULL, '2026-01-29 09:10:03'),
(6, 39, 'BACHELOR', 'BE', 'CSE', 'st.joseph engineering college', 'Anna', '2024', '9.5', NULL, '2026-01-29 09:16:16');

-- --------------------------------------------------------

--
-- Table structure for table `user_personal_info`
--

CREATE TABLE `user_personal_info` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `full_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `phone_no` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `alternate_phone` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `gender` enum('male','female','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `blood_group` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `marital_status` enum('single','married') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `aadhaar_no` varchar(12) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `pancard_no` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `nationality` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `present_address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `permanent_address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `city` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `state` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `country` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `pincode` varchar(6) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `emergency_contact_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `emergency_contact_no` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `user_photo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_personal_info`
--

INSERT INTO `user_personal_info` (`id`, `user_id`, `full_name`, `phone_no`, `alternate_phone`, `dob`, `gender`, `blood_group`, `marital_status`, `aadhaar_no`, `pancard_no`, `nationality`, `present_address`, `permanent_address`, `city`, `state`, `country`, `pincode`, `emergency_contact_name`, `emergency_contact_no`, `user_photo`, `created_at`, `updated_at`) VALUES
(2, 34, 'SUBASH', '7868908976', '8677564567', '1990-09-09', 'male', 'B+', 'single', '54783732345', 'G3J4GDKJ3O', 'Indian', '16/33 karpaga kanniyamman koil Street', '', 'Chennai', 'Tamilnadu', 'India', '600005', 'Kalaiselvi', '', NULL, '2026-01-29 08:41:04', '2026-01-29 08:41:04'),
(4, 36, 'KALAISELVI S', '7868908976', '9482845674', '2003-02-09', 'female', 'B+', 'single', '54783453456', 'H3J5CDKJ3O', 'Indian', '16/33 karpaga kanniyamman koil Street', 'Guindy chennai-5', 'Chennai', 'Tamilnadu', 'India', '600005', 'Kalaiselvi', '', NULL, '2026-01-29 08:45:15', '2026-01-29 08:45:15'),
(5, 37, 'Bala', '7868908945', '6385925032', '2002-05-06', 'male', 'B+', 'single', '54783733477', 'FQYPB8723C', 'Indian', '16/33 karpaga kanniyamman koil Street', 'Guindy chennai', 'Chennai', 'Tamilnadu', 'India', '600005', 'Kalaiselvi', '', NULL, '2026-01-29 08:51:54', '2026-01-29 08:51:54'),
(6, 38, 'ARUN', '7954903305', '9482847274', '2001-09-18', 'male', 'B+', 'single', '54783733477', 'FQYPB8723C', 'Indian', '16/33 karpaga kanniyamman koil Street', 'Guindy chennai', 'Chennai', 'Tamilnadu', 'India', '600005', 'KALAI', '7010236567', NULL, '2026-01-29 09:10:03', '2026-01-29 09:10:03'),
(7, 39, 'DEEPAK RAJENDRAN', '7868908976', '6385925632', '1990-05-30', 'male', 'B+', 'single', '6784083456', 'H3J4GDKJ6U', 'Indian', '16/33 karpaga kanniyamman koil Street', '11/10 kk nagar chennai', 'Chennai', 'Tamilnadu', 'India', '600005', 'Kalaiselvi', '', NULL, '2026-01-29 09:16:16', '2026-01-29 09:16:16');

-- --------------------------------------------------------

--
-- Table structure for table `user_salary_details`
--

CREATE TABLE `user_salary_details` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `employee_id` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `department` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `designation` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `salary_type` enum('monthly','hourly') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `basic_salary` decimal(10,2) DEFAULT NULL,
  `hra` decimal(10,2) DEFAULT NULL,
  `allowances` decimal(10,2) DEFAULT NULL,
  `deductions` decimal(10,2) DEFAULT NULL,
  `gross_salary` decimal(10,2) DEFAULT NULL,
  `net_salary` decimal(10,2) DEFAULT NULL,
  `payment_mode` enum('bank','cash') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `salary_credit_date` date DEFAULT NULL,
  `pf_number` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `uan_number` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `esic_number` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `tax_slab` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` enum('active','hold') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_salary_details`
--

INSERT INTO `user_salary_details` (`id`, `user_id`, `employee_id`, `department`, `designation`, `salary_type`, `basic_salary`, `hra`, `allowances`, `deductions`, `gross_salary`, `net_salary`, `payment_mode`, `salary_credit_date`, `pf_number`, `uan_number`, `esic_number`, `tax_slab`, `status`, `created_at`) VALUES
(1, 34, 'TER00047', 'IT', 'HR', 'monthly', 10000.00, 0.00, 0.00, 0.00, 10000.00, 10000.00, 'bank', NULL, '', '', '', '', 'active', '2026-01-29 08:41:04'),
(3, 36, 'TER00046', 'IT', 'DEVELOPER', 'monthly', 10000.00, 0.00, 0.00, 0.00, 10000.00, 10000.00, 'bank', NULL, '', '', '', '', 'active', '2026-01-29 08:45:15'),
(4, 37, 'TER00044', 'IT', 'DEVELOPER', 'monthly', 10000.00, 0.00, 0.00, 0.00, 10000.00, 10000.00, 'bank', NULL, '', '', '', '', 'active', '2026-01-29 08:51:54'),
(5, 38, 'TER0004', 'IT', 'SYSTEM ENGINEER', 'monthly', 10000.00, 0.00, 0.00, 0.00, 10000.00, 10000.00, 'bank', NULL, '', '', '', '', 'active', '2026-01-29 09:10:03'),
(6, 39, 'TER00056', 'IT', 'DEVELOPER', 'monthly', 20000.00, 0.00, 0.00, 0.00, 20000.00, 20000.00, 'bank', NULL, '', '', '', '', 'active', '2026-01-29 09:16:16');

-- --------------------------------------------------------

--
-- Table structure for table `user_work_experience`
--

CREATE TABLE `user_work_experience` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `company_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `designation` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `employment_type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `skills` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `job_description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `years_of_experience` decimal(4,1) NOT NULL DEFAULT '0.0',
  `previous_work_location` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_work_experience`
--

INSERT INTO `user_work_experience` (`id`, `user_id`, `company_name`, `designation`, `employment_type`, `start_date`, `end_date`, `skills`, `job_description`, `created_at`, `years_of_experience`, `previous_work_location`) VALUES
(1, 34, 'TK Enterprises', 'HR', 'full_time', '2025-01-14', '2026-01-21', 'HR dashboard, payslip tax and gst handling', 'wer', '2026-01-29 08:41:04', 1.0, 'Guindy chennai'),
(2, 36, 'TERAMED TECHNOLOGIES', 'DEVELOPER', 'full_time', '2025-01-06', '2026-01-29', 'HTML, CSS, LARAVEL', 'WELLL ORDER', '2026-01-29 08:45:15', 1.0, 'KK nagar chennai'),
(3, 37, 'TERAMED TECHNOLOGIES', 'DEVELOPER', 'full_time', '2024-01-29', '2026-01-29', 'HTML, CSS, LARAVEL', 'dsdggdf', '2026-01-29 08:51:54', 2.0, ''),
(4, 38, 'TERAMED TECHNOLOGIES', 'DEVELOPER', 'full_time', '2025-01-27', '2026-01-30', 'HTML, CSS, LARAVEL', 'MLDSWE', '2026-01-29 09:10:03', 1.0, 'Guindy'),
(5, 39, 'TERAMED TECHNOLOGIES', 'DEVELOPER', 'full_time', '2024-05-29', '2026-01-28', 'HTML, CSS, LARAVEL', 'SDSGDFH', '2026-01-29 09:16:16', 1.0, 'Guindy');

-- --------------------------------------------------------

--
-- Structure for view `daily_attendance_summary`
--
DROP TABLE IF EXISTS `daily_attendance_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `daily_attendance_summary`  AS SELECT cast(`a`.`login_time` as date) AS `attendance_date`, count(distinct `a`.`user_id`) AS `total_present`, sum((case when (`a`.`status` = 'present') then 1 else 0 end)) AS `on_time`, sum((case when (`a`.`status` = 'late') then 1 else 0 end)) AS `late`, sum((case when (`a`.`status` = 'half_day') then 1 else 0 end)) AS `half_day`, avg((case when (`a`.`logout_time` is not null) then timestampdiff(SECOND,`a`.`login_time`,`a`.`logout_time`) else NULL end)) AS `avg_work_seconds` FROM `attendance` AS `a` GROUP BY cast(`a`.`login_time` as date) ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `active_sessions`
--
ALTER TABLE `active_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `session_id` (`session_id`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `login_time` (`login_time`),
  ADD KEY `status` (`status`),
  ADD KEY `idx_work_date` (`work_date`),
  ADD KEY `idx_user_date` (`user_id`,`work_date`),
  ADD KEY `idx_overtime` (`is_overtime`),
  ADD KEY `idx_user_login_date` (`user_id`,`login_time`),
  ADD KEY `idx_status_date` (`status`,`login_time`),
  ADD KEY `idx_logout_null` (`user_id`,`logout_time`),
  ADD KEY `idx_work_date_user` (`work_date`,`user_id`),
  ADD KEY `idx_status_work_date` (`status`,`work_date`);

--
-- Indexes for table `attendance_settings`
--
ALTER TABLE `attendance_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `updated_by` (`updated_by`);

--
-- Indexes for table `converted_pages`
--
ALTER TABLE `converted_pages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `leaves`
--
ALTER TABLE `leaves`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `start_date` (`start_date`),
  ADD KEY `end_date` (`end_date`),
  ADD KEY `status` (`status`),
  ADD KEY `leaves_ibfk_2` (`approved_by`);

--
-- Indexes for table `monthly_attendance_summary`
--
ALTER TABLE `monthly_attendance_summary`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_user_month_year` (`user_id`,`month`,`year`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `operator_workload`
--
ALTER TABLE `operator_workload`
  ADD PRIMARY KEY (`workload_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `projects`
--
ALTER TABLE `projects`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `updated_by` (`updated_by`);

--
-- Indexes for table `project_incoming_files`
--
ALTER TABLE `project_incoming_files`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_pif_project` (`project_id`),
  ADD KEY `fk_pif_created_by` (`created_by`),
  ADD KEY `fk_pif_updated_by` (`updated_by`);

--
-- Indexes for table `subcategories`
--
ALTER TABLE `subcategories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_category` (`category_id`);

--
-- Indexes for table `tasks`
--
ALTER TABLE `tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `assigned_to` (`assigned_to`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `fk_tasks_project` (`projects_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email_id` (`email_id`);

--
-- Indexes for table `users_1`
--
ALTER TABLE `users_1`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email_id` (`email_id`);

--
-- Indexes for table `user_bank_details`
--
ALTER TABLE `user_bank_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `user_education`
--
ALTER TABLE `user_education`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `user_personal_info`
--
ALTER TABLE `user_personal_info`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `user_salary_details`
--
ALTER TABLE `user_salary_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `user_work_experience`
--
ALTER TABLE `user_work_experience`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `active_sessions`
--
ALTER TABLE `active_sessions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=135;

--
-- AUTO_INCREMENT for table `attendance_settings`
--
ALTER TABLE `attendance_settings`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `leaves`
--
ALTER TABLE `leaves`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `monthly_attendance_summary`
--
ALTER TABLE `monthly_attendance_summary`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `projects`
--
ALTER TABLE `projects`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `subcategories`
--
ALTER TABLE `subcategories`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `tasks`
--
ALTER TABLE `tasks`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `user_bank_details`
--
ALTER TABLE `user_bank_details`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `user_education`
--
ALTER TABLE `user_education`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `user_personal_info`
--
ALTER TABLE `user_personal_info`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `user_salary_details`
--
ALTER TABLE `user_salary_details`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `user_work_experience`
--
ALTER TABLE `user_work_experience`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `leaves`
--
ALTER TABLE `leaves`
  ADD CONSTRAINT `leaves_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `leaves_ibfk_2` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `subcategories`
--
ALTER TABLE `subcategories`
  ADD CONSTRAINT `fk_subcategories_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `tasks`
--
ALTER TABLE `tasks`
  ADD CONSTRAINT `fk_tasks_project` FOREIGN KEY (`projects_id`) REFERENCES `projects` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `tasks_ibfk_1` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `tasks_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
