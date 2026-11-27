<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");
require_once 'db.php';
require_once 'mailer.php';

// Auto-create test_schedule table if it doesn't exist
$pdo->exec("CREATE TABLE IF NOT EXISTS test_schedule (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    section_id INT UNSIGNED NOT NULL,
    test_date DATE NOT NULL,
    day_name VARCHAR(20) NOT NULL,
    subject_name VARCHAR(150) NOT NULL,
    syllabus TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ts_section FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

// Auto-create scheme_of_studies table if it doesn't exist
$pdo->exec("CREATE TABLE IF NOT EXISTS scheme_of_studies (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    section_id INT UNSIGNED NOT NULL,
    study_date DATE NOT NULL,
    day_name VARCHAR(20) NOT NULL,
    subject_name VARCHAR(100) NOT NULL,
    topic_title TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_sos_section FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

// --- HANDLE ADMIN AUTHENTICATION (LOGIN & FORGOT PASSWORD) ---
$authError = '';
$authSuccess = '';
$showOtpView = false;
$otpEmail = '';

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $_SESSION = array();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    @session_destroy();
    header('Location: admin.php');
    exit;
}

if (isset($_POST['auth_action'])) {
    $authAction = $_POST['auth_action'];

    if ($authAction === 'login') {
        $email = trim($_POST['email'] ?? '');
        $pass  = $_POST['password'] ?? '';

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :e AND (role = 'admin' OR is_admin = 1) AND is_active = 1 LIMIT 1");
        $stmt->execute([':e' => $email]);
        $u = $stmt->fetch();

        if ($u && password_verify($pass, $u['password_hash'])) {
            $_SESSION['admin_user_id'] = $u['id'];
            $_SESSION['admin_user_name'] = $u['full_name'];
            $_SESSION['admin_email'] = $u['email'];
            header('Location: admin.php');
            exit;
        } else {
            $authError = 'Invalid email or password.';
        }
    } elseif ($authAction === 'forgot_request') {
        $email = trim($_POST['email'] ?? '');
        $stmt  = $pdo->prepare("SELECT * FROM users WHERE email = :e AND (role = 'admin' OR is_admin = 1) LIMIT 1");
        $stmt->execute([':e' => $email]);
        $u = $stmt->fetch();

        if ($u) {
            $otp = sprintf('%06d', random_int(100000, 999999));
            $exp = date('Y-m-d H:i:s', strtotime('+15 minutes'));
            $ins = $pdo->prepare("INSERT INTO password_resets (email, otp, expires_at) VALUES (:e, :o, :exp)");
            $ins->execute([':e' => $email, ':o' => $otp, ':exp' => $exp]);
            sendOTPEmail($email, $u['full_name'], $otp);
            $showOtpView = true;
            $otpEmail = $email;
            $authSuccess = 'OTP code has been sent to your registered email address.';
        } else {
            $authError = 'No Admin account found with that registered email address.';
        }
    } elseif ($authAction === 'forgot_verify') {
        $email    = trim($_POST['email'] ?? '');
        $otp      = trim($_POST['otp'] ?? '');
        $newPass  = $_POST['new_password'] ?? '';
        $confPass = $_POST['confirm_password'] ?? '';

        if (empty($newPass) || strlen($newPass) < 6) {
            $authError = 'Password must be at least 6 characters long.';
            $showOtpView = true;
            $otpEmail = $email;
        } elseif ($newPass !== $confPass) {
            $authError = 'Passwords do not match.';
            $showOtpView = true;
            $otpEmail = $email;
        } else {
            $chk = $pdo->prepare("SELECT id FROM password_resets WHERE email = :e AND otp = :o AND is_used = 0 AND expires_at >= NOW() ORDER BY id DESC LIMIT 1");
            $chk->execute([':e' => $email, ':o' => $otp]);
            $resetId = $chk->fetchColumn();

            if ($resetId) {
                $hash = password_hash($newPass, PASSWORD_DEFAULT);
                $upd  = $pdo->prepare("UPDATE users SET password_hash = :h WHERE email = :e");
                $upd->execute([':h' => $hash, ':e' => $email]);
                $updPr = $pdo->prepare("UPDATE password_resets SET is_used = 1 WHERE id = :id");
                $updPr->execute([':id' => $resetId]);
                $authSuccess = 'Password updated successfully! You can now log in with your new password.';
            } else {
                $authError = 'Invalid or expired OTP code. Please try requesting a new OTP.';
                $showOtpView = true;
                $otpEmail = $email;
            }
        }
    }
}

// RENDER LOGIN SCREEN IF ADMIN NOT LOGGED IN
if (empty($_SESSION['admin_user_id'])) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Portal Login — Horizon Intermediate College</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500;600&display=swap" rel="stylesheet">
    <style>
    :root{
      --navy:#0e1a32;--navy-deep:#09111f;--gold:#C9A24B;--gold-soft:#E9D9AE;
      --paper:#111420;--ink:#EDF0F7;--slate:#8facc8;--line:rgba(201,162,75,0.18);
      --glass-bg:rgba(255,255,255,0.06);--glass-border:rgba(201,162,75,0.25);
    }
    *{box-sizing:border-box;margin:0;padding:0;}
    body{
      font-family:'Plus Jakarta Sans',sans-serif;
      background:
        radial-gradient(ellipse 80% 60% at 15% 10%,#0d3a6e 0%,transparent 50%),
        radial-gradient(ellipse 60% 50% at 85% 20%,#0a4a5a 0%,transparent 45%),
        radial-gradient(ellipse 70% 55% at 50% 85%,#163050 0%,transparent 50%),
        linear-gradient(160deg,#050c1a 0%,#071320 40%,#080f1e 70%,#040a16 100%);
      background-attachment:fixed;color:var(--ink);min-height:100vh;
      display:flex;flex-direction:column;align-items:center;justify-content:center;padding:24px;
    }
    .brand-header{position:absolute;top:28px;left:32px;display:flex;align-items:center;gap:12px;text-decoration:none;color:inherit;}
    .seal{width:38px;height:38px;}
    .brand-text h1{font-family:'Lora',serif;font-size:15px;font-weight:600;}
    .brand-text p{font-size:10.5px;color:var(--gold-soft);letter-spacing:1.4px;text-transform:uppercase;}
    
    .card{
      max-width:440px;width:100%;background:var(--glass-bg);
      border:1px solid var(--glass-border);border-radius:18px;padding:36px 32px;
      backdrop-filter:blur(16px);box-shadow:0 12px 40px rgba(0,0,0,0.5);
    }
    .card h2{font-family:'Lora',serif;font-size:24px;font-weight:700;color:#fff;text-align:center;margin-bottom:6px;}
    .card p.sub{font-size:13.5px;color:var(--slate);text-align:center;margin-bottom:26px;}
    .field{margin-bottom:18px;display:flex;flex-direction:column;gap:6px;}
    .field label{font-size:12px;font-weight:700;color:var(--gold-soft);text-transform:uppercase;letter-spacing:.8px;}
    .field input{
      background:rgba(0,0,0,0.35);border:1px solid var(--glass-border);border-radius:9px;
      padding:12px 14px;color:#fff;font-size:14px;outline:none;
    }
    .field input:focus{border-color:var(--gold);box-shadow:0 0 0 2px rgba(201,162,75,0.25);}
    .btn-submit{
      width:100%;padding:13px;border-radius:9px;background:var(--gold);color:#09111f;
      font-size:14px;font-weight:700;border:none;cursor:pointer;margin-top:10px;
    }
    .btn-submit:hover{background:#d9b76a;}
    .alert{padding:12px 14px;border-radius:8px;font-size:13px;margin-bottom:20px;}
    .alert.error{background:rgba(235,87,87,0.18);border:1px solid rgba(235,87,87,0.4);color:#ff9b9b;}
    .alert.success{background:rgba(111,190,140,0.18);border:1px solid rgba(111,190,140,0.4);color:#6FBE8C;}
    .forgot-link{display:block;text-align:right;font-size:12px;color:var(--slate);text-decoration:none;margin-top:4px;}
    .forgot-link:hover{color:var(--gold);}
    .toggle-box{text-align:center;margin-top:20px;padding-top:16px;border-top:1px solid var(--line);}
    .toggle-box a{color:var(--gold-soft);font-size:13px;text-decoration:none;}
    .toggle-box a:hover{text-decoration:underline;}
    </style>
    </head>
    <body>
      <a class="brand-header" href="index.php">
        <svg class="seal" viewBox="0 0 48 48"><circle cx="24" cy="24" r="22" fill="none" stroke="#C9A24B" stroke-width="1.6"/><circle cx="24" cy="24" r="17" fill="none" stroke="#C9A24B" stroke-width="1"/><path d="M24 12 L34 18 L34 30 L24 36 L14 30 L14 18 Z" fill="none" stroke="#EDEFF5" stroke-width="1.3"/><text x="24" y="27" text-anchor="middle" font-family="Lora,serif" font-size="11" font-weight="700" fill="#EDEFF5">HC</text></svg>
        <div class="brand-text"><h1>Horizon Intermediate College</h1><p>Session 2026–27</p></div>
      </a>

      <div class="card">
        <?php if ($authError): ?><div class="alert error"><?= htmlspecialchars($authError) ?></div><?php endif; ?>
        <?php if ($authSuccess): ?><div class="alert success"><?= htmlspecialchars($authSuccess) ?></div><?php endif; ?>

        <?php if ($showOtpView): ?>
          <h2>Reset Password</h2>
          <p class="sub">Enter the OTP sent to <?= htmlspecialchars($otpEmail) ?> and your new password.</p>
          <form method="post" action="admin.php">
            <input type="hidden" name="auth_action" value="forgot_verify">
            <input type="hidden" name="email" value="<?= htmlspecialchars($otpEmail) ?>">
            <div class="field">
              <label>6-Digit OTP Code</label>
              <input type="text" name="otp" placeholder="123456" maxlength="6" required style="letter-spacing:4px;font-size:18px;text-align:center;">
            </div>
            <div class="field">
              <label>New Password</label>
              <input type="password" name="new_password" required placeholder="At least 6 characters">
            </div>
            <div class="field">
              <label>Confirm New Password</label>
              <input type="password" name="confirm_password" required placeholder="Re-enter new password">
            </div>
            <button type="submit" class="btn-submit">Reset Password &rarr;</button>
          </form>
          <div class="toggle-box"><a href="admin.php">Back to Admin Login</a></div>
        <?php elseif (isset($_GET['mode']) && $_GET['mode'] === 'forgot'): ?>
          <h2>Forgot Password</h2>
          <p class="sub">Enter your registered Admin email to receive a password reset OTP.</p>
          <form method="post" action="admin.php">
            <input type="hidden" name="auth_action" value="forgot_request">
            <div class="field">
              <label>Registered Admin Email</label>
              <input type="email" name="email" required placeholder="admin@horizon.edu.pk">
            </div>
            <button type="submit" class="btn-submit">Send OTP Code &rarr;</button>
          </form>
          <div class="toggle-box"><a href="admin.php">Back to Admin Login</a></div>
        <?php else: ?>
          <h2>Admin Portal Login</h2>
          <p class="sub">College Administration System</p>
          <form method="post" action="admin.php">
            <input type="hidden" name="auth_action" value="login">
            <div class="field">
              <label>Admin Email</label>
              <input type="email" name="email" required placeholder="admin@horizon.edu.pk">
            </div>
            <div class="field">
              <div style="display:flex;justify-content:space-between;align-items:center;">
                <label>Password</label>
                <a class="forgot-link" href="admin.php?mode=forgot">Forgot Password?</a>
              </div>
              <input type="password" name="password" required placeholder="••••••••">
            </div>
            <button type="submit" class="btn-submit">Log In to Portal &rarr;</button>
          </form>
          <div class="toggle-box"><a href="index.php">&larr; Return to College Homepage</a></div>
        <?php endif; ?>
      </div>
    </body>
    </html>
    <?php
    exit;
}

// Fetch authenticated Admin user details from DB
$adminUser = null;
if (!empty($_SESSION['admin_user_id'])) {
    $stmtAdminUser = $pdo->prepare("SELECT * FROM users WHERE id = :id AND (role = 'admin' OR is_admin = 1) LIMIT 1");
    $stmtAdminUser->execute([':id' => $_SESSION['admin_user_id']]);
    $adminUser = $stmtAdminUser->fetch();
}

$adminName     = $adminUser['full_name'] ?? 'College Admin';
$adminEmail    = $adminUser['email'] ?? 'admin@horizon.edu.pk';
$adminPhone    = !empty($adminUser['phone']) ? $adminUser['phone'] : '—';
$adminIdLabel  = 'ADM-' . sprintf('%03d', $adminUser['id'] ?? 1);

$nPartsAdmin   = explode(' ', trim($adminName));
$adminInitials = strtoupper(substr($nPartsAdmin[0] ?? 'A', 0, 1) . (isset($nPartsAdmin[count($nPartsAdmin) - 1]) ? substr($nPartsAdmin[count($nPartsAdmin) - 1], 0, 1) : ''));

$flash = [];

// Helper function for normalizing CNIC (e.g. 37405-1234567-1)
if (!function_exists('normalizeCNIC')) {
    function normalizeCNIC($cnic) {
        $digits = preg_replace('/[^0-9]/', '', $cnic);
        if (strlen($digits) === 13) {
            return substr($digits,0,5) . '-' . substr($digits,5,7) . '-' . substr($digits,12,1);
        }
        return trim($cnic);
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // --- Save / Update Section (Class) & Assign Class Incharge ---
    if ($action === 'save_section') {
        $secId     = (int)($_POST['section_id'] ?? 0);
        $name      = trim($_POST['name'] ?? '');
        $classYear = $_POST['class_year'] ?? 'XI';
        $groupName = $_POST['group_name'] ?? 'Pre-Medical';
        $teacherId = !empty($_POST['teacher_id']) ? (int)$_POST['teacher_id'] : null;
        $capacity  = (int)($_POST['capacity'] ?? 40);

        $gStmt = $pdo->prepare("SELECT id FROM groups_lookup WHERE name = :g");
        $gStmt->execute([':g' => $groupName]);
        $groupId = $gStmt->fetchColumn() ?: 1;

        if ($secId > 0) {
            $upd = $pdo->prepare("UPDATE sections SET name = :name, class_year = :cy, group_id = :gid, teacher_id = :tid, capacity = :cap WHERE id = :id");
            $upd->execute([':name' => $name, ':cy' => $classYear, ':gid' => $groupId, ':tid' => $teacherId, ':cap' => $capacity, ':id' => $secId]);
            $flash = ['msg' => 'Class / Section updated. Class Incharge assigned.', 'type' => 'success', 'tab' => 'sections'];
        } else {
            $ins = $pdo->prepare("INSERT INTO sections (name, class_year, group_id, teacher_id, capacity) VALUES (:name, :cy, :gid, :tid, :cap)");
            $ins->execute([':name' => $name, ':cy' => $classYear, ':gid' => $groupId, ':tid' => $teacherId, ':cap' => $capacity]);
            $flash = ['msg' => 'New Class / Section created with Class Incharge.', 'type' => 'success', 'tab' => 'sections'];
        }
    }

    // --- Assign / Reassign Class Incharge Directly ---
    if ($action === 'assign_incharge') {
        $secId     = (int)($_POST['section_id'] ?? 0);
        $teacherId = !empty($_POST['teacher_id']) ? (int)$_POST['teacher_id'] : null;

        if ($secId > 0) {
            $upd = $pdo->prepare("UPDATE sections SET teacher_id = :tid WHERE id = :id");
            $upd->execute([':tid' => $teacherId, ':id' => $secId]);
            $flash = ['msg' => 'Class Incharge assigned successfully.', 'type' => 'success', 'tab' => 'sections'];
        }
    }

    // --- Assign / Reassign Course Teacher for Section ---
    if ($action === 'assign_course_teacher') {
        $secId = (int)($_POST['section_id'] ?? 0);
        $subId = (int)($_POST['subject_id'] ?? 0);
        $facId = !empty($_POST['faculty_id']) ? (int)$_POST['faculty_id'] : null;

        if ($secId > 0 && $subId > 0) {
            $del = $pdo->prepare("DELETE FROM faculty_sections WHERE section_id = :sec AND subject_id = :sub");
            $del->execute([':sec' => $secId, ':sub' => $subId]);

            if ($facId > 0) {
                $ins = $pdo->prepare("INSERT INTO faculty_sections (faculty_id, section_id, subject_id) VALUES (:fac, :sec, :sub)");
                $ins->execute([':fac' => $facId, ':sec' => $secId, ':sub' => $subId]);
                $flash = [
                    'msg' => 'Course teacher assigned successfully.',
                    'type' => 'success',
                    'tab' => 'sections',
                    'open_modal' => 'course_teacher',
                    'open_sec_id' => $secId
                ];
            } else {
                $flash = [
                    'msg' => 'Course teacher assignment unassigned.',
                    'type' => 'success',
                    'tab' => 'sections',
                    'open_modal' => 'course_teacher',
                    'open_sec_id' => $secId
                ];
            }
        }
    }

    // --- Approve Faculty Application / Leave Request ---
    if ($action === 'approve_application') {
        $appId = (int)($_POST['application_id'] ?? 0);
        $adminNote = trim($_POST['admin_note'] ?? 'Approved by Admin');
        if ($appId > 0) {
            $upd = $pdo->prepare("UPDATE leave_requests SET status = 'Approved', admin_note = :note WHERE id = :id");
            $upd->execute([':note' => $adminNote, ':id' => $appId]);
            $flash = ['msg' => 'Faculty application approved successfully.', 'type' => 'success', 'tab' => 'applications'];
        }
    }

    // --- Reject Faculty Application / Leave Request ---
    if ($action === 'reject_application') {
        $appId = (int)($_POST['application_id'] ?? 0);
        $adminNote = trim($_POST['admin_note'] ?? 'Rejected by Admin');
        if ($appId > 0) {
            $upd = $pdo->prepare("UPDATE leave_requests SET status = 'Rejected', admin_note = :note WHERE id = :id");
            $upd->execute([':note' => $adminNote, ':id' => $appId]);
            $flash = ['msg' => 'Faculty application rejected.', 'type' => 'success', 'tab' => 'applications'];
        }
    }

    // --- Remove Course Teacher Assignment ---
    if ($action === 'remove_course_teacher') {
        $secId = (int)($_POST['section_id'] ?? 0);
        $subId = (int)($_POST['subject_id'] ?? 0);

        if ($secId > 0 && $subId > 0) {
            $del = $pdo->prepare("DELETE FROM faculty_sections WHERE section_id = :sec AND subject_id = :sub");
            $del->execute([':sec' => $secId, ':sub' => $subId]);
            $flash = [
                'msg' => 'Course teacher assignment removed.',
                'type' => 'success',
                'tab' => 'sections',
                'open_modal' => 'course_teacher',
                'open_sec_id' => $secId
            ];
        }
    }

    // --- Delete Section (Class) ---
    if ($action === 'delete_section') {
        $secId = (int)($_POST['section_id'] ?? 0);
        if ($secId > 0) {
            $pdo->prepare("UPDATE students SET section_id = NULL WHERE section_id = :id")->execute([':id' => $secId]);
            $pdo->prepare("DELETE FROM faculty_sections WHERE section_id = :id")->execute([':id' => $secId]);
            $pdo->prepare("DELETE FROM timetable WHERE section_id = :id")->execute([':id' => $secId]);
            $pdo->prepare("DELETE FROM sections WHERE id = :id")->execute([':id' => $secId]);
            $flash = ['msg' => 'Class / Section deleted successfully.', 'type' => 'success', 'tab' => 'sections'];
        }
    }

    // --- Save / Enroll Student (With Parent CNIC & Credentials) ---
    if ($action === 'save_student') {
        $stId      = (int)($_POST['student_id'] ?? 0);
        $name      = trim($_POST['name'] ?? '');
        $roll      = trim($_POST['roll'] ?? '');
        $secId     = !empty($_POST['section_id']) ? (int)$_POST['section_id'] : null;
        $phone     = trim($_POST['phone'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $status    = $_POST['status'] ?? 'Active';
        $stPass    = $_POST['student_password'] ?? 'Student@123';

        // Parent details
        $parentCnic  = trim($_POST['parent_cnic'] ?? '');
        $parentName  = trim($_POST['parent_name'] ?? '');
        $parentRel   = trim($_POST['parent_relationship'] ?? 'Father');
        $parentPhone = trim($_POST['parent_phone'] ?? $phone);
        $parentEmail = trim($_POST['parent_email'] ?? '');
        $parentAddr  = trim($_POST['parent_address'] ?? '');
        $parentOcc   = trim($_POST['parent_occupation'] ?? '');
        $parentPass  = $_POST['parent_password'] ?? 'Parent@123';

        $cleanCnic  = normalizeCNIC($parentCnic);
        $cnicDigits = preg_replace('/[^0-9]/', '', $parentCnic);

        if ($stId > 0) {
            $upd = $pdo->prepare("UPDATE students SET name = :name, roll_no = :roll, section_id = :sec, guardian_contact = :phone, email = :email, status = :status WHERE id = :id");
            $upd->execute([':name' => $name, ':roll' => $roll, ':sec' => $secId, ':phone' => $phone, ':email' => $email, ':status' => $status, ':id' => $stId]);
            $studentId = $stId;
            $msgPrefix = 'Student details updated.';
        } else {
            // Create user account for student
            $stEmail = !empty($email) ? $email : strtolower(str_replace(' ', '', $name)) . rand(100,999) . '@horizon.edu.pk';
            $uStmt = $pdo->prepare("SELECT id FROM users WHERE email = :e LIMIT 1");
            $uStmt->execute([':e' => $stEmail]);
            $stUserId = $uStmt->fetchColumn();

            if (!$stUserId) {
                $insU = $pdo->prepare("INSERT INTO users (role, email, password_hash, full_name, phone) VALUES ('student', :e, :h, :fn, :ph)");
                $insU->execute([
                    ':e' => $stEmail,
                    ':h' => password_hash($stPass, PASSWORD_DEFAULT),
                    ':fn' => $name,
                    ':ph' => $phone
                ]);
                $stUserId = (int)$pdo->lastInsertId();
            }

            $ins = $pdo->prepare("INSERT INTO students (user_id, name, roll_no, section_id, guardian_contact, email, status) VALUES (:uid, :name, :roll, :sec, :phone, :email, :status)");
            $ins->execute([':uid' => $stUserId, ':name' => $name, ':roll' => $roll, ':sec' => $secId, ':phone' => $phone, ':email' => $stEmail, ':status' => $status]);
            $studentId = (int)$pdo->lastInsertId();
            $msgPrefix = 'Student enrolled successfully.';

            sendStudentWelcomeEmail($stEmail, $name, $roll, $stPass);
        }

        // Process Parent Linkage by CNIC Uniqueness
        if (!empty($cleanCnic) && $studentId > 0) {
            $stmtSearchP = $pdo->prepare(
                "SELECT p.id, p.name, p.email FROM parents p 
                 WHERE p.cnic = :cnic OR (p.cnic IS NOT NULL AND REPLACE(p.cnic,'-','') = :digits) LIMIT 1"
            );
            $stmtSearchP->execute([':cnic' => $cleanCnic, ':digits' => $cnicDigits]);
            $existingParent = $stmtSearchP->fetch();

            if ($existingParent) {
                $parentId = (int)$existingParent['id'];
                $insPS = $pdo->prepare("INSERT IGNORE INTO parent_student (parent_id, student_id, relationship) VALUES (:pid, :sid, :rel)");
                $insPS->execute([':pid' => $parentId, ':sid' => $studentId, ':rel' => $parentRel]);

                $flash = [
                    'msg' => $msgPrefix . " Parent CNIC matched existing parent ('" . $existingParent['name'] . "'). Linked to existing Parent account without altering existing password.",
                    'type' => 'success',
                    'tab' => 'students'
                ];
            } else {
                $pEmail = !empty($parentEmail) ? $parentEmail : strtolower(str_replace(' ', '', $parentName)) . rand(100,999) . '@example.com';
                
                $stmtUser = $pdo->prepare("SELECT id FROM users WHERE email = :e LIMIT 1");
                $stmtUser->execute([':e' => $pEmail]);
                $uId = $stmtUser->fetchColumn();

                if (!$uId) {
                    $insU = $pdo->prepare("INSERT INTO users (role, email, password_hash, full_name, phone) VALUES ('parent', :e, :h, :fn, :ph)");
                    $insU->execute([
                        ':e' => $pEmail,
                        ':h' => password_hash($parentPass, PASSWORD_DEFAULT),
                        ':fn' => !empty($parentName) ? $parentName : 'Parent of ' . $name,
                        ':ph' => $parentPhone
                    ]);
                    $uId = (int)$pdo->lastInsertId();
                }

                $insP = $pdo->prepare("INSERT INTO parents (user_id, name, cnic, phone, email, address, occupation) VALUES (:uid, :name, :cnic, :ph, :e, :addr, :occ)");
                $insP->execute([
                    ':uid' => $uId,
                    ':name' => !empty($parentName) ? $parentName : 'Parent of ' . $name,
                    ':cnic' => $cleanCnic,
                    ':ph'   => $parentPhone,
                    ':e'    => $pEmail,
                    ':addr' => $parentAddr,
                    ':occ'  => $parentOcc
                ]);
                $parentId = (int)$pdo->lastInsertId();

                $insPS = $pdo->prepare("INSERT IGNORE INTO parent_student (parent_id, student_id, relationship) VALUES (:pid, :sid, :rel)");
                $insPS->execute([':pid' => $parentId, ':sid' => $studentId, ':rel' => $parentRel]);

                sendParentWelcomeEmail($pEmail, $parentName ?: 'Parent', $parentPass, $name);

                $flash = [
                    'msg' => $msgPrefix . " Created new Parent account for " . ($parentName ?: 'Guardian') . " (CNIC: {$cleanCnic}). Welcome email sent.",
                    'type' => 'success',
                    'tab' => 'students'
                ];
            }
        } else {
            $flash = ['msg' => $msgPrefix, 'type' => 'success', 'tab' => 'students'];
        }
    }

    // --- Remove Student from Class ---
    if ($action === 'remove_student_class') {
        $stId = (int)($_POST['student_id'] ?? 0);
        if ($stId > 0) {
            $upd = $pdo->prepare("UPDATE students SET section_id = NULL WHERE id = :id");
            $upd->execute([':id' => $stId]);
            $flash = ['msg' => 'Student unassigned from section.', 'type' => 'success', 'tab' => 'sections'];
        }
    }

    // --- Delete Student ---
    if ($action === 'delete_student') {
        $stId = (int)($_POST['student_id'] ?? 0);
        if ($stId > 0) {
            $del = $pdo->prepare("DELETE FROM students WHERE id = :id");
            $del->execute([':id' => $stId]);
            $flash = ['msg' => 'Student record deleted.', 'type' => 'success', 'tab' => 'students'];
        }
    }

    // --- Save / Update Parent ---
    if ($action === 'save_parent') {
        $pId   = (int)($_POST['parent_id'] ?? 0);
        $name  = trim($_POST['name'] ?? '');
        $cnic  = normalizeCNIC($_POST['cnic'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $addr  = trim($_POST['address'] ?? '');
        $occ   = trim($_POST['occupation'] ?? '');

        if ($pId > 0) {
            $updP = $pdo->prepare("UPDATE parents SET name = :name, cnic = :cnic, phone = :phone, email = :email, address = :addr, occupation = :occ WHERE id = :id");
            $updP->execute([':name' => $name, ':cnic' => $cnic, ':phone' => $phone, ':email' => $email, ':addr' => $addr, ':occ' => $occ, ':id' => $pId]);
            $flash = ['msg' => 'Parent account updated successfully.', 'type' => 'success', 'tab' => 'parents'];
        }
    }

    // --- Delete Parent ---
    if ($action === 'delete_parent') {
        $pId = (int)($_POST['parent_id'] ?? 0);
        if ($pId > 0) {
            $pRow = $pdo->query("SELECT user_id FROM parents WHERE id = {$pId}")->fetch();
            $pdo->prepare("DELETE FROM parent_student WHERE parent_id = :id")->execute([':id' => $pId]);
            $pdo->prepare("DELETE FROM parents WHERE id = :id")->execute([':id' => $pId]);
            if ($pRow && $pRow['user_id']) {
                $pdo->prepare("DELETE FROM users WHERE id = :id")->execute([':id' => $pRow['user_id']]);
            }
            $flash = ['msg' => 'Parent account deleted.', 'type' => 'success', 'tab' => 'parents'];
        }
    }

    // --- Save / Update Faculty ---
    if ($action === 'save_faculty') {
        $facId    = (int)($_POST['faculty_id'] ?? 0);
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $qual     = trim($_POST['qual'] ?? '');
        $initPass = $_POST['initial_password'] ?? 'Teacher@123';

        if ($facId > 0) {
            $facRow = $pdo->query("SELECT user_id FROM faculty WHERE id = {$facId}")->fetch();
            $uId = $facRow['user_id'] ?? null;

            $upd = $pdo->prepare("UPDATE faculty SET name = :name, email = :email, phone = :phone, qualification = :qual WHERE id = :id");
            $upd->execute([':name' => $name, ':email' => $email, ':phone' => $phone, ':qual' => $qual, ':id' => $facId]);

            if ($uId) {
                $updUser = $pdo->prepare("UPDATE users SET full_name = :name, email = :email, phone = :phone WHERE id = :uid");
                $updUser->execute([':name' => $name, ':email' => $email, ':phone' => $phone, ':uid' => $uId]);
            }

            $flash = ['msg' => "Faculty member '{$name}' updated successfully.", 'type' => 'success', 'tab' => 'faculty'];
        } else {
            $uStmt = $pdo->prepare("SELECT id FROM users WHERE email = :e LIMIT 1");
            $uStmt->execute([':e' => $email]);
            $uId = $uStmt->fetchColumn();

            if (!$uId) {
                $insU = $pdo->prepare("INSERT INTO users (role, email, password_hash, full_name, phone) VALUES ('faculty', :e, :h, :fn, :ph)");
                $insU->execute([
                    ':e'  => $email,
                    ':h'  => password_hash($initPass, PASSWORD_DEFAULT),
                    ':fn' => $name,
                    ':ph' => $phone
                ]);
                $uId = (int)$pdo->lastInsertId();
            }

            $ins = $pdo->prepare("INSERT INTO faculty (user_id, name, email, phone, qualification) VALUES (:uid, :name, :email, :phone, :qual)");
            $ins->execute([':uid' => $uId, ':name' => $name, ':email' => $email, ':phone' => $phone, ':qual' => $qual]);
            $facId = (int)$pdo->lastInsertId();

            sendFacultyWelcomeEmail($email, $name, $facId, $initPass);
            $flash = ['msg' => "New Faculty account created for Dr./Prof. {$name}. Welcome email sent with login credentials.", 'type' => 'success', 'tab' => 'faculty'];
        }
    }

    // --- Admin Password Change ---
    if ($action === 'change_admin_password') {
        $currPass = $_POST['current_password'] ?? '';
        $newPass  = $_POST['new_password'] ?? '';
        $confPass = $_POST['confirm_password'] ?? '';

        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = :id");
        $stmt->execute([':id' => $_SESSION['admin_user_id']]);
        $currHash = $stmt->fetchColumn();

        if (!$currHash || !password_verify($currPass, $currHash)) {
            $flash = ['msg' => 'Current password is incorrect.', 'type' => 'error', 'tab' => 'settings'];
        } elseif (empty($newPass) || strlen($newPass) < 6) {
            $flash = ['msg' => 'New password must be at least 6 characters.', 'type' => 'error', 'tab' => 'settings'];
        } elseif ($newPass !== $confPass) {
            $flash = ['msg' => 'New password and confirm password do not match.', 'type' => 'error', 'tab' => 'settings'];
        } else {
            $newHash = password_hash($newPass, PASSWORD_DEFAULT);
            $upd = $pdo->prepare("UPDATE users SET password_hash = :h WHERE id = :id");
            $upd->execute([':h' => $newHash, ':id' => $_SESSION['admin_user_id']]);
            $flash = ['msg' => 'Admin password updated successfully. The new password works immediately.', 'type' => 'success', 'tab' => 'settings'];
        }
    }

    // --- Promote Faculty to Admin ---
    if ($action === 'promote_faculty_admin') {
        $facId = (int)($_POST['faculty_id'] ?? 0);
        if ($facId > 0) {
            $stmtF = $pdo->prepare("SELECT f.*, u.id AS user_id FROM faculty f LEFT JOIN users u ON f.user_id = u.id WHERE f.id = :id");
            $stmtF->execute([':id' => $facId]);
            $fRow = $stmtF->fetch();

            if ($fRow && $fRow['user_id']) {
                $pdo->prepare("UPDATE users SET is_admin = 1 WHERE id = :uid")->execute([':uid' => $fRow['user_id']]);
                $flash = ['msg' => "Faculty member '" . htmlspecialchars($fRow['name']) . "' promoted to Admin. Existing account identity and faculty data are preserved.", 'type' => 'success', 'tab' => 'admin_mgmt'];
            } else {
                $flash = ['msg' => 'Selected Faculty member does not have an associated user account.', 'type' => 'error', 'tab' => 'admin_mgmt'];
            }
        }
    }

    // --- Delete Faculty ---
    if ($action === 'delete_faculty') {
        $facId = (int)($_POST['faculty_id'] ?? 0);
        if ($facId > 0) {
            $fRow = $pdo->query("SELECT user_id, name FROM faculty WHERE id = {$facId}")->fetch();
            $uId  = $fRow['user_id'] ?? null;
            $fName = $fRow['name'] ?? 'Faculty member';

            // 1. Safely handle section class incharge
            $pdo->prepare("UPDATE sections SET teacher_id = NULL WHERE teacher_id = :id")->execute([':id' => $facId]);

            // 2. Clear link tables & assignments
            $pdo->prepare("DELETE FROM faculty_sections WHERE faculty_id = :id")->execute([':id' => $facId]);
            $pdo->prepare("DELETE FROM faculty_subjects WHERE faculty_id = :id")->execute([':id' => $facId]);
            $pdo->prepare("DELETE FROM timetable WHERE faculty_id = :id")->execute([':id' => $facId]);

            // 3. Handle tests, syllabus progress, activities supervisors
            $pdo->prepare("UPDATE tests SET created_by = NULL WHERE created_by = :id")->execute([':id' => $facId]);
            $pdo->prepare("UPDATE syllabus_progress SET updated_by = NULL WHERE updated_by = :id")->execute([':id' => $facId]);
            $pdo->prepare("UPDATE activities SET faculty_supervisor_id = NULL WHERE faculty_supervisor_id = :id")->execute([':id' => $facId]);

            // 4. Clean up assignments, study materials, notices, leave requests, messages
            $pdo->prepare("DELETE FROM assignments WHERE faculty_id = :id")->execute([':id' => $facId]);
            $pdo->prepare("DELETE FROM study_materials WHERE faculty_id = :id")->execute([':id' => $facId]);
            $pdo->prepare("DELETE FROM faculty_notices WHERE faculty_id = :id")->execute([':id' => $facId]);
            $pdo->prepare("DELETE FROM leave_requests WHERE faculty_id = :id")->execute([':id' => $facId]);
            $pdo->prepare("DELETE FROM messages WHERE faculty_id = :id")->execute([':id' => $facId]);

            // 5. Delete faculty record
            $del = $pdo->prepare("DELETE FROM faculty WHERE id = :id");
            $del->execute([':id' => $facId]);

            // 6. Handle user account deletion (only if not an admin)
            if ($uId) {
                $uCheck = $pdo->query("SELECT role, is_admin FROM users WHERE id = {$uId}")->fetch();
                if ($uCheck && ($uCheck['role'] === 'admin' || $uCheck['is_admin'] == 1)) {
                    // Preserve user account as Admin
                } else {
                    $pdo->prepare("DELETE FROM users WHERE id = :uid")->execute([':uid' => $uId]);
                }
            }

            $flash = ['msg' => "Faculty member '{$fName}' deleted successfully. Associated records cleaned safely.", 'type' => 'success', 'tab' => 'faculty'];
        }
    }

    // --- Save / Update Course / Subject ---
    if ($action === 'save_course') {
        $courseId = (int)($_POST['course_id'] ?? 0);
        $name     = trim($_POST['name'] ?? '');
        $code     = strtoupper(trim($_POST['code'] ?? ''));
        $desc     = trim($_POST['description'] ?? '');
        $credits  = (int)($_POST['credit_hours'] ?? 3);
        $program  = trim($_POST['program'] ?? 'BS Computer Science');
        $semester = trim($_POST['semester'] ?? '1st Year');
        $type     = $_POST['course_type'] ?? 'Core';
        $status   = $_POST['status'] ?? 'Active';

        if (!empty($name) && !empty($code)) {
            // Unique course code check
            $chk = $pdo->prepare("SELECT id FROM subjects WHERE code = :code AND id != :id LIMIT 1");
            $chk->execute([':code' => $code, ':id' => $courseId]);
            if ($chk->fetch()) {
                $flash = ['msg' => 'Course code already exists.', 'type' => 'error', 'tab' => 'courses'];
            } else {
                if ($courseId > 0) {
                    $upd = $pdo->prepare("UPDATE subjects SET name = :name, code = :code, description = :desc, credit_hours = :cr, program = :prog, semester = :sem, course_type = :type, status = :status WHERE id = :id");
                    $upd->execute([':name' => $name, ':code' => $code, ':desc' => $desc, ':cr' => $credits, ':prog' => $program, ':sem' => $semester, ':type' => $type, ':status' => $status, ':id' => $courseId]);
                    $flash = ['msg' => 'Course/Subject updated successfully.', 'type' => 'success', 'tab' => 'courses'];
                } else {
                    $ins = $pdo->prepare("INSERT INTO subjects (name, code, description, credit_hours, program, semester, course_type, status) VALUES (:name, :code, :desc, :cr, :prog, :sem, :type, :status)");
                    $ins->execute([':name' => $name, ':code' => $code, ':desc' => $desc, ':cr' => $credits, ':prog' => $program, ':sem' => $semester, ':type' => $type, ':status' => $status]);
                    $flash = ['msg' => 'New Course/Subject created successfully.', 'type' => 'success', 'tab' => 'courses'];
                }
            }
        } else {
            $flash = ['msg' => 'Course Name and Course Code are required.', 'type' => 'error', 'tab' => 'courses'];
        }
    }

    // --- Delete Course / Subject Safeguard ---
    if ($action === 'delete_course') {
        $courseId = (int)($_POST['course_id'] ?? 0);
        if ($courseId > 0) {
            $cntSec  = (int)$pdo->query("SELECT COUNT(*) FROM section_subjects WHERE subject_id = {$courseId}")->fetchColumn();
            $cntFac  = (int)$pdo->query("SELECT COUNT(*) FROM faculty_sections WHERE subject_id = {$courseId}")->fetchColumn();
            $cntTT   = (int)$pdo->query("SELECT COUNT(*) FROM timetable WHERE subject_id = {$courseId}")->fetchColumn();
            $cntAsgn = (int)$pdo->query("SELECT COUNT(*) FROM assignments WHERE subject_id = {$courseId}")->fetchColumn();
            $cntTest = (int)$pdo->query("SELECT COUNT(*) FROM tests WHERE subject_id = {$courseId}")->fetchColumn();

            if ($cntSec > 0 || $cntFac > 0 || $cntTT > 0 || $cntAsgn > 0 || $cntTest > 0) {
                $flash = [
                    'msg' => "Cannot delete course: Course is currently assigned to {$cntSec} sections, {$cntFac} faculty members, and {$cntTT} timetable schedules. Please unassign course first or deactivate status.",
                    'type' => 'error',
                    'tab' => 'courses'
                ];
            } else {
                $del = $pdo->prepare("DELETE FROM subjects WHERE id = :id");
                $del->execute([':id' => $courseId]);
                $flash = ['msg' => 'Course/Subject deleted successfully.', 'type' => 'success', 'tab' => 'courses'];
            }
        }
    }

    // --- Assign / Unassign Courses to Section ---
    if ($action === 'assign_section_courses') {
        $secId = (int)($_POST['section_id'] ?? 0);
        $selectedSubIds = isset($_POST['subject_ids']) && is_array($_POST['subject_ids']) ? array_map('intval', $_POST['subject_ids']) : [];

        if ($secId > 0) {
            $pdo->prepare("DELETE FROM section_subjects WHERE section_id = :sec")->execute([':sec' => $secId]);
            $ins = $pdo->prepare("INSERT INTO section_subjects (section_id, subject_id) VALUES (:sec, :sub)");
            foreach ($selectedSubIds as $subId) {
                if ($subId > 0) {
                    $ins->execute([':sec' => $secId, ':sub' => $subId]);
                }
            }
            $flash = ['msg' => 'Section course offerings updated successfully.', 'type' => 'success', 'tab' => 'courses'];
        }
    }

    // --- Save / Update Timetable Entry (WITH IN-PLACE TEACHER ASSIGNMENT & CONFLICT ENGINE) ---
    if ($action === 'save_timetable_entry') {
        $ttId      = (int)($_POST['timetable_id'] ?? 0);
        $secId     = (int)($_POST['section_id'] ?? 0);
        $subId     = (int)($_POST['subject_id'] ?? 0);
        $facId     = (int)($_POST['faculty_id'] ?? 0);
        $dayOfWeek = $_POST['day_of_week'] ?? 'Monday';
        $startTime = $_POST['start_time'] ?? '09:00:00';
        $endTime   = $_POST['end_time'] ?? '10:00:00';
        $room      = trim($_POST['room'] ?? 'Room 101');

        if ($secId > 0 && $subId > 0 && $facId > 0) {
            // 1. Conflict Checks:
            // Teacher Conflict (Teacher booked elsewhere at overlapping time)
            $stmtTConflict = $pdo->prepare(
                "SELECT tt.*, sec.name AS sec_name, sub.name AS sub_name
                 FROM timetable tt
                 JOIN sections sec ON tt.section_id = sec.id
                 JOIN subjects sub ON tt.subject_id = sub.id
                 WHERE tt.faculty_id = :fac AND tt.day_of_week = :day
                 AND (tt.start_time < :end AND tt.end_time > :start)
                 AND tt.id != :ttid LIMIT 1"
            );
            $stmtTConflict->execute([':fac' => $facId, ':day' => $dayOfWeek, ':start' => $startTime, ':end' => $endTime, ':ttid' => $ttId]);
            $tConf = $stmtTConflict->fetch();

            // Class Conflict (Section already has a course at overlapping time)
            $stmtCConflict = $pdo->prepare(
                "SELECT tt.*, sub.name AS sub_name, f.name AS fac_name
                 FROM timetable tt
                 JOIN subjects sub ON tt.subject_id = sub.id
                 JOIN faculty f ON tt.faculty_id = f.id
                 WHERE tt.section_id = :sec AND tt.day_of_week = :day
                 AND (tt.start_time < :end AND tt.end_time > :start)
                 AND tt.id != :ttid LIMIT 1"
            );
            $stmtCConflict->execute([':sec' => $secId, ':day' => $dayOfWeek, ':start' => $startTime, ':end' => $endTime, ':ttid' => $ttId]);
            $cConf = $stmtCConflict->fetch();

            // Room Conflict (Room occupied at overlapping time)
            $stmtRConflict = $pdo->prepare(
                "SELECT tt.*, sec.name AS sec_name, sub.name AS sub_name, f.name AS fac_name
                 FROM timetable tt
                 JOIN sections sec ON tt.section_id = sec.id
                 JOIN subjects sub ON tt.subject_id = sub.id
                 JOIN faculty f ON tt.faculty_id = f.id
                 WHERE tt.room = :room AND tt.day_of_week = :day
                 AND (tt.start_time < :end AND tt.end_time > :start)
                 AND tt.id != :ttid LIMIT 1"
            );
            $stmtRConflict->execute([':room' => $room, ':day' => $dayOfWeek, ':start' => $startTime, ':end' => $endTime, ':ttid' => $ttId]);
            $rConf = $stmtRConflict->fetch();

            if ($tConf) {
                $facName = $pdo->query("SELECT name FROM faculty WHERE id = {$facId}")->fetchColumn() ?: 'Faculty';
                $flash = [
                    'msg' => "Teacher Conflict: Teacher is already scheduled during this time. (Prof. {$facName} is booked for {$tConf['sub_name']} in {$tConf['sec_name']}, {$tConf['room']} from " . date('h:i A', strtotime($tConf['start_time'])) . " to " . date('h:i A', strtotime($tConf['end_time'])) . ").",
                    'type' => 'error',
                    'tab' => 'timetable'
                ];
            } elseif ($cConf) {
                $secName = $pdo->query("SELECT name FROM sections WHERE id = {$secId}")->fetchColumn() ?: 'Section';
                $flash = [
                    'msg' => "Class Conflict: {$secName} already has another course ({$cConf['sub_name']} by Prof. {$cConf['fac_name']}) scheduled during this time (" . date('h:i A', strtotime($cConf['start_time'])) . "–" . date('h:i A', strtotime($cConf['end_time'])) . ").",
                    'type' => 'error',
                    'tab' => 'timetable'
                ];
            } elseif ($rConf) {
                $flash = [
                    'msg' => "Room Conflict: Room '{$room}' is already assigned to another schedule ({$rConf['sec_name']} - {$rConf['sub_name']} by Prof. {$rConf['fac_name']}) during this time (" . date('h:i A', strtotime($rConf['start_time'])) . "–" . date('h:i A', strtotime($rConf['end_time'])) . ").",
                    'type' => 'error',
                    'tab' => 'timetable'
                ];
            } else {
                // Handle Teacher Assignment in faculty_sections
                if ($ttId > 0) {
                    $oldTT = $pdo->query("SELECT section_id, subject_id, faculty_id FROM timetable WHERE id = {$ttId}")->fetch();
                    if ($oldTT && ($oldTT['faculty_id'] != $facId || $oldTT['section_id'] != $secId || $oldTT['subject_id'] != $subId)) {
                        $remCount = (int)$pdo->query("SELECT COUNT(*) FROM timetable WHERE section_id = {$oldTT['section_id']} AND subject_id = {$oldTT['subject_id']} AND faculty_id = {$oldTT['faculty_id']} AND id != {$ttId}")->fetchColumn();
                        if ($remCount == 0) {
                            $pdo->prepare("DELETE FROM faculty_sections WHERE section_id = :sec AND subject_id = :sub AND faculty_id = :fac")
                                ->execute([':sec' => $oldTT['section_id'], ':sub' => $oldTT['subject_id'], ':fac' => $oldTT['faculty_id']]);
                        }
                    }
                }

                // Ensure selected teacher is assigned to this course & section in faculty_sections
                $pdo->prepare("DELETE FROM faculty_sections WHERE section_id = :sec AND subject_id = :sub AND faculty_id != :fac")
                    ->execute([':sec' => $secId, ':sub' => $subId, ':fac' => $facId]);

                $insFS = $pdo->prepare("INSERT IGNORE INTO faculty_sections (faculty_id, section_id, subject_id) VALUES (:fac, :sec, :sub)");
                $insFS->execute([':fac' => $facId, ':sec' => $secId, ':sub' => $subId]);

                if ($ttId > 0) {
                    $updTT = $pdo->prepare("UPDATE timetable SET section_id = :sec, subject_id = :sub, faculty_id = :fac, day_of_week = :day, start_time = :start, end_time = :end, room = :room WHERE id = :id");
                    $updTT->execute([':sec' => $secId, ':sub' => $subId, ':fac' => $facId, ':day' => $dayOfWeek, ':start' => $startTime, ':end' => $endTime, ':room' => $room, ':id' => $ttId]);
                    $flash = ['msg' => 'Timetable schedule updated. Course teacher assignment updated in database.', 'type' => 'success', 'tab' => 'timetable'];
                } else {
                    $insTT = $pdo->prepare("INSERT INTO timetable (section_id, subject_id, faculty_id, day_of_week, start_time, end_time, room) VALUES (:sec, :sub, :fac, :day, :start, :end, :room)");
                    $insTT->execute([':sec' => $secId, ':sub' => $subId, ':fac' => $facId, ':day' => $dayOfWeek, ':start' => $startTime, ':end' => $endTime, ':room' => $room]);
                    $flash = ['msg' => 'Timetable schedule created. Teacher assigned to course and section successfully.', 'type' => 'success', 'tab' => 'timetable'];
                }
            }
        } else {
            $flash = ['msg' => 'Please select Class Section, Course Subject, and Teacher.', 'type' => 'error', 'tab' => 'timetable'];
        }
    }

    // --- Delete Timetable Entry ---
    if ($action === 'delete_timetable_entry') {
        $ttId = (int)($_POST['timetable_id'] ?? 0);
        if ($ttId > 0) {
            $oldTT = $pdo->query("SELECT section_id, subject_id, faculty_id FROM timetable WHERE id = {$ttId}")->fetch();
            $pdo->prepare("DELETE FROM timetable WHERE id = :id")->execute([':id' => $ttId]);
            if ($oldTT) {
                $remCount = (int)$pdo->query("SELECT COUNT(*) FROM timetable WHERE section_id = {$oldTT['section_id']} AND subject_id = {$oldTT['subject_id']} AND faculty_id = {$oldTT['faculty_id']}")->fetchColumn();
                if ($remCount == 0) {
                    $pdo->prepare("DELETE FROM faculty_sections WHERE section_id = :sec AND subject_id = :sub AND faculty_id = :fac")
                        ->execute([':sec' => $oldTT['section_id'], ':sub' => $oldTT['subject_id'], ':fac' => $oldTT['faculty_id']]);
                }
            }
            $flash = ['msg' => 'Timetable schedule entry deleted and removed from all portals.', 'type' => 'success', 'tab' => 'timetable'];
        }
    }

    // --- Save Batch Weekly Timetable Grid for Section ---
    if ($action === 'save_batch_timetable') {
        $secId    = (int)($_POST['section_id'] ?? 0);
        $rawJson  = $_POST['grid_json'] ?? '[]';
        $gridData = json_decode($rawJson, true);

        if ($secId <= 0 || !is_array($gridData)) {
            $flash = ['msg' => 'Please select a valid Class Section and configure schedule entries.', 'type' => 'error', 'tab' => 'timetable'];
        } else {
            // Delete existing timetable entries for this section before replacing with new batch
            $pdo->prepare("DELETE FROM timetable WHERE section_id = :sec")->execute([':sec' => $secId]);

            $savedCount = 0;
            $secName = $pdo->query("SELECT name FROM sections WHERE id = {$secId}")->fetchColumn() ?: "Class Section";

            foreach ($gridData as $item) {
                $days      = (array)($item['days'] ?? []);
                $subText   = trim($item['subject_name'] ?? '');
                $subId     = (int)($item['subject_id'] ?? 0);
                $facId     = (int)($item['faculty_id'] ?? 0);
                $startTime = trim($item['start_time'] ?? '');
                $endTime   = trim($item['end_time'] ?? '');
                $room      = trim($item['room'] ?? 'Room 101');

                if (empty($subText) && $subId <= 0) {
                    continue;
                }

                if ($subId <= 0 && !empty($subText)) {
                    // Match or create subject in DB
                    $chkSub = $pdo->prepare("SELECT id FROM subjects WHERE LOWER(name) = LOWER(:name)");
                    $chkSub->execute([':name' => $subText]);
                    $subId = (int)$chkSub->fetchColumn();

                    if ($subId <= 0) {
                        $code = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $subText), 0, 6)) ?: 'SUB-01';
                        $insSub = $pdo->prepare("INSERT INTO subjects (name, code, credit_hours, program, status) VALUES (:name, :code, 3, 'General', 'Active')");
                        $insSub->execute([':name' => $subText, ':code' => $code]);
                        $subId = (int)$pdo->lastInsertId();
                    }
                }

                if ($facId <= 0) {
                    $facId = (int)$pdo->query("SELECT id FROM faculty LIMIT 1")->fetchColumn() ?: 1;
                }

                if (empty($startTime) || empty($endTime) || empty($days)) {
                    continue;
                }

                $startTime = date('H:i:s', strtotime($startTime));
                $endTime   = date('H:i:s', strtotime($endTime));

                foreach ($days as $day) {
                    $dayClean = ucfirst(strtolower(trim($day)));

                    $insTT = $pdo->prepare("INSERT INTO timetable (section_id, subject_id, faculty_id, day_of_week, start_time, end_time, room) VALUES (:sec, :sub, :fac, :day, :st, :et, :room)");
                    $insTT->execute([
                        ':sec'  => $secId,
                        ':sub'  => $subId,
                        ':fac'  => $facId,
                        ':day'  => $dayClean,
                        ':st'   => $startTime,
                        ':et'   => $endTime,
                        ':room' => $room
                    ]);

                    $insFS = $pdo->prepare("INSERT IGNORE INTO faculty_sections (faculty_id, section_id, subject_id) VALUES (:fac, :sec, :sub)");
                    $insFS->execute([':fac' => $facId, ':sec' => $secId, ':sub' => $subId]);

                    $savedCount++;
                }
            }

            $flash = ['msg' => "Weekly timetable schedule for {$secName} updated successfully ({$savedCount} class slots scheduled).", 'type' => 'success', 'tab' => 'timetable'];
        }
    }

    // --- Save / Update Extra-Curricular Activity ---
    if ($action === 'save_activity') {
        $actId    = (int)($_POST['activity_id'] ?? 0);
        $title    = trim($_POST['title'] ?? '');
        $category = $_POST['category'] ?? 'Sports';
        $desc     = trim($_POST['description'] ?? '');
        $actDate  = $_POST['activity_date'] ?? date('Y-m-d');
        $startTime= $_POST['start_time'] ?? '10:00:00';
        $endTime  = $_POST['end_time'] ?? '12:00:00';
        $venue    = trim($_POST['venue'] ?? 'College Ground');
        $organizer= trim($_POST['organizer'] ?? 'Administration');
        $facId    = !empty($_POST['faculty_supervisor_id']) ? (int)$_POST['faculty_supervisor_id'] : null;
        $targetSec= !empty($_POST['target_section_id']) ? (int)$_POST['target_section_id'] : null;
        $partReq  = trim($_POST['participant_req'] ?? '');
        $status   = $_POST['status'] ?? 'Scheduled';

        $dayName = date('l', strtotime($actDate));
        $overlapTT = null;
        if ($targetSec > 0) {
            $stmtOverlap = $pdo->prepare(
                "SELECT tt.*, sub.name AS sub_name FROM timetable tt 
                 JOIN subjects sub ON tt.subject_id = sub.id 
                 WHERE tt.section_id = :sec AND tt.day_of_week = :day 
                 AND (tt.start_time < :end AND tt.end_time > :start) LIMIT 1"
            );
            $stmtOverlap->execute([':sec' => $targetSec, ':day' => $dayName, ':start' => $startTime, ':end' => $endTime]);
            $overlapTT = $stmtOverlap->fetch();
        }

        if ($actId > 0) {
            $updAct = $pdo->prepare(
                "UPDATE activities SET title = :t, category = :c, description = :d, activity_date = :ad, start_time = :st, end_time = :et, venue = :v, organizer = :o, faculty_supervisor_id = :fac, target_section_id = :sec, participant_req = :pr, status = :s WHERE id = :id"
            );
            $updAct->execute([':t' => $title, ':c' => $category, ':d' => $desc, ':ad' => $actDate, ':st' => $startTime, ':et' => $endTime, ':v' => $venue, ':o' => $organizer, ':fac' => $facId, ':sec' => $targetSec, ':pr' => $partReq, ':s' => $status, ':id' => $actId]);
            $msg = "Activity updated successfully.";
        } else {
            $insAct = $pdo->prepare(
                "INSERT INTO activities (title, category, description, activity_date, start_time, end_time, venue, organizer, faculty_supervisor_id, target_section_id, participant_req, status) VALUES (:t, :c, :d, :ad, :st, :et, :v, :o, :fac, :sec, :pr, :s)"
            );
            $insAct->execute([':t' => $title, ':c' => $category, ':d' => $desc, ':ad' => $actDate, ':st' => $startTime, ':et' => $endTime, ':v' => $venue, ':o' => $organizer, ':fac' => $facId, ':sec' => $targetSec, ':pr' => $partReq, ':s' => $status]);
            $msg = "New extra-curricular activity scheduled.";
        }

        if ($overlapTT) {
            $msg .= " (Notice: Overlaps with class timetable '{$overlapTT['sub_name']}' scheduled on {$dayName}).";
        }

        $flash = ['msg' => $msg, 'type' => 'success', 'tab' => 'activities'];
    }

    // --- Delete Activity ---
    if ($action === 'delete_activity') {
        $actId = (int)($_POST['activity_id'] ?? 0);
        if ($actId > 0) {
            $pdo->prepare("DELETE FROM activities WHERE id = :id")->execute([':id' => $actId]);
            $flash = ['msg' => 'Activity removed.', 'type' => 'success', 'tab' => 'activities'];
        }
    }

    // --- Save / Update Test Schedule Entry ---
    if ($action === 'save_test_schedule') {
        $testId      = (int)($_POST['test_id'] ?? 0);
        $secId       = (int)($_POST['section_id'] ?? 0);
        $testDate    = $_POST['test_date'] ?? date('Y-m-d');
        $subjectName = trim($_POST['subject_name'] ?? '');
        $syllabus    = trim($_POST['syllabus'] ?? '');

        if ($secId <= 0 || empty($subjectName) || empty($syllabus)) {
            $flash = ['msg' => 'Please fill in all required fields (Section, Subject, Date, Syllabus).', 'type' => 'error', 'tab' => 'test_schedule'];
        } else {
            $dayName = date('l', strtotime($testDate));

            // Check if test already scheduled on this date for this section (One test per day policy)
            $chkTest = $pdo->prepare("SELECT id, subject_name FROM test_schedule WHERE section_id = :sec AND test_date = :td AND id != :id LIMIT 1");
            $chkTest->execute([':sec' => $secId, ':td' => $testDate, ':id' => $testId]);
            $existingTest = $chkTest->fetch();

            if ($testId > 0) {
                $upd = $pdo->prepare("UPDATE test_schedule SET section_id = :sec, test_date = :td, day_name = :day, subject_name = :sub, syllabus = :syl WHERE id = :id");
                $upd->execute([':sec' => $secId, ':td' => $testDate, ':day' => $dayName, ':sub' => $subjectName, ':syl' => $syllabus, ':id' => $testId]);
                $msg = "Test schedule entry updated successfully.";
            } else {
                $ins = $pdo->prepare("INSERT INTO test_schedule (section_id, test_date, day_name, subject_name, syllabus) VALUES (:sec, :td, :day, :sub, :syl)");
                $ins->execute([':sec' => $secId, ':td' => $testDate, ':day' => $dayName, ':sub' => $subjectName, ':syl' => $syllabus]);
                $msg = "New test schedule entry added.";
            }

            if ($existingTest) {
                $msg .= " (Notice: Another test '{$existingTest['subject_name']}' is also scheduled on {$testDate}).";
            }

            $flash = ['msg' => $msg, 'type' => 'success', 'tab' => 'test_schedule'];
        }
    }

    // --- Delete Test Schedule Entry ---
    if ($action === 'delete_test_schedule') {
        $testId = (int)($_POST['test_id'] ?? 0);
        if ($testId > 0) {
            $pdo->prepare("DELETE FROM test_schedule WHERE id = :id")->execute([':id' => $testId]);
            $flash = ['msg' => 'Test schedule entry deleted.', 'type' => 'success', 'tab' => 'test_schedule'];
        }
    }

    // --- Save Entire Test Schedule Grid for a Class Section ---
    if ($action === 'save_section_test_schedule_grid') {
        $secId = (int)($_POST['section_id'] ?? 0);
        $dates = $_POST['grid_dates'] ?? [];
        $subjects = $_POST['grid_subjects'] ?? [];
        $syllabuses = $_POST['grid_syllabuses'] ?? [];

        if ($secId > 0 && is_array($dates)) {
            $pdo->prepare("DELETE FROM test_schedule WHERE section_id = :sec")->execute([':sec' => $secId]);
            $ins = $pdo->prepare("INSERT INTO test_schedule (section_id, test_date, day_name, subject_name, syllabus) VALUES (:sec, :td, :day, :sub, :syl)");
            $savedCount = 0;

            for ($i = 0; $i < count($dates); $i++) {
                $tDate = trim($dates[$i] ?? '');
                $sub   = trim($subjects[$i] ?? '');
                $syl   = trim($syllabuses[$i] ?? '');

                if (!empty($tDate) && !empty($sub)) {
                    $day = date('l', strtotime($tDate));
                    $ins->execute([
                        ':sec' => $secId,
                        ':td'  => $tDate,
                        ':day' => $day,
                        ':sub' => $sub,
                        ':syl' => $syl
                    ]);
                    $savedCount++;
                }
            }

            $flash = ['msg' => "Successfully updated test schedule grid ({$savedCount} test(s) saved).", 'type' => 'success', 'tab' => 'test_schedule'];
        } else {
            $flash = ['msg' => 'Invalid section or missing schedule grid data.', 'type' => 'error', 'tab' => 'test_schedule'];
        }
    }

    // --- Save Batch Exam Date Sheet for Section ---
    if ($action === 'save_exam_datesheet') {
        $secId    = (int)($_POST['section_id'] ?? 0);
        $rawJson  = $_POST['grid_json'] ?? '[]';
        $gridData = json_decode($rawJson, true);

        if ($secId <= 0 || !is_array($gridData)) {
            $flash = ['msg' => 'Please select a valid Class Section and configure exam entries.', 'type' => 'error', 'tab' => 'exam_datesheet'];
        } else {
            // Delete existing exam entries for this section before replacing with new batch
            $pdo->prepare("DELETE FROM exam_datesheet WHERE section_id = :sec")->execute([':sec' => $secId]);

            $savedCount = 0;
            $insExam = $pdo->prepare(
                "INSERT INTO exam_datesheet (section_id, exam_title, subject_name, exam_date, start_time, end_time, room, total_marks, syllabus_coverage)
                 VALUES (:sec, :title, :sub, :edate, :st, :et, :room, :tm, :syll)"
            );

            foreach ($gridData as $item) {
                $title    = trim($item['exam_title'] ?? 'Midterm Examination 2026');
                $subName  = trim($item['subject_name'] ?? '');
                $examDate = trim($item['exam_date'] ?? '');
                $stTime   = trim($item['start_time'] ?? '09:00:00');
                $etTime   = trim($item['end_time'] ?? '12:00:00');
                $room     = trim($item['room'] ?? 'Main Exam Hall');
                $tMarks   = (int)($item['total_marks'] ?? 100);
                $syll     = trim($item['syllabus_coverage'] ?? '');

                if (empty($subName) || empty($examDate)) {
                    continue;
                }

                $stTime = date('H:i:s', strtotime($stTime));
                $etTime = date('H:i:s', strtotime($etTime));
                $examDate = date('Y-m-d', strtotime($examDate));

                $insExam->execute([
                    ':sec'   => $secId,
                    ':title' => $title,
                    ':sub'   => $subName,
                    ':edate' => $examDate,
                    ':st'    => $stTime,
                    ':et'    => $etTime,
                    ':room'  => $room,
                    ':tm'    => $tMarks > 0 ? $tMarks : 100,
                    ':syll'  => $syll
                ]);
                $savedCount++;
            }

            $flash = ['msg' => "Successfully updated exam date sheet ({$savedCount} exam paper(s) saved).", 'type' => 'success', 'tab' => 'exam_datesheet'];
        }
    }

    if ($action === 'delete_exam_datesheet') {
        $examId = (int)($_POST['exam_id'] ?? 0);
        if ($examId > 0) {
            $pdo->prepare("DELETE FROM exam_datesheet WHERE id = :id")->execute([':id' => $examId]);
            $flash = ['msg' => 'Exam date sheet entry deleted.', 'type' => 'success', 'tab' => 'exam_datesheet'];
        }
    }

    // --- Clear / Delete Entire Schedule or Table ---
    if ($action === 'clear_test_schedule') {
        $secId = (int)($_POST['section_id'] ?? 0);
        if ($secId > 0) {
            $pdo->prepare("DELETE FROM test_schedule WHERE section_id = :sec")->execute([':sec' => $secId]);
            $flash = ['msg' => 'Test schedule cleared for class section.', 'type' => 'success', 'tab' => 'test_schedule'];
        } else {
            $pdo->exec("DELETE FROM test_schedule");
            $flash = ['msg' => 'All test schedules deleted across all class sections.', 'type' => 'success', 'tab' => 'test_schedule'];
        }
    }

    if ($action === 'clear_exam_datesheet') {
        $secId = (int)($_POST['section_id'] ?? 0);
        if ($secId > 0) {
            $pdo->prepare("DELETE FROM exam_datesheet WHERE section_id = :sec")->execute([':sec' => $secId]);
            $flash = ['msg' => 'Exam date sheet cleared for class section.', 'type' => 'success', 'tab' => 'exam_datesheet'];
        } else {
            $pdo->exec("DELETE FROM exam_datesheet");
            $flash = ['msg' => 'All exam date sheets cleared across all sections.', 'type' => 'success', 'tab' => 'exam_datesheet'];
        }
    }

    if ($action === 'clear_timetable') {
        $secId = (int)($_POST['section_id'] ?? 0);
        if ($secId > 0) {
            $pdo->prepare("DELETE FROM timetable WHERE section_id = :sec")->execute([':sec' => $secId]);
            $flash = ['msg' => 'Timetable cleared for class section.', 'type' => 'success', 'tab' => 'timetable'];
        } else {
            $pdo->exec("DELETE FROM timetable");
            $flash = ['msg' => 'All class timetables cleared across all sections.', 'type' => 'success', 'tab' => 'timetable'];
        }
    }

    if ($action === 'clear_scheme_of_studies') {
        $secId = (int)($_POST['section_id'] ?? 0);
        if ($secId > 0) {
            $pdo->prepare("DELETE FROM scheme_of_studies WHERE section_id = :sec")->execute([':sec' => $secId]);
            $flash = ['msg' => 'Scheme of Studies cleared for class section.', 'type' => 'success', 'tab' => 'scheme_of_studies'];
        } else {
            $pdo->exec("DELETE FROM scheme_of_studies");
            $flash = ['msg' => 'All Scheme of Studies entries cleared across all sections.', 'type' => 'success', 'tab' => 'scheme_of_studies'];
        }
    }

    if ($action === 'clear_events') {
        $pdo->exec("DELETE FROM activities");
        $flash = ['msg' => 'All college events cleared.', 'type' => 'success', 'tab' => 'activities'];
    }

    // --- BATCH EXCEL / CSV IMPORT ---
    if ($action === 'import_excel') {
        $importType = $_POST['import_type'] ?? '';
        $rawJson    = $_POST['import_json'] ?? '';
        $rows       = json_decode($rawJson, true);

        if (!is_array($rows) || empty($rows)) {
            $flash = ['msg' => 'Invalid or empty file data submitted for import.', 'type' => 'error', 'tab' => $importType ?: 'dashboard'];
        } else {
            $importedCount = 0;
            $skippedCount  = 0;
            $tabRedirect   = $importType ?: 'dashboard';

            if ($importType === 'students') {
                foreach ($rows as $r) {
                    $name       = trim($r['Name'] ?? $r['name'] ?? $r['Full Name'] ?? '');
                    $email      = trim($r['Email'] ?? $r['email'] ?? '');
                    $phone      = trim($r['Phone'] ?? $r['phone'] ?? '');
                    $rollNo     = trim($r['Roll No'] ?? $r['roll_no'] ?? $r['Roll Number'] ?? '');
                    $secName    = trim($r['Section'] ?? $r['section_name'] ?? '');
                    $gPhone     = trim($r['Guardian Phone'] ?? $r['guardian_phone'] ?? '');
                    $parentCnic = normalizeCNIC(trim($r['CNIC'] ?? $r['cnic'] ?? ''));

                    if (empty($name)) {
                        $skippedCount++;
                        continue;
                    }

                    if (empty($email)) {
                        $email = strtolower(str_replace(' ', '', $name)) . rand(100, 999) . '@horizon.edu.pk';
                    }

                    // Check existing user email
                    $chk = $pdo->prepare("SELECT id FROM users WHERE email = :e");
                    $chk->execute([':e' => $email]);
                    $existingUserId = $chk->fetchColumn();

                    if ($existingUserId) {
                        $stUserId = $existingUserId;
                    } else {
                        $insU = $pdo->prepare("INSERT INTO users (role, email, password_hash, full_name, phone) VALUES ('student', :e, :h, :fn, :ph)");
                        $insU->execute([
                            ':e'  => $email,
                            ':h'  => password_hash('Student@123', PASSWORD_DEFAULT),
                            ':fn' => $name,
                            ':ph' => $phone
                        ]);
                        $stUserId = (int)$pdo->lastInsertId();
                    }

                    // Check existing student
                    $chkSt = $pdo->prepare("SELECT id FROM students WHERE user_id = :uid OR email = :e LIMIT 1");
                    $chkSt->execute([':uid' => $stUserId, ':e' => $email]);
                    if ($chkSt->fetchColumn()) {
                        $skippedCount++;
                        continue;
                    }

                    // Resolve Section
                    $secId = null;
                    if (!empty($secName)) {
                        $sStmt = $pdo->prepare("SELECT id FROM sections WHERE name = :n LIMIT 1");
                        $sStmt->execute([':n' => $secName]);
                        $secId = $sStmt->fetchColumn();
                    }
                    if (!$secId) {
                        $secId = 1; // Default first section
                    }

                    if (empty($rollNo)) {
                        $rollNo = 'STD-' . sprintf('%04d', $stUserId);
                    }

                    $insS = $pdo->prepare("INSERT INTO students (user_id, name, roll_no, section_id, guardian_contact, email, status) VALUES (:uid, :name, :roll, :sec, :gcontact, :email, 'Active')");
                    $insS->execute([
                        ':uid'      => $stUserId,
                        ':name'     => $name,
                        ':roll'     => $rollNo,
                        ':sec'      => $secId,
                        ':gcontact' => !empty($gPhone) ? $gPhone : $phone,
                        ':email'    => $email
                    ]);
                    $studentId = (int)$pdo->lastInsertId();

                    // Optional Parent Linkage by CNIC
                    if (!empty($parentCnic) && $studentId > 0) {
                        $pStmt = $pdo->prepare("SELECT id FROM parents WHERE cnic = :c LIMIT 1");
                        $pStmt->execute([':c' => $parentCnic]);
                        $pId = $pStmt->fetchColumn();
                        if ($pId) {
                            $insPS = $pdo->prepare("INSERT IGNORE INTO parent_student (parent_id, student_id, relationship) VALUES (:pid, :sid, 'Guardian')");
                            $insPS->execute([':pid' => $pId, ':sid' => $studentId]);
                        }
                    }

                    $importedCount++;
                }
                $tabRedirect = 'students';
            } elseif ($importType === 'faculty') {
                foreach ($rows as $r) {
                    $name  = trim($r['Name'] ?? $r['name'] ?? $r['Full Name'] ?? '');
                    $email = trim($r['Email'] ?? $r['email'] ?? '');
                    $phone = trim($r['Phone'] ?? $r['phone'] ?? '');
                    $qual  = trim($r['Qualification'] ?? $r['qualification'] ?? 'Faculty Member');

                    if (empty($name)) {
                        $skippedCount++;
                        continue;
                    }
                    if (empty($email)) {
                        $email = strtolower(str_replace(' ', '', $name)) . rand(100, 999) . '@faculty.horizon.edu.pk';
                    }

                    $chk = $pdo->prepare("SELECT id FROM users WHERE email = :e LIMIT 1");
                    $chk->execute([':e' => $email]);
                    $uId = $chk->fetchColumn();

                    if ($uId) {
                        $chkF = $pdo->prepare("SELECT id FROM faculty WHERE user_id = :uid OR email = :e LIMIT 1");
                        $chkF->execute([':uid' => $uId, ':e' => $email]);
                        if ($chkF->fetchColumn()) {
                            $skippedCount++;
                            continue;
                        }
                    } else {
                        $insU = $pdo->prepare("INSERT INTO users (role, email, password_hash, full_name, phone) VALUES ('faculty', :e, :h, :fn, :ph)");
                        $insU->execute([
                            ':e'  => $email,
                            ':h'  => password_hash('Faculty@123', PASSWORD_DEFAULT),
                            ':fn' => $name,
                            ':ph' => $phone
                        ]);
                        $uId = (int)$pdo->lastInsertId();
                    }

                    $insF = $pdo->prepare("INSERT INTO faculty (user_id, name, email, phone, qualification) VALUES (:uid, :n, :e, :p, :q)");
                    $insF->execute([':uid' => $uId, ':n' => $name, ':e' => $email, ':p' => $phone, ':q' => $qual]);
                    $importedCount++;
                }
                $tabRedirect = 'faculty';
            } elseif ($importType === 'timetable') {
                $targetSecId = !empty($_POST['import_target_section_id']) ? (int)$_POST['import_target_section_id'] : 0;

                $slotMap = [
                    '8:00–8:45'   => ['st' => '08:00:00', 'et' => '08:45:00'],
                    '8:00-8:45'   => ['st' => '08:00:00', 'et' => '08:45:00'],
                    '8:45–9:30'   => ['st' => '08:45:00', 'et' => '09:30:00'],
                    '8:45-9:30'   => ['st' => '08:45:00', 'et' => '09:30:00'],
                    '9:30–10:15'  => ['st' => '09:30:00', 'et' => '10:15:00'],
                    '9:30-10:15'  => ['st' => '09:30:00', 'et' => '10:15:00'],
                    '10:45–11:30' => ['st' => '10:45:00', 'et' => '11:30:00'],
                    '10:45-11:30' => ['st' => '10:45:00', 'et' => '11:30:00'],
                    '11:30–12:15' => ['st' => '11:30:00', 'et' => '12:15:00'],
                    '11:30-12:15' => ['st' => '11:30:00', 'et' => '12:15:00'],
                    '12:15–1:00'  => ['st' => '12:15:00', 'et' => '13:00:00'],
                    '12:15-1:00'  => ['st' => '12:15:00', 'et' => '13:00:00'],
                ];

                foreach ($rows as $r) {
                    $day     = trim($r['Day'] ?? $r['day_of_week'] ?? '');
                    $room    = trim($r['Room'] ?? $r['room'] ?? 'Room 101');
                    $secName = trim($r['Section'] ?? $r['section_name'] ?? $r['Class'] ?? '');

                    if (empty($day)) {
                        $skippedCount++;
                        continue;
                    }

                    $secId = $targetSecId;
                    if ($secId <= 0 && !empty($secName)) {
                        $secStmt = $pdo->prepare("SELECT id FROM sections WHERE LOWER(name) = LOWER(:n) OR LOWER(CONCAT('Class ', class_year, ' — ', name)) = LOWER(:n) LIMIT 1");
                        $secStmt->execute([':n' => $secName]);
                        $secId = (int)$secStmt->fetchColumn();
                    }
                    if ($secId <= 0) {
                        $secId = (int)$pdo->query("SELECT id FROM sections LIMIT 1")->fetchColumn() ?: 1;
                    }

                    $isMatrixRow = false;
                    foreach ($slotMap as $colKey => $times) {
                        if (array_key_exists($colKey, $r)) {
                            $isMatrixRow = true;
                            $subText = trim($r[$colKey]);
                            if (empty($subText) || strtolower($subText) === 'break' || $subText === '—') {
                                continue;
                            }

                            $subStmt = $pdo->prepare("SELECT id FROM subjects WHERE LOWER(name) = LOWER(:n) OR code = :c LIMIT 1");
                            $subStmt->execute([':n' => $subText, ':c' => $subText]);
                            $subId = (int)$subStmt->fetchColumn();
                            if ($subId <= 0) {
                                $code = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $subText), 0, 6)) ?: 'SUB-01';
                                $insSub = $pdo->prepare("INSERT INTO subjects (name, code, credit_hours, program, status) VALUES (:name, :code, 3, 'General', 'Active')");
                                $insSub->execute([':name' => $subText, ':code' => $code]);
                                $subId = (int)$pdo->lastInsertId();
                            }

                            $facId = (int)$pdo->query("SELECT id FROM faculty LIMIT 1")->fetchColumn() ?: 1;

                            $insTT = $pdo->prepare("INSERT INTO timetable (section_id, subject_id, faculty_id, day_of_week, start_time, end_time, room) VALUES (:sec, :sub, :fac, :day, :st, :et, :room)");
                            $insTT->execute([
                                ':sec'  => $secId,
                                ':sub'  => $subId,
                                ':fac'  => $facId,
                                ':day'  => ucfirst(strtolower($day)),
                                ':st'   => $times['st'],
                                ':et'   => $times['et'],
                                ':room' => $room
                            ]);

                            $insFS = $pdo->prepare("INSERT IGNORE INTO faculty_sections (faculty_id, section_id, subject_id) VALUES (:fac, :sec, :sub)");
                            $insFS->execute([':fac' => $facId, ':sec' => $secId, ':sub' => $subId]);

                            $importedCount++;
                        }
                    }

                    if (!$isMatrixRow) {
                        $subName  = trim($r['Subject'] ?? $r['subject_name'] ?? $r['Course'] ?? '');
                        $facName  = trim($r['Faculty'] ?? $r['faculty_name'] ?? $r['Teacher'] ?? '');
                        $timeSlot = trim($r['Time Slot'] ?? $r['time_slot'] ?? $r['Slot'] ?? '');
                        $startTime= trim($r['Start Time'] ?? $r['start_time'] ?? '');
                        $endTime  = trim($r['End Time'] ?? $r['end_time'] ?? '');

                        if (empty($subName)) {
                            $skippedCount++;
                            continue;
                        }

                        if (empty($startTime) && !empty($timeSlot)) {
                            $parts = preg_split('/[\-\–]/', $timeSlot);
                            if (count($parts) >= 2) {
                                $startTime = trim($parts[0]);
                                $endTime   = trim($parts[1]);
                            }
                        }
                        if (empty($startTime)) $startTime = '08:00:00';
                        if (empty($endTime)) $endTime = '08:45:00';

                        $subStmt = $pdo->prepare("SELECT id FROM subjects WHERE LOWER(name) = LOWER(:n) OR code = :c LIMIT 1");
                        $subStmt->execute([':n' => $subName, ':c' => $subName]);
                        $subId = (int)$subStmt->fetchColumn();
                        if ($subId <= 0) {
                            $code = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $subName), 0, 6)) ?: 'SUB-01';
                            $insSub = $pdo->prepare("INSERT INTO subjects (name, code, credit_hours, program, status) VALUES (:name, :code, 3, 'General', 'Active')");
                            $insSub->execute([':name' => $subName, ':code' => $code]);
                            $subId = (int)$pdo->lastInsertId();
                        }

                        $facId = 0;
                        if (!empty($facName)) {
                            $facStmt = $pdo->prepare("SELECT id FROM faculty WHERE LOWER(name) = LOWER(:n) OR LOWER(name) = LOWER(:clean_n) OR email = :e LIMIT 1");
                            $facStmt->execute([':n' => $facName, ':clean_n' => preg_replace('/^prof\.\s*/i', '', $facName), ':e' => $facName]);
                            $facId = (int)$facStmt->fetchColumn();
                        }
                        if ($facId <= 0) {
                            $facId = (int)$pdo->query("SELECT id FROM faculty LIMIT 1")->fetchColumn() ?: 1;
                        }

                        $startTime = date('H:i:s', strtotime($startTime));
                        $endTime   = date('H:i:s', strtotime($endTime));

                        $insTT = $pdo->prepare("INSERT INTO timetable (section_id, subject_id, faculty_id, day_of_week, start_time, end_time, room) VALUES (:sec, :sub, :fac, :day, :st, :et, :room)");
                        $insTT->execute([
                            ':sec'  => $secId,
                            ':sub'  => $subId,
                            ':fac'  => $facId,
                            ':day'  => ucfirst(strtolower($day)),
                            ':st'   => $startTime,
                            ':et'   => $endTime,
                            ':room' => $room
                        ]);

                        $insFS = $pdo->prepare("INSERT IGNORE INTO faculty_sections (faculty_id, section_id, subject_id) VALUES (:fac, :sec, :sub)");
                        $insFS->execute([':fac' => $facId, ':sec' => $secId, ':sub' => $subId]);

                        $importedCount++;
                    }
                }
                $tabRedirect = 'timetable';
            } elseif ($importType === 'courses') {
                foreach ($rows as $r) {
                    $name    = trim($r['Name'] ?? $r['subject_name'] ?? $r['Course Name'] ?? '');
                    $code    = strtoupper(trim($r['Code'] ?? $r['subject_code'] ?? ''));
                    $credits = (int)($r['Credit Hours'] ?? $r['credits'] ?? 3);
                    $program = trim($r['Program'] ?? $r['group'] ?? 'Computer Science');
                    $sem     = trim($r['Semester'] ?? $r['class_year'] ?? '1st Year');
                    $cType   = trim($r['Course Type'] ?? $r['type'] ?? 'Core');
                    $status  = trim($r['Status'] ?? 'Active');

                    if (empty($name) || empty($code)) {
                        $skippedCount++;
                        continue;
                    }

                    $insC = $pdo->prepare("INSERT INTO subjects (name, code, credit_hours, program, semester, course_type, status) VALUES (:n, :c, :ch, :prg, :sem, :ct, :st) ON DUPLICATE KEY UPDATE name = VALUES(name), credit_hours = VALUES(credit_hours), program = VALUES(program), semester = VALUES(semester), course_type = VALUES(course_type), status = VALUES(status)");
                    $insC->execute([':n' => $name, ':c' => $code, ':ch' => $credits, ':prg' => $program, ':sem' => $sem, ':ct' => $cType, ':st' => $status]);
                    $importedCount++;
                }
                $tabRedirect = 'courses';
            } elseif ($importType === 'parents') {
                foreach ($rows as $r) {
                    $name       = trim($r['Name'] ?? $r['name'] ?? $r['Full Name'] ?? '');
                    $email      = trim($r['Email'] ?? $r['email'] ?? '');
                    $phone      = trim($r['Phone'] ?? $r['phone'] ?? '');
                    $cnic       = normalizeCNIC(trim($r['CNIC'] ?? $r['cnic'] ?? ''));
                    $occupation = trim($r['Occupation'] ?? $r['occupation'] ?? '');
                    $address    = trim($r['Address'] ?? $r['address'] ?? '');

                    if (empty($name)) {
                        $skippedCount++;
                        continue;
                    }
                    if (empty($email)) {
                        $email = strtolower(str_replace(' ', '', $name)) . rand(100, 999) . '@parent.horizon.edu.pk';
                    }

                    $chk = $pdo->prepare("SELECT id FROM users WHERE email = :e LIMIT 1");
                    $chk->execute([':e' => $email]);
                    $uId = $chk->fetchColumn();

                    if ($uId) {
                        $chkP = $pdo->prepare("SELECT id FROM parents WHERE user_id = :uid OR email = :e LIMIT 1");
                        $chkP->execute([':uid' => $uId, ':e' => $email]);
                        if ($chkP->fetchColumn()) {
                            $skippedCount++;
                            continue;
                        }
                    } else {
                        $insU = $pdo->prepare("INSERT INTO users (role, email, password_hash, full_name, phone) VALUES ('parent', :e, :h, :fn, :ph)");
                        $insU->execute([
                            ':e'  => $email,
                            ':h'  => password_hash('Parent@123', PASSWORD_DEFAULT),
                            ':fn' => $name,
                            ':ph' => $phone
                        ]);
                        $uId = (int)$pdo->lastInsertId();
                    }

                    $insP = $pdo->prepare("INSERT INTO parents (user_id, name, cnic, phone, email, address, occupation) VALUES (:uid, :n, :cnic, :p, :e, :addr, :occ)");
                    $insP->execute([':uid' => $uId, ':n' => $name, ':cnic' => $cnic, ':p' => $phone, ':e' => $email, ':addr' => $address, ':occ' => $occupation]);
                    $importedCount++;
                }
                $tabRedirect = 'parents';
            } elseif ($importType === 'sections') {
                foreach ($rows as $r) {
                    $name      = trim($r['Name'] ?? $r['section_name'] ?? '');
                    $classYear = trim($r['Class Year'] ?? $r['class_year'] ?? 'XI');
                    $groupName = trim($r['Group'] ?? $r['group_name'] ?? 'Pre-Medical');
                    $capacity  = (int)($r['Capacity'] ?? $r['capacity'] ?? 40);

                    if (empty($name)) {
                        $skippedCount++;
                        continue;
                    }

                    $gStmt = $pdo->prepare("SELECT id FROM groups_lookup WHERE name = :g");
                    $gStmt->execute([':g' => $groupName]);
                    $groupId = $gStmt->fetchColumn() ?: 1;

                    $insSec = $pdo->prepare("INSERT INTO sections (name, class_year, group_id, capacity) VALUES (:n, :cy, :gid, :cap)");
                    $insSec->execute([':n' => $name, ':cy' => $classYear, ':gid' => $groupId, ':cap' => $capacity]);
                    $importedCount++;
                }
                $tabRedirect = 'sections';
            } elseif ($importType === 'activities') {
                foreach ($rows as $r) {
                    $title     = trim($r['Title'] ?? $r['title'] ?? '');
                    $category  = trim($r['Category'] ?? $r['category'] ?? 'Sports');
                    $desc      = trim($r['Description'] ?? $r['description'] ?? '');
                    $actDate   = trim($r['Date'] ?? $r['activity_date'] ?? date('Y-m-d'));
                    $startTime = trim($r['Start Time'] ?? $r['start_time'] ?? '10:00:00');
                    $endTime   = trim($r['End Time'] ?? $r['end_time'] ?? '12:00:00');
                    $venue     = trim($r['Venue'] ?? $r['venue'] ?? 'College Ground');
                    $organizer = trim($r['Organizer'] ?? $r['organizer'] ?? 'Administration');
                    $status    = trim($r['Status'] ?? 'Scheduled');

                    if (empty($title)) {
                        $skippedCount++;
                        continue;
                    }

                    $actDate   = date('Y-m-d', strtotime($actDate));
                    $startTime = date('H:i:s', strtotime($startTime));
                    $endTime   = date('H:i:s', strtotime($endTime));

                    $insAct = $pdo->prepare("INSERT INTO activities (title, category, description, activity_date, start_time, end_time, venue, organizer, status) VALUES (:t, :c, :d, :ad, :st, :et, :v, :o, :s)");
                    $insAct->execute([':t' => $title, ':c' => $category, ':d' => $desc, ':ad' => $actDate, ':st' => $startTime, ':et' => $endTime, ':v' => $venue, ':o' => $organizer, ':s' => $status]);
                    $importedCount++;
                }
                $tabRedirect = 'activities';
            } elseif ($importType === 'test_schedule') {
                $targetSecId = !empty($_POST['import_target_section_id']) ? (int)$_POST['import_target_section_id'] : 0;

                foreach ($rows as $r) {
                    $testDate    = trim($r['Date'] ?? $r['test_date'] ?? date('Y-m-d'));
                    $subjectName = trim($r['Subject'] ?? $r['subject_name'] ?? '');
                    $syllabus    = trim($r['Syllabus'] ?? $r['syllabus'] ?? '');
                    $secName     = trim($r['Section'] ?? $r['section_name'] ?? $r['Class'] ?? '');

                    if (empty($subjectName) || empty($syllabus)) {
                        $skippedCount++;
                        continue;
                    }

                    $testDate = date('Y-m-d', strtotime($testDate));
                    $dayName  = date('l', strtotime($testDate));

                    $secId = $targetSecId;
                    if ($secId <= 0 && !empty($secName)) {
                        $secStmt = $pdo->prepare("SELECT id FROM sections WHERE LOWER(name) = LOWER(:n) OR LOWER(CONCAT('Class ', class_year, ' — ', name)) = LOWER(:n) LIMIT 1");
                        $secStmt->execute([':n' => $secName]);
                        $secId = (int)$secStmt->fetchColumn();
                    }
                    if ($secId <= 0) {
                        $secId = (int)$pdo->query("SELECT id FROM sections LIMIT 1")->fetchColumn() ?: 1;
                    }

                    $insTS = $pdo->prepare("INSERT INTO test_schedule (section_id, test_date, day_name, subject_name, syllabus) VALUES (:sec, :td, :day, :sub, :syl)");
                    $insTS->execute([':sec' => $secId, ':td' => $testDate, ':day' => $dayName, ':sub' => $subjectName, ':syl' => $syllabus]);

                    $importedCount++;
                }
                $tabRedirect = 'test_schedule';
            } elseif ($importType === 'scheme_of_studies') {
                $targetSecId = !empty($_POST['import_target_section_id']) ? (int)$_POST['import_target_section_id'] : 0;

                foreach ($rows as $r) {
                    $studyDate = trim($r['Day & Date'] ?? $r['Date'] ?? $r['study_date'] ?? date('Y-m-d'));
                    $secName   = trim($r['Section'] ?? $r['section_name'] ?? $r['Class'] ?? '');

                    $studyDate = date('Y-m-d', strtotime($studyDate));
                    $dayName   = date('l', strtotime($studyDate));

                    $secId = $targetSecId;
                    if ($secId <= 0 && !empty($secName)) {
                        $secStmt = $pdo->prepare("SELECT id FROM sections WHERE LOWER(name) = LOWER(:n) OR LOWER(CONCAT('Class ', class_year, ' — ', name)) = LOWER(:n) LIMIT 1");
                        $secStmt->execute([':n' => $secName]);
                        $secId = (int)$secStmt->fetchColumn();
                    }
                    if ($secId <= 0) {
                        $secId = (int)$pdo->query("SELECT id FROM sections LIMIT 1")->fetchColumn() ?: 1;
                    }

                    foreach ($r as $key => $val) {
                        $cleanKey = trim($key);
                        $cleanVal = trim($val);
                        if (in_array(strtolower($cleanKey), ['day & date', 'date', 'day', 'section', 'class', 'id'])) continue;
                        if (!empty($cleanVal)) {
                            $insSos = $pdo->prepare("INSERT INTO scheme_of_studies (section_id, study_date, day_name, subject_name, topic_title) VALUES (:sec, :sd, :day, :sub, :top)");
                            $insSos->execute([':sec' => $secId, ':sd' => $studyDate, ':day' => $dayName, ':sub' => $cleanKey, ':top' => $cleanVal]);
                            $importedCount++;
                        }
                    }
                }
                $tabRedirect = 'scheme_of_studies';
            }

            $msg = "Excel Import Completed: {$importedCount} record(s) imported successfully.";
            if ($skippedCount > 0) {
                $msg .= " ({$skippedCount} row(s) skipped due to missing fields or duplicate entries).";
            }
            $flash = ['msg' => $msg, 'type' => 'success', 'tab' => $tabRedirect];
        }
    }
}

// Fetch DB collections for JS sync
$dbFaculty = $pdo->query(
    "SELECT f.*,
            (SELECT GROUP_CONCAT(sub.name SEPARATOR ', ') FROM faculty_subjects fs JOIN subjects sub ON fs.subject_id=sub.id WHERE fs.faculty_id=f.id) AS subjects_str,
            (SELECT GROUP_CONCAT(sec.id) FROM faculty_sections fsec JOIN sections sec ON fsec.section_id=sec.id WHERE fsec.faculty_id=f.id) AS section_ids_str
     FROM faculty f ORDER BY f.name"
)->fetchAll();

$dbLeaveRequests = $pdo->query(
    "SELECT lr.*, f.name AS faculty_name, f.email AS faculty_email, f.qualification
     FROM leave_requests lr
     LEFT JOIN faculty f ON lr.faculty_id = f.id
     ORDER BY lr.applied_at DESC"
)->fetchAll();

$facultyJS = [];
foreach ($dbFaculty as $f) {
    $subArr = $f['subjects_str'] ? array_map('trim', explode(',', $f['subjects_str'])) : [];
    $secArr = $f['section_ids_str'] ? array_map('intval', explode(',', $f['section_ids_str'])) : [];
    $facultyJS[] = [
        'id' => (int)$f['id'],
        'name' => $f['name'],
        'email' => $f['email'],
        'phone' => $f['phone'],
        'qualification' => $f['qualification'] ?? 'Faculty Member',
        'subjects' => $subArr,
        'sections' => $secArr
    ];
}

$dbSections = $pdo->query(
    "SELECT sec.*, g.name AS group_name, f.name AS teacher_name, f.email AS teacher_email
     FROM sections sec
     LEFT JOIN groups_lookup g ON sec.group_id = g.id
     LEFT JOIN faculty f ON sec.teacher_id = f.id
     ORDER BY sec.id"
)->fetchAll();

$sectionsJS = [];
foreach ($dbSections as $s) {
    $sectionsJS[] = [
        'id' => (int)$s['id'],
        'name' => $s['name'],
        'classYear' => $s['class_year'],
        'group' => $s['group_name'] ?? 'Pre-Medical',
        'teacherId' => $s['teacher_id'] ? (int)$s['teacher_id'] : null,
        'teacherName' => $s['teacher_name'] ?? 'Unassigned',
        'teacherEmail' => $s['teacher_email'] ?? '',
        'capacity' => (int)$s['capacity']
    ];
}

$dbStudents = $pdo->query(
    "SELECT st.*, sec.name AS section_name, p.name AS parent_name, p.cnic AS parent_cnic, p.phone AS parent_phone, p.email AS parent_email, p.address AS parent_address, p.occupation AS parent_occupation, ps.relationship AS parent_rel
     FROM students st
     LEFT JOIN sections sec ON st.section_id = sec.id
     LEFT JOIN parent_student ps ON st.id = ps.student_id
     LEFT JOIN parents p ON ps.parent_id = p.id
     ORDER BY st.id"
)->fetchAll();

$studentsJS = [];
foreach ($dbStudents as $st) {
    $studentsJS[] = [
        'id' => (int)$st['id'],
        'name' => $st['name'],
        'roll' => $st['roll_no'],
        'sectionId' => $st['section_id'] ? (int)$st['section_id'] : null,
        'sectionName' => $st['section_name'] ?? 'Unassigned',
        'guardianContact' => $st['guardian_contact'] ?? '',
        'email' => $st['email'] ?? '',
        'status' => $st['status'],
        'parentName' => $st['parent_name'] ?? '',
        'parentCnic' => $st['parent_cnic'] ?? '',
        'parentPhone' => $st['parent_phone'] ?? '',
        'parentEmail' => $st['parent_email'] ?? '',
        'parentAddress' => $st['parent_address'] ?? '',
        'parentOccupation' => $st['parent_occupation'] ?? '',
        'parentRel' => $st['parent_rel'] ?? 'Father'
    ];
}

$dbParents = $pdo->query(
    "SELECT p.*,
            (SELECT COUNT(*) FROM parent_student ps WHERE ps.parent_id = p.id) AS child_count,
            (SELECT GROUP_CONCAT(CONCAT(s.name, ' (', s.roll_no, ')') SEPARATOR ', ') FROM parent_student ps JOIN students s ON ps.student_id = s.id WHERE ps.parent_id = p.id) AS children_str
     FROM parents p ORDER BY p.name"
)->fetchAll();

$parentsJS = [];
foreach ($dbParents as $p) {
    $parentsJS[] = [
        'id' => (int)$p['id'],
        'name' => $p['name'],
        'cnic' => $p['cnic'] ?? '—',
        'phone' => $p['phone'] ?? '—',
        'email' => $p['email'] ?? '—',
        'address' => $p['address'] ?? '—',
        'occupation' => $p['occupation'] ?? '—',
        'childCount' => (int)$p['child_count'],
        'childrenStr' => $p['children_str'] ?? 'No linked students'
    ];
}

$dbSubjects = $pdo->query(
    "SELECT sub.*,
            (SELECT COUNT(*) FROM section_subjects ss WHERE ss.subject_id = sub.id) AS assigned_sections_count,
            (SELECT GROUP_CONCAT(DISTINCT sec.name SEPARATOR ', ') FROM section_subjects ss JOIN sections sec ON ss.section_id = sec.id WHERE ss.subject_id = sub.id) AS assigned_sections_str,
            (SELECT COUNT(DISTINCT fs.faculty_id) FROM faculty_sections fs WHERE fs.subject_id = sub.id) AS assigned_faculty_count,
            (SELECT GROUP_CONCAT(DISTINCT f.name SEPARATOR ', ') FROM faculty_sections fs JOIN faculty f ON fs.faculty_id = f.id WHERE fs.subject_id = sub.id) AS assigned_faculty_str,
            (SELECT COUNT(*) FROM timetable tt WHERE tt.subject_id = sub.id) AS timetable_count,
            (SELECT COUNT(*) FROM students st WHERE st.section_id IN (SELECT ss.section_id FROM section_subjects ss WHERE ss.subject_id = sub.id) AND st.status = 'Active') AS enrolled_students_count
     FROM subjects sub ORDER BY sub.name"
)->fetchAll();

$subjectsJS = [];
foreach ($dbSubjects as $sub) {
    $subjectsJS[] = [
        'id' => (int)$sub['id'],
        'name' => $sub['name'],
        'code' => $sub['code'] ?? '—',
        'description' => $sub['description'] ?? '',
        'creditHours' => (int)($sub['credit_hours'] ?? 3),
        'program' => $sub['program'] ?? 'BS Computer Science',
        'semester' => $sub['semester'] ?? '1st Year',
        'courseType' => $sub['course_type'] ?? 'Core',
        'status' => $sub['status'] ?? 'Active',
        'sectionsCount' => (int)$sub['assigned_sections_count'],
        'sectionsStr' => $sub['assigned_sections_str'] ?? 'None',
        'facultyCount' => (int)$sub['assigned_faculty_count'],
        'facultyStr' => $sub['assigned_faculty_str'] ?? 'None',
        'timetableCount' => (int)$sub['timetable_count'],
        'studentsCount' => (int)$sub['enrolled_students_count']
    ];
}

$dbCourseTeachers = $pdo->query(
    "SELECT fs.section_id, fs.subject_id, fs.faculty_id, sub.name AS subject_name, f.name AS faculty_name
     FROM faculty_sections fs
     JOIN subjects sub ON fs.subject_id = sub.id
     JOIN faculty f ON fs.faculty_id = f.id
     ORDER BY fs.section_id, sub.name"
)->fetchAll();

$courseTeachersJS = [];
foreach ($dbCourseTeachers as $ct) {
    $courseTeachersJS[] = [
        'sectionId' => (int)$ct['section_id'],
        'subjectId' => (int)$ct['subject_id'],
        'facultyId' => (int)$ct['faculty_id'],
        'subjectName' => $ct['subject_name'],
        'facultyName' => $ct['faculty_name']
    ];
}

$dbTimetable = $pdo->query(
    "SELECT tt.*, sec.name AS section_name, sub.name AS subject_name, f.name AS faculty_name
     FROM timetable tt
     JOIN sections sec ON tt.section_id = sec.id
     JOIN subjects sub ON tt.subject_id = sub.id
     JOIN faculty f ON tt.faculty_id = f.id
     ORDER BY FIELD(tt.day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), tt.start_time"
)->fetchAll();

$timetableJS = [];
foreach ($dbTimetable as $tt) {
    $timetableJS[] = [
        'id' => (int)$tt['id'],
        'sectionId' => (int)$tt['section_id'],
        'sectionName' => $tt['section_name'],
        'subjectId' => (int)$tt['subject_id'],
        'subjectName' => $tt['subject_name'],
        'facultyId' => (int)$tt['faculty_id'],
        'facultyName' => $tt['faculty_name'],
        'day' => $tt['day_of_week'],
        'startTime' => $tt['start_time'],
        'endTime' => $tt['end_time'],
        'room' => $tt['room']
    ];
}

$dbActivities = $pdo->query(
    "SELECT a.*, f.name AS supervisor_name, sec.name AS target_section_name
     FROM activities a
     LEFT JOIN faculty f ON a.faculty_supervisor_id = f.id
     LEFT JOIN sections sec ON a.target_section_id = sec.id
     ORDER BY a.activity_date DESC"
)->fetchAll();

$activitiesJS = [];
foreach ($dbActivities as $act) {
    $activitiesJS[] = [
        'id' => (int)$act['id'],
        'title' => $act['title'],
        'category' => $act['category'],
        'description' => $act['description'] ?? '',
        'date' => $act['activity_date'],
        'startTime' => $act['start_time'],
        'endTime' => $act['end_time'],
        'venue' => $act['venue'],
        'organizer' => $act['organizer'] ?? 'Administration',
        'supervisorId' => $act['faculty_supervisor_id'] ? (int)$act['faculty_supervisor_id'] : null,
        'supervisorName' => $act['supervisor_name'] ?? 'Unassigned',
        'targetSectionId' => $act['target_section_id'] ? (int)$act['target_section_id'] : null,
        'targetSectionName' => $act['target_section_name'] ?? 'All Sections',
        'participantReq' => $act['participant_req'] ?? 'Open to all',
        'status' => $act['status']
    ];
}

$dbTestSchedules = $pdo->query(
    "SELECT ts.*, sec.name AS section_name, sec.class_year
     FROM test_schedule ts
     JOIN sections sec ON ts.section_id = sec.id
     ORDER BY ts.test_date ASC"
)->fetchAll();

$testSchedulesJS = [];
foreach ($dbTestSchedules as $ts) {
    $testSchedulesJS[] = [
        'id' => (int)$ts['id'],
        'sectionId' => (int)$ts['section_id'],
        'sectionName' => $ts['section_name'],
        'classYear' => $ts['class_year'],
        'testDate' => $ts['test_date'],
        'dayName' => $ts['day_name'],
        'subjectName' => $ts['subject_name'],
        'syllabus' => $ts['syllabus']
    ];
}

$dbSchemeOfStudies = $pdo->query(
    "SELECT sos.*, sec.name AS section_name, sec.class_year
     FROM scheme_of_studies sos
     JOIN sections sec ON sos.section_id = sec.id
     ORDER BY sos.study_date ASC"
)->fetchAll();

$schemeOfStudiesJS = [];
foreach ($dbSchemeOfStudies as $sos) {
    $schemeOfStudiesJS[] = [
        'id' => (int)$sos['id'],
        'sectionId' => (int)$sos['section_id'],
        'sectionName' => $sos['section_name'],
        'classYear' => $sos['class_year'],
        'studyDate' => $sos['study_date'],
        'dayName' => $sos['day_name'],
        'subjectName' => $sos['subject_name'],
        'topicTitle' => $sos['topic_title']
    ];
}

$dbExamDateSheet = $pdo->query(
    "SELECT ed.*, sec.name AS section_name, sec.class_year
     FROM exam_datesheet ed
     JOIN sections sec ON ed.section_id = sec.id
     ORDER BY ed.exam_date ASC, ed.start_time ASC"
)->fetchAll();

$examDateSheetsJS = [];
foreach ($dbExamDateSheet as $ed) {
    $examDateSheetsJS[] = [
        'id' => (int)$ed['id'],
        'sectionId' => (int)$ed['section_id'],
        'sectionName' => $ed['section_name'],
        'classYear' => $ed['class_year'],
        'examTitle' => $ed['exam_title'],
        'subjectName' => $ed['subject_name'],
        'examDate' => $ed['exam_date'],
        'startTime' => $ed['start_time'],
        'endTime' => $ed['end_time'],
        'room' => $ed['room'],
        'totalMarks' => (int)$ed['total_marks'],
        'syllabus' => $ed['syllabus_coverage'] ?? ''
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Horizon Intermediate College — Admin Portal</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500;600&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
<style>
:root{
  --navy:#0e1a32;--navy-deep:#09111f;--gold:#C9A24B;--gold-soft:#E9D9AE;
  --cream:#0b0d17;--paper:#111420;--ink:#EDF0F7;--slate:#8facc8;--line:rgba(201,162,75,0.18);
  --success:#5dba8d;--success-soft:rgba(93,186,141,0.16);--alert:#E28398;--alert-soft:rgba(226,131,152,0.16);
  --glass-bg:rgba(255,255,255,0.07);--glass-border:rgba(201,162,75,0.22);--glass-shadow:0 8px 32px rgba(0,0,0,0.5);
}
*{box-sizing:border-box;margin:0;padding:0;}
html{font-size:18px;}
body{
  font-family:'Plus Jakarta Sans',sans-serif;
  background:radial-gradient(ellipse 80% 60% at 15% 10%,#0d3a6e 0%,transparent 50%),
             radial-gradient(ellipse 60% 50% at 85% 20%,#0a4a5a 0%,transparent 45%),
             radial-gradient(ellipse 70% 55% at 50% 85%,#163050 0%,transparent 50%),
             linear-gradient(160deg,#050c1a 0%,#071320 40%,#080f1e 70%,#040a16 100%);
  background-attachment:fixed;color:var(--ink);-webkit-font-smoothing:antialiased;min-height:100vh;
}
.app{display:flex;min-height:100vh;}
.sidebar{
  width:268px;background:linear-gradient(180deg,var(--navy) 0%,var(--navy-deep) 100%);
  color:#EDEFF5;display:flex;flex-direction:column;flex-shrink:0;
  position:fixed;top:0;left:0;bottom:0;z-index:40;border-right:1px solid var(--line);
  box-shadow:4px 0 24px rgba(0,0,0,0.4);transition:transform .25s ease;
}
.brand{display:flex;align-items:center;gap:12px;padding:22px 20px 18px;border-bottom:1px solid rgba(255,255,255,0.08);}
.brand a{display:flex;align-items:center;gap:12px;text-decoration:none;color:inherit;}
.seal{width:38px;height:38px;flex-shrink:0;}
.brand-text h1{font-family:'Lora',serif;font-size:14.5px;font-weight:600;line-height:1.2;color:#fff;}
.brand-text p{font-size:10.5px;color:var(--gold-soft);letter-spacing:1.4px;text-transform:uppercase;margin-top:2px;}

nav{padding:14px 12px;display:flex;flex-direction:column;gap:2px;flex:1;overflow-y:auto;}
nav::-webkit-scrollbar{width:4px;}
nav::-webkit-scrollbar-thumb{background:rgba(201,162,75,0.3);border-radius:4px;}
.nav-btn{
  display:flex;align-items:center;gap:11px;padding:9.5px 12px;border-radius:8px;
  background:none;border:none;color:#C7CCDA;
  font-family:'Plus Jakarta Sans',sans-serif;font-size:13px;font-weight:500;
  text-align:left;cursor:pointer;width:100%;transition:background .15s ease,color .15s ease;
}
.nav-btn svg{width:17px;height:17px;flex-shrink:0;opacity:.8;}
.nav-btn:hover{background:rgba(255,255,255,0.06);color:#fff;}
.nav-btn.active{background:rgba(201,162,75,0.16);color:#fff;font-weight:600;}
.nav-btn.active svg{opacity:1;color:var(--gold);}
.nav-divider{font-size:10px;letter-spacing:1.2px;text-transform:uppercase;color:var(--gold-soft);font-weight:700;padding:12px 12px 4px;margin-top:4px;}

.sidebar-footer{padding:14px;border-top:1px solid rgba(255,255,255,0.08);display:flex;align-items:center;gap:10px;}
.avatar{width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,#DDBB70,var(--gold));color:var(--navy-deep);display:flex;align-items:center;justify-content:center;font-family:'Lora',serif;font-weight:700;font-size:12.5px;flex-shrink:0;}
.who{overflow:hidden;}
.who .name{font-size:12.5px;font-weight:600;color:#fff;}
.who .role{font-size:11px;color:var(--slate);}

.content{margin-left:268px;flex:1;min-width:0;display:flex;flex-direction:column;}
.topbar{
  height:70px;padding:0 30px;background:rgba(14,26,50,0.7);backdrop-filter:blur(12px);
  border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;
  position:sticky;top:0;z-index:30;
}
.topbar-left{display:flex;align-items:center;gap:14px;}
.hamburger{display:none;background:none;border:none;color:#fff;cursor:pointer;padding:6px;}
.page-title{font-family:'Lora',serif;font-size:20px;font-weight:600;color:#fff;}
.page-sub{font-size:12px;color:var(--slate);margin-top:2px;}
.term-chip{font-family:'IBM Plex Mono',monospace;font-size:11px;padding:5px 11px;border-radius:20px;background:rgba(201,162,75,0.14);border:1px solid var(--line);color:var(--gold-soft);font-weight:600;}

.tab{display:none;padding:28px 30px 60px;flex:1;}
.tab.active{display:block;}

.grid{display:grid;grid-template-columns:repeat(4,1fr);gap:18px;}
@media(max-width:1150px){.grid{grid-template-columns:repeat(2,1fr);}}
@media(max-width:640px){.grid{grid-template-columns:1fr;}}

.card{background:var(--paper);border:1px solid var(--line);border-radius:12px;padding:20px;box-shadow:0 4px 16px rgba(0,0,0,0.25);}
.stat-card{position:relative;overflow:hidden;border-left:3px solid var(--gold);background:linear-gradient(135deg,rgba(201,162,75,0.10) 0%,rgba(255,255,255,0.04) 100%);}
.stat-card.clickable{cursor:pointer;transition:transform .15s,border-color .15s;}
.stat-card.clickable:hover{transform:translateY(-2px);border-left-color:#fff;}
.stat-card .stat-label{font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#8FA0C0;font-weight:700;}
.stat-card .stat-value{font-family:'Lora',serif;font-size:30px;font-weight:700;margin-top:8px;color:#fff;}
.stat-card .stat-foot{font-size:12px;color:var(--slate);margin-top:6px;}

.section-heading{font-family:'Lora',serif;font-size:17px;font-weight:600;margin:28px 0 14px;display:flex;align-items:center;justify-content:space-between;}
.section-heading span.count{font-family:'IBM Plex Mono',monospace;font-size:12px;color:var(--slate);font-weight:500;}

table{width:100%;border-collapse:collapse;}
th{text-align:left;font-size:11px;letter-spacing:.8px;text-transform:uppercase;color:var(--slate);font-weight:700;padding:12px 14px;border-bottom:1px solid var(--line);}
td{padding:13px 14px;font-size:13px;border-bottom:1px solid rgba(255,255,255,0.06);}
tr:last-child td{border-bottom:none;}
tr:hover td{background:rgba(255,255,255,0.02);}

.pill{display:inline-block;font-size:10.5px;font-weight:700;padding:3px 9px;border-radius:12px;white-space:nowrap;}
.pill.good{background:var(--success-soft);color:var(--success);}
.pill.warn{background:var(--alert-soft);color:var(--alert);}
.pill.gold{background:rgba(201,162,75,0.18);color:var(--gold);}
.pill.sect{background:rgba(255,255,255,0.08);color:var(--slate);}
.mono{font-family:'IBM Plex Mono',monospace;font-size:12.5px;}

.btn-mini{background:rgba(255,255,255,0.06);border:1px solid var(--line);color:var(--ink);padding:4px 10px;border-radius:6px;font-size:12px;font-weight:600;cursor:pointer;transition:all .15s;}
.btn-mini:hover{background:rgba(201,162,75,0.2);border-color:var(--gold);}
.btn-mini.danger:hover{background:var(--alert-soft);color:var(--alert);border-color:var(--alert);}
.btn-add{background:var(--gold);color:var(--navy-deep);border:none;padding:9px 16px;border-radius:8px;font-weight:700;font-size:13px;cursor:pointer;transition:all .15s;display:inline-flex;align-items:center;gap:6px;}
.btn-add:hover{background:#D9B76A;transform:translateY(-1px);}

.flash-bar{padding:12px 16px;border-radius:8px;font-size:13px;font-weight:600;margin-bottom:16px;display:flex;align-items:center;gap:10px;}
.flash-bar.success{background:var(--success-soft);color:var(--success);border:1px solid rgba(93,186,141,0.3);}
.flash-bar.error{background:var(--alert-soft);color:var(--alert);border:1px solid rgba(226,131,152,0.3);}

/* Modal Overlay & Card */
.modal-overlay{position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(5,12,26,0.85);backdrop-filter:blur(8px);z-index:100;display:flex;align-items:center;justify-content:center;padding:20px;opacity:0;pointer-events:none;transition:opacity .2s;}
.modal-overlay.open{opacity:1;pointer-events:auto;}
.modal-card{background:var(--paper);border:1px solid var(--glass-border);border-radius:16px;width:100%;max-width:640px;max-height:90vh;overflow-y:auto;padding:28px;box-shadow:var(--glass-shadow);}
.modal-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;padding-bottom:12px;border-bottom:1px solid var(--line);}
.modal-head h3{font-family:'Lora',serif;font-size:20px;color:#fff;}
.modal-close{background:none;border:none;color:var(--slate);font-size:24px;cursor:pointer;}
.modal-close:hover{color:#fff;}

.field-row{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;}
@media(max-width:600px){.field-row{grid-template-columns:1fr;}}
.field{margin-bottom:16px;}
.field label{display:block;font-size:12px;font-weight:600;color:var(--slate);margin-bottom:6px;}
.field input,.field select,.field textarea{
  width:100%;padding:11px 13px;border:1px solid var(--line);border-radius:8px;
  font-family:'Plus Jakarta Sans',sans-serif;font-size:13px;
  background:var(--cream);color:var(--ink);outline:none;transition:border-color .15s;
}
.field input:focus,.field select:focus,.field textarea:focus{border-color:var(--gold);}
.modal-actions{display:flex;justify-content:flex-end;gap:12px;margin-top:24px;}
.submit-btn{background:var(--gold);color:var(--navy-deep);border:none;padding:11px 20px;border-radius:8px;font-weight:700;font-size:13px;cursor:pointer;}
.cancel-btn{background:rgba(255,255,255,0.06);border:1px solid var(--line);color:var(--slate);padding:11px 18px;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;}

@media(max-width:900px){
  .sidebar{transform:translateX(-100%);}
  .sidebar.open{transform:translateX(0);}
  .content{margin-left:0;}
  .hamburger{display:block;}
  .topbar{padding:0 18px;}
  .tab{padding:20px 18px 50px;}
}
</style>
</head>
<body>
<div class="app">

<!-- ===================== SIDEBAR ===================== -->
<aside class="sidebar" id="sidebar">
  <div class="brand">
    <a href="index.php">
      <svg class="seal" viewBox="0 0 48 48">
        <circle cx="24" cy="24" r="22" fill="none" stroke="#C9A24B" stroke-width="1.6"/>
        <circle cx="24" cy="24" r="17" fill="none" stroke="#C9A24B" stroke-width="1"/>
        <path d="M24 12 L34 18 L34 30 L24 36 L14 30 L14 18 Z" fill="none" stroke="#EDEFF5" stroke-width="1.3"/>
        <text x="24" y="27" text-anchor="middle" font-family="Lora,serif" font-size="11" font-weight="700" fill="#EDEFF5">HC</text>
      </svg>
      <div class="brand-text">
        <h1>Horizon Intermediate College</h1>
        <p>Admin Portal</p>
      </div>
    </a>
  </div>

  <nav id="nav">
    <a class="home-link" href="index.php" style="color:var(--slate);text-decoration:none;font-size:12px;padding:8px 12px;display:block;">&larr; Back to main site</a>

    <div class="nav-divider">Overview</div>
    <button class="nav-btn active" data-tab="dashboard" onclick="switchTab('dashboard')">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
      Dashboard
    </button>

    <div class="nav-divider">Manage People &amp; Classes</div>
    <button class="nav-btn" data-tab="sections" onclick="switchTab('sections')">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="4" rx="1"/><rect x="3" y="10" width="18" height="4" rx="1"/><rect x="3" y="16" width="18" height="4" rx="1"/></svg>
      Class Management
    </button>
    <button class="nav-btn" data-tab="students" onclick="switchTab('students')">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12v5c0 1.5 3 3 6 3s6-1.5 6-3v-5"/></svg>
      Students &amp; Admission
    </button>
    <button class="nav-btn" data-tab="parents" onclick="switchTab('parents')">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      Parents &amp; Guardians
    </button>
    <button class="nav-btn" data-tab="faculty" onclick="switchTab('faculty')">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
      Faculty Directory
    </button>
    <button class="nav-btn" data-tab="applications" onclick="switchTab('applications')">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
      Faculty Applications
      <?php
      $pendingAppCount = count(array_filter($dbLeaveRequests ?? [], fn($lr) => $lr['status'] === 'Pending'));
      if ($pendingAppCount > 0):
      ?>
      <span style="background:#f9a825;color:#09111f;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:700;margin-left:6px;"><?= $pendingAppCount ?></span>
      <?php endif; ?>
    </button>

    <div class="nav-divider">Academics &amp; Schedules</div>
    <button class="nav-btn" data-tab="test_schedule" onclick="switchTab('test_schedule')">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M16 13H8"/><path d="M16 17H8"/><path d="M10 9H8"/></svg>
      Test Schedule
    </button>
    <button class="nav-btn" data-tab="exam_datesheet" onclick="switchTab('exam_datesheet')">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
      Exam Date Sheets
    </button>
    <button class="nav-btn" data-tab="timetable" onclick="switchTab('timetable')">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M3 9h18M8 2v4M16 2v4"/></svg>
      Class Timetable
    </button>
    <button class="nav-btn" data-tab="scheme_of_studies" onclick="switchTab('scheme_of_studies')">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/><path d="M8 7h8"/><path d="M8 11h8"/></svg>
      Scheme of Studies
    </button>
    <button class="nav-btn" data-tab="activities" onclick="switchTab('activities')">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/><circle cx="12" cy="15" r="2"/></svg>
      Events
    </button>

    <div class="nav-divider">System &amp; Settings</div>
    <button class="nav-btn" data-tab="admin_mgmt" onclick="switchTab('admin_mgmt')">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
      Admin Management
    </button>
    <button class="nav-btn" data-tab="settings" onclick="switchTab('settings')">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
      Settings &amp; Security
    </button>
    <a class="nav-btn" href="admin.php?action=logout" style="text-decoration:none;color:#ff9b9b;">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      Log Out
    </a>
  </nav>

  <div class="sidebar-footer" onclick="openAdminProfileModal()" style="cursor:pointer;" title="View Admin Profile">
    <div class="avatar"><?= htmlspecialchars($adminInitials) ?></div>
    <div class="who">
      <div class="name"><?= htmlspecialchars($adminName) ?></div>
      <div class="role">Administrator</div>
    </div>
  </div>
</aside>

<!-- ===================== MAIN CONTENT ===================== -->
<main class="content">
  <header class="topbar">
    <div class="topbar-left">
      <button class="hamburger" id="hamburger"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg></button>
      <div>
        <div class="page-title" id="pageTitle">Dashboard</div>
        <div class="page-sub" id="pageSub">College Administration System</div>
      </div>
    </div>
    <div class="term-chip">SESSION 2026–27</div>
  </header>

  <?php if ($flash): ?>
  <div style="padding:16px 30px 0;">
    <div class="flash-bar <?= $flash['type'] ?>">
      <span><?= htmlspecialchars($flash['msg']) ?></span>
    </div>
  </div>
  <?php endif; ?>

  <!-- 1. DASHBOARD -->
  <section class="tab active" id="dashboard">
    <div class="grid">
      <div class="card stat-card clickable" onclick="switchTab('students')">
        <div class="stat-label">Total Students</div>
        <div class="stat-value"><?= count($studentsJS) ?></div>
        <div class="stat-foot">Enrolled in college &rarr;</div>
      </div>
      <div class="card stat-card clickable" onclick="switchTab('parents')">
        <div class="stat-label">Parent Accounts</div>
        <div class="stat-value"><?= count($parentsJS) ?></div>
        <div class="stat-foot">Registered guardians &rarr;</div>
      </div>
      <div class="card stat-card clickable" onclick="switchTab('faculty')">
        <div class="stat-label">Faculty Members</div>
        <div class="stat-value"><?= count($facultyJS) ?></div>
        <div class="stat-foot">Teaching staff &rarr;</div>
      </div>
      <div class="card stat-card clickable" onclick="switchTab('timetable')">
        <div class="stat-label">Timetable Entries</div>
        <div class="stat-value"><?= count($timetableJS) ?></div>
        <div class="stat-foot">Scheduled classes &rarr;</div>
      </div>
    </div>

    <div class="section-heading">Class Sections &amp; Class Incharge</div>
    <div class="card table-card">
      <?php if ($dbSections): ?>
      <table>
        <thead><tr><th>Section Name</th><th>Class Year</th><th>Group / Program</th><th>Class Incharge</th><th>Capacity</th></tr></thead>
        <tbody>
          <?php foreach ($dbSections as $sec): ?>
          <tr>
            <td><strong><?= htmlspecialchars($sec['name']) ?></strong></td>
            <td><span class="pill gold">Class <?= htmlspecialchars($sec['class_year']) ?></span></td>
            <td><?= htmlspecialchars($sec['group_name'] ?? 'General') ?></td>
            <td>Prof. <?= htmlspecialchars($sec['teacher_name'] ?? 'Unassigned') ?></td>
            <td class="mono"><?= htmlspecialchars($sec['capacity']) ?> Students</td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
      <div style="text-align:center;color:var(--slate);padding:24px;">No class sections added yet.</div>
      <?php endif; ?>
    </div>
  </section>

  <!-- 2. SECTIONS MANAGEMENT -->
  <section class="tab" id="sections">
    <div class="section-heading">
      Class Sections &amp; Course Teacher Assignments
      <div style="display:flex;gap:10px;">
        <button class="btn-add" onclick="openImportModal('sections')" style="background:rgba(255,255,255,0.08);color:#fff;border:1px solid var(--line);">📥 Import Excel</button>
        <button class="btn-add" onclick="openSectionForm()">+ Add New Class Section</button>
      </div>
    </div>
    <div class="card table-card">
      <?php if ($dbSections): ?>
      <table>
        <thead><tr><th>Section Name</th><th>Year &amp; Group</th><th>Class Incharge</th><th>Capacity</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($dbSections as $sec): ?>
          <tr>
            <td><strong><?= htmlspecialchars($sec['name']) ?></strong></td>
            <td>Class <?= htmlspecialchars($sec['class_year']) ?> (<?= htmlspecialchars($sec['group_name'] ?? '') ?>)</td>
            <td>Prof. <?= htmlspecialchars($sec['teacher_name'] ?? 'Unassigned') ?></td>
            <td class="mono"><?= htmlspecialchars($sec['capacity']) ?></td>
            <td class="actions-cell">
              <button class="btn-mini" onclick="openSectionCoursesForm(<?= $sec['id'] ?>)">Manage Courses</button>
              <button class="btn-mini" onclick="openSectionForm(<?= $sec['id'] ?>)">Edit</button>
              <button class="btn-mini danger" onclick="deleteSection(<?= $sec['id'] ?>)">Delete</button>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
      <div style="text-align:center;color:var(--slate);padding:24px;">No sections created yet.</div>
      <?php endif; ?>
    </div>
  </section>

  <!-- 3. STUDENTS & ADMISSION -->
  <section class="tab" id="students">
    <div class="section-heading">
      Student Roster &amp; Admission Management
      <div style="display:flex;gap:10px;">
        <button class="btn-add" onclick="openImportModal('students')" style="background:rgba(255,255,255,0.08);color:#fff;border:1px solid var(--line);">📥 Import Excel</button>
        <button class="btn-add" onclick="openStudentForm()">+ Admit New Student</button>
      </div>
    </div>
    <div class="card table-card">
      <?php if ($dbStudents): ?>
      <table>
        <thead><tr><th>Student Name</th><th>Roll Number</th><th>Class Section</th><th>Parent CNIC</th><th>Parent Name</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($dbStudents as $st): ?>
          <tr>
            <td><strong><?= htmlspecialchars($st['name']) ?></strong><br><span style="color:var(--slate);font-size:12px;"><?= htmlspecialchars($st['email']??'') ?></span></td>
            <td class="mono"><?= htmlspecialchars($st['roll_no']) ?></td>
            <td><span class="pill sect"><?= htmlspecialchars($st['section_name'] ?? 'Unassigned') ?></span></td>
            <td class="mono"><?= htmlspecialchars($st['parent_cnic'] ?? '—') ?></td>
            <td><?= htmlspecialchars($st['parent_name'] ?? '—') ?></td>
            <td><span class="pill <?= $st['status']==='Active'?'good':'warn' ?>"><?= htmlspecialchars($st['status']) ?></span></td>
            <td class="actions-cell">
              <button class="btn-mini" onclick="openStudentForm(<?= $st['id'] ?>)">Edit</button>
              <button class="btn-mini danger" onclick="deleteStudent(<?= $st['id'] ?>)">Delete</button>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
      <div style="text-align:center;color:var(--slate);padding:32px;">No students enrolled yet. Click "+ Admit New Student" to admit a student.</div>
      <?php endif; ?>
    </div>
  </section>

  <!-- 4. PARENTS & GUARDIANS -->
  <section class="tab" id="parents">
    <div class="section-heading">
      Registered Parent Accounts &amp; Linked Children
      <button class="btn-add" onclick="openImportModal('parents')" style="background:rgba(255,255,255,0.08);color:#fff;border:1px solid var(--line);">📥 Import Excel</button>
    </div>
    <div class="card table-card">
      <?php if ($dbParents): ?>
      <table>
        <thead><tr><th>Parent Name</th><th>CNIC (Unique ID)</th><th>Phone</th><th>Email</th><th>Address &amp; Occupation</th><th>Linked Children</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($dbParents as $p): ?>
          <tr>
            <td><strong><?= htmlspecialchars($p['name']) ?></strong></td>
            <td class="mono" style="color:var(--gold-soft);font-weight:600;"><?= htmlspecialchars($p['cnic'] ?? '—') ?></td>
            <td class="mono"><?= htmlspecialchars($p['phone'] ?? '—') ?></td>
            <td><?= htmlspecialchars($p['email'] ?? '—') ?></td>
            <td>
              <div style="font-size:12.5px;color:#fff;"><?= htmlspecialchars($p['occupation'] ?? '—') ?></div>
              <div style="font-size:11px;color:var(--slate);"><?= htmlspecialchars($p['address'] ?? '—') ?></div>
            </td>
            <td>
              <span class="pill gold"><?= $p['child_count'] ?> <?= $p['child_count']==1?'Child':'Children' ?></span>
              <div style="font-size:11.5px;color:var(--slate);margin-top:3px;"><?= htmlspecialchars($p['children_str'] ?? '') ?></div>
            </td>
            <td class="actions-cell">
              <button class="btn-mini" onclick="openParentForm(<?= $p['id'] ?>)">Edit</button>
              <button class="btn-mini danger" onclick="deleteParent(<?= $p['id'] ?>)">Delete</button>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
      <div style="text-align:center;color:var(--slate);padding:32px;">No parent accounts registered yet. Parent accounts are created automatically during Student Admission.</div>
      <?php endif; ?>
    </div>
  </section>

  <!-- 5. FACULTY DIRECTORY -->
  <section class="tab" id="faculty">
    <div class="section-heading">
      Faculty Directory
      <div style="display:flex;gap:10px;">
        <button class="btn-add" onclick="openImportModal('faculty')" style="background:rgba(255,255,255,0.08);color:#fff;border:1px solid var(--line);">📥 Import Excel</button>
        <button class="btn-add" onclick="openFacultyForm()">+ Add Faculty Member</button>
      </div>
    </div>
    <div class="card table-card">
      <?php if ($dbFaculty): ?>
      <table>
        <thead><tr><th>ID</th><th>Faculty Member</th><th>Qualification</th><th>Email</th><th>Phone</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($dbFaculty as $f): ?>
          <tr>
            <td class="mono" style="color:var(--gold-soft);font-size:12px;">F-<?= sprintf('%03d', $f['id']) ?></td>
            <td><strong><?= htmlspecialchars($f['name']) ?></strong></td>
            <td><?= htmlspecialchars($f['qualification'] ?? 'Faculty Member') ?></td>
            <td><?= htmlspecialchars($f['email']) ?></td>
            <td class="mono"><?= htmlspecialchars($f['phone'] ?? '—') ?></td>
            <td style="white-space:nowrap;">
              <button class="btn-action edit" onclick="openFacultyForm(<?= $f['id'] ?>)" title="Edit Faculty"
                style="background:rgba(201,162,75,0.18);border:1px solid rgba(201,162,75,0.4);color:var(--gold);padding:5px 12px;border-radius:6px;cursor:pointer;font-size:12.5px;font-weight:600;margin-right:6px;">
                ✏ Edit
              </button>
              <button class="btn-action del" onclick="deleteFaculty(<?= $f['id'] ?>)" title="Delete Faculty"
                style="background:rgba(235,87,87,0.18);border:1px solid rgba(235,87,87,0.4);color:#ff9b9b;padding:5px 12px;border-radius:6px;cursor:pointer;font-size:12.5px;font-weight:600;">
                🗑 Delete
              </button>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
      <div style="text-align:center;color:var(--slate);padding:32px;">No faculty members added yet. Click <strong>+ Add Faculty Member</strong> to add the first faculty.</div>
      <?php endif; ?>
    </div>
  </section>

  <!-- 5B. FACULTY APPLICATIONS / LEAVE REQUESTS -->
  <section class="tab" id="applications">
    <div class="section-heading">
      Faculty Applications &amp; Leave Requests
      <span class="count"><?= count($dbLeaveRequests) ?> total</span>
    </div>

    <div class="card table-card">
      <?php if ($dbLeaveRequests): ?>
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Faculty Member</th>
            <th>Application Type</th>
            <th>Dates / Duration</th>
            <th>Reason / Details</th>
            <th>Date Submitted</th>
            <th>Status</th>
            <th>Admin Note</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($dbLeaveRequests as $lr):
            $days = (strtotime($lr['to_date']) - strtotime($lr['from_date'])) / 86400 + 1;
            $statusClass = $lr['status'] === 'Approved' ? 'good' : ($lr['status'] === 'Rejected' ? 'warn' : 'pending');
          ?>
          <tr>
            <td class="mono" style="color:var(--gold-soft);font-size:12px;">APP-<?= sprintf('%03d', $lr['id']) ?></td>
            <td>
              <strong><?= htmlspecialchars($lr['faculty_name'] ?? 'Faculty #'.$lr['faculty_id']) ?></strong>
              <div style="font-size:11px;color:var(--slate);">F-<?= sprintf('%03d', $lr['faculty_id']) ?> · <?= htmlspecialchars($lr['faculty_email'] ?? '') ?></div>
            </td>
            <td><span class="pill <?= strtolower($lr['leave_type']) ?>"><?= htmlspecialchars($lr['leave_type']) ?> Leave</span></td>
            <td class="mono" style="font-size:12.5px;">
              <?= date('M j, Y', strtotime($lr['from_date'])) ?> &rarr; <?= date('M j, Y', strtotime($lr['to_date'])) ?>
              <div style="font-size:11px;color:var(--gold-soft);"><?= (int)$days ?> day<?= $days != 1 ? 's' : '' ?></div>
            </td>
            <td style="font-size:13px;max-width:220px;white-space:normal;"><?= htmlspecialchars($lr['reason'] ?? '—') ?></td>
            <td class="mono" style="font-size:12px;"><?= date('M j, Y g:i A', strtotime($lr['applied_at'])) ?></td>
            <td><span class="pill <?= $statusClass ?>"><?= htmlspecialchars($lr['status']) ?></span></td>
            <td style="font-size:12px;color:var(--slate);max-width:140px;white-space:normal;"><?= htmlspecialchars($lr['admin_note'] ?? '—') ?></td>
            <td style="white-space:nowrap;">
              <?php if ($lr['status'] === 'Pending'): ?>
              <form method="post" action="admin.php" style="display:inline-block;margin-right:4px;">
                <input type="hidden" name="action" value="approve_application">
                <input type="hidden" name="application_id" value="<?= $lr['id'] ?>">
                <button type="submit" class="btn-action edit" style="background:rgba(72,199,142,0.18);border:1px solid rgba(72,199,142,0.4);color:#48c78e;padding:4px 10px;border-radius:6px;cursor:pointer;font-size:12px;font-weight:600;">
                  ✓ Approve
                </button>
              </form>
              <button type="button" class="btn-action del" onclick="openRejectModal(<?= $lr['id'] ?>, '<?= htmlspecialchars(addslashes($lr['faculty_name'] ?? 'Faculty')) ?>')"
                style="background:rgba(235,87,87,0.18);border:1px solid rgba(235,87,87,0.4);color:#ff9b9b;padding:4px 10px;border-radius:6px;cursor:pointer;font-size:12px;font-weight:600;">
                ✗ Reject
              </button>
              <?php else: ?>
              <span style="font-size:12px;color:var(--slate);">&#10003; Processed</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
      <div style="text-align:center;color:var(--slate);padding:32px;">No applications or leave requests submitted by faculty members yet.</div>
      <?php endif; ?>
    </div>
  </section>

  <!-- 6. TEST SCHEDULE MANAGEMENT -->
  <section class="tab" id="test_schedule">
    <div class="section-heading">
      <div>
        <h2>Test Schedule Management</h2>
        <p style="font-size:12.5px;color:var(--slate);margin-top:2px;">Select any Class Section below and click "View Test Schedule" to inspect or manage class tests &amp; quizzes.</p>
      </div>
      <div style="display:flex;gap:10px;">
        <button class="btn-add" onclick="exportScheduleToExcel('test_schedule', 0)" style="background:rgba(201,162,75,0.18);color:var(--gold);border:1px solid rgba(201,162,75,0.4);">📊 Export Excel</button>
        <button class="btn-add" onclick="openImportModal('test_schedule')" style="background:rgba(255,255,255,0.08);color:#fff;border:1px solid var(--line);">📥 Import Excel</button>
        <button class="btn-add" onclick="openTestScheduleForm()">+ Schedule New Test</button>
        <button class="btn-add" onclick="clearScheduleData('clear_test_schedule', 0, 'Test Schedule')" style="background:rgba(235,87,87,0.18);color:#ff9b9b;border:1px solid rgba(235,87,87,0.4);">🗑️ Clear All Tests</button>
      </div>
    </div>

    <div class="card table-card">
      <?php if ($dbSections): ?>
      <table>
        <thead>
          <tr>
            <th>Class / Section Name</th>
            <th>Year &amp; Group</th>
            <th>Class Incharge</th>
            <th>Capacity</th>
            <th>Scheduled Tests</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($dbSections as $sec):
            $testCount = count(array_filter($dbTestSchedules ?? [], fn($ts) => $ts['section_id'] == $sec['id']));
          ?>
          <tr>
            <td><strong>Class <?= htmlspecialchars($sec['class_year']) ?> — <?= htmlspecialchars($sec['name']) ?></strong></td>
            <td><span class="pill gold"><?= htmlspecialchars($sec['group_name'] ?? 'General') ?></span></td>
            <td>Prof. <?= htmlspecialchars($sec['teacher_name'] ?? 'Unassigned') ?></td>
            <td class="mono"><?= htmlspecialchars($sec['capacity']) ?> Students</td>
            <td>
              <span class="pill <?= $testCount > 0 ? 'good' : 'sect' ?>"><?= $testCount ?> Test<?= $testCount == 1 ? '' : 's' ?> Scheduled</span>
            </td>
            <td class="actions-cell">
              <button class="btn-mini" onclick="viewClassTestSchedule(<?= $sec['id'] ?>)" style="background:var(--gold);color:var(--navy-deep);font-weight:700;">🗓️ View Test Schedule</button>
              <button class="btn-mini" onclick="openSectionTestScheduleGridForm(<?= $sec['id'] ?>)">✏️ Edit Schedule Grid</button>
              <button class="btn-mini" onclick="openImportModal('test_schedule', <?= $sec['id'] ?>)">📥 Import</button>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
      <div style="text-align:center;color:var(--slate);padding:32px;">No class sections available. Please create a Class Section first in Class Management.</div>
      <?php endif; ?>
    </div>
  </section>

  <!-- 6B. EXAM DATE SHEET MANAGEMENT -->
  <section class="tab" id="exam_datesheet">
    <div class="section-heading">
      <div>
        <h2>Exam Management &amp; Date Sheets</h2>
        <p style="font-size:12.5px;color:var(--slate);margin-top:2px;">Manage official term, midterm, and board exam date sheets per class section.</p>
      </div>
      <div style="display:flex;gap:10px;">
        <button class="btn-add" onclick="exportScheduleToExcel('exam_datesheet', 0)" style="background:rgba(201,162,75,0.18);color:var(--gold);border:1px solid rgba(201,162,75,0.4);">📊 Export Excel</button>
        <button class="btn-add" onclick="openImportModal('exam_datesheet')" style="background:rgba(255,255,255,0.08);color:#fff;border:1px solid var(--line);">📥 Import Excel</button>
        <button class="btn-add" onclick="openSectionExamGridForm(sections[0]?.id || 1)">+ Setup Exam Date Sheet</button>
        <button class="btn-add" onclick="clearScheduleData('clear_exam_datesheet', 0, 'Exam Date Sheets')" style="background:rgba(235,87,87,0.18);color:#ff9b9b;border:1px solid rgba(235,87,87,0.4);">🗑️ Clear All Exams</button>
      </div>
    </div>

    <div class="card table-card">
      <?php if ($dbSections): ?>
      <table>
        <thead>
          <tr>
            <th>Class / Section Name</th>
            <th>Year &amp; Group</th>
            <th>Class Incharge</th>
            <th>Capacity</th>
            <th>Scheduled Exam Papers</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($dbSections as $sec):
            $examCount = count(array_filter($dbExamDateSheet ?? [], fn($ex) => $ex['section_id'] == $sec['id']));
          ?>
          <tr>
            <td><strong>Class <?= htmlspecialchars($sec['class_year']) ?> — <?= htmlspecialchars($sec['name']) ?></strong></td>
            <td><span class="pill gold"><?= htmlspecialchars($sec['group_name'] ?? 'General') ?></span></td>
            <td>Prof. <?= htmlspecialchars($sec['teacher_name'] ?? 'Unassigned') ?></td>
            <td class="mono"><?= htmlspecialchars($sec['capacity']) ?> Students</td>
            <td>
              <span class="pill <?= $examCount > 0 ? 'good' : 'sect' ?>"><?= $examCount ?> Exam Paper<?= $examCount == 1 ? '' : 's' ?> Scheduled</span>
            </td>
            <td class="actions-cell">
              <button class="btn-mini" onclick="viewClassExamDateSheet(<?= $sec['id'] ?>)" style="background:var(--gold);color:var(--navy-deep);font-weight:700;">📝 View Date Sheet</button>
              <button class="btn-mini" onclick="openSectionExamGridForm(<?= $sec['id'] ?>)">✏️ Setup / Edit Date Sheet</button>
              <button class="btn-mini" onclick="openImportModal('exam_datesheet', <?= $sec['id'] ?>)">📥 Import</button>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
      <div style="text-align:center;color:var(--slate);padding:32px;">No class sections available. Please create a Class Section first in Class Management.</div>
      <?php endif; ?>
    </div>
  </section>

  <!-- 7. CLASS TIMETABLE -->
  <section class="tab" id="timetable">
    <div class="section-heading">
      <div>
        <h2>Class Timetable &amp; Schedule Management</h2>
        <p style="font-size:12.5px;color:var(--slate);margin-top:2px;">Select any Class Section below and click "View Timetable" to inspect or manage its schedule.</p>
      </div>
      <div style="display:flex;gap:10px;">
        <button class="btn-add" onclick="exportScheduleToExcel('timetable', 0)" style="background:rgba(201,162,75,0.18);color:var(--gold);border:1px solid rgba(201,162,75,0.4);">📊 Export Excel</button>
        <button class="btn-add" onclick="openImportModal('timetable')" style="background:rgba(255,255,255,0.08);color:#fff;border:1px solid var(--line);">📥 Import Excel</button>
        <button class="btn-add" onclick="openTimetableForm()">+ Setup Class Timetable Grid</button>
        <button class="btn-add" onclick="clearScheduleData('clear_timetable', 0, 'Class Timetables')" style="background:rgba(235,87,87,0.18);color:#ff9b9b;border:1px solid rgba(235,87,87,0.4);">🗑️ Clear All Timetables</button>
      </div>
    </div>

    <div class="card table-card">
      <?php if ($dbSections): ?>
      <table>
        <thead>
          <tr>
            <th>Class / Section Name</th>
            <th>Year &amp; Group</th>
            <th>Class Incharge</th>
            <th>Capacity</th>
            <th>Scheduled Slots</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($dbSections as $sec):
            $slotCount = count(array_filter($dbTimetable ?? [], fn($tt) => $tt['section_id'] == $sec['id']));
          ?>
          <tr>
            <td><strong>Class <?= htmlspecialchars($sec['class_year']) ?> — <?= htmlspecialchars($sec['name']) ?></strong></td>
            <td><span class="pill gold"><?= htmlspecialchars($sec['group_name'] ?? 'General') ?></span></td>
            <td>Prof. <?= htmlspecialchars($sec['teacher_name'] ?? 'Unassigned') ?></td>
            <td class="mono"><?= htmlspecialchars($sec['capacity']) ?> Students</td>
            <td>
              <span class="pill <?= $slotCount > 0 ? 'good' : 'sect' ?>"><?= $slotCount ?> Slot<?= $slotCount == 1 ? '' : 's' ?> Scheduled</span>
            </td>
            <td class="actions-cell">
              <button class="btn-mini" onclick="viewClassTimetable(<?= $sec['id'] ?>)" style="background:var(--gold);color:var(--navy-deep);font-weight:700;">🗓️ View Timetable</button>
              <button class="btn-mini" onclick="openTimetableForm(<?= $sec['id'] ?>)">✏️ Setup / Edit</button>
              <button class="btn-mini" onclick="openImportModal('timetable', <?= $sec['id'] ?>)">📥 Import</button>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
      <div style="text-align:center;color:var(--slate);padding:32px;">No class sections available. Please create a Class Section first in Class Management.</div>
      <?php endif; ?>
    </div>
  </section>

  <!-- 8. SCHEME OF STUDIES MANAGEMENT -->
  <section class="tab" id="scheme_of_studies">
    <div class="section-heading">
      <div>
        <h2>Scheme of Studies Management (Course Syllabus Matrix)</h2>
        <p style="font-size:12.5px;color:var(--slate);margin-top:2px;">Select any Class Section below and click "View Scheme of Studies" to inspect or edit daily subject topic coverage.</p>
      </div>
      <div style="display:flex;gap:10px;">
        <button class="btn-add" onclick="exportScheduleToExcel('scheme_of_studies', 0)" style="background:rgba(201,162,75,0.18);color:var(--gold);border:1px solid rgba(201,162,75,0.4);">📊 Export Excel</button>
        <button class="btn-add" onclick="openImportModal('scheme_of_studies')" style="background:rgba(255,255,255,0.08);color:#fff;border:1px solid var(--line);">📥 Import Excel</button>
        <button class="btn-add" onclick="openSectionSchemeGridForm(sections[0]?.id || 1)">+ Setup Scheme Grid</button>
        <button class="btn-add" onclick="clearScheduleData('clear_scheme_of_studies', 0, 'Scheme of Studies')" style="background:rgba(235,87,87,0.18);color:#ff9b9b;border:1px solid rgba(235,87,87,0.4);">🗑️ Clear All Schemes</button>
      </div>
    </div>

    <div class="card table-card">
      <?php if ($dbSections): ?>
      <table>
        <thead>
          <tr>
            <th>Class / Section Name</th>
            <th>Year &amp; Group</th>
            <th>Class Incharge</th>
            <th>Capacity</th>
            <th>Course Topics Scheduled</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($dbSections as $sec):
            $topicCount = count(array_filter($dbSchemeOfStudies ?? [], fn($sos) => $sos['section_id'] == $sec['id']));
          ?>
          <tr>
            <td><strong>Class <?= htmlspecialchars($sec['class_year']) ?> — <?= htmlspecialchars($sec['name']) ?></strong></td>
            <td><span class="pill gold"><?= htmlspecialchars($sec['group_name'] ?? 'General') ?></span></td>
            <td>Prof. <?= htmlspecialchars($sec['teacher_name'] ?? 'Unassigned') ?></td>
            <td class="mono"><?= htmlspecialchars($sec['capacity']) ?> Students</td>
            <td>
              <span class="pill <?= $topicCount > 0 ? 'good' : 'sect' ?>"><?= $topicCount ?> Topic<?= $topicCount == 1 ? '' : 's' ?> Mapped</span>
            </td>
            <td class="actions-cell">
              <button class="btn-mini" onclick="viewClassSchemeOfStudies(<?= $sec['id'] ?>)" style="background:var(--gold);color:var(--navy-deep);font-weight:700;">🗓️ View Scheme</button>
              <button class="btn-mini" onclick="openSectionSchemeGridForm(<?= $sec['id'] ?>)">✏️ Setup / Edit Grid</button>
              <button class="btn-mini" onclick="openImportModal('scheme_of_studies', <?= $sec['id'] ?>)">📥 Import</button>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
      <div style="text-align:center;color:var(--slate);padding:32px;">No class sections available. Please create a Class Section first in Class Management.</div>
      <?php endif; ?>
    </div>
  </section>

  <!-- 9. COLLEGE EVENTS -->
  <section class="tab" id="activities">
    <div class="section-heading">
      <div>
        <h2>College Events &amp; Activities</h2>
        <p style="font-size:12.5px;color:var(--slate);margin-top:2px;">Manage academic, athletic, and cultural college events and seminars.</p>
      </div>
      <div style="display:flex;gap:10px;">
        <button class="btn-add" onclick="exportScheduleToExcel('activities', 0)" style="background:rgba(201,162,75,0.18);color:var(--gold);border:1px solid rgba(201,162,75,0.4);">📊 Export Excel</button>
        <button class="btn-add" onclick="openImportModal('activities')" style="background:rgba(255,255,255,0.08);color:#fff;border:1px solid var(--line);">📥 Import Excel</button>
        <button class="btn-add" onclick="openActivityForm()">+ Schedule New Event</button>
        <button class="btn-add" onclick="clearScheduleData('clear_events', 0, 'College Events')" style="background:rgba(235,87,87,0.18);color:#ff9b9b;border:1px solid rgba(235,87,87,0.4);">🗑️ Clear All Events</button>
      </div>
    </div>
    <div class="card table-card">
      <?php if ($dbActivities): ?>
      <table>
        <thead><tr><th>Date &amp; Time</th><th>Event Name</th><th>Category</th><th>Venue</th><th>Faculty Supervisor</th><th>Target Class</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($dbActivities as $act): ?>
          <tr>
            <td class="mono">
              <strong><?= htmlspecialchars($act['activity_date']) ?></strong><br>
              <span style="font-size:11px;color:var(--slate);"><?= date('h:i A', strtotime($act['start_time'])) ?> – <?= date('h:i A', strtotime($act['end_time'])) ?></span>
            </td>
            <td>
              <strong><?= htmlspecialchars($act['title']) ?></strong>
              <div style="font-size:12px;color:var(--slate);margin-top:2px;"><?= htmlspecialchars($act['description'] ?? '') ?></div>
            </td>
            <td><span class="pill gold"><?= htmlspecialchars($act['category']) ?></span></td>
            <td><?= htmlspecialchars($act['venue']) ?></td>
            <td>Prof. <?= htmlspecialchars($act['supervisor_name'] ?? 'Unassigned') ?></td>
            <td><span class="pill sect"><?= htmlspecialchars($act['target_section_name'] ?? 'All Sections') ?></span></td>
            <td><span class="pill <?= $act['status']==='Scheduled'?'good':'warn' ?>"><?= htmlspecialchars($act['status']) ?></span></td>
            <td class="actions-cell">
              <button class="btn-mini" onclick="openActivityForm(<?= $act['id'] ?>)">Edit</button>
              <button class="btn-mini danger" onclick="deleteActivity(<?= $act['id'] ?>)">Delete</button>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
      <div style="text-align:center;color:var(--slate);padding:32px;">No activities scheduled yet. Click "+ Schedule Activity" to add one.</div>
      <?php endif; ?>
    </div>
  </section>

  <!-- 8. ADMIN MANAGEMENT TAB -->
  <section class="tab" id="admin_mgmt">
    <div class="section-heading">
      <div>
        <h2>Admin Management</h2>
        <p class="sub">Promote existing Faculty members to Admin. Admins must be selected from existing Faculty.</p>
      </div>
      <button class="btn-add" onclick="openPromoteAdminModal()">+ Promote Faculty to Admin</button>
    </div>

    <div class="card table-card">
      <div style="padding:16px 20px;font-size:13px;color:var(--gold-soft);font-weight:600;border-bottom:1px solid var(--line);">
        Active College Administrators
      </div>
      <?php
      $adminsList = $pdo->query("SELECT u.id, u.full_name, u.email, u.phone, u.role, u.is_admin, f.name AS fac_name, f.qualification FROM users u LEFT JOIN faculty f ON f.user_id = u.id WHERE u.role = 'admin' OR u.is_admin = 1 ORDER BY u.full_name ASC")->fetchAll();
      ?>
      <table>
        <thead>
          <tr>
            <th>Name</th>
            <th>Email / Username</th>
            <th>Faculty Identity</th>
            <th>Role Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($adminsList): ?>
            <?php foreach ($adminsList as $adm): ?>
            <tr>
              <td><strong><?= htmlspecialchars($adm['full_name']) ?></strong></td>
              <td class="mono"><?= htmlspecialchars($adm['email']) ?></td>
              <td><?= $adm['fac_name'] ? htmlspecialchars($adm['fac_name']) . ' (' . htmlspecialchars($adm['qualification'] ?? 'Faculty') . ')' : 'Primary Administrator' ?></td>
              <td><span class="pill gold">Admin Privilege</span></td>
            </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="4" style="text-align:center;color:var(--slate);padding:24px;">No administrator accounts found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <!-- 9. SETTINGS TAB -->
  <section class="tab" id="settings">
    <div class="section-heading">
      <div>
        <h2>Account Settings — Change Password</h2>
        <p class="sub">Update your Admin login password. The new password will take effect immediately.</p>
      </div>
    </div>

    <div class="card" style="max-width:540px;">
      <form class="panel" method="post" action="admin.php">
        <input type="hidden" name="action" value="change_admin_password">
        <div class="field" style="margin-bottom:16px;">
          <label style="font-size:12px;font-weight:700;color:var(--gold-soft);text-transform:uppercase;">Current Password</label>
          <input type="password" name="current_password" required placeholder="Enter current admin password" style="width:100%;padding:12px;background:rgba(0,0,0,0.3);border:1px solid var(--line);border-radius:8px;color:#fff;">
        </div>
        <div class="field" style="margin-bottom:16px;">
          <label style="font-size:12px;font-weight:700;color:var(--gold-soft);text-transform:uppercase;">New Password</label>
          <input type="password" name="new_password" required placeholder="Enter new password (min 6 characters)" style="width:100%;padding:12px;background:rgba(0,0,0,0.3);border:1px solid var(--line);border-radius:8px;color:#fff;">
        </div>
        <div class="field" style="margin-bottom:24px;">
          <label style="font-size:12px;font-weight:700;color:var(--gold-soft);text-transform:uppercase;">Confirm New Password</label>
          <input type="password" name="confirm_password" required placeholder="Re-enter new password" style="width:100%;padding:12px;background:rgba(0,0,0,0.3);border:1px solid var(--line);border-radius:8px;color:#fff;">
        </div>
        <button type="submit" class="submit-btn" style="width:100%;padding:12px;background:var(--gold);color:#09111f;font-weight:700;border:none;border-radius:8px;cursor:pointer;">Update Admin Password</button>
      </form>
    </div>
  </section>
</main>
</div>

<!-- ===================== MODAL OVERLAY ===================== -->
<div class="modal-overlay" id="modalOverlay">
  <div class="modal-card" id="modalCard"></div>
</div>

<script>
// DB JSON Data Arrays
const faculty = <?= json_encode($facultyJS) ?>;
const sections = <?= json_encode($sectionsJS) ?>;
const students = <?= json_encode($studentsJS) ?>;
const parents = <?= json_encode($parentsJS) ?>;
const subjects = <?= json_encode($subjectsJS) ?>;
const courseTeachers = <?= json_encode($courseTeachersJS) ?>;
const timetable = <?= json_encode($timetableJS) ?>;
const activities = <?= json_encode($activitiesJS) ?>;
const testSchedules = <?= json_encode($testSchedulesJS) ?>;
const schemeOfStudies = <?= json_encode($schemeOfStudiesJS) ?>;
const examDateSheets = <?= json_encode($examDateSheetsJS) ?>;

// Utility functions
function esc(str){ return str ? String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;') : ''; }

function openModal(html){
  document.getElementById('modalCard').innerHTML = html;
  document.getElementById('modalOverlay').classList.add('open');
}

function closeModal(){
  document.getElementById('modalOverlay').classList.remove('open');
}

// --- EXCEL EXPORT ENGINE & BULK CLEAR HANDLER ---
function exportScheduleToExcel(type, secId) {
  const sec = secId ? sections.find(s => s.id === secId) : null;
  let filename = `${type}_export.xlsx`;
  let wsData = [];

  if (type === 'exam_datesheet') {
    filename = sec ? `exam_datesheet_${sec.name.replace(/\s+/g, '_')}.xlsx` : 'exam_datesheets_all.xlsx';
    wsData.push(['Exam Title', 'Day & Date', 'Time Slot', 'Target Class', 'Subject', 'Exam Hall / Room', 'Total Marks', 'Syllabus Coverage']);
    const list = sec ? examDateSheets.filter(e => e.sectionId === secId) : examDateSheets;
    list.forEach(ex => {
      wsData.push([
        ex.examTitle,
        ex.examDate,
        `${ex.startTime} - ${ex.endTime}`,
        ex.sectionName,
        ex.subjectName,
        ex.room,
        ex.totalMarks,
        ex.syllabus
      ]);
    });
  } else if (type === 'test_schedule') {
    filename = sec ? `test_schedule_${sec.name.replace(/\s+/g, '_')}.xlsx` : 'test_schedules_all.xlsx';
    wsData.push(['Day & Date', 'Target Class', 'Subject', 'Syllabus / Test Coverage']);
    const list = sec ? testSchedules.filter(t => t.sectionId === secId) : testSchedules;
    list.forEach(ts => {
      wsData.push([
        `${ts.dayName}, ${ts.testDate}`,
        ts.sectionName,
        ts.subjectName,
        ts.syllabus
      ]);
    });
  } else if (type === 'timetable') {
    filename = sec ? `timetable_${sec.name.replace(/\s+/g, '_')}.xlsx` : 'timetable_all.xlsx';
    const slots = ['8:00–8:45', '8:45–9:30', '9:30–10:15', '10:15–11:00', '11:00–11:45', '11:45–12:30', '12:30–1:15', '1:15–2:00'];
    const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    
    wsData.push(['Time Slot / Day', ...days]);
    const secTT = sec ? timetable.filter(t => t.sectionId === secId) : timetable;
    
    slots.forEach(slot => {
      const row = [slot];
      days.forEach(day => {
        const matches = secTT.filter(t => t.day === day && t.startTime.startsWith(slot.split('–')[0].padStart(5, '0')));
        if (matches.length) {
          row.push(matches.map(m => `${m.subjectName} (${m.facultyName || 'Faculty'})`).join(' / '));
        } else {
          row.push('Break / Free Period');
        }
      });
      wsData.push(row);
    });
  } else if (type === 'scheme_of_studies') {
    filename = sec ? `scheme_of_studies_${sec.name.replace(/\s+/g, '_')}.xlsx` : 'scheme_of_studies_all.xlsx';
    const secSos = sec ? schemeOfStudies.filter(s => s.sectionId === secId) : schemeOfStudies;
    
    let subjectCols = ['Physics', 'Chemistry', 'Maths', 'Urdu', 'English', 'Pst/Isl'];
    const existingSubs = Array.from(new Set(secSos.map(s => s.subjectName)));
    existingSubs.forEach(sub => {
      if (!subjectCols.includes(sub)) subjectCols.push(sub);
    });

    wsData.push(['Day & Date', ...subjectCols]);

    const datesMap = {};
    secSos.forEach(s => {
      if (!datesMap[s.studyDate]) datesMap[s.studyDate] = {};
      datesMap[s.studyDate][s.subjectName] = s.topicTitle;
    });

    const sortedDates = Object.keys(datesMap).sort();
    sortedDates.forEach(dateStr => {
      const formattedDate = new Date(dateStr).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: '2-digit', year: 'numeric' });
      const row = [formattedDate];
      subjectCols.forEach(sub => {
        row.push(datesMap[dateStr][sub] || '-');
      });
      wsData.push(row);
    });
  } else if (type === 'activities') {
    filename = 'college_events.xlsx';
    wsData.push(['Date & Time', 'Event Name', 'Category', 'Venue', 'Supervisor', 'Target Class', 'Status']);
    activities.forEach(a => {
      wsData.push([
        `${a.date} (${a.startTime}–${a.endTime})`,
        a.title,
        a.category,
        a.venue,
        a.supervisorName,
        a.targetSectionName,
        a.status
      ]);
    });
  }

  const ws = XLSX.utils.aoa_to_sheet(wsData);
  const wb = XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(wb, ws, "Schedule Export");
  XLSX.writeFile(wb, filename);
}

function clearScheduleData(actionName, secId, label) {
  const targetLabel = secId ? `this class section's ${label}` : `ALL ${label} entries across all classes`;
  if (!confirm(`⚠️ PERMANENT DELETION WARNING!\n\nAre you sure you want to completely wipe and delete ${targetLabel}?\n\nThis action cannot be undone.`)) return;

  const form = document.createElement('form');
  form.method = 'POST';
  form.action = 'admin.php';
  form.innerHTML = `
    <input type="hidden" name="action" value="${actionName}">
    <input type="hidden" name="section_id" value="${secId || 0}">
  `;
  document.body.appendChild(form);
  form.submit();
}
function switchTab(tabId){
  if (!tabId) return;
  document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
  document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
  
  const targetBtn = document.querySelector(`.nav-btn[data-tab="${tabId}"]`);
  if (targetBtn) targetBtn.classList.add('active');
  
  const targetTab = document.getElementById(tabId);
  if (targetTab) targetTab.classList.add('active');

  const titles = {
    dashboard: 'Dashboard', sections: 'Class Management', students: 'Students & Admission',
    parents: 'Parents & Guardians', faculty: 'Faculty Directory', applications: 'Faculty Applications',
    timetable: 'Class Timetable', activities: 'Events', test_schedule: 'Test Schedule',
    scheme_of_studies: 'Scheme of Studies', admin_mgmt: 'Admin Management', settings: 'Settings & Security'
  };
  const titleEl = document.getElementById('pageTitle');
  if (titleEl && titles[tabId]) titleEl.textContent = titles[tabId];
}

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.nav-btn').forEach(btn => {
    btn.addEventListener('click', (e) => {
      const tab = btn.getAttribute('data-tab');
      if (tab) switchTab(tab);
    });
  });
});

function openPromoteAdminModal(){
  const facOpts = faculty.length ? faculty.map(f => `<option value="${f.id}">${esc(f.name)} (${esc(f.email)})</option>`).join('') : '<option value="">No faculty members available</option>';
  openModal(`
    <div class="modal-head"><h3>Promote Faculty Member to Admin</h3><button class="modal-close" onclick="closeModal()">&times;</button></div>
    <form class="panel" method="post" action="admin.php">
      <input type="hidden" name="action" value="promote_faculty_admin">
      <p style="font-size:13px;color:var(--slate);margin-bottom:16px;">Select an existing Faculty member to grant Administrator privileges. Their underlying Faculty identity and records will remain completely intact.</p>
      <div class="field" style="margin-bottom:20px;">
        <label style="font-size:12px;font-weight:700;color:var(--gold-soft);text-transform:uppercase;">Select Faculty Member</label>
        <select name="faculty_id" required style="width:100%;padding:10px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:8px;color:#fff;">${facOpts}</select>
      </div>
      <div class="modal-actions">
        <button type="submit" class="submit-btn">Promote to Admin</button>
        <button type="button" class="cancel-btn" onclick="closeModal()">Cancel</button>
      </div>
    </form>
  `);
}

// Mobile Hamburger Toggle
const hamburger = document.getElementById('hamburger');
const sidebar = document.getElementById('sidebar');
if (hamburger && sidebar) {
  hamburger.addEventListener('click', () => sidebar.classList.toggle('open'));
}

// --- 1. SECTION / CLASS MODAL ---
function openSectionForm(id){
  const editing = id != null;
  const sec = editing ? sections.find(s=>s.id===id) : {id:0, name:'', classYear:'XI', group:'Pre-Medical', teacherId:null, capacity:40};
  const teacherOpts = `<option value="">Unassigned</option>` + faculty.map(f=>`<option value="${f.id}" ${sec.teacherId===f.id?'selected':''}>Prof. ${esc(f.name)}</option>`).join('');

  openModal(`
    <div class="modal-head"><h3>${editing?'Edit':'Add'} Class Section</h3><button class="modal-close" onclick="closeModal()">&times;</button></div>
    <form class="panel" method="post" action="admin.php">
      <input type="hidden" name="action" value="save_section">
      <input type="hidden" name="section_id" value="${sec.id||0}">
      <div class="field"><label>Section Name</label><input type="text" name="name" value="${esc(sec.name)}" placeholder="e.g. XI Pre-Engineering A" required></div>
      <div class="field-row">
        <div class="field"><label>Class Year</label>
          <select name="class_year">
            <option ${sec.classYear==='XI'?'selected':''}>XI</option>
            <option ${sec.classYear==='XII'?'selected':''}>XII</option>
          </select>
        </div>
        <div class="field"><label>Academic Group</label>
          <select name="group_name">
            <option ${sec.group==='Pre-Medical'?'selected':''}>Pre-Medical</option>
            <option ${sec.group==='Pre-Engineering'?'selected':''}>Pre-Engineering</option>
            <option ${sec.group==='Computer Science'?'selected':''}>Computer Science</option>
            <option ${sec.group==='Humanities'?'selected':''}>Humanities</option>
          </select>
        </div>
      </div>
      <div class="field-row">
        <div class="field"><label>Class Incharge (Homeroom Teacher)</label><select name="teacher_id">${teacherOpts}</select></div>
        <div class="field"><label>Capacity</label><input type="number" name="capacity" value="${sec.capacity||40}" required></div>
      </div>
      <div class="modal-actions">
        <button type="submit" class="submit-btn">${editing?'Save Changes':'Create Section'}</button>
        <button type="button" class="cancel-btn" onclick="closeModal()">Cancel</button>
      </div>
    </form>
  `);
}

function deleteSection(id){
  if(!confirm('Delete this class section? Students in this section will become unassigned.')) return;
  const form = document.createElement('form');
  form.method = 'POST'; form.action = 'admin.php';
  form.innerHTML = `<input type="hidden" name="action" value="delete_section"><input type="hidden" name="section_id" value="${id}">`;
  document.body.appendChild(form); form.submit();
}

function openSectionCoursesForm(secId){
  const sec = sections.find(s=>s.id===secId);
  if(!sec) return;

  const currentAssigned = courseTeachers.filter(ct => ct.sectionId === secId).map(ct => ct.subjectId);
  const assignedSet = new Set(currentAssigned);

  const courseCheckboxes = subjects.map(sub => {
    const isChecked = assignedSet.has(sub.id) || sub.sectionsStr.includes(sec.name);
    return `
      <label style="display:flex;align-items:center;gap:12px;padding:10px 12px;background:rgba(255,255,255,0.03);border:1px solid var(--line);border-radius:8px;cursor:pointer;">
        <input type="checkbox" name="subject_ids[]" value="${sub.id}" ${isChecked?'checked':''}>
        <div>
          <strong style="color:#fff;font-size:13.5px;">${esc(sub.name)}</strong>
          <span style="color:var(--gold-soft);font-size:12px;margin-left:6px;">[${esc(sub.code)}]</span>
          <div style="font-size:11.5px;color:var(--slate);">${sub.creditHours} Credits · ${esc(sub.program)}</div>
        </div>
      </label>
    `;
  }).join('');

  openModal(`
    <div class="modal-head"><h3>Assign Courses to ${esc(sec.name)}</h3><button class="modal-close" onclick="closeModal()">&times;</button></div>
    <form class="panel" method="post" action="admin.php">
      <input type="hidden" name="action" value="assign_section_courses">
      <input type="hidden" name="section_id" value="${sec.id}">
      <p style="font-size:13px;color:var(--slate);margin-bottom:14px;">Select the courses offered to class section <strong>${esc(sec.name)}</strong>. Students enrolled in this section will only see checked courses.</p>
      <div style="display:flex;flex-direction:column;gap:8px;max-height:300px;overflow-y:auto;padding-right:4px;margin-bottom:18px;">
        ${subjects.length ? courseCheckboxes : '<div style="text-align:center;color:var(--slate);padding:20px;">No courses created yet. Please create courses first under Courses / Subjects.</div>'}
      </div>
      <div class="modal-actions">
        <button type="submit" class="submit-btn">Save Course Offerings</button>
        <button type="button" class="cancel-btn" onclick="closeModal()">Cancel</button>
      </div>
    </form>
  `);
}

// --- 2. STUDENT ADMISSION MODAL (WITH PARENT CNIC ENGINE) ---
function openStudentForm(id){
  const editing = id != null;
  const st = editing ? students.find(s=>s.id===id) : {id:0, name:'', roll:'', sectionId:null, guardianContact:'', email:'', status:'Active', parentName:'', parentCnic:'', parentPhone:'', parentEmail:'', parentAddress:'', parentOccupation:'', parentRel:'Father'};
  const secOpts = `<option value="">Unassigned</option>` + sections.map(s=>`<option value="${s.id}" ${st.sectionId===s.id?'selected':''}>${esc(s.name)}</option>`).join('');

  openModal(`
    <div class="modal-head"><h3>${editing?'Edit':'Admit New'} Student</h3><button class="modal-close" onclick="closeModal()">&times;</button></div>
    <form class="panel" method="post" action="admin.php">
      <input type="hidden" name="action" value="save_student">
      <input type="hidden" name="student_id" value="${st.id||0}">
      
      <div style="font-size:12px;font-weight:700;color:var(--gold-soft);text-transform:uppercase;margin-bottom:8px;">Student Information</div>
      <div class="field-row">
        <div class="field"><label>Full Name</label><input type="text" name="name" value="${esc(st.name)}" required></div>
        <div class="field"><label>Roll Number</label><input type="text" name="roll" value="${esc(st.roll)}" placeholder="e.g. HC-26-001" required></div>
      </div>
      <div class="field-row">
        <div class="field"><label>Class / Section</label><select name="section_id">${secOpts}</select></div>
        <div class="field"><label>Status</label>
          <select name="status">
            <option ${st.status==='Active'?'selected':''}>Active</option>
            <option ${st.status==='Inactive'?'selected':''}>Inactive</option>
          </select>
        </div>
      </div>
      <div class="field-row">
        <div class="field"><label>Student Login Email</label><input type="email" name="email" value="${esc(st.email)}" placeholder="student@horizon.edu.pk"></div>
        ${editing ? '' : `<div class="field"><label>Student Password <span style="color:var(--gold);font-size:11px;">(Initial)</span></label><input type="password" name="student_password" value="Student@123" placeholder="Initial Password" required></div>`}
      </div>

      <div style="margin:18px 0 10px;padding-top:14px;border-top:1px solid var(--line);">
        <div style="font-size:12px;font-weight:700;color:var(--gold-soft);text-transform:uppercase;">Parent / Guardian Information (CNIC Matching)</div>
        <div style="font-size:11.5px;color:var(--slate);margin-top:2px;">If parent CNIC already exists in system, student will automatically be linked to existing parent account.</div>
      </div>
      <div class="field-row">
        <div class="field">
          <label>Parent CNIC <span style="color:var(--gold);font-size:11px;">(Unique Identifier)</span></label>
          <input type="text" name="parent_cnic" value="${esc(st.parentCnic)}" placeholder="e.g. 37405-1234567-1" required>
        </div>
        <div class="field">
          <label>Parent / Guardian Name</label>
          <input type="text" name="parent_name" value="${esc(st.parentName)}" placeholder="Full Name" required>
        </div>
      </div>
      <div class="field-row">
        <div class="field">
          <label>Relationship</label>
          <select name="parent_relationship">
            <option ${st.parentRel==='Father'?'selected':''}>Father</option>
            <option ${st.parentRel==='Mother'?'selected':''}>Mother</option>
            <option ${st.parentRel==='Guardian'?'selected':''}>Guardian</option>
          </select>
        </div>
        <div class="field">
          <label>Parent Phone Number</label>
          <input type="tel" name="parent_phone" value="${esc(st.parentPhone||st.guardianContact)}" placeholder="03XX-XXXXXXX">
        </div>
      </div>
      <div class="field-row">
        <div class="field">
          <label>Parent Email</label>
          <input type="email" name="parent_email" value="${esc(st.parentEmail||st.email)}" placeholder="parent@example.com">
        </div>
        <div class="field">
          <label>Parent Occupation</label>
          <input type="text" name="parent_occupation" value="${esc(st.parentOccupation)}" placeholder="e.g. Executive Director">
        </div>
      </div>
      ${editing ? '' : `
      <div class="field-row">
        <div class="field">
          <label>Parent Account Password <span style="color:var(--gold);font-size:11px;">(If new parent created)</span></label>
          <input type="password" name="parent_password" value="Parent@123" placeholder="Parent Login Password" required>
        </div>
        <div class="field">
          <label>Parent Residential Address</label>
          <input type="text" name="parent_address" value="${esc(st.parentAddress)}" placeholder="House / Street / City">
        </div>
      </div>`}
      <div class="field">
        <label>Home Address</label>
        <input type="text" name="parent_address" value="${esc(st.parentAddress)}" placeholder="House #, Street, City">
      </div>

      <div class="modal-actions">
        <button type="submit" class="submit-btn">${editing?'Save Changes':'Admit &amp; Link Student'}</button>
        <button type="button" class="cancel-btn" onclick="closeModal()">Cancel</button>
      </div>
    </form>
  `);
}

function deleteStudent(id){
  if(!confirm('Delete this student record permanently?')) return;
  const form = document.createElement('form');
  form.method = 'POST'; form.action = 'admin.php';
  form.innerHTML = `<input type="hidden" name="action" value="delete_student"><input type="hidden" name="student_id" value="${id}">`;
  document.body.appendChild(form); form.submit();
}

// --- 3. PARENT MODAL ---
function openParentForm(id){
  const p = parents.find(x=>x.id===id);
  if(!p) return;
  openModal(`
    <div class="modal-head"><h3>Edit Parent Account</h3><button class="modal-close" onclick="closeModal()">&times;</button></div>
    <form class="panel" method="post" action="admin.php">
      <input type="hidden" name="action" value="save_parent">
      <input type="hidden" name="parent_id" value="${p.id}">
      <div class="field-row">
        <div class="field"><label>Parent Name</label><input type="text" name="name" value="${esc(p.name)}" required></div>
        <div class="field"><label>CNIC</label><input type="text" name="cnic" value="${esc(p.cnic)}" required></div>
      </div>
      <div class="field-row">
        <div class="field"><label>Phone</label><input type="tel" name="phone" value="${esc(p.phone)}"></div>
        <div class="field"><label>Email</label><input type="email" name="email" value="${esc(p.email)}"></div>
      </div>
      <div class="field-row">
        <div class="field"><label>Occupation</label><input type="text" name="occupation" value="${esc(p.occupation)}"></div>
        <div class="field"><label>Address</label><input type="text" name="address" value="${esc(p.address)}"></div>
      </div>
      <div class="modal-actions">
        <button type="submit" class="submit-btn">Save Changes</button>
        <button type="button" class="cancel-btn" onclick="closeModal()">Cancel</button>
      </div>
    </form>
  `);
}

function deleteParent(id){
  if(!confirm('Delete this parent account? Linked students will be unlinked.')) return;
  const form = document.createElement('form');
  form.method = 'POST'; form.action = 'admin.php';
  form.innerHTML = `<input type="hidden" name="action" value="delete_parent"><input type="hidden" name="parent_id" value="${id}">`;
  document.body.appendChild(form); form.submit();
}

// --- 4. COURSE / SUBJECT MODALS & FILTERS ---
function openCourseForm(id){
  const editing = id != null;
  const c = editing ? subjects.find(x=>x.id===id) : {id:0, name:'', code:'', description:'', creditHours:3, program:'BS Computer Science', semester:'1st Year', courseType:'Core', status:'Active'};
  if (!c) return;

  openModal(`
    <div class="modal-head"><h3>${editing?'Edit':'Add New'} Course / Subject</h3><button class="modal-close" onclick="closeModal()">&times;</button></div>
    <form class="panel" method="post" action="admin.php">
      <input type="hidden" name="action" value="save_course">
      <input type="hidden" name="course_id" value="${c.id||0}">
      <div class="field-row">
        <div class="field"><label>Course / Subject Name</label><input type="text" name="name" value="${esc(c.name)}" placeholder="e.g. Database Systems" required></div>
        <div class="field"><label>Course Code <span style="color:var(--gold);">(Unique)</span></label><input type="text" name="code" value="${esc(c.code)}" placeholder="e.g. CS-301" required></div>
      </div>
      <div class="field"><label>Description</label><textarea name="description" rows="2" placeholder="Brief summary of course scope and objectives...">${esc(c.description)}</textarea></div>
      <div class="field-row">
        <div class="field">
          <label>Credit Hours</label>
          <select name="credit_hours">
            <option value="1" ${c.creditHours===1?'selected':''}>1 Credit Hour</option>
            <option value="2" ${c.creditHours===2?'selected':''}>2 Credit Hours</option>
            <option value="3" ${c.creditHours===3||!editing?'selected':''}>3 Credit Hours</option>
            <option value="4" ${c.creditHours===4?'selected':''}>4 Credit Hours</option>
          </select>
        </div>
        <div class="field">
          <label>Program / Stream</label>
          <select name="program">
            <option ${c.program==='BS Computer Science'?'selected':''}>BS Computer Science</option>
            <option ${c.program==='Pre-Medical'?'selected':''}>Pre-Medical</option>
            <option ${c.program==='Pre-Engineering'?'selected':''}>Pre-Engineering</option>
            <option ${c.program==='Humanities'?'selected':''}>Humanities</option>
            <option ${c.program==='General'?'selected':''}>General</option>
          </select>
        </div>
      </div>
      <div class="field-row">
        <div class="field">
          <label>Semester / Year Level</label>
          <select name="semester">
            <option ${c.semester==='1st Year'?'selected':''}>1st Year</option>
            <option ${c.semester==='2nd Year'?'selected':''}>2nd Year</option>
            <option ${c.semester==='Semester 1'?'selected':''}>Semester 1</option>
            <option ${c.semester==='Semester 2'?'selected':''}>Semester 2</option>
            <option ${c.semester==='Semester 3'?'selected':''}>Semester 3</option>
            <option ${c.semester==='Semester 4'?'selected':''}>Semester 4</option>
            <option ${c.semester==='Semester 5'?'selected':''}>Semester 5</option>
            <option ${c.semester==='Semester 6'?'selected':''}>Semester 6</option>
          </select>
        </div>
        <div class="field">
          <label>Course Type</label>
          <select name="course_type">
            <option ${c.courseType==='Core'?'selected':''}>Core</option>
            <option ${c.courseType==='Elective'?'selected':''}>Elective</option>
            <option ${c.courseType==='Lab'?'selected':''}>Lab</option>
            <option ${c.courseType==='General'?'selected':''}>General</option>
          </select>
        </div>
      </div>
      <div class="field">
        <label>Status</label>
        <select name="status">
          <option ${c.status==='Active'?'selected':''}>Active</option>
          <option ${c.status==='Inactive'?'selected':''}>Inactive</option>
        </select>
      </div>
      <div class="modal-actions">
        <button type="submit" class="submit-btn">${editing?'Save Changes':'Create Course'}</button>
        <button type="button" class="cancel-btn" onclick="closeModal()">Cancel</button>
      </div>
    </form>
  `);
}

function openRejectModal(appId, facName) {
  openModal(`
    <div class="modal-head"><h3>Reject Application</h3><button class="modal-close" onclick="closeModal()">&times;</button></div>
    <form class="panel" method="post" action="admin.php">
      <input type="hidden" name="action" value="reject_application">
      <input type="hidden" name="application_id" value="${appId}">
      <p style="font-size:13.5px;color:var(--slate);margin-bottom:14px;">Rejecting application for <strong>${esc(facName)}</strong>.</p>
      <div class="field">
        <label>Rejection Reason / Admin Remarks</label>
        <textarea name="admin_note" rows="3" placeholder="Provide reason for rejection..." required style="width:100%;padding:10px;background:rgba(0,0,0,0.3);border:1px solid var(--line);border-radius:8px;color:#fff;"></textarea>
      </div>
      <div class="modal-actions" style="margin-top:16px;">
        <button type="submit" class="submit-btn" style="background:#eb5757;color:#fff;">Reject Application</button>
        <button type="button" class="cancel-btn" onclick="closeModal()">Cancel</button>
      </div>
    </form>
  `);
}

function openCourseDetails(id){
  const c = subjects.find(x=>x.id===id);
  if(!c) return;

  openModal(`
    <div class="modal-head"><h3>Course Details: ${esc(c.name)} (${esc(c.code)})</h3><button class="modal-close" onclick="closeModal()">&times;</button></div>
    <div style="display:flex;flex-direction:column;gap:16px;">
      <div style="background:rgba(255,255,255,0.03);border:1px solid var(--line);border-radius:10px;padding:16px;">
        <div style="font-size:12px;color:var(--slate);text-transform:uppercase;font-weight:700;">Overview</div>
        <h4 style="font-family:'Lora',serif;font-size:18px;color:#fff;margin-top:4px;">${esc(c.name)} <span style="color:var(--gold-soft);font-size:14px;">[${esc(c.code)}]</span></h4>
        <p style="font-size:13px;color:var(--slate);margin-top:6px;line-height:1.5;">${esc(c.description||'No description provided.')}</p>
      </div>

      <div class="grid" style="grid-template-columns:repeat(3,1fr);gap:12px;">
        <div style="background:rgba(255,255,255,0.03);padding:12px;border-radius:8px;border:1px solid var(--line);">
          <div style="font-size:11px;color:var(--slate);text-transform:uppercase;font-weight:700;">Credit Hours</div>
          <div style="font-size:15px;font-weight:700;color:var(--gold);margin-top:2px;">${c.creditHours} Credits</div>
        </div>
        <div style="background:rgba(255,255,255,0.03);padding:12px;border-radius:8px;border:1px solid var(--line);">
          <div style="font-size:11px;color:var(--slate);text-transform:uppercase;font-weight:700;">Program / Type</div>
          <div style="font-size:13.5px;font-weight:600;color:#fff;margin-top:2px;">${esc(c.program)} (${esc(c.courseType)})</div>
        </div>
        <div style="background:rgba(255,255,255,0.03);padding:12px;border-radius:8px;border:1px solid var(--line);">
          <div style="font-size:11px;color:var(--slate);text-transform:uppercase;font-weight:700;">Semester / Year</div>
          <div style="font-size:13.5px;font-weight:600;color:#fff;margin-top:2px;">${esc(c.semester)}</div>
        </div>
      </div>

      <div style="background:rgba(255,255,255,0.03);border:1px solid var(--line);border-radius:10px;padding:16px;">
        <div style="font-size:12px;color:var(--slate);text-transform:uppercase;font-weight:700;margin-bottom:8px;">Live Relationships Summary</div>
        <div style="display:flex;flex-direction:column;gap:6px;font-size:13px;">
          <div>Offered to Class Sections: <strong style="color:var(--gold-soft);">${esc(c.sectionsStr)}</strong> (${c.sectionsCount} Sections)</div>
          <div>Assigned Faculty Members: <strong style="color:#fff;">${esc(c.facultyStr)}</strong> (${c.facultyCount} Teachers)</div>
          <div>Active Timetable Entries: <strong style="color:#fff;">${c.timetableCount} Scheduled Classes</strong></div>
          <div>Total Enrolled Students: <strong style="color:var(--success);">${c.studentsCount} Active Students</strong></div>
        </div>
      </div>

      <div class="modal-actions">
        <button type="button" class="btn-gold" onclick="openCourseForm(${c.id})">Edit Course</button>
        <button type="button" class="cancel-btn" onclick="closeModal()">Close</button>
      </div>
    </div>
  `);
}

function deleteCourse(id){
  if(!confirm('Delete this course/subject? System will verify active relationships before deletion.')) return;
  const form = document.createElement('form');
  form.method = 'POST'; form.action = 'admin.php';
  form.innerHTML = `<input type="hidden" name="action" value="delete_course"><input type="hidden" name="course_id" value="${id}">`;
  document.body.appendChild(form); form.submit();
}

function filterCoursesTable(){
  const searchVal = document.getElementById('course_search_input')?.value.toLowerCase().trim() || '';
  const progVal = document.getElementById('course_filter_prog')?.value || '';
  const semVal = document.getElementById('course_filter_sem')?.value || '';
  const typeVal = document.getElementById('course_filter_type')?.value || '';
  const statusVal = document.getElementById('course_filter_status')?.value || '';

  const rows = document.querySelectorAll('#coursesTable tbody tr');
  rows.forEach(r => {
    const name = r.dataset.name || '';
    const code = r.dataset.code || '';
    const prog = r.dataset.prog || '';
    const sem = r.dataset.sem || '';
    const type = r.dataset.type || '';
    const status = r.dataset.status || '';

    const matchSearch = !searchVal || name.includes(searchVal) || code.includes(searchVal);
    const matchProg   = !progVal || prog === progVal;
    const matchSem    = !semVal || sem === semVal;
    const matchType   = !typeVal || type === typeVal;
    const matchStatus = !statusVal || status === statusVal;

    if (matchSearch && matchProg && matchSem && matchType && matchStatus) {
      r.style.display = '';
    } else {
      r.style.display = 'none';
    }
  });
}

// --- 4. FACULTY MODAL ---
function openFacultyForm(id){
  const editing = id != null;
  const f = editing ? faculty.find(x=>x.id===id) : {id:0, name:'', email:'', phone:'', qualification:''};
  openModal(`
    <div class="modal-head"><h3>${editing?'Edit':'Add'} Faculty Member</h3><button class="modal-close" onclick="closeModal()">&times;</button></div>
    <form class="panel" method="post" action="admin.php">
      <input type="hidden" name="action" value="save_faculty">
      <input type="hidden" name="faculty_id" value="${f.id||0}">
      <div class="field-row">
        <div class="field"><label>Full Name</label><input type="text" name="name" value="${esc(f.name)}" required></div>
        <div class="field"><label>Qualification</label><input type="text" name="qual" value="${esc(f.qualification)}" placeholder="e.g. M.Phil Physics" required></div>
      </div>
      <div class="field-row">
        <div class="field"><label>Email Address</label><input type="email" name="email" value="${esc(f.email)}" required></div>
        <div class="field"><label>Phone Number</label><input type="tel" name="phone" value="${esc(f.phone)}"></div>
      </div>
      ${editing ? '' : `
      <div class="field-row" style="margin-top:12px;">
        <div class="field"><label>Initial Login Password <span style="color:var(--gold);font-size:11px;">(Sent via Welcome Email)</span></label><input type="password" name="initial_password" value="Teacher@123" required placeholder="e.g. Teacher@123"></div>
      </div>`}
      <div class="modal-actions">
        <button type="submit" class="submit-btn">${editing?'Save Changes':'Add Faculty'}</button>
        <button type="button" class="cancel-btn" onclick="closeModal()">Cancel</button>
      </div>
    </form>
  `);
}
function deleteFaculty(id){
  if(!confirm('Delete this faculty member? All their teaching assignments will be removed.')) return;
  const form = document.createElement('form');
  form.method = 'POST'; form.action = 'admin.php';
  form.innerHTML = `<input type="hidden" name="action" value="delete_faculty"><input type="hidden" name="faculty_id" value="${id}">`;
  document.body.appendChild(form); form.submit();
}

// --- 5. TIMETABLE VIEW & EDITING SYSTEM ---
function viewClassTimetable(secId) {
  const sec = sections.find(s => s.id === secId) || sections[0];
  if (!sec) return;

  const secTT = timetable.filter(t => t.sectionId === sec.id);
  const existingRoom = (secTT.length && secTT[0].room) ? secTT[0].room : 'Room 101';

  const timeSlots = [
    { label: "8:00–8:45", start: "08:00", end: "08:45" },
    { label: "8:45–9:30", start: "08:45", end: "09:30" },
    { label: "9:30–10:15", start: "09:30", end: "10:15" },
    { label: "10:15–10:45", start: "10:15", end: "10:45", isBreak: true },
    { label: "10:45–11:30", start: "10:45", end: "11:30" },
    { label: "11:30–12:15", start: "11:30", end: "12:15" },
    { label: "12:15–1:00", start: "12:15", end: "13:00" }
  ];

  const days = ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"];

  let tbodyHTML = "";

  days.forEach(day => {
    tbodyHTML += `<tr>`;
    tbodyHTML += `<td style="padding:12px;font-weight:700;color:var(--gold);background:rgba(255,255,255,0.03);white-space:nowrap;border:1px solid var(--line);font-size:13px;">${esc(day)}</td>`;

    timeSlots.forEach(slot => {
      if (slot.isBreak) {
        tbodyHTML += `
          <td style="padding:10px;text-align:center;background:rgba(201,162,75,0.08);border:1px solid var(--line);vertical-align:middle;">
            <span style="font-weight:700;color:var(--gold);font-size:11.5px;letter-spacing:1px;text-transform:uppercase;">Break</span>
          </td>
        `;
      } else {
        const entry = secTT.find(t => t.day.toLowerCase() === day.toLowerCase() && t.startTime.startsWith(slot.start));

        if (entry) {
          tbodyHTML += `
            <td style="padding:10px;vertical-align:top;border:1px solid var(--line);background:rgba(201,162,75,0.06);">
              <div style="font-weight:700;color:#fff;font-size:13px;margin-bottom:2px;">${esc(entry.subjectName)}</div>
              <div style="font-size:11.5px;color:var(--slate);">Prof. ${esc(entry.facultyName)}</div>
            </td>
          `;
        } else {
          tbodyHTML += `
            <td style="padding:10px;text-align:center;color:var(--slate);font-size:11.5px;font-style:italic;border:1px solid var(--line);">
              — Free —
            </td>
          `;
        }
      }
    });

    tbodyHTML += `</tr>`;
  });

  // Summary of assigned subjects and teachers (Read Only)
  const activeSubjectNames = [...new Set(secTT.map(t => t.subjectName).filter(Boolean))];
  let teacherSummaryRows = "";
  if (activeSubjectNames.length) {
    activeSubjectNames.forEach(subName => {
      const ttMatch = secTT.find(t => t.subjectName.toLowerCase() === subName.toLowerCase());
      const facName = ttMatch ? ttMatch.facultyName : 'Unassigned';
      const countPeriods = secTT.filter(t => t.subjectName.toLowerCase() === subName.toLowerCase()).length;

      teacherSummaryRows += `
        <tr>
          <td style="padding:10px 14px;font-weight:700;color:#fff;border-bottom:1px solid var(--line);">${esc(subName)}</td>
          <td style="padding:10px 14px;color:var(--gold-soft);border-bottom:1px solid var(--line);font-weight:600;">Prof. ${esc(facName)}</td>
          <td style="padding:10px 14px;text-align:center;font-weight:700;color:var(--gold-soft);border-bottom:1px solid var(--line);font-family:'IBM Plex Mono',monospace;">${countPeriods} Periods / Wk</td>
        </tr>
      `;
    });
  } else {
    teacherSummaryRows = `<tr><td colspan="3" style="padding:16px;text-align:center;color:var(--slate);">No timetable scheduled for this class section.</td></tr>`;
  }

  openModal(`
    <div class="modal-head">
      <div>
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:6px;flex-wrap:wrap;">
          <h3 style="font-family:'Lora',serif;font-size:22px;color:#fff;">Weekly Class Timetable (View Only)</h3>
          <select id="matrix_target_sec_select" onchange="viewClassTimetable(parseInt(this.value))" style="padding:6px 12px;background:var(--cream);border:1px solid var(--gold);border-radius:6px;color:#fff;font-size:13px;font-weight:700;outline:none;">
            ${sections.map(s => `<option value="${s.id}" ${s.id===sec.id?'selected':''}>Class ${esc(s.classYear)} — ${esc(s.name)} (${esc(s.group)})</option>`).join('')}
          </select>
        </div>
        <p style="font-size:12.5px;color:var(--slate);">Class Room: <strong style="color:var(--gold-soft);font-family:'IBM Plex Mono',monospace;">${esc(existingRoom)}</strong> &nbsp;|&nbsp; Class Incharge: <strong style="color:#fff;">Prof. ${esc(sec.teacherName || 'Unassigned')}</strong> &nbsp;|&nbsp; Academic Group: <span class="pill gold">${esc(sec.group)}</span></p>
      </div>
      <button class="modal-close" onclick="closeModal()">&times;</button>
    </div>

    <!-- Action Bar -->
    <div style="background:rgba(201,162,75,0.1);border:1px solid var(--line);border-radius:10px;padding:12px 16px;margin-bottom:16px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;">
      <div style="font-size:12.5px;color:var(--gold-soft);">
        👁️ <strong>Read-Only View:</strong> Schedule matrix for Class ${esc(sec.name)}.
      </div>
      <div style="display:flex;gap:10px;">
        <button type="button" class="btn-mini" onclick="exportScheduleToExcel('timetable', ${sec.id})" style="background:rgba(201,162,75,0.18);color:var(--gold);border:1px solid rgba(201,162,75,0.4);">
          📊 Export Excel
        </button>
        <button type="button" class="submit-btn" onclick="openTimetableForm(${sec.id})" style="background:var(--gold);color:var(--navy-deep);font-weight:700;padding:8px 16px;border-radius:6px;font-size:13px;">
          ✏️ Edit Timetable Grid
        </button>
        <button type="button" class="btn-mini danger" onclick="clearScheduleData('clear_timetable', ${sec.id}, 'Class Timetable')">
          🗑️ Clear Timetable
        </button>
      </div>
    </div>

    <!-- Weekly Matrix Table Grid (Read Only) -->
    <div class="table-card" style="max-height:460px;overflow-x:auto;overflow-y:auto;border:1px solid var(--line);border-radius:12px;background:rgba(11,13,23,0.8);padding:2px;margin-bottom:24px;">
      <table style="width:100%;border-collapse:collapse;font-size:13px;min-width:850px;">
        <thead>
          <tr>
            <th style="padding:12px;text-align:left;color:var(--gold-soft);font-size:11.5px;letter-spacing:1px;text-transform:uppercase;border-bottom:2px solid var(--gold);background:rgba(0,0,0,0.4);width:110px;">Day</th>
            ${timeSlots.map(s => `<th style="padding:12px 10px;text-align:left;color:var(--gold-soft);font-size:11.5px;letter-spacing:0.8px;text-transform:uppercase;border-bottom:2px solid var(--gold);background:rgba(0,0,0,0.4);">${esc(s.label)}</th>`).join('')}
          </tr>
        </thead>
        <tbody>
          ${tbodyHTML}
        </tbody>
      </table>
    </div>

    <!-- Subject & Assigned Teacher Summary Table (Read Only) -->
    <div style="background:rgba(0,0,0,0.3);border:1px solid var(--line);border-radius:12px;padding:16px;margin-bottom:20px;">
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
        <h4 style="font-family:'Lora',serif;font-size:16px;color:var(--gold-soft);">Subject &amp; Faculty Assignments for Class ${esc(sec.name)}</h4>
      </div>
      <table style="width:100%;border-collapse:collapse;font-size:13px;">
        <thead>
          <tr style="background:rgba(201,162,75,0.12);">
            <th style="padding:10px 14px;text-align:left;color:var(--gold-soft);font-size:11px;letter-spacing:1px;text-transform:uppercase;border-bottom:1px solid var(--line);">Subject</th>
            <th style="padding:10px 14px;text-align:left;color:var(--gold-soft);font-size:11px;letter-spacing:1px;text-transform:uppercase;border-bottom:1px solid var(--line);">Assigned Teacher / Faculty</th>
            <th style="padding:10px 14px;text-align:center;color:var(--gold-soft);font-size:11px;letter-spacing:1px;text-transform:uppercase;border-bottom:1px solid var(--line);width:140px;">Weekly Load</th>
          </tr>
        </thead>
        <tbody>
          ${teacherSummaryRows}
        </tbody>
      </table>
    </div>

    <div class="modal-actions" style="margin-top:20px;">
      <button type="button" class="cancel-btn" onclick="closeModal()">Close</button>
    </div>
  `);

  const card = document.getElementById('modalCard');
  if (card) {
    card.style.maxWidth = '1050px';
  }
}

function openTimetableForm(secId = null) {
  const sec = sections.find(s => s.id === secId) || sections[0];
  if (!sec) return;

  const secTT = timetable.filter(t => t.sectionId === sec.id);
  const existingRoom = (secTT.length && secTT[0].room) ? secTT[0].room : 'Room 101';

  const timeSlots = [
    { label: "8:00–8:45", start: "08:00", end: "08:45" },
    { label: "8:45–9:30", start: "08:45", end: "09:30" },
    { label: "9:30–10:15", start: "09:30", end: "10:15" },
    { label: "10:15–10:45", start: "10:15", end: "10:45", isBreak: true },
    { label: "10:45–11:30", start: "10:45", end: "11:30" },
    { label: "11:30–12:15", start: "11:30", end: "12:15" },
    { label: "12:15–1:00", start: "12:15", end: "13:00" }
  ];

  const days = ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"];

  let tbodyHTML = "";

  days.forEach(day => {
    tbodyHTML += `<tr>`;
    tbodyHTML += `<td style="padding:12px;font-weight:700;color:var(--gold);background:rgba(255,255,255,0.03);white-space:nowrap;border:1px solid var(--line);font-size:13px;">${esc(day)}</td>`;

    timeSlots.forEach(slot => {
      if (slot.isBreak) {
        tbodyHTML += `
          <td style="padding:10px;text-align:center;background:rgba(201,162,75,0.08);border:1px solid var(--line);vertical-align:middle;">
            <span style="font-weight:700;color:var(--gold);font-size:11.5px;letter-spacing:1px;text-transform:uppercase;">Break</span>
          </td>
        `;
      } else {
        const entry = secTT.find(t => t.day.toLowerCase() === day.toLowerCase() && t.startTime.startsWith(slot.start));
        const subName = entry ? entry.subjectName : '';

        tbodyHTML += `
          <td style="padding:2px;border:1px solid var(--line);background:rgba(0,0,0,0.25);vertical-align:middle;">
            <div data-matrix-cell="1" data-day="${esc(day)}" data-slot-start="${slot.start}" data-slot-end="${slot.end}">
              <input type="text" class="tt-matrix-sub-input" list="subject_datalist" value="${esc(subName)}" placeholder="Type Subject..." style="width:100%;height:40px;padding:6px 10px;background:rgba(255,255,255,0.04);border:1px solid var(--line);border-radius:4px;color:#fff;font-size:13px;font-weight:600;font-family:'Plus Jakarta Sans',sans-serif;outline:none;" onfocus="this.style.background='rgba(201,162,75,0.18)'" onblur="this.style.background='rgba(255,255,255,0.04)'">
            </div>
          </td>
        `;
      }
    });

    tbodyHTML += `</tr>`;
  });

  const activeSubjectNames = [...new Set([
    ...secTT.map(t => t.subjectName).filter(Boolean),
    ...subjects.map(s => s.name)
  ])];

  let teacherTableRows = "";
  if (activeSubjectNames.length) {
    activeSubjectNames.forEach(subName => {
      const ttMatch = secTT.find(t => t.subjectName.toLowerCase() === subName.toLowerCase());
      const assignedFacId = ttMatch ? ttMatch.facultyId : 0;
      const countPeriods  = secTT.filter(t => t.subjectName.toLowerCase() === subName.toLowerCase()).length;

      const facOptions = `<option value="0">-- Unassigned / Select Teacher --</option>` +
        faculty.map(f => `<option value="${f.id}" ${f.id === assignedFacId ? 'selected' : ''}>Prof. ${esc(f.name)} (${esc(f.department || 'Faculty')})</option>`).join('');

      teacherTableRows += `
        <tr>
          <td style="padding:10px 14px;font-weight:700;color:#fff;border-bottom:1px solid var(--line);">${esc(subName)}</td>
          <td style="padding:8px 14px;border-bottom:1px solid var(--line);">
            <select class="tt-sub-fac-select" data-subject-name="${esc(subName)}" style="width:100%;padding:7px 10px;background:rgba(0,0,0,0.5);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:12.5px;">
              ${facOptions}
            </select>
          </td>
          <td style="padding:10px 14px;text-align:center;font-weight:700;color:var(--gold-soft);border-bottom:1px solid var(--line);font-family:'IBM Plex Mono',monospace;">${countPeriods} Periods / Wk</td>
        </tr>
      `;
    });
  } else {
    teacherTableRows = `<tr><td colspan="3" style="padding:16px;text-align:center;color:var(--slate);">No subjects configured yet. Type subjects into the grid above to assign teachers.</td></tr>`;
  }

  openModal(`
    <div class="modal-head">
      <div>
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:6px;flex-wrap:wrap;">
          <h3 style="font-family:'Lora',serif;font-size:22px;color:#fff;">Edit Class Timetable</h3>
          <select id="matrix_target_sec_select" onchange="openTimetableForm(parseInt(this.value))" style="padding:6px 12px;background:var(--cream);border:1px solid var(--gold);border-radius:6px;color:#fff;font-size:13px;font-weight:700;outline:none;">
            ${sections.map(s => `<option value="${s.id}" ${s.id===sec.id?'selected':''}>Class ${esc(s.classYear)} — ${esc(s.name)} (${esc(s.group)})</option>`).join('')}
          </select>
        </div>
        <p style="font-size:12.5px;color:var(--slate);">Class Incharge: <strong style="color:#fff;">Prof. ${esc(sec.teacherName || 'Unassigned')}</strong> &nbsp;|&nbsp; Academic Group: <span class="pill gold">${esc(sec.group)}</span></p>
      </div>
      <button class="modal-close" onclick="closeModal()">&times;</button>
    </div>

    <!-- Datalist for Subject Auto-complete -->
    <datalist id="subject_datalist">
      ${subjects.map(s => `<option value="${esc(s.name)}">`).join('')}
    </datalist>

    <form method="post" action="admin.php" onsubmit="return submitInlineMatrixForm(event, ${sec.id})">
      <input type="hidden" name="action" value="save_batch_timetable">
      <input type="hidden" name="section_id" value="${sec.id}">
      <input type="hidden" name="grid_json" id="matrix_grid_json_input" value="">

      <!-- Room Header Bar -->
      <div style="background:rgba(201,162,75,0.1);border:1px solid var(--line);border-radius:10px;padding:12px 16px;margin-bottom:16px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;">
        <div style="display:flex;align-items:center;gap:10px;">
          <label style="font-size:12px;font-weight:700;color:var(--gold-soft);text-transform:uppercase;">Classroom / Room No:</label>
          <input type="text" id="matrix_class_room" value="${esc(existingRoom)}" placeholder="e.g. Room 101" style="padding:6px 12px;background:rgba(0,0,0,0.5);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:13px;font-family:'IBM Plex Mono',monospace;width:140px;">
        </div>
        <div style="display:flex;gap:10px;">
          <button type="button" class="btn-mini" onclick="exportScheduleToExcel('timetable', ${sec.id})" style="background:rgba(201,162,75,0.18);color:var(--gold);border:1px solid rgba(201,162,75,0.4);">
            📊 Export Excel
          </button>
          <button type="button" class="btn-mini" onclick="openImportModal('timetable', ${sec.id})" style="display:inline-flex;align-items:center;gap:4px;">
            📥 Import Excel
          </button>
          <button type="submit" class="submit-btn" style="background:var(--gold);color:var(--navy-deep);font-weight:700;padding:8px 18px;border-radius:6px;">
            💾 Save Timetable Schedule
          </button>
          <button type="button" class="btn-mini danger" onclick="clearScheduleData('clear_timetable', ${sec.id}, 'Class Timetable')">
            🗑️ Clear Timetable
          </button>
        </div>
      </div>

      <div style="font-size:12px;color:var(--gold-soft);margin-bottom:10px;display:flex;align-items:center;gap:6px;">
        <span>✏️</span> <span><strong>Editing Mode:</strong> Type subjects into the matrix grid cells below and assign faculty members in the table below.</span>
      </div>

      <!-- Weekly Matrix Table Grid (Editable) -->
      <div class="table-card" style="max-height:460px;overflow-x:auto;overflow-y:auto;border:1px solid var(--line);border-radius:12px;background:rgba(11,13,23,0.8);padding:2px;margin-bottom:24px;">
        <table style="width:100%;border-collapse:collapse;font-size:13px;min-width:850px;">
          <thead>
            <tr>
              <th style="padding:12px;text-align:left;color:var(--gold-soft);font-size:11.5px;letter-spacing:1px;text-transform:uppercase;border-bottom:2px solid var(--gold);background:rgba(0,0,0,0.4);width:110px;">Day</th>
              ${timeSlots.map(s => `<th style="padding:12px 10px;text-align:left;color:var(--gold-soft);font-size:11.5px;letter-spacing:0.8px;text-transform:uppercase;border-bottom:2px solid var(--gold);background:rgba(0,0,0,0.4);">${esc(s.label)}</th>`).join('')}
            </tr>
          </thead>
          <tbody>
            ${tbodyHTML}
          </tbody>
        </table>
      </div>

      <!-- Subject & Assigned Teacher Summary Table -->
      <div style="background:rgba(0,0,0,0.3);border:1px solid var(--line);border-radius:12px;padding:16px;margin-bottom:20px;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
          <h4 style="font-family:'Lora',serif;font-size:16px;color:var(--gold-soft);">Subject &amp; Faculty Assignments for Class ${esc(sec.name)}</h4>
          <span style="font-size:11.5px;color:var(--slate);">Select teachers assigned to each subject</span>
        </div>
        <table style="width:100%;border-collapse:collapse;font-size:13px;">
          <thead>
            <tr style="background:rgba(201,162,75,0.12);">
              <th style="padding:10px 14px;text-align:left;color:var(--gold-soft);font-size:11px;letter-spacing:1px;text-transform:uppercase;border-bottom:1px solid var(--line);">Subject</th>
              <th style="padding:10px 14px;text-align:left;color:var(--gold-soft);font-size:11px;letter-spacing:1px;text-transform:uppercase;border-bottom:1px solid var(--line);">Assigned Teacher / Faculty</th>
              <th style="padding:10px 14px;text-align:center;color:var(--gold-soft);font-size:11px;letter-spacing:1px;text-transform:uppercase;border-bottom:1px solid var(--line);width:140px;">Weekly Load</th>
            </tr>
          </thead>
          <tbody>
            ${teacherTableRows}
          </tbody>
        </table>
      </div>

      <div class="modal-actions" style="margin-top:20px;">
        <button type="submit" class="submit-btn" style="background:var(--gold);color:var(--navy-deep);font-weight:700;padding:12px 24px;border-radius:8px;">💾 Save Timetable Schedule</button>
        <button type="button" class="cancel-btn" onclick="closeModal()">Cancel</button>
      </div>
    </form>
  `);

  const card = document.getElementById('modalCard');
  if (card) {
    card.style.maxWidth = '1050px';
  }
}

function submitInlineMatrixForm(event, secId) {
  const inputEl = document.getElementById('matrix_grid_json_input');
  const roomEl  = document.getElementById('matrix_class_room');
  if (!inputEl) return false;

  const roomVal = roomEl ? (roomEl.value.trim() || 'Room 101') : 'Room 101';
  const cells   = document.querySelectorAll('div[data-matrix-cell]');
  const items   = [];

  // Build subject to faculty map from the Subject-Teacher Table below
  const subjectTeacherMap = {};
  document.querySelectorAll('.tt-sub-fac-select').forEach(sel => {
    const subName = sel.getAttribute('data-subject-name');
    const facId   = parseInt(sel.value) || 0;
    if (subName) {
      subjectTeacherMap[subName.toLowerCase()] = facId;
    }
  });

  cells.forEach(c => {
    const input = c.querySelector('.tt-matrix-sub-input');
    const subText = input ? input.value.trim() : '';
    const day     = c.getAttribute('data-day');
    const start   = c.getAttribute('data-slot-start');
    const end     = c.getAttribute('data-slot-end');

    if (subText !== '') {
      const matchedSub = subjects.find(s => s.name.toLowerCase() === subText.toLowerCase());
      const subId = matchedSub ? matchedSub.id : 0;
      const assignedFacId = subjectTeacherMap[subText.toLowerCase()] || (faculty[0] ? faculty[0].id : 1);

      items.push({
        days: [day],
        start_time: start,
        end_time: end,
        subject_id: subId,
        subject_name: subText,
        faculty_id: assignedFacId,
        room: roomVal
      });
    }
  });

  if (!items.length) {
    alert("Please type at least one subject in the weekly schedule grid before saving.");
    return false;
  }

  inputEl.value = JSON.stringify(items);
  return true;
}

function deleteTimetableEntry(id){
  if(!confirm('Delete this timetable schedule entry?')) return;
  const form = document.createElement('form');
  form.method = 'POST'; form.action = 'admin.php';
  form.innerHTML = `<input type="hidden" name="action" value="delete_timetable_entry"><input type="hidden" name="timetable_id" value="${id}">`;
  document.body.appendChild(form); form.submit();
}

// --- 6. CO-CURRICULAR ACTIVITY MODAL ---
function openActivityForm(id){
  const editing = id != null;
  const act = editing ? activities.find(x=>x.id===id) : {id:0, title:'', category:'Sports', description:'', date:new Date().toISOString().split('T')[0], startTime:'10:00', endTime:'12:00', venue:'College Ground', organizer:'Administration', supervisorId:null, targetSectionId:null, participantReq:'Open to all enrolled students', status:'Scheduled'};

  const facOpts = `<option value="">Unassigned</option>` + faculty.map(f=>`<option value="${f.id}" ${act.supervisorId===f.id?'selected':''}>Prof. ${esc(f.name)}</option>`).join('');
  const secOpts = `<option value="">All Sections (College-wide)</option>` + sections.map(s=>`<option value="${s.id}" ${act.targetSectionId===s.id?'selected':''}>${esc(s.name)}</option>`).join('');

  openModal(`
    <div class="modal-head"><h3>${editing?'Edit':'Schedule'} Co-Curricular Activity</h3><button class="modal-close" onclick="closeModal()">&times;</button></div>
    <form class="panel" method="post" action="admin.php">
      <input type="hidden" name="action" value="save_activity">
      <input type="hidden" name="activity_id" value="${act.id||0}">
      <div class="field-row">
        <div class="field"><label>Activity Title</label><input type="text" name="title" value="${esc(act.title)}" placeholder="e.g. Annual Sports Gala" required></div>
        <div class="field"><label>Category</label>
          <select name="category">
            <option ${act.category==='Sports'?'selected':''}>Sports</option>
            <option ${act.category==='Academic'?'selected':''}>Academic</option>
            <option ${act.category==='Cultural'?'selected':''}>Cultural</option>
            <option ${act.category==='Clubs & Societies'?'selected':''}>Clubs &amp; Societies</option>
            <option ${act.category==='Seminars & Workshops'?'selected':''}>Seminars &amp; Workshops</option>
            <option ${act.category==='Other'?'selected':''}>Other</option>
          </select>
        </div>
      </div>
      <div class="field"><label>Description</label><textarea name="description" rows="2" placeholder="Brief description of the activity...">${esc(act.description)}</textarea></div>
      <div class="field-row">
        <div class="field"><label>Date</label><input type="date" name="activity_date" value="${act.date}" required></div>
        <div class="field"><label>Start Time</label><input type="time" name="start_time" value="${act.startTime}" required></div>
        <div class="field"><label>End Time</label><input type="time" name="end_time" value="${act.endTime}" required></div>
      </div>
      <div class="field-row">
        <div class="field"><label>Venue</label><input type="text" name="venue" value="${esc(act.venue)}" required></div>
        <div class="field"><label>Organizer</label><input type="text" name="organizer" value="${esc(act.organizer)}"></div>
      </div>
      <div class="field-row">
        <div class="field"><label>Faculty Supervisor</label><select name="faculty_supervisor_id">${facOpts}</select></div>
        <div class="field"><label>Target Section</label><select name="target_section_id">${secOpts}</select></div>
      </div>
      <div class="field-row">
        <div class="field"><label>Participant Requirements</label><input type="text" name="participant_req" value="${esc(act.participantReq)}"></div>
        <div class="field"><label>Status</label>
          <select name="status">
            <option ${act.status==='Scheduled'?'selected':''}>Scheduled</option>
            <option ${act.status==='In Progress'?'selected':''}>In Progress</option>
            <option ${act.status==='Completed'?'selected':''}>Completed</option>
            <option ${act.status==='Cancelled'?'selected':''}>Cancelled</option>
          </select>
        </div>
      </div>
      <div class="modal-actions">
        <button type="submit" class="submit-btn">${editing?'Save Changes':'Schedule Activity'}</button>
        <button type="button" class="cancel-btn" onclick="closeModal()">Cancel</button>
      </div>
    </form>
  `);
}

function deleteActivity(id){
  if(!confirm('Delete this co-curricular activity?')) return;
  const form = document.createElement('form');
  form.method = 'POST'; form.action = 'admin.php';
  form.innerHTML = `<input type="hidden" name="action" value="delete_activity"><input type="hidden" name="activity_id" value="${id}">`;
  document.body.appendChild(form); form.submit();
}

// --- 7. TEST SCHEDULE MODAL & FILTERS ---
function openTestScheduleForm(id, defaultSecId) {
  const editing = id != null;
  const ts = editing ? testSchedules.find(x => x.id === id) : { id: 0, sectionId: defaultSecId || (sections[0]?.id || null), testDate: new Date().toISOString().split('T')[0], subjectName: '', syllabus: '' };
  
  const secOpts = sections.map(s => `<option value="${s.id}" ${ts.sectionId === s.id ? 'selected' : ''}>Class ${esc(s.classYear)} — ${esc(s.name)}</option>`).join('');

  openModal(`
    <div class="modal-head"><h3>${editing ? 'Edit' : 'Schedule New'} Test / Exam</h3><button class="modal-close" onclick="closeModal()">&times;</button></div>
    <form class="panel" method="post" action="admin.php">
      <input type="hidden" name="action" value="save_test_schedule">
      <input type="hidden" name="test_id" value="${ts.id || 0}">

      <div class="field-row">
        <div class="field">
          <label>Target Class / Section</label>
          <select name="section_id" required>${secOpts}</select>
        </div>
        <div class="field">
          <label>Test Date</label>
          <input type="date" name="test_date" value="${ts.testDate}" required>
        </div>
      </div>

      <div class="field">
        <label>Subject Name</label>
        <input type="text" name="subject_name" value="${esc(ts.subjectName)}" placeholder="e.g. Physics, Organic Chemistry, English..." required>
      </div>

      <div class="field">
        <label>Syllabus / Test Coverage (Chapters / Topics)</label>
        <textarea name="syllabus" rows="3" placeholder="Describe the topics and chapters covered in this test..." required style="width:100%;padding:10px;background:rgba(0,0,0,0.3);border:1px solid var(--line);border-radius:8px;color:#fff;">${esc(ts.syllabus)}</textarea>
      </div>

      <div class="modal-actions">
        <button type="submit" class="submit-btn">${editing ? 'Save Changes' : 'Schedule Test'}</button>
        <button type="button" class="cancel-btn" onclick="closeModal()">Cancel</button>
      </div>
    </form>
  `);
}

function openSectionTestScheduleGridForm(secId) {
  const sec = sections.find(s => s.id === secId);
  if (!sec) return;

  const secTests = testSchedules.filter(ts => ts.sectionId === secId);
  if (!secTests.length) {
    secTests.push({ testDate: new Date().toISOString().split('T')[0], subjectName: '', syllabus: '' });
  }

  const rowsHTML = secTests.map(ts => `
    <tr>
      <td style="padding:6px;"><input type="date" name="grid_dates[]" value="${ts.testDate}" required style="width:100%;padding:8px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:12.5px;"></td>
      <td style="padding:6px;"><input type="text" name="grid_subjects[]" value="${esc(ts.subjectName)}" placeholder="e.g. Physics, Math..." required style="width:100%;padding:8px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:12.5px;"></td>
      <td style="padding:6px;"><input type="text" name="grid_syllabuses[]" value="${esc(ts.syllabus)}" placeholder="e.g. Chapter 1, Organic Chemistry..." required style="width:100%;padding:8px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:12.5px;"></td>
      <td style="padding:6px;text-align:center;"><button type="button" class="btn-mini danger" onclick="removeTestGridRow(this)" style="padding:6px 10px;" title="Remove test">&times;</button></td>
    </tr>
  `).join('');

  openModal(`
    <div class="modal-head">
      <div>
        <h3 style="margin:0;">Edit &amp; Add Test Schedule: Class ${esc(sec.classYear)} — ${esc(sec.name)}</h3>
        <p style="font-size:12px;color:var(--slate);margin-top:2px;">Edit existing tests or click "+ Add New Test Row" to append new tests to the table grid.</p>
      </div>
      <button class="modal-close" onclick="closeModal()">&times;</button>
    </div>

    <div style="margin-bottom:12px;display:flex;justify-content:space-between;align-items:center;background:rgba(201,162,75,0.08);padding:10px 14px;border-radius:8px;border:1px solid var(--line);">
      <div style="font-size:12.5px;color:var(--gold-soft);font-weight:700;">
        Manage Tests for Class ${esc(sec.classYear)} — ${esc(sec.name)}
      </div>
      <div style="display:flex;gap:8px;">
        <button type="button" class="btn-add" onclick="exportScheduleToExcel('test_schedule', ${sec.id})" style="font-size:12px;padding:6px 12px;background:rgba(201,162,75,0.18);color:var(--gold);border:1px solid rgba(201,162,75,0.4);">
          📊 Export Excel
        </button>
        <button type="button" class="btn-add" onclick="addTestGridRow()" style="font-size:12px;padding:6px 12px;background:var(--gold);color:var(--navy-deep);font-weight:700;">
          + Add New Test Row
        </button>
        <button type="button" class="btn-add" onclick="clearScheduleData('clear_test_schedule', ${sec.id}, 'Test Schedule')" style="font-size:12px;padding:6px 12px;background:rgba(235,87,87,0.18);color:#ff9b9b;border:1px solid rgba(235,87,87,0.4);">
          🗑️ Clear Schedule
        </button>
      </div>
    </div>

    <form class="panel" method="post" action="admin.php">
      <input type="hidden" name="action" value="save_section_test_schedule_grid">
      <input type="hidden" name="section_id" value="${sec.id}">

      <div style="max-height:360px;overflow-y:auto;border:1px solid var(--line);border-radius:10px;background:rgba(0,0,0,0.3);margin-bottom:14px;">
        <table id="testScheduleGridTable" style="width:100%;font-size:13px;border-collapse:collapse;">
          <thead>
            <tr style="background:rgba(255,255,255,0.05);text-align:left;">
              <th style="padding:10px;width:150px;">Test Date</th>
              <th style="padding:10px;width:200px;">Subject Name</th>
              <th style="padding:10px;">Syllabus / Test Coverage</th>
              <th style="padding:10px;width:60px;text-align:center;">Remove</th>
            </tr>
          </thead>
          <tbody>
            ${rowsHTML}
          </tbody>
        </table>
      </div>

      <div style="margin-bottom:16px;display:flex;justify-content:space-between;align-items:center;">
        <button type="button" class="btn-add" onclick="addTestGridRow()" style="font-size:12px;padding:8px 14px;background:rgba(255,255,255,0.08);color:#fff;border:1px solid var(--line);">
          + Add Another Test Row
        </button>
        <span style="font-size:11.5px;color:var(--slate);">Type into any table cell to edit manually</span>
      </div>

      <div class="modal-actions">
        <button type="submit" class="submit-btn" style="background:var(--gold);color:var(--navy-deep);font-weight:700;">💾 Save Test Schedule Grid</button>
        <button type="button" class="cancel-btn" onclick="closeModal()">Cancel</button>
      </div>
    </form>
  `);
}

function addTestGridRow() {
  const tbody = document.querySelector('#testScheduleGridTable tbody');
  if (!tbody) return;
  const tr = document.createElement('tr');
  const today = new Date().toISOString().split('T')[0];
  tr.innerHTML = `
    <td style="padding:6px;"><input type="date" name="grid_dates[]" value="${today}" required style="width:100%;padding:8px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:12.5px;"></td>
    <td style="padding:6px;"><input type="text" name="grid_subjects[]" value="" placeholder="e.g. Physics, Math..." required style="width:100%;padding:8px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:12.5px;"></td>
    <td style="padding:6px;"><input type="text" name="grid_syllabuses[]" value="" placeholder="e.g. Chapter 1, Organic Chemistry..." required style="width:100%;padding:8px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:12.5px;"></td>
    <td style="padding:6px;text-align:center;"><button type="button" class="btn-mini danger" onclick="removeTestGridRow(this)" style="padding:6px 10px;">&times;</button></td>
  `;
  tbody.appendChild(tr);
}

function removeTestGridRow(btn) {
  const tr = btn.closest('tr');
  if (tr) tr.remove();
}

function viewClassTestSchedule(secId) {
  const sec = sections.find(s => s.id === secId);
  if (!sec) return;

  const secTests = testSchedules.filter(ts => ts.sectionId === secId);

  let rowsHTML = secTests.map(ts => {
    const formattedDate = new Date(ts.testDate).toLocaleDateString('en-US', { day: '2-digit', month: 'short', year: 'numeric' });
    const searchKey = `${ts.dayName} ${ts.testDate} ${formattedDate} ${ts.subjectName} ${ts.syllabus}`.toLowerCase();
    return `
      <tr data-search="${esc(searchKey)}">
        <td class="mono" style="color:var(--gold-soft);font-weight:700;white-space:nowrap;">
          ${esc(ts.dayName)}, ${formattedDate}
        </td>
        <td><strong style="color:#fff;">${esc(ts.subjectName)}</strong></td>
        <td style="line-height:1.5;max-width:320px;white-space:normal;">${esc(ts.syllabus)}</td>
        <td class="actions-cell">
          <button class="btn-mini" onclick="openTestScheduleForm(${ts.id}, ${sec.id})">Edit</button>
          <button class="btn-mini danger" onclick="deleteTestScheduleEntry(${ts.id})">Delete</button>
        </td>
      </tr>
    `;
  }).join('');

  if (!secTests.length) {
    rowsHTML = `<tr><td colspan="4" style="text-align:center;color:var(--slate);padding:24px;">No tests scheduled for Class ${esc(sec.classYear)} — ${esc(sec.name)} yet.</td></tr>`;
  }

  openModal(`
    <div class="modal-head">
      <div>
        <h3 style="margin:0;">Test Schedule: Class ${esc(sec.classYear)} — ${esc(sec.name)}</h3>
        <p style="font-size:12px;color:var(--slate);margin-top:2px;">Monthly and annual test schedule overview for this class section.</p>
      </div>
      <button class="modal-close" onclick="closeModal()">&times;</button>
    </div>

    <div style="margin-bottom:12px;display:flex;justify-content:space-between;align-items:center;">
      <div style="font-size:13px;color:var(--gold-soft);font-weight:700;">
        ${secTests.length} Test${secTests.length === 1 ? '' : 's'} Scheduled
      </div>
      <div style="display:flex;gap:8px;">
        <button type="button" class="btn-add" onclick="exportScheduleToExcel('test_schedule', ${sec.id})" style="font-size:12px;padding:6px 12px;background:rgba(201,162,75,0.18);color:var(--gold);border:1px solid rgba(201,162,75,0.4);">📊 Export Excel</button>
        <button type="button" class="btn-add" onclick="openTestScheduleForm(null, ${sec.id})" style="font-size:12px;padding:6px 12px;background:var(--gold);color:var(--navy-deep);font-weight:700;">+ Add New Test</button>
        <button type="button" class="btn-add" onclick="openSectionTestScheduleGridForm(${sec.id})" style="font-size:12px;padding:6px 12px;background:rgba(255,255,255,0.12);color:#fff;border:1px solid var(--line);">✏️ Edit Schedule Grid</button>
        <button type="button" class="btn-add" onclick="openImportModal('test_schedule', ${sec.id})" style="font-size:12px;padding:6px 12px;background:rgba(255,255,255,0.08);color:#fff;border:1px solid var(--line);">📥 Import Excel</button>
        <button type="button" class="btn-add" onclick="clearScheduleData('clear_test_schedule', ${sec.id}, 'Test Schedule')" style="font-size:12px;padding:6px 12px;background:rgba(235,87,87,0.18);color:#ff9b9b;border:1px solid rgba(235,87,87,0.4);">🗑️ Clear Schedule</button>
      </div>
    </div>

    <div class="field" style="margin-bottom:14px;">
      <input type="text" id="modal_test_search_input" onkeyup="filterModalTestsTable()" placeholder="🔍 Filter this class by Date (e.g. 15 Sep), Day (e.g. Monday), Subject, or Syllabus..." style="width:100%;padding:9px 12px;background:rgba(0,0,0,0.3);border:1px solid var(--line);border-radius:8px;color:#fff;font-size:13px;">
    </div>

    <div style="max-height:360px;overflow-y:auto;border:1px solid var(--line);border-radius:10px;background:rgba(0,0,0,0.3);">
      <table id="modalTestScheduleTable" style="width:100%;font-size:13px;">
        <thead>
          <tr>
            <th>Day &amp; Date</th>
            <th>Subject</th>
            <th>Syllabus / Test Coverage</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          ${rowsHTML}
        </tbody>
      </table>
    </div>

    <div class="modal-actions" style="margin-top:20px;">
      <button type="button" class="cancel-btn" onclick="closeModal()">Close</button>
    </div>
  `);
}

function filterModalTestsTable() {
  const query = document.getElementById('modal_test_search_input')?.value.toLowerCase().trim() || '';
  const rows = document.querySelectorAll('#modalTestScheduleTable tbody tr');
  rows.forEach(r => {
    const searchKey = r.dataset.search || '';
    if (!query || searchKey.includes(query)) {
      r.style.display = '';
    } else {
      r.style.display = 'none';
    }
  });
}

function deleteTestScheduleEntry(id) {
  if (!confirm('Permanently delete this scheduled test entry?')) return;
  const form = document.createElement('form');
  form.method = 'POST'; form.action = 'admin.php';
  form.innerHTML = `<input type="hidden" name="action" value="delete_test_schedule"><input type="hidden" name="test_id" value="${id}">`;
  document.body.appendChild(form); form.submit();
}

function viewClassExamDateSheet(secId) {
  const sec = sections.find(s => s.id === secId);
  if (!sec) return;

  const secExams = examDateSheets.filter(ex => ex.sectionId === secId);

  let rowsHTML = secExams.map(ex => {
    const formattedDate = new Date(ex.examDate).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: '2-digit', year: 'numeric' });
    const searchKey = `${ex.examTitle} ${ex.examDate} ${formattedDate} ${ex.subjectName} ${ex.room} ${ex.syllabus}`.toLowerCase();
    return `
      <tr data-search="${esc(searchKey)}">
        <td><strong style="color:var(--gold-soft);">${esc(ex.examTitle)}</strong></td>
        <td class="mono" style="color:#fff;white-space:nowrap;">${formattedDate}</td>
        <td class="mono">${esc(ex.startTime)} – ${esc(ex.endTime)}</td>
        <td><strong style="color:#fff;">${esc(ex.subjectName)}</strong></td>
        <td><span class="pill gold">${esc(ex.room)}</span></td>
        <td class="mono">${ex.totalMarks} Marks</td>
        <td style="line-height:1.5;max-width:240px;white-space:normal;">${esc(ex.syllabus || '—')}</td>
        <td class="actions-cell">
          <button class="btn-mini danger" onclick="deleteExamDateSheetEntry(${ex.id})">Delete</button>
        </td>
      </tr>
    `;
  }).join('');

  if (!secExams.length) {
    rowsHTML = `<tr><td colspan="8" style="text-align:center;color:var(--slate);padding:24px;">No exam date sheet entries scheduled for Class ${esc(sec.classYear)} — ${esc(sec.name)} yet.</td></tr>`;
  }

  openModal(`
    <div class="modal-head">
      <div>
        <h3 style="margin:0;">Exam Date Sheet: Class ${esc(sec.classYear)} — ${esc(sec.name)}</h3>
        <p style="font-size:12px;color:var(--slate);margin-top:2px;">Official midterm, annual, and board examination date sheet for this class section.</p>
      </div>
      <button class="modal-close" onclick="closeModal()">&times;</button>
    </div>

    <div style="margin-bottom:12px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
      <div style="font-size:13px;color:var(--gold-soft);font-weight:700;">
        ${secExams.length} Exam Paper${secExams.length === 1 ? '' : 's'} Scheduled
      </div>
      <div style="display:flex;gap:8px;">
        <button type="button" class="btn-add" onclick="exportScheduleToExcel('exam_datesheet', ${sec.id})" style="font-size:12px;padding:6px 12px;background:rgba(201,162,75,0.18);color:var(--gold);border:1px solid rgba(201,162,75,0.4);">📊 Export Excel</button>
        <button type="button" class="btn-add" onclick="openSectionExamGridForm(${sec.id})" style="font-size:12px;padding:6px 12px;background:var(--gold);color:var(--navy-deep);font-weight:700;">✏️ Edit Date Sheet Grid</button>
        <button type="button" class="btn-add" onclick="openImportModal('exam_datesheet', ${sec.id})" style="font-size:12px;padding:6px 12px;background:rgba(255,255,255,0.08);color:#fff;border:1px solid var(--line);">📥 Import Excel</button>
        <button type="button" class="btn-add" onclick="clearScheduleData('clear_exam_datesheet', ${sec.id}, 'Exam Date Sheet')" style="font-size:12px;padding:6px 12px;background:rgba(235,87,87,0.18);color:#ff9b9b;border:1px solid rgba(235,87,87,0.4);">🗑️ Clear Date Sheet</button>
      </div>
    </div>

    <div class="field" style="margin-bottom:14px;">
      <input type="text" id="modal_exam_search_input" onkeyup="filterModalExamTable()" placeholder="🔍 Filter date sheet by Exam Title, Date, Subject, or Hall..." style="width:100%;padding:9px 12px;background:rgba(0,0,0,0.3);border:1px solid var(--line);border-radius:8px;color:#fff;font-size:13px;">
    </div>

    <div style="max-height:380px;overflow-y:auto;border:1px solid var(--line);border-radius:10px;background:rgba(0,0,0,0.3);">
      <table id="modalExamDateSheetTable" style="width:100%;font-size:13px;">
        <thead>
          <tr>
            <th>Exam Title</th>
            <th>Exam Date</th>
            <th>Time Slot</th>
            <th>Subject</th>
            <th>Exam Hall</th>
            <th>Marks</th>
            <th>Syllabus</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          ${rowsHTML}
        </tbody>
      </table>
    </div>

    <div class="modal-actions" style="margin-top:20px;">
      <button type="button" class="cancel-btn" onclick="closeModal()">Close</button>
    </div>
  `);

  const card = document.getElementById('modalCard');
  if (card) card.style.maxWidth = '980px';
}

function filterModalExamTable() {
  const query = document.getElementById('modal_exam_search_input')?.value.toLowerCase().trim() || '';
  const rows = document.querySelectorAll('#modalExamDateSheetTable tbody tr');
  rows.forEach(r => {
    const searchKey = r.dataset.search || '';
    if (!query || searchKey.includes(query)) {
      r.style.display = '';
    } else {
      r.style.display = 'none';
    }
  });
}

function openSectionExamGridForm(secId = null) {
  const sec = sections.find(s => s.id === secId) || sections[0];
  if (!sec) return;

  const secExams = examDateSheets.filter(e => e.sectionId === sec.id);

  let rows = secExams.map(e => ({
    exam_title: e.examTitle,
    subject_name: e.subjectName,
    exam_date: e.examDate,
    start_time: e.startTime,
    end_time: e.endTime,
    room: e.room,
    total_marks: e.totalMarks,
    syllabus_coverage: e.syllabus
  }));

  if (!rows.length) {
    const today = new Date().toISOString().split('T')[0];
    rows = [
      { exam_title: 'Midterm Examination 2026', subject_name: 'Physics', exam_date: today, start_time: '09:00:00', end_time: '12:00:00', room: 'Exam Hall A', total_marks: 85, syllabus_coverage: 'Chapters 1–4' },
      { exam_title: 'Midterm Examination 2026', subject_name: 'Chemistry', exam_date: today, start_time: '09:00:00', end_time: '12:00:00', room: 'Exam Hall A', total_marks: 85, syllabus_coverage: 'Chapters 1–5' },
      { exam_title: 'Midterm Examination 2026', subject_name: 'Mathematics', exam_date: today, start_time: '09:00:00', end_time: '12:00:00', room: 'Exam Hall B', total_marks: 100, syllabus_coverage: 'Calculus & Analytic Geometry' }
    ];
  }

  let rowsHTML = rows.map(r => `
    <tr>
      <td style="padding:6px;"><input type="text" data-field="exam_title" value="${esc(r.exam_title)}" placeholder="Midterm Exam 2026..." required style="width:100%;padding:8px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:12.5px;"></td>
      <td style="padding:6px;"><input type="date" data-field="exam_date" value="${esc(r.exam_date)}" required style="width:100%;padding:8px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:12.5px;"></td>
      <td style="padding:6px;"><input type="time" data-field="start_time" value="${esc(r.start_time)}" required style="width:100%;padding:8px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:12.5px;"></td>
      <td style="padding:6px;"><input type="time" data-field="end_time" value="${esc(r.end_time)}" required style="width:100%;padding:8px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:12.5px;"></td>
      <td style="padding:6px;"><input type="text" data-field="subject_name" value="${esc(r.subject_name)}" placeholder="Subject..." required style="width:100%;padding:8px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:12.5px;"></td>
      <td style="padding:6px;"><input type="text" data-field="room" value="${esc(r.room)}" placeholder="Exam Hall A..." required style="width:100%;padding:8px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:12.5px;"></td>
      <td style="padding:6px;"><input type="number" data-field="total_marks" value="${esc(r.total_marks)}" placeholder="100" required style="width:90px;padding:8px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:12.5px;"></td>
      <td style="padding:6px;"><input type="text" data-field="syllabus_coverage" value="${esc(r.syllabus_coverage)}" placeholder="Chapters 1-5..." style="width:100%;padding:8px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:12.5px;"></td>
      <td style="padding:6px;text-align:center;"><button type="button" class="btn-mini danger" onclick="removeExamGridRow(this)" style="padding:6px 10px;">&times;</button></td>
    </tr>
  `).join('');

  openModal(`
    <div class="modal-head">
      <div>
        <h3 style="margin:0;">Setup Exam Date Sheet: Class ${esc(sec.classYear)} — ${esc(sec.name)}</h3>
        <p style="font-size:12px;color:var(--slate);margin-top:2px;">Type directly into table cells to edit exam date sheet entries.</p>
      </div>
      <button class="modal-close" onclick="closeModal()">&times;</button>
    </div>

    <form class="panel" id="examGridForm" onsubmit="submitExamGridForm(event, ${sec.id})">
      <div style="max-height:360px;overflow-x:auto;overflow-y:auto;border:1px solid var(--line);border-radius:10px;background:rgba(0,0,0,0.3);margin-bottom:14px;">
        <table id="examGridTable" style="width:100%;font-size:12.5px;border-collapse:collapse;min-width:900px;">
          <thead>
            <tr style="background:rgba(255,255,255,0.05);text-align:left;">
              <th style="padding:10px;width:160px;">Exam Title</th>
              <th style="padding:10px;width:130px;">Exam Date</th>
              <th style="padding:10px;width:110px;">Start Time</th>
              <th style="padding:10px;width:110px;">End Time</th>
              <th style="padding:10px;width:140px;">Subject Name</th>
              <th style="padding:10px;width:120px;">Exam Hall</th>
              <th style="padding:10px;width:90px;">Marks</th>
              <th style="padding:10px;">Syllabus Coverage</th>
              <th style="padding:10px;width:50px;text-align:center;">Remove</th>
            </tr>
          </thead>
          <tbody>
            ${rowsHTML}
          </tbody>
        </table>
      </div>

      <div style="margin-bottom:16px;display:flex;justify-content:space-between;align-items:center;">
        <button type="button" class="btn-add" onclick="addExamGridRow()" style="font-size:12px;padding:8px 14px;background:rgba(255,255,255,0.08);color:#fff;border:1px solid var(--line);">
          + Add Exam Paper Row
        </button>
        <span style="font-size:11.5px;color:var(--slate);">Type into table cells to edit exam details manually</span>
      </div>

      <div class="modal-actions">
        <button type="submit" class="submit-btn" style="background:var(--gold);color:var(--navy-deep);font-weight:700;">💾 Save Exam Date Sheet Grid</button>
        <button type="button" class="cancel-btn" onclick="closeModal()">Cancel</button>
      </div>
    </form>
  `);

  const card = document.getElementById('modalCard');
  if (card) card.style.maxWidth = '1050px';
}

function addExamGridRow() {
  const tbody = document.querySelector('#examGridTable tbody');
  if (!tbody) return;
  const tr = document.createElement('tr');
  const today = new Date().toISOString().split('T')[0];
  tr.innerHTML = `
    <td style="padding:6px;"><input type="text" data-field="exam_title" value="Midterm Examination 2026" placeholder="Midterm Exam 2026..." required style="width:100%;padding:8px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:12.5px;"></td>
    <td style="padding:6px;"><input type="date" data-field="exam_date" value="${today}" required style="width:100%;padding:8px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:12.5px;"></td>
    <td style="padding:6px;"><input type="time" data-field="start_time" value="09:00" required style="width:100%;padding:8px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:12.5px;"></td>
    <td style="padding:6px;"><input type="time" data-field="end_time" value="12:00" required style="width:100%;padding:8px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:12.5px;"></td>
    <td style="padding:6px;"><input type="text" data-field="subject_name" value="" placeholder="Subject..." required style="width:100%;padding:8px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:12.5px;"></td>
    <td style="padding:6px;"><input type="text" data-field="room" value="Main Exam Hall" placeholder="Exam Hall A..." required style="width:100%;padding:8px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:12.5px;"></td>
    <td style="padding:6px;"><input type="number" data-field="total_marks" value="100" placeholder="100" required style="width:90px;padding:8px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:12.5px;"></td>
    <td style="padding:6px;"><input type="text" data-field="syllabus_coverage" value="" placeholder="Chapters..." style="width:100%;padding:8px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:12.5px;"></td>
    <td style="padding:6px;text-align:center;"><button type="button" class="btn-mini danger" onclick="removeExamGridRow(this)" style="padding:6px 10px;">&times;</button></td>
  `;
  tbody.appendChild(tr);
}

function removeExamGridRow(btn) {
  const tr = btn.closest('tr');
  if (tr) tr.remove();
}

function submitExamGridForm(e, secId) {
  e.preventDefault();
  const rows = document.querySelectorAll('#examGridTable tbody tr');
  const gridData = [];

  rows.forEach(tr => {
    const title = tr.querySelector('[data-field="exam_title"]')?.value.trim() || '';
    const date  = tr.querySelector('[data-field="exam_date"]')?.value.trim() || '';
    const st    = tr.querySelector('[data-field="start_time"]')?.value.trim() || '09:00';
    const et    = tr.querySelector('[data-field="end_time"]')?.value.trim() || '12:00';
    const sub   = tr.querySelector('[data-field="subject_name"]')?.value.trim() || '';
    const room  = tr.querySelector('[data-field="room"]')?.value.trim() || 'Main Exam Hall';
    const marks = parseInt(tr.querySelector('[data-field="total_marks"]')?.value || '100', 10);
    const syll  = tr.querySelector('[data-field="syllabus_coverage"]')?.value.trim() || '';

    if (sub && date) {
      gridData.push({
        exam_title: title,
        exam_date: date,
        start_time: st,
        end_time: et,
        subject_name: sub,
        room: room,
        total_marks: marks,
        syllabus_coverage: syll
      });
    }
  });

  const form = document.createElement('form');
  form.method = 'POST'; form.action = 'admin.php';
  form.innerHTML = `
    <input type="hidden" name="action" value="save_exam_datesheet">
    <input type="hidden" name="section_id" value="${secId}">
    <input type="hidden" name="grid_json" value="${esc(JSON.stringify(gridData))}">
  `;
  document.body.appendChild(form); form.submit();
}

function deleteExamDateSheetEntry(id) {
  if (!confirm('Permanently delete this scheduled exam date sheet entry?')) return;
  const form = document.createElement('form');
  form.method = 'POST'; form.action = 'admin.php';
  form.innerHTML = `<input type="hidden" name="action" value="delete_exam_datesheet"><input type="hidden" name="exam_id" value="${id}">`;
  document.body.appendChild(form); form.submit();
}

function filterGlobalTestScheduleTable() {
  const secVal = document.getElementById('global_test_filter_section')?.value || '';
  const dateMode = document.getElementById('global_test_filter_date')?.value || 'all';
  const query = document.getElementById('global_test_search_input')?.value.toLowerCase().trim() || '';

  const rows = document.querySelectorAll('#globalTestScheduleTable tbody tr');
  const now = new Date();
  const curMonth = now.getMonth();
  const curYear = now.getFullYear();

  let visibleCount = 0;

  rows.forEach(r => {
    const secId = r.dataset.secId || '';
    const dateStr = r.dataset.date || '';
    const searchKey = r.dataset.search || '';

    const matchSec = !secVal || secId === secVal;
    const matchSearch = !query || searchKey.includes(query);

    let matchDate = true;
    if (dateStr) {
      const d = new Date(dateStr);
      if (dateMode === 'current_month') {
        matchDate = d.getMonth() === curMonth && d.getFullYear() === curYear;
      } else if (dateMode === 'next_month') {
        const nextMonth = (curMonth + 1) % 12;
        const nextYear = curMonth === 11 ? curYear + 1 : curYear;
        matchDate = d.getMonth() === nextMonth && d.getFullYear() === nextYear;
      }
    }

    if (matchSec && matchSearch && matchDate) {
      r.style.display = '';
      visibleCount++;
    } else {
      r.style.display = 'none';
    }
  });

  const countEl = document.getElementById('globalTestCount');
  if (countEl) countEl.innerText = visibleCount;
}

// --- SCHEME OF STUDIES MODALS & MATRIX FILTERS ---
function viewClassSchemeOfStudies(secId) {
  const sec = sections.find(s => s.id === secId);
  if (!sec) return;

  const secSchemes = schemeOfStudies.filter(sos => sos.sectionId === secId);

  let subjectCols = ['Physics', 'Chemistry', 'Maths', 'Urdu', 'English', 'Pst/Isl'];

  const existingSubs = Array.from(new Set(secSchemes.map(s => s.subjectName)));
  if (existingSubs.length > 0) {
    existingSubs.forEach(sub => {
      if (!subjectCols.includes(sub)) subjectCols.push(sub);
    });
  }

  const datesMap = {};
  secSchemes.forEach(s => {
    if (!datesMap[s.studyDate]) {
      datesMap[s.studyDate] = { dayName: s.dayName, topics: {} };
    }
    datesMap[s.studyDate].topics[s.subjectName] = s.topicTitle;
  });

  const sortedDates = Object.keys(datesMap).sort();

  let thHTML = subjectCols.map(s => `<th style="padding:10px;min-width:140px;">${esc(s)}</th>`).join('');

  let rowsHTML = sortedDates.map(dateStr => {
    const item = datesMap[dateStr];
    const formattedDate = new Date(dateStr).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: '2-digit', year: 'numeric' });
    
    let searchKeyParts = [dateStr, formattedDate, item.dayName];
    subjectCols.forEach(sub => {
      if (item.topics[sub]) searchKeyParts.push(item.topics[sub]);
    });
    const searchKey = searchKeyParts.join(' ').toLowerCase();

    const cellHTML = subjectCols.map(sub => {
      const top = item.topics[sub] || '-';
      return `<td style="white-space:normal;line-height:1.4;font-size:12px;color:${top === '-' ? 'var(--slate)' : '#fff'};">${esc(top)}</td>`;
    }).join('');

    return `
      <tr data-search="${esc(searchKey)}">
        <td class="mono" style="color:var(--gold-soft);font-weight:700;white-space:nowrap;background:rgba(255,255,255,0.02);">${esc(formattedDate)}</td>
        ${cellHTML}
      </tr>
    `;
  }).join('');

  if (!sortedDates.length) {
    rowsHTML = `<tr><td colspan="${subjectCols.length + 1}" style="text-align:center;color:var(--slate);padding:24px;">No scheme of studies mapped for Class ${esc(sec.classYear)} — ${esc(sec.name)} yet. Click "Setup / Edit Grid" to map daily course syllabus.</td></tr>`;
  }

  openModal(`
    <div class="modal-head">
      <div>
        <h3 style="margin:0;">Scheme of Studies Matrix: Class ${esc(sec.classYear)} — ${esc(sec.name)}</h3>
        <p style="font-size:12px;color:var(--slate);margin-top:2px;">Daily subject-by-subject syllabus coverage breakdown.</p>
      </div>
      <button class="modal-close" onclick="closeModal()">&times;</button>
    </div>

    <div style="margin-bottom:12px;display:flex;justify-content:space-between;align-items:center;">
      <div style="font-size:13px;color:var(--gold-soft);font-weight:700;">
        ${sortedDates.length} Date Row(s) Mapped
      </div>
      <div style="display:flex;gap:8px;">
        <button type="button" class="btn-add" onclick="exportScheduleToExcel('scheme_of_studies', ${sec.id})" style="font-size:12px;padding:6px 12px;background:rgba(201,162,75,0.18);color:var(--gold);border:1px solid rgba(201,162,75,0.4);">📊 Export Excel</button>
        <button type="button" class="btn-add" onclick="openSectionSchemeGridForm(${sec.id})" style="font-size:12px;padding:6px 12px;background:var(--gold);color:var(--navy-deep);font-weight:700;">✏️ Setup / Edit Grid</button>
        <button type="button" class="btn-add" onclick="openImportModal('scheme_of_studies', ${sec.id})" style="font-size:12px;padding:6px 12px;background:rgba(255,255,255,0.08);color:#fff;border:1px solid var(--line);">📥 Import Excel</button>
        <button type="button" class="btn-add" onclick="clearScheduleData('clear_scheme_of_studies', ${sec.id}, 'Scheme of Studies')" style="font-size:12px;padding:6px 12px;background:rgba(235,87,87,0.18);color:#ff9b9b;border:1px solid rgba(235,87,87,0.4);">🗑️ Clear Scheme</button>
      </div>
    </div>

    <div class="field" style="margin-bottom:14px;">
      <input type="text" id="modal_scheme_search_input" onkeyup="filterModalSchemeTable()" placeholder="🔍 Filter scheme by Date (e.g. Sep 01), Subject (e.g. Physics), or Topic (e.g. Coulomb, Organic)..." style="width:100%;padding:9px 12px;background:rgba(0,0,0,0.3);border:1px solid var(--line);border-radius:8px;color:#fff;font-size:13px;">
    </div>

    <div style="max-height:420px;overflow:auto;border:1px solid var(--line);border-radius:10px;background:rgba(0,0,0,0.3);">
      <table id="modalSchemeTable" style="width:100%;font-size:12px;border-collapse:collapse;">
        <thead>
          <tr style="background:rgba(255,255,255,0.05);text-align:left;">
            <th style="padding:10px;white-space:nowrap;">Day &amp; Date</th>
            ${thHTML}
          </tr>
        </thead>
        <tbody>
          ${rowsHTML}
        </tbody>
      </table>
    </div>

    <div class="modal-actions" style="margin-top:20px;">
      <button type="button" class="cancel-btn" onclick="closeModal()">Close</button>
    </div>
  `);
}

function filterModalSchemeTable() {
  const query = document.getElementById('modal_scheme_search_input')?.value.toLowerCase().trim() || '';
  const rows = document.querySelectorAll('#modalSchemeTable tbody tr');
  rows.forEach(r => {
    const searchKey = r.dataset.search || '';
    if (!query || searchKey.includes(query)) {
      r.style.display = '';
    } else {
      r.style.display = 'none';
    }
  });
}

function openSectionSchemeGridForm(secId) {
  const sec = sections.find(s => s.id === secId);
  if (!sec) return;

  const secSchemes = schemeOfStudies.filter(sos => sos.sectionId === secId);
  let subjectCols = ['Physics', 'Chemistry', 'Maths', 'Urdu', 'English', 'Pst/Isl'];

  const existingSubs = Array.from(new Set(secSchemes.map(s => s.subjectName)));
  if (existingSubs.length > 0) {
    existingSubs.forEach(sub => {
      if (!subjectCols.includes(sub)) subjectCols.push(sub);
    });
  }

  const datesMap = {};
  secSchemes.forEach(s => {
    if (!datesMap[s.studyDate]) {
      datesMap[s.studyDate] = {};
    }
    datesMap[s.studyDate][s.subjectName] = s.topicTitle;
  });

  let sortedDates = Object.keys(datesMap).sort();
  if (!sortedDates.length) {
    sortedDates = [new Date().toISOString().split('T')[0]];
  }

  let thHTML = subjectCols.map(s => `<th style="padding:10px;min-width:140px;">${esc(s)}</th>`).join('');

  let rowsHTML = sortedDates.map((dateStr, rowIndex) => {
    const topicsMap = datesMap[dateStr] || {};
    const cells = subjectCols.map(sub => {
      const top = topicsMap[sub] || '';
      return `<td style="padding:4px;"><input type="text" name="grid_topics[${rowIndex}][${esc(sub)}]" value="${esc(top)}" placeholder="Topic..." style="width:100%;padding:6px 8px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:12px;"></td>`;
    }).join('');

    return `
      <tr>
        <td style="padding:4px;width:140px;"><input type="date" name="grid_dates[]" value="${dateStr}" required style="width:100%;padding:6px 8px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:12px;"></td>
        ${cells}
        <td style="padding:4px;text-align:center;"><button type="button" class="btn-mini danger" onclick="removeSchemeGridRow(this)" style="padding:5px 8px;">&times;</button></td>
      </tr>
    `;
  }).join('');

  openModal(`
    <div class="modal-head">
      <div>
        <h3 style="margin:0;">Edit Scheme of Studies Grid: Class ${esc(sec.classYear)} — ${esc(sec.name)}</h3>
        <p style="font-size:12px;color:var(--slate);margin-top:2px;">Manually type course syllabus topics directly inside subject cells for each date.</p>
      </div>
      <button class="modal-close" onclick="closeModal()">&times;</button>
    </div>

    <form class="panel" method="post" action="admin.php">
      <input type="hidden" name="action" value="save_section_scheme_grid">
      <input type="hidden" name="section_id" value="${sec.id}">

      <div style="max-height:420px;overflow:auto;border:1px solid var(--line);border-radius:10px;background:rgba(0,0,0,0.3);margin-bottom:14px;">
        <table id="schemeGridTable" style="width:100%;font-size:12px;border-collapse:collapse;">
          <thead>
            <tr style="background:rgba(255,255,255,0.05);text-align:left;">
              <th style="padding:10px;width:140px;">Day &amp; Date</th>
              ${thHTML}
              <th style="padding:10px;width:50px;text-align:center;">Del</th>
            </tr>
          </thead>
          <tbody>
            ${rowsHTML}
          </tbody>
        </table>
      </div>

      <div style="margin-bottom:16px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <div style="display:flex;gap:8px;">
          <button type="button" class="btn-add" onclick="addSchemeGridRow()" style="font-size:12px;padding:8px 14px;background:rgba(255,255,255,0.08);color:#fff;border:1px solid var(--line);">
            + Add Date Row to Scheme Grid
          </button>
          <button type="button" class="btn-add" onclick="exportScheduleToExcel('scheme_of_studies', ${sec.id})" style="font-size:12px;padding:8px 14px;background:rgba(201,162,75,0.18);color:var(--gold);border:1px solid rgba(201,162,75,0.4);">
            📊 Export Excel
          </button>
          <button type="button" class="btn-add" onclick="clearScheduleData('clear_scheme_of_studies', ${sec.id}, 'Scheme of Studies')" style="font-size:12px;padding:8px 14px;background:rgba(235,87,87,0.18);color:#ff9b9b;border:1px solid rgba(235,87,87,0.4);">
            🗑️ Clear Scheme
          </button>
        </div>
        <span style="font-size:11.5px;color:var(--slate);">Type into subject cells to define daily course coverage</span>
      </div>

      <div class="modal-actions">
        <button type="submit" class="submit-btn" style="background:var(--gold);color:var(--navy-deep);font-weight:700;">💾 Save Scheme of Studies Grid</button>
        <button type="button" class="cancel-btn" onclick="closeModal()">Cancel</button>
      </div>
    </form>
  `);
}

function addSchemeGridRow() {
  const tbody = document.querySelector('#schemeGridTable tbody');
  if (!tbody) return;
  const rowIndex = tbody.querySelectorAll('tr').length;
  const today = new Date().toISOString().split('T')[0];
  const subjectCols = ['Physics', 'Chemistry', 'Maths', 'Urdu', 'English', 'Pst/Isl'];

  const cells = subjectCols.map(sub => `
    <td style="padding:4px;"><input type="text" name="grid_topics[${rowIndex}][${esc(sub)}]" value="" placeholder="Topic..." style="width:100%;padding:6px 8px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:12px;"></td>
  `).join('');

  const tr = document.createElement('tr');
  tr.innerHTML = `
    <td style="padding:4px;width:140px;"><input type="date" name="grid_dates[]" value="${today}" required style="width:100%;padding:6px 8px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:6px;color:#fff;font-size:12px;"></td>
    ${cells}
    <td style="padding:4px;text-align:center;"><button type="button" class="btn-mini danger" onclick="removeSchemeGridRow(this)" style="padding:5px 8px;">&times;</button></td>
  `;
  tbody.appendChild(tr);
}

function removeSchemeGridRow(btn) {
  const tr = btn.closest('tr');
  if (tr) tr.remove();
}

// Restore active tab if flash set
<?php if (isset($flash['tab'])): ?>
switchTab('<?= $flash['tab'] ?>');
<?php endif; ?>

function openPromoteAdminModal(){
  const facOpts = faculty.length ? faculty.map(f => `<option value="${f.id}">${esc(f.name)} (${esc(f.email)})</option>`).join('') : '<option value="">No faculty members available</option>';
  openModal(`
    <div class="modal-head"><h3>Promote Faculty Member to Admin</h3><button class="modal-close" onclick="closeModal()">&times;</button></div>
    <form class="panel" method="post" action="admin.php">
      <input type="hidden" name="action" value="promote_faculty_admin">
      <p style="font-size:13px;color:var(--slate);margin-bottom:16px;">Select an existing Faculty member to grant Administrator privileges. Their underlying Faculty identity and records will remain completely intact.</p>
      <div class="field" style="margin-bottom:20px;">
        <label style="font-size:12px;font-weight:700;color:var(--gold-soft);text-transform:uppercase;">Select Faculty Member</label>
        <select name="faculty_id" required style="width:100%;padding:10px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:8px;color:#fff;">${facOpts}</select>
      </div>
      <div class="modal-actions">
        <button type="submit" class="submit-btn">Promote to Admin</button>
        <button type="button" class="cancel-btn" onclick="closeModal()">Cancel</button>
      </div>
    </form>
  `);
}

// --- EXCEL / CSV BATCH IMPORT SYSTEM ---
const SAMPLE_TEMPLATES = {
  students: {
    filename: "students_import_template.xlsx",
    headers: ["Name", "Email", "Phone", "CNIC", "Roll No", "Section", "Guardian Phone"],
    sample: [
      ["Zain Ahmed", "zain.ahmed@student.horizon.edu.pk", "0300-1122334", "37405-1234567-1", "STD-0101", "XI Pre-Engineering A", "0300-9988776"],
      ["Fatima Noor", "fatima.noor@student.horizon.edu.pk", "0312-4455667", "37405-7654321-2", "STD-0102", "XI Pre-Medical A", "0312-8877665"]
    ]
  },
  faculty: {
    filename: "faculty_import_template.xlsx",
    headers: ["Name", "Email", "Phone", "Qualification"],
    sample: [
      ["Dr. Usman Khan", "usman.khan@faculty.horizon.edu.pk", "0333-5544332", "Ph.D. Computer Science"],
      ["Prof. Ayesha Siddiqui", "ayesha.siddiqui@faculty.horizon.edu.pk", "0345-6677889", "M.Phil Physics"]
    ]
  },
  timetable: {
    filename: "timetable_import_template.xlsx",
    headers: ["Day", "8:00–8:45", "8:45–9:30", "9:30–10:15", "10:15–10:45", "10:45–11:30", "11:30–12:15", "12:15–1:00", "Room", "Section"],
    sample: [
      ["Monday", "Physics", "Chemistry", "Mathematics", "Break", "English", "Urdu", "Islamiat", "Room 101", "XII Pre-Medical A"],
      ["Tuesday", "Biology", "Physics", "Chemistry", "Break", "English", "Computer", "Pak Studies", "Room 101", "XII Pre-Medical A"],
      ["Wednesday", "Mathematics", "Physics", "Chemistry", "Break", "English", "Urdu", "Islamiat", "Room 101", "XII Pre-Medical A"],
      ["Thursday", "Physics", "Chemistry", "Mathematics", "Break", "English", "Urdu", "Islamiat", "Room 101", "XII Pre-Medical A"],
      ["Friday", "Physics", "Chemistry", "Mathematics", "Break", "English", "Urdu", "Islamiat", "Room 101", "XII Pre-Medical A"],
      ["Saturday", "Physics", "Chemistry", "Mathematics", "Break", "English", "Urdu", "Islamiat", "Room 101", "XII Pre-Medical A"]
    ]
  },
  test_schedule: {
    filename: "test_schedule_import_template.xlsx",
    headers: ["Date", "Subject", "Syllabus", "Section"],
    sample: [
      ["2026-09-15", "Physics", "Chapter 1: Vectors & Equilibrium", "XII Pre-Medical A"],
      ["2026-09-16", "Chemistry", "Unit 3: Organic Reactions & Mechanisms", "XII Pre-Medical A"],
      ["2026-09-17", "Mathematics", "Chapter 2: Functions & Limits", "XII Pre-Medical A"],
      ["2026-09-18", "Biology", "Chapter 4: Cell Biology & Genetics", "XII Pre-Medical A"],
      ["2026-09-19", "English", "Unit 1: Prose Reading & Essay Writing", "XII Pre-Medical A"]
    ]
  },
  parents: {
    filename: "parents_import_template.xlsx",
    headers: ["Name", "Email", "Phone", "CNIC", "Occupation", "Address"],
    sample: [
      ["Tariq Ahmed", "tariq.ahmed@parent.horizon.edu.pk", "0300-9988776", "37405-9988776-1", "Engineer", "House 123, Sector F-8, Islamabad"],
      ["Noor Muhammad", "noor.m@parent.horizon.edu.pk", "0312-8877665", "37405-8877665-2", "Doctor", "Street 45, G-9/2, Islamabad"]
    ]
  },
  sections: {
    filename: "sections_import_template.xlsx",
    headers: ["Name", "Class Year", "Group", "Capacity"],
    sample: [
      ["XI Pre-Engineering B", "XI", "Pre-Engineering", 40],
      ["XII Computer Science A", "XII", "Computer Science", 45]
    ]
  },
  activities: {
    filename: "activities_import_template.xlsx",
    headers: ["Title", "Category", "Description", "Date", "Start Time", "End Time", "Venue", "Organizer", "Status"],
    sample: [
      ["Annual Coding Competition", "Academic", "Inter-class programming contest", "2026-09-15", "09:00", "14:00", "Main Auditorium", "CS Department", "Scheduled"]
    ]
  },
  scheme_of_studies: {
    filename: "scheme_of_studies_import_template.xlsx",
    headers: ["Day & Date", "Physics", "Chemistry", "Maths", "Urdu", "English", "Pst/Isl"],
    sample: [
      ["Tue, Sep 01", "Coulomb's Law & Electric Field", "Organic Nomenclature & Functional Groups", "Functions & Types of Mapping", "Munaqib-e-Umar bin Abdul Aziz", "The Dying Sun (Reading & Vocab)", "Ideology of Pakistan"],
      ["Wed, Sep 02", "Gauss's Law & Applications", "Alkanes & Free Radical Substitution", "Limits & Continuity Theorems", "Tashkeel-e-Pakistan", "Using the Scientific Method", "Foreign Policy of Pakistan"],
      ["Thu, Sep 03", "Electric Potential & Capacitors", "Alkenes & Electrophilic Addition", "Derivatives using First Principle", "Nawab Mohsin-ul-Mulk", "Boys Who Fail in College", "Initial Problems of 1947"],
      ["Fri, Sep 04", "Resistors in Series & Parallel", "Aromaticity & Benzene Reactions", "Power Rule & Product Rule", "Ghazal 1: Mir Taqi Mir", "End of Term", "Economic Resources of Pakistan"],
      ["Sat, Sep 05", "Kirchhoff's Laws & Wheatstone Bridge", "Alkyl Halides & Nucleophilic Substitution", "Chain Rule & Implicit Differentiation", "Ghazal 2: Mirza Ghalib", "On Destroying Books", "Constitution of 1956 & 1962"]
    ]
  }
};

function downloadSampleTemplate(type) {
  const tmpl = SAMPLE_TEMPLATES[type];
  if (!tmpl) return;
  const wsData = [tmpl.headers, ...tmpl.sample];
  const ws = XLSX.utils.aoa_to_sheet(wsData);
  const wb = XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(wb, ws, "Import Template");
  XLSX.writeFile(wb, tmpl.filename);
}

let parsedImportRows = [];

function openImportModal(type, targetSecId) {
  const titles = {
    students: "Students & Admissions",
    faculty: "Faculty Directory",
    timetable: "Class Timetable",
    test_schedule: "Test & Exam Schedule",
    scheme_of_studies: "Scheme of Studies",
    parents: "Parents & Guardians",
    sections: "Class Sections",
    activities: "College Events & Activities"
  };

  const title = titles[type] || "Data";
  parsedImportRows = [];

  openModal(`
    <div class="modal-head">
      <h3>Import ${title} via Excel / CSV</h3>
      <button class="modal-close" onclick="closeModal()">&times;</button>
    </div>
    <div style="margin-bottom:16px;display:flex;justify-content:space-between;align-items:center;background:rgba(201,162,75,0.08);padding:12px 16px;border-radius:10px;border:1px solid var(--line);">
      <div>
        <div style="font-size:13px;font-weight:700;color:var(--gold-soft);">Need a sample file format?</div>
        <div style="font-size:11.5px;color:var(--slate);">Download our pre-formatted template with exact column headers.</div>
      </div>
      <button type="button" class="btn-mini" onclick="downloadSampleTemplate('${type}')" style="display:inline-flex;align-items:center;gap:5px;background:var(--gold);color:var(--navy-deep);font-weight:700;">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        Download Template
      </button>
    </div>

    <form class="panel" id="importForm" method="post" action="admin.php" onsubmit="return submitImportForm(event)">
      <input type="hidden" name="action" value="import_excel">
      <input type="hidden" name="import_type" value="${type}">
      <input type="hidden" name="import_json" id="importJsonInput" value="">

      ${type === 'timetable' || type === 'test_schedule' || type === 'scheme_of_studies' ? `
      <div class="field" style="margin-bottom:16px;">
        <label style="font-size:12px;font-weight:700;color:var(--gold-soft);text-transform:uppercase;">Target Class / Section for ${type === 'timetable' ? 'Timetable' : (type === 'test_schedule' ? 'Test Schedule' : 'Scheme of Studies')}</label>
        <select name="import_target_section_id" style="width:100%;padding:10px;background:rgba(0,0,0,0.4);border:1px solid var(--line);border-radius:8px;color:#fff;font-size:13px;">
          <option value="0">-- Detect Section Name from Excel File --</option>
          ${sections.map(s => `<option value="${s.id}" ${targetSecId === s.id ? 'selected' : ''}>Class ${esc(s.classYear)} — ${esc(s.name)} (${esc(s.group)})</option>`).join('')}
        </select>
      </div>
      ` : ''}

      <div class="field">
        <label>Upload Excel / CSV File (.xlsx, .xls, .csv)</label>
        <input type="file" id="excelFileInput" accept=".xlsx, .xls, .csv" required onchange="handleExcelFileSelect(event, '${type}')" style="padding:8px;background:rgba(0,0,0,0.3);border:1px solid var(--line);border-radius:8px;color:#fff;width:100%;">
      </div>

      <div id="importPreviewArea" style="display:none;margin-top:16px;">
        <div style="font-size:13px;font-weight:700;color:#fff;margin-bottom:8px;display:flex;justify-content:space-between;align-items:center;">
          <span>Parsed Records Preview (<span id="parsedRowCount">0</span> rows)</span>
          <span id="previewStatusBadge" class="pill good">✓ File Parsed</span>
        </div>
        <div style="max-height:220px;overflow:auto;border:1px solid var(--line);border-radius:8px;background:rgba(0,0,0,0.3);">
          <table id="importPreviewTable" style="font-size:12px;width:100%;">
            <thead></thead>
            <tbody></tbody>
          </table>
        </div>
      </div>

      <div class="modal-actions" style="margin-top:20px;">
        <button type="submit" id="importSubmitBtn" class="submit-btn" disabled style="opacity:0.5;cursor:not-allowed;">Confirm & Import Records</button>
        <button type="button" class="cancel-btn" onclick="closeModal()">Cancel</button>
      </div>
    </form>
  `);
}

function handleExcelFileSelect(event, type) {
  const file = event.target.files[0];
  if (!file) return;

  const reader = new FileReader();
  reader.onload = function(e) {
    try {
      const data = new Uint8Array(e.target.result);
      const workbook = XLSX.read(data, { type: 'array' });
      const firstSheetName = workbook.SheetNames[0];
      const worksheet = workbook.Sheets[firstSheetName];
      const rows = XLSX.utils.sheet_to_json(worksheet, { defval: "" });

      if (!rows || !rows.length) {
        alert("The selected file is empty or could not be parsed.");
        return;
      }

      parsedImportRows = rows;
      document.getElementById('importJsonInput').value = JSON.stringify(rows);

      // Render Preview
      const previewArea = document.getElementById('importPreviewArea');
      const table = document.getElementById('importPreviewTable');
      const rowCountEl = document.getElementById('parsedRowCount');
      const submitBtn = document.getElementById('importSubmitBtn');

      rowCountEl.innerText = rows.length;
      previewArea.style.display = 'block';

      const headers = Object.keys(rows[0]);
      let thHTML = "<tr>" + headers.map(h => `<th style="padding:8px 10px;text-align:left;border-bottom:1px solid var(--line);">${esc(h)}</th>`).join('') + "</tr>";
      table.querySelector('thead').innerHTML = thHTML;

      let tbodyHTML = rows.slice(0, 8).map(r => {
        return "<tr>" + headers.map(h => `<td style="padding:6px 10px;border-bottom:1px solid rgba(255,255,255,0.05);">${esc(r[h])}</td>`).join('') + "</tr>";
      }).join('');

      if (rows.length > 8) {
        tbodyHTML += `<tr><td colspan="${headers.length}" style="text-align:center;color:var(--slate);font-style:italic;padding:8px;">... and ${rows.length - 8} more rows</td></tr>`;
      }

      table.querySelector('tbody').innerHTML = tbodyHTML;

      submitBtn.disabled = false;
      submitBtn.style.opacity = '1';
      submitBtn.style.cursor = 'pointer';

    } catch (err) {
      alert("Error reading file: " + err.message);
    }
  };
  reader.readAsArrayBuffer(file);
}

function submitImportForm(event) {
  if (!parsedImportRows || !parsedImportRows.length) {
    alert("Please select a valid Excel or CSV file first.");
    return false;
  }
  return true;
}

</script>
</body>
</html>
