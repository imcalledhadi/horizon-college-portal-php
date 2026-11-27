<?php
require 'db.php';

$successMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare(
        "INSERT INTO admission_applications (full_name, date_of_birth, guardian_contact, matric_marks, group_id, email)
         VALUES (:full_name, :dob, :guardian, :marks, :group_id, :email)"
    );
    $stmt->execute([
        ':full_name' => $_POST['full_name'],
        ':dob'       => $_POST['dob'],
        ':guardian'  => $_POST['guardian'],
        ':marks'     => $_POST['marks'],
        ':group_id'  => $_POST['group_id'],
        ':email'     => $_POST['email'],
    ]);
    $successMsg = 'Application received';
}

$deadlines = $pdo->query("SELECT label, deadline_date FROM admission_deadlines WHERE session_label = '2026-27' ORDER BY deadline_date")->fetchAll();

$seats = $pdo->query(
    "SELECT g.name, s.total_seats FROM admission_seats s
     JOIN groups_lookup g ON s.group_id = g.id
     WHERE s.session_label = '2026-27'"
)->fetchAll();

$groups = $pdo->query("SELECT id, name FROM groups_lookup ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admissions — Horizon Intermediate College</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500;600&display=swap" rel="stylesheet">
<style>
:root{
  --navy:#0e1a32;--navy-deep:#09111f;--gold:#C9A24B;--gold-soft:#E9D9AE;
  --cream:#0b0d17;--paper:#111420;--ink:#EDF0F7;--slate:#8facc8;--line:rgba(201,162,75,0.18);
  --success:#5dba8d;--success-soft:rgba(93,186,141,0.16);
}
*{box-sizing:border-box;margin:0;padding:0;}
html{font-size:18px;}
body{font-family:'Plus Jakarta Sans',sans-serif;background:radial-gradient(ellipse 80% 60% at 15% 10%,#0d3a6e 0%,transparent 50%),radial-gradient(ellipse 60% 50% at 85% 20%,#0a4a5a 0%,transparent 45%),radial-gradient(ellipse 70% 55% at 50% 85%,#163050 0%,transparent 50%),radial-gradient(ellipse 50% 40% at 90% 75%,#0a2a40 0%,transparent 40%),radial-gradient(ellipse 55% 45% at 5% 65%,#0a3344 0%,transparent 45%),linear-gradient(160deg,#050c1a 0%,#071320 40%,#080f1e 70%,#040a16 100%);background-attachment:fixed;color:var(--ink);-webkit-font-smoothing:antialiased;}
a{color:inherit;}
header.site{background:rgba(5,12,26,0.72);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px);border-bottom:1px solid rgba(201,162,75,0.35);color:#EDEFF5;position:sticky;top:0;z-index:50;}
.site-inner{max-width:1180px;margin:0 auto;padding:16px 32px;display:flex;align-items:center;justify-content:space-between;}
.brand{display:flex;align-items:center;gap:12px;text-decoration:none;}
.seal{width:38px;height:38px;flex-shrink:0;}
.brand-text h1{font-family:'Lora',serif;font-size:15px;font-weight:600;color:#fff;}
.brand-text p{font-size:10.5px;color:var(--gold-soft);letter-spacing:1.4px;text-transform:uppercase;margin-top:2px;}
.back-link{font-size:14.5px;font-weight:600;color:#C7CCDA;text-decoration:none;display:flex;align-items:center;gap:6px;}
.back-link:hover{color:#fff;}

.wrap{max-width:920px;margin:0 auto;padding:0 32px;}
.page-hero{padding:48px 0 8px;}
.kicker{font-family:'IBM Plex Mono',monospace;font-size:11.5px;letter-spacing:1.4px;text-transform:uppercase;color:var(--gold);font-weight:700;}
.page-hero h2{font-family:'Lora',serif;font-size:32px;font-weight:700;margin-top:10px;}
.page-hero p{font-size:18px;color:var(--slate);margin-top:12px;max-width:560px;line-height:1.7;}

.deadline-strip{
  display:flex;gap:22px;flex-wrap:wrap;margin:26px 0 10px;
}
.deadline-strip .d{
  background:var(--paper);border:1px solid var(--line);border-radius:10px;
  padding:14px 18px;min-width:150px;
}
.deadline-strip .d .lab{font-size:11px;color:var(--slate);text-transform:uppercase;letter-spacing:.5px;}
.deadline-strip .d .val{font-family:'Lora',serif;font-size:17px;font-weight:700;color:var(--navy);margin-top:4px;}

.layout{display:grid;grid-template-columns:1fr 1.15fr;gap:26px;margin:36px 0 60px;}
@media(max-width:860px){.layout{grid-template-columns:1fr;}}

.card{background:var(--paper);border:1px solid var(--line);border-radius:14px;padding:26px;box-shadow:0 6px 28px rgba(0,0,0,0.45),inset 0 1px 0 rgba(255,255,255,0.04);}
.card h3{font-family:'Lora',serif;font-size:17px;font-weight:600;margin-bottom:14px;}
.steps{list-style:none;display:flex;flex-direction:column;gap:16px;}
.steps li{display:flex;gap:14px;}
.steps .num{
  width:26px;height:26px;border-radius:50%;background:var(--navy);color:var(--gold);
  font-family:'IBM Plex Mono',monospace;font-size:12px;font-weight:700;
  display:flex;align-items:center;justify-content:center;flex-shrink:0;
}
.steps .t{font-size:18px;font-weight:600;}
.steps .s{font-size:17px;color:var(--slate);margin-top:3px;line-height:1.6;}

.groups{display:flex;flex-direction:column;gap:10px;margin-top:4px;}
.group-row{
  display:flex;justify-content:space-between;align-items:center;
  padding:12px 14px;border:1px solid var(--line);border-radius:9px;font-size:18px;
}
.group-row .seats{font-family:'IBM Plex Mono',monospace;font-size:12px;color:var(--success);background:var(--success-soft);padding:3px 10px;border-radius:12px;}

form{display:flex;flex-direction:column;gap:16px;}
.field{display:flex;flex-direction:column;gap:6px;}
.field label{font-size:17px;font-weight:600;color:var(--ink);}
.field input,.field select{
  padding:12px 14px;border:1px solid var(--line);border-radius:8px;
  font-family:'Plus Jakarta Sans',sans-serif;font-size:17px;background:var(--cream);color:var(--ink);
}
.field input:focus,.field select:focus{outline:2px solid var(--gold);outline-offset:1px;border-color:var(--gold);}
.field-row{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
@media(max-width:520px){.field-row{grid-template-columns:1fr;}}
.submit-btn{
  margin-top:6px;padding:13px 20px;border-radius:9px;border:none;
  background:var(--gold);color:var(--navy-deep);font-size:14px;font-weight:700;cursor:pointer;
}
.submit-btn:hover{background:#D9B76A;}
.form-note{font-size:13px;color:var(--slate);margin-top:-4px;}
</style>
</head>
<body>

<header class="site">
  <div class="site-inner">
    <a class="brand" href="index.php">
      <svg class="seal" viewBox="0 0 48 48">
        <circle cx="24" cy="24" r="22" fill="none" stroke="#C9A24B" stroke-width="1.6"/>
        <circle cx="24" cy="24" r="17" fill="none" stroke="#C9A24B" stroke-width="1"/>
        <path d="M24 12 L34 18 L34 30 L24 36 L14 30 L14 18 Z" fill="none" stroke="#EDEFF5" stroke-width="1.3"/>
        <text x="24" y="27" text-anchor="middle" font-family="Lora,serif" font-size="11" font-weight="700" fill="#EDEFF5">HC</text>
      </svg>
      <div class="brand-text">
        <h1>Horizon Intermediate College</h1>
        <p>Admissions</p>
      </div>
    </a>
    <a class="back-link" href="index.php">&larr; Back to main site</a>
  </div>
</header>

<div class="wrap">
  <div class="page-hero">
    <div class="kicker">Session 2026–27</div>
    <h2>Apply for Part I admission</h2>
    <p>Fill in your details below and our admissions office will get in touch to confirm your test slot and document checklist.</p>
  </div>

  <div class="deadline-strip">
    <?php foreach ($deadlines as $d): ?>
    <div class="d"><div class="lab"><?= htmlspecialchars($d['label']) ?></div><div class="val"><?= date('M j, Y', strtotime($d['deadline_date'])) ?></div></div>
    <?php endforeach; ?>
  </div>

  <div class="layout">
    <div>
      <div class="card" style="margin-bottom:20px;">
        <h3>How admission works</h3>
        <ul class="steps">
          <li><div class="num">1</div><div><div class="t">Submit the application</div><div class="s">Basic details, group preference and matric marks.</div></div></li>
          <li><div class="num">2</div><div><div class="t">Sit the entry test</div><div class="s">A short aptitude test for your chosen group.</div></div></li>
          <li><div class="num">3</div><div><div class="t">Check the merit list</div><div class="s">Published on the notice board and by SMS.</div></div></li>
          <li><div class="num">4</div><div><div class="t">Confirm your seat</div><div class="s">Submit documents and fee to lock in your place.</div></div></li>
        </ul>
      </div>
      <div class="card">
        <h3>Groups &amp; seats open</h3>
        <div class="groups">
          <?php foreach ($seats as $s): ?>
          <div class="group-row"><span><?= htmlspecialchars($s['name']) ?></span><span class="seats"><?= (int)$s['total_seats'] ?> seats</span></div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <div class="card">
      <h3>Application form</h3>
      <form method="post" action="admission.php">
        <div class="field-row">
          <div class="field"><label>Full name</label><input type="text" name="full_name" placeholder="As per matric certificate" required></div>
          <div class="field"><label>Date of birth</label><input type="date" name="dob" required></div>
        </div>
        <div class="field-row">
          <div class="field"><label>Guardian's contact number</label><input type="tel" name="guardian" placeholder="03XX-XXXXXXX" required></div>
          <div class="field"><label>Matric marks (%)</label><input type="number" name="marks" min="0" max="100" placeholder="e.g. 84" required></div>
        </div>
        <div class="field">
          <label>Group applying for</label>
          <select name="group_id" required>
            <option value="">Select a group</option>
            <?php foreach ($groups as $g): ?>
            <option value="<?= $g['id'] ?>"><?= htmlspecialchars($g['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field"><label>Email address</label><input type="email" name="email" placeholder="you@example.com" required></div>
        <?php if ($successMsg): ?><p class="form-note" style="color:var(--success);"><?= $successMsg ?></p><?php endif; ?>
        <button class="submit-btn" type="submit">Submit Application</button>
      </form>
    </div>
  </div>
</div>

</body>
</html>
