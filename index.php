<?php
require 'db.php';
$closeDate = $pdo->query("SELECT deadline_date FROM admission_deadlines WHERE label = 'Applications close' AND session_label = '2026-27' LIMIT 1")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Horizon Intermediate College</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600;700&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500;600&display=swap" rel="stylesheet">
<style>
:root{
  --navy:#182848;
  --navy-deep:#0F1830;
  --gold:#C9A24B;
  --gold-soft:#E9D9AE;
  --cream:#131B32;
  --paper:#1C2745;
  --ink:#EDF0F7;
  --slate:#9AA6C4;
  --line:rgba(255,255,255,0.10);
  --success:#6FBE8C;
  --success-soft:rgba(111,190,140,0.16);
}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Plus Jakarta Sans',sans-serif;background:radial-gradient(ellipse 80% 60% at 15% 10%,#0d3a6e 0%,transparent 50%),radial-gradient(ellipse 60% 50% at 85% 20%,#0a4a5a 0%,transparent 45%),radial-gradient(ellipse 70% 55% at 50% 85%,#163050 0%,transparent 50%),radial-gradient(ellipse 50% 40% at 90% 75%,#0a2a40 0%,transparent 40%),radial-gradient(ellipse 55% 45% at 5% 65%,#0a3344 0%,transparent 45%),linear-gradient(160deg,#050c1a 0%,#071320 40%,#080f1e 70%,#040a16 100%);background-attachment:fixed;color:var(--ink);-webkit-font-smoothing:antialiased;font-size:18px;line-height:1.65;}
a{color:inherit;}

/* ---- top nav ---- */
header.site{
  position:sticky;top:0;z-index:50;
  background:rgba(5,12,26,0.72);
  backdrop-filter:blur(18px);
  -webkit-backdrop-filter:blur(18px);
  border-bottom:1px solid rgba(201,162,75,0.35);
  color:#EDEFF5;
}
.site-inner{
  max-width:1180px;margin:0 auto;padding:16px 32px;
  display:flex;align-items:center;justify-content:space-between;
}
.brand{display:flex;align-items:center;gap:12px;text-decoration:none;}
.seal{width:38px;height:38px;flex-shrink:0;}
.brand-text h1{font-family:'Lora',serif;font-size:15px;font-weight:600;line-height:1.25;color:#fff;}
.brand-text p{font-size:10.5px;color:var(--gold-soft);letter-spacing:1.4px;text-transform:uppercase;margin-top:2px;}
.site-links{display:flex;align-items:center;gap:6px;}
.site-links a{
  font-size:17px;font-weight:500;color:#C7CCDA;
  padding:9px 14px;border-radius:8px;text-decoration:none;
}
.site-links a:hover{background:rgba(255,255,255,0.08);color:#fff;}
.site-links a.cta{background:var(--gold);color:var(--navy-deep);font-weight:700;}
.site-links a.cta:hover{background:#D9B76A;}
.nav-toggle{display:none;width:38px;height:38px;border-radius:8px;border:1px solid rgba(255,255,255,.2);background:none;align-items:center;justify-content:center;cursor:pointer;}
.nav-toggle span,.nav-toggle span::before,.nav-toggle span::after{content:'';display:block;width:16px;height:2px;background:#fff;position:relative;}
.nav-toggle span::before{top:-5px;position:absolute;}
.nav-toggle span::after{top:5px;position:absolute;}

/* ---- hero ---- */
.hero{
  color:#fff;
  padding:64px 32px 84px;
  position:relative;
  overflow:hidden;
}
.hero::after{
  content:'';position:absolute;right:-120px;top:-120px;width:420px;height:420px;
  border:1px solid rgba(201,162,75,.12);border-radius:50%;
}
.hero::before{
  content:'';position:absolute;right:-40px;top:-40px;width:280px;height:280px;
  border:1px solid rgba(201,162,75,.18);border-radius:50%;
}
.hero-inner{max-width:1180px;margin:0 auto;position:relative;z-index:2;}
.eyebrow{
  display:inline-flex;align-items:center;gap:8px;
  font-family:'IBM Plex Mono',monospace;font-size:11.5px;letter-spacing:1px;
  color:var(--gold-soft);background:rgba(201,162,75,.12);
  border:1px solid rgba(201,162,75,.35);border-radius:20px;padding:6px 14px;
  margin-bottom:22px;
}
.eyebrow .dot{width:6px;height:6px;border-radius:50%;background:var(--success);display:inline-block;}
h2.hero-title{
  font-family:'Lora',serif;font-weight:700;
  font-size:44px;line-height:1.12;max-width:680px;
}
.hero-title em{font-style:normal;color:var(--gold-soft);}
.hero-sub{font-size:19px;color:#C7CCDA;max-width:560px;margin-top:18px;line-height:1.7;}
.hero-actions{display:flex;gap:14px;margin-top:32px;flex-wrap:wrap;}
.btn{
  display:inline-flex;align-items:center;gap:8px;
  padding:13px 22px;border-radius:9px;font-size:14px;font-weight:700;
  text-decoration:none;border:1px solid transparent;
}
.btn-primary{background:var(--gold);color:var(--navy-deep);}
.btn-primary:hover{background:#D9B76A;}
.btn-ghost{border-color:rgba(255,255,255,.28);color:#fff;}
.btn-ghost:hover{background:rgba(255,255,255,.08);}
.hero-stats{display:flex;gap:36px;margin-top:48px;flex-wrap:wrap;}
.hero-stats div{border-left:2px solid rgba(201,162,75,.4);padding-left:14px;}
.hero-stats .num{font-family:'Lora',serif;font-size:24px;font-weight:700;color:#fff;}
.hero-stats .lbl{font-size:11.5px;color:#9CA3B8;margin-top:3px;letter-spacing:.3px;}

/* ---- admission banner ---- */
.admission{
  max-width:1180px;margin:-46px auto 0;padding:0 32px;position:relative;z-index:3;
}
.admission-card{
  background:var(--paper);border:1px solid var(--line);border-radius:14px;
  padding:26px 30px;display:flex;align-items:center;justify-content:space-between;
  gap:24px;flex-wrap:wrap;
  box-shadow:0 18px 40px -22px rgba(15,24,48,.35);
}
.admission-left{display:flex;align-items:center;gap:18px;}
.admission-icon{
  width:52px;height:52px;border-radius:12px;background:var(--success-soft);
  display:flex;align-items:center;justify-content:center;flex-shrink:0;
}
.admission-icon svg{width:26px;height:26px;stroke:var(--success);}
.admission-left h3{font-family:'Lora',serif;font-size:17px;font-weight:600;}
.admission-left p{font-size:12.5px;color:var(--slate);margin-top:3px;}
.admission-deadline{
  font-family:'IBM Plex Mono',monospace;font-size:12px;font-weight:600;
  color:var(--success);background:var(--success-soft);padding:6px 12px;border-radius:20px;
  margin-right:6px;white-space:nowrap;
}

/* ---- section wrapper ---- */
.wrap{max-width:1180px;margin:0 auto;padding:0 32px;}
.section{padding:70px 0;}
.section-head{max-width:600px;margin:0 auto 40px;text-align:center;}
.section-head .kicker{
  font-family:'IBM Plex Mono',monospace;font-size:11.5px;letter-spacing:1.4px;
  text-transform:uppercase;color:var(--gold);font-weight:600;
}
.section-head h2{font-family:'Lora',serif;font-size:28px;font-weight:700;margin-top:10px;}
.section-head p{font-size:18px;color:var(--slate);margin-top:12px;line-height:1.65;}

/* ---- portals ---- */
.portals{display:grid;grid-template-columns:repeat(4,1fr);gap:22px;}
@media(max-width:1100px){.portals{grid-template-columns:repeat(2,1fr);}}
@media(max-width:560px){.portals{grid-template-columns:1fr;}}
.portal-card{
  background:var(--paper);border:1px solid var(--line);border-radius:14px;
  padding:28px 26px;display:flex;flex-direction:column;
  text-decoration:none;color:inherit;
  transition:transform .15s ease,box-shadow .15s ease,border-color .15s ease;
}
.portal-card:hover{
  transform:translateY(-3px);
  box-shadow:0 20px 36px -24px rgba(15,24,48,.4);
  border-color:var(--gold);
}
.portal-icon{
  width:48px;height:48px;border-radius:11px;background:var(--navy);
  display:flex;align-items:center;justify-content:center;margin-bottom:20px;
}
.portal-icon svg{width:24px;height:24px;stroke:var(--gold);}
.portal-card h3{font-family:'Lora',serif;font-size:22px;font-weight:700;}
.portal-enter{
  margin-top:auto;padding-top:24px;font-size:16px;font-weight:700;color:var(--gold);
  display:flex;align-items:center;gap:6px;
}
.portal-card:hover .portal-enter{color:#D9B76A;}

/* ---- why us ---- */
.why-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:18px;}
@media(max-width:920px){.why-grid{grid-template-columns:repeat(2,1fr);}}
@media(max-width:560px){.why-grid{grid-template-columns:1fr;}}
.why-card{background:var(--paper);border:1px solid var(--line);border-radius:12px;padding:22px;}
.why-card .n{font-family:'IBM Plex Mono',monospace;font-size:11.5px;color:var(--gold);font-weight:700;}
.why-card h4{font-family:'Lora',serif;font-size:18px;font-weight:600;margin-top:10px;}
.why-card p{font-size:17px;color:var(--slate);margin-top:8px;line-height:1.65;}

/* ---- footer ---- */
footer{background:var(--navy-deep);color:#9CA3B8;padding:40px 32px 30px;margin-top:40px;}
.footer-inner{max-width:1180px;margin:0 auto;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;}
.footer-inner .brand-text h1{color:#fff;}
footer .fine{font-size:18px;}
footer nav{display:flex;gap:20px;flex-wrap:wrap;}
footer nav a{font-size:16px;color:#9CA3B8;text-decoration:none;}
footer nav a:hover{color:#fff;}

@media(max-width:820px){
  .site-links{display:none;position:absolute;top:64px;left:0;right:0;background:var(--navy);flex-direction:column;align-items:stretch;padding:10px 20px 18px;gap:2px;border-bottom:1px solid rgba(255,255,255,.08);}
  .site-links.open{display:flex;}
  .site-links a{padding:11px 12px;}
  .nav-toggle{display:flex;}
  h2.hero-title{font-size:32px;}
  .hero{padding:48px 20px 74px;}
  .admission{padding:0 20px;}
  .admission-card{padding:20px;}
  .wrap{padding:0 20px;}
  .section{padding:50px 0;}
}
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
        <p>Session 2026–27</p>
      </div>
    </a>
    <button class="nav-toggle" id="navToggle"><span></span></button>
    <nav class="site-links" id="siteLinks">
      <a href="#portals">Portals</a>
      <a href="#admission">Admission</a>
      <a href="#why">Why Horizon</a>
      <a class="cta" href="admission.php">Apply Now</a>
    </nav>
  </div>
</header>

<section class="hero">
  <div class="hero-inner">
    <div class="eyebrow"><span class="dot"></span>Admissions open for Session 2026–27</div>
    <h2 class="hero-title">Horizon Internation College</h2>
    <p class="hero-sub">Horizon Intermediate College brings students, parents and faculty onto one system — tests, attendance, results and syllabus, all in one place instead of scattered across notices and phone calls.</p>
    <div class="hero-actions">
      <a class="btn btn-primary" href="admission.php">Start Admission &rarr;</a>
      <a class="btn btn-ghost" href="#portals">Explore Portals</a>
    </div>
    <div class="hero-stats">
      <div><div class="num">1,240+</div><div class="lbl">Enrolled Students</div></div>
      <div><div class="num">68</div><div class="lbl">Faculty Members</div></div>
      <div><div class="num">96%</div><div class="lbl">Board Result Rate</div></div>
    </div>
  </div>
</section>

<div class="admission" id="admission">
  <div class="admission-card">
    <div class="admission-left">
      <div class="admission-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l9 5-9 5-9-5 9-5z"/><path d="M3 12v4c0 1.5 4 3 9 3s9-1.5 9-3v-4"/></svg>
      </div>
      <div>
        <h3>Admissions for Session 2026–27 are open</h3>
        <p>Pre-Medical, Pre-Engineering, Computer Science and Humanities groups — Part I seats available now.</p>
      </div>
    </div>
    <div style="display:flex;align-items:center;gap:14px;">
      <span class="admission-deadline">Closes <?= $closeDate ? date('M j, Y', strtotime($closeDate)) : '—' ?></span>
      <a class="btn btn-primary" href="admission.php">Apply Now</a>
    </div>
  </div>
</div>

<div class="wrap">
  <section class="section" id="portals">
    <div class="section-head">
      <div class="kicker">Portals</div>
      <h2>Sign in to the right place</h2>
      <p>Each portal is built around what that person actually needs to do — not a one-size-fits-all login.</p>
    </div>
    <div class="portals">
      <a class="portal-card" href="student.php">
        <div class="portal-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12v5c0 1.5 3 3 6 3s6-1.5 6-3v-5"/></svg>
        </div>
        <h3>Student Portal</h3>
        <div class="portal-enter">Enter Student Portal &rarr;</div>
      </a>

      <a class="portal-card" href="parent.php">
        <div class="portal-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        </div>
        <h3>Parents Portal</h3>
        <div class="portal-enter">Enter Parents Portal &rarr;</div>
      </a>

      <a class="portal-card" href="faculty.php">
        <div class="portal-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
        </div>
        <h3>Faculty Portal</h3>
        <div class="portal-enter">Enter Faculty Portal &rarr;</div>
      </a>

      <a class="portal-card" href="admin.php">
        <div class="portal-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
        </div>
        <h3>Admin Portal</h3>
        <div class="portal-enter">Enter Admin Portal &rarr;</div>
      </a>
    </div>
  </section>

  <section class="section" id="why">
    <div class="section-head">
      <div class="kicker">Why Horizon</div>
      <h2>Built around the intermediate years</h2>
      <p>Part I and Part II are two years that decide a lot. Here's what we focus on.</p>
    </div>
    <div class="why-grid">
      <div class="why-card">
        <div class="n">01</div>
        <h4>Board-aligned syllabus</h4>
        <p>Test schedules and coverage are mapped directly to the board syllabus, published month by month.</p>
      </div>
      <div class="why-card">
        <div class="n">02</div>
        <h4>Daily attendance, no guesswork</h4>
        <p>Attendance is marked and visible to students and parents the same day — not at the end of term.</p>
      </div>
      <div class="why-card">
        <div class="n">03</div>
        <h4>Results, term by term</h4>
        <p>Class tests, monthly tests and send-ups are all recorded in one place, with class position shown.</p>
      </div>
      <div class="why-card">
        <div class="n">04</div>
        <h4>Faculty who are reachable</h4>
        <p>Every subject has a named teacher, and the faculty portal keeps notices and results moving quickly.</p>
      </div>
    </div>
  </section>
</div>

<footer>
  <div class="footer-inner">
    <div class="brand" style="text-decoration:none;">
      <svg class="seal" viewBox="0 0 48 48">
        <circle cx="24" cy="24" r="22" fill="none" stroke="#C9A24B" stroke-width="1.6"/>
        <circle cx="24" cy="24" r="17" fill="none" stroke="#C9A24B" stroke-width="1"/>
        <path d="M24 12 L34 18 L34 30 L24 36 L14 30 L14 18 Z" fill="none" stroke="#EDEFF5" stroke-width="1.3"/>
        <text x="24" y="27" text-anchor="middle" font-family="Lora,serif" font-size="11" font-weight="700" fill="#EDEFF5">HC</text>
      </svg>
      <div class="brand-text">
        <h1>Horizon Intermediate College</h1>
        <p class="fine" style="margin-top:2px;">Affiliated · Board of Intermediate &amp; Secondary Education</p>
      </div>
    </div>
    <nav>
      <a href="admission.php">Admission</a>
      <a href="student.php">Student Portal</a>
      <a href="parent.php">Parents Portal</a>
      <a href="faculty.php">Faculty Portal</a>
      <a href="admin.php">Admin Portal</a>
    </nav>
  </div>
</footer>

<script>
document.getElementById('navToggle').addEventListener('click',()=>{
  document.getElementById('siteLinks').classList.toggle('open');
});
</script>
</body>
</html>
