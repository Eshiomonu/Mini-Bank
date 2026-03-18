<?php
require_once '../includes/db.php';
redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id); $stmt->execute();
$user = $stmt->get_result()->fetch_assoc(); $stmt->close();

$errors  = [];
$success = false;
$ref     = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $recipient_acct = sanitize($conn, $_POST['recipient_account'] ?? '');
    $amount         = floatval($_POST['amount'] ?? 0);
    $description    = sanitize($conn, $_POST['description'] ?? '');
    $pin            = $_POST['pin'] ?? '';

    // Validate
    if (empty($recipient_acct))             $errors[] = 'Recipient account number is required.';
    if ($recipient_acct === $user['account_number']) $errors[] = 'You cannot transfer to your own account.';
    if ($amount <= 0)                        $errors[] = 'Enter a valid amount greater than $0.';
    if ($amount > $user['balance'])          $errors[] = 'Insufficient balance for this transfer.';
    if (empty($pin))                         $errors[] = 'Transaction PIN is required.';
    if (!empty($pin) && $pin !== $user['transaction_pin']) $errors[] = 'Incorrect transaction PIN.';

    // Check recipient exists
    $recipient = null;
    if (empty($errors)) {
        $rStmt = $conn->prepare("SELECT id, first_name, last_name, account_type, status FROM users WHERE account_number = ?");
        $rStmt->bind_param("s", $recipient_acct); $rStmt->execute();
        $recipient = $rStmt->get_result()->fetch_assoc(); $rStmt->close();
        if (!$recipient)                          $errors[] = 'Recipient account not found.';
        elseif ($recipient['status'] !== 'Active') $errors[] = 'Recipient account is not active.';
    }

    if (empty($errors)) {
        // Deduct sender balance immediately (hold)
        $newBal = $user['balance'] - $amount;
        $upd = $conn->prepare("UPDATE users SET balance = ? WHERE id = ?");
        $upd->bind_param("di", $newBal, $user_id); $upd->execute(); $upd->close();

        // Insert transaction as PENDING — admin will approve/reject
        $ref = 'TXN' . strtoupper(substr(uniqid(), -7)) . rand(10,99);
        $type   = 'Transfer';
        $status = 'Pending';
        $sender = $user['first_name'] . ' ' . $user['last_name'];
        $recipientName = $recipient['first_name'] . ' ' . $recipient['last_name'];

        $tx = $conn->prepare("INSERT INTO transactions (user_id, type, amount, description, sender, recipient, status, reference) VALUES (?,?,?,?,?,?,?,?)");
        $tx->bind_param("isdsssss", $user_id, $type, $amount, $description, $sender, $recipientName, $status, $ref);
        $tx->execute(); $tx->close();

        // Refresh user data
        $user['balance'] = $newBal;
        $success = true;
    }
}

// Transfer history
$histStmt = $conn->prepare("SELECT * FROM transactions WHERE user_id = ? AND type IN ('Transfer','Debit') ORDER BY created_at DESC LIMIT 10");
$histStmt->bind_param("i", $user_id); $histStmt->execute();
$history = $histStmt->get_result()->fetch_all(MYSQLI_ASSOC); $histStmt->close();

$initials  = strtoupper(substr($user['first_name'],0,1).substr($user['last_name'],0,1));
$full_name = htmlspecialchars($user['first_name'].' '.$user['last_name']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Domestic Transfer — Standard Chartered Bank</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
:root {
  --primary: #1F1B44; --primary-d: #2D2870; --accent: #4F46E5;
  --gold: #F59E0B; --green: #16A34A; --green-lt: #DCFCE7;
  --red: #DC2626; --red-lt: #FEE2E2; --amber: #CA8A04; --amber-lt: #FEF9C3;
  --g50: #F9FAFB; --g100: #F3F4F6; --g200: #E5E7EB; --g400: #9CA3AF; --g600: #4B5563;
  --radius: 14px; --shadow: 0 2px 12px rgba(31,27,68,.07);
  --shadow-lg: 0 8px 32px rgba(31,27,68,.13); --sw: 265px; --th: 64px;
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'DM Sans',sans-serif;background:#EEF0FB;color:var(--primary);min-height:100vh;}
a{text-decoration:none;}
::-webkit-scrollbar{width:4px;height:4px;}
::-webkit-scrollbar-thumb{background:var(--g200);border-radius:99px;}

/* ---- sidebar (same as dashboard) ---- */
.sidebar{position:fixed;top:0;left:0;width:var(--sw);height:100vh;background:var(--primary);display:flex;flex-direction:column;z-index:1040;transition:transform .28s cubic-bezier(.4,0,.2,1);overflow:hidden;}
.sidebar::after{content:'';position:absolute;bottom:-90px;right:-80px;width:280px;height:280px;background:radial-gradient(circle,rgba(79,70,229,.28) 0%,transparent 68%);border-radius:50%;pointer-events:none;}
.sidebar-inner{display:flex;flex-direction:column;height:100%;position:relative;z-index:1;}
.s-brand{padding:1.35rem 1.5rem 1.1rem;border-bottom:1px solid rgba(255,255,255,.08);flex-shrink:0;}
.s-brand .bname{font-family:'Playfair Display',serif;font-size:1.15rem;font-weight:700;color:#fff;line-height:1;}
.s-brand .bname em{color:var(--gold);font-style:normal;}
.s-brand .bsub{font-size:.63rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:rgba(255,255,255,.28);margin-top:.3rem;}
.s-user{padding:.95rem 1.5rem;border-bottom:1px solid rgba(255,255,255,.07);flex-shrink:0;}
.s-av{width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,var(--accent),#7C3AED);display:flex;align-items:center;justify-content:center;font-size:.84rem;font-weight:700;color:#fff;flex-shrink:0;}
.s-uname{font-size:.88rem;font-weight:600;color:#fff;}
.s-uacct{font-size:.71rem;color:rgba(255,255,255,.38);}
.s-nav{flex:1;overflow-y:auto;padding:.6rem 0;scrollbar-width:none;}
.s-nav::-webkit-scrollbar{display:none;}
.s-section{font-size:.62rem;font-weight:700;letter-spacing:.15em;text-transform:uppercase;color:rgba(255,255,255,.28);padding:.85rem 1.5rem .28rem;}
.s-link{display:flex;align-items:center;gap:.8rem;padding:.62rem 1.5rem;color:rgba(255,255,255,.62);font-size:.87rem;font-weight:500;transition:all .18s;border-left:3px solid transparent;}
.s-link i{font-size:1rem;flex-shrink:0;}
.s-link:hover{color:#fff;background:rgba(255,255,255,.05);border-left-color:rgba(245,158,11,.45);}
.s-link.active{color:var(--gold);background:rgba(245,158,11,.08);border-left-color:var(--gold);}
.s-link.s-danger{color:rgba(252,165,165,.7);}
.s-link.s-danger:hover{color:#fca5a5;background:rgba(220,38,38,.07);border-left-color:#dc2626;}
.s-foot{padding:.7rem 1.5rem .9rem;border-top:1px solid rgba(255,255,255,.07);flex-shrink:0;}
.s-foot small{color:rgba(255,255,255,.22);font-size:.7rem;}
.s-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.52);z-index:1039;}
.s-overlay.show{display:block;}

/* ---- layout ---- */
.main-wrap{margin-left:var(--sw);min-height:100vh;display:flex;flex-direction:column;transition:margin-left .28s cubic-bezier(.4,0,.2,1);}
.topbar{height:var(--th);background:#fff;display:flex;align-items:center;gap:.8rem;padding:0 1.5rem;border-bottom:1px solid var(--g200);position:sticky;top:0;z-index:100;flex-shrink:0;}
.tb-title{font-family:'Playfair Display',serif;font-size:1.15rem;font-weight:700;color:var(--primary);flex:1;}
.tb-btn{width:38px;height:38px;border-radius:10px;border:1.5px solid var(--g200);background:#fff;color:var(--g600);display:flex;align-items:center;justify-content:center;font-size:1rem;transition:all .18s;cursor:pointer;}
.tb-btn:hover{border-color:var(--accent);color:var(--accent);}
.tb-av{width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--accent),#7C3AED);display:flex;align-items:center;justify-content:center;font-size:.8rem;font-weight:700;color:#fff;flex-shrink:0;}
.content{padding:1.5rem;flex:1;}

/* ---- form card ---- */
.form-card{background:#fff;border-radius:var(--radius);border:1.5px solid var(--g200);box-shadow:var(--shadow);overflow:hidden;}
.form-card-hdr{background:linear-gradient(135deg,var(--primary),var(--primary-d));padding:1.5rem 1.75rem;color:#fff;position:relative;overflow:hidden;}
.form-card-hdr::after{content:'';position:absolute;top:-50px;right:-50px;width:180px;height:180px;background:rgba(255,255,255,.06);border-radius:50%;}
.form-card-hdr h5{font-family:'Playfair Display',serif;font-size:1.2rem;margin-bottom:.25rem;position:relative;z-index:1;}
.form-card-hdr p{font-size:.82rem;color:rgba(255,255,255,.6);margin:0;position:relative;z-index:1;}
.form-card-body{padding:1.75rem;}

.form-label{font-weight:600;font-size:.85rem;color:var(--g600);margin-bottom:.35rem;}
.form-control,.form-select{border:1.5px solid var(--g200);border-radius:10px;padding:.7rem .95rem;font-size:.9rem;transition:border-color .18s,box-shadow .18s;font-family:'DM Sans',sans-serif;}
.form-control:focus,.form-select:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(79,70,229,.12);outline:none;}
.input-group-text{border:1.5px solid var(--g200);border-right:none;background:var(--g50);color:var(--g400);border-radius:10px 0 0 10px;}
.input-group .form-control{border-left:none;border-radius:0 10px 10px 0;}
.input-group .form-control:focus{border-left:none;}

/* pin input */
.pin-row{display:flex;gap:.5rem;}
.pin-cell{width:48px;height:52px;border:1.5px solid var(--g200);border-radius:10px;text-align:center;font-size:1.2rem;font-weight:700;transition:all .18s;font-family:'DM Sans',sans-serif;}
.pin-cell:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(79,70,229,.12);outline:none;}

/* recipient lookup */
.recipient-box{background:var(--g50);border:1.5px solid var(--g200);border-radius:10px;padding:1rem 1.2rem;display:none;}
.recipient-box.show{display:flex;align-items:center;gap:.8rem;}
.r-av{width:40px;height:40px;border-radius:50%;background:var(--accent);display:flex;align-items:center;justify-content:center;font-size:.85rem;font-weight:700;color:#fff;flex-shrink:0;}

/* notice banner */
.notice-banner{background:var(--amber-lt);border:1.5px solid #FDE68A;border-radius:10px;padding:.85rem 1rem;display:flex;gap:.75rem;align-items:flex-start;font-size:.84rem;}
.notice-banner i{color:var(--amber);font-size:1.1rem;margin-top:.05rem;flex-shrink:0;}

/* submit btn */
.btn-submit{background:var(--primary);color:#fff;border:none;border-radius:10px;padding:.8rem 2rem;font-weight:700;font-size:.95rem;width:100%;transition:all .22s;display:flex;align-items:center;justify-content:center;gap:.5rem;}
.btn-submit:hover{background:var(--accent);transform:translateY(-2px);box-shadow:0 8px 20px rgba(79,70,229,.3);}

/* history table */
.sec-card{background:#fff;border-radius:var(--radius);border:1.5px solid var(--g200);box-shadow:var(--shadow);overflow:hidden;}
.sec-card-hdr{padding:1rem 1.3rem;border-bottom:1px solid var(--g100);display:flex;align-items:center;justify-content:space-between;}
.sec-card-hdr .hdr-t{font-weight:700;font-size:.95rem;color:var(--primary);}
.tx-table{width:100%;border-collapse:collapse;}
.tx-table thead th{background:var(--g50);padding:.65rem 1.1rem;font-size:.72rem;font-weight:700;color:var(--g400);text-transform:uppercase;letter-spacing:.07em;border-bottom:1px solid var(--g200);white-space:nowrap;}
.tx-table tbody tr{border-bottom:1px solid var(--g100);transition:background .15s;}
.tx-table tbody tr:last-child{border-bottom:none;}
.tx-table tbody tr:hover{background:var(--g50);}
.tx-table tbody td{padding:.8rem 1.1rem;font-size:.84rem;vertical-align:middle;}
.pill{display:inline-flex;align-items:center;gap:.3rem;padding:.26rem .72rem;border-radius:50px;font-size:.72rem;font-weight:700;white-space:nowrap;}
.pill-green{background:var(--green-lt);color:var(--green);}
.pill-red{background:var(--red-lt);color:var(--red);}
.pill-amber{background:var(--amber-lt);color:var(--amber);}
.pill-gray{background:var(--g100);color:var(--g600);}

/* success overlay */
.success-card{text-align:center;padding:3rem 2rem;}
.success-icon{width:80px;height:80px;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 1.5rem;}

@media(max-width:991.98px){
  .sidebar{transform:translateX(-100%);}
  .sidebar.open{transform:translateX(0);box-shadow:6px 0 30px rgba(0,0,0,.3);}
  .main-wrap{margin-left:0!important;}
}
@media(max-width:575.98px){
  .content{padding:1rem;}
  .form-card-body{padding:1.2rem;}
  .pin-cell{width:42px;height:46px;}
}
</style>
</head>
<body>

<div class="s-overlay" id="sOverlay" onclick="closeSidebar()"></div>

<!-- SIDEBAR -->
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
      <a href="dashboard.php"     class="s-link"><i class="bi bi-grid-fill"></i> Dashboard</a>
      <a href="transfer.php"      class="s-link active"><i class="bi bi-arrow-left-right"></i> Domestic Transfer</a>
      <a href="wire-transfer.php" class="s-link"><i class="bi bi-globe-americas"></i> Wire Transfer</a>
      <a href="transactions.php"  class="s-link"><i class="bi bi-receipt-cutoff"></i> Transactions</a>
      <a href="loan.php"          class="s-link"><i class="bi bi-bank2"></i> Loan &amp; Mortgages</a>
      <div class="s-section">Account</div>
      <a href="virtual-card.php"  class="s-link"><i class="bi bi-credit-card-2-front"></i> Virtual Card</a>
      <a href="profile.php"       class="s-link"><i class="bi bi-person-fill"></i> My Profile</a>
      <a href="settings.php"      class="s-link"><i class="bi bi-gear-fill"></i> Settings</a>
      <div class="s-section">System</div>
      <a href="/logout.php" class="s-link s-danger"><i class="bi bi-box-arrow-left"></i> Logout</a>
    </nav>
    <div class="s-foot">
      <small><i class="bi bi-shield-check-fill me-1"></i>256-bit SSL Encrypted</small>
    </div>
  </div>
</aside>

<!-- MAIN WRAP -->
<div class="main-wrap">

  <header class="topbar">
    <button class="tb-btn d-lg-none border-0" onclick="openSidebar()">
      <i class="bi bi-list fs-5"></i>
    </button>
    <span class="tb-title">Domestic Transfer</span>
    <div class="d-flex align-items-center gap-2 ms-auto">
      <a href="dashboard.php" class="tb-btn" title="Dashboard"><i class="bi bi-arrow-left"></i></a>
      <div class="tb-av"><?= $initials ?></div>
    </div>
  </header>

  <main class="content">

    <?php if ($success): ?>
    <!-- SUCCESS STATE -->
    <div class="form-card">
      <div class="success-card">
        <div class="success-icon" style="background:var(--amber-lt);">
          <i class="bi bi-clock-fill" style="color:var(--amber);font-size:2rem;"></i>
        </div>
        <h4 style="font-family:'Playfair Display',serif;color:var(--primary);margin-bottom:.5rem;">Transfer Submitted!</h4>
        <p class="text-muted mb-3" style="font-size:.9rem;max-width:440px;margin:0 auto .5rem;">
          Your transfer of <strong><?= formatCurrency(floatval($_POST['amount'])) ?></strong> to account
          <strong><?= htmlspecialchars($_POST['recipient_account']) ?></strong> has been received and is
          <strong>pending approval</strong> by our team.
        </p>
        <div style="background:var(--amber-lt);border:1.5px solid #FDE68A;border-radius:10px;padding:1rem 1.5rem;display:inline-block;margin-bottom:2rem;">
          <div style="font-size:.75rem;color:var(--amber);font-weight:700;letter-spacing:.08em;text-transform:uppercase;margin-bottom:.3rem;">Reference Number</div>
          <div style="font-family:monospace;font-size:1.2rem;font-weight:700;color:var(--primary);"><?= htmlspecialchars($ref) ?></div>
        </div>
        <br>
        <div class="d-flex gap-3 justify-content-center flex-wrap">
          <a href="transfer.php" class="btn fw-bold" style="background:var(--primary);color:#fff;border-radius:10px;padding:.65rem 1.6rem;">
            <i class="bi bi-plus me-1"></i>New Transfer
          </a>
          <a href="transactions.php" class="btn fw-bold" style="border:1.5px solid var(--g200);border-radius:10px;padding:.65rem 1.6rem;color:var(--primary);">
            <i class="bi bi-receipt-cutoff me-1"></i>View History
          </a>
          <a href="dashboard.php" class="btn fw-bold" style="border:1.5px solid var(--g200);border-radius:10px;padding:.65rem 1.6rem;color:var(--primary);">
            <i class="bi bi-grid me-1"></i>Dashboard
          </a>
        </div>
      </div>
    </div>

    <?php else: ?>

    <div class="row g-4">

      <!-- Transfer Form -->
      <div class="col-lg-7">
        <div class="form-card">
          <div class="form-card-hdr">
            <h5><i class="bi bi-arrow-left-right me-2"></i>Domestic Transfer</h5>
            <p>Transfer funds to another Standard Chartered Bank account. All transfers require admin approval.</p>
          </div>
          <div class="form-card-body">

            <?php if (!empty($errors)): ?>
            <div class="alert alert-danger border-0 rounded-3 mb-4" style="font-size:.87rem;">
              <i class="bi bi-exclamation-triangle-fill me-2"></i>
              <strong>Please fix the following:</strong>
              <ul class="mb-0 mt-1 ps-3">
                <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
              </ul>
            </div>
            <?php endif; ?>

            <!-- Notice -->
            <div class="notice-banner mb-4">
              <i class="bi bi-info-circle-fill"></i>
              <div>
                <strong>Pending Approval</strong> — All domestic transfers are reviewed by our admin team before processing. Funds are held from your balance immediately and released to the recipient upon approval.
              </div>
            </div>

            <form method="POST" id="transferForm">

              <!-- Your Balance -->
              <div class="mb-4 p-3" style="background:#F0F4FF;border-radius:10px;border:1.5px solid #C7D2FE;">
                <div style="font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--accent);margin-bottom:.2rem;">Your Available Balance</div>
                <div style="font-family:'Playfair Display',serif;font-size:1.6rem;font-weight:700;color:var(--primary);"><?= formatCurrency($user['balance']) ?></div>
              </div>

              <!-- Recipient Account -->
              <div class="mb-3">
                <label class="form-label">Recipient Account Number <span class="text-danger">*</span></label>
                <div class="input-group">
                  <span class="input-group-text"><i class="bi bi-person-fill"></i></span>
                  <input type="text" name="recipient_account" id="recipientAcct" class="form-control"
                    value="<?= htmlspecialchars($_POST['recipient_account'] ?? '') ?>"
                    placeholder="10-digit account number" maxlength="10" required
                    oninput="lookupRecipient(this.value)">
                </div>
                <!-- Recipient preview box -->
                <div class="recipient-box mt-2" id="recipientBox">
                  <div class="r-av" id="rAv"></div>
                  <div>
                    <div style="font-weight:700;color:var(--primary);" id="rName"></div>
                    <div style="font-size:.78rem;color:var(--g400);" id="rType"></div>
                  </div>
                  <i class="bi bi-check-circle-fill ms-auto" style="color:var(--green);font-size:1.2rem;"></i>
                </div>
              </div>

              <!-- Amount -->
              <div class="mb-3">
                <label class="form-label">Amount <span class="text-danger">*</span></label>
                <div class="input-group">
                  <span class="input-group-text" style="border-right:none;font-weight:700;">$</span>
                  <input type="number" name="amount" id="amount" class="form-control"
                    value="<?= htmlspecialchars($_POST['amount'] ?? '') ?>"
                    placeholder="0.00" min="1" step="0.01" required
                    oninput="updateFee(this.value)">
                </div>
                <div class="d-flex justify-content-between mt-1">
                  <small class="text-muted">Minimum: $1.00</small>
                  <small id="feeNote" class="text-muted"></small>
                </div>
              </div>

              <!-- Description -->
              <div class="mb-4">
                <label class="form-label">Description / Narration</label>
                <input type="text" name="description" class="form-control"
                  value="<?= htmlspecialchars($_POST['description'] ?? '') ?>"
                  placeholder="e.g. Rent payment, Family support...">
              </div>

              <!-- PIN -->
              <div class="mb-4">
                <label class="form-label">Transaction PIN <span class="text-danger">*</span></label>
                <div class="pin-row">
                  <input class="pin-cell" type="password" maxlength="1" inputmode="numeric" id="p0">
                  <input class="pin-cell" type="password" maxlength="1" inputmode="numeric" id="p1">
                  <input class="pin-cell" type="password" maxlength="1" inputmode="numeric" id="p2">
                  <input class="pin-cell" type="password" maxlength="1" inputmode="numeric" id="p3">
                </div>
                <input type="hidden" name="pin" id="pinHidden">
                <div class="form-text mt-1">Enter your 4-digit transaction PIN to authorize this transfer</div>
              </div>

              <!-- Confirm summary -->
              <div id="transferSummary" style="display:none;" class="p-3 mb-4" style="background:var(--g50);" class="rounded-3">
                <div style="background:var(--g50);border-radius:10px;border:1.5px solid var(--g200);padding:1rem 1.2rem;">
                  <div style="font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--g400);margin-bottom:.75rem;">Transfer Summary</div>
                  <div class="d-flex justify-content-between mb-2" style="font-size:.88rem;">
                    <span style="color:var(--g600);">To</span>
                    <span style="font-weight:600;" id="sumTo">—</span>
                  </div>
                  <div class="d-flex justify-content-between mb-2" style="font-size:.88rem;">
                    <span style="color:var(--g600);">Amount</span>
                    <span style="font-weight:700;color:var(--primary);" id="sumAmt">—</span>
                  </div>
                  <div class="d-flex justify-content-between" style="font-size:.88rem;">
                    <span style="color:var(--g600);">Status</span>
                    <span class="pill pill-amber"><i class="bi bi-clock"></i> Pending Approval</span>
                  </div>
                </div>
              </div>

              <button type="submit" class="btn-submit" onclick="compilePIN()">
                <i class="bi bi-send-fill"></i> Submit Transfer
              </button>
            </form>
          </div>
        </div>
      </div>

      <!-- Info Panel -->
      <div class="col-lg-5">

        <!-- How it works -->
        <div class="form-card mb-3">
          <div class="sec-card-hdr">
            <span class="hdr-t">How it Works</span>
          </div>
          <div style="padding:1.25rem 1.4rem;">
            <?php
            $steps = [
              ['bi-send-fill',         'var(--accent)',  '#EEF2FF', 'Submit Transfer',   'Enter recipient details, amount, and your PIN to submit.'],
              ['bi-clock-fill',        'var(--amber)',   '#FEF9C3', 'Admin Review',       'Our team reviews and verifies the transfer request.'],
              ['bi-check-circle-fill', 'var(--green)',   '#DCFCE7', 'Funds Delivered',    'Approved transfers are credited to the recipient instantly.'],
            ];
            foreach ($steps as $i => $s): ?>
            <div class="d-flex gap-3 <?= $i < count($steps)-1 ? 'mb-4' : '' ?>">
              <div style="width:38px;height:38px;border-radius:10px;background:<?= $s[2] ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i class="bi <?= $s[0] ?>" style="color:<?= $s[1] ?>;"></i>
              </div>
              <div>
                <div style="font-weight:700;font-size:.88rem;color:var(--primary);margin-bottom:.15rem;"><?= $s[3] ?></div>
                <div style="font-size:.8rem;color:var(--g600);line-height:1.6;"><?= $s[4] ?></div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Transfer Limits -->
        <div class="form-card">
          <div class="sec-card-hdr">
            <span class="hdr-t">Transfer Limits</span>
          </div>
          <div style="padding:1.25rem 1.4rem;">
            <?php
            $limits = [
              ['Daily Limit',    '$50,000.00'],
              ['Per Transaction','$20,000.00'],
              ['Monthly Limit',  '$200,000.00'],
            ];
            foreach ($limits as $l): ?>
            <div class="d-flex justify-content-between align-items-center mb-3 pb-3" style="border-bottom:1px solid var(--g100);">
              <span style="font-size:.85rem;color:var(--g600);"><?= $l[0] ?></span>
              <span style="font-weight:700;font-size:.88rem;color:var(--primary);"><?= $l[1] ?></span>
            </div>
            <?php endforeach; ?>
            <div class="d-flex justify-content-between align-items-center">
              <span style="font-size:.85rem;color:var(--g600);">Processing Time</span>
              <span class="pill pill-amber"><i class="bi bi-clock"></i> 1-24 Hours</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <?php endif; ?>

    <!-- Transfer History -->
    <?php if (!$success && !empty($history)): ?>
    <div class="sec-card mt-4">
      <div class="sec-card-hdr">
        <span class="hdr-t">Recent Transfer History</span>
        <a href="transactions.php" style="border:1.5px solid var(--g200);border-radius:8px;padding:.28rem .8rem;font-size:.78rem;font-weight:600;color:var(--primary);background:#fff;transition:all .18s;">
          View All <i class="bi bi-arrow-right ms-1"></i>
        </a>
      </div>
      <div class="table-responsive">
        <table class="tx-table">
          <thead>
            <tr>
              <th>Reference</th>
              <th>Recipient</th>
              <th>Amount</th>
              <th>Date</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($history as $tx):
            $sPill = match($tx['status']) {
              'Completed' => ['pill-green', 'bi-check-circle-fill'],
              'Pending'   => ['pill-amber', 'bi-clock'],
              'Failed'    => ['pill-red',   'bi-x-circle-fill'],
              default     => ['pill-gray',  'bi-dash-circle'],
            };
          ?>
          <tr>
            <td><code style="font-size:.78rem;background:var(--g100);padding:.2rem .45rem;border-radius:5px;"><?= htmlspecialchars($tx['reference'] ?: '—') ?></code></td>
            <td style="font-weight:600;color:var(--primary);"><?= htmlspecialchars($tx['recipient'] ?: '—') ?></td>
            <td style="font-weight:700;color:var(--red);">−<?= formatCurrency($tx['amount']) ?></td>
            <td style="color:var(--g600);font-size:.8rem;white-space:nowrap;"><?= date('M d, Y', strtotime($tx['created_at'])) ?></td>
            <td><span class="pill <?= $sPill[0] ?>"><i class="bi <?= $sPill[1] ?>"></i> <?= htmlspecialchars($tx['status']) ?></span></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>

  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
/* Sidebar */
function openSidebar()  { document.getElementById('sidebar').classList.add('open'); document.getElementById('sOverlay').classList.add('show'); document.body.style.overflow='hidden'; }
function closeSidebar() { document.getElementById('sidebar').classList.remove('open'); document.getElementById('sOverlay').classList.remove('show'); document.body.style.overflow=''; }
window.addEventListener('resize', () => { if (window.innerWidth >= 992) closeSidebar(); });

/* PIN cells — auto-advance */
document.querySelectorAll('.pin-cell').forEach((cell, idx, cells) => {
  cell.addEventListener('input', () => {
    cell.value = cell.value.replace(/\D/,'');
    if (cell.value && idx < cells.length - 1) cells[idx+1].focus();
    updateSummary();
  });
  cell.addEventListener('keydown', e => {
    if (e.key === 'Backspace' && !cell.value && idx > 0) cells[idx-1].focus();
  });
});

function compilePIN() {
  const pin = ['p0','p1','p2','p3'].map(id => document.getElementById(id).value).join('');
  document.getElementById('pinHidden').value = pin;
}

/* Recipient lookup (AJAX-like via fetch) */
let lookupTimer;
function lookupRecipient(val) {
  clearTimeout(lookupTimer);
  const box = document.getElementById('recipientBox');
  if (val.length !== 10) { box.classList.remove('show'); updateSummary(); return; }
  lookupTimer = setTimeout(() => {
    fetch(`lookup-account.php?account=${encodeURIComponent(val)}`)
      .then(r => r.json())
      .then(data => {
        if (data.found) {
          document.getElementById('rAv').textContent   = data.initials;
          document.getElementById('rName').textContent = data.name;
          document.getElementById('rType').textContent = data.type + ' Account';
          box.classList.add('show');
        } else {
          box.classList.remove('show');
        }
        updateSummary();
      }).catch(() => box.classList.remove('show'));
  }, 400);
}

/* Fee note */
function updateFee(val) {
  const note = document.getElementById('feeNote');
  const amt  = parseFloat(val);
  note.textContent = amt > 0 ? `You will send $${amt.toFixed(2)}` : '';
  updateSummary();
}

/* Transfer summary */
function updateSummary() {
  const sumDiv = document.getElementById('transferSummary');
  const rName  = document.getElementById('rName').textContent;
  const amt    = parseFloat(document.getElementById('amount').value || 0);
  if (rName && amt > 0) {
    document.getElementById('sumTo').textContent  = rName;
    document.getElementById('sumAmt').textContent = '$' + amt.toFixed(2);
    sumDiv.style.display = 'block';
  } else {
    sumDiv.style.display = 'none';
  }
}
</script>
</body>
</html>
