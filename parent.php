<?php
require 'db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

// Fetch all parents for selector UI & topbar switcher
$allParentsList = $pdo->query(
    "SELECT p.id, p.name, p.email, p.phone,
            (SELECT COUNT(*) FROM parent_student ps WHERE ps.parent_id = p.id) AS child_count
     FROM parents p
     ORDER BY p.name ASC"
)->fetchAll();

require_once 'mailer.php';

$authError = '';
$authSuccess = '';
$showOtpView = false;
$otpEmail = '';
$selectedPid = (int)($_GET['pid'] ?? $_GET['parent_id'] ?? $_POST['parent_id'] ?? 0);

// Handle explicit switch/logout action
if (isset($_GET['action']) && ($_GET['action'] === 'logout' || $_GET['action'] === 'switch_parent')) {
    $_SESSION = array();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    @session_destroy();
    header('Location: parent.php');
    exit;
}

// Process Authentication (Login with Password)
if (isset($_POST['auth_action'])) {
    $authAction = $_POST['auth_action'];

    if ($authAction === 'login') {
        $identifier = trim($_POST['identifier'] ?? '');
        $pass       = $_POST['password'] ?? '';
        $pid        = (int)($_POST['parent_id'] ?? 0);

        if ($pid > 0) {
            $stmt = $pdo->prepare("SELECT p.*, u.password_hash, u.id AS user_id FROM parents p JOIN users u ON p.user_id = u.id WHERE p.id = :pid LIMIT 1");
            $stmt->execute([':pid' => $pid]);
            $pRow = $stmt->fetch();

            if ($pRow && password_verify($pass, $pRow['password_hash'])) {
                $_SESSION['parent_id'] = $pid;
                $_SESSION['parent_authenticated'] = true;
                header('Location: parent.php');
                exit;
            } else {
                $authError = 'Invalid email or password.';
                $selectedPid = $pid;
            }
        } elseif (!empty($identifier)) {
            $stmt = $pdo->prepare(
                "SELECT p.id, u.password_hash, u.id AS user_id 
                 FROM parents p 
                 JOIN users u ON p.user_id = u.id 
                 WHERE p.email = :val OR p.cnic = :val OR p.phone = :val OR u.email = :val LIMIT 1"
            );
            $stmt->execute([':val' => $identifier]);
            $pRow = $stmt->fetch();

            if ($pRow && password_verify($pass, $pRow['password_hash'])) {
                $_SESSION['parent_id'] = $pRow['id'];
                $_SESSION['parent_authenticated'] = true;
                header('Location: parent.php');
                exit;
            } else {
                $authError = 'Invalid email or password.';
            }
        } else {
            $authError = 'Please select your account or enter your Email / CNIC.';
        }
    } elseif ($authAction === 'forgot_request') {
        $email = trim($_POST['email'] ?? '');
        $stmt  = $pdo->prepare("SELECT p.*, u.full_name FROM parents p JOIN users u ON p.user_id = u.id WHERE p.email = :e OR u.email = :e LIMIT 1");
        $stmt->execute([':e' => $email]);
        $pRow = $stmt->fetch();

        if ($pRow) {
            $otp = sprintf('%06d', random_int(100000, 999999));
            $exp = date('Y-m-d H:i:s', strtotime('+15 minutes'));
            $ins = $pdo->prepare("INSERT INTO password_resets (email, otp, expires_at) VALUES (:e, :o, :exp)");
            $ins->execute([':e' => $email, ':o' => $otp, ':exp' => $exp]);
            sendOTPEmail($email, $pRow['name'], $otp);
            $showOtpView = true;
            $otpEmail = $email;
            $authSuccess = 'OTP code sent to registered Parent email address.';
        } else {
            $authError = 'No Parent account found with that email address.';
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
                $authSuccess = 'Parent password updated successfully! You can now log in with your new password.';
            } else {
                $authError = 'Invalid or expired OTP code.';
                $showOtpView = true;
                $otpEmail = $email;
            }
        }
    }
}

$parentId = (int)($_SESSION['parent_id'] ?? 0);
$parent = null;

if ($parentId > 0 && !empty($_SESSION['parent_authenticated'])) {
    $stmtPar = $pdo->prepare("SELECT p.*, u.is_active, u.password_hash, u.id AS user_id FROM parents p LEFT JOIN users u ON p.user_id = u.id WHERE p.id = :pid");
    $stmtPar->execute([':pid' => $parentId]);
    $parent = $stmtPar->fetch();
}

// Render "Select Parent" interface if no parent session is active
if (!$parent) {
    unset($_SESSION['parent_id'], $_SESSION['active_child_id']);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Parent — Horizon Intermediate College</title>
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
    .parent-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px;width:100%;max-width:820px;}
    .parent-card{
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
    .parent-card:hover{
      border-color:var(--gold);
      background:rgba(201,162,75,0.1);
      transform:translateY(-2px);
    }
    .p-avatar{
      width:42px;height:42px;border-radius:50%;
      background:linear-gradient(135deg,#DDBB70,var(--gold));
      color:var(--navy-deep);display:flex;align-items:center;justify-content:center;
      font-family:'Lora',serif;font-weight:700;font-size:15px;flex-shrink:0;
    }
    .p-name{font-size:14.5px;font-weight:600;color:#fff;}
    .p-sub{font-size:12px;color:var(--slate);margin-top:2px;}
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
          <p>Parent Portal</p>
        </div>
      </a>
      <a class="back-home" href="index.php">&#8592; Back to Main Site</a>
    </header>

    <div class="selector-card">
      <h2 class="selector-title">Parent Portal Login</h2>
      <p class="selector-subtitle">Sign in with your registered email address and password to access your child's academic records.</p>

      <?php if ($authError): ?>
      <div style="background:rgba(235,87,87,0.15);border:1px solid rgba(235,87,87,0.4);color:#ff9b9b;padding:12px 16px;border-radius:10px;font-size:14px;margin-bottom:20px;text-align:center;">
        <?= htmlspecialchars($authError) ?>
      </div>
      <?php endif; ?>
      <?php if ($authSuccess): ?>
      <div style="background:rgba(72,199,142,0.15);border:1px solid rgba(72,199,142,0.4);color:#48c78e;padding:12px 16px;border-radius:10px;font-size:14px;margin-bottom:20px;text-align:center;">
        <?= htmlspecialchars($authSuccess) ?>
      </div>
      <?php endif; ?>

      <?php if ($showOtpView): ?>
      <!-- OTP Verification + New Password -->
      <form method="post" action="parent.php">
        <input type="hidden" name="auth_action" value="forgot_verify">
        <input type="hidden" name="email" value="<?= htmlspecialchars($otpEmail) ?>">
        <div class="field">
          <label>OTP Code (sent to your email)</label>
          <input type="text" name="otp" maxlength="6" required placeholder="6-digit code" autocomplete="one-time-code"
            style="padding:13px 16px;border:1px solid rgba(201,162,75,0.3);border-radius:10px;font-size:15px;background:#0e1a32;color:#EDF0F7;outline:none;letter-spacing:4px;text-align:center;">
        </div>
        <div class="field">
          <label>New Password</label>
          <input type="password" name="new_password" required minlength="6" placeholder="Minimum 6 characters"
            style="padding:13px 16px;border:1px solid rgba(201,162,75,0.3);border-radius:10px;font-size:15px;background:#0e1a32;color:#EDF0F7;outline:none;">
        </div>
        <div class="field">
          <label>Confirm New Password</label>
          <input type="password" name="confirm_password" required minlength="6" placeholder="Re-enter new password"
            style="padding:13px 16px;border:1px solid rgba(201,162,75,0.3);border-radius:10px;font-size:15px;background:#0e1a32;color:#EDF0F7;outline:none;">
        </div>
        <button type="submit" class="btn-submit">Set New Password &rarr;</button>
        <p style="text-align:center;margin-top:14px;font-size:13px;"><a href="parent.php" style="color:var(--slate);text-decoration:none;">&larr; Back to Login</a></p>
      </form>

      <?php elseif (!empty($_POST['auth_action']) && $_POST['auth_action'] === 'forgot_request' && !$authSuccess): ?>
      <!-- Forgot Password — email request (shown only if form was submitted but no match) -->
      <form method="post" action="parent.php">
        <input type="hidden" name="auth_action" value="forgot_request">
        <div class="field">
          <label>Registered Email Address</label>
          <input type="email" name="email" required placeholder="parent@example.com"
            style="padding:13px 16px;border:1px solid rgba(201,162,75,0.3);border-radius:10px;font-size:15px;background:#0e1a32;color:#EDF0F7;outline:none;">
        </div>
        <button type="submit" class="btn-submit">Send OTP Code &rarr;</button>
        <p style="text-align:center;margin-top:14px;font-size:13px;"><a href="parent.php" style="color:var(--slate);text-decoration:none;">&larr; Back to Login</a></p>
      </form>

      <?php else: ?>
      <!-- Main Login Form -->
      <form method="post" action="parent.php" id="parentLoginForm">
        <input type="hidden" name="auth_action" value="login">
        <div class="field">
          <label for="parent_email">Email Address</label>
          <input type="text" name="identifier" id="parent_email" required
            value="<?= htmlspecialchars($_POST['identifier'] ?? '') ?>"
            placeholder="Enter your registered email, CNIC, or phone"
            autocomplete="username"
            style="padding:13px 16px;border:1px solid rgba(201,162,75,0.3);border-radius:10px;font-size:15px;background:#0e1a32;color:#EDF0F7;outline:none;width:100%;transition:border-color .15s;"
            onfocus="this.style.borderColor='var(--gold)'" onblur="this.style.borderColor='rgba(201,162,75,0.3)'">
        </div>
        <div class="field">
          <label for="parent_pass">Password</label>
          <div style="position:relative;">
            <input type="password" name="password" id="parent_pass" required
              placeholder="Enter your password"
              autocomplete="current-password"
              style="padding:13px 16px;border:1px solid rgba(201,162,75,0.3);border-radius:10px;font-size:15px;background:#0e1a32;color:#EDF0F7;outline:none;width:100%;transition:border-color .15s;padding-right:48px;"
              onfocus="this.style.borderColor='var(--gold)'" onblur="this.style.borderColor='rgba(201,162,75,0.3)'">
            <button type="button" onclick="togglePwd('parent_pass',this)"
              style="position:absolute;right:14px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--slate);font-size:16px;" title="Show/hide password">&#128065;</button>
          </div>
        </div>
        <button type="submit" class="btn-submit" id="loginBtn">Sign In to Parent Portal &rarr;</button>
        <p style="text-align:center;margin-top:18px;font-size:13.5px;">
          <a href="javascript:void(0)" onclick="showForgot()" style="color:var(--gold-soft);text-decoration:none;font-weight:500;">Forgot Password?</a>
        </p>
      </form>

      <!-- Inline Forgot Password Form (hidden by default) -->
      <form method="post" action="parent.php" id="forgotForm" style="display:none;">
        <input type="hidden" name="auth_action" value="forgot_request">
        <p style="font-size:13px;color:var(--slate);margin-bottom:18px;">Enter your registered email address. A one-time password reset code will be sent to it.</p>
        <div class="field">
          <label>Registered Email Address</label>
          <input type="email" name="email" required placeholder="parent@example.com"
            style="padding:13px 16px;border:1px solid rgba(201,162,75,0.3);border-radius:10px;font-size:15px;background:#0e1a32;color:#EDF0F7;outline:none;width:100%;transition:border-color .15s;"
            onfocus="this.style.borderColor='var(--gold)'" onblur="this.style.borderColor='rgba(201,162,75,0.3)'">
        </div>
        <button type="submit" class="btn-submit">Send Reset Code &rarr;</button>
        <p style="text-align:center;margin-top:14px;font-size:13px;">
          <a href="javascript:void(0)" onclick="hideForgot()" style="color:var(--slate);text-decoration:none;">&larr; Back to Login</a>
        </p>
      </form>

      <script>
      function togglePwd(id, btn) {
        const inp = document.getElementById(id);
        if (inp.type === 'password') { inp.type = 'text'; btn.style.opacity='1'; }
        else { inp.type = 'password'; btn.style.opacity='.5'; }
      }
      function showForgot() {
        document.getElementById('parentLoginForm').style.display = 'none';
        document.getElementById('forgotForm').style.display = '';
      }
      function hideForgot() {
        document.getElementById('forgotForm').style.display = 'none';
        document.getElementById('parentLoginForm').style.display = '';
      }
      </script>
      <?php endif; ?>
    </div>

    </body>
    </html>
    <?php
    exit;
}

$_SESSION['parent_id'] = $parent['id'];
$parentId = (int)$parent['id'];

// Fetch all linked students for this parent
$stmtLinked = $pdo->prepare(
    "SELECT s.*, sec.name AS section_name, sec.class_year, sec.capacity,
            g.name AS group_name, u.email AS user_email, u.phone AS user_phone,
            f.name AS class_teacher_name, f.email AS class_teacher_email, f.qualification AS class_teacher_qual,
            ps.relationship
     FROM parent_student ps
     JOIN students s ON ps.student_id = s.id
     LEFT JOIN sections sec ON s.section_id = sec.id
     LEFT JOIN groups_lookup g ON sec.group_id = g.id
     LEFT JOIN users u ON s.user_id = u.id
     LEFT JOIN faculty f ON sec.teacher_id = f.id
     WHERE ps.parent_id = :pid
     ORDER BY s.name ASC"
);
$stmtLinked->execute([':pid' => $parentId]);
$linkedStudents = $stmtLinked->fetchAll();

// Handle switching active child
if (isset($_GET['child_id']) && (int)$_GET['child_id'] > 0) {
    $_SESSION['active_child_id'] = (int)$_GET['child_id'];
} elseif (isset($_GET['sid']) && (int)$_GET['sid'] > 0) {
    $_SESSION['active_child_id'] = (int)$_GET['sid'];
} elseif (isset($_POST['child_id']) && (int)$_POST['child_id'] > 0) {
    $_SESSION['active_child_id'] = (int)$_POST['child_id'];
}

$activeChildId = (int)($_SESSION['active_child_id'] ?? 0);
$student = null;

if ($activeChildId > 0) {
    foreach ($linkedStudents as $ls) {
        if ($ls['id'] == $activeChildId) {
            $student = $ls;
            break;
        }
    }
}

if (!$student && !empty($linkedStudents)) {
    $student = $linkedStudents[0];
}

if (!$student) {
    // Parent has no linked students
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
    <meta charset="UTF-8">
    <title>Parent Portal — No Student Linked</title>
    <style>body{font-family:sans-serif;background:#050c1a;color:#fff;display:flex;align-items:center;justify-content:center;min-height:100vh;padding:24px;}</style>
    </head>
    <body>
    <div style="background:#111420;border:1px solid rgba(201,162,75,0.3);padding:32px;border-radius:16px;max-width:480px;text-align:center;">
      <h2 style="color:#C9A24B;margin-bottom:12px;">No Student Linked</h2>
      <p style="color:#8facc8;line-height:1.5;margin-bottom:20px;">No student records are currently linked to <?= htmlspecialchars($parent['name']) ?>. Please contact the college administration to link your student account.</p>
      <a href="parent.php?action=switch_parent" style="color:#C9A24B;text-decoration:none;font-weight:700;">&larr; Switch Parent Account</a>
    </div>
    </body>
    </html>
    <?php
    exit;
}

$_SESSION['active_child_id'] = $student['id'];
$studentId = (int)$student['id'];
$sectionId = (int)$student['section_id'];

// ============================================================
// POST ACTION HANDLERS
// ============================================================
$flash = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // --- Parent Change Password ---
    if ($action === 'change_parent_password' && $parent) {
        $currPass = $_POST['current_password'] ?? '';
        $newPass  = $_POST['new_password'] ?? '';
        $confPass = $_POST['confirm_password'] ?? '';

        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = :uid");
        $stmt->execute([':uid' => $parent['user_id']]);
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
            $upd->execute([':h' => $newHash, ':uid' => $parent['user_id']]);
            $flash = ['tab'=>'settings','msg'=>'Parent password updated successfully. The new password works immediately.','type'=>'success'];
        }
    }
    $action = $_POST['action'];

    // --- Submit Parent Support Inquiry ---
    if ($action === 'submit_support') {
        $subject = trim($_POST['support_subject'] ?? '');
        $message = trim($_POST['support_message'] ?? '');

        if ($subject && $message) {
            $insNotif = $pdo->prepare(
                "INSERT INTO student_notifications (student_id, title, message, type, link_tab, is_read) 
                 VALUES (:sid, 'Parent Support Query Received', CONCAT('Parent (', :pname, ') submitted query: \"', :subj, '\". Our administration will review it.'), 'general', 'support', 0)"
            );
            $insNotif->execute([':sid' => $studentId, ':pname' => $parent['name'], ':subj' => $subject]);
            $flash = ['tab' => 'support', 'msg' => 'Your inquiry has been logged successfully with administration.', 'type' => 'success'];
        } else {
            $flash = ['tab' => 'support', 'msg' => 'Subject and message are required.', 'type' => 'error'];
        }
    }

    // --- Submit Parent Request (Leave / Meeting) ---
    if ($action === 'submit_request') {
        $reqType = trim($_POST['request_type'] ?? 'Parent Meeting');
        $reason  = trim($_POST['request_reason'] ?? '');

        if ($reason) {
            $insReq = $pdo->prepare(
                "INSERT INTO student_notifications (student_id, title, message, type, link_tab, is_read) 
                 VALUES (:sid, CONCAT('Parent Request: ', :rtype), CONCAT('Parent ', :pname, ' submitted a ', :rtype, ' request: \"', :rreason, '\"'), 'general', 'requests', 0)"
            );
            $insReq->execute([':sid' => $studentId, ':rtype' => $reqType, ':pname' => $parent['name'], ':rreason' => $reason]);
            $flash = ['tab' => 'requests', 'msg' => 'Your request has been submitted to administration.', 'type' => 'success'];
        } else {
            $flash = ['tab' => 'requests', 'msg' => 'Please provide details for your request.', 'type' => 'error'];
        }
    }

    // --- Read Notification ---
    if ($action === 'read_notification') {
        $notifId = (int)($_POST['notif_id'] ?? 0);
        if ($notifId > 0) {
            $updN = $pdo->prepare("UPDATE student_notifications SET is_read = 1 WHERE id = :nid AND student_id = :sid");
            $updN->execute([':nid' => $notifId, ':sid' => $studentId]);
        }
        $flash = ['tab' => 'notifications', 'msg' => 'Notification updated.', 'type' => 'success'];
    }
}

// ============================================================
// LIVE DATA RETRIEVAL FOR SELECTED CHILD ($studentId / $sectionId)
// ============================================================

// 1. Enrolled Courses (from section_subjects or faculty_sections, with Faculty details if assigned)
$stmtCourses = $pdo->prepare(
    "SELECT sub.id AS subject_id, sub.name AS subject_name, sub.code AS subject_code, sub.credit_hours, sub.description AS subject_desc,
            f.id AS faculty_id, f.name AS faculty_name, f.qualification AS faculty_qual, f.email AS faculty_email,
            (SELECT COUNT(*) FROM study_materials sm WHERE sm.section_id = :sec1 AND sm.subject_id = sub.id) AS material_count,
            (SELECT COUNT(*) FROM assignments a WHERE a.section_id = :sec2 AND a.subject_id = sub.id) AS assignment_count
     FROM subjects sub
     JOIN (
         SELECT subject_id, section_id FROM section_subjects WHERE section_id = :sec3
         UNION
         SELECT subject_id, section_id FROM faculty_sections WHERE section_id = :sec4
     ) offered ON sub.id = offered.subject_id
     LEFT JOIN faculty_sections fs ON fs.section_id = offered.section_id AND fs.subject_id = sub.id
     LEFT JOIN faculty f ON fs.faculty_id = f.id
     WHERE sub.status = 'Active'
     ORDER BY sub.name"
);
$stmtCourses->execute([
    ':sec1' => $sectionId, ':sec2' => $sectionId,
    ':sec3' => $sectionId, ':sec4' => $sectionId
]);
$enrolledCourses = $stmtCourses->fetchAll();

// 2. Timetable / Schedule
$stmtTimetable = $pdo->prepare(
    "SELECT tt.*, sub.name AS subject_name, f.name AS faculty_name
     FROM timetable tt
     JOIN subjects sub ON tt.subject_id = sub.id
     JOIN faculty f ON tt.faculty_id = f.id
     JOIN faculty_sections fs ON fs.section_id = tt.section_id AND fs.subject_id = tt.subject_id AND fs.faculty_id = tt.faculty_id
     WHERE tt.section_id = :sec
     ORDER BY FIELD(tt.day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), tt.start_time"
);
$stmtTimetable->execute([':sec' => $sectionId]);
$timetableEntries = $stmtTimetable->fetchAll();

$timetableByDay = ['Monday' => [], 'Tuesday' => [], 'Wednesday' => [], 'Thursday' => [], 'Friday' => [], 'Saturday' => []];
foreach ($timetableEntries as $entry) {
    $timetableByDay[$entry['day_of_week']][] = $entry;
}
$todayClasses = $timetableByDay[date('l')] ?? [];

// 3. Attendance Overview & Subject Breakdown
$stmtAttSummary = $pdo->prepare(
    "SELECT
        SUM(status = 'Present') AS present,
        SUM(status = 'Absent') AS absent,
        SUM(status = 'Late') AS late,
        SUM(status = 'Leave') AS leave_days,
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
$attPct       = $totalAttDays > 0 ? round(($presentDays + ($lateDays * 0.5)) / $totalAttDays * 100, 1) : 0;

$stmtAttLog = $pdo->prepare(
    "SELECT a.*, f.name AS marked_by_name
     FROM attendance a
     LEFT JOIN faculty f ON a.marked_by = f.id
     WHERE a.student_id = :sid
     ORDER BY a.attendance_date DESC"
);
$stmtAttLog->execute([':sid' => $studentId]);
$attendanceLog = $stmtAttLog->fetchAll();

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
    if (!$asg['submitted_at']) $pendingAssignmentsCount++;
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
    if ($ex['test_date'] >= $todayDate) $upcomingExams[] = $ex;
    else $pastExams[] = $ex;
}

// 6. Test Results & Academic Standing
if (!function_exists('fetchParentStudentResults')) {
    function fetchParentStudentResults($pdo, $studentId, $testType) {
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
$monthlyResults   = fetchParentStudentResults($pdo, $studentId, 'Monthly Test');
$classTestResults = fetchParentStudentResults($pdo, $studentId, 'Class Test');
$sendupResults    = fetchParentStudentResults($pdo, $studentId, 'Send-up');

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

// 12. Co-Curricular & Extra-Curricular Activities
$stmtActivities = $pdo->prepare(
    "SELECT a.*, f.name AS supervisor_name, sec.name AS target_section_name
     FROM activities a
     LEFT JOIN faculty f ON a.faculty_supervisor_id = f.id
     LEFT JOIN sections sec ON a.target_section_id = sec.id
     WHERE a.target_section_id IS NULL OR a.target_section_id = :sec
     ORDER BY a.activity_date ASC, a.start_time ASC"
);
$stmtActivities->execute([':sec' => $sectionId]);
$activitiesList = $stmtActivities->fetchAll();

// 10. Student Fees
$stmtFees = $pdo->prepare(
    "SELECT * FROM student_fees
     WHERE student_id = :sid
     ORDER BY due_date DESC"
);
$stmtFees->execute([':sid' => $studentId]);
$feeRecords = $stmtFees->fetchAll();

$totalFeeAmt = 0;
$totalFeePaid = 0;
foreach ($feeRecords as $fr) {
    $totalFeeAmt  += (float)$fr['amount'];
    $totalFeePaid += (float)$fr['paid_amount'];
}
$totalFeeRemaining = $totalFeeAmt - $totalFeePaid;

// 11. Communication Directory (Authorized Teachers)
$stmtTeachers = $pdo->prepare(
    "SELECT f.id, f.name, f.email, f.phone, f.qualification, 'Class Incharge' AS role, NULL AS subject_name
     FROM sections s
     JOIN faculty f ON s.teacher_id = f.id
     WHERE s.id = :sec1
     UNION
     SELECT f.id, f.name, f.email, f.phone, f.qualification, 'Subject Teacher' AS role, sub.name AS subject_name
     FROM faculty_sections fs
     JOIN faculty f ON fs.faculty_id = f.id
     JOIN subjects sub ON fs.subject_id = sub.id
     WHERE fs.section_id = :sec2"
);
$stmtTeachers->execute([':sec1' => $sectionId, ':sec2' => $sectionId]);
$authorizedTeachers = $stmtTeachers->fetchAll();

// Student & Parent Initials
$pParts = explode(' ', trim($parent['name']));
$parentInitials = strtoupper(substr($pParts[0]??'P',0,1).substr($pParts[count($pParts)-1]??'T',0,1));

$sParts = explode(' ', trim($student['name']));
$childInitials  = strtoupper(substr($sParts[0]??'S',0,1).substr($sParts[count($sParts)-1]??'T',0,1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Horizon Intermediate College — Parent Portal</title>
<meta name="description" content="Parent Portal for Horizon Intermediate College — view linked student attendance, courses, timetable, results, assignments, study materials, and fees.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500;600&display=swap" rel="stylesheet">
<style>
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
.nav-badge{margin-left:auto;background:var(--alert);color:#fff;font-size:10px;font-weight:700;padding:2px 6px;border-radius:10px;}
.nav-divider{font-size:10px;letter-spacing:1.2px;text-transform:uppercase;color:var(--gold-soft);font-weight:700;padding:12px 12px 4px;margin-top:4px;}

.sidebar-footer{padding:14px;border-top:1px solid rgba(255,255,255,0.08);}
.profile-footer-btn{
  display:flex;align-items:center;gap:10px;padding:9px 10px;border-radius:10px;
  background:rgba(255,255,255,0.04);border:1px solid var(--line);color:inherit;
  width:100%;cursor:pointer;text-align:left;transition:all .15s;
}
.profile-footer-btn:hover{background:rgba(201,162,75,0.12);border-color:var(--gold);}
.avatar{width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,#DDBB70,var(--gold));color:var(--navy-deep);display:flex;align-items:center;justify-content:center;font-family:'Lora',serif;font-weight:700;font-size:12.5px;flex-shrink:0;}
.who{overflow:hidden;}
.who .name{font-size:12.5px;font-weight:600;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.who .role{font-size:11px;color:var(--slate);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}

/* ---- Content Area ---- */
.content{margin-left:268px;flex:1;min-width:0;display:flex;flex-direction:column;}
.topbar{
  height:70px;padding:0 30px;background:rgba(14,26,50,0.7);
  backdrop-filter:blur(12px);border-bottom:1px solid var(--line);
  display:flex;align-items:center;justify-content:space-between;
  position:sticky;top:0;z-index:30;
}
.topbar-left{display:flex;align-items:center;gap:14px;}
.hamburger{display:none;background:none;border:none;color:#fff;cursor:pointer;padding:6px;}
.page-title{font-family:'Lora',serif;font-size:20px;font-weight:600;color:#fff;}
.page-sub{font-size:12px;color:var(--slate);margin-top:2px;}
.topbar-right{display:flex;align-items:center;gap:10px;}

.term-chip{display:flex;align-items:center;gap:6px;font-family:'IBM Plex Mono',monospace;font-size:11px;padding:5px 11px;border-radius:20px;background:rgba(201,162,75,0.14);border:1px solid var(--line);color:var(--gold-soft);font-weight:600;}

/* ---- Main Tab Content ---- */
.tab{display:none;padding:28px 30px 60px;flex:1;}
.tab.active{display:block;}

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
.btn-gold{background:var(--gold);color:var(--navy-deep);border:none;padding:11px 20px;border-radius:8px;font-weight:700;font-size:13px;cursor:pointer;transition:all .15s;}
.btn-gold:hover{background:#D9B76A;transform:translateY(-1px);}

.flash-bar{padding:12px 16px;border-radius:8px;font-size:13px;font-weight:600;margin-bottom:16px;display:flex;align-items:center;gap:10px;}
.flash-bar.success{background:var(--success-soft);color:var(--success);border:1px solid rgba(93,186,141,0.3);}
.flash-bar.error{background:var(--alert-soft);color:var(--alert);border:1px solid rgba(226,131,152,0.3);}

/* ---- Responsive ---- */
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
        <p>Parent Portal</p>
      </div>
    </a>
  </div>

  <nav id="nav">
    <a class="home-link" href="index.php" style="color:var(--slate);text-decoration:none;font-size:12px;padding:8px 12px;display:block;">&larr; Back to main site</a>

    <div class="nav-divider">Overview</div>
    <button class="nav-btn active" data-tab="dashboard">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
      Dashboard
    </button>
    <button class="nav-btn" data-tab="profile">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
      Student Profile
    </button>

    <div class="nav-divider">Academic Tracking</div>
    <button class="nav-btn" data-tab="attendance">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
      Attendance
      <?php if ($attPct < 75 && $totalAttDays > 0): ?>
      <span class="nav-badge">Warning</span>
      <?php endif; ?>
    </button>
    <button class="nav-btn" data-tab="courses">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
      Courses
    </button>
    <button class="nav-btn" data-tab="timetable">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M3 9h18M8 2v4M16 2v4"/></svg>
      Timetable
    </button>

    <div class="nav-divider">Assessments</div>
    <button class="nav-btn" data-tab="assignments">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
      Assignments
      <?php if ($pendingAssignmentsCount > 0): ?>
      <span class="nav-badge"><?= $pendingAssignmentsCount ?></span>
      <?php endif; ?>
    </button>
    <button class="nav-btn" data-tab="exams">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M9 13l2 2 4-4"/></svg>
      Exams
    </button>
    <button class="nav-btn" data-tab="results">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
      Results &amp; Performance
    </button>

    <div class="nav-divider">Resources &amp; Notices</div>
    <button class="nav-btn" data-tab="materials">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
      Study Materials
    </button>
    <button class="nav-btn" data-tab="announcements">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
      Announcements
    </button>
    <button class="nav-btn" data-tab="activities">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><polygon points="12 6 15 11 20 11 16 14 18 19 12 16 6 19 8 14 4 11 9 11 12 6"/></svg>
      Activities &amp; Events
    </button>
    <button class="nav-btn" data-tab="notifications">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 17H2l3-3V9a7 7 0 0 1 14 0v5l3 3z"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
      Notifications
      <?php if ($unreadNotifCount > 0): ?>
      <span class="nav-badge"><?= $unreadNotifCount ?></span>
      <?php endif; ?>
    </button>

    <div class="nav-divider">Finances &amp; Services</div>
    <button class="nav-btn" data-tab="fees">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="4" width="20" height="16" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
      Fees &amp; Payments
      <?php if ($totalFeeRemaining > 0): ?>
      <span class="nav-badge">Due</span>
      <?php endif; ?>
    </button>
    <button class="nav-btn" data-tab="messages">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
      Teacher Contacts
    </button>
    <button class="nav-btn" data-tab="requests">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
      Requests
    </button>

    <div class="nav-divider">Support &amp; Security</div>
    <button class="nav-btn" data-tab="support">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
      Help &amp; Support
    </button>
    <button class="nav-btn" data-tab="settings">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
      Settings → Password
    </button>
    <a class="nav-btn" href="parent.php?action=logout" style="text-decoration:none;color:#ff9b9b;">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      Log Out
    </a>
  </nav>

  <div class="sidebar-footer">
    <div class="profile-footer-btn">
      <div class="avatar"><?= $parentInitials ?></div>
      <div class="who">
        <div class="name"><?= htmlspecialchars($parent['name']) ?></div>
        <div class="role">Parent<?= !empty($student['name']) ? ' of ' . htmlspecialchars($student['name']) : '' ?></div>
      </div>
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
        <div class="page-sub" id="pageSub">Monitoring <?= htmlspecialchars($student['name']) ?> (<?= htmlspecialchars($student['roll_no']) ?>) · <?= htmlspecialchars($student['section_name']) ?></div>
      </div>
    </div>
    <div class="topbar-right">
      <!-- Child Selector (Multi-Child Parent Support) -->
      <?php if (count($linkedStudents) > 1): ?>
      <form method="get" action="parent.php" style="display:inline-flex;align-items:center;gap:6px;margin-right:6px;">
        <span style="font-size:11px;color:var(--gold-soft);font-weight:700;letter-spacing:0.8px;text-transform:uppercase;">Child:</span>
        <select name="child_id" onchange="this.form.submit()" style="background:var(--paper);color:var(--ink);border:1px solid var(--glass-border);padding:5px 10px;border-radius:8px;font-size:12.5px;font-weight:600;cursor:pointer;outline:none;">
          <?php foreach ($linkedStudents as $ls): ?>
            <option value="<?= $ls['id'] ?>" <?= $ls['id'] == $studentId ? 'selected' : '' ?>>
              <?= htmlspecialchars($ls['name']) ?> (<?= htmlspecialchars($ls['section_name']?:'Unassigned') ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </form>
      <?php else: ?>
      <span class="term-chip" style="margin-right:6px;">CHILD: <?= htmlspecialchars($student['name']) ?></span>
      <?php endif; ?>

      <!-- Parent Account Switcher -->
      <form method="get" action="parent.php" style="display:inline-flex;align-items:center;gap:6px;margin-right:8px;">
        <span style="font-size:11px;color:var(--gold-soft);font-weight:700;letter-spacing:0.8px;text-transform:uppercase;">Parent:</span>
        <select name="pid" onchange="this.form.submit()" style="background:var(--paper);color:var(--ink);border:1px solid var(--glass-border);padding:5px 10px;border-radius:8px;font-size:12.5px;font-weight:600;cursor:pointer;outline:none;">
          <?php foreach ($allParentsList as $pOpt): ?>
            <option value="<?= $pOpt['id'] ?>" <?= $pOpt['id'] == $parentId ? 'selected' : '' ?>>
              <?= htmlspecialchars($pOpt['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </form>
      <a href="parent.php?action=switch_parent" style="text-decoration:none;padding:5px 10px;font-size:11.5px;border-radius:6px;background:rgba(255,255,255,0.06);color:var(--slate);border:1px solid var(--line);margin-right:6px;" title="Switch parent account / Logout">Switch</a>
    </div>
  </header>

  <?php if ($flash): ?>
  <div style="padding:16px 30px 0;">
    <div class="flash-bar <?= $flash['type'] ?>">
      <span><?= htmlspecialchars($flash['msg']) ?></span>
    </div>
  </div>
  <?php endif; ?>

  <!-- ===================== 1. DASHBOARD ===================== -->
  <section class="tab active" id="dashboard">
    <?php if ($attPct < 75 && $totalAttDays > 0): ?>
    <div class="flash-bar error" style="margin-bottom:20px;">
      <strong>⚠️ ATTENDANCE WARNING:</strong> <?= htmlspecialchars($student['name']) ?>'s attendance is currently <?= $attPct ?>%, which is below the required 75% threshold. Please review the Attendance module.
    </div>
    <?php endif; ?>

    <div class="grid">
      <div class="card stat-card">
        <div class="stat-label">Attendance Standing</div>
        <div class="stat-value"><?= $attPct ?>%</div>
        <div class="stat-foot"><?= $presentDays ?> Present · <?= $absentDays ?> Absent (<?= $totalAttDays ?> Days)</div>
      </div>
      <div class="card stat-card">
        <div class="stat-label">Academic Score</div>
        <div class="stat-value"><?= $overallPct ?>%</div>
        <div class="stat-foot">Across marked tests &amp; exams</div>
      </div>
      <div class="card stat-card">
        <div class="stat-label">Pending Homework</div>
        <div class="stat-value"><?= $pendingAssignmentsCount ?></div>
        <div class="stat-foot"><?= $pendingAssignmentsCount > 0 ? 'Submissions due soon' : 'All assignments submitted' ?></div>
      </div>
      <div class="card stat-card">
        <div class="stat-label">Fee Status</div>
        <div class="stat-value"><?= $totalFeeRemaining > 0 ? 'PKR ' . number_format($totalFeeRemaining) : 'Paid' ?></div>
        <div class="stat-foot"><?= $totalFeeRemaining > 0 ? 'Remaining balance due' : 'All dues clear' ?></div>
      </div>
    </div>

    <div class="two-col" style="margin-top:24px;">
      <div>
        <div class="section-heading">Today's Class Schedule <span class="count"><?= date('l, M j') ?></span></div>
        <div class="card table-card">
          <?php if ($todayClasses): ?>
          <table>
            <thead><tr><th>Time</th><th>Subject</th><th>Teacher</th><th>Room</th></tr></thead>
            <tbody>
              <?php foreach ($todayClasses as $tc): ?>
              <tr>
                <td class="mono"><?= date('h:i A', strtotime($tc['start_time'])) ?> – <?= date('h:i A', strtotime($tc['end_time'])) ?></td>
                <td><strong><?= htmlspecialchars($tc['subject_name']) ?></strong></td>
                <td><?= htmlspecialchars($tc['faculty_name']) ?></td>
                <td><span class="pill gold"><?= htmlspecialchars($tc['room']) ?></span></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <?php else: ?>
          <div style="text-align:center;color:var(--slate);padding:24px;font-size:13.5px;">No classes scheduled for today.</div>
          <?php endif; ?>
        </div>

        <div class="section-heading">Recent Academic Results</div>
        <div class="card table-card">
          <?php if ($monthlyResults || $classTestResults): 
            $recentAll = array_merge($monthlyResults, $classTestResults);
            usort($recentAll, function($a,$b){ return strtotime($b['test_date']) - strtotime($a['test_date']); });
            $recent5 = array_slice($recentAll, 0, 5);
          ?>
          <table>
            <thead><tr><th>Date</th><th>Subject</th><th>Test Type</th><th>Marks</th><th>Grade</th></tr></thead>
            <tbody>
              <?php foreach ($recent5 as $res): ?>
              <tr>
                <td class="mono"><?= htmlspecialchars($res['test_date']) ?></td>
                <td><strong><?= htmlspecialchars($res['subject_name']) ?></strong></td>
                <td><span class="pill gold"><?= htmlspecialchars($res['test_type']) ?></span></td>
                <td class="mono"><?= $res['marks_obtained'] !== null ? htmlspecialchars($res['marks_obtained']) . ' / ' . htmlspecialchars($res['total_marks']) : 'Pending' ?></td>
                <td><span class="pill <?= in_array($res['grade'], ['A+','A']) ? 'good' : 'warn' ?>"><?= htmlspecialchars($res['grade'] ?? '—') ?></span></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <?php else: ?>
          <div style="text-align:center;color:var(--slate);padding:24px;font-size:13.5px;">No exam results published yet.</div>
          <?php endif; ?>
        </div>
      </div>

      <div>
        <div class="section-heading">Latest Notices &amp; Events</div>
        <div class="card" style="display:flex;flex-direction:column;gap:14px;">
          <?php if ($facultyNoticesList): foreach (array_slice($facultyNoticesList,0,4) as $fn): ?>
          <div style="background:rgba(255,255,255,0.03);border:1px solid var(--line);border-radius:8px;padding:12px 14px;">
            <div style="font-size:13.5px;font-weight:600;color:#fff;"><?= htmlspecialchars($fn['title']) ?></div>
            <div style="font-size:12px;color:var(--slate);margin-top:4px;"><?= htmlspecialchars($fn['body']) ?></div>
            <div style="font-size:11px;color:var(--gold-soft);margin-top:6px;">By Prof. <?= htmlspecialchars($fn['faculty_name']) ?></div>
          </div>
          <?php endforeach; else: ?>
          <div style="text-align:center;color:var(--slate);padding:20px;">No recent notices available.</div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>

  <!-- ===================== 2. STUDENT PROFILE ===================== -->
  <section class="tab" id="profile">
    <div class="section-heading">Student Profile &amp; Official Records</div>
    <div class="card" style="max-width:800px;margin-bottom:20px;">
      <div style="display:flex;align-items:center;gap:20px;padding-bottom:20px;border-bottom:1px solid var(--line);margin-bottom:20px;">
        <div class="avatar" style="width:64px;height:64px;font-size:24px;"><?= $childInitials ?></div>
        <div>
          <h2 style="font-family:'Lora',serif;font-size:22px;color:#fff;"><?= htmlspecialchars($student['name']) ?></h2>
          <p style="font-size:13px;color:var(--slate);margin-top:2px;">
            Roll Number: <strong style="color:var(--gold-soft);"><?= htmlspecialchars($student['roll_no']) ?></strong> · 
            Class: <strong style="color:#fff;"><?= htmlspecialchars($student['section_name']) ?></strong>
          </p>
        </div>
      </div>

      <div class="grid" style="grid-template-columns:repeat(2,1fr);gap:16px;">
        <div style="background:rgba(255,255,255,0.03);padding:14px;border-radius:8px;border:1px solid var(--line);">
          <div style="font-size:11px;color:var(--slate);text-transform:uppercase;font-weight:700;">Academic Program</div>
          <div style="font-size:14px;font-weight:600;color:#fff;margin-top:4px;"><?= htmlspecialchars($student['group_name'] ?? 'General') ?></div>
        </div>
        <div style="background:rgba(255,255,255,0.03);padding:14px;border-radius:8px;border:1px solid var(--line);">
          <div style="font-size:11px;color:var(--slate);text-transform:uppercase;font-weight:700;">Class Year</div>
          <div style="font-size:14px;font-weight:600;color:#fff;margin-top:4px;">Class <?= htmlspecialchars($student['class_year'] ?? '—') ?></div>
        </div>
        <div style="background:rgba(255,255,255,0.03);padding:14px;border-radius:8px;border:1px solid var(--line);">
          <div style="font-size:11px;color:var(--slate);text-transform:uppercase;font-weight:700;">Class Teacher / Incharge</div>
          <div style="font-size:14px;font-weight:600;color:#fff;margin-top:4px;">Prof. <?= htmlspecialchars($student['class_teacher_name'] ?? 'Unassigned') ?></div>
        </div>
        <div style="background:rgba(255,255,255,0.03);padding:14px;border-radius:8px;border:1px solid var(--line);">
          <div style="font-size:11px;color:var(--slate);text-transform:uppercase;font-weight:700;">Enrollment Status</div>
          <div style="font-size:14px;font-weight:600;color:var(--success);margin-top:4px;"><?= htmlspecialchars($student['status'] ?? 'Active') ?></div>
        </div>
        <div style="background:rgba(255,255,255,0.03);padding:14px;border-radius:8px;border:1px solid var(--line);">
          <div style="font-size:11px;color:var(--slate);text-transform:uppercase;font-weight:700;">Guardian Contact</div>
          <div style="font-size:14px;font-weight:600;color:#fff;margin-top:4px;"><?= htmlspecialchars($student['guardian_contact'] ?? '—') ?></div>
        </div>
        <div style="background:rgba(255,255,255,0.03);padding:14px;border-radius:8px;border:1px solid var(--line);">
          <div style="font-size:11px;color:var(--slate);text-transform:uppercase;font-weight:700;">Student Email</div>
          <div style="font-size:14px;font-weight:600;color:#fff;margin-top:4px;"><?= htmlspecialchars($student['email'] ?? '—') ?></div>
        </div>
        <div style="background:rgba(255,255,255,0.03);padding:14px;border-radius:8px;border:1px solid var(--line);">
          <div style="font-size:11px;color:var(--slate);text-transform:uppercase;font-weight:700;">Parent / Guardian CNIC</div>
          <div style="font-size:14px;font-weight:600;color:var(--gold-soft);margin-top:4px;"><?= htmlspecialchars($parent['cnic'] ?? '—') ?></div>
        </div>
      </div>
    </div>
  </section>

  <!-- ===================== 3. ATTENDANCE ===================== -->
  <section class="tab" id="attendance">
    <div class="section-heading">Attendance Overview &amp; Tracking</div>

    <?php if ($attPct < 75 && $totalAttDays > 0): ?>
    <div class="flash-bar error">
      <strong>⚠️ ATTENDANCE THRESHOLD ALERT:</strong> Attendance is currently <?= $attPct ?>%. Institutional policy requires at least 75% attendance to sit for final exams.
    </div>
    <?php endif; ?>

    <div class="grid" style="margin-bottom:24px;">
      <div class="card stat-card">
        <div class="stat-label">Overall Attendance</div>
        <div class="stat-value"><?= $attPct ?>%</div>
        <div class="stat-foot"><?= $attPct >= 75 ? 'Above requirement' : 'Below 75% requirement' ?></div>
      </div>
      <div class="card stat-card">
        <div class="stat-label">Days Present</div>
        <div class="stat-value"><?= $presentDays ?></div>
        <div class="stat-foot">Out of <?= $totalAttDays ?> total marked days</div>
      </div>
      <div class="card stat-card">
        <div class="stat-label">Days Absent</div>
        <div class="stat-value"><?= $absentDays ?></div>
        <div class="stat-foot">Unexcused absences</div>
      </div>
      <div class="card stat-card">
        <div class="stat-label">Leave / Excused</div>
        <div class="stat-value"><?= $leaveDays ?></div>
        <div class="stat-foot">Sanctioned leave days</div>
      </div>
    </div>

    <div class="section-heading">Attendance History Log</div>
    <div class="card table-card">
      <?php if ($attendanceLog): ?>
      <table>
        <thead><tr><th>Date</th><th>Status</th><th>Marked By</th></tr></thead>
        <tbody>
          <?php foreach ($attendanceLog as $al): ?>
          <tr>
            <td class="mono"><?= htmlspecialchars($al['attendance_date']) ?></td>
            <td>
              <span class="pill <?= $al['status']==='Present' ? 'good' : ($al['status']==='Absent' ? 'warn' : 'gold') ?>">
                <?= htmlspecialchars($al['status']) ?>
              </span>
            </td>
            <td>Prof. <?= htmlspecialchars($al['marked_by_name'] ?? 'Faculty') ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
      <div style="text-align:center;color:var(--slate);padding:24px;">No attendance records available for this student.</div>
      <?php endif; ?>
    </div>
  </section>

  <!-- ===================== 4. COURSES ===================== -->
  <section class="tab" id="courses">
    <div class="section-heading">Enrolled Courses &amp; Instructors</div>
    <?php if ($enrolledCourses): ?>
    <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:18px;">
      <?php foreach ($enrolledCourses as $c): ?>
      <div class="card" style="display:flex;flex-direction:column;justify-space-between;">
        <div>
          <div style="font-family:'Lora',serif;font-size:18px;font-weight:700;color:#fff;"><?= htmlspecialchars($c['subject_name']) ?></div>
          <div style="font-size:12.5px;color:var(--slate);margin-top:4px;">Section: <?= htmlspecialchars($student['section_name']) ?></div>
          <div style="margin-top:14px;padding-top:12px;border-top:1px solid var(--line);">
            <div style="font-size:11px;color:var(--gold-soft);font-weight:700;text-transform:uppercase;">Subject Instructor</div>
            <div style="font-size:14px;font-weight:600;color:#fff;margin-top:2px;">Prof. <?= htmlspecialchars($c['faculty_name']) ?></div>
            <div style="font-size:12px;color:var(--slate);"><?= htmlspecialchars($c['faculty_qual'] ?? '') ?> · <?= htmlspecialchars($c['faculty_email'] ?? '') ?></div>
          </div>
        </div>
        <div style="margin-top:16px;display:flex;gap:10px;">
          <span class="pill gold"><?= $c['material_count'] ?> Materials</span>
          <span class="pill good"><?= $c['assignment_count'] ?> Assignments</span>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="card" style="text-align:center;color:var(--slate);padding:32px;">No active course assignments found for this student's section.</div>
    <?php endif; ?>
  </section>

  <!-- ===================== 5. TIMETABLE ===================== -->
  <section class="tab" id="timetable">
    <div class="section-heading">Class Timetable &amp; Schedule</div>
    <div class="card table-card">
      <?php if ($timetableEntries): ?>
      <table>
        <thead><tr><th>Day</th><th>Time</th><th>Subject</th><th>Teacher</th><th>Room</th></tr></thead>
        <tbody>
          <?php foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $day): 
            if (!empty($timetableByDay[$day])): foreach ($timetableByDay[$day] as $ttRow):
          ?>
          <tr>
            <td><strong><?= $day ?></strong></td>
            <td class="mono"><?= date('h:i A', strtotime($ttRow['start_time'])) ?> – <?= date('h:i A', strtotime($ttRow['end_time'])) ?></td>
            <td><strong><?= htmlspecialchars($ttRow['subject_name']) ?></strong></td>
            <td>Prof. <?= htmlspecialchars($ttRow['faculty_name']) ?></td>
            <td><span class="pill gold"><?= htmlspecialchars($ttRow['room']) ?></span></td>
          </tr>
          <?php endforeach; endif; endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
      <div style="text-align:center;color:var(--slate);padding:32px;">No timetable scheduled for this class section.</div>
      <?php endif; ?>
    </div>
  </section>

  <!-- ===================== 6. ASSIGNMENTS ===================== -->
  <section class="tab" id="assignments">
    <div class="section-heading">Course Homework &amp; Project Assignments</div>
    <div class="card table-card">
      <?php if ($assignmentsList): ?>
      <table>
        <thead><tr><th>Subject</th><th>Assignment Title</th><th>Deadline</th><th>Total Marks</th><th>Marks Obtained</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($assignmentsList as $asg): ?>
          <tr>
            <td><strong><?= htmlspecialchars($asg['subject_name']) ?></strong></td>
            <td>
              <div style="font-weight:600;color:#fff;"><?= htmlspecialchars($asg['title']) ?></div>
              <div style="font-size:11.5px;color:var(--slate);"><?= htmlspecialchars($asg['description']) ?></div>
            </td>
            <td class="mono"><?= htmlspecialchars($asg['deadline']) ?></td>
            <td class="mono"><?= htmlspecialchars($asg['total_marks']) ?></td>
            <td class="mono" style="color:var(--gold-soft);font-weight:600;">
              <?= $asg['sub_marks'] !== null ? htmlspecialchars((float)$asg['sub_marks']) . ' / ' . htmlspecialchars($asg['total_marks']) : '— / ' . htmlspecialchars($asg['total_marks']) ?>
            </td>
            <td>
              <span class="pill <?= $asg['sub_marks'] !== null ? 'good' : ($asg['submitted_at'] ? 'submitted' : 'pending') ?>">
                <?= $asg['sub_marks'] !== null ? 'Graded' : ($asg['submitted_at'] ? 'Submitted' : 'Pending') ?>
              </span>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
      <div style="text-align:center;color:var(--slate);padding:32px;">No assignments posted for this class section.</div>
      <?php endif; ?>
    </div>
  </section>

  <!-- ===================== 7. EXAMS ===================== -->
  <section class="tab" id="exams">
    <div class="section-heading">Upcoming &amp; Past Examinations</div>
    <div class="card table-card">
      <?php if ($allExams): ?>
      <table>
        <thead><tr><th>Date</th><th>Type</th><th>Subject</th><th>Room</th><th>Total Marks</th><th>Marks Obtained</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($allExams as $ex):
            $isDone = ($ex['status'] === 'Done' || $ex['marks_obtained'] !== null);
          ?>
          <tr>
            <td class="mono"><?= htmlspecialchars($ex['test_date']) ?></td>
            <td><span class="pill gold"><?= htmlspecialchars($ex['test_type']) ?></span></td>
            <td><strong><?= htmlspecialchars($ex['subject_name']) ?></strong></td>
            <td><?= htmlspecialchars($ex['room'] ?? 'Room 101') ?></td>
            <td class="mono"><?= htmlspecialchars($ex['total_marks']) ?></td>
            <td class="mono" style="color:var(--gold-soft);font-weight:600;">
              <?= $ex['marks_obtained'] !== null ? htmlspecialchars((float)$ex['marks_obtained']) . ' / ' . htmlspecialchars($ex['total_marks']) . ' (' . htmlspecialchars($ex['grade']) . ')' : '— / ' . htmlspecialchars($ex['total_marks']) ?>
            </td>
            <td>
              <span class="pill <?= $isDone ? 'good' : 'pending' ?>">
                <?= $isDone ? 'Done' : htmlspecialchars($ex['status'] ?? 'Scheduled') ?>
              </span>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
      <div style="text-align:center;color:var(--slate);padding:32px;">No exams scheduled for this class section.</div>
      <?php endif; ?>
    </div>
  </section>

  <!-- ===================== 8. RESULTS ===================== -->
  <section class="tab" id="results">
    <div class="section-heading">Academic Results &amp; Performance Summary</div>
    <div class="grid" style="margin-bottom:24px;">
      <div class="card stat-card">
        <div class="stat-label">Overall Percentage</div>
        <div class="stat-value"><?= $overallPct ?>%</div>
        <div class="stat-foot">Cumulative across marked tests</div>
      </div>
      <div class="card stat-card">
        <div class="stat-label">Total Marks Obtained</div>
        <div class="stat-value"><?= $gotMarks ?></div>
        <div class="stat-foot">Out of <?= $totalMarks ?> maximum marks</div>
      </div>
    </div>

    <div class="section-heading">Subject-Wise Performance Breakdown</div>
    <div class="card table-card">
      <?php if ($subjectPerformance): ?>
      <table>
        <thead><tr><th>Subject Name</th><th>Tests Taken</th><th>Got Marks</th><th>Max Marks</th><th>Percentage</th></tr></thead>
        <tbody>
          <?php foreach ($subjectPerformance as $sp): 
            $sPct = $sp['max_marks'] > 0 ? round(($sp['got_marks'] / $sp['max_marks']) * 100, 1) : 0;
          ?>
          <tr>
            <td><strong><?= htmlspecialchars($sp['subject_name']) ?></strong></td>
            <td class="mono"><?= $sp['tests_taken'] ?></td>
            <td class="mono"><?= $sp['got_marks'] ?></td>
            <td class="mono"><?= $sp['max_marks'] ?></td>
            <td class="mono"><span class="pill <?= $sPct >= 75 ? 'good' : 'warn' ?>"><?= $sPct ?>%</span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
      <div style="text-align:center;color:var(--slate);padding:32px;">No subject performance data available yet.</div>
      <?php endif; ?>
    </div>
  </section>

  <!-- ===================== 9. STUDY MATERIALS ===================== -->
  <section class="tab" id="materials">
    <div class="section-heading">Course Study Materials &amp; Resources</div>
    <?php if ($studyMaterialsList): ?>
    <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:18px;">
      <?php foreach ($studyMaterialsList as $sm): ?>
      <div class="card">
        <div style="font-size:11px;color:var(--gold-soft);font-weight:700;text-transform:uppercase;"><?= htmlspecialchars($sm['subject_name']) ?></div>
        <div style="font-family:'Lora',serif;font-size:16.5px;font-weight:700;color:#fff;margin-top:4px;"><?= htmlspecialchars($sm['title']) ?></div>
        <div style="font-size:12.5px;color:var(--slate);margin-top:6px;"><?= htmlspecialchars($sm['description']) ?></div>
        <div style="margin-top:14px;padding-top:12px;border-top:1px solid var(--line);display:flex;justify-content:space-between;align-items:center;">
          <span class="pill gold"><?= htmlspecialchars($sm['material_type']) ?></span>
          <a href="<?= htmlspecialchars($sm['material_url']) ?>" target="_blank" style="color:var(--gold);text-decoration:none;font-size:12.5px;font-weight:700;">Open Material &rarr;</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="card" style="text-align:center;color:var(--slate);padding:32px;">No study materials uploaded for this class section.</div>
    <?php endif; ?>
  </section>

  <!-- ===================== 10. ANNOUNCEMENTS ===================== -->
  <section class="tab" id="announcements">
    <div class="section-heading">College &amp; Department Announcements</div>
    <div class="card" style="display:flex;flex-direction:column;gap:16px;">
      <?php if ($facultyNoticesList || $stmtEvents): ?>
        <?php foreach ($facultyNoticesList as $fn): ?>
        <div style="background:rgba(255,255,255,0.03);border:1px solid var(--line);border-radius:10px;padding:16px;">
          <div style="display:flex;justify-content:space-between;align-items:center;">
            <span class="pill gold"><?= htmlspecialchars($fn['subject_name'] ?? 'Notice') ?></span>
            <span style="font-size:11px;color:var(--slate);"><?= htmlspecialchars($fn['created_at']) ?></span>
          </div>
          <h4 style="font-family:'Lora',serif;font-size:16px;color:#fff;margin-top:8px;"><?= htmlspecialchars($fn['title']) ?></h4>
          <p style="font-size:13px;color:var(--slate);margin-top:6px;line-height:1.5;"><?= htmlspecialchars($fn['body']) ?></p>
        </div>
        <?php endforeach; ?>
      <?php else: ?>
      <div style="text-align:center;color:var(--slate);padding:32px;">No announcements posted.</div>
      <?php endif; ?>
    </div>
  </section>

  <!-- ===================== ACTIVITIES ===================== -->
  <section class="tab" id="activities">
    <div class="section-heading">Co-Curricular &amp; Extra-Curricular Activities for <?= htmlspecialchars($student['name']) ?></div>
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
          <div>Target: <span class="pill gold"><?= htmlspecialchars($act['target_section_name'] ?? 'All Sections') ?></span></div>
        </div>
      </div>
      <?php endforeach; else: ?>
      <div class="card" style="text-align:center;color:var(--slate);padding:32px;grid-column:1/-1;">No co-curricular activities scheduled for this student's class section.</div>
      <?php endif; ?>
    </div>
  </section>

  <!-- ===================== 11. NOTIFICATIONS ===================== -->
  <section class="tab" id="notifications">
    <div class="section-heading">Student &amp; Parent Notifications</div>
    <div class="card table-card">
      <?php if ($notificationsList): ?>
      <table>
        <thead><tr><th>Type</th><th>Notification</th><th>Date</th></tr></thead>
        <tbody>
          <?php foreach ($notificationsList as $n): ?>
          <tr>
            <td><span class="pill <?= $n['is_read'] ? 'pending' : 'warn' ?>"><?= htmlspecialchars(strtoupper($n['type'])) ?></span></td>
            <td>
              <div style="font-weight:600;color:#fff;"><?= htmlspecialchars($n['title']) ?></div>
              <div style="font-size:12px;color:var(--slate);"><?= htmlspecialchars($n['message']) ?></div>
            </td>
            <td class="mono"><?= htmlspecialchars($n['created_at']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
      <div style="text-align:center;color:var(--slate);padding:32px;">No notifications recorded.</div>
      <?php endif; ?>
    </div>
  </section>

  <!-- ===================== 12. FEES & PAYMENTS ===================== -->
  <section class="tab" id="fees">
    <div class="section-heading">Student Fee Vouchers &amp; Payment Ledger</div>
    <div class="grid" style="margin-bottom:24px;">
      <div class="card stat-card">
        <div class="stat-label">Total Fee Amount</div>
        <div class="stat-value">PKR <?= number_format($totalFeeAmt) ?></div>
        <div class="stat-foot">Total fee charges</div>
      </div>
      <div class="card stat-card">
        <div class="stat-label">Paid Amount</div>
        <div class="stat-value">PKR <?= number_format($totalFeePaid) ?></div>
        <div class="stat-foot">Cleared payments</div>
      </div>
      <div class="card stat-card">
        <div class="stat-label">Remaining Balance</div>
        <div class="stat-value">PKR <?= number_format($totalFeeRemaining) ?></div>
        <div class="stat-foot"><?= $totalFeeRemaining > 0 ? 'Outstanding due balance' : 'No balance due' ?></div>
      </div>
    </div>

    <div class="section-heading">Fee Vouchers History</div>
    <div class="card table-card">
      <?php if ($feeRecords): ?>
      <table>
        <thead><tr><th>Voucher Title</th><th>Due Date</th><th>Total Amount</th><th>Paid Amount</th><th>Status</th><th>Receipt No</th></tr></thead>
        <tbody>
          <?php foreach ($feeRecords as $fr): ?>
          <tr>
            <td><strong><?= htmlspecialchars($fr['title']) ?></strong></td>
            <td class="mono"><?= htmlspecialchars($fr['due_date']) ?></td>
            <td class="mono">PKR <?= number_format($fr['amount']) ?></td>
            <td class="mono">PKR <?= number_format($fr['paid_amount']) ?></td>
            <td><span class="pill <?= $fr['status']==='Paid' ? 'good' : ($fr['status']==='Partial' ? 'warn' : 'alert') ?>"><?= htmlspecialchars($fr['status']) ?></span></td>
            <td class="mono"><?= htmlspecialchars($fr['receipt_no'] ?? '—') ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
      <div style="text-align:center;color:var(--slate);padding:32px;">No fee records found for this student.</div>
      <?php endif; ?>
    </div>
  </section>

  <!-- ===================== 13. MESSAGES / TEACHER CONTACTS ===================== -->
  <section class="tab" id="messages">
    <div class="section-heading">Authorized Faculty Directory for <?= htmlspecialchars($student['name']) ?></div>
    <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:18px;">
      <?php if ($authorizedTeachers): foreach ($authorizedTeachers as $at): ?>
      <div class="card">
        <span class="pill gold"><?= htmlspecialchars($at['role']) ?></span>
        <h3 style="font-family:'Lora',serif;font-size:18px;color:#fff;margin-top:10px;">Prof. <?= htmlspecialchars($at['name']) ?></h3>
        <p style="font-size:12.5px;color:var(--slate);margin-top:2px;"><?= htmlspecialchars($at['qualification'] ?? '') ?></p>
        <?php if (!empty($at['subject_name'])): ?>
        <p style="font-size:12px;color:var(--gold-soft);margin-top:6px;">Teaches: <?= htmlspecialchars($at['subject_name']) ?></p>
        <?php endif; ?>
        <div style="margin-top:14px;padding-top:12px;border-top:1px solid var(--line);font-size:12px;color:var(--slate);">
          Email: <strong style="color:#fff;"><?= htmlspecialchars($at['email']) ?></strong>
        </div>
      </div>
      <?php endforeach; else: ?>
      <div class="card" style="text-align:center;color:var(--slate);padding:32px;">No authorized teacher contacts found.</div>
      <?php endif; ?>
    </div>
  </section>

  <!-- ===================== 14. REQUESTS ===================== -->
  <section class="tab" id="requests">
    <div class="section-heading">Submit Parent Request</div>
    <div class="form-panel" style="max-width:640px;">
      <form method="post" action="parent.php">
        <input type="hidden" name="action" value="submit_request">
        <div class="field">
          <label for="request_type">Request Type</label>
          <select name="request_type" id="request_type" required>
            <option value="Parent-Teacher Meeting">Parent-Teacher Meeting Request</option>
            <option value="Student Leave Application">Student Leave Application</option>
            <option value="Academic Query">Academic / Result Inquiry</option>
            <option value="Fee Voucher Inquiry">Fee Voucher / Payment Query</option>
          </select>
        </div>
        <div class="field">
          <label for="request_reason">Reason / Message Details</label>
          <textarea name="request_reason" id="request_reason" rows="4" placeholder="Explain the reason for your request..." required></textarea>
        </div>
        <button type="submit" class="btn-gold">Submit Request &rarr;</button>
      </form>
    </div>
  </section>

  <!-- ===================== 15. HELP & SUPPORT ===================== -->
  <section class="tab" id="support">
    <div class="section-heading">Parent Portal Support &amp; Information</div>
    <div class="two-col">
      <div class="card">
        <h3 style="font-family:'Lora',serif;font-size:18px;color:#fff;margin-bottom:12px;">Frequently Asked Questions</h3>
        <div style="display:flex;flex-direction:column;gap:12px;font-size:13px;color:var(--slate);line-height:1.5;">
          <div><strong style="color:#fff;">Q: How do I switch between multiple children?</strong><br>A: Use the "Child" dropdown selector located in the top bar to switch between linked students instantly.</div>
          <div><strong style="color:#fff;">Q: What is the minimum attendance requirement?</strong><br>A: Students must maintain at least 75% overall attendance to remain eligible for final examinations.</div>
          <div><strong style="color:#fff;">Q: How do I contact a teacher?</strong><br>A: Open the "Teacher Contacts" module to view authorized email addresses for your child's Class Incharge and subject teachers.</div>
        </div>
      </div>

      <div class="form-panel">
        <h3 style="font-family:'Lora',serif;font-size:18px;color:#fff;margin-bottom:12px;">Contact Administration</h3>
        <form method="post" action="parent.php">
          <input type="hidden" name="action" value="submit_support">
          <div class="field">
            <label for="support_subject">Subject</label>
            <input type="text" name="support_subject" id="support_subject" placeholder="e.g. Portal inquiry or student fee detail" required>
          </div>
          <div class="field">
            <label for="support_message">Message</label>
            <textarea name="support_message" id="support_message" rows="4" placeholder="Describe your question..." required></textarea>
          </div>
          <button type="submit" class="btn-gold">Send Inquiry &rarr;</button>
        </form>
      </div>
    </div>
  </section><!-- end support -->

  <!-- ===================== 16. SETTINGS — CHANGE PASSWORD ===================== -->
  <section class="tab" id="settings">
    <div class="section-heading">Settings &amp; Security</div>

    <div style="max-width:540px;">

      <!-- Change Password Card -->
      <div class="card" style="padding:32px;">
        <div style="display:flex;align-items:center;gap:14px;margin-bottom:28px;">
          <div style="width:44px;height:44px;background:linear-gradient(135deg,rgba(201,162,75,0.3),rgba(201,162,75,0.1));border:1px solid rgba(201,162,75,0.4);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;">&#128274;</div>
          <div>
            <div style="font-size:16px;font-weight:700;color:#fff;">Change Password</div>
            <div style="font-size:12.5px;color:var(--slate);margin-top:2px;">Update your Parent Portal login password securely</div>
          </div>
        </div>

        <?php if (!empty($flash) && $flash['tab'] === 'settings'): ?>
        <div style="background:<?= $flash['type']==='success' ? 'rgba(72,199,142,0.15)' : 'rgba(235,87,87,0.15)' ?>;border:1px solid <?= $flash['type']==='success' ? 'rgba(72,199,142,0.4)' : 'rgba(235,87,87,0.4)' ?>;color:<?= $flash['type']==='success' ? '#48c78e' : '#ff9b9b' ?>;padding:12px 16px;border-radius:10px;font-size:14px;margin-bottom:20px;">
          <?= htmlspecialchars($flash['msg']) ?>
        </div>
        <?php endif; ?>

        <form method="post" action="parent.php" autocomplete="off" id="parentPwdForm">
          <input type="hidden" name="action" value="change_parent_password">

          <!-- Current Password -->
          <div class="field" style="margin-bottom:20px;">
            <label style="font-size:12px;font-weight:700;color:var(--gold-soft);text-transform:uppercase;letter-spacing:.8px;margin-bottom:8px;display:block;">Current Password</label>
            <div style="position:relative;">
              <input type="password" name="current_password" id="par_curr" required
                placeholder="Enter your current password"
                autocomplete="current-password"
                style="width:100%;padding:13px 48px 13px 16px;border:1px solid rgba(201,162,75,0.25);border-radius:10px;font-size:14.5px;background:rgba(255,255,255,0.04);color:var(--ink);outline:none;transition:border-color .15s;"
                onfocus="this.style.borderColor='var(--gold)'" onblur="this.style.borderColor='rgba(201,162,75,0.25)'">
              <button type="button" onclick="parToggle('par_curr',this)"
                style="position:absolute;right:14px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--slate);font-size:15px;opacity:.6;" title="Show/hide">&#128065;</button>
            </div>
          </div>

          <!-- New Password -->
          <div class="field" style="margin-bottom:20px;">
            <label style="font-size:12px;font-weight:700;color:var(--gold-soft);text-transform:uppercase;letter-spacing:.8px;margin-bottom:8px;display:block;">New Password <span style="color:var(--slate);font-weight:400;text-transform:none;letter-spacing:0;">(min. 6 characters)</span></label>
            <div style="position:relative;">
              <input type="password" name="new_password" id="par_new" required minlength="6"
                placeholder="Enter a strong new password"
                autocomplete="new-password"
                oninput="parStrength(this.value)"
                style="width:100%;padding:13px 48px 13px 16px;border:1px solid rgba(201,162,75,0.25);border-radius:10px;font-size:14.5px;background:rgba(255,255,255,0.04);color:var(--ink);outline:none;transition:border-color .15s;"
                onfocus="this.style.borderColor='var(--gold)'" onblur="this.style.borderColor='rgba(201,162,75,0.25)'">
              <button type="button" onclick="parToggle('par_new',this)"
                style="position:absolute;right:14px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--slate);font-size:15px;opacity:.6;" title="Show/hide">&#128065;</button>
            </div>
            <div id="parStrBar" style="height:4px;border-radius:2px;margin-top:8px;background:rgba(255,255,255,0.08);overflow:hidden;display:none;">
              <div id="parStrFill" style="height:100%;width:0%;transition:width .3s,background .3s;border-radius:2px;"></div>
            </div>
            <div id="parStrLbl" style="font-size:11.5px;margin-top:4px;display:none;"></div>
          </div>

          <!-- Confirm Password -->
          <div class="field" style="margin-bottom:28px;">
            <label style="font-size:12px;font-weight:700;color:var(--gold-soft);text-transform:uppercase;letter-spacing:.8px;margin-bottom:8px;display:block;">Confirm New Password</label>
            <div style="position:relative;">
              <input type="password" name="confirm_password" id="par_conf" required minlength="6"
                placeholder="Re-enter the new password"
                autocomplete="new-password"
                oninput="parMatch()"
                style="width:100%;padding:13px 48px 13px 16px;border:1px solid rgba(201,162,75,0.25);border-radius:10px;font-size:14.5px;background:rgba(255,255,255,0.04);color:var(--ink);outline:none;transition:border-color .15s;"
                onfocus="this.style.borderColor='var(--gold)'" onblur="this.style.borderColor='rgba(201,162,75,0.25)'">
              <button type="button" onclick="parToggle('par_conf',this)"
                style="position:absolute;right:14px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--slate);font-size:15px;opacity:.6;" title="Show/hide">&#128065;</button>
            </div>
            <div id="parMatchLbl" style="font-size:11.5px;margin-top:5px;display:none;"></div>
          </div>

          <button type="submit"
            style="width:100%;padding:14px;border-radius:10px;border:none;background:var(--gold);color:#09111f;font-size:15px;font-weight:700;cursor:pointer;transition:background .15s,transform .1s;"
            onmouseover="this.style.background='#D9B76A'" onmouseout="this.style.background='var(--gold)'"
            onmousedown="this.style.transform='translateY(1px)'" onmouseup="this.style.transform=''">
            &#128274; Update Password
          </button>
        </form>
      </div>

      <!-- Account Info Card -->
      <div class="card" style="padding:24px;margin-top:18px;">
        <div style="font-size:12px;font-weight:700;color:var(--gold-soft);text-transform:uppercase;letter-spacing:.8px;margin-bottom:16px;">Your Parent Account</div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
          <div>
            <div style="font-size:11px;color:var(--slate);text-transform:uppercase;letter-spacing:.6px;margin-bottom:4px;">Full Name</div>
            <div style="font-size:14.5px;font-weight:600;color:#fff;"><?= htmlspecialchars($parent['name']) ?></div>
          </div>
          <div>
            <div style="font-size:11px;color:var(--slate);text-transform:uppercase;letter-spacing:.6px;margin-bottom:4px;">Email</div>
            <div style="font-size:14px;color:var(--ink);word-break:break-all;"><?= htmlspecialchars($parent['email'] ?? '—') ?></div>
          </div>
          <div>
            <div style="font-size:11px;color:var(--slate);text-transform:uppercase;letter-spacing:.6px;margin-bottom:4px;">Phone</div>
            <div style="font-size:14px;color:var(--ink);"><?= htmlspecialchars($parent['phone'] ?? '—') ?></div>
          </div>
          <div>
            <div style="font-size:11px;color:var(--slate);text-transform:uppercase;letter-spacing:.6px;margin-bottom:4px;">Linked Children</div>
            <div style="font-size:14px;color:var(--ink);"><?= count($linkedStudents) ?> student<?= count($linkedStudents) !== 1 ? 's' : '' ?></div>
          </div>
        </div>
        <?php if (count($linkedStudents) > 0): ?>
        <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--line);">
          <div style="font-size:11px;color:var(--slate);text-transform:uppercase;letter-spacing:.6px;margin-bottom:8px;">Children</div>
          <div style="display:flex;flex-wrap:wrap;gap:8px;">
            <?php foreach ($linkedStudents as $lc): ?>
            <span style="background:rgba(201,162,75,0.12);border:1px solid rgba(201,162,75,0.3);color:var(--gold-soft);padding:4px 12px;border-radius:20px;font-size:12.5px;font-weight:600;">
              <?= htmlspecialchars($lc['name']) ?>
              <?php if (!empty($lc['roll_no'])): ?><span style="font-weight:400;color:var(--slate);font-size:11px;"> &middot; <?= htmlspecialchars($lc['roll_no']) ?></span><?php endif; ?>
            </span>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <script>
    function parToggle(id, btn) {
      const inp = document.getElementById(id);
      if (inp.type === 'password') { inp.type = 'text'; btn.style.opacity = '1'; }
      else { inp.type = 'password'; btn.style.opacity = '.6'; }
    }
    function parStrength(val) {
      const bar = document.getElementById('parStrBar');
      const fill = document.getElementById('parStrFill');
      const lbl = document.getElementById('parStrLbl');
      if (!val) { bar.style.display='none'; lbl.style.display='none'; return; }
      bar.style.display=''; lbl.style.display='';
      let s=0;
      if(val.length>=6) s++;
      if(val.length>=10) s++;
      if(/[A-Z]/.test(val)) s++;
      if(/[0-9]/.test(val)) s++;
      if(/[^A-Za-z0-9]/.test(val)) s++;
      const lvs=[{p:20,c:'#eb5757',t:'Very Weak'},{p:40,c:'#f9a825',t:'Weak'},{p:60,c:'#f9a825',t:'Fair'},{p:80,c:'#48c78e',t:'Strong'},{p:100,c:'#48c78e',t:'Very Strong'}];
      const lv=lvs[Math.max(0,s-1)];
      fill.style.width=lv.p+'%'; fill.style.background=lv.c;
      lbl.style.color=lv.c; lbl.textContent=lv.t;
    }
    function parMatch() {
      const np=document.getElementById('par_new').value;
      const cp=document.getElementById('par_conf').value;
      const ml=document.getElementById('parMatchLbl');
      if(!cp){ml.style.display='none';return;}
      ml.style.display='';
      if(np===cp){ml.style.color='#48c78e';ml.textContent='\u2713 Passwords match';}
      else{ml.style.color='#eb5757';ml.textContent='\u2717 Passwords do not match';}
    }
    // If flash is on settings tab, activate it on page load
    (function(){
      <?php if (!empty($flash) && $flash['tab']==='settings'): ?>
      document.querySelectorAll('.nav-btn').forEach(b=>b.classList.remove('active'));
      document.querySelectorAll('.tab').forEach(t=>t.classList.remove('active'));
      const sb=document.querySelector('[data-tab="settings"]');
      if(sb) sb.classList.add('active');
      const st=document.getElementById('settings');
      if(st) st.classList.add('active');
      const pt=document.getElementById('pageTitle');
      if(pt) pt.textContent='Settings \u0026 Security';
      <?php endif; ?>
    })();
    </script>
  </section><!-- end settings -->

</main>
</div>

<script>
// Tab Switching Navigation
document.querySelectorAll('.nav-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
    
    btn.classList.add('active');
    const tabId = btn.getAttribute('data-tab');
    const targetTab = document.getElementById(tabId);
    if (targetTab) targetTab.classList.add('active');
    
    // Update topbar title
    const titles = {
      dashboard: 'Dashboard', profile: 'Student Profile', attendance: 'Attendance Tracking',
      courses: 'Enrolled Courses', timetable: 'Class Timetable', assignments: 'Homework & Assignments',
      exams: 'Exams & Tests', results: 'Results & Performance', materials: 'Study Materials',
      announcements: 'Announcements', notifications: 'Notifications', fees: 'Fees & Payments',
      messages: 'Teacher Contacts', requests: 'Parent Requests', support: 'Help & Support',
      settings: 'Settings & Security'
    };
    if (titles[tabId]) document.getElementById('pageTitle').textContent = titles[tabId];
  });
});

// Mobile Hamburger Toggle
const hamburger = document.getElementById('hamburger');
const sidebar = document.getElementById('sidebar');
if (hamburger && sidebar) {
  hamburger.addEventListener('click', () => {
    sidebar.classList.toggle('open');
  });
}
</script>
</body>
</html>
