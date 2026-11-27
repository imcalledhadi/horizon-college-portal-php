<?php
require 'db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

// Fetch all faculty for selector UI & switcher dropdown
$allFacultyList = $pdo->query(
    "SELECT f.id, f.name, f.email, f.qualification, u.full_name
     FROM faculty f
     LEFT JOIN users u ON f.user_id = u.id
     ORDER BY f.name ASC"
)->fetchAll();

require_once 'mailer.php';

$authError = '';
$authSuccess = '';
$showOtpView = false;
$otpEmail = '';
$selectedFid = (int)($_GET['fid'] ?? $_GET['faculty_id'] ?? $_POST['faculty_id'] ?? 0);

// Handle switch / logout action
if (isset($_GET['action']) && ($_GET['action'] === 'logout' || $_GET['action'] === 'switch_faculty')) {
    $_SESSION = array();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    @session_destroy();
    header('Location: faculty.php');
    exit;
}

// Process Authentication (Login with Password)
if (isset($_POST['auth_action'])) {
    $authAction = $_POST['auth_action'];

    if ($authAction === 'login') {
        $fid  = (int)($_POST['faculty_id'] ?? 0);
        $pass = $_POST['password'] ?? '';

        if ($fid > 0) {
            $stmt = $pdo->prepare("SELECT f.*, u.password_hash, u.id AS user_id FROM faculty f JOIN users u ON f.user_id = u.id WHERE f.id = :fid LIMIT 1");
            $stmt->execute([':fid' => $fid]);
            $fRow = $stmt->fetch();

            if ($fRow && password_verify($pass, $fRow['password_hash'])) {
                $_SESSION['faculty_id'] = $fid;
                $_SESSION['faculty_authenticated'] = true;
                header('Location: faculty.php');
                exit;
            } else {
                $authError = 'Invalid email or password.';
                $selectedFid = $fid;
            }
        } else {
            $authError = 'Please select a Faculty member.';
        }
    } elseif ($authAction === 'forgot_request') {
        $email = trim($_POST['email'] ?? '');
        $stmt  = $pdo->prepare("SELECT f.*, u.full_name FROM faculty f JOIN users u ON f.user_id = u.id WHERE f.email = :e LIMIT 1");
        $stmt->execute([':e' => $email]);
        $fRow  = $stmt->fetch();

        if ($fRow) {
            $otp = sprintf('%06d', random_int(100000, 999999));
            $exp = date('Y-m-d H:i:s', strtotime('+15 minutes'));
            $ins = $pdo->prepare("INSERT INTO password_resets (email, otp, expires_at) VALUES (:e, :o, :exp)");
            $ins->execute([':e' => $email, ':o' => $otp, ':exp' => $exp]);
            sendOTPEmail($email, $fRow['name'], $otp);
            $showOtpView = true;
            $otpEmail = $email;
            $authSuccess = 'OTP code sent to registered Faculty email.';
        } else {
            $authError = 'No Faculty account found with that email address.';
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
                $authSuccess = 'Faculty password updated successfully! You can now log in with your new password.';
            } else {
                $authError = 'Invalid or expired OTP code.';
                $showOtpView = true;
                $otpEmail = $email;
            }
        }
    }
}

$facultyId = (int)($_SESSION['faculty_id'] ?? 0);
$faculty = null;

if ($facultyId > 0 && !empty($_SESSION['faculty_authenticated'])) {
    $stmtFac = $pdo->prepare("SELECT f.*, u.is_active, u.password_hash, u.id AS user_id FROM faculty f LEFT JOIN users u ON f.user_id = u.id WHERE f.id = :fid");
    $stmtFac->execute([':fid' => $facultyId]);
    $faculty = $stmtFac->fetch();
}

// Render "Select Faculty" interface if no active faculty selected
if (!$faculty) {
    unset($_SESSION['faculty_id']);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Faculty — Horizon Intermediate College</title>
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
    .faculty-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;width:100%;max-width:780px;}
    .faculty-card{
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
    .faculty-card:hover{
      border-color:var(--gold);
      background:rgba(201,162,75,0.1);
      transform:translateY(-2px);
    }
    .fac-avatar{
      width:42px;height:42px;border-radius:50%;
      background:linear-gradient(135deg,#DDBB70,var(--gold));
      color:var(--navy-deep);display:flex;align-items:center;justify-content:center;
      font-family:'Lora',serif;font-weight:700;font-size:15px;flex-shrink:0;
    }
    .fac-name{font-size:14.5px;font-weight:600;color:#fff;}
    .fac-qual{font-size:12px;color:var(--slate);margin-top:2px;}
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
          <p>Faculty Portal</p>
        </div>
      </a>
      <a class="back-home" href="index.php">&#8592; Back to Main Site</a>
    </header>

    <div class="selector-card">
      <?php if ($authError): ?><div style="background:rgba(235,87,87,0.18);border:1px solid rgba(235,87,87,0.4);color:#ff9b9b;padding:12px;border-radius:8px;font-size:13px;margin-bottom:20px;"><?= htmlspecialchars($authError) ?></div><?php endif; ?>
      <?php if ($authSuccess): ?><div style="background:rgba(111,190,140,0.18);border:1px solid rgba(111,190,140,0.4);color:#6FBE8C;padding:12px;border-radius:8px;font-size:13px;margin-bottom:20px;"><?= htmlspecialchars($authSuccess) ?></div><?php endif; ?>

      <?php if ($showOtpView): ?>
        <h2 class="selector-title">Reset Faculty Password</h2>
        <p class="selector-subtitle">Enter the 6-digit OTP code sent to <?= htmlspecialchars($otpEmail) ?> and set your new password.</p>
        <form method="post" action="faculty.php">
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
        <div style="text-align:center;margin-top:18px;"><a href="faculty.php" style="color:var(--gold-soft);font-size:13px;text-decoration:none;">Back to Faculty Login</a></div>
      <?php elseif (isset($_GET['mode']) && $_GET['mode'] === 'forgot'): ?>
        <h2 class="selector-title">Forgot Faculty Password</h2>
        <p class="selector-subtitle">Enter your registered Faculty email address to receive a password reset OTP.</p>
        <form method="post" action="faculty.php">
          <input type="hidden" name="auth_action" value="forgot_request">
          <div class="field">
            <label>Registered Faculty Email</label>
            <input type="email" name="email" required placeholder="teacher@horizon.edu.pk" style="padding:12px;background:var(--paper);border:1px solid var(--glass-border);border-radius:8px;color:#fff;">
          </div>
          <button type="submit" class="btn-submit">Send OTP Code &rarr;</button>
        </form>
        <div style="text-align:center;margin-top:18px;"><a href="faculty.php" style="color:var(--gold-soft);font-size:13px;text-decoration:none;">Back to Faculty Login</a></div>
      <?php else: ?>
        <h2 class="selector-title">Faculty Portal Authentication</h2>
        <p class="selector-subtitle">Select your Faculty account and enter your password to access your teaching portal.</p>
        
        <form method="post" action="faculty.php">
          <input type="hidden" name="auth_action" value="login">
          <div class="field">
            <label for="faculty_id">Select Faculty Member</label>
            <select name="faculty_id" id="faculty_id_select" required>
              <option value="" disabled <?= !$selectedFid ? 'selected' : '' ?>>— Choose Faculty Member —</option>
              <?php foreach ($allFacultyList as $fOpt): ?>
                <option value="<?= $fOpt['id'] ?>" <?= $selectedFid == $fOpt['id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($fOpt['name']) ?> (<?= htmlspecialchars($fOpt['qualification'] ?: $fOpt['email']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="field">
            <div style="display:flex;justify-content:space-between;align-items:center;">
              <label for="fac_pass">Faculty Password</label>
              <a href="faculty.php?mode=forgot" style="font-size:12px;color:var(--slate);text-decoration:none;">Forgot Password?</a>
            </div>
            <input type="password" name="password" id="fac_pass" required placeholder="Enter your password" style="padding:12px;background:var(--paper);border:1px solid var(--glass-border);border-radius:8px;color:#fff;">
          </div>

          <button type="submit" class="btn-submit">Verify &amp; Enter Portal &rarr;</button>
        </form>
      <?php endif; ?>
    </div>

    <?php if (!$showOtpView && (!isset($_GET['mode']) || $_GET['mode'] !== 'forgot')): ?>
    <div class="grid-title">Or click your name to select and enter password:</div>
    <div class="faculty-grid">
      <?php foreach ($allFacultyList as $fOpt): 
        $nParts = explode(' ', $fOpt['name']);
        $inits  = strtoupper(substr($nParts[0]??'F',0,1).(isset($nParts[1])?substr($nParts[1],0,1):''));
      ?>
        <a class="faculty-card" href="javascript:void(0)" onclick="selectFacultyCard(<?= $fOpt['id'] ?>)">
          <div class="fac-avatar"><?= $inits ?></div>
          <div>
            <div class="fac-name"><?= htmlspecialchars($fOpt['name']) ?></div>
            <div class="fac-qual"><?= htmlspecialchars($fOpt['qualification'] ?: $fOpt['email']) ?></div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
    <script>
    function selectFacultyCard(id) {
      const sel = document.getElementById('faculty_id_select');
      if (sel) {
        sel.value = id;
        document.getElementById('fac_pass').focus();
      }
    }
    </script>
    <?php endif; ?>
    </body>
    </html>
    <?php
    exit;
}

$facultyId = (int)$faculty['id'];

// ============================================================
// LOAD INCHARGE CLASSES & TEACHING CLASSES FOR THIS FACULTY
// ============================================================

// 1. Classes where this faculty is Class Incharge (sections.teacher_id)
$inchargeStmt = $pdo->prepare(
    "SELECT s.id AS section_id, s.name AS section_name, s.class_year, s.capacity,
            g.name AS group_name,
            (SELECT COUNT(*) FROM students st WHERE st.section_id = s.id AND st.status = 'Active') AS student_count
     FROM sections s
     JOIN groups_lookup g ON g.id = s.group_id
     WHERE s.teacher_id = :fid
     ORDER BY s.class_year DESC, s.name"
);
$inchargeStmt->execute([':fid' => $facultyId]);
$inchargeClasses = $inchargeStmt->fetchAll();

// 2. Classes where this faculty Teaches subjects (faculty_sections)
$teachingStmt = $pdo->prepare(
    "SELECT fs.section_id, fs.subject_id,
            s.name AS section_name, s.class_year, s.capacity, g.name AS group_name,
            sub.name AS subject_name,
            (SELECT COUNT(*) FROM students st WHERE st.section_id = s.id AND st.status = 'Active') AS student_count
     FROM faculty_sections fs
     JOIN sections s   ON s.id   = fs.section_id
     JOIN subjects sub ON sub.id = fs.subject_id
     JOIN groups_lookup g ON g.id = s.group_id
     WHERE fs.faculty_id = :fid
     ORDER BY s.class_year DESC, s.name, sub.name"
);
$teachingStmt->execute([':fid' => $facultyId]);
$teachingClasses = $teachingStmt->fetchAll();

// Combine all assigned courses for selection
$assignedCourses = $teachingClasses;
foreach ($inchargeClasses as $ic) {
    $alreadyIn = false;
    foreach ($assignedCourses as $ac) {
        if ($ac['section_id'] == $ic['section_id']) {
            $alreadyIn = true;
            break;
        }
    }
    if (!$alreadyIn) {
        $assignedCourses[] = [
            'section_id' => $ic['section_id'],
            'subject_id' => 0,
            'section_name' => $ic['section_name'],
            'class_year' => $ic['class_year'],
            'capacity' => $ic['capacity'],
            'group_name' => $ic['group_name'],
            'subject_name' => 'Homeroom / Incharge',
            'student_count' => $ic['student_count']
        ];
    }
}

// Active course from GET param (default to first assignment)
$activeSectionId = (int)($_GET['sec'] ?? ($assignedCourses[0]['section_id'] ?? 0));
$activeSubjectId  = (int)($_GET['sub'] ?? ($assignedCourses[0]['subject_id']  ?? 0));

// Find current course details
$activeCourse = null;
foreach ($assignedCourses as $ac) {
    if ($ac['section_id'] == $activeSectionId && ($ac['subject_id'] == $activeSubjectId || $activeSubjectId == 0)) {
        $activeCourse = $ac;
        break;
    }
}
if (!$activeCourse && $assignedCourses) {
    $activeCourse = $assignedCourses[0];
    $activeSectionId = $activeCourse['section_id'];
    $activeSubjectId  = $activeCourse['subject_id'];
}

// Query Class Incharge and Teaching Faculty list for Active Course
$stmtClassIncharge = $pdo->prepare("SELECT f.name, f.email, f.qualification FROM sections s JOIN faculty f ON s.teacher_id = f.id WHERE s.id = :secId");
$stmtClassIncharge->execute([':secId' => $activeSectionId]);
$activeClassIncharge = $stmtClassIncharge->fetch();

$stmtTeachingFaculty = $pdo->prepare("SELECT f.name, f.email, sub.name AS subject_name FROM faculty_sections fs JOIN faculty f ON fs.faculty_id = f.id JOIN subjects sub ON fs.subject_id = sub.id WHERE fs.section_id = :secId ORDER BY sub.name");
$stmtTeachingFaculty->execute([':secId' => $activeSectionId]);
$activeTeachingFacultyList = $stmtTeachingFaculty->fetchAll();

// View mode & Class Details Collections
$currentView = $_GET['view'] ?? '';

$stmtClassTimetable = $pdo->prepare(
    "SELECT tt.*, sub.name AS subject_name, f.name AS faculty_name
     FROM timetable tt
     JOIN subjects sub ON tt.subject_id = sub.id
     JOIN faculty f ON tt.faculty_id = f.id
     JOIN faculty_sections fs ON fs.section_id = tt.section_id AND fs.subject_id = tt.subject_id AND fs.faculty_id = tt.faculty_id
     WHERE tt.section_id = :secId
     ORDER BY FIELD(tt.day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), tt.start_time"
);
$stmtClassTimetable->execute([':secId' => $activeSectionId]);
$classTimetable = $stmtClassTimetable->fetchAll();

$stmtClassAssignments = $pdo->prepare(
    "SELECT a.*, sub.name AS subject_name, f.name AS faculty_name,
            (SELECT COUNT(*) FROM assignment_submissions subm WHERE subm.assignment_id = a.id) AS sub_count
     FROM assignments a
     JOIN subjects sub ON a.subject_id = sub.id
     JOIN faculty f ON a.faculty_id = f.id
     WHERE a.section_id = :secId
     ORDER BY a.deadline ASC"
);
$stmtClassAssignments->execute([':secId' => $activeSectionId]);
$classAssignments = $stmtClassAssignments->fetchAll();

$stmtClassExams = $pdo->prepare(
    "SELECT t.*, sub.name AS subject_name, f.name AS faculty_name
     FROM tests t
     JOIN subjects sub ON t.subject_id = sub.id
     LEFT JOIN faculty f ON t.created_by = f.id
     WHERE t.section_id = :secId
     ORDER BY t.test_date DESC"
);
$stmtClassExams->execute([':secId' => $activeSectionId]);
$classExams = $stmtClassExams->fetchAll();

$stmtClassMaterials = $pdo->prepare(
    "SELECT sm.*, sub.name AS subject_name, f.name AS faculty_name
     FROM study_materials sm
     JOIN subjects sub ON sm.subject_id = sub.id
     JOIN faculty f ON sm.faculty_id = f.id
     WHERE sm.section_id = :secId
     ORDER BY sm.created_at DESC"
);
$stmtClassMaterials->execute([':secId' => $activeSectionId]);
$classMaterials = $stmtClassMaterials->fetchAll();

$stmtActivities = $pdo->prepare(
    "SELECT a.*, sec.name AS target_section_name
     FROM activities a
     LEFT JOIN sections sec ON a.target_section_id = sec.id
     WHERE a.faculty_supervisor_id = :fac 
        OR a.target_section_id IN (SELECT section_id FROM faculty_sections WHERE faculty_id = :fac2)
        OR a.target_section_id IS NULL
     ORDER BY a.activity_date ASC, a.start_time ASC"
);
$stmtActivities->execute([':fac' => $facultyId, ':fac2' => $facultyId]);
$activitiesList = $stmtActivities->fetchAll();

$isClassIncharge = $activeClassIncharge && (!empty($faculty['email']) && strtolower($activeClassIncharge['email']) === strtolower($faculty['email']));
$isTeachingFaculty = false;
foreach ($activeTeachingFacultyList as $tf) {
    if (!empty($faculty['email']) && strtolower($tf['email']) === strtolower($faculty['email'])) {
        $isTeachingFaculty = true;
        break;
    }
}

if (!function_exists('courseUrl')) {
    function courseUrl($sec, $sub, $tab = '', $view = '') {
        $q = "?sec=$sec&sub=$sub" . ($view ? "&view=$view" : '') . ($tab ? "#$tab" : '');
        return "faculty.php$q";
    }
}

$today = date('Y-m-d');

// ============================================================
// STUDENTS IN ACTIVE SECTION
// ============================================================
$studentsStmt = $pdo->prepare("SELECT * FROM students WHERE section_id = :sec AND status='Active' ORDER BY roll_no");
$studentsStmt->execute([':sec' => $activeSectionId]);
$students = $studentsStmt->fetchAll();
$classStrength = count($students);

// ============================================================
// POST HANDLERS
// ============================================================
$flash    = [];   // ['tab' => 'attendance', 'msg' => '...', 'type' => 'success|error']

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // --- Mark Attendance ---
    if ($action === 'mark_attendance') {
        $attDate = $_POST['att_date'] ?? $today;
        $attSec  = (int)($_POST['att_sec'] ?? $activeSectionId);
        foreach ($_POST['status'] as $sid => $status) {
            $stmt = $pdo->prepare(
                "INSERT INTO attendance (student_id, section_id, attendance_date, status, marked_at, marked_by)
                 VALUES (:sid,:sec,:date,:status,CURTIME(),:fid)
                 ON DUPLICATE KEY UPDATE status=:status2, marked_at=CURTIME(), marked_by=:fid2"
            );
            $stmt->execute([':sid'=>$sid,':sec'=>$attSec,':date'=>$attDate,':status'=>$status,':fid'=>$facultyId,':status2'=>$status,':fid2'=>$facultyId]);
        }
        $flash = ['tab'=>'attendance','msg'=>'Attendance saved for '.date('M j, Y', strtotime($attDate)).'.','type'=>'success'];
    }

    // --- Publish Syllabus ---
    if ($action === 'publish_syllabus') {
        $stmt = $pdo->prepare(
            "INSERT INTO syllabus_progress (section_id, subject_id, chapter, status, note, updated_by)
             VALUES (:sec,:sub,:chapter,:status,:note,:fid)"
        );
        $stmt->execute([':sec'=>$activeSectionId,':sub'=>$activeSubjectId,':chapter'=>$_POST['chapter'],':status'=>$_POST['status'],':note'=>$_POST['note'],':fid'=>$facultyId]);
        $flash = ['tab'=>'syllabus','msg'=>'Syllabus update published.','type'=>'success'];
    }

    // --- Schedule Test ---
    if ($action === 'schedule_test') {
        $stmt = $pdo->prepare(
            "INSERT INTO tests (section_id, subject_id, test_type, test_date, room, total_marks, syllabus, created_by)
             VALUES (:sec,:sub,:type,:date,:room,:marks,:syllabus,:fid)"
        );
        $stmt->execute([':sec'=>$activeSectionId,':sub'=>$activeSubjectId,':type'=>$_POST['test_type'],':date'=>$_POST['test_date'],':room'=>$_POST['room'],':marks'=>$_POST['total_marks'],':syllabus'=>$_POST['syllabus'],':fid'=>$facultyId]);
        $flash = ['tab'=>'testschedule','msg'=>'Test published — visible to students and parents.','type'=>'success'];
    }

    // --- Enter Results (With Numerical Validation & Auto Status 'Done') ---
    if ($action === 'enter_results') {
        $testId = (int)$_POST['test_id'];
        $check = $pdo->prepare("SELECT id, total_marks, section_id FROM tests WHERE id=:tid AND section_id=:sec");
        $check->execute([':tid'=>$testId,':sec'=>$activeSectionId]);
        $testRow = $check->fetch();

        if ($testRow) {
            $totalMarks = (float)$testRow['total_marks'];
            $hasInvalidMarks = false;
            $invalidStudentName = '';
            $invalidReason = '';
            $savedCount = 0;

            if (isset($_POST['marks']) && is_array($_POST['marks'])) {
                foreach ($_POST['marks'] as $sid => $marks) {
                    if ($marks === '' || $marks === null) continue;

                    $sid = (int)$sid;
                    // Verify student belongs to this section/class
                    $stCheck = $pdo->prepare("SELECT id, name, section_id FROM students WHERE id = :sid LIMIT 1");
                    $stCheck->execute([':sid' => $sid]);
                    $stRow = $stCheck->fetch();

                    if (!$stRow || $stRow['section_id'] != $activeSectionId) {
                        $hasInvalidMarks = true;
                        $invalidReason = 'Student does not belong to this class/section.';
                        break;
                    }

                    if (!is_numeric($marks)) {
                        $hasInvalidMarks = true;
                        $invalidStudentName = $stRow['name'];
                        $invalidReason = 'Marks must be numeric.';
                        break;
                    }

                    $numericMark = (float)$marks;

                    // Mark validation: numeric, not negative, not > total_marks
                    if ($numericMark < 0 || $numericMark > $totalMarks) {
                        $hasInvalidMarks = true;
                        $invalidStudentName = $stRow['name'];
                        $invalidReason = "Marks cannot be negative or exceed Total Marks ({$totalMarks}).";
                        break;
                    }

                    $pct = ($totalMarks > 0) ? round(($numericMark / $totalMarks) * 100) : 0;
                    if ($pct >= 90) $grade='A+'; elseif ($pct >= 80) $grade='A'; elseif ($pct >= 70) $grade='B+'; elseif ($pct >= 60) $grade='B'; elseif ($pct >= 50) $grade='C'; else $grade='F';

                    $stmt = $pdo->prepare("INSERT INTO test_results (test_id, student_id, marks_obtained, grade) VALUES (:tid, :sid, :marks, :grade) ON DUPLICATE KEY UPDATE marks_obtained = :marks2, grade = :grade2");
                    $stmt->execute([':tid'=>$testId, ':sid'=>$sid, ':marks'=>$numericMark, ':grade'=>$grade, ':marks2'=>$numericMark, ':grade2'=>$grade]);
                    $savedCount++;
                }
            }

            if ($hasInvalidMarks) {
                $msg = 'Validation Error: ' . ($invalidStudentName ? "{$invalidStudentName}: " : '') . $invalidReason;
                $flash = ['tab'=>'results','msg'=>$msg,'type'=>'error'];
            } else {
                if ($savedCount > 0) {
                    // Update test status to Done automatically after marks are successfully saved
                    $pdo->prepare("UPDATE tests SET status = 'Done' WHERE id = :tid")->execute([':tid' => $testId]);
                }
                $flash = ['tab'=>'results','msg'=>'Test marks saved successfully to database! Test status updated to Done. Real-time updates active for Student & Parent portals.','type'=>'success'];
            }
        }
    }

    // --- Faculty Change Password ---
    if ($action === 'change_faculty_password') {
        $currPass = $_POST['current_password'] ?? '';
        $newPass  = $_POST['new_password'] ?? '';
        $confPass = $_POST['confirm_password'] ?? '';

        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = :uid");
        $stmt->execute([':uid' => $faculty['user_id']]);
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
            $upd->execute([':h' => $newHash, ':uid' => $faculty['user_id']]);
            $flash = ['tab'=>'settings','msg'=>'Faculty password updated successfully. The new password is active immediately.','type'=>'success'];
        }
    }

    // --- Create Assignment ---
    if ($action === 'create_assignment') {
        $stmt = $pdo->prepare(
            "INSERT INTO assignments (section_id,subject_id,faculty_id,title,description,deadline,total_marks)
             VALUES (:sec,:sub,:fid,:title,:desc,:deadline,:marks)"
        );
        $stmt->execute([':sec'=>$activeSectionId,':sub'=>$activeSubjectId,':fid'=>$facultyId,':title'=>$_POST['title'],':desc'=>$_POST['description'],':deadline'=>$_POST['deadline'],':marks'=>(int)$_POST['total_marks']]);
        // Create placeholder submission rows for all students
        $assignId = $pdo->lastInsertId();
        foreach ($students as $st) {
            $pdo->prepare("INSERT IGNORE INTO assignment_submissions (assignment_id,student_id) VALUES (:aid,:sid)")->execute([':aid'=>$assignId,':sid'=>$st['id']]);
        }
        $flash = ['tab'=>'assignments','msg'=>'Assignment created.','type'=>'success'];
    }

    // --- Grade Submissions ---
    if ($action === 'grade_submissions') {
        $assignId = (int)$_POST['assignment_id'];
        foreach ($_POST['marks'] as $sid => $marks) {
            if ($marks === '') continue;
            $pdo->prepare("INSERT INTO assignment_submissions (assignment_id,student_id,marks_obtained) VALUES (:aid,:sid,:m) ON DUPLICATE KEY UPDATE marks_obtained=:m2")->execute([':aid'=>$assignId,':sid'=>$sid,':m'=>$marks,':m2'=>$marks]);
        }
        $flash = ['tab'=>'assignments','msg'=>'Marks saved.','type'=>'success'];
    }

    // --- Upload Study Material ---
    if ($action === 'upload_material') {
        $stmt = $pdo->prepare(
            "INSERT INTO study_materials (section_id,subject_id,faculty_id,title,description,material_url,material_type)
             VALUES (:sec,:sub,:fid,:title,:desc,:url,:type)"
        );
        $stmt->execute([':sec'=>$activeSectionId,':sub'=>$activeSubjectId,':fid'=>$facultyId,':title'=>$_POST['mat_title'],':desc'=>$_POST['mat_desc'],':url'=>$_POST['mat_url'],':type'=>$_POST['mat_type']]);
        $flash = ['tab'=>'materials','msg'=>'Material uploaded.','type'=>'success'];
    }

    // --- Post Notice ---
    if ($action === 'post_notice') {
        $noticeSec = empty($_POST['notice_section']) || $_POST['notice_section'] === 'all' ? null : (int)$_POST['notice_section'];
        $stmt = $pdo->prepare("INSERT INTO faculty_notices (faculty_id,section_id,title,body) VALUES (:fid,:sec,:title,:body)");
        $stmt->execute([':fid'=>$facultyId,':sec'=>$noticeSec,':title'=>$_POST['notice_title'],':body'=>$_POST['notice_body']]);
        $flash = ['tab'=>'notices','msg'=>'Notice posted.','type'=>'success'];
    }

    // --- Submit Leave Request ---
    if ($action === 'submit_leave') {
        $lType    = $_POST['leave_type'] ?? 'Casual';
        $fromDate = $_POST['from_date'] ?? '';
        $toDate   = $_POST['to_date'] ?? '';
        $reason   = trim($_POST['reason'] ?? '');

        // Prevent duplicate resubmission on refresh
        $chkDup = $pdo->prepare("SELECT id FROM leave_requests WHERE faculty_id = :fid AND leave_type = :type AND from_date = :from AND to_date = :to AND status = 'Pending' LIMIT 1");
        $chkDup->execute([':fid'=>$facultyId, ':type'=>$lType, ':from'=>$fromDate, ':to'=>$toDate]);
        if (!$chkDup->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO leave_requests (faculty_id,leave_type,from_date,to_date,reason) VALUES (:fid,:type,:from,:to,:reason)");
            $stmt->execute([':fid'=>$facultyId,':type'=>$lType,':from'=>$fromDate,':to'=>$toDate,':reason'=>$reason]);
            $flash = ['tab'=>'leave','msg'=>'Leave request submitted successfully. Visible in Admin Portal.','type'=>'success'];
        } else {
            $flash = ['tab'=>'leave','msg'=>'A duplicate leave request is already pending review.','type'=>'error'];
        }
    }

    // --- Update Profile ---
    if ($action === 'update_profile') {
        $stmt = $pdo->prepare("UPDATE faculty SET phone=:phone WHERE id=:fid");
        $stmt->execute([':phone'=>$_POST['phone'],':fid'=>$facultyId]);
        $flash = ['tab'=>'profile','msg'=>'Profile updated.','type'=>'success'];
        // Reload faculty
        $faculty = $pdo->prepare("SELECT f.*, u.is_active FROM faculty f LEFT JOIN users u ON f.user_id = u.id WHERE f.id = :id");
        $faculty->execute([':id'=>$facultyId]); $faculty = $faculty->fetch();
    }

    // --- Delete Study Material ---
    if ($action === 'delete_material') {
        $matId = (int)$_POST['mat_id'];
        $pdo->prepare("DELETE FROM study_materials WHERE id=:id AND faculty_id=:fid")->execute([':id'=>$matId,':fid'=>$facultyId]);
        $flash = ['tab'=>'materials','msg'=>'Material removed.','type'=>'success'];
    }
}

// ============================================================
// DASHBOARD DATA
// ============================================================
$totalSections  = count(array_unique(array_column($assignedCourses, 'section_id')));
$totalCourses   = count($assignedCourses);

// All students across all assigned sections
$allSectionIds = array_values(array_unique(array_column($assignedCourses, 'section_id')));
$totalStudentsAll = 0;
if ($allSectionIds) {
    $inClause = implode(',', array_fill(0, count($allSectionIds), '?'));
    $tsStmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE section_id IN ($inClause) AND status='Active'");
    $tsStmt->execute($allSectionIds);
    $totalStudentsAll = $tsStmt->fetchColumn();
}

// Today's attendance count for active section
$todaysAttCount = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE section_id=:sec AND attendance_date=:d");
$todaysAttCount->execute([':sec'=>$activeSectionId,':d'=>$today]);
$todaysAttCount = $todaysAttCount->fetchColumn();

// Pending tests (no results yet) for active section (+subject if specified)
$subClauseTest = $activeSubjectId > 0 ? "AND t.subject_id=:sub" : "";
$pendingParams = [':sec'=>$activeSectionId];
if ($activeSubjectId > 0) $pendingParams[':sub'] = $activeSubjectId;
$pendingTestsStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM tests t WHERE t.section_id=:sec $subClauseTest
     AND t.test_date <= CURDATE()
     AND NOT EXISTS (SELECT 1 FROM test_results tr WHERE tr.test_id=t.id AND tr.marks_obtained IS NOT NULL)"
);
$pendingTestsStmt->execute($pendingParams);
$pendingTestsCount = $pendingTestsStmt->fetchColumn();

// Next test across active section (+subject if specified)
$nextParams = [':sec'=>$activeSectionId];
if ($activeSubjectId > 0) $nextParams[':sub'] = $activeSubjectId;
$nextTestStmt = $pdo->prepare(
    "SELECT t.*, sub.name AS subject_name, s.name AS section_name
     FROM tests t JOIN subjects sub ON sub.id=t.subject_id JOIN sections s ON s.id=t.section_id
     WHERE t.section_id=:sec $subClauseTest AND t.test_date>=CURDATE()
     ORDER BY t.test_date LIMIT 1"
);
$nextTestStmt->execute($nextParams);
$nextTest = $nextTestStmt->fetch();

// Recent published results for dashboard
$pubParams = [':sec'=>$activeSectionId];
if ($activeSubjectId > 0) $pubParams[':sub'] = $activeSubjectId;
$publishedTestStmt = $pdo->prepare(
    "SELECT t.* FROM tests t
     WHERE t.section_id=:sec $subClauseTest
     AND EXISTS (SELECT 1 FROM test_results tr WHERE tr.test_id=t.id AND tr.marks_obtained IS NOT NULL)
     ORDER BY t.test_date DESC LIMIT 1"
);
$publishedTestStmt->execute($pubParams);
$publishedTest = $publishedTestStmt->fetch();

$recentResults = [];
if ($publishedTest) {
    $recentResultsStmt = $pdo->prepare(
        "SELECT s.roll_no, s.name, tr.marks_obtained, tr.grade, t.total_marks
         FROM test_results tr JOIN students s ON tr.student_id=s.id JOIN tests t ON tr.test_id=t.id
         WHERE tr.test_id=:tid AND tr.marks_obtained IS NOT NULL ORDER BY s.roll_no LIMIT 8"
    );
    $recentResultsStmt->execute([':tid'=>$publishedTest['id']]);
    $recentResults = $recentResultsStmt->fetchAll();
}

// Upcoming events
$upcomingEvents = $pdo->query("SELECT * FROM events WHERE event_date>=CURDATE() ORDER BY event_date LIMIT 4")->fetchAll();

// ============================================================
// SYLLABUS TAB DATA
// ============================================================
$sylQuery = $activeSubjectId > 0 
    ? "SELECT * FROM syllabus_progress WHERE section_id=:sec AND subject_id=:sub ORDER BY id"
    : "SELECT * FROM syllabus_progress WHERE section_id=:sec ORDER BY id";
$sylParams = [':sec'=>$activeSectionId];
if ($activeSubjectId > 0) $sylParams[':sub'] = $activeSubjectId;
$syllabusStmt = $pdo->prepare($sylQuery);
$syllabusStmt->execute($sylParams);
$syllabusRows = $syllabusStmt->fetchAll();
$sylCompleted = count(array_filter($syllabusRows, fn($r)=>$r['status']==='Completed'));
$sylTotal     = count($syllabusRows);

// ============================================================
// TEST SCHEDULE TAB DATA
// ============================================================
$pubTestQuery = $activeSubjectId > 0
    ? "SELECT * FROM tests WHERE section_id=:sec AND subject_id=:sub ORDER BY test_date"
    : "SELECT * FROM tests WHERE section_id=:sec ORDER BY test_date";
$pubTestParams = [':sec'=>$activeSectionId];
if ($activeSubjectId > 0) $pubTestParams[':sub'] = $activeSubjectId;
$pubTestsStmt = $pdo->prepare($pubTestQuery);
$pubTestsStmt->execute($pubTestParams);
$publishedTests = $pubTestsStmt->fetchAll();

// ============================================================
// ENTER RESULTS TAB DATA
// ============================================================
$allTestsQuery = $activeSubjectId > 0
    ? "SELECT t.*, COUNT(tr.id) AS graded_count FROM tests t LEFT JOIN test_results tr ON tr.test_id=t.id AND tr.marks_obtained IS NOT NULL WHERE t.section_id=:sec AND t.subject_id=:sub GROUP BY t.id ORDER BY t.test_date DESC"
    : "SELECT t.*, COUNT(tr.id) AS graded_count FROM tests t LEFT JOIN test_results tr ON tr.test_id=t.id AND tr.marks_obtained IS NOT NULL WHERE t.section_id=:sec GROUP BY t.id ORDER BY t.test_date DESC";
$allTestsParams = [':sec'=>$activeSectionId];
if ($activeSubjectId > 0) $allTestsParams[':sub'] = $activeSubjectId;
$allTestsStmt = $pdo->prepare($allTestsQuery);
$allTestsStmt->execute($allTestsParams);
$allTestsForResults = $allTestsStmt->fetchAll();

$selectedTestId = (int)($_GET['tid'] ?? ($allTestsForResults[0]['id'] ?? 0));
$selectedTest   = null;
$resultsEntry   = [];
if ($selectedTestId) {
    $stCheck = $pdo->prepare("SELECT * FROM tests WHERE id=:tid AND section_id=:sec"); $stCheck->execute([':tid'=>$selectedTestId,':sec'=>$activeSectionId]); $selectedTest=$stCheck->fetch();
    if ($selectedTest) {
        foreach ($students as $st) {
            $r=$pdo->prepare("SELECT marks_obtained,grade FROM test_results WHERE test_id=:tid AND student_id=:sid"); $r->execute([':tid'=>$selectedTestId,':sid'=>$st['id']]); $resultsEntry[$st['id']]=$r->fetch();
        }
    }
}

// ============================================================
// ASSIGNMENTS TAB DATA
// ============================================================
$asgnQuery = $activeSubjectId > 0
    ? "SELECT a.*, (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id=a.id AND s.marks_obtained IS NOT NULL) AS graded, (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id=a.id AND s.submitted_at IS NOT NULL) AS submitted FROM assignments a WHERE a.section_id=:sec AND a.subject_id=:sub ORDER BY a.created_at DESC"
    : "SELECT a.*, (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id=a.id AND s.marks_obtained IS NOT NULL) AS graded, (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id=a.id AND s.submitted_at IS NOT NULL) AS submitted FROM assignments a WHERE a.section_id=:sec ORDER BY a.created_at DESC";
$asgnParams = [':sec'=>$activeSectionId];
if ($activeSubjectId > 0) $asgnParams[':sub'] = $activeSubjectId;
$asgnStmt = $pdo->prepare($asgnQuery);
$asgnStmt->execute($asgnParams);
$assignmentsList = $asgnStmt->fetchAll();

$selectedAssignId = (int)($_GET['aid'] ?? 0);
$assignSubmissions = [];
$selectedAssign = null;
if ($selectedAssignId) {
    $saCheck = $pdo->prepare("SELECT * FROM assignments WHERE id=:aid AND section_id=:sec"); $saCheck->execute([':aid'=>$selectedAssignId,':sec'=>$activeSectionId]); $selectedAssign=$saCheck->fetch();
    if ($selectedAssign) {
        $assignSubmissions = $pdo->prepare(
            "SELECT st.roll_no, st.name, st.id AS student_id, asub.submitted_at, asub.marks_obtained, asub.grade, asub.feedback
             FROM students st LEFT JOIN assignment_submissions asub ON asub.student_id=st.id AND asub.assignment_id=:aid
             WHERE st.section_id=:sec ORDER BY st.roll_no"
        );
        $assignSubmissions->execute([':aid'=>$selectedAssignId,':sec'=>$activeSectionId]);
        $assignSubmissions = $assignSubmissions->fetchAll();
    }
}

// ============================================================
// GRADEBOOK TAB DATA
// ============================================================
$gbQuery = $activeSubjectId > 0
    ? "SELECT t.id, t.test_no, t.test_type, t.test_date, t.total_marks FROM tests t WHERE t.section_id=:sec AND t.subject_id=:sub AND EXISTS (SELECT 1 FROM test_results tr WHERE tr.test_id=t.id AND tr.marks_obtained IS NOT NULL) ORDER BY t.test_date"
    : "SELECT t.id, t.test_no, t.test_type, t.test_date, t.total_marks FROM tests t WHERE t.section_id=:sec AND EXISTS (SELECT 1 FROM test_results tr WHERE tr.test_id=t.id AND tr.marks_obtained IS NOT NULL) ORDER BY t.test_date";
$gbParams = [':sec'=>$activeSectionId];
if ($activeSubjectId > 0) $gbParams[':sub'] = $activeSubjectId;
$gbStmt = $pdo->prepare($gbQuery);
$gbStmt->execute($gbParams);
$gradebookTests = $gbStmt->fetchAll();

$gradebookData = [];
foreach ($students as $st) {
    $row = ['id'=>$st['id'],'roll_no'=>$st['roll_no'],'name'=>$st['name'],'scores'=>[],'total_got'=>0,'total_max'=>0];
    foreach ($gradebookTests as $gt) {
        $sr=$pdo->prepare("SELECT marks_obtained FROM test_results WHERE test_id=:tid AND student_id=:sid"); $sr->execute([':tid'=>$gt['id'],':sid'=>$st['id']]); $marks=$sr->fetchColumn();
        $row['scores'][$gt['id']] = $marks;
        if ($marks !== false && $marks !== null) { $row['total_got']+=$marks; $row['total_max']+=$gt['total_marks']; }
    }
    $row['pct'] = $row['total_max']>0 ? round($row['total_got']/$row['total_max']*100) : 0;
    if ($row['pct']>=90) $row['grade']='A+'; elseif($row['pct']>=80) $row['grade']='A'; elseif($row['pct']>=70) $row['grade']='B+'; elseif($row['pct']>=60) $row['grade']='B'; elseif($row['pct']>=50) $row['grade']='C'; else $row['grade']='F';
    $gradebookData[] = $row;
}
usort($gradebookData, fn($a,$b)=>$b['pct']-$a['pct']);

// ============================================================
// ATTENDANCE HISTORY DATA
// ============================================================
$attFromDate = $_GET['att_from'] ?? date('Y-m-01');
$attToDate   = $_GET['att_to']   ?? $today;
$attHistory = [];
foreach ($students as $st) {
    $ah=$pdo->prepare("SELECT SUM(status='Present') AS p, SUM(status='Absent') AS a, SUM(status='Late') AS l, SUM(status='Excused') AS e, COUNT(*) AS total FROM attendance WHERE student_id=:sid AND section_id=:sec AND attendance_date BETWEEN :f AND :t");
    $ah->execute([':sid'=>$st['id'],':sec'=>$activeSectionId,':f'=>$attFromDate,':t'=>$attToDate]);
    $row = $ah->fetch();
    $row['name']=$st['name']; $row['roll_no']=$st['roll_no'];
    $row['pct'] = $row['total']>0 ? round(($row['p']+$row['l'])/$row['total']*100) : 100;
    $attHistory[]=$row;
}

// ============================================================
// STUDY MATERIALS TAB DATA
// ============================================================
$matQuery = $activeSubjectId > 0
    ? "SELECT * FROM study_materials WHERE section_id=:sec AND subject_id=:sub ORDER BY created_at DESC"
    : "SELECT * FROM study_materials WHERE section_id=:sec ORDER BY created_at DESC";
$matParams = [':sec'=>$activeSectionId];
if ($activeSubjectId > 0) $matParams[':sub'] = $activeSubjectId;
$matStmt = $pdo->prepare($matQuery);
$matStmt->execute($matParams);
$materials = $matStmt->fetchAll();

// ============================================================
// NOTICES TAB DATA
// ============================================================
$facultyNotices = $pdo->prepare(
    "SELECT fn.*, s.name AS section_name FROM faculty_notices fn LEFT JOIN sections s ON s.id=fn.section_id
     WHERE fn.faculty_id=:fid ORDER BY fn.created_at DESC LIMIT 20"
);
$facultyNotices->execute([':fid'=>$facultyId]);
$facultyNotices = $facultyNotices->fetchAll();

// ============================================================
// LEAVE MANAGEMENT TAB DATA
// ============================================================
$leaveHistory = $pdo->prepare("SELECT * FROM leave_requests WHERE faculty_id=:fid ORDER BY applied_at DESC");
$leaveHistory->execute([':fid'=>$facultyId]);
$leaveHistory = $leaveHistory->fetchAll();

// ============================================================
// REPORTS TAB DATA
// ============================================================
// Attendance summary for report (current month)
$rptMonth = $_GET['rpt_month'] ?? date('Y-m');
$rptFrom  = $rptMonth.'-01';
$rptTo    = date('Y-m-t', strtotime($rptFrom));
$attReport = [];
foreach ($students as $st) {
    $ar=$pdo->prepare("SELECT SUM(status='Present') AS p, SUM(status='Absent') AS a, SUM(status='Late') AS l, COUNT(*) AS total FROM attendance WHERE student_id=:sid AND section_id=:sec AND attendance_date BETWEEN :f AND :t");
    $ar->execute([':sid'=>$st['id'],':sec'=>$activeSectionId,':f'=>$rptFrom,':t'=>$rptTo]);
    $row=$ar->fetch(); $row['name']=$st['name']; $row['roll_no']=$st['roll_no'];
    $row['pct']=$row['total']>0?round(($row['p']+$row['l'])/$row['total']*100):100;
    $attReport[]=$row;
}

// Performance summary — FIXED HY093 parameter binding
$perfSubClause = $activeSubjectId > 0 ? "AND t.subject_id=:sub " : "";
$perfQuery = "SELECT st.roll_no, st.name, ROUND(AVG(tr.marks_obtained/t.total_marks*100)) AS avg_pct,
     COUNT(tr.id) AS tests_taken, SUM(tr.marks_obtained) AS total_got, SUM(t.total_marks) AS total_max
     FROM students st
     LEFT JOIN test_results tr ON tr.student_id=st.id
     LEFT JOIN tests t ON t.id=tr.test_id AND t.section_id=:sec $perfSubClause
     WHERE st.section_id=:sec_where
     GROUP BY st.id ORDER BY avg_pct DESC";
$perfParams = [':sec'=>$activeSectionId, ':sec_where'=>$activeSectionId];
if ($activeSubjectId > 0) $perfParams[':sub'] = $activeSubjectId;
$perfReport = $pdo->prepare($perfQuery);
$perfReport->execute($perfParams);
$perfReport = $perfReport->fetchAll();

// Avatar initials
$nameParts = explode(' ', $faculty['name']);
$initials  = strtoupper(substr($nameParts[0]??'F',0,1).(isset($nameParts[1])?substr($nameParts[1],0,1):''));

// Active tab from flash or default
$activeTab = $flash['tab'] ?? ($_GET['tab'] ?? 'dashboard');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Horizon Intermediate College — Faculty Portal</title>
<meta name="description" content="Faculty portal for Horizon Intermediate College — manage attendance, results, assignments, and course materials.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500;600&display=swap" rel="stylesheet">
<style>
/* ============================================================
   DESIGN SYSTEM — mirrors admin.php exactly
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
  background:
    radial-gradient(ellipse 80% 60% at 15% 10%,#0d3a6e 0%,transparent 50%),
    radial-gradient(ellipse 60% 50% at 85% 20%,#0a4a5a 0%,transparent 45%),
    radial-gradient(ellipse 70% 55% at 50% 85%,#163050 0%,transparent 50%),
    radial-gradient(ellipse 50% 40% at 90% 75%,#0a2a40 0%,transparent 40%),
    radial-gradient(ellipse 55% 45% at 5% 65%,#0a3344 0%,transparent 45%),
    linear-gradient(160deg,#050c1a 0%,#071320 40%,#080f1e 70%,#040a16 100%);
  background-attachment:fixed;
  color:var(--ink);
  -webkit-font-smoothing:antialiased;
}
button,input,select,textarea{font-family:inherit;}

/* ---- Layout ---- */
.app{display:flex;min-height:100vh;}
.sidebar{width:268px;background:linear-gradient(180deg,var(--navy) 0%,var(--navy-deep) 100%);color:#EDEFF5;display:flex;flex-direction:column;flex-shrink:0;position:fixed;top:0;left:0;bottom:0;transition:transform .25s ease;z-index:40;border-right:1px solid rgba(201,162,75,0.18);box-shadow:4px 0 28px rgba(0,0,0,0.4);}
.brand{display:flex;align-items:center;gap:12px;padding:24px 20px 20px;border-bottom:1px solid rgba(255,255,255,0.08);}
.brand a{display:flex;align-items:center;gap:12px;text-decoration:none;color:inherit;}
.seal{width:40px;height:40px;flex-shrink:0;}
.brand-text h1{font-family:'Lora',serif;font-size:14.5px;font-weight:600;line-height:1.25;}
.brand-text p{font-size:10.5px;color:var(--gold-soft);letter-spacing:1.4px;text-transform:uppercase;margin-top:3px;}
nav{padding:14px 12px;display:flex;flex-direction:column;gap:2px;flex:1;overflow-y:auto;}
nav::-webkit-scrollbar{width:4px;}
nav::-webkit-scrollbar-thumb{background:rgba(255,255,255,0.1);border-radius:2px;}
.nav-btn{display:flex;align-items:center;gap:11px;padding:10px 13px;border-radius:8px;background:none;border:none;color:#C7CCDA;font-size:13.5px;font-weight:500;text-align:left;cursor:pointer;transition:background .15s ease,color .15s ease;width:100%;}
.nav-btn svg{width:17px;height:17px;flex-shrink:0;opacity:.8;}
.nav-btn:hover{background:rgba(255,255,255,0.06);color:#fff;}
.nav-btn.active{background:rgba(201,162,75,0.16);color:#fff;}
.nav-btn.active svg{opacity:1;color:var(--gold);}
.nav-divider{font-size:10px;letter-spacing:1.5px;text-transform:uppercase;color:#7B84A0;padding:14px 13px 5px;}
.home-link{display:flex;align-items:center;gap:11px;padding:10px 13px;border-radius:8px;color:#C7CCDA;font-size:13px;font-weight:500;text-decoration:none;border:1px solid rgba(255,255,255,0.12);margin:0 12px 6px;}
.home-link:hover{background:rgba(255,255,255,0.06);color:#fff;}
.sidebar-footer{padding:0;border-top:1px solid rgba(255,255,255,0.08);flex-shrink:0;}
.avatar{width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,#DDBB70 0%,var(--gold) 100%);color:var(--navy-deep);display:flex;align-items:center;justify-content:center;font-family:'Lora',serif;font-weight:700;font-size:13px;flex-shrink:0;transition:box-shadow .2s;}
.profile-footer-btn{display:flex;align-items:center;gap:10px;width:100%;padding:14px 18px 20px;background:none;border:none;cursor:pointer;text-align:left;transition:background .18s ease;position:relative;}
.profile-footer-btn:hover{background:rgba(255,255,255,0.06);}
.profile-footer-btn:hover .avatar{box-shadow:0 0 0 2px rgba(201,162,75,0.5);}
.profile-footer-btn.active{background:rgba(201,162,75,0.14);}
.profile-footer-btn.active .avatar{box-shadow:0 0 0 2px var(--gold);}
.profile-footer-btn .who{line-height:1.3;min-width:0;flex:1;}
.profile-footer-btn .who .name{font-size:13px;font-weight:600;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.profile-footer-btn .who .role{font-size:11px;color:#9CA3B8;}
.profile-footer-btn .pfb-chevron{width:16px;height:16px;flex-shrink:0;color:var(--slate);transition:color .15s,transform .2s;opacity:.7;}
.profile-footer-btn:hover .pfb-chevron{color:var(--gold);opacity:1;transform:translateX(2px);}
.profile-footer-btn.active .pfb-chevron{color:var(--gold);opacity:1;}

/* ---- Content ---- */
.content{flex:1;margin-left:268px;min-height:100vh;display:flex;flex-direction:column;}
.topbar{background:rgba(14,26,53,0.82);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px);border-bottom:1px solid rgba(201,162,75,0.18);padding:18px 32px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:20;gap:14px;flex-wrap:wrap;}
.topbar-left{display:flex;align-items:center;gap:13px;}
.hamburger{display:none;width:34px;height:34px;border-radius:8px;border:1px solid var(--line);background:var(--paper);align-items:center;justify-content:center;cursor:pointer;flex-shrink:0;}
.hamburger span{display:block;width:15px;height:2px;background:var(--ink);position:relative;}
.hamburger span::before,.hamburger span::after{content:'';position:absolute;left:0;width:15px;height:2px;background:var(--ink);}
.hamburger span::before{top:-5px;}
.hamburger span::after{top:5px;}
.page-title{font-family:'Lora',serif;font-size:21px;font-weight:600;}
.page-sub{font-size:13px;color:var(--slate);margin-top:2px;}
.topbar-right{display:flex;align-items:center;gap:10px;}
.term-chip{background:rgba(201,162,75,0.12);border:1px solid var(--line);border-radius:20px;padding:6px 14px;font-size:12px;font-weight:700;color:var(--gold-soft);font-family:'IBM Plex Mono',monospace;white-space:nowrap;}
.course-badge{background:rgba(93,186,141,0.14);border:1px solid rgba(93,186,141,0.3);border-radius:20px;padding:6px 13px;font-size:11.5px;font-weight:600;color:var(--success);white-space:nowrap;}

/* ---- Tabs ---- */
.tab{display:none;padding:28px 32px 60px;}
.tab.active{display:block;}

/* ---- Cards ---- */
.card{background:var(--glass-bg);border:1px solid var(--glass-border);border-radius:14px;padding:20px;box-shadow:var(--glass-shadow);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);transition:transform .18s ease,box-shadow .18s ease,border-color .18s ease;}
.card:hover{transform:translateY(-2px);box-shadow:0 16px 40px rgba(0,0,0,0.5),0 0 0 1px rgba(201,162,75,0.22);border-color:rgba(201,162,75,0.32);}
.table-card{padding:0;overflow-x:auto;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.12);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);box-shadow:0 8px 28px rgba(0,0,0,0.32);}
.table-card:hover{transform:none;}

/* ---- Stat Cards ---- */
.grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;}
@media(max-width:1100px){.grid{grid-template-columns:repeat(2,1fr);}}
@media(max-width:580px){.grid{grid-template-columns:1fr;}}
.stat-card{position:relative;overflow:hidden;border-left:3px solid var(--gold);background:linear-gradient(135deg,rgba(201,162,75,0.10) 0%,rgba(255,255,255,0.04) 100%);}
.stat-card::before{content:'';position:absolute;inset:0;background:radial-gradient(circle at 10% 50%,rgba(201,162,75,0.12) 0%,transparent 65%);pointer-events:none;}
.stat-card .stat-label{font-size:11.5px;letter-spacing:1px;text-transform:uppercase;color:#8FA0C0;font-weight:700;}
.stat-card .stat-value{font-family:'Lora',serif;font-size:32px;font-weight:700;margin-top:10px;color:#fff;text-shadow:0 0 20px rgba(201,162,75,0.35);}
.stat-card .stat-foot{font-size:13px;color:var(--slate);margin-top:7px;}
.stat-card .stat-tag{display:inline-block;font-size:10.5px;font-weight:700;padding:3px 9px;border-radius:12px;margin-top:9px;}
.stat-card .stat-tag.good{background:var(--success-soft);color:var(--success);}
.stat-card .stat-tag.warn{background:var(--alert-soft);color:var(--alert);}

/* ---- Section headings ---- */
.section-heading{font-family:'Lora',serif;font-size:16px;font-weight:600;margin:28px 0 12px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;}
.section-heading span.count{font-family:'IBM Plex Mono',monospace;font-size:11.5px;color:var(--slate);font-weight:500;}
.section-heading:first-child{margin-top:0;}

/* ---- Two-col layout ---- */
.two-col{display:grid;grid-template-columns:1.4fr 1fr;gap:18px;}
@media(max-width:900px){.two-col{grid-template-columns:1fr;}}
.three-col{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;}
@media(max-width:900px){.three-col{grid-template-columns:1fr 1fr;}}
@media(max-width:580px){.three-col{grid-template-columns:1fr;}}

/* ---- Tables ---- */
table{width:100%;border-collapse:collapse;}
th{text-align:left;font-size:11.5px;letter-spacing:.7px;text-transform:uppercase;color:var(--slate);font-weight:700;padding:12px 14px;border-bottom:1px solid var(--line);white-space:nowrap;}
td{padding:12px 14px;font-size:14px;border-bottom:1px solid var(--line);vertical-align:middle;}
tr:last-child td{border-bottom:none;}
tr:hover td{background:rgba(255,255,255,0.02);}
.empty-row td{text-align:center;color:var(--slate);padding:28px 14px;font-size:13px;}

/* ---- Pills ---- */
.pill{display:inline-block;font-size:11px;font-weight:700;padding:3px 10px;border-radius:20px;white-space:nowrap;}
.pill.good{background:var(--success-soft);color:var(--success);}
.pill.warn{background:var(--alert-soft);color:var(--alert);}
.pill.info{background:#E3EEF8;color:#2A5D8C;}
.pill.neutral{background:rgba(255,255,255,0.08);color:var(--slate);}
.pill.pending{background:var(--warn-soft);color:var(--warn);}
.pill.quiz{background:#EDE7F6;color:#5C4B99;}
.pill.midterm{background:#FFF2DE;color:#946C1F;}
.pill.final{background:var(--alert-soft);color:var(--alert);}
.pill.sick{background:#F3E5E5;color:#A04040;}
.pill.casual{background:#E3EEF8;color:#2A5D8C;}
.pill.emergency{background:var(--alert-soft);color:var(--alert);}
.pill.other{background:rgba(255,255,255,0.08);color:var(--slate);}
.pill-row{display:flex;flex-wrap:wrap;gap:5px;}

/* ---- Mono ---- */
.mono{font-family:'IBM Plex Mono',monospace;font-size:13px;}

/* ---- Buttons ---- */
.btn-mini{padding:6px 12px;border-radius:7px;border:1px solid var(--line);background:rgba(255,255,255,0.06);font-size:12px;font-weight:600;color:var(--ink);cursor:pointer;transition:all .15s;}
.btn-mini:hover{background:rgba(255,255,255,0.12);}
.btn-mini.primary{background:var(--navy);border-color:var(--gold);color:#fff;}
.btn-mini.primary:hover{background:var(--gold);color:var(--navy-deep);}
.btn-mini.danger{color:var(--alert);border-color:rgba(226,131,152,0.3);}
.btn-mini.danger:hover{background:var(--alert-soft);}
.add-btn{padding:11px 18px;border-radius:8px;border:none;background:var(--gold);color:var(--navy-deep);font-weight:700;font-size:14px;cursor:pointer;display:inline-flex;align-items:center;gap:8px;transition:background .15s;}
.add-btn:hover{background:#D9B76A;}
.actions-cell{display:flex;gap:6px;flex-wrap:wrap;}

/* ---- Forms ---- */
.form-panel{display:flex;flex-direction:column;gap:13px;}
.field{display:flex;flex-direction:column;gap:5px;}
.field label{font-size:11.5px;font-weight:700;color:#8FA0C0;text-transform:uppercase;letter-spacing:.6px;}
.field input,.field select,.field textarea{padding:10px 12px;border:1px solid var(--line);border-radius:8px;font-size:13.5px;background:rgba(0,0,0,0.3);color:var(--ink);}
.field input:focus,.field select:focus,.field textarea:focus{outline:2px solid var(--gold);outline-offset:1px;border-color:var(--gold);}
.field input::placeholder,.field textarea::placeholder{color:rgba(143,172,200,0.5);}
.field textarea{resize:vertical;min-height:80px;}
.field-row{display:grid;grid-template-columns:1fr 1fr;gap:13px;}
@media(max-width:540px){.field-row{grid-template-columns:1fr;}}
.submit-btn{align-self:flex-start;padding:11px 20px;border-radius:8px;border:none;background:var(--gold);color:var(--navy-deep);font-weight:700;font-size:13.5px;cursor:pointer;transition:background .15s;}
.submit-btn:hover{background:#D9B76A;}
.form-hint{font-size:11px;color:var(--slate);}

/* ---- Attendance toggles ---- */
.att-group{display:inline-flex;border:1px solid var(--line);border-radius:8px;overflow:hidden;}
.att-group button{padding:5px 11px;border:none;background:rgba(0,0,0,0.2);font-size:11px;font-weight:700;cursor:pointer;color:var(--slate);transition:background .12s,color .12s;}
.att-group button.on-P{background:var(--success-soft)!important;color:var(--success)!important;}
.att-group button.on-A{background:var(--alert-soft)!important;color:var(--alert)!important;}
.att-group button.on-L{background:var(--warn-soft)!important;color:var(--warn)!important;}
.att-group button.on-E{background:rgba(139,92,246,0.18)!important;color:#a78bfa!important;}
.att-group button:hover{background:rgba(255,255,255,0.08);color:#fff;}

/* ---- Syll items / list items ---- */
.list-item{border:1px solid var(--line);border-radius:9px;padding:13px 15px;margin-bottom:8px;display:flex;justify-content:space-between;align-items:center;gap:12px;background:rgba(255,255,255,0.03);transition:border-color .15s;}
.list-item:last-child{margin-bottom:0;}
.list-item:hover{border-color:rgba(201,162,75,0.35);}
.list-item .li-title{font-size:14px;font-weight:600;}
.list-item .li-sub{font-size:12px;color:var(--slate);margin-top:3px;}

/* ---- Progress bar ---- */
.progress-bar{height:6px;background:rgba(255,255,255,0.1);border-radius:3px;overflow:hidden;margin-top:8px;}
.progress-bar-fill{height:100%;background:linear-gradient(90deg,var(--gold),#E9D9AE);border-radius:3px;transition:width .4s ease;}

/* ---- Course cards ---- */
.course-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:16px;}
.course-card{background:rgba(255,255,255,0.04);border:2px solid rgba(201,162,75,0.2);border-radius:12px;padding:22px;cursor:pointer;text-decoration:none;display:flex;flex-direction:column;gap:9px;transition:all .2s;}
.course-card:hover{border-color:var(--gold);transform:translateY(-4px);box-shadow:0 12px 36px rgba(201,162,75,0.22);background:rgba(201,162,75,0.06);}
.course-card.active-course{border-color:var(--gold);background:rgba(201,162,75,0.1);box-shadow:0 0 0 1px var(--gold);}
.course-card .cc-subj{font-family:'Lora',serif;font-size:18px;font-weight:700;color:#fff;}
.course-card .cc-sec{font-size:13px;color:var(--slate);margin-top:2px;}
.course-card .cc-foot{display:flex;justify-content:space-between;align-items:center;margin-top:10px;padding-top:10px;border-top:1px solid rgba(255,255,255,0.08);}
.course-card .cc-count{font-size:12.5px;color:var(--gold);font-weight:700;}

/* ---- Search bar ---- */
.search-bar{display:flex;gap:10px;margin-bottom:14px;align-items:center;}
.search-input{flex:1;padding:9px 14px 9px 36px;border:1px solid var(--line);border-radius:8px;background:rgba(0,0,0,0.25);color:var(--ink);font-size:13.5px;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%238facc8' stroke-width='2'%3E%3Ccircle cx='11' cy='11' r='8'/%3E%3Cpath d='M21 21l-4.35-4.35'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:10px center;background-size:16px;}
.search-input:focus{outline:2px solid var(--gold);border-color:var(--gold);}

/* ---- Profile card ---- */
.profile-header{display:flex;align-items:center;gap:20px;margin-bottom:22px;}
.profile-avatar{width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,#DDBB70,var(--gold));color:var(--navy-deep);display:flex;align-items:center;justify-content:center;font-family:'Lora',serif;font-weight:700;font-size:26px;flex-shrink:0;box-shadow:0 0 0 4px rgba(201,162,75,0.25);}
.profile-info h2{font-family:'Lora',serif;font-size:22px;font-weight:700;}
.profile-info p{font-size:13px;color:var(--slate);margin-top:4px;}
.info-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
@media(max-width:600px){.info-grid{grid-template-columns:1fr;}}
.info-field{background:rgba(255,255,255,0.04);border:1px solid var(--line);border-radius:9px;padding:13px 15px;}
.info-field .if-label{font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:#8FA0C0;}
.info-field .if-value{font-size:15px;font-weight:600;color:#fff;margin-top:4px;}
.info-field .if-note{font-size:11px;color:var(--slate);margin-top:3px;}

/* ---- Toast ---- */
.toast{position:fixed;bottom:24px;left:50%;transform:translateX(-50%) translateY(20px);background:var(--navy-deep);color:#fff;padding:12px 20px;border-radius:9px;font-size:13px;font-weight:600;opacity:0;pointer-events:none;transition:all .25s ease;z-index:70;border:1px solid var(--line);}
.toast.show{opacity:1;transform:translateX(-50%) translateY(0);}
.toast.success{border-color:rgba(93,186,141,0.5);background:#0d2a1e;}
.toast.error{border-color:rgba(226,131,152,0.5);background:#2a0d1a;}

/* ---- Modal ---- */
.overlay{display:none;position:fixed;inset:0;background:rgba(15,24,48,.55);z-index:60;align-items:center;justify-content:center;padding:20px;}
.overlay.open{display:flex;}
.modal{background:var(--paper);border:1px solid var(--glass-border);border-radius:14px;width:100%;max-width:540px;max-height:90vh;overflow-y:auto;padding:26px;}
.modal-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:18px;}
.modal-head h3{font-family:'Lora',serif;font-size:18px;font-weight:600;}
.modal-close{width:30px;height:30px;border-radius:8px;border:1px solid var(--line);background:transparent;cursor:pointer;font-size:15px;color:var(--slate);}
.modal-close:hover{background:var(--glass-bg);}

/* ---- Side overlay (hamburger) ---- */
.side-overlay{display:none;position:fixed;inset:0;background:rgba(15,24,48,.45);z-index:30;}

/* ---- Responsive ---- */
@media(max-width:900px){
  .sidebar{transform:translateX(-100%);}
  .sidebar.open{transform:translateX(0);}
  .content{margin-left:0;}
  .hamburger{display:flex;}
  .side-overlay.open{display:block;}
  .topbar{padding:14px 18px;}
  .tab{padding:20px 18px 50px;}
}

/* ---- Flash message bar ---- */
.flash-bar{padding:11px 16px;border-radius:9px;font-size:13px;font-weight:600;margin-bottom:16px;display:flex;align-items:center;gap:10px;}
.flash-bar.success{background:var(--success-soft);color:var(--success);border:1px solid rgba(93,186,141,0.3);}
.flash-bar.error{background:var(--alert-soft);color:var(--alert);border:1px solid rgba(226,131,152,0.3);}

/* ---- Sub-tabs ---- */
.sub-tab-bar{display:flex;gap:6px;margin-bottom:20px;flex-wrap:wrap;}
.sub-tab-btn{padding:7px 16px;border-radius:20px;border:1px solid var(--line);background:rgba(255,255,255,0.04);font-size:12.5px;font-weight:600;color:var(--slate);cursor:pointer;transition:all .15s;}
.sub-tab-btn:hover,.sub-tab-btn.active{border-color:var(--gold);background:rgba(201,162,75,0.14);color:var(--gold);}
.sub-tab-panel{display:none;}
.sub-tab-panel.active{display:block;}

/* ---- Gradebook ---- */
.gradebook-wrap{overflow-x:auto;}
.grade-A\\+{color:#5dba8d;font-weight:700;}
.grade-A{color:#5dba8d;font-weight:700;}
.grade-B\\+{color:#8facc8;font-weight:700;}
.grade-B{color:#8facc8;font-weight:700;}
.grade-C{color:var(--warn);font-weight:700;}
.grade-F{color:var(--alert);font-weight:700;}

/* ---- Report print ---- */
@media print{
  .sidebar,.topbar,.hamburger,.side-overlay,.toast,.no-print{display:none!important;}
  .content{margin-left:0!important;}
  .tab{display:block!important;padding:10px;}
  body{background:white!important;color:black!important;}
  .card,.table-card{box-shadow:none!important;border:1px solid #ccc!important;background:white!important;}
  th,td{color:black!important;}
}

/* ---- Pct coloring ---- */
.pct-high{color:var(--success);}
.pct-mid{color:var(--warn);}
.pct-low{color:var(--alert);}

/* ---- Material type icons ---- */
.mat-icon{display:inline-flex;width:36px;height:36px;border-radius:9px;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;margin-right:12px;}
.mat-icon.Link{background:rgba(42,93,140,0.2);}
.mat-icon.PDF{background:rgba(226,131,152,0.2);}
.mat-icon.Notes{background:rgba(93,186,141,0.16);}
.mat-icon.Presentation{background:rgba(226,164,75,0.18);}
.mat-icon.Other{background:rgba(255,255,255,0.08);}

/* ---- Assignment card ---- */
.assign-card{background:rgba(255,255,255,0.04);border:1px solid var(--line);border-radius:10px;padding:16px 18px;cursor:pointer;transition:all .15s;display:flex;justify-content:space-between;align-items:center;gap:14px;}
.assign-card:hover{border-color:var(--gold);background:rgba(201,162,75,0.07);}
.assign-card.selected-card{border-color:var(--gold);background:rgba(201,162,75,0.1);box-shadow:0 0 0 1px rgba(201,162,75,0.4);}
.assign-title{font-size:14.5px;font-weight:600;}
.assign-meta{font-size:12px;color:var(--slate);margin-top:3px;}
</style>
</head>
<body>
<div class="app">

<!-- ============================================================
     SIDEBAR
     ============================================================ -->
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
        <p>Faculty Portal</p>
      </div>
    </a>
  </div>

  <nav id="nav">
    <a class="home-link" href="index.php">&#8592; Back to Main Site</a>

    <div class="nav-divider">Overview</div>
    <button class="nav-btn" data-tab="dashboard" data-title="Dashboard" data-sub="Your overview for <?= htmlspecialchars($activeCourse['subject_name']??'') ?> · <?= htmlspecialchars($activeCourse['section_name']??'') ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
      Dashboard
    </button>

    <div class="nav-divider">Class Management</div>
    <button class="nav-btn" data-tab="courses" data-title="My Courses" data-sub="All sections and subjects assigned to you">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
      My Courses
    </button>
    <button class="nav-btn" data-tab="students" data-title="Students" data-sub="Students enrolled in your active course">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12v5c0 1.5 3 3 6 3s6-1.5 6-3v-5"/></svg>
      Students
    </button>
    <button class="nav-btn" data-tab="attendance" data-title="Attendance" data-sub="Mark and review class attendance">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
      Attendance
    </button>
    <button class="nav-btn" data-tab="syllabus" data-title="Syllabus" data-sub="Publish and track syllabus coverage">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
      Syllabus
    </button>

    <div class="nav-divider">Assessments</div>
    <button class="nav-btn" data-tab="testschedule" data-title="Test Schedule" data-sub="Schedule and publish class tests">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M3 9h18M8 2v4M16 2v4"/></svg>
      Test Schedule
    </button>
    <button class="nav-btn" data-tab="results" data-title="Enter Results" data-sub="Add or update marks for any test">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 2h6l5 5v13a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2z"/><path d="M9 13l2 2 4-4"/></svg>
      Enter Results
    </button>
    <button class="nav-btn" data-tab="assignments" data-title="Assignments" data-sub="Create assignments and grade submissions">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
      Assignments
    </button>
    <button class="nav-btn" data-tab="gradebook" data-title="Gradebook" data-sub="Student marks, totals, and grades">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
      Gradebook
    </button>

    <div class="nav-divider">Resources</div>
    <button class="nav-btn" data-tab="materials" data-title="Study Materials" data-sub="Upload and share notes, links, and resources">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
      Study Materials
    </button>

    <div class="nav-divider">Communication</div>
    <button class="nav-btn" data-tab="notices" data-title="Notices & Announcements" data-sub="Post and view class notices">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
      Notices
    </button>
    <button class="nav-btn" data-tab="activities" data-title="Extra-Curricular Activities" data-sub="Supervised activities and co-curricular schedule">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><polygon points="12 6 15 11 20 11 16 14 18 19 12 16 6 19 8 14 4 11 9 11 12 6"/></svg>
      Activities &amp; Events
    </button>

    <div class="nav-divider">Requests</div>
    <button class="nav-btn" data-tab="leave" data-title="Leave Management" data-sub="Submit leave requests and view history">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><path d="M8 14h.01M12 14h.01M8 18h.01"/></svg>
      Leave Management
    </button>

    <div class="nav-divider">Analytics</div>
    <button class="nav-btn" data-tab="reports" data-title="Reports" data-sub="Attendance, performance, and marks reports">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 3v18h18"/><path d="M18.7 8l-5.1 5.2-2.8-2.7L7 14.3"/></svg>
      Reports
    </button>

    <div class="nav-divider">Account &amp; Security</div>
    <button class="nav-btn" data-tab="settings" data-title="Settings &amp; Change Password" data-sub="Update your faculty account password">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
      Settings → Password
    </button>
    <a class="nav-btn" href="faculty.php?action=logout" style="text-decoration:none;color:#ff9b9b;">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      Log Out
    </a>
  </nav>

  <div class="sidebar-footer">
    <button class="profile-footer-btn" id="profileFooterBtn"
            title="View &amp; edit your profile"
            aria-label="Open faculty profile">
      <div class="avatar"><?= $initials ?></div>
      <div class="who">
        <div class="name"><?= htmlspecialchars($faculty['name']) ?></div>
        <div class="role">Faculty · F-<?= sprintf('%03d', $faculty['id']) ?></div>
      </div>
      <svg class="pfb-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M9 18l6-6-6-6"/>
      </svg>
    </button>
  </div>
</aside>

<div class="side-overlay" id="sideOverlay"></div>

<!-- ============================================================
     MAIN CONTENT
     ============================================================ -->
<main class="content">
  <header class="topbar">
    <div class="topbar-left">
      <button class="hamburger" id="hamburger"><span></span></button>
      <div>
        <div class="page-title" id="pageTitle">Dashboard</div>
        <div class="page-sub" id="pageSub"><?= htmlspecialchars(($activeCourse['subject_name']??'').' · '.($activeCourse['section_name']??'')) ?></div>
      </div>
    </div>
    <div class="topbar-right">
      <form method="get" action="faculty.php" style="display:inline-flex;align-items:center;gap:6px;margin-right:8px;">
        <span style="font-size:11px;color:var(--gold-soft);font-weight:700;letter-spacing:0.8px;text-transform:uppercase;">Teacher:</span>
        <select name="fid" onchange="this.form.submit()" style="background:var(--paper);color:var(--ink);border:1px solid var(--glass-border);padding:5px 10px;border-radius:8px;font-size:12.5px;font-weight:600;cursor:pointer;outline:none;">
          <?php foreach ($allFacultyList as $fOpt): ?>
            <option value="<?= $fOpt['id'] ?>" <?= $fOpt['id'] == $facultyId ? 'selected' : '' ?>>
              <?= htmlspecialchars($fOpt['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </form>
      <a href="faculty.php?action=switch_faculty" class="btn-mini" style="text-decoration:none;padding:5px 10px;font-size:11.5px;border-radius:6px;background:rgba(255,255,255,0.06);color:var(--slate);border:1px solid var(--line);margin-right:6px;" title="Switch teacher / Logout">Switch</a>
      <?php if ($activeCourse): ?>
      <span class="course-badge"><?= htmlspecialchars($activeCourse['class_year'].' · '.$activeCourse['group_name']) ?></span>
      <?php endif; ?>
      <span class="term-chip">SESSION 2025–27 · PART II</span>
    </div>
  </header>

  <?php if ($flash): ?>
  <div id="flashData" data-tab="<?= htmlspecialchars($flash['tab']) ?>" data-msg="<?= htmlspecialchars($flash['msg']) ?>" data-type="<?= htmlspecialchars($flash['type']) ?>"></div>
  <?php endif; ?>

  <!-- ===================== DASHBOARD ===================== -->
  <section class="tab" id="dashboard">
    <?php if ($flash && $flash['tab']==='dashboard'): ?>
    <div class="flash-bar <?= $flash['type'] ?>"><?= htmlspecialchars($flash['msg']) ?></div>
    <?php endif; ?>

    <div class="grid">
      <div class="card stat-card">
        <div class="stat-label">Assigned Courses</div>
        <div class="stat-value"><?= $totalCourses ?></div>
        <div class="stat-foot"><?= $totalSections ?> section<?= $totalSections!=1?'s':'' ?> this session</div>
      </div>
      <div class="card stat-card">
        <div class="stat-label">Total Students</div>
        <div class="stat-value"><?= $totalStudentsAll ?></div>
        <div class="stat-foot">Across all your sections</div>
      </div>
      <div class="card stat-card">
        <div class="stat-label">Today's Attendance</div>
        <div class="stat-value"><?= $todaysAttCount >= $classStrength && $classStrength > 0 ? 'Done' : ($classStrength==0?'—':'Pending') ?></div>
        <div class="stat-foot"><?= $todaysAttCount ?> / <?= $classStrength ?> marked · <?= date('M j') ?></div>
        <span class="stat-tag <?= $todaysAttCount>=$classStrength&&$classStrength>0?'good':'warn' ?>"><?= $todaysAttCount>=$classStrength&&$classStrength>0?'Complete':'Action needed' ?></span>
      </div>
      <div class="card stat-card">
        <div class="stat-label">Pending Results</div>
        <div class="stat-value"><?= $pendingTestsCount ?></div>
        <div class="stat-foot"><?= $pendingTestsCount>0?'Tests awaiting marks':'All caught up' ?></div>
        <?php if ($pendingTestsCount>0): ?><span class="stat-tag warn">Enter marks</span><?php endif; ?>
      </div>
    </div>

    <div class="two-col" style="margin-top:24px;">
      <div>
        <div class="section-heading">Recently Published Results <span class="count"><?= $publishedTest ? 'Test '.htmlspecialchars($publishedTest['test_no']??'—').' · '.$activeCourse['subject_name'] : 'None yet' ?></span></div>
        <div class="card table-card">
          <table>
            <thead><tr><th>Roll No.</th><th>Student</th><th>Marks</th><th>Grade</th></tr></thead>
            <tbody>
            <?php if ($recentResults): foreach($recentResults as $r): ?>
            <tr>
              <td class="mono"><?= htmlspecialchars($r['roll_no']) ?></td>
              <td><?= htmlspecialchars($r['name']) ?></td>
              <td class="mono"><?= (int)$r['marks_obtained'] ?> / <?= $r['total_marks'] ?></td>
              <td><span class="pill <?= $r['grade']>='B'?'good':($r['grade']=='F'?'warn':'neutral') ?>"><?= htmlspecialchars($r['grade']) ?></span></td>
            </tr>
            <?php endforeach; else: ?>
            <tr class="empty-row"><td colspan="4">No published results yet for this course.</td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="section-heading">Upcoming Events <span class="count">College Calendar</span></div>
        <div class="card table-card">
          <table>
            <thead><tr><th>Event</th><th>Date</th><th>Type</th></tr></thead>
            <tbody>
            <?php if ($upcomingEvents): foreach($upcomingEvents as $ev): ?>
            <tr>
              <td><?= htmlspecialchars($ev['title']) ?></td>
              <td class="mono"><?= date('M j, Y', strtotime($ev['event_date'])) ?></td>
              <td><span class="pill <?= $ev['category']==='Academic'?'info':($ev['category']==='Notice'?'warn':'neutral') ?>"><?= htmlspecialchars($ev['category']) ?></span></td>
            </tr>
            <?php endforeach; else: ?>
            <tr class="empty-row"><td colspan="3">No upcoming events.</td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div>
        <div class="section-heading">To Do</div>
        <div class="card">
          <div class="list-item">
            <div>
              <div class="li-title">Mark today's attendance</div>
              <div class="li-sub"><?= htmlspecialchars($activeCourse['section_name']??'') ?> · <?= date('M j') ?></div>
            </div>
            <span class="pill <?= $todaysAttCount>=$classStrength&&$classStrength>0?'good':'warn' ?>"><?= $todaysAttCount>=$classStrength&&$classStrength>0?'Done':'Pending' ?></span>
          </div>
          <?php if ($pendingTestsCount > 0): ?>
          <div class="list-item">
            <div>
              <div class="li-title">Enter test results</div>
              <div class="li-sub"><?= htmlspecialchars($activeCourse['subject_name']??'') ?> · <?= $pendingTestsCount ?> test<?= $pendingTestsCount!=1?'s':'' ?> waiting</div>
            </div>
            <span class="pill warn">Pending</span>
          </div>
          <?php endif; ?>
          <?php if ($nextTest): ?>
          <div class="list-item">
            <div>
              <div class="li-title">Next test: <?= date('M j', strtotime($nextTest['test_date'])) ?></div>
              <div class="li-sub"><?= htmlspecialchars($nextTest['test_type'].' · '.$activeCourse['subject_name']??'') ?></div>
            </div>
            <span class="pill info"><?= date('M j', strtotime($nextTest['test_date'])) ?></span>
          </div>
          <?php endif; ?>
          <?php if (!$pendingTestsCount && $todaysAttCount>=$classStrength): ?>
          <div style="text-align:center;padding:18px 0;color:var(--slate);font-size:13px;">✓ All tasks complete for today</div>
          <?php endif; ?>
        </div>

        <?php if ($assignedCourses && count($assignedCourses) > 1): ?>
        <div class="section-heading" style="margin-top:22px;">Your Courses</div>
        <div class="card" style="padding:14px;">
          <?php foreach($assignedCourses as $ac): $isActive=$ac['section_id']==$activeSectionId&&$ac['subject_id']==$activeSubjectId; ?>
          <a href="<?= courseUrl($ac['section_id'],$ac['subject_id'],'#dashboard') ?>" class="list-item" style="text-decoration:none;<?= $isActive?'border-color:var(--gold);background:rgba(201,162,75,0.06);':'' ?>">
            <div>
              <div class="li-title"><?= htmlspecialchars($ac['subject_name']) ?></div>
              <div class="li-sub"><?= htmlspecialchars($ac['section_name'].' · '.$ac['class_year']) ?></div>
            </div>
            <?php if ($isActive): ?><span class="pill good">Active</span><?php endif; ?>
          </a>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <!-- ===================== PROFILE ===================== -->
  <section class="tab" id="profile">
    <?php if ($flash && $flash['tab']==='profile'): ?>
    <div class="flash-bar <?= $flash['type'] ?>"><?= htmlspecialchars($flash['msg']) ?></div>
    <?php endif; ?>

    <div class="two-col">
      <div>
        <div class="section-heading" style="margin-top:0;">Faculty Information</div>
        <div class="card">
          <div class="profile-header">
            <div class="profile-avatar"><?= $initials ?></div>
            <div class="profile-info">
              <h2><?= htmlspecialchars($faculty['name']) ?></h2>
              <p><?= htmlspecialchars($faculty['qualification'] ?? 'Faculty Member') ?></p>
              <p style="margin-top:6px;"><?= htmlspecialchars($faculty['email']) ?></p>
            </div>
          </div>

          <div class="info-grid">
            <div class="info-field">
              <div class="if-label">Full Name</div>
              <div class="if-value"><?= htmlspecialchars($faculty['name']) ?></div>
              <div class="if-note">🔒 Managed by admin</div>
            </div>
            <div class="info-field">
              <div class="if-label">Email Address</div>
              <div class="if-value"><?= htmlspecialchars($faculty['email']) ?></div>
              <div class="if-note">🔒 Managed by admin</div>
            </div>
            <div class="info-field">
              <div class="if-label">Qualification</div>
              <div class="if-value"><?= htmlspecialchars($faculty['qualification'] ?? '—') ?></div>
              <div class="if-note">🔒 Managed by admin</div>
            </div>
            <div class="info-field">
              <div class="if-label">Phone Number</div>
              <div class="if-value"><?= htmlspecialchars($faculty['phone'] ?? '—') ?></div>
              <div class="if-note">✏️ You can update this</div>
            </div>
          </div>

          <div style="margin-top:20px;">
            <div class="section-heading" style="margin-top:0;font-size:15px;">Assigned Subjects</div>
            <div class="pill-row">
              <?php
              $subjectNames = array_unique(array_column($assignedCourses,'subject_name'));
              foreach($subjectNames as $sn): ?>
              <span class="pill info"><?= htmlspecialchars($sn) ?></span>
              <?php endforeach; ?>
            </div>
          </div>

          <div style="margin-top:16px;">
            <div class="section-heading" style="margin-top:0;font-size:15px;">Assigned Sections</div>
            <div class="pill-row">
              <?php
              $sectionNames = array_unique(array_column($assignedCourses,'section_name'));
              foreach($sectionNames as $sn): ?>
              <span class="pill neutral"><?= htmlspecialchars($sn) ?></span>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>

      <div>
        <div class="section-heading" style="margin-top:0;">Edit Contact Info</div>
        <div class="card">
          <p style="font-size:12.5px;color:var(--slate);margin-bottom:16px;">You can update your phone number. To change other details, contact the admin office.</p>
          <form class="form-panel" method="post" action="faculty.php?sec=<?= $activeSectionId ?>&sub=<?= $activeSubjectId ?>#profile">
            <input type="hidden" name="action" value="update_profile">
            <div class="field">
              <label>Phone Number</label>
              <input type="text" name="phone" value="<?= htmlspecialchars($faculty['phone']??'') ?>" placeholder="e.g. 0301-1234567">
            </div>
            <button class="submit-btn" type="submit">Save Changes</button>
          </form>
        </div>

        <div class="section-heading">Account Status</div>
        <div class="card">
          <div class="info-grid" style="grid-template-columns:1fr;">
            <div class="info-field">
              <div class="if-label">Account Status</div>
              <div class="if-value"><span class="pill good">Active</span></div>
            </div>
            <div class="info-field">
              <div class="if-label">Faculty ID</div>
              <div class="if-value mono">#<?= str_pad($facultyId, 4, '0', STR_PAD_LEFT) ?></div>
            </div>
            <div class="info-field">
              <div class="if-label">Member Since</div>
              <div class="if-value"><?= date('M Y', strtotime($faculty['created_at'])) ?></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ===================== MY COURSES & CLASS DETAILS ===================== -->
  <section class="tab" id="courses">
    <?php if ($currentView === 'details'): ?>
    <!-- DEDICATED CLASS DETAILS VIEW PAGE -->
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
      <a href="faculty.php?sec=<?= $activeSectionId ?>&sub=<?= $activeSubjectId ?>#courses" class="submit-btn" style="background:var(--cream);color:var(--ink);border:1px solid var(--line);text-decoration:none;font-size:13px;padding:8px 16px;">
        &larr; Back to All Courses
      </a>
      <div style="display:flex;gap:10px;">
        <?php if ($isClassIncharge): ?>
        <span class="pill good" style="background:rgba(201,162,75,0.25);color:var(--gold);font-weight:700;padding:6px 14px;font-size:12px;">🌟 Class Incharge</span>
        <?php endif; ?>
        <?php if ($isTeachingFaculty): ?>
        <span class="pill info" style="padding:6px 14px;font-size:12px;">📚 Teaching Faculty</span>
        <?php endif; ?>
      </div>
    </div>

    <!-- CLASS OVERVIEW HEADER BANNER -->
    <div class="card" style="background:var(--paper);border:1px solid var(--gold);border-radius:14px;padding:24px;margin-bottom:24px;">
      <div style="font-size:11px;color:var(--gold);letter-spacing:1px;text-transform:uppercase;font-weight:700;"><?= htmlspecialchars($activeCourse['group_name']??'') ?> Stream · Class <?= htmlspecialchars($activeCourse['class_year']??'') ?></div>
      <div style="font-family:'Lora',serif;font-size:26px;font-weight:700;color:#fff;margin-top:4px;"><?= htmlspecialchars($activeCourse['section_name']??'') ?></div>
      <div style="font-size:13px;color:var(--slate);margin-top:4px;">
        Class Capacity: <?= (int)($activeCourse['capacity']??40) ?> Students · Enrolled Strength: <?= $classStrength ?> Active Students
      </div>

      <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-top:20px;padding-top:16px;border-top:1px solid var(--line);">
        <div>
          <div style="font-size:11.5px;color:var(--slate);text-transform:uppercase;">Class Incharge</div>
          <div style="font-size:14px;font-weight:700;color:var(--gold);margin-top:2px;"><?= htmlspecialchars($activeClassIncharge['name'] ?? 'Unassigned') ?></div>
          <div style="font-size:11.5px;color:var(--slate);"><?= htmlspecialchars($activeClassIncharge['email'] ?? 'No contact email') ?></div>
        </div>
        <div>
          <div style="font-size:11.5px;color:var(--slate);text-transform:uppercase;">Course Taught by You</div>
          <div style="font-size:14px;font-weight:700;color:#fff;margin-top:2px;"><?= htmlspecialchars($activeCourse['subject_name']??'Homeroom') ?></div>
          <div style="font-size:11.5px;color:var(--slate);"><?= count($classTimetable) ?> Schedule Slot<?= count($classTimetable)!=1?'s':'' ?> Allocated</div>
        </div>
        <div>
          <div style="font-size:11.5px;color:var(--slate);text-transform:uppercase;">Faculty &amp; Resources</div>
          <div style="font-size:14px;font-weight:700;color:#fff;margin-top:2px;"><?= count($activeTeachingFacultyList) ?> Subject Teachers</div>
          <div style="font-size:11.5px;color:var(--slate);"><?= count($classMaterials) ?> Study Material Files</div>
        </div>
      </div>
    </div>

    <!-- ENROLLED STUDENTS ROSTER -->
    <div class="section-heading">
      👥 Enrolled Students Roster
      <span class="count"><?= $classStrength ?> students in this class</span>
    </div>
    <div class="card table-card" style="margin-bottom:24px;">
      <table>
        <thead>
          <tr><th>Roll No.</th><th>Student Name</th><th>Guardian Contact</th><th>Email Address</th><th>Status</th><th>Attendance %</th><th>Academic Avg</th></tr>
        </thead>
        <tbody>
          <?php if (empty($students)): ?>
          <tr class="empty-row"><td colspan="7">No students currently enrolled in this section.</td></tr>
          <?php else: ?>
          <?php foreach ($students as $st):
            $sa = $pdo->prepare("SELECT SUM(status='Present') AS p, COUNT(*) AS t FROM attendance WHERE student_id=:sid");
            $sa->execute([':sid'=>$st['id']]); $saRow=$sa->fetch();
            $sPct = $saRow['t']>0 ? round($saRow['p']/$saRow['t']*100) : 100;
            $sAvg = $pdo->prepare("SELECT ROUND(AVG(tr.marks_obtained/t.total_marks*100)) AS avg FROM test_results tr JOIN tests t ON t.id=tr.test_id WHERE tr.student_id=:sid AND t.section_id=:sec AND tr.marks_obtained IS NOT NULL");
            $sAvg->execute([':sid'=>$st['id'], ':sec'=>$activeSectionId]); $sAvgPct=$sAvg->fetchColumn();
          ?>
          <tr>
            <td class="mono"><?= htmlspecialchars($st['roll_no']) ?></td>
            <td><strong><?= htmlspecialchars($st['name']) ?></strong></td>
            <td class="mono"><?= htmlspecialchars($st['guardian_contact'] ?: '—') ?></td>
            <td style="font-size:13px;color:var(--slate);"><?= htmlspecialchars($st['email'] ?: '—') ?></td>
            <td><span class="pill <?= $st['status']==='Active'?'good':'warn' ?>"><?= htmlspecialchars($st['status']) ?></span></td>
            <td class="mono" style="color:<?= $sPct>=75?'var(--success)':'var(--alert)' ?>;"><?= $sPct ?>%</td>
            <td class="mono" style="color:var(--gold);"><?= $sAvgPct !== null ? $sAvgPct.'%' : 'N/A' ?></td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- 2-COL DETAILS PANEL: TEACHING FACULTY & TIMETABLE -->
    <div class="two-col" style="margin-bottom:24px;">
      <div>
        <div class="section-heading" style="margin-top:0;">👨‍🏫 Teaching Faculty Team</div>
        <div class="card table-card">
          <table>
            <thead><tr><th>Teacher Name</th><th>Subject</th><th>Contact Email</th></tr></thead>
            <tbody>
              <?php if (empty($activeTeachingFacultyList)): ?>
              <tr class="empty-row"><td colspan="3">No teaching faculty assigned.</td></tr>
              <?php else: ?>
              <?php foreach ($activeTeachingFacultyList as $tf): ?>
              <tr>
                <td><strong><?= htmlspecialchars($tf['name']) ?></strong></td>
                <td><span class="pill info"><?= htmlspecialchars($tf['subject_name']) ?></span></td>
                <td style="font-size:12.5px;color:var(--slate);"><?= htmlspecialchars($tf['email']) ?></td>
              </tr>
              <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div>
        <div class="section-heading" style="margin-top:0;">📅 Class Timetable Schedule</div>
        <div class="card table-card">
          <table>
            <thead><tr><th>Day</th><th>Time Slot</th><th>Subject</th><th>Faculty</th></tr></thead>
            <tbody>
              <?php if (empty($classTimetable)): ?>
              <tr class="empty-row"><td colspan="4">No timetable slots scheduled.</td></tr>
              <?php else: ?>
              <?php foreach (array_slice($classTimetable, 0, 5) as $tt): ?>
              <tr>
                <td><strong><?= htmlspecialchars($tt['day_of_week']) ?></strong></td>
                <td class="mono" style="font-size:12px;color:var(--gold);"><?= date('g:i A', strtotime($tt['start_time'])) ?> – <?= date('g:i A', strtotime($tt['end_time'])) ?></td>
                <td><?= htmlspecialchars($tt['subject_name']) ?></td>
                <td><?= htmlspecialchars($tt['faculty_name']) ?></td>
              </tr>
              <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- 2-COL DETAILS PANEL: ASSIGNMENTS & EXAMS -->
    <div class="two-col" style="margin-bottom:24px;">
      <div>
        <div class="section-heading" style="margin-top:0;">📝 Course Assignments</div>
        <div class="card table-card">
          <table>
            <thead><tr><th>Title</th><th>Subject</th><th>Deadline</th><th>Submissions</th></tr></thead>
            <tbody>
              <?php if (empty($classAssignments)): ?>
              <tr class="empty-row"><td colspan="4">No assignments assigned for this class yet.</td></tr>
              <?php else: ?>
              <?php foreach ($classAssignments as $cas): ?>
              <tr>
                <td><strong><?= htmlspecialchars($cas['title']) ?></strong></td>
                <td><span class="pill info"><?= htmlspecialchars($cas['subject_name']) ?></span></td>
                <td class="mono"><?= date('M j, Y', strtotime($cas['deadline'])) ?></td>
                <td class="mono"><?= (int)$cas['sub_count'] ?> submitted</td>
              </tr>
              <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div>
        <div class="section-heading" style="margin-top:0;">🎯 Scheduled Exams &amp; Tests</div>
        <div class="card table-card">
          <table>
            <thead><tr><th>Test Type</th><th>Subject</th><th>Date</th><th>Room</th></tr></thead>
            <tbody>
              <?php if (empty($classExams)): ?>
              <tr class="empty-row"><td colspan="4">No exams scheduled for this class.</td></tr>
              <?php else: ?>
              <?php foreach ($classExams as $cex): ?>
              <tr>
                <td><span class="pill midterm"><?= htmlspecialchars($cex['test_type']) ?></span></td>
                <td><strong><?= htmlspecialchars($cex['subject_name']) ?></strong></td>
                <td class="mono"><?= date('M j, Y', strtotime($cex['test_date'])) ?></td>
                <td><span class="pill gold"><?= htmlspecialchars($cex['room'] ?: 'Main Hall') ?></span></td>
              </tr>
              <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- STUDY MATERIALS -->
    <div class="section-heading">📚 Class Study Materials &amp; Resources</div>
    <div class="card table-card">
      <table>
        <thead><tr><th>Material Title</th><th>Subject</th><th>Type</th><th>Uploaded By</th><th>Action</th></tr></thead>
        <tbody>
          <?php if (empty($classMaterials)): ?>
          <tr class="empty-row"><td colspan="5">No study materials uploaded for this class.</td></tr>
          <?php else: ?>
          <?php foreach ($classMaterials as $cm): ?>
          <tr>
            <td><strong><?= htmlspecialchars($cm['title']) ?></strong><br><span style="font-size:12px;color:var(--slate);"><?= htmlspecialchars($cm['description']) ?></span></td>
            <td><span class="pill info"><?= htmlspecialchars($cm['subject_name']) ?></span></td>
            <td><span class="pill gold"><?= htmlspecialchars($cm['material_type']) ?></span></td>
            <td><?= htmlspecialchars($cm['faculty_name']) ?></td>
            <td><a href="<?= htmlspecialchars($cm['material_url'] ?: '#') ?>" target="_blank" class="submit-btn" style="padding:4px 10px;font-size:11px;text-decoration:none;">Open File</a></td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <?php else: ?>

    <!-- LIST VIEW: MY INCHARGE CLASSES & MY TEACHING CLASSES -->
    <!-- SECTION A: MY INCHARGE CLASSES -->
    <div class="section-heading" style="margin-top:0;">
      🌟 My Incharge Classes
      <span class="count"><?= count($inchargeClasses) ?> class<?= count($inchargeClasses)!=1?'es':'' ?> assigned as Class Incharge</span>
    </div>

    <?php if (!$inchargeClasses): ?>
    <div class="card" style="margin-bottom:24px;">
      <p style="color:var(--slate);font-size:13px;">You are not currently assigned as Class Incharge for any section.</p>
    </div>
    <?php else: ?>
    <div class="course-grid" style="margin-bottom:28px;">
      <?php foreach($inchargeClasses as $ic):
        $isActive = $ic['section_id'] == $activeSectionId;
      ?>
      <a href="<?= courseUrl($ic['section_id'], 0, 'courses', 'details') ?>" class="course-card <?= $isActive ? 'active-course' : '' ?>" style="border-color:var(--gold);text-decoration:none;display:block;">
        <div>
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
            <span class="pill good" style="background:rgba(201,162,75,0.22);color:var(--gold);font-weight:700;">Class Incharge</span>
            <span class="pill info"><?= htmlspecialchars($ic['class_year']) ?></span>
          </div>
          <div class="cc-subj"><?= htmlspecialchars($ic['section_name']) ?></div>
          <div class="cc-sec"><?= htmlspecialchars($ic['group_name']) ?> Stream</div>
        </div>
        <div class="cc-foot" style="margin-top:14px;padding-top:10px;border-top:1px solid rgba(255,255,255,0.06);">
          <span class="cc-count"><?= (int)$ic['student_count'] ?> Students Enrolled</span>
          <span style="font-size:12px;color:var(--gold);font-weight:700;">View Class Details &rarr;</span>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- SECTION B: MY TEACHING CLASSES -->
    <div class="section-heading">
      📚 My Teaching Classes
      <span class="count"><?= count($teachingClasses) ?> course<?= count($teachingClasses)!=1?'s':'' ?> taught</span>
    </div>

    <?php if (!$teachingClasses): ?>
    <div class="card">
      <p style="color:var(--slate);font-size:13px;">No teaching courses are currently assigned to you.</p>
    </div>
    <?php else: ?>
    <div class="course-grid">
      <?php foreach($teachingClasses as $tc):
        $isActive = $tc['section_id']==$activeSectionId && $tc['subject_id']==$activeSubjectId;
        $isIncharge = false;
        foreach ($inchargeClasses as $ic) {
            if ($ic['section_id'] == $tc['section_id']) { $isIncharge = true; break; }
        }
      ?>
      <a href="<?= courseUrl($tc['section_id'],$tc['subject_id'],'courses','details') ?>" class="course-card <?= $isActive?'active-course':'' ?>" style="text-decoration:none;display:block;">
        <div>
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
            <div class="cc-subj"><?= htmlspecialchars($tc['subject_name']) ?></div>
            <?php if ($isIncharge): ?>
            <span class="pill good" style="background:rgba(201,162,75,0.2);color:var(--gold);font-weight:700;font-size:10px;">Incharge</span>
            <?php endif; ?>
          </div>
          <div class="cc-sec"><?= htmlspecialchars($tc['section_name']) ?></div>
        </div>
        <div class="pill-row" style="margin-top:6px;">
          <span class="pill info"><?= htmlspecialchars($tc['class_year']) ?></span>
          <span class="pill neutral"><?= htmlspecialchars($tc['group_name']) ?></span>
          <?php if ($isActive): ?><span class="pill good">Active</span><?php endif; ?>
        </div>
        <div class="cc-foot" style="margin-top:12px;">
          <span class="cc-count"><?= (int)$tc['student_count'] ?> Students</span>
          <span style="font-size:12px;color:var(--gold);font-weight:700;">View Class Details &rarr;</span>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <p style="font-size:12px;color:var(--slate);margin-top:14px;">Click any class card above to open its dedicated Class Details view.</p>
    <?php endif; ?>

    <?php endif; ?>
  </section>

  <!-- ===================== STUDENTS ===================== -->
  <section class="tab" id="students">
    <!-- CLASS DETAILS PANEL -->
    <div class="card" style="margin-bottom:20px;background:var(--paper);border:1px solid var(--line);">
      <div style="font-family:'Lora',serif;font-size:18px;font-weight:700;color:var(--gold);margin-bottom:12px;">
        Class Details — <?= htmlspecialchars($activeCourse['section_name']??'') ?>
      </div>
      <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;font-size:13px;">
        <div>
          <span style="color:var(--slate);font-size:11.5px;text-transform:uppercase;">Class &amp; Stream</span><br>
          <strong><?= htmlspecialchars($activeCourse['class_year']??'') ?> (<?= htmlspecialchars($activeCourse['group_name']??'') ?>)</strong>
        </div>
        <div>
          <span style="color:var(--slate);font-size:11.5px;text-transform:uppercase;">Class Incharge</span><br>
          <strong style="color:var(--gold);"><?= htmlspecialchars($activeClassIncharge['name'] ?? 'Unassigned') ?></strong>
        </div>
        <div>
          <span style="color:var(--slate);font-size:11.5px;text-transform:uppercase;">Enrolled Students</span><br>
          <strong><?= $classStrength ?> / <?= (int)($activeCourse['capacity']??40) ?> Students</strong>
        </div>
        <div>
          <span style="color:var(--slate);font-size:11.5px;text-transform:uppercase;">Teaching Faculty</span><br>
          <strong><?= count($activeTeachingFacultyList) ?> Teachers</strong>
        </div>
      </div>

      <?php if (!empty($activeTeachingFacultyList)): ?>
      <div style="margin-top:14px;padding-top:12px;border-top:1px solid rgba(255,255,255,0.06);font-size:12px;">
        <span style="color:var(--slate);margin-right:8px;">Subject Teachers:</span>
        <?php foreach ($activeTeachingFacultyList as $tf): ?>
        <span class="pill neutral" style="margin-right:6px;"><?= htmlspecialchars($tf['name']) ?> (<?= htmlspecialchars($tf['subject_name']) ?>)</span>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <div class="section-heading" style="margin-top:0;">
      Enrolled Student Roster
      <span class="count"><?= $classStrength ?> active student<?= $classStrength!=1?'s':'' ?></span>
    </div>

    <div class="search-bar">
      <input type="text" class="search-input" id="studentSearch" placeholder="Search by name or roll number…" oninput="filterStudents()">
    </div>

    <div class="card table-card">
      <table id="studentsTable">
        <thead>
          <tr><th>Roll No.</th><th>Name</th><th>Section</th><th>Status</th><th>Attendance %</th><th>Avg. Score</th></tr>
        </thead>
        <tbody>
          <?php foreach($students as $st):
            $sa=$pdo->prepare("SELECT SUM(status='Present') AS p, COUNT(*) AS t FROM attendance WHERE student_id=:sid"); $sa->execute([':sid'=>$st['id']]); $saRow=$sa->fetch();
            $sPct = $saRow['t']>0 ? round($saRow['p']/$saRow['t']*100) : 100;
            $sAvg=$pdo->prepare("SELECT ROUND(AVG(tr.marks_obtained/t.total_marks*100)) AS avg FROM test_results tr JOIN tests t ON t.id=tr.test_id WHERE tr.student_id=:sid AND t.section_id=:sec AND t.subject_id=:sub AND tr.marks_obtained IS NOT NULL");
            $sAvg->execute([':sid'=>$st['id'],':sec'=>$activeSectionId,':sub'=>$activeSubjectId]); $sAvgPct=$sAvg->fetchColumn();
          ?>
          <tr data-search="<?= strtolower(htmlspecialchars($st['name'].' '.$st['roll_no'])) ?>">
            <td class="mono"><?= htmlspecialchars($st['roll_no']) ?></td>
            <td style="font-weight:600;"><?= htmlspecialchars($st['name']) ?></td>
            <td><?= htmlspecialchars($activeCourse['section_name']??'') ?></td>
            <td><span class="pill good"><?= htmlspecialchars($st['status']) ?></span></td>
            <td>
              <span class="<?= $sPct>=75?'pct-high':($sPct>=50?'pct-mid':'pct-low') ?>"><?= $sPct ?>%</span>
              <div class="progress-bar" style="width:80px;display:inline-block;vertical-align:middle;margin-left:8px;"><div class="progress-bar-fill" style="width:<?= $sPct ?>%;"></div></div>
            </td>
            <td><?= $sAvgPct!==false&&$sAvgPct!==null ? '<span class="'.($sAvgPct>=60?'pct-high':($sAvgPct>=40?'pct-mid':'pct-low')).'">'.$sAvgPct.'%</span>' : '<span style="color:var(--slate);">—</span>' ?></td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$students): ?>
          <tr class="empty-row"><td colspan="6">No students in this section.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <!-- ===================== ATTENDANCE ===================== -->
  <section class="tab" id="attendance">
    <?php if ($flash && $flash['tab']==='attendance'): ?>
    <div class="flash-bar <?= $flash['type'] ?>"><?= htmlspecialchars($flash['msg']) ?></div>
    <?php endif; ?>

    <div class="sub-tab-bar">
      <button class="sub-tab-btn active" data-stab="att-mark">Mark Attendance</button>
      <button class="sub-tab-btn" data-stab="att-history">History & Report</button>
    </div>

    <!-- Mark Attendance sub-tab -->
    <div class="sub-tab-panel active" id="att-mark">
      <div class="two-col">
        <div>
          <div class="section-heading" style="margin-top:0;">
            Mark Attendance
            <span class="count" id="attDateLabel"><?= date('M j, Y') ?></span>
          </div>
          <form method="post" action="faculty.php?sec=<?= $activeSectionId ?>&sub=<?= $activeSubjectId ?>#attendance" id="attForm">
            <input type="hidden" name="action" value="mark_attendance">
            <input type="hidden" name="att_sec" value="<?= $activeSectionId ?>">
            <div style="display:flex;gap:12px;align-items:center;margin-bottom:16px;flex-wrap:wrap;">
              <div class="field" style="margin:0;">
                <label>Date</label>
                <input type="date" name="att_date" id="attDate" value="<?= $today ?>" max="<?= $today ?>" onchange="updateAttDateLabel(this.value)">
              </div>
              <button class="btn-mini" type="button" onclick="markAll('P')">✓ All Present</button>
              <button class="btn-mini" type="button" onclick="markAll('A')">✗ All Absent</button>
            </div>
            <div class="card table-card">
              <table>
                <thead><tr><th>Roll No.</th><th>Student</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach($students as $st):
                  $todayStatus=$pdo->prepare("SELECT status FROM attendance WHERE student_id=:sid AND attendance_date=:d");
                  $todayStatus->execute([':sid'=>$st['id'],':d'=>$today]);
                  $todayStatus=$todayStatus->fetchColumn() ?: 'Present';
                ?>
                <tr>
                  <td class="mono"><?= htmlspecialchars($st['roll_no']) ?></td>
                  <td style="font-weight:600;"><?= htmlspecialchars($st['name']) ?></td>
                  <td>
                    <div class="att-group" data-sid="<?= $st['id'] ?>">
                      <?php $statuses=[['P','Present'],['A','Absent'],['L','Late'],['E','Excused']]; foreach($statuses as [$code,$label]): $onClass=$todayStatus===$label?'on-'.$code:''; ?>
                      <button type="button" class="<?= $onClass ?>" data-code="<?= $code ?>" data-label="<?= $label ?>" onclick="setAtt(this)"><?= $label ?></button>
                      <?php endforeach; ?>
                      <input type="hidden" name="status[<?= $st['id'] ?>]" value="<?= htmlspecialchars($todayStatus) ?>">
                    </div>
                  </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$students): ?>
                <tr class="empty-row"><td colspan="3">No students in this section.</td></tr>
                <?php endif; ?>
                </tbody>
              </table>
            </div>
            <div style="margin-top:14px;display:flex;gap:10px;">
              <button class="submit-btn" type="submit">Submit Attendance</button>
            </div>
          </form>
        </div>

        <div>
          <div class="section-heading" style="margin-top:0;">Attendance Summary</div>
          <div class="card">
            <?php
            $totalDays=$pdo->prepare("SELECT COUNT(DISTINCT attendance_date) FROM attendance WHERE section_id=:sec"); $totalDays->execute([':sec'=>$activeSectionId]); $tDays=$totalDays->fetchColumn();
            $presentAvg=$pdo->prepare("SELECT ROUND(AVG(pct)*100) FROM (SELECT student_id, SUM(status='Present')/COUNT(*) AS pct FROM attendance WHERE section_id=:sec GROUP BY student_id) t"); $presentAvg->execute([':sec'=>$activeSectionId]); $avgPct=$presentAvg->fetchColumn();
            ?>
            <div class="info-grid" style="grid-template-columns:1fr 1fr;">
              <div class="info-field">
                <div class="if-label">School Days Recorded</div>
                <div class="if-value"><?= $tDays ?></div>
              </div>
              <div class="info-field">
                <div class="if-label">Class Average</div>
                <div class="if-value <?= $avgPct>=75?'pct-high':($avgPct>=50?'pct-mid':'pct-low') ?>"><?= $avgPct!==false?$avgPct:'—' ?>%</div>
              </div>
              <div class="info-field">
                <div class="if-label">Section</div>
                <div class="if-value" style="font-size:13px;"><?= htmlspecialchars($activeCourse['section_name']??'') ?></div>
              </div>
              <div class="info-field">
                <div class="if-label">Today</div>
                <div class="if-value"><?= $todaysAttCount ?> / <?= $classStrength ?></div>
              </div>
            </div>
            <div style="margin-top:16px;">
              <div class="if-label">Overall Attendance Rate</div>
              <div class="progress-bar" style="margin-top:8px;height:10px;">
                <div class="progress-bar-fill" style="width:<?= min(100,$avgPct??0) ?>%;"></div>
              </div>
              <div style="font-size:12px;color:var(--slate);margin-top:6px;"><?= $avgPct??'—' ?>% average across all students</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- History sub-tab -->
    <div class="sub-tab-panel" id="att-history">
      <div class="section-heading" style="margin-top:0;">Attendance History <span class="count"><?= htmlspecialchars($activeCourse['section_name']??'') ?></span></div>
      <form method="get" action="faculty.php" style="display:flex;gap:12px;margin-bottom:18px;flex-wrap:wrap;align-items:flex-end;">
        <input type="hidden" name="sec" value="<?= $activeSectionId ?>">
        <input type="hidden" name="sub" value="<?= $activeSubjectId ?>">
        <input type="hidden" name="tab" value="attendance">
        <div class="field" style="margin:0;">
          <label>From</label>
          <input type="date" name="att_from" value="<?= htmlspecialchars($attFromDate) ?>">
        </div>
        <div class="field" style="margin:0;">
          <label>To</label>
          <input type="date" name="att_to" value="<?= htmlspecialchars($attToDate) ?>">
        </div>
        <button class="btn-mini primary" type="submit">Apply Filter</button>
      </form>
      <div class="card table-card">
        <table>
          <thead><tr><th>Roll No.</th><th>Student</th><th>Present</th><th>Absent</th><th>Late</th><th>Excused</th><th>Total Days</th><th>Att. %</th></tr></thead>
          <tbody>
          <?php foreach($attHistory as $ah): ?>
          <tr>
            <td class="mono"><?= htmlspecialchars($ah['roll_no']) ?></td>
            <td style="font-weight:600;"><?= htmlspecialchars($ah['name']) ?></td>
            <td class="pct-high"><?= (int)$ah['p'] ?></td>
            <td class="pct-low"><?= (int)$ah['a'] ?></td>
            <td style="color:var(--warn);"><?= (int)$ah['l'] ?></td>
            <td style="color:#a78bfa;"><?= (int)$ah['e'] ?></td>
            <td><?= (int)$ah['total'] ?></td>
            <td>
              <span class="<?= $ah['pct']>=75?'pct-high':($ah['pct']>=50?'pct-mid':'pct-low') ?>"><?= $ah['pct'] ?>%</span>
              <div class="progress-bar" style="width:70px;display:inline-block;vertical-align:middle;margin-left:6px;"><div class="progress-bar-fill" style="width:<?= $ah['pct'] ?>%;"></div></div>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$attHistory): ?>
          <tr class="empty-row"><td colspan="8">No attendance data for this period.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>

  <!-- ===================== SYLLABUS ===================== -->
  <section class="tab" id="syllabus">
    <?php if ($flash && $flash['tab']==='syllabus'): ?>
    <div class="flash-bar <?= $flash['type'] ?>"><?= htmlspecialchars($flash['msg']) ?></div>
    <?php endif; ?>

    <div class="two-col">
      <div>
        <div class="section-heading" style="margin-top:0;">
          Syllabus Progress <span class="count"><?= htmlspecialchars($activeCourse['subject_name']??'') ?> · <?= htmlspecialchars($activeCourse['section_name']??'') ?></span>
        </div>
        <?php if ($sylTotal > 0): ?>
        <div style="margin-bottom:16px;">
          <div style="display:flex;justify-content:space-between;font-size:12.5px;color:var(--slate);">
            <span><?= $sylCompleted ?> / <?= $sylTotal ?> chapters completed</span>
            <span><?= $sylTotal>0?round($sylCompleted/$sylTotal*100):0 ?>%</span>
          </div>
          <div class="progress-bar" style="margin-top:6px;height:8px;">
            <div class="progress-bar-fill" style="width:<?= $sylTotal>0?round($sylCompleted/$sylTotal*100):0 ?>%;"></div>
          </div>
        </div>
        <?php endif; ?>

        <div class="card">
          <?php if (!$syllabusRows): ?>
          <p style="color:var(--slate);font-size:13px;">No syllabus entries published yet. Use the form on the right to publish your first update.</p>
          <?php endif; ?>
          <?php foreach($syllabusRows as $sy):
            $tCls=$sy['status']==='Completed'?'good':($sy['status']==='In progress'?'pending':'neutral');
          ?>
          <div class="list-item">
            <div style="flex:1;min-width:0;">
              <div class="li-title"><?= htmlspecialchars($sy['chapter']) ?></div>
              <?php if ($sy['note']): ?><div class="li-sub"><?= htmlspecialchars($sy['note']) ?></div><?php endif; ?>
            </div>
            <span class="pill <?= $tCls ?>"><?= htmlspecialchars($sy['status']) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div>
        <div class="section-heading" style="margin-top:0;">Publish Syllabus Update</div>
        <div class="card">
          <form class="form-panel" method="post" action="faculty.php?sec=<?= $activeSectionId ?>&sub=<?= $activeSubjectId ?>#syllabus">
            <input type="hidden" name="action" value="publish_syllabus">
            <div class="field"><label>Chapter / Topic</label><input type="text" name="chapter" placeholder="e.g. Ch 8 – Rotational Dynamics" required></div>
            <div class="field">
              <label>Status</label>
              <select name="status">
                <option>Not started</option>
                <option>In progress</option>
                <option selected>Completed</option>
              </select>
            </div>
            <div class="field"><label>Notes for Students</label><textarea name="note" placeholder="e.g. Focus on exercises 8.1–8.4 for the next test."></textarea></div>
            <button class="submit-btn" type="submit">Publish to Class</button>
          </form>
        </div>
      </div>
    </div>
  </section>

  <!-- ===================== TEST SCHEDULE ===================== -->
  <section class="tab" id="testschedule">
    <?php if ($flash && $flash['tab']==='testschedule'): ?>
    <div class="flash-bar <?= $flash['type'] ?>"><?= htmlspecialchars($flash['msg']) ?></div>
    <?php endif; ?>

    <div class="two-col">
      <div>
        <div class="section-heading" style="margin-top:0;">Published Tests <span class="count"><?= htmlspecialchars($activeCourse['subject_name']??'') ?> · <?= htmlspecialchars($activeCourse['section_name']??'') ?></span></div>
        <div class="card table-card">
          <table>
            <thead><tr><th>Type</th><th>Date</th><th>Room</th><th>Marks</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach($publishedTests as $t):
              $pill = $t['test_type']==='Send-up'?'final':($t['test_type']==='Class Test'?'quiz':'midterm');
              $statusPill = $t['status'] === 'Done' ? 'good' : 'pending';
            ?>
            <tr>
              <td><span class="pill <?= $pill ?>"><?= htmlspecialchars($t['test_type']) ?></span></td>
              <td class="mono"><?= date('M j, Y', strtotime($t['test_date'])) ?></td>
              <td class="mono"><?= htmlspecialchars($t['room']??'—') ?></td>
              <td class="mono"><?= $t['total_marks'] ?></td>
              <td><span class="pill <?= $statusPill ?>"><?= htmlspecialchars($t['status'] ?? 'Scheduled') ?></span></td>
              <td>
                <a href="faculty.php?sec=<?= $activeSectionId ?>&sub=<?= $activeSubjectId ?>&tid=<?= $t['id'] ?>&tab=results#results"
                   style="background:var(--gold);color:#09111f;padding:4px 10px;border-radius:6px;text-decoration:none;font-size:12px;font-weight:700;display:inline-block;">
                  <?= $t['status'] === 'Done' ? 'Edit Marks' : 'Enter Marks' ?>
                </a>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$publishedTests): ?>
            <tr class="empty-row"><td colspan="6">No tests scheduled yet.</td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div>
        <div class="section-heading" style="margin-top:0;">Schedule a New Test</div>
        <div class="card">
          <form class="form-panel" method="post" action="faculty.php?sec=<?= $activeSectionId ?>&sub=<?= $activeSubjectId ?>#testschedule">
            <input type="hidden" name="action" value="schedule_test">
            <div class="field">
              <label>Test Type</label>
              <select name="test_type">
                <option>Class Test</option>
                <option>Monthly Test</option>
                <option>Send-up</option>
              </select>
            </div>
            <div class="field-row">
              <div class="field"><label>Date</label><input type="date" name="test_date" required></div>
              <div class="field"><label>Total Marks</label><input type="number" name="total_marks" placeholder="50" min="1" required></div>
            </div>
            <div class="field"><label>Room</label><input type="text" name="room" placeholder="e.g. Room 14"></div>
            <div class="field"><label>Syllabus Covered</label><input type="text" name="syllabus" placeholder="e.g. Ch 5–7: Work, Energy & Power"></div>
            <button class="submit-btn" type="submit">Publish Test</button>
          </form>
        </div>
      </div>
    </div>
  </section>

  <!-- ===================== ENTER RESULTS ===================== -->
  <section class="tab" id="results">
    <?php if ($flash && $flash['tab']==='results'): ?>
    <div class="flash-bar <?= $flash['type'] ?>"><?= htmlspecialchars($flash['msg']) ?></div>
    <?php endif; ?>

    <div class="two-col">
      <div>
        <div class="section-heading" style="margin-top:0;">
          Enter Marks — <?= $selectedTest ? htmlspecialchars($selectedTest['test_type'].' · '.($selectedTest['test_no']?'Test '.$selectedTest['test_no']:'').date(' M j, Y',strtotime($selectedTest['test_date']))) : 'Select a test' ?>
          <span class="count">Max: <?= $selectedTest ? $selectedTest['total_marks'] : '—' ?> marks</span>
        </div>

        <?php if ($allTestsForResults): ?>
        <div style="margin-bottom:16px;">
          <form method="get" action="faculty.php" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;">
            <input type="hidden" name="sec" value="<?= $activeSectionId ?>">
            <input type="hidden" name="sub" value="<?= $activeSubjectId ?>">
            <input type="hidden" name="tab" value="results">
            <div class="field" style="margin:0;flex:1;min-width:200px;">
              <label>Select Test</label>
              <select name="tid" onchange="this.form.submit()">
                <?php foreach($allTestsForResults as $t): ?>
                <option value="<?= $t['id'] ?>" <?= $t['id']==$selectedTestId?'selected':'' ?>>
                  <?= htmlspecialchars($t['test_type'].($t['test_no']?' #'.$t['test_no']:'').' · '.date('M j, Y',strtotime($t['test_date']))) ?>
                  (<?= $t['graded_count'] ?>/<?= $classStrength ?> graded)
                </option>
                <?php endforeach; ?>
              </select>
            </div>
          </form>
        </div>
        <?php endif; ?>

        <?php if ($selectedTest): ?>
        <form method="post" action="faculty.php?sec=<?= $activeSectionId ?>&sub=<?= $activeSubjectId ?>&tid=<?= $selectedTestId ?>#results">
          <input type="hidden" name="action" value="enter_results">
          <input type="hidden" name="test_id" value="<?= $selectedTestId ?>">
          <div class="card table-card">
            <table>
              <thead><tr><th>Roll No.</th><th>Student</th><th>Marks (/ <?= $selectedTest['total_marks'] ?>)</th><th>Grade</th></tr></thead>
              <tbody>
              <?php foreach($students as $st): $re=$resultsEntry[$st['id']]??null; ?>
              <tr>
                <td class="mono"><?= htmlspecialchars($st['roll_no']) ?></td>
                <td style="font-weight:600;"><?= htmlspecialchars($st['name']) ?></td>
                <td>
                  <input type="number" name="marks[<?= $st['id'] ?>]" min="0" max="<?= $selectedTest['total_marks'] ?>"
                    value="<?= $re && $re['marks_obtained']!==null ? (float)$re['marks_obtained'] : '' ?>"
                    style="width:80px;padding:6px 8px;border:1px solid var(--line);border-radius:6px;background:rgba(0,0,0,0.3);color:var(--ink);">
                </td>
                <td><?= $re&&$re['grade'] ? '<span class="pill '.($re['grade']>='B'?'good':($re['grade']==='F'?'warn':'neutral')).'">'.htmlspecialchars($re['grade']).'</span>' : '<span style="color:var(--slate);">—</span>' ?></td>
              </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <div style="margin-top:14px;display:flex;gap:10px;">
            <button class="submit-btn" type="submit">Save Results</button>
          </div>
        </form>
        <?php else: ?>
        <div class="card"><p style="color:var(--slate);font-size:13px;">No past tests found for this course. Schedule a test first using the Test Schedule tab.</p></div>
        <?php endif; ?>
      </div>

      <div>
        <div class="section-heading" style="margin-top:0;">All Tests Summary</div>
        <div class="card">
          <?php if (!$allTestsForResults): ?>
          <p style="color:var(--slate);font-size:13px;">No tests scheduled yet.</p>
          <?php endif; ?>
          <?php foreach($allTestsForResults as $t): ?>
          <a href="faculty.php?sec=<?= $activeSectionId ?>&sub=<?= $activeSubjectId ?>&tid=<?= $t['id'] ?>&tab=results#results" style="text-decoration:none;">
          <div class="list-item <?= $t['id']==$selectedTestId?'':''; ?>">
            <div>
              <div class="li-title"><?= htmlspecialchars($t['test_type'].($t['test_no']?' · Test '.$t['test_no']:'')) ?></div>
              <div class="li-sub"><?= date('M j, Y', strtotime($t['test_date'])) ?> · <?= $t['graded_count'] ?>/<?= $classStrength ?> graded</div>
            </div>
            <span class="pill <?= $t['graded_count']>=$classStrength&&$classStrength>0?'good':($t['graded_count']>0?'pending':'neutral') ?>">
              <?= $t['graded_count']>=$classStrength&&$classStrength>0?'Complete':($t['graded_count']>0?'Partial':'Pending') ?>
            </span>
          </div>
          </a>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </section>

  <!-- ===================== ASSIGNMENTS ===================== -->
  <section class="tab" id="assignments">
    <?php if ($flash && $flash['tab']==='assignments'): ?>
    <div class="flash-bar <?= $flash['type'] ?>"><?= htmlspecialchars($flash['msg']) ?></div>
    <?php endif; ?>

    <div class="two-col">
      <div>
        <div class="section-heading" style="margin-top:0;">
          Assignments <span class="count"><?= htmlspecialchars($activeCourse['subject_name']??'') ?> · <?= htmlspecialchars($activeCourse['section_name']??'') ?></span>
        </div>

        <?php if (!$assignmentsList): ?>
        <div class="card"><p style="color:var(--slate);font-size:13px;">No assignments created yet. Use the form on the right to create your first assignment.</p></div>
        <?php else: ?>
        <?php foreach($assignmentsList as $asgn): ?>
        <a href="faculty.php?sec=<?= $activeSectionId ?>&sub=<?= $activeSubjectId ?>&aid=<?= $asgn['id'] ?>&tab=assignments#assignments" style="text-decoration:none;display:block;margin-bottom:10px;">
        <div class="assign-card <?= $asgn['id']==$selectedAssignId?'selected-card':'' ?>">
          <div style="flex:1;min-width:0;">
            <div class="assign-title"><?= htmlspecialchars($asgn['title']) ?></div>
            <div class="assign-meta">
              Deadline: <?= $asgn['deadline'] ? date('M j, Y', strtotime($asgn['deadline'])) : 'None' ?>
              · <?= $asgn['submitted'] ?>/<?= $classStrength ?> submitted
              · <?= $asgn['graded'] ?>/<?= $classStrength ?> graded
              · Max: <?= $asgn['total_marks'] ?> marks
            </div>
          </div>
          <span class="pill <?= $asgn['graded']>=$classStrength&&$classStrength>0?'good':($asgn['submitted']>0?'pending':'neutral') ?>">
            <?= $asgn['graded']>=$classStrength&&$classStrength>0?'Graded':($asgn['submitted']>0?'Partial':'Pending') ?>
          </span>
        </div>
        </a>
        <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($selectedAssign): ?>
        <div class="section-heading">Grade Submissions — <?= htmlspecialchars($selectedAssign['title']) ?> <span class="count">Max: <?= $selectedAssign['total_marks'] ?></span></div>
        <form method="post" action="faculty.php?sec=<?= $activeSectionId ?>&sub=<?= $activeSubjectId ?>&aid=<?= $selectedAssignId ?>&tab=assignments#assignments">
          <input type="hidden" name="action" value="grade_submissions">
          <input type="hidden" name="assignment_id" value="<?= $selectedAssignId ?>">
          <div class="card table-card">
            <table>
              <thead><tr><th>Roll No.</th><th>Student</th><th>Submitted</th><th>Marks (/ <?= $selectedAssign['total_marks'] ?>)</th><th>Feedback</th></tr></thead>
              <tbody>
              <?php foreach($assignSubmissions as $sub): ?>
              <tr>
                <td class="mono"><?= htmlspecialchars($sub['roll_no']) ?></td>
                <td style="font-weight:600;"><?= htmlspecialchars($sub['name']) ?></td>
                <td><?= $sub['submitted_at'] ? '<span class="pill good">'.date('M j',strtotime($sub['submitted_at'])).'</span>' : '<span class="pill neutral">Pending</span>' ?></td>
                <td><input type="number" name="marks[<?= $sub['student_id'] ?>]" min="0" max="<?= $selectedAssign['total_marks'] ?>" value="<?= $sub['marks_obtained']!==null?(float)$sub['marks_obtained']:'' ?>" style="width:70px;padding:5px 8px;border:1px solid var(--line);border-radius:6px;background:rgba(0,0,0,0.3);color:var(--ink);"></td>
                <td><?= $sub['marks_obtained']!==null?'<span class="pill '.($sub['marks_obtained']/$selectedAssign['total_marks']>=0.6?'good':'warn').'">'.round($sub['marks_obtained']/$selectedAssign['total_marks']*100).'%</span>':'—' ?></td>
              </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <div style="margin-top:12px;">
            <button class="submit-btn" type="submit">Save Marks</button>
          </div>
        </form>
        <?php endif; ?>
      </div>

      <div>
        <div class="section-heading" style="margin-top:0;">Create Assignment</div>
        <div class="card">
          <form class="form-panel" method="post" action="faculty.php?sec=<?= $activeSectionId ?>&sub=<?= $activeSubjectId ?>#assignments">
            <input type="hidden" name="action" value="create_assignment">
            <div class="field"><label>Title</label><input type="text" name="title" placeholder="e.g. Ch 8 Practice Problems" required></div>
            <div class="field"><label>Description</label><textarea name="description" placeholder="Describe the assignment…"></textarea></div>
            <div class="field-row">
              <div class="field"><label>Deadline</label><input type="date" name="deadline"></div>
              <div class="field"><label>Total Marks</label><input type="number" name="total_marks" value="100" min="1" required></div>
            </div>
            <button class="submit-btn" type="submit">Create Assignment</button>
          </form>
        </div>
      </div>
    </div>
  </section>

  <!-- ===================== GRADEBOOK ===================== -->
  <section class="tab" id="gradebook">
    <div class="section-heading" style="margin-top:0;">
      Gradebook <span class="count"><?= htmlspecialchars($activeCourse['subject_name']??'') ?> · <?= htmlspecialchars($activeCourse['section_name']??'') ?></span>
    </div>

    <?php if (!$gradebookTests): ?>
    <div class="card"><p style="color:var(--slate);font-size:13px;">No graded tests yet. Enter results in the Enter Results tab to populate the gradebook.</p></div>
    <?php else: ?>

    <div class="search-bar" style="margin-bottom:12px;">
      <input type="text" class="search-input" id="gbSearch" placeholder="Search student…" oninput="filterGradebook()">
      <button class="btn-mini no-print" onclick="window.print()">🖨 Print</button>
    </div>

    <div class="gradebook-wrap">
      <div class="card table-card" style="min-width:600px;">
        <table id="gbTable">
          <thead>
            <tr>
              <th>Roll No.</th>
              <th>Student</th>
              <?php foreach($gradebookTests as $gt): ?>
              <th style="text-align:center;"><?= htmlspecialchars($gt['test_type']===('Class Test')?'CT':($gt['test_type']==='Monthly Test'?'MT':'SU')) ?><?= $gt['test_no']?'#'.$gt['test_no']:'' ?><br><span style="font-weight:400;font-size:10px;">/<?= $gt['total_marks'] ?></span></th>
              <?php endforeach; ?>
              <th style="text-align:center;">Total</th>
              <th style="text-align:center;">%</th>
              <th style="text-align:center;">Grade</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach($gradebookData as $gb): ?>
          <tr data-search="<?= strtolower(htmlspecialchars($gb['name'].' '.$gb['roll_no'])) ?>">
            <td class="mono"><?= htmlspecialchars($gb['roll_no']) ?></td>
            <td style="font-weight:600;"><?= htmlspecialchars($gb['name']) ?></td>
            <?php foreach($gradebookTests as $gt): $sc=$gb['scores'][$gt['id']]??null; ?>
            <td style="text-align:center;"><?= $sc!==null&&$sc!==false?'<span class="mono">'.round($sc).'</span>':'<span style="color:var(--slate);">—</span>' ?></td>
            <?php endforeach; ?>
            <td style="text-align:center;" class="mono"><?= round($gb['total_got']) ?> / <?= $gb['total_max'] ?></td>
            <td style="text-align:center;"><span class="<?= $gb['pct']>=75?'pct-high':($gb['pct']>=50?'pct-mid':'pct-low') ?>"><?= $gb['pct'] ?>%</span></td>
            <td style="text-align:center;"><span class="grade-<?= htmlspecialchars($gb['grade']) ?>"><?= htmlspecialchars($gb['grade']) ?></span></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <?php
    // Grade distribution
    $gradeDist=['A+'=>0,'A'=>0,'B+'=>0,'B'=>0,'C'=>0,'F'=>0];
    foreach($gradebookData as $gb) { if(isset($gradeDist[$gb['grade']])) $gradeDist[$gb['grade']]++; }
    ?>
    <div class="section-heading">Grade Distribution</div>
    <div class="three-col">
      <?php foreach($gradeDist as $g=>$cnt): if($cnt<1) continue; ?>
      <div class="card" style="text-align:center;padding:16px;">
        <div class="grade-<?= htmlspecialchars($g) ?>" style="font-family:'Lora',serif;font-size:28px;font-weight:700;"><?= $g ?></div>
        <div style="font-size:20px;font-weight:700;margin-top:6px;"><?= $cnt ?></div>
        <div style="font-size:12px;color:var(--slate);">student<?= $cnt!=1?'s':'' ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>

  <!-- ===================== STUDY MATERIALS ===================== -->
  <section class="tab" id="materials">
    <?php if ($flash && $flash['tab']==='materials'): ?>
    <div class="flash-bar <?= $flash['type'] ?>"><?= htmlspecialchars($flash['msg']) ?></div>
    <?php endif; ?>

    <div class="two-col">
      <div>
        <div class="section-heading" style="margin-top:0;">
          Materials <span class="count"><?= htmlspecialchars($activeCourse['subject_name']??'') ?> · <?= count($materials) ?> item<?= count($materials)!=1?'s':'' ?></span>
        </div>
        <?php if (!$materials): ?>
        <div class="card"><p style="color:var(--slate);font-size:13px;">No materials uploaded yet. Use the form to add notes, links, or resources.</p></div>
        <?php else: ?>
        <?php
        $matIcons=['Link'=>'🔗','PDF'=>'📄','Notes'=>'📝','Presentation'=>'📊','Other'=>'📁'];
        foreach($materials as $mat):
        ?>
        <div class="list-item" style="align-items:flex-start;gap:0;">
          <div class="mat-icon <?= htmlspecialchars($mat['material_type']) ?>"><?= $matIcons[$mat['material_type']] ?? '📁' ?></div>
          <div style="flex:1;min-width:0;">
            <div class="li-title"><?= htmlspecialchars($mat['title']) ?></div>
            <?php if ($mat['description']): ?><div class="li-sub"><?= htmlspecialchars($mat['description']) ?></div><?php endif; ?>
            <div style="display:flex;gap:12px;align-items:center;margin-top:6px;flex-wrap:wrap;">
              <span class="pill <?= $mat['material_type']==='PDF'?'warn':($mat['material_type']==='Link'?'info':'neutral') ?>"><?= htmlspecialchars($mat['material_type']) ?></span>
              <span style="font-size:11px;color:var(--slate);"><?= date('M j, Y', strtotime($mat['created_at'])) ?></span>
              <?php if ($mat['material_url']): ?>
              <a href="<?= htmlspecialchars($mat['material_url']) ?>" target="_blank" style="font-size:12px;color:var(--gold);">Open →</a>
              <?php endif; ?>
            </div>
          </div>
          <form method="post" action="faculty.php?sec=<?= $activeSectionId ?>&sub=<?= $activeSubjectId ?>#materials" style="flex-shrink:0;">
            <input type="hidden" name="action" value="delete_material">
            <input type="hidden" name="mat_id" value="<?= $mat['id'] ?>">
            <button class="btn-mini danger" type="submit" onclick="return confirm('Remove this material?')" title="Delete">✕</button>
          </form>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <div>
        <div class="section-heading" style="margin-top:0;">Add Study Material</div>
        <div class="card">
          <form class="form-panel" method="post" action="faculty.php?sec=<?= $activeSectionId ?>&sub=<?= $activeSubjectId ?>#materials">
            <input type="hidden" name="action" value="upload_material">
            <div class="field"><label>Title</label><input type="text" name="mat_title" placeholder="e.g. Ch 8 Notes — Rotational Dynamics" required></div>
            <div class="field"><label>Description (optional)</label><textarea name="mat_desc" placeholder="Brief description of what this covers…" style="min-height:60px;"></textarea></div>
            <div class="field"><label>Type</label>
              <select name="mat_type">
                <option value="Link">Link</option>
                <option value="PDF">PDF</option>
                <option value="Notes">Notes</option>
                <option value="Presentation">Presentation</option>
                <option value="Other">Other</option>
              </select>
            </div>
            <div class="field"><label>URL / Link</label><input type="url" name="mat_url" placeholder="https://…"></div>
            <button class="submit-btn" type="submit">Add Material</button>
          </form>
        </div>
      </div>
    </div>
  </section>

  <!-- ===================== NOTICES ===================== -->
  <section class="tab" id="notices">
    <?php if ($flash && $flash['tab']==='notices'): ?>
    <div class="flash-bar <?= $flash['type'] ?>"><?= htmlspecialchars($flash['msg']) ?></div>
    <?php endif; ?>

    <div class="two-col">
      <div>
        <div class="section-heading" style="margin-top:0;">Your Notices <span class="count"><?= count($facultyNotices) ?> posted</span></div>
        <div class="card">
          <?php if (!$facultyNotices): ?>
          <p style="color:var(--slate);font-size:13px;">No notices posted yet.</p>
          <?php endif; ?>
          <?php foreach($facultyNotices as $fn): ?>
          <div class="list-item">
            <div style="flex:1;min-width:0;">
              <div class="li-title"><?= htmlspecialchars($fn['title']) ?></div>
              <div class="li-sub"><?= htmlspecialchars(mb_strimwidth($fn['body'],0,80,'…')) ?></div>
              <div style="font-size:11px;color:var(--slate);margin-top:4px;">
                <?= date('M j, Y · g:i A', strtotime($fn['created_at'])) ?>
                · <?= $fn['section_name'] ? htmlspecialchars($fn['section_name']) : 'All my sections' ?>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="section-heading" style="margin-top:22px;">College Announcements <span class="count">Read-only</span></div>
        <div class="card table-card">
          <table>
            <thead><tr><th>Announcement</th><th>Date</th><th>Type</th></tr></thead>
            <tbody>
            <?php foreach($upcomingEvents as $ev): ?>
            <tr>
              <td>
                <div style="font-weight:600;"><?= htmlspecialchars($ev['title']) ?></div>
                <?php if ($ev['description']): ?><div style="font-size:12px;color:var(--slate);margin-top:2px;"><?= htmlspecialchars(mb_strimwidth($ev['description'],0,70,'…')) ?></div><?php endif; ?>
              </td>
              <td class="mono"><?= date('M j, Y', strtotime($ev['event_date'])) ?></td>
              <td><span class="pill <?= $ev['category']==='Academic'?'info':($ev['category']==='Notice'?'warn':'neutral') ?>"><?= htmlspecialchars($ev['category']) ?></span></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$upcomingEvents): ?>
            <tr class="empty-row"><td colspan="3">No upcoming announcements.</td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div>
        <div class="section-heading" style="margin-top:0;">Post a Notice</div>
        <div class="card">
          <form class="form-panel" method="post" action="faculty.php?sec=<?= $activeSectionId ?>&sub=<?= $activeSubjectId ?>#notices">
            <input type="hidden" name="action" value="post_notice">
            <div class="field">
              <label>Send To</label>
              <select name="notice_section">
                <option value="all">All my sections</option>
                <?php foreach(array_unique(array_map(fn($ac)=>[$ac['section_id'],$ac['section_name']], $assignedCourses), SORT_REGULAR) as $sec): ?>
                <option value="<?= $sec[0] ?>" <?= $sec[0]==$activeSectionId?'selected':'' ?>><?= htmlspecialchars($sec[1]) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field"><label>Title</label><input type="text" name="notice_title" placeholder="e.g. Bring calculators tomorrow" required></div>
            <div class="field"><label>Message</label><textarea name="notice_body" placeholder="Write your notice here…" required></textarea></div>
            <button class="submit-btn" type="submit">Post Notice</button>
          </form>
        </div>
      </div>
    </div>
  </section>

  <!-- ===================== EXTRA-CURRICULAR ACTIVITIES ===================== -->
  <section class="tab" id="activities">
    <div class="section-heading">Co-Curricular &amp; Extra-Curricular Activities</div>
    <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:18px;">
      <?php if ($activitiesList): foreach ($activitiesList as $act): ?>
      <div class="card">
        <span class="pill gold"><?= htmlspecialchars($act['category']) ?></span>
        <h3 style="font-family:'Lora',serif;font-size:18px;color:#fff;margin-top:8px;"><?= htmlspecialchars($act['title']) ?></h3>
        <p style="font-size:12.5px;color:var(--slate);margin-top:4px;"><?= htmlspecialchars($act['description'] ?? '') ?></p>
        <div style="margin-top:14px;padding-top:12px;border-top:1px solid var(--line);font-size:12.5px;color:var(--slate);display:flex;flex-direction:column;gap:4px;">
          <div>Date &amp; Time: <strong style="color:var(--gold-soft);"><?= htmlspecialchars($act['activity_date']) ?> (<?= date('h:i A', strtotime($act['start_time'])) ?> – <?= date('h:i A', strtotime($act['end_time'])) ?>)</strong></div>
          <div>Venue: <strong style="color:#fff;"><?= htmlspecialchars($act['venue']) ?></strong></div>
          <div>Role: <strong style="color:#fff;"><?= $act['faculty_supervisor_id'] == $facultyId ? 'Faculty Supervisor' : 'Class Instructor' ?></strong></div>
          <div>Target Section: <span class="pill sect"><?= htmlspecialchars($act['target_section_name'] ?? 'All Sections') ?></span></div>
        </div>
      </div>
      <?php endforeach; else: ?>
      <div class="card" style="text-align:center;color:var(--slate);padding:32px;grid-column:1/-1;">No co-curricular activities assigned or scheduled for your sections.</div>
      <?php endif; ?>
    </div>
  </section>

  <!-- ===================== LEAVE MANAGEMENT ===================== -->
  <section class="tab" id="leave">
    <?php if ($flash && $flash['tab']==='leave'): ?>
    <div class="flash-bar <?= $flash['type'] ?>"><?= htmlspecialchars($flash['msg']) ?></div>
    <?php endif; ?>

    <div class="two-col">
      <div>
        <div class="section-heading" style="margin-top:0;">Leave History <span class="count"><?= count($leaveHistory) ?> request<?= count($leaveHistory)!=1?'s':'' ?></span></div>
        <div class="card table-card">
          <table>
            <thead><tr><th>Type</th><th>From</th><th>To</th><th>Days</th><th>Reason</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach($leaveHistory as $lr): $days=(strtotime($lr['to_date'])-strtotime($lr['from_date']))/86400+1; ?>
            <tr>
              <td><span class="pill <?= strtolower($lr['leave_type']) ?>"><?= htmlspecialchars($lr['leave_type']) ?></span></td>
              <td class="mono"><?= date('M j, Y', strtotime($lr['from_date'])) ?></td>
              <td class="mono"><?= date('M j, Y', strtotime($lr['to_date'])) ?></td>
              <td><?= $days ?></td>
              <td style="font-size:13px;max-width:160px;white-space:normal;"><?= htmlspecialchars(mb_strimwidth($lr['reason']??'',0,60,'…')) ?></td>
              <td><span class="pill <?= $lr['status']==='Approved'?'good':($lr['status']==='Rejected'?'warn':'pending') ?>"><?= htmlspecialchars($lr['status']) ?></span></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$leaveHistory): ?>
            <tr class="empty-row"><td colspan="6">No leave requests submitted yet.</td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>

        <?php
        $pendingLeave = array_filter($leaveHistory, fn($lr)=>$lr['status']==='Pending');
        $approvedLeave = array_filter($leaveHistory, fn($lr)=>$lr['status']==='Approved');
        $totalLeaveDays = array_reduce(array_filter($leaveHistory,fn($lr)=>$lr['status']!=='Rejected'), fn($c,$lr)=>$c+(strtotime($lr['to_date'])-strtotime($lr['from_date']))/86400+1, 0);
        ?>
        <div class="three-col" style="margin-top:20px;">
          <div class="card stat-card"><div class="stat-label">Total Submitted</div><div class="stat-value"><?= count($leaveHistory) ?></div></div>
          <div class="card stat-card"><div class="stat-label">Pending</div><div class="stat-value"><?= count($pendingLeave) ?></div><?php if(count($pendingLeave)): ?><span class="stat-tag warn">Awaiting</span><?php endif; ?></div>
          <div class="card stat-card"><div class="stat-label">Approved Days</div><div class="stat-value"><?= array_reduce($approvedLeave, fn($c,$lr)=>$c+(strtotime($lr['to_date'])-strtotime($lr['from_date']))/86400+1, 0) ?></div></div>
        </div>
      </div>

      <div>
        <div class="section-heading" style="margin-top:0;">Submit Leave Request</div>
        <div class="card">
          <form class="form-panel" method="post" action="faculty.php?sec=<?= $activeSectionId ?>&sub=<?= $activeSubjectId ?>#leave">
            <input type="hidden" name="action" value="submit_leave">
            <div class="field">
              <label>Leave Type</label>
              <select name="leave_type">
                <option value="Sick">Sick Leave</option>
                <option value="Casual">Casual Leave</option>
                <option value="Emergency">Emergency Leave</option>
                <option value="Other">Other</option>
              </select>
            </div>
            <div class="field-row">
              <div class="field"><label>From Date</label><input type="date" name="from_date" required></div>
              <div class="field"><label>To Date</label><input type="date" name="to_date" required></div>
            </div>
            <div class="field"><label>Reason</label><textarea name="reason" placeholder="Briefly explain the reason for your leave request…" required></textarea></div>
            <p class="form-hint">Your request will be reviewed by the admin/principal and its status will be updated here.</p>
            <button class="submit-btn" type="submit">Submit Request</button>
          </form>
        </div>
      </div>
    </div>
  </section>

  <!-- ===================== REPORTS ===================== -->
  <section class="tab" id="reports">
    <div class="section-heading" style="margin-top:0;">
      Reports <span class="count"><?= htmlspecialchars($activeCourse['subject_name']??'') ?> · <?= htmlspecialchars($activeCourse['section_name']??'') ?></span>
      <button class="btn-mini no-print" onclick="window.print()">🖨 Print / Save PDF</button>
    </div>

    <div class="sub-tab-bar">
      <button class="sub-tab-btn active" data-stab="rpt-attendance">Attendance Report</button>
      <button class="sub-tab-btn" data-stab="rpt-performance">Performance Report</button>
    </div>

    <!-- Attendance Report -->
    <div class="sub-tab-panel active" id="rpt-attendance">
      <form method="get" action="faculty.php" style="display:flex;gap:12px;margin-bottom:18px;flex-wrap:wrap;align-items:flex-end;">
        <input type="hidden" name="sec" value="<?= $activeSectionId ?>">
        <input type="hidden" name="sub" value="<?= $activeSubjectId ?>">
        <input type="hidden" name="tab" value="reports">
        <div class="field" style="margin:0;"><label>Month</label><input type="month" name="rpt_month" value="<?= htmlspecialchars($rptMonth) ?>"></div>
        <button class="btn-mini primary" type="submit">Generate</button>
      </form>

      <div class="grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:20px;">
        <?php
        $rptPresent=array_sum(array_column($attReport,'p'));
        $rptAbsent=array_sum(array_column($attReport,'a'));
        $rptLate=array_sum(array_column($attReport,'l'));
        $rptTotal=array_sum(array_column($attReport,'total'));
        $rptAvgPct=$rptTotal>0?round(($rptPresent+$rptLate)/$rptTotal*100):100;
        ?>
        <div class="card stat-card"><div class="stat-label">Total Present (incl. Late)</div><div class="stat-value"><?= $rptPresent+$rptLate ?></div><div class="stat-foot">out of <?= $rptTotal ?> records</div></div>
        <div class="card stat-card"><div class="stat-label">Total Absences</div><div class="stat-value"><?= $rptAbsent ?></div></div>
        <div class="card stat-card"><div class="stat-label">Class Avg. Att.</div><div class="stat-value <?= $rptAvgPct>=75?'pct-high':($rptAvgPct>=50?'pct-mid':'pct-low') ?>"><?= $rptAvgPct ?>%</div></div>
      </div>

      <div class="section-heading" style="font-size:15px;">
        <?= date('F Y', strtotime($rptFrom)) ?> Attendance — <?= htmlspecialchars($activeCourse['section_name']??'') ?>
      </div>
      <div class="card table-card">
        <table>
          <thead><tr><th>Roll No.</th><th>Student</th><th>Present</th><th>Absent</th><th>Late</th><th>Total Days</th><th>Att. %</th><th>Status</th></tr></thead>
          <tbody>
          <?php foreach($attReport as $ar): ?>
          <tr>
            <td class="mono"><?= htmlspecialchars($ar['roll_no']) ?></td>
            <td style="font-weight:600;"><?= htmlspecialchars($ar['name']) ?></td>
            <td class="pct-high"><?= (int)$ar['p'] ?></td>
            <td class="pct-low"><?= (int)$ar['a'] ?></td>
            <td style="color:var(--warn);"><?= (int)$ar['l'] ?></td>
            <td><?= (int)$ar['total'] ?></td>
            <td><span class="<?= $ar['pct']>=75?'pct-high':($ar['pct']>=50?'pct-mid':'pct-low') ?>"><?= $ar['pct'] ?>%</span></td>
            <td><span class="pill <?= $ar['pct']>=75?'good':($ar['pct']>=50?'pending':'warn') ?>"><?= $ar['pct']>=75?'Regular':($ar['pct']>=50?'Warning':'Critical') ?></span></td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$attReport): ?>
          <tr class="empty-row"><td colspan="8">No attendance records for this period.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Performance Report -->
    <div class="sub-tab-panel" id="rpt-performance">
      <div class="section-heading" style="font-size:15px;">Student Performance — <?= htmlspecialchars($activeCourse['subject_name']??'') ?></div>

      <?php if ($perfReport):
        $classAvg = array_sum(array_column($perfReport,'avg_pct'))/count($perfReport);
        $topPct = max(array_column($perfReport,'avg_pct'));
      ?>
      <div class="grid" style="margin-bottom:20px;">
        <div class="card stat-card"><div class="stat-label">Class Average</div><div class="stat-value"><?= round($classAvg) ?>%</div></div>
        <div class="card stat-card"><div class="stat-label">Top Score</div><div class="stat-value"><?= $topPct ?>%</div></div>
        <div class="card stat-card"><div class="stat-label">Tests Given</div><div class="stat-value"><?= count($gradebookTests) ?></div></div>
        <div class="card stat-card"><div class="stat-label">Students</div><div class="stat-value"><?= $classStrength ?></div></div>
      </div>
      <?php endif; ?>

      <div class="card table-card">
        <table>
          <thead><tr><th>Roll No.</th><th>Student</th><th>Tests Taken</th><th>Marks Obtained</th><th>Max Marks</th><th>Avg. %</th><th>Grade</th></tr></thead>
          <tbody>
          <?php foreach($perfReport as $pr):
            $pct=$pr['avg_pct']??0;
            if ($pct>=90) $pg='A+'; elseif($pct>=80) $pg='A'; elseif($pct>=70) $pg='B+'; elseif($pct>=60) $pg='B'; elseif($pct>=50) $pg='C'; else $pg='F';
          ?>
          <tr>
            <td class="mono"><?= htmlspecialchars($pr['roll_no']) ?></td>
            <td style="font-weight:600;"><?= htmlspecialchars($pr['name']) ?></td>
            <td><?= (int)$pr['tests_taken'] ?></td>
            <td class="mono"><?= round($pr['total_got']??0) ?></td>
            <td class="mono"><?= round($pr['total_max']??0) ?></td>
            <td>
              <?php if ($pct>0): ?>
              <span class="<?= $pct>=75?'pct-high':($pct>=50?'pct-mid':'pct-low') ?>"><?= $pct ?>%</span>
              <div class="progress-bar" style="width:70px;display:inline-block;vertical-align:middle;margin-left:6px;"><div class="progress-bar-fill" style="width:<?= min(100,$pct) ?>%;"></div></div>
              <?php else: ?><span style="color:var(--slate);">—</span><?php endif; ?>
            </td>
            <td><span class="grade-<?= htmlspecialchars($pg) ?>"><?= $pg ?></span></td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$perfReport): ?>
          <tr class="empty-row"><td colspan="7">No performance data yet.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section><!-- end reports -->

  <!-- ====================================================
       SETTINGS — CHANGE PASSWORD
       ==================================================== -->
  <section class="tab" id="settings">
    <div class="section-heading" style="margin-top:0;">
      Settings &amp; Security
      <span class="count">Account Management</span>
    </div>

    <div style="max-width:540px;">
      <!-- Change Password Card -->
      <div class="card" style="padding:32px;">
        <div style="display:flex;align-items:center;gap:14px;margin-bottom:28px;">
          <div style="width:44px;height:44px;background:linear-gradient(135deg,rgba(201,162,75,0.3),rgba(201,162,75,0.1));border:1px solid rgba(201,162,75,0.4);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;">🔐</div>
          <div>
            <div style="font-size:16px;font-weight:700;color:#fff;">Change Password</div>
            <div style="font-size:12.5px;color:var(--slate);margin-top:2px;">Update your Faculty Portal login password</div>
          </div>
        </div>

        <form method="post" action="faculty.php" id="pwdChangeForm" autocomplete="off">
          <input type="hidden" name="action" value="change_faculty_password">
          <?php if ($activeSectionId): ?>
          <input type="hidden" name="sec" value="<?= $activeSectionId ?>">
          <input type="hidden" name="sub" value="<?= $activeSubjectId ?>">
          <?php endif; ?>

          <!-- Current Password -->
          <div class="field" style="margin-bottom:20px;">
            <label style="font-size:12px;font-weight:700;color:var(--gold-soft);text-transform:uppercase;letter-spacing:.8px;margin-bottom:8px;display:block;">Current Password</label>
            <div style="position:relative;">
              <input type="password" name="current_password" id="curr_pwd" required
                placeholder="Enter your current password"
                autocomplete="current-password"
                style="width:100%;padding:13px 48px 13px 16px;border:1px solid rgba(201,162,75,0.25);border-radius:10px;font-size:14.5px;background:rgba(255,255,255,0.04);color:var(--ink);outline:none;transition:border-color .15s;"
                onfocus="this.style.borderColor='var(--gold)'" onblur="this.style.borderColor='rgba(201,162,75,0.25)'">
              <button type="button" onclick="toggleField('curr_pwd',this)"
                style="position:absolute;right:14px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--slate);font-size:15px;opacity:.6;" title="Show/hide">&#128065;</button>
            </div>
          </div>

          <!-- New Password -->
          <div class="field" style="margin-bottom:20px;">
            <label style="font-size:12px;font-weight:700;color:var(--gold-soft);text-transform:uppercase;letter-spacing:.8px;margin-bottom:8px;display:block;">New Password <span style="color:var(--slate);font-weight:400;text-transform:none;letter-spacing:0;">(min. 6 characters)</span></label>
            <div style="position:relative;">
              <input type="password" name="new_password" id="new_pwd" required minlength="6"
                placeholder="Enter a new strong password"
                autocomplete="new-password"
                oninput="checkStrength(this.value)"
                style="width:100%;padding:13px 48px 13px 16px;border:1px solid rgba(201,162,75,0.25);border-radius:10px;font-size:14.5px;background:rgba(255,255,255,0.04);color:var(--ink);outline:none;transition:border-color .15s;"
                onfocus="this.style.borderColor='var(--gold)'" onblur="this.style.borderColor='rgba(201,162,75,0.25)'">
              <button type="button" onclick="toggleField('new_pwd',this)"
                style="position:absolute;right:14px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--slate);font-size:15px;opacity:.6;" title="Show/hide">&#128065;</button>
            </div>
            <!-- Strength bar -->
            <div id="strengthBar" style="height:4px;border-radius:2px;margin-top:8px;background:rgba(255,255,255,0.08);overflow:hidden;display:none;">
              <div id="strengthFill" style="height:100%;width:0%;transition:width .3s,background .3s;border-radius:2px;"></div>
            </div>
            <div id="strengthLabel" style="font-size:11.5px;margin-top:4px;color:var(--slate);display:none;"></div>
          </div>

          <!-- Confirm Password -->
          <div class="field" style="margin-bottom:28px;">
            <label style="font-size:12px;font-weight:700;color:var(--gold-soft);text-transform:uppercase;letter-spacing:.8px;margin-bottom:8px;display:block;">Confirm New Password</label>
            <div style="position:relative;">
              <input type="password" name="confirm_password" id="conf_pwd" required minlength="6"
                placeholder="Re-enter the new password"
                autocomplete="new-password"
                oninput="checkMatch()"
                style="width:100%;padding:13px 48px 13px 16px;border:1px solid rgba(201,162,75,0.25);border-radius:10px;font-size:14.5px;background:rgba(255,255,255,0.04);color:var(--ink);outline:none;transition:border-color .15s;"
                onfocus="this.style.borderColor='var(--gold)'" onblur="this.style.borderColor='rgba(201,162,75,0.25)'">
              <button type="button" onclick="toggleField('conf_pwd',this)"
                style="position:absolute;right:14px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--slate);font-size:15px;opacity:.6;" title="Show/hide">&#128065;</button>
            </div>
            <div id="matchLabel" style="font-size:11.5px;margin-top:5px;display:none;"></div>
          </div>

          <button type="submit" id="pwdSubmitBtn"
            style="width:100%;padding:14px;border-radius:10px;border:none;background:var(--gold);color:var(--navy-deep);font-size:15px;font-weight:700;cursor:pointer;transition:background .15s,transform .1s;"
            onmouseover="this.style.background='#D9B76A'" onmouseout="this.style.background='var(--gold)'"
            onmousedown="this.style.transform='translateY(1px)'" onmouseup="this.style.transform=''">
            🔒 Update Password
          </button>
        </form>
      </div>

      <!-- Account Info Card -->
      <div class="card" style="padding:24px;margin-top:18px;">
        <div style="font-size:13px;font-weight:700;color:var(--gold-soft);text-transform:uppercase;letter-spacing:.8px;margin-bottom:16px;">Logged-In Account</div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
          <div>
            <div style="font-size:11px;color:var(--slate);text-transform:uppercase;letter-spacing:.6px;margin-bottom:4px;">Name</div>
            <div style="font-size:14.5px;font-weight:600;color:#fff;"><?= htmlspecialchars($faculty['name']) ?></div>
          </div>
          <div>
            <div style="font-size:11px;color:var(--slate);text-transform:uppercase;letter-spacing:.6px;margin-bottom:4px;">Email</div>
            <div style="font-size:14px;color:var(--ink);"><?= htmlspecialchars($faculty['email']) ?></div>
          </div>
          <div>
            <div style="font-size:11px;color:var(--slate);text-transform:uppercase;letter-spacing:.6px;margin-bottom:4px;">Faculty ID</div>
            <div style="font-size:14px;font-family:monospace;color:var(--gold-soft);">F-<?= sprintf('%03d', $faculty['id']) ?></div>
          </div>
          <div>
            <div style="font-size:11px;color:var(--slate);text-transform:uppercase;letter-spacing:.6px;margin-bottom:4px;">Qualification</div>
            <div style="font-size:14px;color:var(--ink);"><?= htmlspecialchars($faculty['qualification'] ?? '—') ?></div>
          </div>
        </div>
      </div>
    </div>

    <script>
    // Show/hide password toggle
    function toggleField(id, btn) {
      const inp = document.getElementById(id);
      if (inp.type === 'password') { inp.type = 'text'; btn.style.opacity = '1'; }
      else { inp.type = 'password'; btn.style.opacity = '.6'; }
    }

    // Password strength checker
    function checkStrength(val) {
      const bar = document.getElementById('strengthBar');
      const fill = document.getElementById('strengthFill');
      const lbl = document.getElementById('strengthLabel');
      if (!val) { bar.style.display = 'none'; lbl.style.display = 'none'; return; }
      bar.style.display = ''; lbl.style.display = '';
      let score = 0;
      if (val.length >= 6) score++;
      if (val.length >= 10) score++;
      if (/[A-Z]/.test(val)) score++;
      if (/[0-9]/.test(val)) score++;
      if (/[^A-Za-z0-9]/.test(val)) score++;
      const levels = [
        { pct: 20, color: '#eb5757', text: 'Very Weak' },
        { pct: 40, color: '#f9a825', text: 'Weak' },
        { pct: 60, color: '#f9a825', text: 'Fair' },
        { pct: 80, color: '#48c78e', text: 'Strong' },
        { pct: 100, color: '#48c78e', text: 'Very Strong' }
      ];
      const lv = levels[Math.max(0, score - 1)];
      fill.style.width = lv.pct + '%';
      fill.style.background = lv.color;
      lbl.style.color = lv.color;
      lbl.textContent = lv.text;
    }

    // Match checker
    function checkMatch() {
      const np = document.getElementById('new_pwd').value;
      const cp = document.getElementById('conf_pwd').value;
      const ml = document.getElementById('matchLabel');
      if (!cp) { ml.style.display = 'none'; return; }
      ml.style.display = '';
      if (np === cp) {
        ml.style.color = '#48c78e';
        ml.textContent = '✓ Passwords match';
      } else {
        ml.style.color = '#eb5757';
        ml.textContent = '✗ Passwords do not match';
      }
    }
    </script>
  </section><!-- end settings -->

</main>
</div><!-- .app -->

<div class="toast" id="toast"></div>

<script>
// ============================================================
// TAB NAVIGATION
// ============================================================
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
  // Sync nav buttons
  navButtons.forEach(b => {
    if (b.dataset.tab === tabId) {
      b.classList.add('active');
      pageTitle.textContent = b.dataset.title;
      pageSub.textContent   = b.dataset.sub;
    }
  });
  // Sync profile footer button
  if (tabId === 'profile') {
    profileFooterBtn.classList.add('active');
    pageTitle.textContent = 'My Profile';
    pageSub.textContent   = 'View and edit your faculty profile';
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

// Profile footer button click → open profile tab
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

// Activate the correct tab on load (from PHP flash or URL hash)
(function(){
  const flashEl = document.getElementById('flashData');
  let targetTab = flashEl ? flashEl.dataset.tab : null;
  if (!targetTab) {
    const hash = window.location.hash.replace('#','');
    if (hash) targetTab = hash;
  }
  // PHP sets ?tab= for history sub-tabs
  const urlParams = new URLSearchParams(window.location.search);
  const pTab = urlParams.get('tab');
  if (pTab && !targetTab) targetTab = pTab;

  if (targetTab) {
    switchToTab(targetTab);
  } else {
    // Default: dashboard
    switchToTab('dashboard');
  }
})();

// ============================================================
// TOAST
// ============================================================
function showToast(msg, type) {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.className = 'toast show ' + (type||'');
  setTimeout(() => t.className = 'toast', 3200);
}

// Trigger toast from PHP flash
(function(){
  const f = document.getElementById('flashData');
  if (f) showToast(f.dataset.msg, f.dataset.type);
})();

// ============================================================
// ATTENDANCE TOGGLES
// ============================================================
function setAtt(btn) {
  const grp = btn.closest('.att-group');
  grp.querySelectorAll('button').forEach(b => b.className = '');
  btn.className = 'on-' + btn.dataset.code;
  grp.querySelector('input[type="hidden"]').value = btn.dataset.label;
}

function markAll(code) {
  document.querySelectorAll('.att-group').forEach(grp => {
    grp.querySelectorAll('button').forEach(b => b.className = '');
    const btn = grp.querySelector('[data-code="' + code + '"]');
    if (btn) {
      btn.className = 'on-' + code;
      grp.querySelector('input[type="hidden"]').value = btn.dataset.label;
    }
  });
}

function updateAttDateLabel(val) {
  const el = document.getElementById('attDateLabel');
  if (el && val) {
    const d = new Date(val + 'T00:00:00');
    el.textContent = d.toLocaleDateString('en-US', {month:'short',day:'numeric',year:'numeric'});
  }
}

// ============================================================
// SUB-TABS (Attendance history, Reports)
// ============================================================
document.querySelectorAll('.sub-tab-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    const parent = btn.closest('.tab');
    parent.querySelectorAll('.sub-tab-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    const panelId = btn.dataset.stab;
    parent.querySelectorAll('.sub-tab-panel').forEach(p => {
      p.classList.toggle('active', p.id === panelId);
    });
  });
});

// ============================================================
// STUDENT TABLE SEARCH FILTER
// ============================================================
function filterStudents() {
  const q = document.getElementById('studentSearch').value.toLowerCase();
  document.querySelectorAll('#studentsTable tbody tr').forEach(row => {
    row.style.display = !q || row.dataset.search.includes(q) ? '' : 'none';
  });
}

// ============================================================
// GRADEBOOK SEARCH FILTER
// ============================================================
function filterGradebook() {
  const q = document.getElementById('gbSearch').value.toLowerCase();
  document.querySelectorAll('#gbTable tbody tr').forEach(row => {
    row.style.display = !q || row.dataset.search.includes(q) ? '' : 'none';
  });
}
</script>
</body>
</html>
