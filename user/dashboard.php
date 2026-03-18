<?php
require_once '../includes/db.php';
redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$txStmt = $conn->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 8");
$txStmt->bind_param("i", $user_id);
$txStmt->execute();
$transactions = $txStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$txStmt->close();

$month = date('Y-m');
$statStmt = $conn->prepare("SELECT type, SUM(amount) as total FROM transactions WHERE user_id = ? AND DATE_FORMAT(created_at,'%Y-%m') = ? GROUP BY type");
$statStmt->bind_param("is", $user_id, $month);
$statStmt->execute();
$stats = [];
foreach ($statStmt->get_result()->fetch_all(MYSQLI_ASSOC) as $s) {
    $stats[$s['type']] = $s['total'];
}
$statStmt->close();

$txCountQ = $conn->prepare("SELECT COUNT(*) as c FROM transactions WHERE user_id=?");
$txCountQ->bind_param("i",$user_id); $txCountQ->execute();
$txTotal = $txCountQ->get_result()->fetch_assoc()['c']; $txCountQ->close();

$pendQ = $conn->prepare("SELECT COUNT(*) as c FROM transactions WHERE user_id=? AND status='Pending'");
$pendQ->bind_param("i",$user_id); $pendQ->execute();
$pendTotal = $pendQ->get_result()->fetch_assoc()['c']; $pendQ->close();

$initials  = strtoupper(substr($user['first_name'],0,1) . substr($user['last_name'],0,1));
$first     = htmlspecialchars($user['first_name']);
$full_name = htmlspecialchars($user['first_name'] . ' ' . $user['last_name']);
$hour      = (int)date('H');
$greeting  = $hour < 12 ? 'Morning' : ($hour < 17 ? 'Afternoon' : 'Evening');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard — Standard Chartered Bank</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
/* ======================================================
   VARIABLES
====================================================== */
:root {
  --primary:    #1F1B44;
  --primary-d:  #2D2870;
  --accent:     #4F46E5;
  --gold:       #F59E0B;
  --green:      #16A34A; --green-lt: #DCFCE7;
  --red:        #DC2626; --red-lt:   #FEE2E2;
  --blue:       #2563EB; --blue-lt:  #DBEAFE;
  --amber:      #CA8A04; --amber-lt: #FEF9C3;
  --g50:  #F9FAFB; --g100: #F3F4F6;
  --g200: #E5E7EB; --g400: #9CA3AF; --g600: #4B5563;
  --radius: 14px;
  --shadow: 0 2px 12px rgba(31,27,68,.07);
  --shadow-lg: 0 8px 32px rgba(31,27,68,.13);
  --sw: 265px;       /* sidebar width */
  --th: 64px;        /* topbar height */
}

/* ======================================================
   RESET / BASE
====================================================== */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body   { font-family: 'DM Sans', sans-serif; background: #EEF0FB; color: var(--primary); min-height: 100vh; }
a      { text-decoration: none; }
button { font-family: inherit; cursor: pointer; }
::-webkit-scrollbar { width: 4px; height: 4px; }
::-webkit-scrollbar-thumb { background: var(--g200); border-radius: 99px; }

/* ======================================================
   SIDEBAR
====================================================== */
.sidebar {
  position: fixed; top: 0; left: 0;
  width: var(--sw); height: 100vh;
  background: var(--primary);
  display: flex; flex-direction: column;
  z-index: 1040;
  transition: transform .28s cubic-bezier(.4,0,.2,1);
  overflow: hidden;
}
/* decorative glow */
.sidebar::after {
  content: '';
  position: absolute; bottom: -90px; right: -80px;
  width: 280px; height: 280px;
  background: radial-gradient(circle, rgba(79,70,229,.28) 0%, transparent 68%);
  border-radius: 50%; pointer-events: none;
}
.sidebar-inner { display: flex; flex-direction: column; height: 100%; position: relative; z-index: 1; }

/* brand */
.s-brand {
  padding: 1.35rem 1.5rem 1.1rem;
  border-bottom: 1px solid rgba(255,255,255,.08);
  flex-shrink: 0;
}
.s-brand .bname {
  font-family: 'Playfair Display', serif;
  font-size: 1.15rem; font-weight: 700; color: #fff; line-height: 1;
}
.s-brand .bname em { color: var(--gold); font-style: normal; }
.s-brand .bsub  {
  font-size: .63rem; font-weight: 700; letter-spacing: .14em;
  text-transform: uppercase; color: rgba(255,255,255,.28); margin-top: .3rem;
}

/* user card */
.s-user {
  padding: .95rem 1.5rem;
  border-bottom: 1px solid rgba(255,255,255,.07);
  flex-shrink: 0;
}
.s-av {
  width: 38px; height: 38px; border-radius: 50%;
  background: linear-gradient(135deg, var(--accent), #7C3AED);
  display: flex; align-items: center; justify-content: center;
  font-size: .84rem; font-weight: 700; color: #fff; flex-shrink: 0;
}
.s-uname { font-size: .88rem; font-weight: 600; color: #fff; }
.s-uacct { font-size: .71rem; color: rgba(255,255,255,.38); }

/* nav */
.s-nav { flex: 1; overflow-y: auto; padding: .6rem 0; scrollbar-width: none; }
.s-nav::-webkit-scrollbar { display: none; }

.s-section {
  font-size: .62rem; font-weight: 700; letter-spacing: .15em;
  text-transform: uppercase; color: rgba(255,255,255,.28);
  padding: .85rem 1.5rem .28rem;
}
.s-link {
  display: flex; align-items: center; gap: .8rem;
  padding: .62rem 1.5rem;
  color: rgba(255,255,255,.62);
  font-size: .87rem; font-weight: 500;
  transition: all .18s;
  border-left: 3px solid transparent;
}
.s-link i { font-size: 1rem; flex-shrink: 0; }
.s-link:hover          { color: #fff; background: rgba(255,255,255,.05); border-left-color: rgba(245,158,11,.45); }
.s-link.active         { color: var(--gold); background: rgba(245,158,11,.08); border-left-color: var(--gold); }
.s-link.s-danger       { color: rgba(252,165,165,.7); }
.s-link.s-danger:hover { color: #fca5a5; background: rgba(220,38,38,.07); border-left-color: #dc2626; }

/* sidebar bottom */
.s-foot {
  padding: .7rem 1.5rem .9rem;
  border-top: 1px solid rgba(255,255,255,.07);
  flex-shrink: 0;
}
.s-foot small { color: rgba(255,255,255,.22); font-size: .7rem; }

/* ======================================================
   OVERLAY (mobile)
====================================================== */
.s-overlay {
  display: none; position: fixed; inset: 0;
  background: rgba(0,0,0,.52); z-index: 1039;
}
.s-overlay.show { display: block; }

/* ======================================================
   MAIN WRAP
====================================================== */
.main-wrap {
  margin-left: var(--sw);
  min-height: 100vh;
  display: flex; flex-direction: column;
  transition: margin-left .28s cubic-bezier(.4,0,.2,1);
}

/* ======================================================
   TOPBAR
====================================================== */
.topbar {
  height: var(--th);
  background: #fff;
  display: flex; align-items: center; gap: .8rem;
  padding: 0 1.5rem;
  border-bottom: 1px solid var(--g200);
  position: sticky; top: 0; z-index: 100;
  flex-shrink: 0;
  box-shadow: 0 1px 0 var(--g100);
}
.tb-title {
  font-family: 'Playfair Display', serif;
  font-size: 1.15rem; font-weight: 700; color: var(--primary);
  flex: 1;
}
.tb-btn {
  width: 38px; height: 38px; border-radius: 10px;
  border: 1.5px solid var(--g200); background: #fff;
  color: var(--g600); display: flex; align-items: center;
  justify-content: center; font-size: 1rem;
  transition: all .18s;
}
.tb-btn:hover { border-color: var(--accent); color: var(--accent); background: #f5f3ff; }
.tb-av {
  width: 36px; height: 36px; border-radius: 50%;
  background: linear-gradient(135deg, var(--accent), #7C3AED);
  display: flex; align-items: center; justify-content: center;
  font-size: .8rem; font-weight: 700; color: #fff; flex-shrink: 0;
}

/* ======================================================
   CONTENT
====================================================== */
.content { padding: 1.5rem; flex: 1; }

.greeting h5 {
  font-family: 'Playfair Display', serif;
  font-size: 1.3rem; font-weight: 700; color: var(--primary); margin-bottom: .2rem;
}
.greeting p { font-size: .87rem; color: var(--g600); margin: 0 0 1.5rem; }

/* ======================================================
   BALANCE CARD
====================================================== */
.balance-card {
  background: linear-gradient(135deg, var(--primary) 0%, var(--primary-d) 55%, #3730A3 100%);
  border-radius: var(--radius); padding: 1.75rem;
  color: #fff; position: relative; overflow: hidden;
  box-shadow: var(--shadow-lg); height: 100%;
  min-height: 220px;
}
.balance-card::before {
  content: ''; position: absolute;
  top: -70px; right: -60px;
  width: 220px; height: 220px;
  background: rgba(255,255,255,.055); border-radius: 50%;
}
.balance-card::after {
  content: ''; position: absolute;
  bottom: -60px; left: 10px;
  width: 160px; height: 160px;
  background: rgba(245,158,11,.1); border-radius: 50%;
}
.bc-inner { position: relative; z-index: 1; height: 100%; display: flex; flex-direction: column; }
.bc-top-row { display: flex; align-items: center; justify-content: space-between; margin-bottom: .3rem; }
.bc-label { font-size: .72rem; font-weight: 600; letter-spacing: .1em; text-transform: uppercase; color: rgba(255,255,255,.5); }
.bc-eye   { background: none; border: none; color: rgba(255,255,255,.5); font-size: 1rem; padding: 0; transition: color .18s; }
.bc-eye:hover { color: #fff; }
.bc-acct  { font-size: .8rem; color: rgba(255,255,255,.45); margin-bottom: .9rem; }
.bc-amount {
  font-family: 'Playfair Display', serif;
  font-size: 2.5rem; font-weight: 700; line-height: 1;
  margin-bottom: 1rem; letter-spacing: -.01em;
}
.bc-amount sup { font-size: 1.3rem; vertical-align: super; opacity: .7; }
.bc-chip {
  display: inline-flex; align-items: center; gap: .4rem;
  background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.16);
  padding: .28rem .85rem; border-radius: 50px;
  font-size: .76rem; font-weight: 600; color: rgba(255,255,255,.8);
  margin-bottom: 1.2rem;
}
.bc-actions { display: flex; gap: .6rem; flex-wrap: wrap; margin-top: auto; }
.bc-btn {
  display: inline-flex; align-items: center; gap: .4rem;
  background: rgba(255,255,255,.13); border: 1px solid rgba(255,255,255,.2);
  color: #fff; border-radius: 8px;
  padding: .42rem .95rem; font-size: .8rem; font-weight: 600;
  transition: all .18s;
}
.bc-btn:hover  { background: rgba(255,255,255,.22); color: #fff; }
.bc-btn.bc-gold { background: var(--gold); border-color: var(--gold); color: var(--primary); }
.bc-btn.bc-gold:hover { background: #D97706; }

/* ======================================================
   STAT CARDS
====================================================== */
.stat-card {
  background: #fff; border-radius: var(--radius);
  border: 1.5px solid var(--g200);
  padding: 1.2rem 1.3rem;
  box-shadow: var(--shadow);
  display: flex; flex-direction: column;
  height: 100%;
}
.sc-top { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: .6rem; }
.sc-lbl { font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: var(--g400); }
.sc-ico {
  width: 40px; height: 40px; border-radius: 10px;
  display: flex; align-items: center; justify-content: center; font-size: 1.05rem;
}
.sc-val { font-family: 'Playfair Display', serif; font-size: 1.5rem; font-weight: 700; color: var(--primary); line-height: 1; }
.sc-sub { font-size: .76rem; color: var(--g400); margin-top: .5rem; }
.sc-sub b { color: var(--primary); }

/* ======================================================
   QUICK ACTIONS
====================================================== */
.sec-label {
  font-size: .72rem; font-weight: 700; letter-spacing: .1em;
  text-transform: uppercase; color: var(--g400); margin-bottom: .85rem;
}
.qa-wrap { display: grid; grid-template-columns: repeat(6,1fr); gap: .6rem; }
@media (max-width:991px)  { .qa-wrap { grid-template-columns: repeat(3,1fr); } }
@media (max-width:575px)  { .qa-wrap { grid-template-columns: repeat(3,1fr); } }

.qa-card {
  background: #fff; border: 1.5px solid var(--g200);
  border-radius: var(--radius); padding: .9rem .7rem;
  text-align: center; display: flex; flex-direction: column;
  align-items: center; gap: .45rem;
  transition: all .2s; box-shadow: var(--shadow);
}
.qa-card:hover {
  border-color: var(--accent); transform: translateY(-4px);
  box-shadow: 0 10px 28px rgba(79,70,229,.14);
}
.qa-ico {
  width: 44px; height: 44px; border-radius: 12px;
  display: flex; align-items: center; justify-content: center;
  font-size: 1.2rem;
}
.qa-lbl { font-size: .78rem; font-weight: 700; color: var(--primary); }
.qa-sub { font-size: .68rem; color: var(--g400); }

/* ======================================================
   SECTION CARD (transactions)
====================================================== */
.sec-card {
  background: #fff; border-radius: var(--radius);
  border: 1.5px solid var(--g200); box-shadow: var(--shadow);
  overflow: hidden;
}
.sec-card-hdr {
  padding: 1rem 1.3rem;
  border-bottom: 1px solid var(--g100);
  display: flex; align-items: center; justify-content: space-between;
}
.sec-card-hdr .hdr-title { font-weight: 700; font-size: .95rem; color: var(--primary); }
.view-all-btn {
  border: 1.5px solid var(--g200); border-radius: 8px;
  padding: .28rem .8rem; font-size: .78rem; font-weight: 600;
  color: var(--primary); background: #fff; transition: all .18s;
}
.view-all-btn:hover { border-color: var(--accent); color: var(--accent); }

/* ======================================================
   TRANSACTIONS TABLE
====================================================== */
.tx-table { width: 100%; border-collapse: collapse; }
.tx-table thead th {
  background: var(--g50);
  padding: .7rem 1.2rem;
  font-size: .72rem; font-weight: 700; color: var(--g400);
  text-transform: uppercase; letter-spacing: .07em;
  border-bottom: 1px solid var(--g200); white-space: nowrap;
}
.tx-table tbody tr { border-bottom: 1px solid var(--g100); transition: background .15s; }
.tx-table tbody tr:last-child { border-bottom: none; }
.tx-table tbody tr:hover { background: var(--g50); }
.tx-table tbody td { padding: .8rem 1.2rem; font-size: .85rem; vertical-align: middle; }

.tx-ico {
  width: 36px; height: 36px; border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  font-size: .9rem; flex-shrink: 0;
}
.tx-desc { font-weight: 600; color: var(--primary); }
.tx-meta { font-size: .74rem; color: var(--g400); margin-top: .08rem; }
.tx-amt  { font-weight: 700; font-size: .88rem; white-space: nowrap; }

.pill {
  display: inline-flex; align-items: center; gap: .3rem;
  padding: .26rem .72rem; border-radius: 50px;
  font-size: .73rem; font-weight: 700; white-space: nowrap;
}
.pill-green  { background: var(--green-lt); color: var(--green); }
.pill-red    { background: var(--red-lt);   color: var(--red); }
.pill-blue   { background: var(--blue-lt);  color: var(--blue); }
.pill-amber  { background: var(--amber-lt); color: var(--amber); }
.pill-gray   { background: var(--g100);     color: var(--g600); }

.empty-tx { padding: 3rem 1rem; text-align: center; }
.empty-tx i { font-size: 2.5rem; color: var(--g200); display: block; margin-bottom: .75rem; }
.empty-tx p { color: var(--g400); margin: 0; font-size: .9rem; }

/* ======================================================
   RESPONSIVE
====================================================== */
@media (max-width: 991.98px) {
  .sidebar   { transform: translateX(-100%); }
  .sidebar.open { transform: translateX(0); box-shadow: 6px 0 30px rgba(0,0,0,.3); }
  .main-wrap { margin-left: 0 !important; }
}
@media (max-width: 575.98px) {
  .content   { padding: 1rem; }
  .bc-amount { font-size: 2rem; }
  .balance-card { padding: 1.4rem; }
  .tx-table thead th:nth-child(2),
  .tx-table tbody td:nth-child(2) { display: none; }
}
</style>
</head>
<body>

<!-- Overlay -->
<div class="s-overlay" id="sOverlay" onclick="closeSidebar()"></div>

<!-- ======================================================
     SIDEBAR
====================================================== -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-inner">

    <div class="s-brand">
      <div class="bname"><em>Standard</em> Chartered Bank</div>
      <div class="bsub">Online Banking Portal</div>
    </div>

    <div class="s-user">
      <div class="d-flex align-items-center gap-2">
        <div class="s-av"><?= $initials ?></div>
        <div>
          <div class="s-uname"><?= $full_name ?></div>
          <div class="s-uacct"><?= htmlspecialchars($user['account_number']) ?></div>
        </div>
      </div>
    </div>

    <nav class="s-nav">
      <div class="s-section">Main</div>
      <a href="dashboard.php"    class="s-link active"><i class="bi bi-grid-fill"></i> Dashboard</a>
      <a href="transfer.php"     class="s-link"><i class="bi bi-arrow-left-right"></i> Domestic Transfer</a>
      <a href="wire-transfer.php" class="s-link"><i class="bi bi-globe-americas"></i> Wire Transfer</a>
      <a href="transactions.php" class="s-link"><i class="bi bi-receipt-cutoff"></i> Transactions</a>
      <a href="loan.php"         class="s-link"><i class="bi bi-bank2"></i> Loan &amp; Mortgages</a>

      <div class="s-section">Account</div>
      <a href="virtual-card.php" class="s-link"><i class="bi bi-credit-card-2-front"></i> Virtual Card</a>
      <a href="profile.php"      class="s-link"><i class="bi bi-person-fill"></i> My Profile</a>
      <a href="settings.php"     class="s-link"><i class="bi bi-gear-fill"></i> Settings</a>

      <div class="s-section">System</div>
      <a href="/logout.php" class="s-link s-danger"><i class="bi bi-box-arrow-left"></i> Logout</a>
    </nav>

    <div class="s-foot">
      <small><i class="bi bi-shield-check-fill me-1"></i>256-bit SSL Encrypted &mdash; Secure Session</small>
    </div>
  </div>
</aside>

<!-- ======================================================
     MAIN WRAP
====================================================== -->
<div class="main-wrap" id="mainWrap">

  <!-- TOPBAR -->
  <header class="topbar">
    <button class="tb-btn d-lg-none border-0" onclick="openSidebar()">
      <i class="bi bi-list fs-5"></i>
    </button>
    <span class="tb-title">Dashboard</span>
    <div class="d-flex align-items-center gap-2 ms-auto">
      <a href="transfer.php" class="tb-btn d-none d-md-flex" title="New Transfer">
        <i class="bi bi-plus-lg"></i>
      </a>
      <button class="tb-btn" title="Notifications">
        <i class="bi bi-bell"></i>
      </button>
      <div class="tb-av" title="<?= $full_name ?>"><?= $initials ?></div>
    </div>
  </header>

  <!-- CONTENT -->
  <main class="content">

    <!-- Greeting -->
    <div class="greeting">
      <h5>Good <?= $greeting ?>, <?= $first ?>! 👋</h5>
      <p>Here's a quick look at your account today — <?= date('l, F j, Y') ?></p>
    </div>

    <!-- ── Row 1: Balance + 4 Stat Cards ── -->
    <div class="row g-3 mb-3">

      <!-- Balance Card -->
      <div class="col-lg-4 col-md-6">
        <div class="balance-card">
          <div class="bc-inner">
            <div class="bc-top-row">
              <div class="bc-label">Available Balance</div>
              <button class="bc-eye" id="balToggle" onclick="toggleBalance()" title="Show/Hide">
                <i class="bi bi-eye" id="balEye"></i>
              </button>
            </div>
            <div class="bc-acct">
              <i class="bi bi-bank2 me-1"></i><?= htmlspecialchars($user['account_number']) ?>
            </div>
            <div class="bc-amount" id="balAmount">
              <sup>$</sup><?= number_format($user['balance'], 2) ?>
            </div>
            <div class="bc-chip">
              <i class="bi bi-shield-check-fill"></i>
              <?= htmlspecialchars($user['account_type']) ?> &bull;
              <span style="color:<?= $user['status']==='Active' ? '#6EE7B7' : '#FCA5A5' ?>;">
                <?= htmlspecialchars($user['status']) ?>
              </span>
            </div>
            <div class="bc-actions">
              <a href="transfer.php"    class="bc-btn bc-gold"><i class="bi bi-arrow-up-right"></i> Transfer</a>
              <a href="transactions.php" class="bc-btn"><i class="bi bi-list-ul"></i> History</a>
            </div>
          </div>
        </div>
      </div>

      <!-- Stat Cards -->
      <div class="col-lg-8 col-md-6">
        <div class="row g-3 h-100">

          <div class="col-6 col-xl-3">
            <div class="stat-card">
              <div class="sc-top">
                <div class="sc-lbl">Income</div>
                <div class="sc-ico" style="background:var(--green-lt);">
                  <i class="bi bi-arrow-down-circle-fill" style="color:var(--green);"></i>
                </div>
              </div>
              <div class="sc-val"><?= formatCurrency($stats['Credit'] ?? 0) ?></div>
              <div class="sc-sub">Credits <b>this month</b></div>
            </div>
          </div>

          <div class="col-6 col-xl-3">
            <div class="stat-card">
              <div class="sc-top">
                <div class="sc-lbl">Expenses</div>
                <div class="sc-ico" style="background:var(--red-lt);">
                  <i class="bi bi-arrow-up-circle-fill" style="color:var(--red);"></i>
                </div>
              </div>
              <div class="sc-val"><?= formatCurrency(($stats['Debit']??0)+($stats['Transfer']??0)) ?></div>
              <div class="sc-sub">Debits <b>this month</b></div>
            </div>
          </div>

          <div class="col-6 col-xl-3">
            <div class="stat-card">
              <div class="sc-top">
                <div class="sc-lbl">All Transactions</div>
                <div class="sc-ico" style="background:var(--blue-lt);">
                  <i class="bi bi-receipt-cutoff" style="color:var(--blue);"></i>
                </div>
              </div>
              <div class="sc-val"><?= number_format($txTotal) ?></div>
              <div class="sc-sub">Total <b>all time</b></div>
            </div>
          </div>

          <div class="col-6 col-xl-3">
            <div class="stat-card">
              <div class="sc-top">
                <div class="sc-lbl">Pending</div>
                <div class="sc-ico" style="background:var(--amber-lt);">
                  <i class="bi bi-clock-fill" style="color:var(--amber);"></i>
                </div>
              </div>
              <div class="sc-val"><?= $pendTotal ?></div>
              <div class="sc-sub">Awaiting <b>approval</b></div>
            </div>
          </div>

        </div>
      </div>
    </div>

    <!-- ── Quick Actions ── -->
    <div class="mb-3">
      <div class="sec-label">Quick Actions</div>
      <div class="qa-wrap">
        <?php
        $qas = [
          ['transfer.php',       '#DCFCE7','#16A34A','bi-arrow-up-right-circle-fill','Transfer',  'Send Money'],
          ['wire-transfer.php',  '#DBEAFE','#2563EB','bi-globe-americas',            'Wire',       'International'],
          ['transactions.php',   '#F3E8FF','#7C3AED','bi-receipt-cutoff',            'History',    'View All'],
          ['loan.php',           '#FFF7ED','#EA580C','bi-bank2',                     'Loans',      'Apply Now'],
          ['virtual-card.php',   '#FDF2F8','#BE185D','bi-credit-card-2-front-fill',  'Card',       'Virtual'],
          ['profile.php',        '#F0FDF4','#15803D','bi-person-circle',             'Profile',    'My Account'],
        ];
        foreach ($qas as $q): ?>
        <a href="<?= $q[0] ?>" class="qa-card">
          <div class="qa-ico" style="background:<?= $q[1] ?>;">
            <i class="bi <?= $q[3] ?>" style="color:<?= $q[2] ?>;"></i>
          </div>
          <div class="qa-lbl"><?= $q[4] ?></div>
          <div class="qa-sub"><?= $q[5] ?></div>
        </a>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- ── Recent Transactions ── -->
    <div class="sec-card">
      <div class="sec-card-hdr">
        <span class="hdr-title">Recent Transactions</span>
        <a href="transactions.php" class="view-all-btn">
          View All <i class="bi bi-arrow-right ms-1"></i>
        </a>
      </div>

      <?php if (empty($transactions)): ?>
      <div class="empty-tx">
        <i class="bi bi-receipt"></i>
        <p class="fw-semibold" style="color:var(--g600); margin-bottom:.25rem;">No transactions yet</p>
        <p>Your transaction history will appear here.</p>
      </div>
      <?php else: ?>
      <div class="table-responsive">
        <table class="tx-table">
          <thead>
            <tr>
              <th>Description</th>
              <th>Type</th>
              <th>Amount</th>
              <th>Date</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($transactions as $tx):
            $isC  = $tx['type'] === 'Credit';
            $iBg  = $isC ? 'var(--green-lt)' : 'var(--red-lt)';
            $iCl  = $isC ? 'var(--green)'    : 'var(--red)';
            $iIco = $isC ? 'bi-arrow-down-left' : 'bi-arrow-up-right';
            $aCl  = $isC ? 'var(--green)'  : 'var(--red)';
            $aPfx = $isC ? '+' : '−';
            $sPill = match($tx['status']) {
              'Completed' => ['pill-green', 'bi-check-circle-fill'],
              'Pending'   => ['pill-amber', 'bi-clock'],
              'Failed'    => ['pill-red',   'bi-x-circle-fill'],
              default     => ['pill-gray',  'bi-dash-circle'],
            };
          ?>
          <tr>
            <td>
              <div class="d-flex align-items-center gap-2">
                <div class="tx-ico" style="background:<?= $iBg ?>;">
                  <i class="bi <?= $iIco ?>" style="color:<?= $iCl ?>;"></i>
                </div>
                <div>
                  <div class="tx-desc"><?= htmlspecialchars($tx['description'] ?: $tx['type']) ?></div>
                  <?php if (!empty($tx['sender'])): ?>
                  <div class="tx-meta">From: <?= htmlspecialchars($tx['sender']) ?></div>
                  <?php elseif (!empty($tx['recipient'])): ?>
                  <div class="tx-meta">To: <?= htmlspecialchars($tx['recipient']) ?></div>
                  <?php endif; ?>
                </div>
              </div>
            </td>
            <td>
              <span class="pill <?= $isC ? 'pill-green' : 'pill-red' ?>">
                <?= htmlspecialchars($tx['type']) ?>
              </span>
            </td>
            <td>
              <span class="tx-amt" style="color:<?= $aCl ?>;">
                <?= $aPfx . formatCurrency($tx['amount']) ?>
              </span>
            </td>
            <td style="color:var(--g600); font-size:.8rem; white-space:nowrap;">
              <?= date('M d, Y', strtotime($tx['created_at'])) ?>
            </td>
            <td>
              <span class="pill <?= $sPill[0] ?>">
                <i class="bi <?= $sPill[1] ?>"></i>
                <?= htmlspecialchars($tx['status']) ?>
              </span>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>

  </main>
</div><!-- /main-wrap -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
/* sidebar toggle */
function openSidebar()  {
  document.getElementById('sidebar').classList.add('open');
  document.getElementById('sOverlay').classList.add('show');
  document.body.style.overflow = 'hidden';
}
function closeSidebar() {
  document.getElementById('sidebar').classList.remove('open');
  document.getElementById('sOverlay').classList.remove('show');
  document.body.style.overflow = '';
}
window.addEventListener('resize', () => { if (window.innerWidth >= 992) closeSidebar(); });

/* balance hide/show */
const realBal = '<?= '$' . number_format($user['balance'], 2) ?>';
let balHidden = false;
function toggleBalance() {
  balHidden = !balHidden;
  const el  = document.getElementById('balAmount');
  const eye = document.getElementById('balEye');
  el.innerHTML  = balHidden
    ? '<sup style="font-size:1.2rem;opacity:.7;">$</sup>•••••'
    : '<sup>$</sup><?= number_format($user['balance'], 2) ?>';
  eye.className = balHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
}
</script>
</body>
</html>
