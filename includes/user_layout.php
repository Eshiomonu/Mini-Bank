<?php
/**
 * includes/user_layout.php
 * Shared HTML head, sidebar, topbar for all user pages.
 * Requires: $page_title, $active_link, $user array
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($page_title ?? 'Dashboard') ?> — Standard Chartered Bank</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
:root {
  --primary:#1F1B44; --primary-d:#2D2870; --accent:#4F46E5;
  --gold:#F59E0B; --green:#16A34A; --green-lt:#DCFCE7;
  --red:#DC2626; --red-lt:#FEE2E2; --blue:#2563EB; --blue-lt:#DBEAFE;
  --amber:#CA8A04; --amber-lt:#FEF9C3;
  --g50:#F9FAFB; --g100:#F3F4F6; --g200:#E5E7EB;
  --g400:#9CA3AF; --g600:#4B5563; --g900:#111827;
  --radius:14px; --shadow:0 2px 12px rgba(31,27,68,.07);
  --shadow-lg:0 8px 32px rgba(31,27,68,.13);
  --sw:265px; --th:64px;
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'DM Sans',sans-serif;background:#EEF0FB;color:var(--primary);min-height:100vh;}
a{text-decoration:none;}
::-webkit-scrollbar{width:4px;height:4px;}
::-webkit-scrollbar-thumb{background:var(--g200);border-radius:99px;}

/* ---- SIDEBAR ---- */
.sidebar{position:fixed;top:0;left:0;width:var(--sw);height:100vh;background:var(--primary);
  display:flex;flex-direction:column;z-index:1040;transition:transform .28s cubic-bezier(.4,0,.2,1);overflow:hidden;}
.sidebar::after{content:'';position:absolute;bottom:-90px;right:-80px;width:280px;height:280px;
  background:radial-gradient(circle,rgba(79,70,229,.28) 0%,transparent 68%);border-radius:50%;pointer-events:none;}
.sb-inner{display:flex;flex-direction:column;height:100%;position:relative;z-index:1;}
.sb-brand{padding:1.35rem 1.5rem 1.1rem;border-bottom:1px solid rgba(255,255,255,.08);flex-shrink:0;}
.sb-brand .bn{font-family:'Playfair Display',serif;font-size:1.15rem;font-weight:700;color:#fff;line-height:1;}
.sb-brand .bn em{color:var(--gold);font-style:normal;}
.sb-brand .bs{font-size:.62rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:rgba(255,255,255,.28);margin-top:.3rem;}
.sb-user{padding:.95rem 1.5rem;border-bottom:1px solid rgba(255,255,255,.07);flex-shrink:0;}
.sb-av{width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,var(--accent),#7C3AED);
  display:flex;align-items:center;justify-content:center;font-size:.84rem;font-weight:700;color:#fff;flex-shrink:0;}
.sb-uname{font-size:.88rem;font-weight:600;color:#fff;}
.sb-uacct{font-size:.71rem;color:rgba(255,255,255,.38);}
.sb-nav{flex:1;overflow-y:auto;padding:.6rem 0;scrollbar-width:none;}
.sb-nav::-webkit-scrollbar{display:none;}
.sb-sec{font-size:.62rem;font-weight:700;letter-spacing:.15em;text-transform:uppercase;
  color:rgba(255,255,255,.28);padding:.85rem 1.5rem .28rem;}
.sl{display:flex;align-items:center;gap:.8rem;padding:.62rem 1.5rem;color:rgba(255,255,255,.62);
  font-size:.87rem;font-weight:500;transition:all .18s;border-left:3px solid transparent;}
.sl i{font-size:1rem;flex-shrink:0;}
.sl:hover{color:#fff;background:rgba(255,255,255,.05);border-left-color:rgba(245,158,11,.45);}
.sl.active{color:var(--gold);background:rgba(245,158,11,.08);border-left-color:var(--gold);}
.sl.danger{color:rgba(252,165,165,.7);}
.sl.danger:hover{color:#fca5a5;background:rgba(220,38,38,.07);border-left-color:#dc2626;}
.sb-foot{padding:.7rem 1.5rem .9rem;border-top:1px solid rgba(255,255,255,.07);flex-shrink:0;}
.sb-foot small{color:rgba(255,255,255,.22);font-size:.7rem;}

/* ---- OVERLAY ---- */
.s-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.52);z-index:1039;}
.s-overlay.show{display:block;}

/* ---- MAIN WRAP ---- */
.main-wrap{margin-left:var(--sw);min-height:100vh;display:flex;flex-direction:column;
  transition:margin-left .28s cubic-bezier(.4,0,.2,1);}

/* ---- TOPBAR ---- */
.topbar{height:var(--th);background:#fff;display:flex;align-items:center;gap:.8rem;
  padding:0 1.5rem;border-bottom:1px solid var(--g200);position:sticky;top:0;z-index:100;flex-shrink:0;}
.tb-title{font-family:'Playfair Display',serif;font-size:1.15rem;font-weight:700;color:var(--primary);flex:1;}
.tb-btn{width:38px;height:38px;border-radius:10px;border:1.5px solid var(--g200);background:#fff;
  color:var(--g600);display:flex;align-items:center;justify-content:center;font-size:1rem;
  transition:all .18s;cursor:pointer;}
.tb-btn:hover{border-color:var(--accent);color:var(--accent);}
.tb-av{width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--accent),#7C3AED);
  display:flex;align-items:center;justify-content:center;font-size:.8rem;font-weight:700;color:#fff;flex-shrink:0;}

/* ---- CONTENT ---- */
.content{padding:1.5rem;flex:1;}

/* ---- SHARED COMPONENTS ---- */
.page-header{margin-bottom:1.5rem;}
.page-header h4{font-family:'Playfair Display',serif;font-size:1.3rem;font-weight:700;color:var(--primary);margin-bottom:.2rem;}
.page-header p{font-size:.87rem;color:var(--g600);margin:0;}

.card-box{background:#fff;border-radius:var(--radius);border:1.5px solid var(--g200);box-shadow:var(--shadow);overflow:hidden;}
.card-hdr{padding:1rem 1.4rem;border-bottom:1px solid var(--g100);display:flex;align-items:center;justify-content:space-between;}
.card-hdr .ch-title{font-weight:700;font-size:.95rem;color:var(--primary);}
.card-body{padding:1.4rem;}

.form-label{font-weight:600;font-size:.85rem;color:var(--g600);margin-bottom:.35rem;}
.form-control,.form-select{border:1.5px solid var(--g200);border-radius:10px;padding:.7rem .95rem;
  font-size:.9rem;transition:border-color .18s,box-shadow .18s;font-family:'DM Sans',sans-serif;}
.form-control:focus,.form-select:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(79,70,229,.12);outline:none;}
.input-prefix{border:1.5px solid var(--g200);border-right:none;background:var(--g50);
  color:var(--g400);border-radius:10px 0 0 10px;padding:.7rem .95rem;font-size:.9rem;display:flex;align-items:center;}
.input-prefix+.form-control{border-left:none;border-radius:0 10px 10px 0;}

.btn-primary-custom{background:var(--primary);color:#fff;border:none;border-radius:10px;
  padding:.75rem 2rem;font-weight:700;font-size:.95rem;transition:all .22s;
  display:inline-flex;align-items:center;gap:.5rem;cursor:pointer;}
.btn-primary-custom:hover{background:var(--accent);transform:translateY(-2px);box-shadow:0 8px 20px rgba(79,70,229,.3);}

.pill{display:inline-flex;align-items:center;gap:.3rem;padding:.26rem .72rem;border-radius:50px;font-size:.72rem;font-weight:700;white-space:nowrap;}
.pill-green{background:var(--green-lt);color:var(--green);}
.pill-red{background:var(--red-lt);color:var(--red);}
.pill-blue{background:var(--blue-lt);color:var(--blue);}
.pill-amber{background:var(--amber-lt);color:var(--amber);}
.pill-gray{background:var(--g100);color:var(--g600);}

.tx-table{width:100%;border-collapse:collapse;}
.tx-table thead th{background:var(--g50);padding:.7rem 1.1rem;font-size:.72rem;font-weight:700;
  color:var(--g400);text-transform:uppercase;letter-spacing:.07em;border-bottom:1px solid var(--g200);white-space:nowrap;}
.tx-table tbody tr{border-bottom:1px solid var(--g100);transition:background .15s;}
.tx-table tbody tr:last-child{border-bottom:none;}
.tx-table tbody tr:hover{background:var(--g50);}
.tx-table tbody td{padding:.8rem 1.1rem;font-size:.85rem;vertical-align:middle;}
.empty-state{padding:3rem 1rem;text-align:center;}
.empty-state i{font-size:2.5rem;color:var(--g200);display:block;margin-bottom:.75rem;}
.empty-state p{color:var(--g400);margin:0;}

/* ---- RESPONSIVE ---- */
@media(max-width:991.98px){
  .sidebar{transform:translateX(-100%);}
  .sidebar.open{transform:translateX(0);box-shadow:6px 0 30px rgba(0,0,0,.3);}
  .main-wrap{margin-left:0!important;}
}
@media(max-width:575.98px){.content{padding:1rem;}}
</style>
</head>
<body>

<div class="s-overlay" id="sOverlay" onclick="closeSidebar()"></div>

<?php
$initials  = strtoupper(substr($user['first_name'],0,1).substr($user['last_name'],0,1));
$full_name = htmlspecialchars($user['first_name'].' '.$user['last_name']);

$nav = [
  ['dashboard.php',     'bi-grid-fill',           'Dashboard',         'main'],
  ['transfer.php',      'bi-arrow-left-right',     'Domestic Transfer', 'main'],
  ['wire-transfer.php', 'bi-globe-americas',        'Wire Transfer',     'main'],
  ['transactions.php',  'bi-receipt-cutoff',        'Transactions',      'main'],
  ['loan.php',          'bi-bank2',                 'Loan & Mortgages',  'main'],
  ['virtual-card.php',  'bi-credit-card-2-front',   'Virtual Card',      'account'],
  ['profile.php',       'bi-person-fill',           'My Profile',        'account'],
  ['settings.php',      'bi-gear-fill',             'Settings',          'account'],
];
?>

<aside class="sidebar" id="sidebar">
  <div class="sb-inner">
    <div class="sb-brand">
      <div class="bn">Standard <em>Chartered</em></div>
      <div class="bs">Online Banking Portal</div>
    </div>
    <div class="sb-user">
      <div class="d-flex align-items-center gap-2">
        <div class="sb-av"><?= $initials ?></div>
        <div>
          <div class="sb-uname"><?= $full_name ?></div>
          <div class="sb-uacct"><?= htmlspecialchars($user['account_number']) ?></div>
        </div>
      </div>
    </div>
    <nav class="sb-nav">
      <div class="sb-sec">Main</div>
      <?php foreach ($nav as $n): if ($n[3] !== 'main') continue; ?>
      <a href="<?= $n[0] ?>" class="sl <?= ($active_link ?? '') === $n[0] ? 'active' : '' ?>">
        <i class="bi <?= $n[1] ?>"></i> <?= $n[2] ?>
      </a>
      <?php endforeach; ?>

      <div class="sb-sec">Account</div>
      <?php foreach ($nav as $n): if ($n[3] !== 'account') continue; ?>
      <a href="<?= $n[0] ?>" class="sl <?= ($active_link ?? '') === $n[0] ? 'active' : '' ?>">
        <i class="bi <?= $n[1] ?>"></i> <?= $n[2] ?>
      </a>
      <?php endforeach; ?>

      <div class="sb-sec">System</div>
      <a href="/logout.php" class="sl danger"><i class="bi bi-box-arrow-left"></i> Logout</a>
    </nav>
    <div class="sb-foot">
      <small><i class="bi bi-shield-check-fill me-1"></i>256-bit SSL Encrypted — Secure Session</small>
    </div>
  </div>
</aside>

<div class="main-wrap" id="mainWrap">
  <header class="topbar">
    <button class="tb-btn d-lg-none border-0" onclick="openSidebar()">
      <i class="bi bi-list fs-5"></i>
    </button>
    <span class="tb-title"><?= htmlspecialchars($page_title ?? 'Dashboard') ?></span>
    <div class="d-flex align-items-center gap-2 ms-auto">
      <a href="transfer.php" class="tb-btn d-none d-md-flex" title="New Transfer"><i class="bi bi-plus-lg"></i></a>
      <button class="tb-btn" title="Notifications"><i class="bi bi-bell"></i></button>
      <div class="tb-av" title="<?= $full_name ?>"><?= $initials ?></div>
    </div>
  </header>
  <main class="content">
<?php
// Note: caller must close </main></div> and add scripts
