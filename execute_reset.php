<?php
require 'd:/Portal/db.php';

try {
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");

    // 1. Clear dependent/log tables
    $pdo->exec("DELETE FROM parent_student");
    $pdo->exec("DELETE FROM student_fees");
    $pdo->exec("DELETE FROM student_notifications");
    $pdo->exec("DELETE FROM assignment_submissions");
    $pdo->exec("DELETE FROM test_results");
    $pdo->exec("DELETE FROM attendance");
    $pdo->exec("DELETE FROM timetable");
    $pdo->exec("DELETE FROM assignments");
    $pdo->exec("DELETE FROM tests");
    $pdo->exec("DELETE FROM study_materials");
    $pdo->exec("DELETE FROM syllabus_progress");
    $pdo->exec("DELETE FROM faculty_notices");
    $pdo->exec("DELETE FROM faculty_sections");
    $pdo->exec("DELETE FROM faculty_subjects");
    $pdo->exec("DELETE FROM activities");
    $pdo->exec("DELETE FROM leave_requests");
    $pdo->exec("DELETE FROM messages");
    $pdo->exec("DELETE FROM admission_applications");

    // 2. Clear core entities
    $pdo->exec("DELETE FROM students");
    $pdo->exec("DELETE FROM parents");
    $pdo->exec("DELETE FROM faculty");

    // Reset Class Incharge assignments on sections
    $pdo->exec("UPDATE sections SET teacher_id = NULL");

    // Ensure core academic lookups (Groups, Subjects, Sections) exist for enrollment
    $pdo->exec("INSERT IGNORE INTO groups_lookup (id, name) VALUES 
    (1, 'Pre-Medical'), (2, 'Pre-Engineering'), (3, 'Computer Science'), (4, 'Humanities');");

    $pdo->exec("INSERT IGNORE INTO subjects (id, name, code, credit_hours, program, semester, course_type, status) VALUES 
    (1, 'Database Systems', 'CS-201', 3, 'Computer Science', '1st Year', 'Core', 'Active'),
    (2, 'Physics', 'PHY-101', 4, 'Pre-Engineering', '1st Year', 'Core', 'Active'),
    (3, 'Chemistry', 'CHM-101', 4, 'Pre-Medical', '1st Year', 'Core', 'Active'),
    (4, 'Mathematics', 'MATH-101', 3, 'Pre-Engineering', '1st Year', 'Core', 'Active'),
    (5, 'English', 'ENG-101', 3, 'Computer Science', '1st Year', 'Core', 'Active');");

    $pdo->exec("INSERT IGNORE INTO sections (id, name, class_year, group_id, capacity) VALUES 
    (1, 'BSCS-5A', 'XI', 3, 40),
    (2, 'XI Pre-Engineering A', 'XI', 2, 40),
    (3, 'XI Pre-Medical A', 'XI', 1, 40);");

    // 3. Clear non-admin users
    $pdo->exec("DELETE FROM users WHERE (role != 'admin' AND is_admin = 0) OR email = 'ahmed@horizon.edu.pk' OR (id != 1 AND email != 'admin@horizon.edu.pk')");

    // Check Admin user and set password hash to 'admin001'
    $adminHash = password_hash('admin001', PASSWORD_DEFAULT);
    $stmtAdmin = $pdo->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
    $adminId = $stmtAdmin->fetchColumn();

    if ($adminId) {
        $upd = $pdo->prepare("UPDATE users SET password_hash = :h, is_admin = 1 WHERE id = :id");
        $upd->execute([':h' => $adminHash, ':id' => $adminId]);
    } else {
        $ins = $pdo->prepare("INSERT INTO users (role, is_admin, email, password_hash, full_name) VALUES ('admin', 1, 'admin@horizon.edu.pk', :h, 'College Admin')");
        $ins->execute([':h' => $adminHash]);
    }

    // 4. Reset auto increments
    $tablesToReset = [
        'parent_student', 'student_fees', 'student_notifications', 'assignment_submissions',
        'test_results', 'attendance', 'timetable', 'assignments', 'tests',
        'study_materials', 'syllabus_progress', 'faculty_notices', 'activities',
        'students', 'parents', 'faculty', 'leave_requests', 'messages', 'admission_applications'
    ];
    foreach ($tablesToReset as $t) {
        try {
            $pdo->exec("ALTER TABLE `$t` AUTO_INCREMENT = 1");
        } catch (Exception $ex) {
            // Ignore if table auto_increment reset fails
        }
    }

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
    echo "Data reset completed successfully. Admin password set to admin001.\n";
} catch (Exception $e) {
    echo "Reset Error: " . $e->getMessage() . "\n";
}
