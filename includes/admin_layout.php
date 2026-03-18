<?php
/**
 * includes/admin_layout.php
 * Shared admin HTML + sidebar + topbar opener.
 * Requires $admin_page (slug) and $admin_title (string) before include.
 */
$admin_username = $_SESSION['admin_username'] ?? 'Admin';
$au_init = strtoupper(substr($admin_username, 0, 1));
$admin_nav = [
  ['dashboard',    'dashboard.php',   'bi-grid-fill',        'Dashboard',          'main'],
  ['users',        'users.php',       'bi-people-fill',      'All Users',          'main'],
  ['create-user',  'create-user.php', 'bi-person-plus-fill', 'Create User',        'main'],
  ['transactions', 'transactions.php','bi-receipt-cutoff',   'Transactions',       'main'],
  ['transfers',    'transfers.php',   'bi-arrow-left-right', 'Transfer Approvals', 'main'],
  ['credit-user',  'credit-user.php', 'bi-plus-circle-fill', 'Credit Account',     'finance'],
  ['debit-user',   'debit-user.php',  'bi-dash-circle-fill', 'Debit Account',      'finance'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($admin_title ?? 'Admin') ?> — Standard Chartered Bank</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
:root{--primary:#0D1B2A;--primary-2:#1B2D40;--accent:#0EA5E9;--gold:#F59E0B;--green:#16A34A;--green-lt:#DCFCE7;--red:#DC2626;--red-lt:#FEE2E2;--amber:#CA8A04;--amber-lt:#FEF9C3;--blue:#2563EB;--blue-lt:#DBEAFE;--g50:#F8FAFC;--g100:#F1F5F9;--g200:#E2E8F0;--g400:#94A3B8;--g600:#475569;--g900:#0F172A;--radius:12px;--shadow:0 1px 8px rgba(13,27,42,.07);--shadow-md:0 4px 20px rgba(13,27,42,.10);--sw:255px;--th:62px;}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'DM Sans',sans-serif;background:#EDF2F7;color:var(--g900);min-height:100vh;}
a{text-decoration:none;}
::-webkit-scrollbar{width:4px;height:4px;}
::-webkit-scrollbar-thumb{background:var(--g200);border-radius:99px;}

/* SIDEBAR */
.adm-sidebar{position:fixed;top:0;left:0;width:var(--sw);height:100vh;background:var(--primary);display:flex;flex-direction:column;z-index:1040;transition:transform .28s cubic-bezier(.4,0,.2,1);overflow:hidden;}
.adm-sidebar::after{content:'';position:absolute;bottom:-80px;right:-60px;width:240px;height:240px;background:radial-gradient(circle,rgba(14,165,233,.2) 0%,transparent 70%);border-radius:50%;pointer-events:none;}
.adm-sb-inner{display:flex;flex-direction:column;height:100%;position:relative;z-index:1;}
.adm-brand{padding:1.25rem 1.5rem 1rem;border-bottom:1px solid rgba(255,255,255,.07);flex-shrink:0;}
.adm-brand .bn{font-family:'Playfair Display',serif;font-size:1.05rem;font-weight:700;color:#fff;line-height:1.2;}
.adm-brand .bn em{color:var(--gold);font-style:normal;}
.adm-brand .bs{font-size:.6rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:rgba(255,255,255,.28);margin-top:.25rem;}
.adm-user{padding:.85rem 1.5rem;border-bottom:1px solid rgba(255,255,255,.06);flex-shrink:0;}
.adm-av{width:34px;height:34px;border-radius:50%;background:var(--gold);color:var(--primary);display:flex;align-items:center;justify-content:center;font-size:.8rem;font-weight:800;flex-shrink:0;}
.adm-uname{font-size:.85rem;font-weight:600;color:#fff;}
.adm-urole{font-size:.68rem;color:rgba(255,255,255,.35);}
.adm-nav{flex:1;overflow-y:auto;padding:.5rem 0;scrollbar-width:none;}
.adm-nav::-webkit-scrollbar{display:none;}
.adm-sec{font-size:.6rem;font-weight:700;letter-spacing:.15em;text-transform:uppercase;color:rgba(255,255,255,.25);padding:.8rem 1.5rem .25rem;}
.al{display:flex;align-items:center;gap:.75rem;padding:.6rem 1.5rem;color:rgba(255,255,255,.6);font-size:.86rem;font-weight:500;transition:all .18s;border-left:3px solid transparent;}
.al i{font-size:.95rem;flex-shrink:0;}
.al:hover{color:#fff;background:rgba(255,255,255,.05);border-left-color:rgba(245,158,11,.4);}
.al.active{color:var(--gold);background:rgba(245,158,11,.07);border-left-color:var(--gold);}
.al.al-danger{color:rgba(252,165,165,.7);}
.al.al-danger:hover{color:#fca5a5;background:rgba(220,38,38,.07);border-left-color:#dc2626;}
.adm-foot{padding:.6rem 1.5rem .8rem;border-top:1px solid rgba(255,255,255,.06);flex-shrink:0;}
.adm-foot small{color:rgba(255,255,255,.2);font-size:.68rem;}

/* OVERLAY */
.adm-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1039;}
.adm-overlay.show{display:block;}

/* MAIN */
.adm-main{margin-left:var(--sw);min-height:100vh;display:flex;flex-direction:column;transition:margin-left .28s;}
.adm-topbar{height:var(--th);background:#fff;display:flex;align-items:center;gap:.75rem;padding:0 1.5rem;border-bottom:1px solid var(--g200);position:sticky;top:0;z-index:100;flex-shrink:0;box-shadow:var(--shadow);}
.adm-topbar .page-title{font-family:'Playfair Display',serif;font-size:1.1rem;font-weight:700;color:var(--primary);flex:1;}
.adm-tbtn{width:36px;height:36px;border-radius:9px;border:1.5px solid var(--g200);background:#fff;color:var(--g600);display:flex;align-items:center;justify-content:center;font-size:.95rem;cursor:pointer;transition:all .18s;}
.adm-tbtn:hover{border-color:var(--accent);color:var(--accent);}
.adm-content{padding:1.5rem;flex:1;}

/* SHARED COMPONENTS */
.a-card{background:#fff;border-radius:var(--radius);border:1.5px solid var(--g200);box-shadow:var(--shadow);overflow:hidden;}
.a-card-hdr{padding:.95rem 1.3rem;border-bottom:1px solid var(--g100);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.5rem;}
.a-card-hdr .hdr-t{font-weight:700;font-size:.93rem;color:var(--primary);}
.a-card-body{padding:1.3rem;}
.form-label{font-weight:600;font-size:.84rem;color:var(--g600);margin-bottom:.3rem;}
.form-control,.form-select{border:1.5px solid var(--g200);border-radius:9px;padding:.65rem .9rem;font-size:.88rem;font-family:'DM Sans',sans-serif;transition:border-color .18s,box-shadow .18s;}
.form-control:focus,.form-select:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(14,165,233,.12);outline:none;}
.ig-pre{border:1.5px solid var(--g200);border-right:none;background:var(--g50);padding:.65rem .9rem;border-radius:9px 0 0 9px;color:var(--g400);font-size:.88rem;display:flex;align-items:center;}
.ig-pre+.form-control{border-left:none;border-radius:0 9px 9px 0 !important;}
.a-table{width:100%;border-collapse:collapse;}
.a-table thead th{background:var(--g50);padding:.65rem 1.1rem;font-size:.71rem;font-weight:700;color:var(--g400);text-transform:uppercase;letter-spacing:.07em;border-bottom:1px solid var(--g200);white-space:nowrap;}
.a-table tbody tr{border-bottom:1px solid var(--g100);transition:background .15s;}
.a-table tbody tr:last-child{border-bottom:none;}
.a-table tbody tr:hover{background:var(--g50);}
.a-table tbody td{padding:.78rem 1.1rem;font-size:.84rem;vertical-align:middle;}
.pill{display:inline-flex;align-items:center;gap:.3rem;padding:.24rem .7rem;border-radius:50px;font-size:.71rem;font-weight:700;white-space:nowrap;}
.pill-green{background:var(--green-lt);color:var(--green);}
.pill-red{background:var(--red-lt);color:var(--red);}
.pill-amber{background:var(--amber-lt);color:var(--amber);}
.pill-blue{background:var(--blue-lt);color:var(--blue);}
.pill-gray{background:var(--g100);color:var(--g600);}
.act-btn{border:none;border-radius:7px;padding:.3rem .7rem;font-size:.77rem;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:.3rem;transition:all .18s;font-family:'DM Sans',sans-serif;}
.act-btn-view{background:var(--g100);color:var(--g600);}
.act-btn-view:hover{background:var(--g200);}
.act-btn-edit{background:var(--blue-lt);color:var(--blue);}
.act-btn-edit:hover{background:var(--blue);color:#fff;}
.act-btn-ok{background:var(--green-lt);color:var(--green);}
.act-btn-ok:hover{background:var(--green);color:#fff;}
.act-btn-ban{background:var(--red-lt);color:var(--red);}
.act-btn-ban:hover{background:var(--red);color:#fff;}
.act-btn-amber{background:var(--amber-lt);color:var(--amber);}
.act-btn-amber:hover{background:var(--amber);color:#fff;}
.empty-state{padding:3rem 1rem;text-align:center;}
.empty-state i{font-size:2.5rem;color:var(--g200);display:block;margin-bottom:.75rem;}
.empty-state p{color:var(--g400);margin:0;}

/* RESPONSIVE */
@media(max-width:991.98px){
  .adm-sidebar{transform:translateX(-100%);}
  .adm-sidebar.open{transform:translateX(0);box-shadow:6px 0 30px rgba(0,0,0,.35);}
  .adm-main{margin-left:0!important;}
  .hide-sm{display:none!important;}
}
@media(max-width:575.98px){.adm-content{padding:1rem;}.a-card-body{padding:1rem;}}
</style>
</head>
<body>

<div class="adm-overlay" id="admOverlay" onclick="closeAdmSidebar()"></div>

<aside class="adm-sidebar" id="admSidebar">
  <div class="adm-sb-inner">
    <div class="adm-brand">
      <div class="bn"><em>Standard</em> Chartered</div>
      <div class="bs">Admin Control Panel</div>
    </div>
    <div class="adm-user">
      <div class="d-flex align-items-center gap-2">
        <div class="adm-av"><?= $au_init ?></div>
        <div>
          <div class="adm-uname"><?= htmlspecialchars($admin_username) ?></div>
          <div class="adm-urole">Super Administrator</div>
        </div>
      </div>
    </div>
    <nav class="adm-nav">
      <div class="adm-sec">Main</div>
      <?php foreach ($admin_nav as $n): if ($n[4]!=='main') continue; ?>
      <a href="<?= $n[1] ?>" class="al <?= ($admin_page??'')===$n[0]?'active':'' ?>">
        <i class="bi <?= $n[2] ?>"></i> <?= $n[3] ?>
      </a>
      <?php endforeach; ?>
      <div class="adm-sec">Finance</div>
      <?php foreach ($admin_nav as $n): if ($n[4]!=='finance') continue; ?>
      <a href="<?= $n[1] ?>" class="al <?= ($admin_page??'')===$n[0]?'active':'' ?>">
        <i class="bi <?= $n[2] ?>"></i> <?= $n[3] ?>
      </a>
      <?php endforeach; ?>
      <div class="adm-sec">System</div>
      <a href="logout.php" class="al al-danger"><i class="bi bi-box-arrow-left"></i> Logout</a>
    </nav>
    <div class="adm-foot">
      <small><i class="bi bi-shield-check-fill me-1"></i>Standard Chartered &mdash; Secure Admin</small>
    </div>
  </div>
</aside>

<div class="adm-main" id="admMain">
  <header class="adm-topbar">
    <button class="adm-tbtn d-lg-none border-0" onclick="openAdmSidebar()">
      <i class="bi bi-list fs-5"></i>
    </button>
    <span class="page-title"><?= htmlspecialchars($admin_title ?? '') ?></span>
    <div class="d-flex align-items-center gap-2 ms-auto">
      <span class="d-none d-md-block" style="font-size:.8rem;color:var(--g400);"><?= date('D, M j Y') ?></span>
      <div class="adm-av" style="font-size:.75rem;"><?= $au_init ?></div>
    </div>
  </header>
  <main class="adm-content">
