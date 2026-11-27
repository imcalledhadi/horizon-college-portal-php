<?php
require 'db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

// Fetch all students for selector UI & switcher dropdown
$allStudentsList = $pdo->query(
    "SELECT s.id, s.name, s.roll_no, s.email, sec.name AS section_name, sec.class_year, g.name AS group_name
     FROM students s
     LEFT JOIN sections sec ON s.section_id = sec.id
     LEFT JOIN groups_lookup g ON sec.group_id = g.id
     ORDER BY s.roll_no ASC"
)->fetchAll();

require_once 'mailer.php';

$authError = '';
$authSuccess = '';
$showOtpView = false;
$otpEmail = '';

// Handle explicit switch/logout action
if (isset($_GET['action']) && ($_GET['action'] === 'logout' || $_GET['action'] === 'switch_student')) {
    $_SESSION = array();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    @session_destroy();
    header('Location: student.php');
    exit;
}

// Process Authentication (Login with Password)
if (isset($_POST['auth_action'])) {
    $authAction = $_POST['auth_action'];

    if ($authAction === 'login') {
        $identifier = trim($_POST['identifier'] ?? '');
        $pass       = $_POST['password'] ?? '';

        if (!empty($identifier)) {
            $stmt = $pdo->prepare(
                "SELECT s.id, s.roll_no, u.password_hash, u.id AS user_id 
                 FROM students s 
                 JOIN users u ON s.user_id = u.id 
                 WHERE s.roll_no = :val OR s.email = :val OR u.email = :val LIMIT 1"
            );
            $stmt->execute([':val' => $identifier]);
            $stRow = $stmt->fetch();

            if ($stRow && password_verify($pass, $stRow['password_hash'])) {
                $_SESSION['student_id'] = $stRow['id'];
                $_SESSION['student_roll'] = $stRow['roll_no'];
                $_SESSION['student_authenticated'] = true;
                header('Location: student.php');
                exit;
            } else {
                $authError = 'Invalid Roll No / Email or Password.';
            }
        } else {
            $authError = 'Please enter your Roll No or Email.';
        }
    } elseif ($authAction === 'forgot_request') {
        $email = trim($_POST['email'] ?? '');
        $stmt  = $pdo->prepare("SELECT s.*, u.full_name FROM students s JOIN users u ON s.user_id = u.id WHERE s.email = :e OR u.email = :e LIMIT 1");
        $stmt->execute([':e' => $email]);
        $stRow = $stmt->fetch();

        if ($stRow) {
            $otp = sprintf('%06d', random_int(100000, 999999));
            $exp = date('Y-m-d H:i:s', strtotime('+15 minutes'));
            $ins = $pdo->prepare("INSERT INTO password_resets (email, otp, expires_at) VALUES (:e, :o, :exp)");
            $ins->execute([':e' => $email, ':o' => $otp, ':exp' => $exp]);
            sendOTPEmail($email, $stRow['name'], $otp);
            $showOtpView = true;
            $otpEmail = $email;
            $authSuccess = 'OTP code sent to registered Student email.';
        } else {
            $authError = 'No Student account found with that email address.';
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
                $authSuccess = 'Student password updated successfully! You can now log in with your new password.';
            } else {
                $authError = 'Invalid or expired OTP code.';
                $showOtpView = true;
                $otpEmail = $email;
            }
        }
    }
}

$student = null;
if (!empty($_SESSION['student_id']) && !empty($_SESSION['student_authenticated'])) {
    $stmtSt = $pdo->prepare(
        "SELECT s.*, sec.name AS section_name, sec.class_year, sec.capacity,
                g.name AS group_name, u.email AS user_email, u.phone AS user_phone, u.password_hash,
                f.name AS class_teacher_name, f.email AS class_teacher_email, f.qualification AS class_teacher_qual
         FROM students s
         LEFT JOIN sections sec ON s.section_id = sec.id
         LEFT JOIN groups_lookup g ON sec.group_id = g.id
         LEFT JOIN users u ON s.user_id = u.id
         LEFT JOIN faculty f ON sec.teacher_id = f.id
         WHERE s.id = :sid"
    );
    $stmtSt->execute([':sid' => (int)$_SESSION['student_id']]);
    $student = $stmtSt->fetch();
}

// Render "Select Student" interface if no student is active
if (!$student) {
    unset($_SESSION['student_roll'], $_SESSION['student_id']);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Student — Horizon Intermediate College</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500;600&display=swap" rel="stylesheet">
    <style>
    :root{
      --navy:#0e1a32;--navy-deep:#09111f;--gold:#C9A24B;--gold-soft:#E9D9AE;
      --paper:#111420;--ink:#EDF0F7;--slate:#8facc8;--line:rgba(201,162,75,0.18);
      --glass-bg:rgba(255,255,255,0.07);--glass-border:rgba(201,162,75,0.22);
      --glass-shadow:0 8px 32px rgba(0,0,0,0.5);
    }
    *{box-sizing:border-box;margin:0;padding:0;}
    body{
      font-family:'Plus Jakarta Sans',sans-serif;
      background:
        radial-gradient(ellipse 80% 60% at 15% 10%,#0d3a6e 0%,transparent 50%),
        radial-gradient(ellipse 60% 50% at 85% 20%,#0a4a5a 0%,transparent 45%),
        radial-gradient(ellipse 70% 55% at 50% 85%,#163050 0%,transparent 50%),
        linear-gradient(160deg,#050c1a 0%,#071320 40%,#080f1e 70%,#040a16 100%);
      background-attachment:fixed;
      color:var(--ink);
      min-height:100vh;
      display:flex;
      flex-direction:column;
      align-items:center;
      justify-content:center;
      padding:24px;
    }
    .header-nav{position:absolute;top:24px;left:32px;right:32px;display:flex;justify-content:space-between;align-items:center;}
    .brand-link{display:flex;align-items:center;gap:12px;text-decoration:none;color:inherit;}
    .seal{width:38px;height:38px;}
    .brand-text h1{font-family:'Lora',serif;font-size:15px;font-weight:600;}
    .brand-text p{font-size:10.5px;color:var(--gold-soft);letter-spacing:1.4px;text-transform:uppercase;}
    .back-home{color:var(--slate);text-decoration:none;font-size:13.5px;font-weight:500;padding:8px 14px;border-radius:8px;border:1px solid var(--line);transition:all .15s;}
    .back-home:hover{background:rgba(255,255,255,0.06);color:#fff;}
    
    .selector-card{
      max-width:540px;width:100%;
      background:var(--glass-bg);
      border:1px solid var(--glass-border);
      border-radius:18px;
      padding:36px 32px;
      box-shadow:var(--glass-shadow);
      backdrop-filter:blur(16px);
      margin-top:60px;
    }
    .selector-title{font-family:'Lora',serif;font-size:24px;font-weight:700;color:#fff;margin-bottom:8px;text-align:center;}
    .selector-subtitle{font-size:14px;color:var(--slate);text-align:center;margin-bottom:28px;line-height:1.5;}
    .field{display:flex;flex-direction:column;gap:8px;margin-bottom:24px;}
    .field label{font-size:12px;font-weight:700;color:var(--gold-soft);text-transform:uppercase;letter-spacing:.8px;}
    .field select{
      padding:14px 16px;
      border:1px solid var(--glass-border);
      border-radius:10px;
      font-size:15px;
      background:var(--paper);
      color:var(--ink);
      cursor:pointer;
      outline:none;
      transition:border-color .15s;
    }
    .field select:focus{border-color:var(--gold);}
    .btn-submit{
      width:100%;
      padding:14px;
      border-radius:10px;
      border:none;
      background:var(--gold);
      color:var(--navy-deep);
      font-size:15px;
      font-weight:700;
      cursor:pointer;
      transition:background .15s,transform .15s;
    }
    .btn-submit:hover{background:#D9B76A;transform:translateY(-1px);}
    
    .grid-title{font-size:12px;text-transform:uppercase;letter-spacing:1px;color:var(--slate);margin:32px 0 16px;font-weight:700;text-align:center;}
    .student-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:14px;width:100%;max-width:820px;}
    .student-card{
      background:rgba(255,255,255,0.04);
      border:1px solid var(--line);
      border-radius:12px;
      padding:16px 18px;
      text-decoration:none;
      color:inherit;
      transition:all .18s ease;
      display:flex;
      align-items:center;
      gap:14px;
    }
    .student-card:hover{
      border-color:var(--gold);
      background:rgba(201,162,75,0.1);
      transform:translateY(-2px);
    }
    .st-avatar{
      width:42px;height:42px;border-radius:50%;
      background:linear-gradient(135deg,#DDBB70,var(--gold));
      color:var(--navy-deep);display:flex;align-items:center;justify-content:center;
      font-family:'Lora',serif;font-weight:700;font-size:15px;flex-shrink:0;
    }
    .st-name{font-size:14.5px;font-weight:600;color:#fff;}
    .st-sub{font-size:12px;color:var(--slate);margin-top:2px;}
    </style>
    </head>
    <body>
    <header class="header-nav">
      <a class="brand-link" href="index.php">
        <svg class="seal" viewBox="0 0 48 48">
          <circle cx="24" cy="24" r="22" fill="none" stroke="#C9A24B" stroke-width="1.6"/>
          <circle cx="24" cy="24" r="17" fill="none" stroke="#C9A24B" stroke-width="1"/>
          <path d="M24 12 L34 18 L34 30 L24 36 L14 30 L14 18 Z" fill="none" stroke="#EDEFF5" stroke-width="1.3"/>
          <text x="24" y="27" text-anchor="middle" font-family="Lora,serif" font-size="11" font-weight="700" fill="#EDEFF5">HC</text>
        </svg>
        <div class="brand-text">
          <h1>Horizon Intermediate College</h1>
          <p>Student Portal</p>
        </div>
      </a>
      <a class="back-home" href="index.php">&#8592; Back to Main Site</a>
    </header>

    <div class="selector-card">
      <?php if ($authError): ?><div style="background:rgba(235,87,87,0.18);border:1px solid rgba(235,87,87,0.4);color:#ff9b9b;padding:12px;border-radius:8px;font-size:13px;margin-bottom:20px;"><?= htmlspecialchars($authError) ?></div><?php endif; ?>
      <?php if ($authSuccess): ?><div style="background:rgba(111,190,140,0.18);border:1px solid rgba(111,190,140,0.4);color:#6FBE8C;padding:12px;border-radius:8px;font-size:13px;margin-bottom:20px;"><?= htmlspecialchars($authSuccess) ?></div><?php endif; ?>

      <?php if ($showOtpView): ?>
        <h2 class="selector-title">Reset Student Password</h2>
        <p class="selector-subtitle">Enter the 6-digit OTP code sent to <?= htmlspecialchars($otpEmail) ?> and set your new password.</p>
        <form method="post" action="student.php">
          <input type="hidden" name="auth_action" value="forgot_verify">
          <input type="hidden" name="email" value="<?= htmlspecialchars($otpEmail) ?>">
          <div class="field">
            <label>6-Digit OTP Code</label>
            <input type="text" name="otp" placeholder="123456" maxlength="6" required style="letter-spacing:4px;font-size:18px;text-align:center;padding:12px;background:var(--paper);border:1px solid var(--glass-border);border-radius:8px;color:#fff;">
          </div>
          <div class="field">
            <label>New Password</label>
            <input type="password" name="new_password" required placeholder="At least 6 characters" style="padding:12px;background:var(--paper);border:1px solid var(--glass-border);border-radius:8px;color:#fff;">
          </div>
          <div class="field">
            <label>Confirm New Password</label>
            <input type="password" name="confirm_password" required placeholder="Re-enter new password" style="padding:12px;background:var(--paper);border:1px solid var(--glass-border);border-radius:8px;color:#fff;">
          </div>
          <button type="submit" class="btn-submit">Reset Password &rarr;</button>
        </form>
        <div style="text-align:center;margin-top:18px;"><a href="student.php" style="color:var(--gold-soft);font-size:13px;text-decoration:none;">Back to Student Login</a></div>
      <?php elseif (isset($_GET['mode']) && $_GET['mode'] === 'forgot'): ?>
        <h2 class="selector-title">Forgot Student Password</h2>
        <p class="selector-subtitle">Enter your registered Student email address to receive a password reset OTP.</p>
        <form method="post" action="student.php">
          <input type="hidden" name="auth_action" value="forgot_request">
          <div class="field">
            <label>Registered Student Email</label>
            <input type="email" name="email" required placeholder="student@horizon.edu.pk" style="padding:12px;background:var(--paper);border:1px solid var(--glass-border);border-radius:8px;color:#fff;">
          </div>
          <button type="submit" class="btn-submit">Send OTP Code &rarr;</button>
        </form>
        <div style="text-align:center;margin-top:18px;"><a href="student.php" style="color:var(--gold-soft);font-size:13px;text-decoration:none;">Back to Student Login</a></div>
      <?php else: ?>
        <h2 class="selector-title">Student Portal Authentication</h2>
        <p class="selector-subtitle">Enter your Student Roll Number or Email and Password to access your Student Portal.</p>
        
        <form method="post" action="student.php">
          <input type="hidden" name="auth_action" value="login">
          <div class="field">
            <label for="identifier">Student Roll No or Email</label>
            <input type="text" name="identifier" id="st_identifier" required placeholder="e.g. HC-26-001 or student@horizon.edu.pk" style="padding:12px;background:var(--paper);border:1px solid var(--glass-border);border-radius:8px;color:#fff;">
          </div>

          <div class="field">
            <div style="display:flex;justify-content:space-between;align-items:center;">
              <label for="st_pass">Student Password</label>
              <a href="student.php?mode=forgot" style="font-size:12px;color:var(--slate);text-decoration:none;">Forgot Password?</a>
            </div>
            <input type="password" name="password" id="st_pass" required placeholder="Enter your password" style="padding:12px;background:var(--paper);border:1px solid var(--glass-border);border-radius:8px;color:#fff;">
          </div>

          <button type="submit" class="btn-submit">Log In &amp; Open Portal &rarr;</button>
        </form>
      <?php endif; ?>
    </div>

    <?php if (!$showOtpView && (!isset($_GET['mode']) || $_GET['mode'] !== 'forgot') && $allStudentsList): ?>
    <div class="grid-title">Or click your name to populate Roll No and enter password:</div>
    <div class="student-grid">
      <?php foreach ($allStudentsList as $sOpt): 
        $nParts = explode(' ', trim($sOpt['name']));
        $inits  = strtoupper(substr($nParts[0]??'S',0,1).(isset($nParts[count($nParts)-1])?substr($nParts[count($nParts)-1],0,1):''));
      ?>
        <a class="student-card" href="javascript:void(0)" onclick="selectStudentCard('<?= htmlspecialchars($sOpt['roll_no']) ?>')">
          <div class="st-avatar"><?= $inits ?></div>
          <div>
            <div class="st-name"><?= htmlspecialchars($sOpt['name']) ?></div>
            <div class="st-sub"><?= htmlspecialchars($sOpt['roll_no']) ?> · <?= htmlspecialchars($sOpt['section_name'] ?: 'Unassigned') ?></div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
    <script>
    function selectStudentCard(roll) {
      const inp = document.getElementById('st_identifier');
      if (inp) {
        inp.value = roll;
        document.getElementById('st_pass').focus();
      }
    }
    </script>
    <?php endif; ?>
    </body>
    </html>
    <?php
    exit;
}

$_SESSION['student_roll'] = $student['roll_no'];
$_SESSION['student_id']   = $student['id'];

$studentId = (int)$student['id'];
$sectionId = (int)$student['section_id'];

// ============================================================
// POST ACTION HANDLERS
// ============================================================
$flash = []; // ['tab' => 'profile', 'msg' => '...', 'type' => 'success|error']

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // --- Student Change Password ---
    if ($action === 'change_student_password' && $student) {
        $currPass = $_POST['current_password'] ?? '';
        $newPass  = $_POST['new_password'] ?? '';
        $confPass = $_POST['confirm_password'] ?? '';

        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = :uid");
        $stmt->execute([':uid' => $student['user_id']]);
        $currHash = $stmt->fetchColumn();

        if (!$currHash || !password_verify($currPass, $currHash)) {
            $flash = ['tab'=>'settings','msg'=>'Current password is incorrect.','type'=>'error'];
        } elseif (empty($newPass) || strlen($newPass) < 6) {
            $flash = ['tab'=>'settings','msg'=>'New password must be at least 6 characters.','type'=>'error'];
        } elseif ($newPass !== $confPass) {
            $flash = ['tab'=>'settings','msg'=>'New password and confirm password do not match.','type'=>'error'];
        } else {
            $newHash = password_hash($newPass, PASSWORD_DEFAULT);
            $upd = $pdo->prepare("UPDATE users SET password_hash = :h WHERE id = :uid");
            $upd->execute([':h' => $newHash, ':uid' => $student['user_id']]);
            $flash = ['tab'=>'settings','msg'=>'Student password updated successfully. The new password works immediately.','type'=>'success'];
        }
    }
    $action = $_POST['action'];

    // --- Update Student Profile ---
    if ($action === 'update_profile') {
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if ($email && $phone) {
            $upd = $pdo->prepare("UPDATE students SET email = :email, guardian_contact = :phone WHERE id = :sid");
            $upd->execute([':email' => $email, ':phone' => $phone, ':sid' => $studentId]);

            // Update user table if linked
            if (!empty($student['user_id'])) {
                $updUser = $pdo->prepare("UPDATE users SET email = :email, phone = :phone WHERE id = :uid");
                $updUser->execute([':email' => $email, ':phone' => $phone, ':uid' => $student['user_id']]);
            }

            $flash = ['tab' => 'profile', 'msg' => 'Contact details updated successfully.', 'type' => 'success'];
            $student['email'] = $email;
            $student['guardian_contact'] = $phone;
        } else {
            $flash = ['tab' => 'profile', 'msg' => 'Email and phone number are required.', 'type' => 'error'];
        }
    }

    // --- Change Password ---
    if ($action === 'change_password') {
        $curPass = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $cfmPass = $_POST['confirm_password'] ?? '';

        if (strlen($newPass) < 6) {
            $flash = ['tab' => 'profile', 'msg' => 'Password must be at least 6 characters.', 'type' => 'error'];
        } elseif ($newPass !== $cfmPass) {
            $flash = ['tab' => 'profile', 'msg' => 'New password and confirmation do not match.', 'type' => 'error'];
        } else {
            if (!empty($student['user_id'])) {
                $hash = password_hash($newPass, PASSWORD_DEFAULT);
                $updP = $pdo->prepare("UPDATE users SET password_hash = :p WHERE id = :uid");
                $updP->execute([':p' => $hash, ':uid' => $student['user_id']]);
            }
            $flash = ['tab' => 'profile', 'msg' => 'Password updated successfully.', 'type' => 'success'];
        }
    }

    // --- Submit Assignment ---
    if ($action === 'submit_assignment') {
        $asgnId  = (int)($_POST['assignment_id'] ?? 0);
        $subText = trim($_POST['submission_text'] ?? '');
        $fileUrl = trim($_POST['file_url'] ?? '');

        if ($asgnId > 0 && ($subText || $fileUrl)) {
            $checkSub = $pdo->prepare("SELECT id FROM assignment_submissions WHERE assignment_id = :aid AND student_id = :sid");
            $checkSub->execute([':aid' => $asgnId, ':sid' => $studentId]);
            $existing = $checkSub->fetch();

            if ($existing) {
                $updSub = $pdo->prepare("UPDATE assignment_submissions SET submission_text = :st, file_url = :url, submitted_at = NOW() WHERE id = :subid");
                $updSub->execute([':st' => $subText, ':url' => $fileUrl, ':subid' => $existing['id']]);
            } else {
                $insSub = $pdo->prepare("INSERT INTO assignment_submissions (assignment_id, student_id, submission_text, file_url, submitted_at) VALUES (:aid, :sid, :st, :url, NOW())");
                $insSub->execute([':aid' => $asgnId, ':sid' => $studentId, ':st' => $subText, ':url' => $fileUrl]);
            }

            // Create notification for assignment submission confirmation
            $insNotif = $pdo->prepare("INSERT INTO student_notifications (student_id, title, message, type, link_tab, is_read) VALUES (:sid, 'Assignment Submitted', 'Your assignment response was successfully submitted.', 'assignment', 'assignments', 0)");
            $insNotif->execute([':sid' => $studentId]);

            $flash = ['tab' => 'assignments', 'msg' => 'Assignment submitted successfully!', 'type' => 'success'];
        } else {
            $flash = ['tab' => 'assignments', 'msg' => 'Please provide submission notes or a work URL.', 'type' => 'error'];
        }
    }

    // --- Mark Notification as Read ---
    if ($action === 'read_notification') {
        $notifId = (int)($_POST['notif_id'] ?? 0);
        if ($notifId > 0) {
            $updN = $pdo->prepare("UPDATE student_notifications SET is_read = 1 WHERE id = :nid AND student_id = :sid");
            $updN->execute([':nid' => $notifId, ':sid' => $studentId]);
        } elseif (isset($_POST['read_all'])) {
            $updN = $pdo->prepare("UPDATE student_notifications SET is_read = 1 WHERE student_id = :sid");
            $updN->execute([':sid' => $studentId]);
        }
        $flash = ['tab' => 'notifications', 'msg' => 'Notifications updated.', 'type' => 'success'];
    }

    // --- Support Query Submission ---
    if ($action === 'submit_support') {
        $subject = trim($_POST['support_subject'] ?? '');
        $message = trim($_POST['support_message'] ?? '');

        if ($subject && $message) {
            $insNotif = $pdo->prepare("INSERT INTO student_notifications (student_id, title, message, type, link_tab, is_read) VALUES (:sid, 'Support Query Received', CONCAT('Your inquiry regarding \"', :subj, '\" has been logged. Our administration will review it.'), 'general', 'support', 0)");
            $insNotif->execute([':sid' => $studentId, ':subj' => $subject]);
            $flash = ['tab' => 'support', 'msg' => 'Your support query has been submitted. We will get back to you soon!', 'type' => 'success'];
        } else {
            $flash = ['tab' => 'support', 'msg' => 'Please fill in all required support fields.', 'type' => 'error'];
        }
    }
}

// ============================================================
// DATA RETRIEVAL QUERIES
// ============================================================

// 1. Enrolled Courses (from section_subjects or faculty_sections, with Faculty details if assigned)
$stmtCourses = $pdo->prepare(
    "SELECT sub.id AS subject_id, sub.name AS subject_name, sub.code AS subject_code, sub.credit_hours, sub.description AS subject_desc,
            f.id AS faculty_id, f.name AS faculty_name, f.qualification AS faculty_qual, f.email AS faculty_email,
            (SELECT COUNT(*) FROM study_materials sm WHERE sm.section_id = :sec1 AND sm.subject_id = sub.id) AS material_count,
            (SELECT COUNT(*) FROM assignments a WHERE a.section_id = :sec2 AND a.subject_id = sub.id) AS assignment_count,
            (SELECT COUNT(*) FROM syllabus_progress sp WHERE sp.section_id = :sec3 AND sp.subject_id = sub.id AND sp.status = 'Completed') AS completed_syll,
            (SELECT COUNT(*) FROM syllabus_progress sp WHERE sp.section_id = :sec4 AND sp.subject_id = sub.id) AS total_syll
     FROM subjects sub
     JOIN (
         SELECT subject_id, section_id FROM section_subjects WHERE section_id = :sec5
         UNION
         SELECT subject_id, section_id FROM faculty_sections WHERE section_id = :sec6
     ) offered ON sub.id = offered.subject_id
     LEFT JOIN faculty_sections fs ON fs.section_id = offered.section_id AND fs.subject_id = sub.id
     LEFT JOIN faculty f ON fs.faculty_id = f.id
     WHERE sub.status = 'Active'
     ORDER BY sub.name"
);
$stmtCourses->execute([
    ':sec1' => $sectionId, ':sec2' => $sectionId,
    ':sec3' => $sectionId, ':sec4' => $sectionId,
    ':sec5' => $sectionId, ':sec6' => $sectionId
]);
$enrolledCourses = $stmtCourses->fetchAll();

// 2. Timetable / Schedule (for student section)
$stmtTimetable = $pdo->prepare(
    "SELECT tt.*,
            COALESCE(sub.name, 'Subject') AS subject_name,
            COALESCE(f.name, 'Faculty Member') AS faculty_name
     FROM timetable tt
     LEFT JOIN subjects sub ON tt.subject_id = sub.id
     LEFT JOIN faculty f ON tt.faculty_id = f.id
     WHERE tt.section_id = :sec
     ORDER BY FIELD(tt.day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), tt.start_time"
);
$stmtTimetable->execute([':sec' => $sectionId]);
$timetableEntries = $stmtTimetable->fetchAll();

// Group timetable by Day of week
$timetableByDay = ['Monday' => [], 'Tuesday' => [], 'Wednesday' => [], 'Thursday' => [], 'Friday' => [], 'Saturday' => []];
foreach ($timetableEntries as $entry) {
    $timetableByDay[$entry['day_of_week']][] = $entry;
}

// 2b. Test Schedule (for student section)
$stmtTestSchedule = $pdo->prepare(
    "SELECT ts.*, sec.name AS section_name, sec.class_year
     FROM test_schedule ts
     JOIN sections sec ON ts.section_id = sec.id
     WHERE ts.section_id = :sec
     ORDER BY ts.test_date ASC"
);
$stmtTestSchedule->execute([':sec' => $sectionId]);
$testScheduleEntries = $stmtTestSchedule->fetchAll();

// 2c. Scheme of Studies (for student section)
$stmtSchemeOfStudies = $pdo->prepare(
    "SELECT sos.*, sec.name AS section_name, sec.class_year
     FROM scheme_of_studies sos
     JOIN sections sec ON sos.section_id = sec.id
     WHERE sos.section_id = :sec
     ORDER BY sos.study_date ASC"
);
$stmtSchemeOfStudies->execute([':sec' => $sectionId]);
$schemeOfStudiesEntries = $stmtSchemeOfStudies->fetchAll();

// 2d. Exam Date Sheets (for student section)
$stmtExamDateSheet = $pdo->prepare(
    "SELECT ed.*, sec.name AS section_name, sec.class_year
     FROM exam_datesheet ed
     JOIN sections sec ON ed.section_id = sec.id
     WHERE ed.section_id = :sec
     ORDER BY ed.exam_date ASC, ed.start_time ASC"
);
$stmtExamDateSheet->execute([':sec' => $sectionId]);
$examDateSheetEntries = $stmtExamDateSheet->fetchAll();

// Today's classes
$daysOfWeek = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
$todayName = date('l');
$activeDayName = in_array($todayName, $daysOfWeek) ? $todayName : 'Monday';
$todayClasses = $timetableByDay[$todayName] ?? ($timetableByDay['Monday'] ?? []);

// 3. Attendance Overview & Log
$stmtAttSummary = $pdo->prepare(
    "SELECT
        SUM(status = 'Present') AS present,
        SUM(status = 'Absent') AS absent,
        SUM(status = 'Late') AS late,
        SUM(status = 'Leave') AS leave_days,
        SUM(status = 'Excused') AS excused,
        COUNT(*) AS total
     FROM attendance WHERE student_id = :sid"
);
$stmtAttSummary->execute([':sid' => $studentId]);
$attStats = $stmtAttSummary->fetch();
$totalAttDays = (int)($attStats['total'] ?? 0);
$presentDays  = (int)($attStats['present'] ?? 0);
$lateDays     = (int)($attStats['late'] ?? 0);
$absentDays   = (int)($attStats['absent'] ?? 0);
$leaveDays    = (int)($attStats['leave_days'] ?? 0);

// Calculating percentage: Present + 0.5 * Late
$attPct = $totalAttDays > 0 ? round(($presentDays + ($lateDays * 0.5)) / $totalAttDays * 100) : 0;

$stmtAttLog = $pdo->prepare(
    "SELECT a.*, f.name AS marked_by_name
     FROM attendance a
     LEFT JOIN faculty f ON a.marked_by = f.id
     WHERE a.student_id = :sid
     ORDER BY a.attendance_date DESC"
);
$stmtAttLog->execute([':sid' => $studentId]);
$attendanceLog = $stmtAttLog->fetchAll();

$attendanceDateMap = [];
foreach ($attendanceLog as $al) {
    $attendanceDateMap[$al['attendance_date']] = [
        'status' => $al['status'],
        'time' => $al['marked_at'] ? date('g:i A', strtotime($al['marked_at'])) : '08:30 AM',
        'marked_by' => $al['marked_by_name'] ?? 'Faculty Teacher'
    ];
}

// Pre-render August 2026 Attendance Calendar Grid
$calYear = 2026;
$calMonth = 8; // August
$firstDayTs = strtotime("$calYear-$calMonth-01");
$daysInMonth = date('t', $firstDayTs);
$startOffset = date('w', $firstDayTs); // 0 = Sunday ... 6 = Saturday

$todayStr = date('Y-m-d');
$monthName = strtoupper(date('F', $firstDayTs));

$colCount = 0;
$initialCalHTML = "<tr>";

for ($i = 0; $i < $startOffset; $i++) {
    $initialCalHTML .= '<td style="padding:12px;background:rgba(0,0,0,0.2);border:1px solid rgba(255,255,255,0.03);"></td>';
    $colCount++;
}

for ($d = 1; $d <= $daysInMonth; $d++) {
    if ($colCount > 0 && $colCount % 7 === 0) {
        $initialCalHTML .= '</tr><tr>';
    }

    $dStr = sprintf('%04d-%02d-%02d', $calYear, $calMonth, $d);
    $entry = $attendanceDateMap[$dStr] ?? null;
    $isToday = ($dStr === $todayStr);
    $isFuture = ($dStr > $todayStr);
    $dayColIdx = $colCount % 7;

    $bgStyle = 'background:rgba(255,255,255,0.02);border:1px solid var(--line);';
    $dateColor = '#fff';
    $badgeHTML = '<span style="font-size:10px;color:var(--slate);display:block;margin-top:6px;">—</span>';
    $tooltip = htmlspecialchars("$monthName $d, $calYear");

    if ($isFuture) {
        $bgStyle = 'background:rgba(255,255,255,0.01);border:1px dashed rgba(255,255,255,0.12);';
        $dateColor = 'rgba(255,255,255,0.35)';
        $badgeHTML = '<span style="background:rgba(255,255,255,0.05);color:rgba(255,255,255,0.4);padding:2px 6px;border-radius:4px;font-size:10px;font-weight:600;display:inline-block;margin-top:6px;border:1px solid rgba(255,255,255,0.08);">Upcoming</span>';
    } elseif ($entry) {
        $st = $entry['status'];
        $tooltip .= ": " . htmlspecialchars("$st (Marked at {$entry['time']} by {$entry['marked_by']})");
        if ($st === 'Present') {
            $bgStyle = 'background:rgba(93,186,141,0.18);border:1px solid rgba(93,186,141,0.45);box-shadow:inset 0 0 10px rgba(93,186,141,0.1);';
            $badgeHTML = '<span style="background:var(--success);color:#09111f;padding:3px 8px;border-radius:5px;font-size:11px;font-weight:700;display:inline-block;margin-top:6px;letter-spacing:0.3px;">Present</span>';
        } elseif ($st === 'Absent') {
            $bgStyle = 'background:rgba(226,131,152,0.22);border:1px solid rgba(226,131,152,0.5);box-shadow:inset 0 0 10px rgba(226,131,152,0.1);';
            $badgeHTML = '<span style="background:var(--alert);color:#fff;padding:3px 8px;border-radius:5px;font-size:11px;font-weight:700;display:inline-block;margin-top:6px;letter-spacing:0.3px;">Absent</span>';
        } elseif ($st === 'Late') {
            $bgStyle = 'background:rgba(230,162,60,0.22);border:1px solid rgba(230,162,60,0.5);box-shadow:inset 0 0 10px rgba(230,162,60,0.1);';
            $badgeHTML = '<span style="background:#e6a23c;color:#09111f;padding:3px 8px;border-radius:5px;font-size:11px;font-weight:700;display:inline-block;margin-top:6px;letter-spacing:0.3px;">Late</span>';
        } elseif ($st === 'Leave') {
            $bgStyle = 'background:rgba(201,162,75,0.22);border:1px solid rgba(201,162,75,0.5);box-shadow:inset 0 0 10px rgba(201,162,75,0.1);';
            $badgeHTML = '<span style="background:var(--gold);color:#09111f;padding:3px 8px;border-radius:5px;font-size:11px;font-weight:700;display:inline-block;margin-top:6px;letter-spacing:0.3px;">Leave</span>';
        }
    } elseif ($dayColIdx === 0) {
        $bgStyle = 'background:rgba(255,82,82,0.06);border:1px solid rgba(255,82,82,0.18);';
        $dateColor = '#ff6b6b';
        $badgeHTML = '<span style="color:#ff6b6b;font-size:10px;font-weight:700;display:block;margin-top:6px;">Sunday Off</span>';
    } elseif ($dayColIdx === 6) {
        $dateColor = '#ff9999';
    }

    if ($isToday) {
        $bgStyle .= 'border:2px solid var(--gold) !important;box-shadow:0 0 12px rgba(201,162,75,0.4);';
        $dateColor = 'var(--gold)';
    }

    $todayTag = $isToday ? '<span style="font-size:9px;background:var(--gold);color:#09111f;padding:1px 4px;border-radius:3px;font-weight:800;text-transform:uppercase;">Today</span>' : '';

    $initialCalHTML .= "
      <td title=\"{$tooltip}\" style=\"padding:10px 6px;height:78px;vertical-align:top;border-radius:6px;{$bgStyle}\">
        <div style=\"font-size:14px;font-weight:800;color:{$dateColor};display:flex;justify-content:space-between;align-items:center;\">
          <span>{$d}</span>
          {$todayTag}
        </div>
        <div>{$badgeHTML}</div>
      </td>
    ";
    $colCount++;
}

while ($colCount % 7 !== 0) {
    $initialCalHTML .= '<td style="padding:12px;background:rgba(0,0,0,0.2);border:1px solid rgba(255,255,255,0.03);"></td>';
    $colCount++;
}
$initialCalHTML .= "</tr>";

// 4. Assignments & Submissions
$stmtAsgn = $pdo->prepare(
    "SELECT a.*, sub.name AS subject_name, f.name AS faculty_name,
            subm.id AS submission_id, subm.submitted_at, subm.submission_text, subm.file_url,
            subm.marks_obtained AS sub_marks, subm.grade AS sub_grade, subm.feedback
     FROM assignments a
     JOIN subjects sub ON a.subject_id = sub.id
     JOIN faculty f ON a.faculty_id = f.id
     LEFT JOIN assignment_submissions subm ON a.id = subm.assignment_id AND subm.student_id = :sid
     WHERE a.section_id = :sec
     ORDER BY a.deadline ASC, a.created_at DESC"
);
$stmtAsgn->execute([':sec' => $sectionId, ':sid' => $studentId]);
$assignmentsList = $stmtAsgn->fetchAll();

$pendingAssignmentsCount = 0;
foreach ($assignmentsList as $asg) {
    if (!$asg['submitted_at']) {
        $pendingAssignmentsCount++;
    }
}

// 5. Exams & Tests
$stmtExams = $pdo->prepare(
    "SELECT t.*, sub.name AS subject_name, f.name AS faculty_name,
            tr.marks_obtained, tr.grade
     FROM tests t
     JOIN subjects sub ON t.subject_id = sub.id
     LEFT JOIN faculty f ON t.created_by = f.id
     LEFT JOIN test_results tr ON t.id = tr.test_id AND tr.student_id = :sid
     WHERE t.section_id = :sec
     ORDER BY t.test_date DESC"
);
$stmtExams->execute([':sec' => $sectionId, ':sid' => $studentId]);
$allExams = $stmtExams->fetchAll();

$upcomingExams = [];
$pastExams     = [];
$todayDate     = date('Y-m-d');

foreach ($allExams as $ex) {
    if ($ex['test_date'] >= $todayDate) {
        $upcomingExams[] = $ex;
    } else {
        $pastExams[] = $ex;
    }
}
$nextExam = $upcomingExams[count($upcomingExams) - 1] ?? ($upcomingExams[0] ?? null);

if (!function_exists('fetchStudentResults')) {
    function fetchStudentResults($pdo, $studentId, $testType) {
        $stmt = $pdo->prepare(
            "SELECT t.test_no, t.test_date, t.total_marks, t.test_type, sub.name AS subject_name,
                    tr.marks_obtained, tr.grade
             FROM test_results tr
             JOIN tests t ON tr.test_id = t.id
             JOIN subjects sub ON t.subject_id = sub.id
             WHERE tr.student_id = :sid AND t.test_type = :type
             ORDER BY t.test_date DESC"
        );
        $stmt->execute([':sid' => $studentId, ':type' => $testType]);
        return $stmt->fetchAll();
    }
}

$monthlyResults   = fetchStudentResults($pdo, $studentId, 'Monthly Test');
$classTestResults = fetchStudentResults($pdo, $studentId, 'Class Test');
$sendupResults    = fetchStudentResults($pdo, $studentId, 'Send-up');

// Overall percentage across marked tests
$stmtOverall = $pdo->prepare(
    "SELECT SUM(tr.marks_obtained) AS got, SUM(t.total_marks) AS total
     FROM test_results tr
     JOIN tests t ON tr.test_id = t.id
     WHERE tr.student_id = :sid AND tr.marks_obtained IS NOT NULL"
);
$stmtOverall->execute([':sid' => $studentId]);
$overallRes = $stmtOverall->fetch();
$gotMarks   = (float)($overallRes['got'] ?? 0);
$totalMarks = (float)($overallRes['total'] ?? 0);
$overallPct = $totalMarks > 0 ? round(($gotMarks / $totalMarks) * 100, 1) : 0;

// Subject-wise performance summary
$stmtSubjPerf = $pdo->prepare(
    "SELECT sub.name AS subject_name,
            COUNT(tr.id) AS tests_taken,
            SUM(tr.marks_obtained) AS got_marks,
            SUM(t.total_marks) AS max_marks
     FROM test_results tr
     JOIN tests t ON tr.test_id = t.id
     JOIN subjects sub ON t.subject_id = sub.id
     WHERE tr.student_id = :sid AND tr.marks_obtained IS NOT NULL
     GROUP BY sub.id, sub.name
     ORDER BY sub.name"
);
$stmtSubjPerf->execute([':sid' => $studentId]);
$subjectPerformance = $stmtSubjPerf->fetchAll();

// 7. Study Materials
$stmtMaterials = $pdo->prepare(
    "SELECT sm.*, sub.name AS subject_name, f.name AS faculty_name
     FROM study_materials sm
     JOIN subjects sub ON sm.subject_id = sub.id
     JOIN faculty f ON sm.faculty_id = f.id
     WHERE sm.section_id = :sec
     ORDER BY sm.created_at DESC"
);
$stmtMaterials->execute([':sec' => $sectionId]);
$studyMaterialsList = $stmtMaterials->fetchAll();

// 8. Announcements & Notices
$stmtEvents = $pdo->query("SELECT * FROM events ORDER BY event_date DESC")->fetchAll();

$stmtNotices = $pdo->prepare(
    "SELECT fn.*, f.name AS faculty_name, sub.name AS subject_name
     FROM faculty_notices fn
     JOIN faculty f ON fn.faculty_id = f.id
     LEFT JOIN faculty_sections fs ON fs.faculty_id = f.id AND fs.section_id = :sec1
     LEFT JOIN subjects sub ON fs.subject_id = sub.id
     WHERE fn.section_id IS NULL OR fn.section_id = :sec2
     ORDER BY fn.created_at DESC"
);
$stmtNotices->execute([':sec1' => $sectionId, ':sec2' => $sectionId]);
$facultyNoticesList = $stmtNotices->fetchAll();

// 9. Notifications
$stmtNotifs = $pdo->prepare(
    "SELECT * FROM student_notifications
     WHERE student_id = :sid
     ORDER BY created_at DESC"
);
$stmtNotifs->execute([':sid' => $studentId]);
$notificationsList = $stmtNotifs->fetchAll();

$unreadNotifCount = 0;
foreach ($notificationsList as $n) {
    if (!$n['is_read']) $unreadNotifCount++;
}

// 11. Co-Curricular & Extra-Curricular Activities
$stmtActivities = $pdo->prepare(
    "SELECT a.*, f.name AS supervisor_name
     FROM activities a
     LEFT JOIN faculty f ON a.faculty_supervisor_id = f.id
     WHERE a.target_section_id IS NULL OR a.target_section_id = :sec
     ORDER BY a.activity_date ASC, a.start_time ASC"
);
$stmtActivities->execute([':sec' => $sectionId]);
$activitiesList = $stmtActivities->fetchAll();

// Student Initials
$nameParts = explode(' ', trim($student['name']));
$initials  = strtoupper(substr($nameParts[0] ?? 'S', 0, 1) . substr($nameParts[count($nameParts)-1] ?? 'T', 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Horizon Intermediate College — Student Portal</title>
<meta name="description" content="Student portal for Horizon Intermediate College — view attendance, courses, timetable, results, assignments, study materials, and announcements.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500;600&display=swap" rel="stylesheet">
<style>
/* ============================================================
   DESIGN SYSTEM — Mirrors admin.php & faculty.php exactly
   ============================================================ */
:root{
  --navy:#0e1a32;--navy-deep:#09111f;--gold:#C9A24B;--gold-soft:#E9D9AE;
  --cream:#0b0d17;--paper:#111420;--ink:#EDF0F7;--slate:#8facc8;--line:rgba(201,162,75,0.18);
  --success:#5dba8d;--success-soft:rgba(93,186,141,0.16);
  --alert:#E28398;--alert-soft:rgba(226,131,152,0.16);
  --warn:#E2A44B;--warn-soft:rgba(226,164,75,0.16);
  --glass-bg:rgba(255,255,255,0.07);
  --glass-border:rgba(201,162,75,0.22);
  --glass-shadow:0 8px 32px rgba(0,0,0,0.5);
}
*{box-sizing:border-box;margin:0;padding:0;}
html{font-size:16px;}
body{
  font-family:'Plus Jakarta Sans',sans-serif;
  background:radial-gradient(ellipse 80% 60% at 15% 10%,#0d3a6e 0%,transparent 50%),
             radial-gradient(ellipse 60% 50% at 85% 20%,#0a4a5a 0%,transparent 45%),
             radial-gradient(ellipse 70% 55% at 50% 85%,#163050 0%,transparent 50%),
             radial-gradient(ellipse 55% 45% at 5% 65%,#0a3344 0%,transparent 45%),
             linear-gradient(160deg,#050c1a 0%,#071320 40%,#080f1e 70%,#040a16 100%);
  background-attachment:fixed;
  color:var(--ink);
  -webkit-font-smoothing:antialiased;
  min-height:100vh;
}
.app{display:flex;min-height:100vh;}

/* ---- Sidebar ---- */
.sidebar{
  width:268px;
  background:linear-gradient(180deg,var(--navy) 0%,var(--navy-deep) 100%);
  color:#EDEFF5;
  display:flex;
  flex-direction:column;
  flex-shrink:0;
  position:fixed;
  top:0;left:0;bottom:0;
  z-index:40;
  border-right:1px solid var(--line);
  box-shadow:4px 0 24px rgba(0,0,0,0.4);
  transition:transform .25s ease;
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
  text-align:left;cursor:pointer;width:100%;
  transition:background .15s ease,color .15s ease;
  position:relative;
}
.nav-btn svg{width:17px;height:17px;flex-shrink:0;opacity:.8;}
.nav-btn:hover{background:rgba(255,255,255,0.06);color:#fff;}
.nav-btn.active{background:rgba(201,162,75,0.16);color:#fff;font-weight:600;}
.nav-btn.active svg{opacity:1;color:var(--gold);}
.nav-badge{
  margin-left:auto;background:var(--alert);color:#fff;
  font-size:10px;font-weight:700;padding:2px 7px;border-radius:10px;
}
.nav-divider{font-size:10px;letter-spacing:1.5px;text-transform:uppercase;color:#7B84A0;padding:12px 12px 4px;}

.home-link{display:flex;align-items:center;gap:11px;padding:9px 12px;border-radius:8px;color:#C7CCDA;font-size:12.5px;font-weight:500;text-decoration:none;border:1px solid rgba(255,255,255,0.12);margin:0 12px 6px;}
.home-link:hover{background:rgba(255,255,255,0.06);color:#fff;}

.sidebar-footer{padding:0;border-top:1px solid rgba(255,255,255,0.08);flex-shrink:0;}
.avatar{width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,#DDBB70 0%,var(--gold) 100%);color:var(--navy-deep);display:flex;align-items:center;justify-content:center;font-family:'Lora',serif;font-weight:700;font-size:13px;flex-shrink:0;transition:box-shadow .2s;}
.profile-footer-btn{display:flex;align-items:center;gap:10px;width:100%;padding:14px 18px 18px;background:none;border:none;cursor:pointer;text-align:left;transition:background .18s ease;}
.profile-footer-btn:hover{background:rgba(255,255,255,0.06);}
.profile-footer-btn:hover .avatar{box-shadow:0 0 0 2px rgba(201,162,75,0.5);}
.profile-footer-btn.active{background:rgba(201,162,75,0.14);}
.profile-footer-btn.active .avatar{box-shadow:0 0 0 2px var(--gold);}
.profile-footer-btn .who{line-height:1.3;min-width:0;flex:1;}
.profile-footer-btn .who .name{font-size:13px;font-weight:600;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.profile-footer-btn .who .role{font-size:11px;color:#9CA3B8;}
.profile-footer-btn .pfb-chevron{width:16px;height:16px;flex-shrink:0;color:var(--slate);transition:color .15s,transform .2s;opacity:.7;}
.profile-footer-btn:hover .pfb-chevron{color:var(--gold);opacity:1;transform:translateX(2px);}

/* ---- Content ---- */
.content{flex:1;margin-left:268px;min-height:100vh;display:flex;flex-direction:column;}

.topbar{
  background:var(--paper);border-bottom:1px solid var(--line);
  padding:16px 30px;display:flex;align-items:center;justify-content:space-between;
  position:sticky;top:0;z-index:20;box-shadow:0 4px 20px rgba(0,0,0,0.3);
}
.topbar-left{display:flex;align-items:center;gap:14px;}
.hamburger{
  display:none;width:36px;height:36px;border-radius:8px;
  border:1px solid var(--line);background:var(--paper);
  align-items:center;justify-content:center;cursor:pointer;color:var(--ink);
}
.hamburger span{display:block;width:16px;height:2px;background:var(--ink);position:relative;}
.hamburger span::before,.hamburger span::after{content:'';position:absolute;left:0;width:16px;height:2px;background:var(--ink);}
.hamburger span::before{top:-5px;}
.hamburger span::after{top:5px;}

.page-title{font-family:'Lora',serif;font-size:22px;font-weight:600;}
.page-sub{font-size:12.5px;color:var(--slate);margin-top:2px;}

.topbar-right{display:flex;align-items:center;gap:12px;}
.roll-switcher{
  background:var(--cream);border:1px solid var(--line);color:var(--ink);
  padding:7px 12px;border-radius:8px;font-size:12px;font-family:'IBM Plex Mono',monospace;
}
.term-chip{
  background:rgba(201,162,75,0.12);border:1px solid var(--line);
  border-radius:20px;padding:6px 14px;font-size:11.5px;font-weight:600;
  color:var(--gold);font-family:'IBM Plex Mono',monospace;display:flex;align-items:center;gap:6px;
}

/* ---- Tabs ---- */
.tab{display:none;padding:28px 30px 50px;}
.tab.active{display:block;}

/* ---- Cards & Grids ---- */
.grid{display:grid;grid-template-columns:repeat(4,1fr);gap:18px;}
@media(max-width:1150px){.grid{grid-template-columns:repeat(2,1fr);}}
@media(max-width:640px){.grid{grid-template-columns:1fr;}}

.card{
  background:var(--paper);border:1px solid var(--line);
  border-radius:12px;padding:20px;box-shadow:0 4px 16px rgba(0,0,0,0.25);
  position:relative;
}

.stat-card{
  position:relative;overflow:hidden;border-left:3px solid var(--gold);
  background:linear-gradient(135deg,rgba(201,162,75,0.10) 0%,rgba(255,255,255,0.04) 100%);
}
.stat-card .stat-label{font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#8FA0C0;font-weight:700;}
.stat-card .stat-value{font-family:'Lora',serif;font-size:30px;font-weight:700;margin-top:8px;color:#fff;text-shadow:0 0 20px rgba(201,162,75,0.35);}
.stat-card .stat-foot{font-size:12px;color:var(--slate);margin-top:6px;}

.tag{display:inline-block;font-size:10.5px;font-weight:700;padding:3px 9px;border-radius:12px;margin-top:8px;}
.tag.good{background:var(--success-soft);color:var(--success);}
.tag.warn{background:var(--alert-soft);color:var(--alert);}
.tag.gold{background:rgba(201,162,75,0.18);color:var(--gold);}

.section-heading{
  font-family:'Lora',serif;font-size:17px;font-weight:600;
  margin:28px 0 14px;display:flex;align-items:center;justify-content:space-between;
}
.section-heading span.count{font-family:'IBM Plex Mono',monospace;font-size:12px;color:var(--slate);font-weight:500;}

.two-col{display:grid;grid-template-columns:1.3fr 1fr;gap:18px;}
@media(max-width:960px){.two-col{grid-template-columns:1fr;}}

/* ---- Tables ---- */
table{width:100%;border-collapse:collapse;}
th{text-align:left;font-size:11px;letter-spacing:.8px;text-transform:uppercase;color:var(--slate);font-weight:700;padding:12px 14px;border-bottom:1px solid var(--line);}
td{padding:13px 14px;font-size:13px;border-bottom:1px solid rgba(255,255,255,0.06);}
tr:last-child td{border-bottom:none;}
tr:hover td{background:rgba(255,255,255,0.02);}

.pill{display:inline-block;font-size:10.5px;font-weight:700;padding:3px 9px;border-radius:12px;white-space:nowrap;}
.pill.good{background:var(--success-soft);color:var(--success);}
.pill.warn{background:var(--alert-soft);color:var(--alert);}
.pill.gold{background:rgba(201,162,75,0.18);color:var(--gold);}
.pill.quiz{background:rgba(92,75,153,0.25);color:#A594F9;}
.pill.midterm{background:rgba(226,164,75,0.2);color:#E2A44B;}
.pill.final{background:var(--alert-soft);color:var(--alert);}
.pill.pending{background:rgba(255,255,255,0.08);color:var(--slate);}
.pill.submitted{background:rgba(93,186,141,0.2);color:var(--success);}
.mono{font-family:'IBM Plex Mono',monospace;font-size:12.5px;}

/* ---- Forms & Inputs ---- */
.form-panel{background:var(--paper);border:1px solid var(--line);border-radius:12px;padding:24px;margin-bottom:20px;}
.field-row{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;}
@media(max-width:600px){.field-row{grid-template-columns:1fr;}}
.field{margin-bottom:16px;}
.field label{display:block;font-size:12px;font-weight:600;color:var(--slate);margin-bottom:6px;}
.field input,.field select,.field textarea{
  width:100%;padding:11px 13px;border:1px solid var(--line);border-radius:8px;
  font-family:'Plus Jakarta Sans',sans-serif;font-size:13px;
  background:var(--cream);color:var(--ink);outline:none;
  transition:border-color .15s;
}
.field input:focus,.field select:focus,.field textarea:focus{border-color:var(--gold);}
.submit-btn{
  padding:10px 22px;border-radius:8px;border:none;
  background:linear-gradient(135deg,#DDBB70 0%,var(--gold) 100%);
  color:var(--navy-deep);font-weight:700;font-size:13px;cursor:pointer;
  transition:opacity .15s,transform .1s;display:inline-flex;align-items:center;gap:6px;
}
.submit-btn:hover{opacity:.95;transform:translateY(-1px);}

/* ---- Toast & Alerts ---- */
.toast{
  position:fixed;bottom:24px;right:24px;padding:12px 20px;border-radius:8px;
  background:var(--paper);border:1px solid var(--gold);color:var(--ink);
  font-size:13px;font-weight:600;box-shadow:var(--glass-shadow);
  transform:translateY(100px);opacity:0;transition:transform .3s,opacity .3s;z-index:99;
}
.toast.show{transform:translateY(0);opacity:1;}
.toast.error{border-color:var(--alert);background:#2a0d1a;}

.flash-bar{
  padding:12px 18px;border-radius:8px;margin-bottom:20px;font-size:13px;font-weight:600;
  display:flex;align-items:center;justify-content:space-between;
}
.flash-bar.success{background:var(--success-soft);color:var(--success);border:1px solid rgba(93,186,141,0.3);}
.flash-bar.error{background:var(--alert-soft);color:var(--alert);border:1px solid rgba(226,131,152,0.3);}

/* ---- Attendance Ring ---- */
.ring-wrap{display:flex;flex-direction:column;align-items:center;padding:14px 0 4px;}
.ring-figure{font-family:'Lora',serif;font-size:26px;fill:#fff;font-weight:700;}
.ring-caption{margin-top:14px;font-size:12.5px;color:var(--slate);text-align:center;}

/* ---- Timetable Matrix ---- */
.tt-day-btn{
  padding:8px 16px;border-radius:8px;border:1px solid var(--line);
  background:var(--paper);font-size:12.5px;font-weight:600;color:var(--slate);cursor:pointer;
}
.tt-day-btn.active{background:var(--gold);color:var(--navy-deep);border-color:var(--gold);}
.tt-panel{display:none;}
.tt-panel.active{display:block;}

/* ---- Course Cards ---- */
.course-card{
  background:var(--paper);border:1px solid var(--line);border-radius:12px;
  padding:20px;display:flex;flex-direction:column;justify-content:space-between;
  transition:transform .15s,border-color .15s;
}
.course-card:hover{transform:translateY(-2px);border-color:var(--gold);}
.course-card h3{font-family:'Lora',serif;font-size:18px;font-weight:700;color:#fff;}
.course-card p{font-size:12.5px;color:var(--slate);margin-top:4px;}

/* ---- Progress Bar ---- */
.progress-bar-bg{width:100%;height:8px;background:rgba(255,255,255,0.08);border-radius:4px;overflow:hidden;margin-top:10px;}
.progress-bar-fill{height:100%;background:linear-gradient(90deg,#DDBB70,var(--gold));border-radius:4px;}

/* ---- Modals ---- */
.modal-overlay{
  display:none;position:fixed;inset:0;background:rgba(5,12,26,0.75);
  backdrop-filter:blur(6px);z-index:90;align-items:center;justify-content:center;padding:20px;
}
.modal-overlay.open{display:flex;}
.modal-box{
  background:var(--paper);border:1px solid var(--gold);border-radius:14px;
  width:100%;max-width:580px;max-height:90vh;overflow-y:auto;padding:24px;
  box-shadow:var(--glass-shadow);animation:modalIn .2s ease-out;
}
@keyframes modalIn{from{transform:scale(.95);opacity:0;}to{transform:scale(1);opacity:1;}}
.modal-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:18px;border-bottom:1px solid var(--line);padding-bottom:12px;}
.modal-head h3{font-family:'Lora',serif;font-size:19px;font-weight:700;}
.modal-close{background:none;border:none;color:var(--slate);font-size:22px;cursor:pointer;}
.modal-close:hover{color:#fff;}

/* ---- Print Styles ---- */
@media print{
  .sidebar,.topbar,.submit-btn,.home-link,.tt-day-btn,.sem-btn{display:none!important;}
  .content{margin-left:0!important;}
  body{background:#fff!important;color:#000!important;}
  .card,.form-panel{border:1px solid #ccc!important;background:#fff!important;color:#000!important;}
  th,td{color:#000!important;border-color:#eee!important;}
}

/* ---- Responsive ---- */
.side-overlay{display:none;position:fixed;inset:0;background:rgba(5,12,26,0.6);z-index:35;}
@media(max-width:880px){
  .sidebar{transform:translateX(-100%);}
  .sidebar.open{transform:translateX(0);}
  .content{margin-left:0;}
  .hamburger{display:flex;}
  .side-overlay.open{display:block;}
  .topbar{padding:14px 20px;}
  .tab{padding:20px 20px 40px;}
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
          <h1>Horizon College</h1>
          <p>Student Portal</p>
        </div>
      </a>
    </div>

    <nav id="nav">
      <a class="home-link" href="index.php">&larr; Back to main site</a>

      <div class="nav-divider">Overview</div>
      <button class="nav-btn active" data-tab="dashboard" data-title="Dashboard" data-sub="Welcome back, <?= htmlspecialchars($student['name']) ?> · Session 2025–27">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
        Dashboard
      </button>

      <div class="nav-divider">Academics</div>
      <button class="nav-btn" data-tab="courses" data-title="My Courses" data-sub="Subjects and course materials for <?= htmlspecialchars($student['section_name']) ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
        My Courses
      </button>
      <button class="nav-btn" data-tab="timetable" data-title="Timetable" data-sub="Daily and weekly class schedules and classrooms">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M3 9h18M8 2v4M16 2v4"/></svg>
        Timetable
      </button>
      <button class="nav-btn" data-tab="test_schedule" data-title="Test Schedule" data-sub="Upcoming class tests, quizzes, monthly tests, and syllabus">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M16 13H8"/><path d="M16 17H8"/><path d="M10 9H8"/></svg>
        Test Schedule
      </button>
      <button class="nav-btn" data-tab="scheme_of_studies" data-title="Scheme of Studies" data-sub="Daily course syllabus coverage matrix across subjects">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/><path d="M8 7h8"/><path d="M8 11h8"/></svg>
        Scheme of Studies
      </button>
      <button class="nav-btn" data-tab="attendance" data-title="Attendance" data-sub="Subject-wise attendance, overall standing, and history">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
        Attendance
      </button>
      <button class="nav-btn" data-tab="assignments" data-title="Assignments" data-sub="Course homework, project deadlines, and submissions">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
        Assignments
        <?php if ($pendingAssignmentsCount > 0): ?>
        <span class="nav-badge"><?= $pendingAssignmentsCount ?></span>
        <?php endif; ?>
      </button>
      <button class="nav-btn" data-tab="exams" data-title="Exams" data-sub="Class tests, monthly tests, send-ups, and exam rooms">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M9 13l2 2 4-4"/></svg>
        Exams
      </button>
      <button class="nav-btn" data-tab="results" data-title="Results &amp; Grades" data-sub="Marks obtained, percentages, grades, and academic transcript">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
        Results &amp; Grades
      </button>

      <div class="nav-divider">Resources &amp; Notices</div>
      <button class="nav-btn" data-tab="materials" data-title="Study Materials" data-sub="PDF notes, lecture slides, worksheets, and resources">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
        Study Materials
      </button>
      <button class="nav-btn" data-tab="announcements" data-title="Announcements" data-sub="College events, department notices, and faculty announcements">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
        Announcements
      </button>
      <button class="nav-btn" data-tab="activities" data-title="Extra-Curricular Activities" data-sub="Sports, debates, clubs, and co-curricular schedule">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><polygon points="12 6 15 11 20 11 16 14 18 19 12 16 6 19 8 14 4 11 9 11 12 6"/></svg>
        Activities &amp; Events
      </button>
      <button class="nav-btn" data-tab="notifications" data-title="Notifications" data-sub="System alerts, submission updates, and deadline reminders">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 17H2l3-3V9a7 7 0 0 1 14 0v5l3 3z"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
        Notifications
        <?php if ($unreadNotifCount > 0): ?>
        <span class="nav-badge"><?= $unreadNotifCount ?></span>
        <?php endif; ?>
      </button>

      <div class="nav-divider">Support &amp; Security</div>
      <button class="nav-btn" data-tab="support" data-title="Help &amp; Support" data-sub="Portal guide, FAQs, and submit queries to administration">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
        Help &amp; Support
      </button>
      <button class="nav-btn" data-tab="settings" data-title="Settings &amp; Change Password" data-sub="Update your student portal password">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
        Settings → Password
      </button>
      <a class="nav-btn" href="student.php?action=logout" style="text-decoration:none;color:#ff9b9b;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
        Log Out
      </a>
    </nav>

    <div class="sidebar-footer">
      <button class="profile-footer-btn" id="profileFooterBtn" title="View &amp; edit your profile" aria-label="Open student profile">
        <div class="avatar"><?= $initials ?></div>
        <div class="who">
          <div class="name"><?= htmlspecialchars($student['name']) ?></div>
          <div class="role"><?= htmlspecialchars($student['roll_no']) ?> · <?= htmlspecialchars($student['section_name']) ?></div>
        </div>
        <svg class="pfb-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M9 18l6-6-6-6"/>
        </svg>
      </button>
    </div>
  </aside>

  <div class="side-overlay" id="sideOverlay"></div>

  <!-- ===================== MAIN CONTENT ===================== -->
  <main class="content">
    <header class="topbar">
      <div class="topbar-left">
        <button class="hamburger" id="hamburger"><span></span></button>
        <div>
          <div class="page-title" id="pageTitle">Dashboard</div>
          <div class="page-sub" id="pageSub">Welcome back, <?= htmlspecialchars($student['name']) ?> · Session 2025–27</div>
        </div>
      </div>
      <div class="topbar-right">
        <!-- Dynamic student switcher -->
        <form method="get" action="student.php" style="display:inline-flex;align-items:center;gap:6px;margin-right:8px;">
          <span style="font-size:11px;color:var(--gold-soft);font-weight:700;letter-spacing:0.8px;text-transform:uppercase;">Student:</span>
          <select name="roll" onchange="this.form.submit()" style="background:var(--paper);color:var(--ink);border:1px solid var(--glass-border);padding:5px 10px;border-radius:8px;font-size:12.5px;font-weight:600;cursor:pointer;outline:none;">
            <?php foreach ($allStudentsList as $sOpt): ?>
              <option value="<?= htmlspecialchars($sOpt['roll_no']) ?>" <?= $sOpt['roll_no'] === $student['roll_no'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($sOpt['name']) ?> (<?= htmlspecialchars($sOpt['roll_no']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </form>
        <a href="student.php?action=switch_student" class="btn-mini" style="text-decoration:none;padding:5px 10px;font-size:11.5px;border-radius:6px;background:rgba(255,255,255,0.06);color:var(--slate);border:1px solid var(--line);margin-right:6px;" title="Switch student / Logout">Switch</a>
        <div class="term-chip">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
          CLASS <?= htmlspecialchars($student['class_year'] ?? '—') ?>
        </div>
      </div>
    </header>

    <!-- Flash message toast bar -->
    <?php if ($flash): ?>
    <div id="flashData" data-tab="<?= htmlspecialchars($flash['tab']) ?>" style="display:none;"></div>
    <div style="padding:16px 30px 0;">
      <div class="flash-bar <?= $flash['type'] ?>">
        <span><?= htmlspecialchars($flash['msg']) ?></span>
      </div>
    </div>
    <?php endif; ?>

    <!-- ===================== 1. DASHBOARD ===================== -->
    <section class="tab active" id="dashboard">
      <div class="grid">
        <div class="card stat-card">
          <div class="stat-label">Overall Attendance</div>
          <div class="stat-value"><?= $attPct ?>%</div>
          <div class="stat-foot"><?= $presentDays ?> Present · <?= $absentDays ?> Absent · <?= $totalAttDays ?> Days</div>
          <span class="tag <?= $attPct >= 75 ? 'good' : 'warn' ?>">
            <?= $attPct >= 75 ? 'Above 75% Requirement' : 'Attendance Warning (<75%)' ?>
          </span>
        </div>

        <div class="card stat-card">
          <div class="stat-label">Enrolled Courses</div>
          <div class="stat-value"><?= count($enrolledCourses) ?></div>
          <div class="stat-foot">Class <?= htmlspecialchars($student['class_year']) ?> · <?= htmlspecialchars($student['group_name']) ?></div>
          <span class="tag gold"><?= htmlspecialchars($student['section_name']) ?></span>
        </div>

        <div class="card stat-card">
          <div class="stat-label">Next Exam</div>
          <div class="stat-value"><?= $nextExam ? date('M j', strtotime($nextExam['test_date'])) : '—' ?></div>
          <div class="stat-foot"><?= $nextExam ? htmlspecialchars($nextExam['subject_name'].' · '.$nextExam['test_type']) : 'No upcoming exam' ?></div>
          <?php if ($nextExam): $days = (int)round((strtotime($nextExam['test_date']) - time())/86400); ?>
          <span class="tag warn">In <?= max($days, 0) ?> Days</span>
          <?php endif; ?>
        </div>

        <div class="card stat-card">
          <div class="stat-label">Overall Result</div>
          <div class="stat-value"><?= $overallPct ?>%</div>
          <div class="stat-foot"><?= (int)$gotMarks ?> / <?= (int)$totalMarks ?> Marks Obtained</div>
          <span class="tag <?= $overallPct >= 60 ? 'good' : 'warn' ?>"><?= $overallPct >= 60 ? 'Merit Standing' : 'Satisfactory' ?></span>
        </div>
      </div>

      <!-- Warning banner if attendance below 75% -->
      <?php if ($attPct > 0 && $attPct < 75): ?>
      <div style="margin-top:20px;background:var(--alert-soft);border:1px solid var(--alert);border-radius:12px;padding:16px 20px;display:flex;align-items:center;gap:14px;">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="var(--alert)" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
        <div>
          <div style="font-weight:700;color:var(--alert);font-size:14px;">Attendance Below 75% Threshold</div>
          <div style="font-size:12.5px;color:var(--slate);margin-top:2px;">Your current attendance is <?= $attPct ?>%. Board rules require at least 75% attendance to sit in final exams. Please attend upcoming lectures regularly.</div>
        </div>
      </div>
      <?php endif; ?>

      <div class="two-col" style="margin-top:24px;">
        <div>
          <!-- Today's Schedule -->
          <div class="section-heading" style="margin-top:0;">
            <?= in_array($todayName, $daysOfWeek) ? "Today's Schedule ($todayName)" : "Next School Day Schedule (Monday)" ?>
            <span class="count"><?= count($todayClasses) ?> classes scheduled</span>
          </div>
          <div class="card" style="padding:0;">
            <table>
              <tr><th>Time</th><th>Subject</th><th>Faculty</th><th>Room</th></tr>
              <?php if (empty($todayClasses)): ?>
              <tr><td colspan="4" style="text-align:center;color:var(--slate);padding:20px;">No scheduled classes for today.</td></tr>
              <?php else: ?>
              <?php foreach ($todayClasses as $c): ?>
              <tr>
                <td class="mono" style="color:var(--gold);"><?= date('g:i A', strtotime($c['start_time'])) ?> – <?= date('g:i A', strtotime($c['end_time'])) ?></td>
                <td><strong><?= htmlspecialchars($c['subject_name']) ?></strong></td>
                <td><?= htmlspecialchars($c['faculty_name']) ?></td>
                <td><span class="pill gold"><?= htmlspecialchars($c['room']) ?></span></td>
              </tr>
              <?php endforeach; ?>
              <?php endif; ?>
            </table>
          </div>

          <!-- Pending Assignments -->
          <div class="section-heading">
            Pending Assignments
            <span class="count"><?= $pendingAssignmentsCount ?> pending</span>
          </div>
          <div class="card" style="padding:0;">
            <table>
              <tr><th>Subject</th><th>Title</th><th>Deadline</th><th>Action</th></tr>
              <?php if (empty($assignmentsList)): ?>
              <tr><td colspan="4" style="text-align:center;color:var(--slate);padding:20px;">No assignments assigned yet.</td></tr>
              <?php else: ?>
              <?php foreach ($assignmentsList as $asg): ?>
              <tr>
                <td><strong><?= htmlspecialchars($asg['subject_name']) ?></strong></td>
                <td><?= htmlspecialchars($asg['title']) ?></td>
                <td class="mono"><?= date('M j, Y', strtotime($asg['deadline'])) ?></td>
                <td>
                  <?php if ($asg['submitted_at']): ?>
                  <span class="pill good">Submitted</span>
                  <?php else: ?>
                  <button class="submit-btn" style="padding:4px 10px;font-size:11px;" onclick="openSubmitModal(<?= $asg['id'] ?>, '<?= htmlspecialchars(addslashes($asg['title'])) ?>')">Submit Work</button>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php endif; ?>
            </table>
          </div>
        </div>

        <div>
          <!-- Upcoming Exams -->
          <div class="section-heading" style="margin-top:0;">
            Upcoming Exams
            <span class="count"><?= count($upcomingExams) ?> scheduled</span>
          </div>
          <div class="card" style="padding:0;">
            <table>
              <tr><th>Subject</th><th>Type</th><th>Date</th></tr>
              <?php if (empty($upcomingExams)): ?>
              <tr><td colspan="3" style="text-align:center;color:var(--slate);padding:20px;">No upcoming exams scheduled.</td></tr>
              <?php else: ?>
              <?php foreach ($upcomingExams as $ex): ?>
              <tr>
                <td><strong><?= htmlspecialchars($ex['subject_name']) ?></strong><br><span style="font-size:11px;color:var(--slate);"><?= htmlspecialchars($ex['room']) ?></span></td>
                <td><span class="pill midterm"><?= htmlspecialchars($ex['test_type']) ?></span></td>
                <td class="mono"><?= date('M j', strtotime($ex['test_date'])) ?></td>
              </tr>
              <?php endforeach; ?>
              <?php endif; ?>
            </table>
          </div>

          <!-- Recent Notices -->
          <div class="section-heading">Recent Announcements</div>
          <div class="card" style="padding:16px;">
            <?php if (empty($facultyNoticesList) && empty($stmtEvents)): ?>
            <p style="color:var(--slate);font-size:13px;">No recent notices published.</p>
            <?php else: ?>
            <?php foreach (array_slice($facultyNoticesList, 0, 3) as $fn): ?>
            <div style="border-bottom:1px solid rgba(255,255,255,0.06);padding-bottom:12px;margin-bottom:12px;">
              <div style="font-size:11px;color:var(--gold);font-weight:700;text-transform:uppercase;"><?= htmlspecialchars($fn['faculty_name']) ?></div>
              <div style="font-weight:600;font-size:13.5px;margin-top:2px;"><?= htmlspecialchars($fn['title']) ?></div>
              <div style="font-size:12px;color:var(--slate);margin-top:4px;"><?= htmlspecialchars(substr($fn['body'], 0, 100)) ?>...</div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </section>

    <!-- ===================== 2. MY PROFILE ===================== -->
    <section class="tab" id="profile">
      <div class="two-col">
        <div>
          <!-- Personal & Contact Info Form -->
          <div class="form-panel">
            <div class="section-heading" style="margin-top:0;">Personal &amp; Contact Information</div>
            <form method="post" action="student.php?roll=<?= urlencode($student['roll_no']) ?>#profile">
              <input type="hidden" name="action" value="update_profile">
              <div class="field-row">
                <div class="field">
                  <label>Full Name (Read-Only)</label>
                  <input type="text" value="<?= htmlspecialchars($student['name']) ?>" disabled readonly style="opacity:.7;cursor:not-allowed;">
                </div>
                <div class="field">
                  <label>Roll Number (Read-Only)</label>
                  <input type="text" value="<?= htmlspecialchars($student['roll_no']) ?>" disabled readonly style="opacity:.7;cursor:not-allowed;">
                </div>
              </div>
              <div class="field-row">
                <div class="field">
                  <label>Email Address (Editable)</label>
                  <input type="email" name="email" value="<?= htmlspecialchars($student['email'] ?: $student['user_email']) ?>" required>
                </div>
                <div class="field">
                  <label>Guardian Contact / Phone (Editable)</label>
                  <input type="tel" name="phone" value="<?= htmlspecialchars($student['guardian_contact'] ?: $student['user_phone']) ?>" required>
                </div>
              </div>
              <div class="field-row">
                <div class="field">
                  <label>Date of Birth (Read-Only)</label>
                  <input type="text" value="<?= $student['date_of_birth'] ? date('M j, Y', strtotime($student['date_of_birth'])) : 'Not recorded' ?>" disabled readonly style="opacity:.7;cursor:not-allowed;">
                </div>
                <div class="field">
                  <label>Enrollment Status (Read-Only)</label>
                  <input type="text" value="<?= htmlspecialchars($student['status']) ?>" disabled readonly style="opacity:.7;cursor:not-allowed;">
                </div>
              </div>
              <button type="submit" class="submit-btn">Save Contact Details</button>
            </form>
          </div>

          <!-- Password Change Form -->
          <div class="form-panel">
            <div class="section-heading" style="margin-top:0;">Account Security — Change Password</div>
            <form method="post" action="student.php?roll=<?= urlencode($student['roll_no']) ?>#profile">
              <input type="hidden" name="action" value="change_password">
              <div class="field">
                <label>Current Password</label>
                <input type="password" name="current_password" placeholder="••••••••" required>
              </div>
              <div class="field-row">
                <div class="field">
                  <label>New Password</label>
                  <input type="password" name="new_password" placeholder="At least 6 characters" required>
                </div>
                <div class="field">
                  <label>Confirm New Password</label>
                  <input type="password" name="confirm_password" placeholder="Repeat new password" required>
                </div>
              </div>
              <button type="submit" class="submit-btn">Update Password</button>
            </form>
          </div>
        </div>

        <div>
          <!-- Academic Summary Card -->
          <div class="card">
            <div class="section-heading" style="margin-top:0;">Academic Standing</div>
            <div style="background:var(--cream);border:1px solid var(--line);border-radius:10px;padding:16px;margin-bottom:16px;">
              <div style="font-size:12px;color:var(--slate);">Class Section</div>
              <div style="font-family:'Lora',serif;font-size:18px;font-weight:700;margin-top:2px;"><?= htmlspecialchars($student['section_name']) ?></div>
              <div style="font-size:12px;color:var(--gold);margin-top:4px;"><?= htmlspecialchars($student['group_name']) ?> · Class <?= htmlspecialchars($student['class_year']) ?></div>
            </div>

            <div style="display:flex;flex-direction:column;gap:12px;font-size:13px;">
              <div style="display:flex;justify-content:space-between;border-bottom:1px solid rgba(255,255,255,0.06);padding-bottom:8px;">
                <span style="color:var(--slate);">Class Teacher</span>
                <strong><?= htmlspecialchars($student['class_teacher_name'] ?? 'Unassigned') ?></strong>
              </div>
              <div style="display:flex;justify-content:space-between;border-bottom:1px solid rgba(255,255,255,0.06);padding-bottom:8px;">
                <span style="color:var(--slate);">Class Capacity</span>
                <span class="mono"><?= (int)$student['capacity'] ?> Students</span>
              </div>
              <div style="display:flex;justify-content:space-between;border-bottom:1px solid rgba(255,255,255,0.06);padding-bottom:8px;">
                <span style="color:var(--slate);">Overall Attendance</span>
                <strong style="color:<?= $attPct>=75?'var(--success)':'var(--alert)' ?>"><?= $attPct ?>%</strong>
              </div>
              <div style="display:flex;justify-content:space-between;">
                <span style="color:var(--slate);">Academic Percentage</span>
                <strong style="color:var(--gold);"><?= $overallPct ?>%</strong>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ===================== 3. MY COURSES ===================== -->
    <section class="tab" id="courses">
      <div class="section-heading" style="margin-top:0;">
        Enrolled Subjects &amp; Courses
        <span class="count"><?= count($enrolledCourses) ?> courses</span>
      </div>

      <div class="grid" style="grid-template-columns:repeat(3,1fr);">
        <?php foreach ($enrolledCourses as $course): ?>
        <?php
          $syllPct = $course['total_syll'] > 0 ? round(($course['completed_syll'] / $course['total_syll']) * 100) : 0;
        ?>
        <div class="course-card">
          <div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
              <span class="pill gold">SUBJ-<?= (int)$course['subject_id'] ?></span>
              <span style="font-size:11.5px;color:var(--slate);"><?= (int)$course['material_count'] ?> Materials</span>
            </div>
            <h3><?= htmlspecialchars($course['subject_name']) ?></h3>
            <p>Faculty: <strong><?= htmlspecialchars($course['faculty_name']) ?></strong> (<?= htmlspecialchars($course['faculty_qual'] ?? 'M.Sc') ?>)</p>
            <p style="margin-top:2px;">Contact: <a href="mailto:<?= htmlspecialchars($course['faculty_email']) ?>" style="color:var(--gold);text-decoration:none;"><?= htmlspecialchars($course['faculty_email']) ?></a></p>

            <div style="margin-top:16px;">
              <div style="display:flex;justify-content:space-between;font-size:11.5px;color:var(--slate);">
                <span>Syllabus Covered</span>
                <span><?= $syllPct ?>%</span>
              </div>
              <div class="progress-bar-bg">
                <div class="progress-bar-fill" style="width:<?= $syllPct ?>%;"></div>
              </div>
            </div>
          </div>

          <div style="margin-top:20px;display:flex;justify-content:space-between;align-items:center;padding-top:14px;border-top:1px solid rgba(255,255,255,0.06);">
            <span style="font-size:12px;color:var(--slate);"><?= (int)$course['assignment_count'] ?> Assignments</span>
            <button class="submit-btn" style="padding:6px 14px;font-size:11.5px;" onclick="openCourseModal('<?= htmlspecialchars(addslashes($course['subject_name'])) ?>', '<?= htmlspecialchars(addslashes($course['faculty_name'])) ?>', '<?= htmlspecialchars(addslashes($course['faculty_email'])) ?>', <?= $syllPct ?>)">View Details</button>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- ===================== 4. TIMETABLE ===================== -->
    <section class="tab" id="timetable">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;">
        <div class="section-heading" style="margin:0;">Weekly Class Schedule</div>
        <div style="display:flex;gap:6px;">
          <?php foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $dayKey): ?>
          <button class="tt-day-btn <?= $dayKey===$activeDayName?'active':'' ?>" data-day="<?= $dayKey ?>"><?= substr($dayKey, 0, 3) ?></button>
          <?php endforeach; ?>
          <button class="tt-day-btn" data-day="allDays">All Week</button>
        </div>
      </div>

      <?php foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $dayKey): ?>
      <div class="tt-panel <?= $dayKey===$activeDayName?'active':'' ?>" id="tt_<?= $dayKey ?>">
        <div class="card" style="padding:0;margin-bottom:20px;">
          <div style="padding:14px 18px;border-bottom:1px solid var(--line);font-family:'Lora',serif;font-weight:700;color:var(--gold);">
            <?= $dayKey ?> Schedule
          </div>
          <table>
            <tr><th>Time Slot</th><th>Subject</th><th>Faculty Member</th><th>Classroom</th></tr>
            <?php if (empty($timetableByDay[$dayKey])): ?>
            <tr><td colspan="4" style="text-align:center;color:var(--slate);padding:24px;">No classes scheduled for <?= $dayKey ?>.</td></tr>
            <?php else: ?>
            <?php foreach ($timetableByDay[$dayKey] as $slot): ?>
            <tr>
              <td class="mono" style="color:var(--gold);"><?= date('g:i A', strtotime($slot['start_time'])) ?> – <?= date('g:i A', strtotime($slot['end_time'])) ?></td>
              <td><strong><?= htmlspecialchars($slot['subject_name']) ?></strong></td>
              <td><?= htmlspecialchars($slot['faculty_name']) ?></td>
              <td><span class="pill gold"><?= htmlspecialchars($slot['room']) ?></span></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </table>
        </div>
      </div>
      <?php endforeach; ?>

      <!-- Full Week Matrix View (Matching Admin Portal Grid Layout) -->
      <div class="tt-panel" id="tt_allDays">
        <div class="card" style="padding:0;overflow-x:auto;">
          <?php
          $matrixTimeSlots = [
              ["label" => "8:00–8:45",   "start" => "08:00"],
              ["label" => "8:45–9:30",   "start" => "08:45"],
              ["label" => "9:30–10:15",  "start" => "09:30"],
              ["label" => "10:15–10:45", "start" => "10:15", "isBreak" => true],
              ["label" => "10:45–11:30", "start" => "10:45"],
              ["label" => "11:30–12:15", "start" => "11:30"],
              ["label" => "12:15–1:00",  "start" => "12:15"]
          ];
          $matrixDays = ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"];
          ?>
          <table style="width:100%;border-collapse:collapse;font-size:13px;min-width:850px;">
            <thead>
              <tr style="background:rgba(255,255,255,0.04);">
                <th style="padding:12px;text-align:left;color:var(--gold-soft);font-size:11.5px;letter-spacing:1px;text-transform:uppercase;border-bottom:2px solid var(--gold);width:110px;">Day</th>
                <?php foreach ($matrixTimeSlots as $slot): ?>
                <th style="padding:12px 10px;text-align:left;color:var(--gold-soft);font-size:11.5px;letter-spacing:0.8px;text-transform:uppercase;border-bottom:2px solid var(--gold);"><?= htmlspecialchars($slot['label']) ?></th>
                <?php endforeach; ?>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($matrixDays as $mDay): ?>
              <tr>
                <td style="padding:12px;font-weight:700;color:var(--gold);background:rgba(255,255,255,0.03);white-space:nowrap;border-bottom:1px solid var(--line);"><?= $mDay ?></td>
                <?php foreach ($matrixTimeSlots as $slot): ?>
                <?php if (!empty($slot['isBreak'])): ?>
                <td style="padding:10px;text-align:center;background:rgba(201,162,75,0.08);border-bottom:1px solid var(--line);vertical-align:middle;">
                  <span style="font-weight:700;color:var(--gold);font-size:11.5px;letter-spacing:1px;">BREAK</span>
                </td>
                <?php else:
                  $matchedEntry = null;
                  foreach ($timetableEntries as $ttItem) {
                      if (strtolower($ttItem['day_of_week']) === strtolower($mDay) && str_starts_with($ttItem['start_time'], $slot['start'])) {
                          $matchedEntry = $ttItem;
                          break;
                      }
                  }
                ?>
                <td style="padding:10px;border-bottom:1px solid var(--line);vertical-align:top;background:rgba(0,0,0,0.2);">
                  <?php if ($matchedEntry): ?>
                  <strong style="color:#fff;font-size:13px;display:block;"><?= htmlspecialchars($matchedEntry['subject_name']) ?></strong>
                  <span style="font-size:11px;color:var(--slate);display:block;margin-top:2px;">Prof. <?= htmlspecialchars($matchedEntry['faculty_name']) ?></span>
                  <?php else: ?>
                  <span style="font-size:11.5px;color:var(--slate);">Free Period</span>
                  <?php endif; ?>
                </td>
                <?php endif; ?>
                <?php endforeach; ?>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>

    <!-- ===================== TEST SCHEDULE ===================== -->
    <section class="tab" id="test_schedule">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;flex-wrap:wrap;gap:10px;">
        <div>
          <div class="section-heading" style="margin:0;">Test Schedule</div>
          <div style="font-size:12.5px;color:var(--slate);margin-top:2px;">Scheduled upcoming monthly tests and chapter quizzes for <?= htmlspecialchars($student['section_name']) ?></div>
        </div>
        <div>
          <span class="pill gold"><?= count($testScheduleEntries) ?> Test<?= count($testScheduleEntries)==1?'':'s' ?> Scheduled</span>
        </div>
      </div>

      <div class="card" style="padding:0;">
        <?php if (!empty($testScheduleEntries)): ?>
        <table>
          <thead>
            <tr>
              <th>Day &amp; Date</th>
              <th>Subject</th>
              <th>Syllabus / Test Coverage</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($testScheduleEntries as $ts):
              $formattedDate = date('D, M j, Y', strtotime($ts['test_date']));
              $isUpcoming = strtotime($ts['test_date']) >= strtotime(date('Y-m-d'));
            ?>
            <tr>
              <td class="mono" style="color:var(--gold-soft);font-weight:700;white-space:nowrap;"><?= htmlspecialchars($formattedDate) ?></td>
              <td><strong style="color:#fff;"><?= htmlspecialchars($ts['subject_name']) ?></strong></td>
              <td style="line-height:1.5;max-width:380px;white-space:normal;"><?= htmlspecialchars($ts['syllabus']) ?></td>
              <td>
                <span class="pill <?= $isUpcoming ? 'good' : 'sect' ?>"><?= $isUpcoming ? 'Upcoming' : 'Completed' ?></span>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php else: ?>
        <div style="text-align:center;color:var(--slate);padding:32px;">No test schedule entries recorded for your class section yet.</div>
        <?php endif; ?>
      </div>
    </section>

    <?php
    // Pivot Scheme of Studies entries for student's section
    $sosSubjectCols = ['Physics', 'Chemistry', 'Maths', 'Urdu', 'English', 'Pst/Isl'];
    $sosExistingSubs = array_values(array_unique(array_column($schemeOfStudiesEntries ?? [], 'subject_name')));
    foreach ($sosExistingSubs as $sub) {
        if (!in_array($sub, $sosSubjectCols)) {
            $sosSubjectCols[] = $sub;
        }
    }

    $sosDatesMap = [];
    foreach ($schemeOfStudiesEntries ?? [] as $sos) {
        $sDate = $sos['study_date'];
        if (!isset($sosDatesMap[$sDate])) {
            $sosDatesMap[$sDate] = ['day_name' => $sos['day_name'], 'topics' => []];
        }
        $sosDatesMap[$sDate]['topics'][$sos['subject_name']] = $sos['topic_title'];
    }
    ksort($sosDatesMap);
    ?>
    <!-- ===================== SCHEME OF STUDIES ===================== -->
    <section class="tab" id="scheme_of_studies">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;flex-wrap:wrap;gap:10px;">
        <div>
          <div class="section-heading" style="margin:0;">Scheme of Studies (Course Syllabus Matrix)</div>
          <div style="font-size:12.5px;color:var(--slate);margin-top:2px;">Daily course coverage matrix across subjects for <?= htmlspecialchars($student['section_name']) ?></div>
        </div>
        <div>
          <span class="pill gold"><?= count($sosDatesMap) ?> Date Row<?= count($sosDatesMap)==1?'':'s' ?> Mapped</span>
        </div>
      </div>

      <div class="card" style="padding:0;overflow-x:auto;">
        <?php if (!empty($sosDatesMap)): ?>
        <table style="width:100%;font-size:12.5px;">
          <thead>
            <tr>
              <th style="white-space:nowrap;">Day &amp; Date</th>
              <?php foreach ($sosSubjectCols as $subCol): ?>
              <th style="min-width:140px;"><?= htmlspecialchars($subCol) ?></th>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($sosDatesMap as $dateStr => $sosData):
              $formattedDate = date('D, M j, Y', strtotime($dateStr));
            ?>
            <tr>
              <td class="mono" style="color:var(--gold-soft);font-weight:700;white-space:nowrap;background:rgba(255,255,255,0.02);"><?= htmlspecialchars($formattedDate) ?></td>
              <?php foreach ($sosSubjectCols as $subCol):
                $topic = $sosData['topics'][$subCol] ?? '-';
              ?>
              <td style="white-space:normal;line-height:1.4;font-size:12px;color:<?= $topic === '-' ? 'var(--slate)' : '#fff' ?>;"><?= htmlspecialchars($topic) ?></td>
              <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php else: ?>
        <div style="text-align:center;color:var(--slate);padding:32px;">No scheme of studies entries mapped for your class section yet.</div>
        <?php endif; ?>
      </div>
    </section>

    <!-- ===================== 5. ATTENDANCE ===================== -->
    <section class="tab" id="attendance">
      <!-- ===================== ATTENDANCE CALENDAR (WALL CALENDAR FORMAT) ===================== -->
      <div class="card" style="margin-bottom:24px;">
        <!-- Month Title & Navigation Controls -->
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;padding-bottom:14px;border-bottom:1px solid var(--line);flex-wrap:wrap;gap:14px;">
          <div>
            <div style="font-size:11px;color:var(--gold-soft);letter-spacing:1px;text-transform:uppercase;font-weight:700;">Student Attendance Tracker</div>
            <h2 id="attCalMonthLabel" style="font-family:'Lora',serif;font-size:24px;font-weight:700;color:#fff;margin:4px 0 0 0;letter-spacing:0.5px;">AUGUST 2026</h2>
          </div>
          <div style="display:flex;align-items:center;gap:10px;">
            <button type="button" class="submit-btn" onclick="changeAttMonth(-1)" style="padding:8px 16px;font-size:13px;font-weight:700;background:rgba(255,255,255,0.08);color:#fff;border:1px solid var(--line);border-radius:8px;cursor:pointer;display:inline-flex;align-items:center;gap:6px;">
              ◀ Previous Month
            </button>
            <button type="button" class="submit-btn" onclick="changeAttMonth(1)" style="padding:8px 16px;font-size:13px;font-weight:700;background:rgba(255,255,255,0.08);color:#fff;border:1px solid var(--line);border-radius:8px;cursor:pointer;display:inline-flex;align-items:center;gap:6px;">
              Next Month ▶
            </button>
          </div>
        </div>

        <!-- Legend Bar -->
        <div style="display:flex;gap:18px;flex-wrap:wrap;margin-bottom:18px;padding:12px 16px;background:rgba(0,0,0,0.3);border-radius:10px;font-size:12.5px;border:1px solid var(--line);">
          <div style="display:flex;align-items:center;gap:7px;">
            <span style="width:14px;height:14px;border-radius:4px;background:var(--success);display:inline-block;"></span>
            <span style="font-weight:600;">Present</span>
          </div>
          <div style="display:flex;align-items:center;gap:7px;">
            <span style="width:14px;height:14px;border-radius:4px;background:var(--alert);display:inline-block;"></span>
            <span style="font-weight:600;">Absent</span>
          </div>
          <div style="display:flex;align-items:center;gap:7px;">
            <span style="width:14px;height:14px;border-radius:4px;background:#e6a23c;display:inline-block;"></span>
            <span style="font-weight:600;">Late</span>
          </div>
          <div style="display:flex;align-items:center;gap:7px;">
            <span style="width:14px;height:14px;border-radius:4px;background:var(--gold);display:inline-block;"></span>
            <span style="font-weight:600;">Leave</span>
          </div>
          <div style="display:flex;align-items:center;gap:7px;">
            <span style="width:14px;height:14px;border-radius:4px;background:rgba(255,255,255,0.05);border:1px dashed rgba(255,255,255,0.2);display:inline-block;"></span>
            <span style="color:var(--slate);">Upcoming Future Date</span>
          </div>
          <div style="display:flex;align-items:center;gap:7px;">
            <span style="width:14px;height:14px;border-radius:4px;background:rgba(255,82,82,0.15);border:1px solid rgba(255,82,82,0.3);display:inline-block;"></span>
            <span style="color:#ff6b6b;font-weight:600;">Sunday Off</span>
          </div>
        </div>

        <!-- 7-Column Wall Calendar Grid (Sunday to Saturday) -->
        <div style="overflow-x:auto;">
          <table id="attCalendarGridTable" style="width:100%;border-collapse:separate;border-spacing:6px;min-width:700px;text-align:left;">
            <thead>
              <tr>
                <th style="padding:12px 8px;color:#ff5252;font-size:13px;font-weight:800;letter-spacing:1px;text-transform:uppercase;width:14.28%;text-align:center;">Sunday</th>
                <th style="padding:12px 8px;color:#fff;font-size:13px;font-weight:700;letter-spacing:1px;text-transform:uppercase;width:14.28%;text-align:center;">Monday</th>
                <th style="padding:12px 8px;color:#fff;font-size:13px;font-weight:700;letter-spacing:1px;text-transform:uppercase;width:14.28%;text-align:center;">Tuesday</th>
                <th style="padding:12px 8px;color:#fff;font-size:13px;font-weight:700;letter-spacing:1px;text-transform:uppercase;width:14.28%;text-align:center;">Wednesday</th>
                <th style="padding:12px 8px;color:#fff;font-size:13px;font-weight:700;letter-spacing:1px;text-transform:uppercase;width:14.28%;text-align:center;">Thursday</th>
                <th style="padding:12px 8px;color:#fff;font-size:13px;font-weight:700;letter-spacing:1px;text-transform:uppercase;width:14.28%;text-align:center;">Friday</th>
                <th style="padding:12px 8px;color:#ff5252;font-size:13px;font-weight:800;letter-spacing:1px;text-transform:uppercase;width:14.28%;text-align:center;">Saturday</th>
              </tr>
            </thead>
            <tbody id="attCalendarTbody">
              <?= $initialCalHTML ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="card" style="margin-top:24px;">
        <div class="section-heading" style="margin-top:0;">Overall Standing &amp; Summary</div>
        <div style="display:flex;align-items:center;justify-content:space-around;flex-wrap:wrap;gap:20px;">
          <div class="ring-wrap">
            <svg width="150" height="150" viewBox="0 0 160 160">
              <circle cx="80" cy="80" r="68" fill="none" stroke="rgba(255,255,255,0.08)" stroke-width="14"/>
              <circle cx="80" cy="80" r="68" fill="none" stroke="<?= $attPct>=75?'#C9A24B':'#E28398' ?>" stroke-width="14" stroke-linecap="round" stroke-dasharray="427" stroke-dashoffset="<?= max(0, 427 - (427 * $attPct / 100)) ?>" transform="rotate(-90 80 80)"/>
              <text x="80" y="86" text-anchor="middle" class="ring-figure"><?= $attPct ?>%</text>
            </svg>
            <div class="ring-caption">Board requirement to sit in annual exams is at least 75% attendance.</div>
          </div>
          <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:20px;text-align:center;min-width:320px;">
            <div style="background:rgba(93,186,141,0.1);padding:14px;border-radius:10px;border:1px solid rgba(93,186,141,0.3);"><div style="font-family:'Lora',serif;font-size:24px;font-weight:700;color:var(--success);"><?= $presentDays ?></div><div style="font-size:12px;color:var(--slate);margin-top:4px;">Present</div></div>
            <div style="background:rgba(226,131,152,0.1);padding:14px;border-radius:10px;border:1px solid rgba(226,131,152,0.3);"><div style="font-family:'Lora',serif;font-size:24px;font-weight:700;color:var(--alert);"><?= $absentDays ?></div><div style="font-size:12px;color:var(--slate);margin-top:4px;">Absent</div></div>
            <div style="background:rgba(230,162,60,0.1);padding:14px;border-radius:10px;border:1px solid rgba(230,162,60,0.3);"><div style="font-family:'Lora',serif;font-size:24px;font-weight:700;color:#e6a23c;"><?= $lateDays ?></div><div style="font-size:12px;color:var(--slate);margin-top:4px;">Late</div></div>
            <div style="background:rgba(201,162,75,0.1);padding:14px;border-radius:10px;border:1px solid rgba(201,162,75,0.3);"><div style="font-family:'Lora',serif;font-size:24px;font-weight:700;color:var(--gold);"><?= $leaveDays ?></div><div style="font-size:12px;color:var(--slate);margin-top:4px;">Leave</div></div>
          </div>
        </div>
      </div>

      <div class="section-heading" style="margin-top:28px;">Detailed Attendance History Log</div>
      <div class="card" style="padding:0;">
        <table>
          <tr><th>Date</th><th>Day</th><th>Status</th><th>Time Marked</th><th>Marked By</th></tr>
          <?php if (empty($attendanceLog)): ?>
          <tr><td colspan="5" style="text-align:center;color:var(--slate);padding:24px;">No attendance records found.</td></tr>
          <?php else: ?>
          <?php foreach ($attendanceLog as $al): ?>
          <?php
            $pillCls = 'good';
            if ($al['status']==='Absent') $pillCls = 'warn';
            if ($al['status']==='Late') $pillCls = 'midterm';
            if ($al['status']==='Leave') $pillCls = 'gold';
          ?>
          <tr>
            <td class="mono"><?= date('M j, Y', strtotime($al['attendance_date'])) ?></td>
            <td><?= date('l', strtotime($al['attendance_date'])) ?></td>
            <td><span class="pill <?= $pillCls ?>"><?= htmlspecialchars($al['status']) ?></span></td>
            <td class="mono"><?= $al['marked_at'] ? date('g:i A', strtotime($al['marked_at'])) : '08:30 AM' ?></td>
            <td><?= htmlspecialchars($al['marked_by_name'] ?? 'Faculty Teacher') ?></td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </table>
      </div>
    </section>

    <!-- ===================== 6. ASSIGNMENTS ===================== -->
    <section class="tab" id="assignments">
      <div class="section-heading" style="margin-top:0;">
        Course Assignments
        <span class="count"><?= count($assignmentsList) ?> total</span>
      </div>

      <div class="card" style="padding:0;">
        <table>
          <tr><th>Subject</th><th>Assignment Title</th><th>Deadline</th><th>Status</th><th>Marks</th><th>Action</th></tr>
          <?php if (empty($assignmentsList)): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--slate);padding:24px;">No assignments found for your courses.</td></tr>
          <?php else: ?>
          <?php foreach ($assignmentsList as $asg): ?>
          <?php
            $statusStr = 'Pending';
            $pillClass = 'pending';
            if ($asg['submitted_at']) {
                if ($asg['sub_marks'] !== null) {
                    $statusStr = 'Graded';
                    $pillClass = 'good';
                } else {
                    $statusStr = 'Submitted';
                    $pillClass = 'submitted';
                }
            } elseif ($asg['deadline'] < date('Y-m-d')) {
                $statusStr = 'Overdue / Late';
                $pillClass = 'warn';
            }
          ?>
          <tr>
            <td><strong><?= htmlspecialchars($asg['subject_name']) ?></strong><br><span style="font-size:11px;color:var(--slate);"><?= htmlspecialchars($asg['faculty_name']) ?></span></td>
            <td>
              <strong><?= htmlspecialchars($asg['title']) ?></strong>
              <div style="font-size:12px;color:var(--slate);margin-top:2px;"><?= htmlspecialchars(substr($asg['description'], 0, 80)) ?>...</div>
            </td>
            <td class="mono"><?= date('M j, Y', strtotime($asg['deadline'])) ?></td>
            <td><span class="pill <?= $pillClass ?>"><?= $statusStr ?></span></td>
            <td class="mono">
              <?= $asg['sub_marks'] !== null ? (float)$asg['sub_marks'].' / '.$asg['total_marks'] : '— / '.$asg['total_marks'] ?>
            </td>
            <td>
              <button class="submit-btn" style="padding:5px 12px;font-size:11.5px;" onclick="openSubmitModal(<?= $asg['id'] ?>, '<?= htmlspecialchars(addslashes($asg['title'])) ?>', '<?= htmlspecialchars(addslashes($asg['submission_text'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($asg['file_url'] ?? '')) ?>')">
                <?= $asg['submitted_at'] ? 'View / Edit Work' : 'Submit Work' ?>
              </button>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </table>
      </div>
    </section>

    <!-- ===================== 7. EXAMS & DATE SHEETS ===================== -->
    <section class="tab" id="exams">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;flex-wrap:wrap;gap:10px;">
        <div>
          <div class="section-heading" style="margin:0;">Official Examination Date Sheet</div>
          <div style="font-size:12.5px;color:var(--slate);margin-top:2px;">Scheduled term, midterm, and board examination papers for <?= htmlspecialchars($student['section_name']) ?></div>
        </div>
        <div>
          <span class="pill gold"><?= count($examDateSheetEntries) ?> Exam Paper<?= count($examDateSheetEntries)==1?'':'s' ?> Scheduled</span>
        </div>
      </div>

      <div class="card" style="padding:0;margin-bottom:24px;">
        <?php if (!empty($examDateSheetEntries)): ?>
        <table>
          <thead>
            <tr>
              <th>Exam Title</th>
              <th>Day &amp; Date</th>
              <th>Time Slot</th>
              <th>Subject</th>
              <th>Exam Room / Hall</th>
              <th>Total Marks</th>
              <th>Syllabus / Coverage</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($examDateSheetEntries as $ex):
              $formattedDate = date('D, M j, Y', strtotime($ex['exam_date']));
              $isUpcoming = strtotime($ex['exam_date']) >= strtotime(date('Y-m-d'));
            ?>
            <tr>
              <td><strong style="color:var(--gold-soft);"><?= htmlspecialchars($ex['exam_title']) ?></strong></td>
              <td class="mono" style="color:#fff;white-space:nowrap;"><?= htmlspecialchars($formattedDate) ?></td>
              <td class="mono"><?= date('g:i A', strtotime($ex['start_time'])) ?> – <?= date('g:i A', strtotime($ex['end_time'])) ?></td>
              <td><strong style="color:#fff;"><?= htmlspecialchars($ex['subject_name']) ?></strong></td>
              <td><span class="pill gold"><?= htmlspecialchars($ex['room']) ?></span></td>
              <td class="mono"><?= (int)$ex['total_marks'] ?> Marks</td>
              <td style="line-height:1.4;max-width:240px;white-space:normal;"><?= htmlspecialchars($ex['syllabus_coverage'] ?: 'Complete Syllabus') ?></td>
              <td>
                <span class="pill <?= $isUpcoming ? 'good' : 'sect' ?>"><?= $isUpcoming ? 'Upcoming' : 'Completed' ?></span>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php else: ?>
        <div style="text-align:center;color:var(--slate);padding:32px;">No official exam date sheet published for your class section yet.</div>
        <?php endif; ?>
      </div>
    </section>

    <!-- ===================== 8. RESULTS & GRADES ===================== -->
    <section class="tab" id="results">
      <div style="background:var(--navy);border:1px solid var(--line);border-radius:12px;padding:22px 28px;margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;">
        <div>
          <div style="font-size:11px;color:var(--gold-soft);letter-spacing:1px;text-transform:uppercase;">Academic Standing</div>
          <div style="font-family:'Lora',serif;font-size:32px;font-weight:700;color:#fff;margin-top:2px;"><?= $overallPct ?>% Overall</div>
          <div style="font-size:12.5px;color:var(--slate);margin-top:2px;"><?= (int)$gotMarks ?> Marks Obtained out of <?= (int)$totalMarks ?> Total Marks</div>
        </div>
        <div style="display:flex;gap:12px;">
          <button class="submit-btn" onclick="window.print()">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Print Transcript
          </button>
        </div>
      </div>

      <!-- Subject-Wise Performance Summary -->
      <div class="section-heading" style="margin-top:0;">Subject Performance Summary</div>
      <div class="card" style="padding:0;margin-bottom:24px;">
        <table>
          <tr><th>Subject</th><th>Tests Graded</th><th>Marks Obtained</th><th>Total Marks</th><th>Percentage</th><th>Grade</th></tr>
          <?php foreach ($subjectPerformance as $sp): ?>
          <?php
            $sPct = $sp['max_marks'] > 0 ? round(($sp['got_marks'] / $sp['max_marks']) * 100, 1) : 0;
            $sGrade = 'F';
            if ($sPct >= 90) $sGrade = 'A+';
            elseif ($sPct >= 80) $sGrade = 'A';
            elseif ($sPct >= 70) $sGrade = 'B+';
            elseif ($sPct >= 60) $sGrade = 'B';
            elseif ($sPct >= 50) $sGrade = 'C';
          ?>
          <tr>
            <td><strong><?= htmlspecialchars($sp['subject_name']) ?></strong></td>
            <td class="mono"><?= (int)$sp['tests_taken'] ?> Tests</td>
            <td class="mono"><?= (float)$sp['got_marks'] ?></td>
            <td class="mono"><?= (float)$sp['max_marks'] ?></td>
            <td class="mono" style="color:var(--gold);"><?= $sPct ?>%</td>
            <td><span class="pill good"><?= $sGrade ?></span></td>
          </tr>
          <?php endforeach; ?>
        </table>
      </div>

      <!-- Term-Wise Results Tables -->
      <div class="section-heading">Monthly Test Results</div>
      <div class="card" style="padding:0;margin-bottom:24px;">
        <table>
          <tr><th>Test No.</th><th>Date</th><th>Subject</th><th>Marks Obtained</th><th>Total Marks</th><th>Grade</th></tr>
          <?php if (empty($monthlyResults)): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--slate);padding:20px;">No monthly test results recorded yet.</td></tr>
          <?php else: ?>
          <?php foreach ($monthlyResults as $mr): ?>
          <tr>
            <td class="mono"><?= htmlspecialchars($mr['test_no'] ?: 'MT-01') ?></td>
            <td class="mono"><?= date('M j, Y', strtotime($mr['test_date'])) ?></td>
            <td><strong><?= htmlspecialchars($mr['subject_name']) ?></strong></td>
            <td class="mono"><?= $mr['marks_obtained'] !== null ? (float)$mr['marks_obtained'] : '—' ?></td>
            <td class="mono"><?= (int)$mr['total_marks'] ?></td>
            <td><span class="pill good"><?= htmlspecialchars($mr['grade'] ?: 'A+') ?></span></td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </table>
      </div>
    </section>

    <!-- ===================== 9. STUDY MATERIALS ===================== -->
    <section class="tab" id="materials">
      <div class="section-heading" style="margin-top:0;">
        Course Study Materials &amp; Resources
        <span class="count"><?= count($studyMaterialsList) ?> available</span>
      </div>

      <div class="grid" style="grid-template-columns:repeat(3,1fr);">
        <?php if (empty($studyMaterialsList)): ?>
        <div class="card" style="grid-column:1/-1;text-align:center;color:var(--slate);padding:30px;">
          No study materials uploaded for your section yet.
        </div>
        <?php else: ?>
        <?php foreach ($studyMaterialsList as $mat): ?>
        <div class="card" style="display:flex;flex-direction:column;justify-content:space-between;">
          <div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
              <span class="pill gold"><?= htmlspecialchars($mat['material_type']) ?></span>
              <span style="font-size:11px;color:var(--slate);"><?= date('M j', strtotime($mat['created_at'])) ?></span>
            </div>
            <h3 style="font-family:'Lora',serif;font-size:16px;font-weight:700;color:#fff;"><?= htmlspecialchars($mat['title']) ?></h3>
            <p style="font-size:12px;color:var(--gold);margin-top:2px;"><?= htmlspecialchars($mat['subject_name']) ?> · <?= htmlspecialchars($mat['faculty_name']) ?></p>
            <p style="font-size:12.5px;color:var(--slate);margin-top:8px;"><?= htmlspecialchars($mat['description']) ?></p>
          </div>

          <div style="margin-top:16px;padding-top:12px;border-top:1px solid rgba(255,255,255,0.06);">
            <a href="<?= htmlspecialchars($mat['material_url'] ?: '#') ?>" target="_blank" class="submit-btn" style="width:100%;justify-content:center;text-decoration:none;font-size:12px;">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
              Open Resource
            </a>
          </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>

    <!-- ===================== 10. ANNOUNCEMENTS ===================== -->
    <section class="tab" id="announcements">
      <div class="two-col">
        <div>
          <div class="section-heading" style="margin-top:0;">Faculty &amp; Class Notices</div>
          <?php if (empty($facultyNoticesList)): ?>
          <div class="card" style="color:var(--slate);text-align:center;padding:24px;">No class notices published yet.</div>
          <?php else: ?>
          <?php foreach ($facultyNoticesList as $fn): ?>
          <div class="card" style="margin-bottom:14px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
              <span class="pill gold"><?= htmlspecialchars($fn['faculty_name']) ?></span>
              <span class="mono" style="font-size:11px;color:var(--slate);"><?= date('M j, Y', strtotime($fn['created_at'])) ?></span>
            </div>
            <h3 style="font-family:'Lora',serif;font-size:16px;font-weight:700;color:#fff;"><?= htmlspecialchars($fn['title']) ?></h3>
            <p style="font-size:13px;color:var(--slate);margin-top:6px;line-height:1.5;"><?= htmlspecialchars($fn['body']) ?></p>
          </div>
          <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <div>
          <div class="section-heading" style="margin-top:0;">College Events</div>
          <?php if (empty($activitiesList)): ?>
          <div class="card" style="color:var(--slate);text-align:center;padding:24px;">No upcoming college events scheduled yet.</div>
          <?php else: ?>
          <?php foreach ($activitiesList as $ev): ?>
          <div class="card" style="margin-bottom:14px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
              <span class="pill midterm"><?= htmlspecialchars($ev['category']) ?></span>
              <span class="mono" style="font-size:11px;color:var(--gold);"><?= date('M j, Y', strtotime($ev['activity_date'])) ?></span>
            </div>
            <h3 style="font-family:'Lora',serif;font-size:16px;font-weight:700;color:#fff;"><?= htmlspecialchars($ev['title']) ?></h3>
            <p style="font-size:12.5px;color:var(--slate);margin-top:6px;"><?= htmlspecialchars($ev['description']) ?></p>
            <div style="font-size:11.5px;color:var(--slate);margin-top:8px;display:flex;gap:12px;">
              <span>📍 Venue: <strong style="color:#fff;"><?= htmlspecialchars($ev['venue']) ?></strong></span>
              <span>⏰ <strong style="color:var(--gold-soft);"><?= date('g:i A', strtotime($ev['start_time'])) ?></strong></span>
            </div>
          </div>
          <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <!-- ===================== 11. EVENTS & ACTIVITIES ===================== -->
    <section class="tab" id="activities">
      <div class="section-heading">College Events &amp; Activities</div>
      <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:18px;">
        <?php if ($activitiesList): foreach ($activitiesList as $act): ?>
        <div class="card">
          <span class="pill gold"><?= htmlspecialchars($act['category']) ?></span>
          <h3 style="font-family:'Lora',serif;font-size:18px;color:#fff;margin-top:8px;"><?= htmlspecialchars($act['title']) ?></h3>
          <p style="font-size:12.5px;color:var(--slate);margin-top:4px;"><?= htmlspecialchars($act['description'] ?? '') ?></p>
          <div style="margin-top:14px;padding-top:12px;border-top:1px solid var(--line);font-size:12.5px;color:var(--slate);display:flex;flex-direction:column;gap:4px;">
            <div>Date &amp; Time: <strong style="color:var(--gold-soft);"><?= htmlspecialchars($act['activity_date']) ?> (<?= date('h:i A', strtotime($act['start_time'])) ?> – <?= date('h:i A', strtotime($act['end_time'])) ?>)</strong></div>
            <div>Venue: <strong style="color:#fff;"><?= htmlspecialchars($act['venue']) ?></strong></div>
            <div>Faculty Supervisor: <strong style="color:#fff;">Prof. <?= htmlspecialchars($act['supervisor_name'] ?? 'Faculty Staff') ?></strong></div>
            <div>Target: <span class="pill sect"><?= htmlspecialchars($act['target_section_name'] ?? 'All Sections') ?></span></div>
          </div>
        </div>
        <?php endforeach; else: ?>
        <div class="card" style="text-align:center;color:var(--slate);padding:32px;grid-column:1/-1;">No co-curricular activities scheduled for your class section.</div>
        <?php endif; ?>
      </div>
    </section>

    <!-- ===================== 11. NOTIFICATIONS ===================== -->
    <section class="tab" id="notifications">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;">
        <div class="section-heading" style="margin:0;">System Notifications &amp; Alerts</div>
        <form method="post" action="student.php?roll=<?= urlencode($student['roll_no']) ?>#notifications">
          <input type="hidden" name="action" value="read_notification">
          <button type="submit" name="read_all" value="1" class="submit-btn" style="padding:6px 14px;font-size:11.5px;">Mark All as Read</button>
        </form>
      </div>

      <div class="card" style="padding:0;">
        <?php if (empty($notificationsList)): ?>
        <div style="padding:30px;text-align:center;color:var(--slate);">No notifications found.</div>
        <?php else: ?>
        <?php foreach ($notificationsList as $notif): ?>
        <div style="padding:16px 20px;border-bottom:1px solid rgba(255,255,255,0.06);display:flex;align-items:flex-start;justify-content:space-between;background:<?= $notif['is_read']?'transparent':'rgba(201,162,75,0.06)' ?>;">
          <div>
            <div style="display:flex;align-items:center;gap:8px;">
              <span class="pill <?= $notif['is_read']?'pending':'gold' ?>"><?= strtoupper($notif['type']) ?></span>
              <strong style="font-size:13.5px;"><?= htmlspecialchars($notif['title']) ?></strong>
            </div>
            <p style="font-size:12.5px;color:var(--slate);margin-top:4px;"><?= htmlspecialchars($notif['message']) ?></p>
            <div style="font-size:11px;color:var(--slate);margin-top:6px;"><?= date('M j, Y · g:i A', strtotime($notif['created_at'])) ?></div>
          </div>
          <?php if (!$notif['is_read']): ?>
          <form method="post" action="student.php?roll=<?= urlencode($student['roll_no']) ?>#notifications">
            <input type="hidden" name="action" value="read_notification">
            <input type="hidden" name="notif_id" value="<?= $notif['id'] ?>">
            <button type="submit" class="submit-btn" style="padding:4px 10px;font-size:10.5px;">Mark Read</button>
          </form>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>

    <!-- ===================== 12. HELP & SUPPORT ===================== -->
    <section class="tab" id="support">
      <div class="two-col">
        <div>
          <div class="section-heading" style="margin-top:0;">Frequently Asked Questions</div>
          <div class="card" style="margin-bottom:14px;">
            <strong style="font-size:14px;color:var(--gold);">What is the minimum attendance requirement?</strong>
            <p style="font-size:12.5px;color:var(--slate);margin-top:6px;line-height:1.5;">Horizon Intermediate College rules mandate at least 75% overall lecture attendance to be eligible to sit for Board Examinations.</p>
          </div>
          <div class="card" style="margin-bottom:14px;">
            <strong style="font-size:14px;color:var(--gold);">How are assignment grades calculated?</strong>
            <p style="font-size:12.5px;color:var(--slate);margin-top:6px;line-height:1.5;">Faculty members review assignment submissions and assign marks out of total points, which contribute to your internal assessment record.</p>
          </div>
          <div class="card">
            <strong style="font-size:14px;color:var(--gold);">Who should I contact for timetable changes?</strong>
            <p style="font-size:12.5px;color:var(--slate);margin-top:6px;line-height:1.5;">Please reach out to your Class Teacher (<?= htmlspecialchars($student['class_teacher_name'] ?? 'Administration') ?>) or submit a query using the support form.</p>
          </div>
        </div>

        <div>
          <div class="form-panel">
            <div class="section-heading" style="margin-top:0;">Submit Support Query</div>
            <form method="post" action="student.php?roll=<?= urlencode($student['roll_no']) ?>#support">
              <input type="hidden" name="action" value="submit_support">
              <div class="field">
                <label>Subject / Topic</label>
                <input type="text" name="support_subject" placeholder="e.g. Timetable conflict or portal issue" required>
              </div>
              <div class="field">
                <label>Query Description</label>
                <textarea name="support_message" rows="4" placeholder="Describe your question or technical issue..." required></textarea>
              </div>
              <button type="submit" class="submit-btn">Send Query</button>
            </form>
          </div>
        </div>
      </div>
    </section>
    <!-- SETTINGS TAB -->
    <section class="tab" id="settings">
      <div class="card" style="max-width:540px;">
        <h3 style="font-family:'Lora',serif;font-size:20px;color:#fff;margin-bottom:6px;">Settings — Change Password</h3>
        <p style="font-size:13.5px;color:var(--slate);margin-bottom:24px;">Update your Student portal password. The new password will work immediately on your next login.</p>
        
        <form class="panel" method="post" action="student.php#settings">
          <input type="hidden" name="action" value="change_student_password">
          <div class="field" style="margin-bottom:16px;">
            <label style="font-size:12px;font-weight:700;color:var(--gold-soft);text-transform:uppercase;">Current Password</label>
            <input type="password" name="current_password" required placeholder="Enter current student password" style="width:100%;padding:12px;background:var(--paper);border:1px solid var(--line);border-radius:8px;color:#fff;">
          </div>
          <div class="field" style="margin-bottom:16px;">
            <label style="font-size:12px;font-weight:700;color:var(--gold-soft);text-transform:uppercase;">New Password</label>
            <input type="password" name="new_password" required placeholder="Enter new password (min 6 characters)" style="width:100%;padding:12px;background:var(--paper);border:1px solid var(--line);border-radius:8px;color:#fff;">
          </div>
          <div class="field" style="margin-bottom:24px;">
            <label style="font-size:12px;font-weight:700;color:var(--gold-soft);text-transform:uppercase;">Confirm New Password</label>
            <input type="password" name="confirm_password" required placeholder="Re-enter new password" style="width:100%;padding:12px;background:var(--paper);border:1px solid var(--line);border-radius:8px;color:#fff;">
          </div>
          <button type="submit" class="submit-btn" style="width:100%;padding:12px;background:var(--gold);color:#09111f;font-weight:700;border:none;border-radius:8px;cursor:pointer;">Update Student Password</button>
        </form>
      </div>
    </section>
  </main>
</div>

<!-- ===================== MODALS ===================== -->
<!-- Assignment Submission Modal -->
<div class="modal-overlay" id="submitModal">
  <div class="modal-box">
    <div class="modal-head">
      <h3 id="asgnModalTitle">Submit Assignment</h3>
      <button class="modal-close" onclick="closeSubmitModal()">&times;</button>
    </div>
    <form method="post" action="student.php?roll=<?= urlencode($student['roll_no']) ?>#assignments">
      <input type="hidden" name="action" value="submit_assignment">
      <input type="hidden" name="assignment_id" id="modalAsgnId" value="">
      <div class="field">
        <label>Submission Text / Solution Notes</label>
        <textarea name="submission_text" id="modalSubText" rows="4" placeholder="Type your answer, step-by-step solution, or submission notes here..." required></textarea>
      </div>
      <div class="field">
        <label>Work Link / File URL (Optional)</label>
        <input type="url" name="file_url" id="modalFileUrl" placeholder="https://drive.google.com/your-file-link">
      </div>
      <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px;">
        <button type="button" class="submit-btn" style="background:var(--cream);color:var(--slate);border:1px solid var(--line);" onclick="closeSubmitModal()">Cancel</button>
        <button type="submit" class="submit-btn">Confirm Submission</button>
      </div>
    </form>
  </div>
</div>

<!-- Course Details Modal -->
<div class="modal-overlay" id="courseModal">
  <div class="modal-box">
    <div class="modal-head">
      <h3 id="courseModalName">Course Details</h3>
      <button class="modal-close" onclick="closeCourseModal()">&times;</button>
    </div>
    <div id="courseModalContent" style="font-size:13px;color:var(--slate);line-height:1.6;">
      <!-- Content populated dynamically -->
    </div>
  </div>
</div>

<!-- Toast element -->
<div class="toast" id="toast"></div>

<!-- ===================== JAVASCRIPT ===================== -->
<script>
const navButtons = document.querySelectorAll('.nav-btn');
const tabs       = document.querySelectorAll('.tab');
const pageTitle  = document.getElementById('pageTitle');
const pageSub    = document.getElementById('pageSub');
const sidebar    = document.getElementById('sidebar');
const sideOver   = document.getElementById('sideOverlay');
const hamburger  = document.getElementById('hamburger');
const profileFooterBtn = document.getElementById('profileFooterBtn');

function switchToTab(tabId) {
  tabs.forEach(t => t.classList.remove('active'));
  navButtons.forEach(b => b.classList.remove('active'));
  const targetTab = document.getElementById(tabId);
  if (targetTab) targetTab.classList.add('active');

  navButtons.forEach(b => {
    if (b.dataset.tab === tabId) {
      b.classList.add('active');
      pageTitle.textContent = b.dataset.title;
      pageSub.textContent   = b.dataset.sub;
    }
  });

  if (tabId === 'profile') {
    profileFooterBtn.classList.add('active');
    pageTitle.textContent = 'My Profile';
    pageSub.textContent   = 'View and edit your personal & contact details';
  } else {
    profileFooterBtn.classList.remove('active');
  }
}

navButtons.forEach(btn => {
  btn.addEventListener('click', () => {
    switchToTab(btn.dataset.tab);
    sidebar.classList.remove('open');
    sideOver.classList.remove('open');
  });
});

profileFooterBtn.addEventListener('click', () => {
  switchToTab('profile');
  sidebar.classList.remove('open');
  sideOver.classList.remove('open');
});

hamburger.addEventListener('click', () => {
  sidebar.classList.add('open');
  sideOver.classList.add('open');
});
sideOver.addEventListener('click', () => {
  sidebar.classList.remove('open');
  sideOver.classList.remove('open');
});

// Timetable Day Filters
const ttDayBtns = document.querySelectorAll('.tt-day-btn');
ttDayBtns.forEach(btn => {
  btn.addEventListener('click', () => {
    ttDayBtns.forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('.tt-panel').forEach(p => p.classList.remove('active'));
    const day = btn.dataset.day;
    const targetPanel = document.getElementById('tt_' + day);
    if (targetPanel) targetPanel.classList.add('active');
  });
});

// Modals
function openSubmitModal(asgnId, title, subText = '', fileUrl = '') {
  document.getElementById('modalAsgnId').value = asgnId;
  document.getElementById('asgnModalTitle').textContent = 'Submit: ' + title;
  document.getElementById('modalSubText').value = subText;
  document.getElementById('modalFileUrl').value = fileUrl;
  document.getElementById('submitModal').classList.add('open');
}
function closeSubmitModal() {
  document.getElementById('submitModal').classList.remove('open');
}

function openCourseModal(name, faculty, email, syllPct) {
  document.getElementById('courseModalName').textContent = name;
  document.getElementById('courseModalContent').innerHTML = `
    <div style="background:var(--cream);border:1px solid var(--line);border-radius:10px;padding:14px;margin-bottom:16px;">
      <div><span style="color:var(--slate);">Course Instructor:</span> <strong style="color:#fff;">${faculty}</strong></div>
      <div><span style="color:var(--slate);">Instructor Email:</span> <span style="color:var(--gold);">${email}</span></div>
      <div><span style="color:var(--slate);">Syllabus Coverage:</span> <strong style="color:var(--success);">${syllPct}% Completed</strong></div>
    </div>
    <p>This course covers all prescribed Board of Intermediate & Secondary Education guidelines. Lecture materials, problem sets, and assignment files can be found under the Study Materials tab.</p>
  `;
  document.getElementById('courseModal').classList.add('open');
}
function closeCourseModal() {
  document.getElementById('courseModal').classList.remove('open');
}

function esc(str) {
  if (str === null || str === undefined) return '';
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

// Monthly Attendance Calendar Engine
const attDateMap = <?= json_encode($attendanceDateMap ?? []) ?>;
let curCalYear = new Date().getFullYear();
let curCalMonth = new Date().getMonth();

function renderAttendanceCalendar(year, month) {
  try {
    const tbody = document.getElementById('attCalendarTbody');
    const label = document.getElementById('attCalMonthLabel');
    if (!tbody || !label) return;

    const firstDay = new Date(year, month, 1);
    const lastDay  = new Date(year, month + 1, 0);

    const monthNames = ["JANUARY", "FEBRUARY", "MARCH", "APRIL", "MAY", "JUNE", "JULY", "AUGUST", "SEPTEMBER", "OCTOBER", "NOVEMBER", "DECEMBER"];
    label.textContent = `${monthNames[month]} ${year}`;

    let startOffset = firstDay.getDay(); // 0 = Sunday, 1 = Monday ... 6 = Saturday

    let html = "<tr>";
    let colCount = 0;

    // Blank preceding cells
    for (let i = 0; i < startOffset; i++) {
      html += `<td style="padding:12px;background:rgba(0,0,0,0.2);border:1px solid rgba(255,255,255,0.03);"></td>`;
      colCount++;
    }

    const totalDays = lastDay.getDate();
    const todayObj = new Date();
    const todayStr = `${todayObj.getFullYear()}-${String(todayObj.getMonth() + 1).padStart(2, '0')}-${String(todayObj.getDate()).padStart(2, '0')}`;

    for (let d = 1; d <= totalDays; d++) {
      if (colCount > 0 && colCount % 7 === 0) {
        html += `</tr><tr>`;
      }

      const mPadded = String(month + 1).padStart(2, '0');
      const dPadded = String(d).padStart(2, '0');
      const dStr = `${year}-${mPadded}-${dPadded}`;
      const dStrUnpadded = `${year}-${month + 1}-${d}`;

      const entry = attDateMap[dStr] || attDateMap[dStrUnpadded];
      const isToday = dStr === todayStr;
      const isFuture = dStr > todayStr;
      const dayColIdx = colCount % 7; // 0 = Sun, 6 = Sat

      let bgStyle = 'background:rgba(255,255,255,0.02);border:1px solid var(--line);';
      let dateColor = '#fff';
      let badgeHTML = '<span style="font-size:10px;color:var(--slate);display:block;margin-top:6px;">—</span>';
      let tooltip = `${monthNames[month]} ${d}, ${year}`;

      if (isFuture) {
        // Future dates formatting
        bgStyle = 'background:rgba(255,255,255,0.01);border:1px dashed rgba(255,255,255,0.12);';
        dateColor = 'rgba(255,255,255,0.35)';
        badgeHTML = `<span style="background:rgba(255,255,255,0.05);color:rgba(255,255,255,0.4);padding:2px 6px;border-radius:4px;font-size:10px;font-weight:600;display:inline-block;margin-top:6px;border:1px solid rgba(255,255,255,0.08);">Upcoming</span>`;
        tooltip += ' (Upcoming Future Date)';
      } else if (entry) {
        const st = entry.status;
        tooltip += `: ${st} (Marked at ${entry.time} by ${entry.marked_by})`;

        if (st === 'Present') {
          bgStyle = 'background:rgba(93,186,141,0.18);border:1px solid rgba(93,186,141,0.45);box-shadow:inset 0 0 10px rgba(93,186,141,0.1);';
          badgeHTML = `<span style="background:var(--success);color:#09111f;padding:3px 8px;border-radius:5px;font-size:11px;font-weight:700;display:inline-block;margin-top:6px;letter-spacing:0.3px;">Present</span>`;
        } else if (st === 'Absent') {
          bgStyle = 'background:rgba(226,131,152,0.22);border:1px solid rgba(226,131,152,0.5);box-shadow:inset 0 0 10px rgba(226,131,152,0.1);';
          badgeHTML = `<span style="background:var(--alert);color:#fff;padding:3px 8px;border-radius:5px;font-size:11px;font-weight:700;display:inline-block;margin-top:6px;letter-spacing:0.3px;">Absent</span>`;
        } else if (st === 'Late') {
          bgStyle = 'background:rgba(230,162,60,0.22);border:1px solid rgba(230,162,60,0.5);box-shadow:inset 0 0 10px rgba(230,162,60,0.1);';
          badgeHTML = `<span style="background:#e6a23c;color:#09111f;padding:3px 8px;border-radius:5px;font-size:11px;font-weight:700;display:inline-block;margin-top:6px;letter-spacing:0.3px;">Late</span>`;
        } else if (st === 'Leave') {
          bgStyle = 'background:rgba(201,162,75,0.22);border:1px solid rgba(201,162,75,0.5);box-shadow:inset 0 0 10px rgba(201,162,75,0.1);';
          badgeHTML = `<span style="background:var(--gold);color:#09111f;padding:3px 8px;border-radius:5px;font-size:11px;font-weight:700;display:inline-block;margin-top:6px;letter-spacing:0.3px;">Leave</span>`;
        }
      } else if (dayColIdx === 0) {
        // Sunday
        bgStyle = 'background:rgba(255,82,82,0.06);border:1px solid rgba(255,82,82,0.18);';
        dateColor = '#ff6b6b';
        badgeHTML = `<span style="color:#ff6b6b;font-size:10px;font-weight:700;display:block;margin-top:6px;">Sunday Off</span>`;
      } else if (dayColIdx === 6) {
        // Saturday
        dateColor = '#ff9999';
      }

      if (isToday) {
        bgStyle += 'border:2px solid var(--gold) !important;box-shadow:0 0 12px rgba(201,162,75,0.4);';
        dateColor = 'var(--gold)';
      }

      html += `
        <td title="${esc(tooltip)}" style="padding:10px 6px;height:78px;vertical-align:top;border-radius:6px;${bgStyle}">
          <div style="font-size:14px;font-weight:800;color:${dateColor};display:flex;justify-content:space-between;align-items:center;">
            <span>${d}</span>
            ${isToday ? '<span style="font-size:9px;background:var(--gold);color:#09111f;padding:1px 4px;border-radius:3px;font-weight:800;text-transform:uppercase;">Today</span>' : ''}
          </div>
          <div>${badgeHTML}</div>
        </td>
      `;
      colCount++;
    }

    // Trailing empty cells
    while (colCount % 7 !== 0) {
      html += `<td style="padding:12px;background:rgba(0,0,0,0.2);border:1px solid rgba(255,255,255,0.03);"></td>`;
      colCount++;
    }

    html += "</tr>";
    tbody.innerHTML = html;
  } catch (e) {
    console.error("Calendar render error:", e);
  }
}

function changeAttMonth(delta) {
  curCalMonth += delta;
  if (curCalMonth > 11) {
    curCalMonth = 0;
    curCalYear++;
  } else if (curCalMonth < 0) {
    curCalMonth = 11;
    curCalYear--;
  }
  renderAttendanceCalendar(curCalYear, curCalMonth);
}

// Activate correct tab on page load (from PHP flash or URL hash)
(function(){
  const flashEl = document.getElementById('flashData');
  let targetTab = flashEl ? flashEl.dataset.tab : null;
  if (!targetTab) {
    const hash = window.location.hash.replace('#','');
    if (hash) targetTab = hash;
  }
  if (targetTab) {
    switchToTab(targetTab);
  } else {
    switchToTab('dashboard');
  }
  renderAttendanceCalendar(curCalYear, curCalMonth);
})();
</script>
</body>
</html>
