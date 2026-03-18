<?php
require_once '../includes/db.php';
redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param("i",$user_id); $stmt->execute();
$user = $stmt->get_result()->fetch_assoc(); $stmt->close();

$page_title  = 'Wire Transfer';
$active_link = 'wire-transfer.php';

$errors = []; $success = false; $newRef = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bank_name   = sanitize($conn, $_POST['bank_name']      ?? '');
    $acct_name   = sanitize($conn, $_POST['account_name']   ?? '');
    $acct_number = sanitize($conn, $_POST['account_number'] ?? '');
    $routing     = sanitize($conn, $_POST['routing_number'] ?? '');
    $swift       = sanitize($conn, $_POST['swift_code']     ?? '');
    $country     = sanitize($conn, $_POST['country']        ?? '');
    $amount      = floatval($_POST['amount'] ?? 0);
    $description = sanitize($conn, $_POST['description']    ?? '');
    $pin         = $_POST['pin'] ?? '';

    if (empty($bank_name))   $errors[] = 'Bank name is required.';
    if (empty($acct_name))   $errors[] = 'Account name is required.';
    if (empty($acct_number)) $errors[] = 'Account/IBAN number is required.';
    if (empty($country))     $errors[] = 'Country is required.';
    if ($amount <= 0)        $errors[] = 'Enter a valid amount.';
    if ($amount > $user['balance']) $errors[] = 'Insufficient balance.';
    if ($pin !== $user['transaction_pin']) $errors[] = 'Incorrect transaction PIN.';

    if (empty($errors)) {
        $newBal = $user['balance'] - $amount;
        $upd = $conn->prepare("UPDATE users SET balance=? WHERE id=?");
        $upd->bind_param("di",$newBal,$user_id); $upd->execute(); $upd->close();

        $newRef = 'WR'.strtoupper(substr(uniqid(),-7)).rand(10,99);
        $type   = 'Wire Transfer';
        $status = 'Pending';
        $sender = $user['first_name'].' '.$user['last_name'];
        $desc   = $description ?: "Wire to $acct_name at $bank_name";

        $tx = $conn->prepare("
            INSERT INTO transactions
                (user_id, type, amount, description, sender, recipient, status, reference,
                 wire_bank_name, wire_account_name, wire_acct_number,
                 wire_routing, wire_swift, wire_country)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ");
        $tx->bind_param("isdsssssssssss",
            $user_id, $type, $amount, $desc, $sender, $acct_name, $status, $newRef,
            $bank_name, $acct_name, $acct_number, $routing, $swift, $country
        );
        $tx->execute(); $tx->close();

        $user['balance'] = $newBal;
        $success = true;
    }
}

$history = $conn->prepare("
    SELECT * FROM transactions
    WHERE user_id=? AND type='Wire Transfer'
    ORDER BY created_at DESC LIMIT 10
");
$history->bind_param("i",$user_id); $history->execute();
$wires = $history->get_result()->fetch_all(MYSQLI_ASSOC); $history->close();

require_once '../includes/user_layout.php';
?>

<style>
.form-card{background:#fff;border-radius:var(--radius);border:1.5px solid var(--g200);box-shadow:var(--shadow);overflow:hidden;}
.fhdr{background:linear-gradient(135deg,var(--primary),var(--primary-d));padding:1.5rem 1.75rem;color:#fff;position:relative;overflow:hidden;}
.fhdr::after{content:'';position:absolute;top:-50px;right:-50px;width:180px;height:180px;background:rgba(255,255,255,.06);border-radius:50%;}
.fhdr h5{font-family:'Playfair Display',serif;font-size:1.2rem;margin-bottom:.25rem;position:relative;z-index:1;}
.fhdr p{font-size:.82rem;color:rgba(255,255,255,.6);margin:0;position:relative;z-index:1;}
.fbody{padding:1.75rem;}
.notice{background:var(--amber-lt);border:1.5px solid #FDE68A;border-radius:10px;padding:.85rem 1rem;display:flex;gap:.75rem;align-items:flex-start;font-size:.84rem;margin-bottom:1.5rem;}
.notice i{color:var(--amber);font-size:1.1rem;flex-shrink:0;}
.pin-row{display:flex;gap:.5rem;}
.pin-cell{width:48px;height:52px;border:1.5px solid var(--g200);border-radius:10px;text-align:center;font-size:1.2rem;font-weight:700;transition:all .18s;}
.pin-cell:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(79,70,229,.12);outline:none;}
.section-sep{font-size:.72rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--accent);border-bottom:2px solid var(--g100);padding-bottom:.4rem;margin:1.5rem 0 1rem;}
.admin-note{background:#FFFBEB;border:1.5px solid #FDE68A;border-radius:8px;padding:.6rem .85rem;font-size:.8rem;color:#92400E;margin-top:.5rem;display:flex;gap:.5rem;align-items:flex-start;}
.admin-note i{color:var(--amber);flex-shrink:0;margin-top:1px;}
.wire-timeline{display:flex;gap:0;position:relative;margin:1rem 0 .25rem;}
.wire-timeline::before{content:'';position:absolute;top:16px;left:16px;right:16px;height:2px;background:var(--g200);z-index:0;}
.wt-step{display:flex;flex-direction:column;align-items:center;flex:1;position:relative;z-index:1;}
.wt-dot{width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.8rem;border:2.5px solid var(--g200);background:#fff;margin-bottom:.35rem;}
.wt-dot.done{background:#16a34a;border-color:#16a34a;color:#fff;}
.wt-dot.active{background:var(--amber);border-color:var(--amber);color:#fff;}
.wt-dot.delayed{background:#818CF8;border-color:#4338CA;color:#fff;}
.wt-dot.error{background:#ef4444;border-color:#ef4444;color:#fff;}
.wt-label{font-size:.67rem;font-weight:600;text-align:center;color:var(--g600);line-height:1.3;}
</style>

<div class="page-header">
  <h4><i class="bi bi-globe-americas me-2"></i>Wire Transfer</h4>
  <p>Send money internationally to any bank worldwide</p>
</div>

<?php if ($success): ?>
<div class="form-card text-center" style="padding:3rem 2rem;">
  <div style="width:80px;height:80px;border-radius:50%;background:var(--amber-lt);display:flex;align-items:center;justify-content:center;margin:0 auto 1.5rem;font-size:2rem;">⏳</div>
  <h4 style="font-family:'Playfair Display',serif;">Wire Submitted Successfully</h4>
  <p class="text-muted mt-2 mb-3" style="max-width:440px;margin-left:auto;margin-right:auto;font-size:.9rem;">
    Your wire transfer is <strong>pending compliance review</strong>. Funds have been held from your balance. You will see a status update below once reviewed.
  </p>
  <div style="background:var(--amber-lt);border:1.5px solid #FDE68A;border-radius:10px;padding:1rem 1.5rem;display:inline-block;margin-bottom:1.75rem;">
    <div style="font-size:.72rem;color:var(--amber);font-weight:700;text-transform:uppercase;letter-spacing:.08em;margin-bottom:.3rem;">Reference Number</div>
    <div style="font-family:monospace;font-size:1.3rem;font-weight:700;color:var(--primary);"><?= htmlspecialchars($newRef) ?></div>
  </div>
  <div class="wire-timeline mx-auto" style="max-width:400px;">
    <?php foreach([
      ['bi-cloud-upload','Submitted','done'],
      ['bi-shield-check','Under Review','active'],
      ['bi-send','Processing',''],
      ['bi-bank','Delivered',''],
    ] as $ts): ?>
    <div class="wt-step">
      <div class="wt-dot <?= $ts[2] ?>"><i class="bi <?= $ts[0] ?>"></i></div>
      <div class="wt-label"><?= $ts[1] ?></div>
    </div>
    <?php endforeach; ?>
  </div>
  <p style="font-size:.8rem;color:var(--g400);margin-top:.75rem;">International wires: 1–5 business days after approval</p>
  <div class="d-flex gap-3 justify-content-center flex-wrap mt-3">
    <a href="wire-transfer.php" class="btn-primary-custom" style="font-size:.88rem;padding:.6rem 1.4rem;">New Wire</a>
    <a href="transactions.php" style="border:1.5px solid var(--g200);border-radius:10px;padding:.6rem 1.4rem;font-weight:700;font-size:.88rem;color:var(--primary);text-decoration:none;">View History</a>
  </div>
</div>

<?php else: ?>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger border-0 rounded-3 mb-4" style="font-size:.87rem;">
  <i class="bi bi-exclamation-triangle-fill me-2"></i>
  <ul class="mb-0 mt-1 ps-3"><?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="form-card">
      <div class="fhdr">
        <h5><i class="bi bi-globe-americas me-2"></i>International Wire Transfer</h5>
        <p>Funds held pending compliance review &bull; Processing: 1–5 business days</p>
      </div>
      <div class="fbody">
        <div class="notice">
          <i class="bi bi-info-circle-fill"></i>
          <div><strong>Pending Approval:</strong> All wire transfers are reviewed by our compliance team before processing. Your balance is debited immediately upon submission.</div>
        </div>
        <div class="mb-4 p-3" style="background:#F0F4FF;border-radius:10px;border:1.5px solid #C7D2FE;">
          <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--accent);margin-bottom:.2rem;">Available Balance</div>
          <div style="font-family:'Playfair Display',serif;font-size:1.6rem;font-weight:700;color:var(--primary);"><?= formatCurrency($user['balance']) ?></div>
        </div>

        <form method="POST">
          <div class="section-sep">Recipient Bank Details</div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Bank Name <span class="text-danger">*</span></label>
              <input type="text" name="bank_name" class="form-control" value="<?= htmlspecialchars($_POST['bank_name']??'') ?>" placeholder="e.g. Barclays Bank" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Country <span class="text-danger">*</span></label>
              <select name="country" class="form-select" required>
                <option value="">Select Country</option>
                <?php foreach(['United States','United Kingdom','Canada','Germany','France','Australia','Japan','China','India','Nigeria','Ghana','South Africa','UAE','Singapore','Brazil','Mexico','Netherlands','Switzerland','Italy','Spain','Other'] as $c): ?>
                <option value="<?= $c ?>" <?= (($_POST['country']??'')===$c)?'selected':'' ?>><?= $c ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Beneficiary Full Name <span class="text-danger">*</span></label>
              <input type="text" name="account_name" class="form-control" value="<?= htmlspecialchars($_POST['account_name']??'') ?>" placeholder="Legal name on account" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Account / IBAN Number <span class="text-danger">*</span></label>
              <input type="text" name="account_number" class="form-control" value="<?= htmlspecialchars($_POST['account_number']??'') ?>" placeholder="Account number or IBAN" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Routing / Sort Code</label>
              <input type="text" name="routing_number" class="form-control" value="<?= htmlspecialchars($_POST['routing_number']??'') ?>" placeholder="ABA routing or sort code">
            </div>
            <div class="col-md-6">
              <label class="form-label">SWIFT / BIC Code</label>
              <input type="text" name="swift_code" class="form-control" value="<?= htmlspecialchars($_POST['swift_code']??'') ?>" placeholder="e.g. BARCGB22">
            </div>
          </div>

          <div class="section-sep">Transfer Details</div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Amount (USD) <span class="text-danger">*</span></label>
              <div class="d-flex">
                <span class="input-prefix">$</span>
                <input type="number" name="amount" class="form-control" value="<?= htmlspecialchars($_POST['amount']??'') ?>" placeholder="0.00" min="1" step="0.01" required>
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Purpose / Description</label>
              <input type="text" name="description" class="form-control" value="<?= htmlspecialchars($_POST['description']??'') ?>" placeholder="e.g. Invoice #4821, Family support">
            </div>
          </div>

          <div class="section-sep">Authorization</div>
          <div class="mb-4">
            <label class="form-label">Transaction PIN <span class="text-danger">*</span></label>
            <div class="pin-row">
              <input class="pin-cell" type="password" maxlength="1" inputmode="numeric" id="p0">
              <input class="pin-cell" type="password" maxlength="1" inputmode="numeric" id="p1">
              <input class="pin-cell" type="password" maxlength="1" inputmode="numeric" id="p2">
              <input class="pin-cell" type="password" maxlength="1" inputmode="numeric" id="p3">
            </div>
            <input type="hidden" name="pin" id="pinHidden">
          </div>

          <button type="submit" class="btn-primary-custom w-100" style="justify-content:center;" onclick="compilePIN()">
            <i class="bi bi-send-fill"></i> Submit Wire Transfer
          </button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card-box mb-3">
      <div class="card-hdr"><span class="ch-title">Wire Transfer Info</span></div>
      <div style="padding:1.2rem 1.4rem;">
        <?php foreach([
          ['Outgoing Fee','$25.00 flat fee'],
          ['FX Conversion','Mid-market rate'],
          ['Processing Time','1–5 business days'],
          ['Daily Limit','$50,000'],
        ] as $r): ?>
        <div class="d-flex justify-content-between mb-3 pb-3" style="border-bottom:1px solid var(--g100);font-size:.85rem;">
          <span style="color:var(--g600);"><?= $r[0] ?></span>
          <span style="font-weight:700;"><?= $r[1] ?></span>
        </div>
        <?php endforeach; ?>
        <div style="font-size:.78rem;font-weight:600;color:var(--g600);margin-bottom:.5rem;">Possible Statuses</div>
        <div style="display:flex;flex-direction:column;gap:.35rem;">
          <div class="d-flex align-items-center gap-2"><span class="pill pill-amber" style="font-size:.72rem;">Pending</span><span style="font-size:.78rem;color:var(--g400);">Awaiting review</span></div>
          <div class="d-flex align-items-center gap-2"><span class="pill" style="font-size:.72rem;background:#EEF2FF;color:#4338CA;">Delayed</span><span style="font-size:.78rem;color:var(--g400);">Compliance hold</span></div>
          <div class="d-flex align-items-center gap-2"><span class="pill pill-green" style="font-size:.72rem;">Completed</span><span style="font-size:.78rem;color:var(--g400);">Funds sent</span></div>
          <div class="d-flex align-items-center gap-2"><span class="pill pill-red" style="font-size:.72rem;">Failed</span><span style="font-size:.78rem;color:var(--g400);">Rejected & refunded</span></div>
        </div>
      </div>
    </div>
    <div class="card-box">
      <div class="card-hdr"><span class="ch-title">What You Need</span></div>
      <div style="padding:1.2rem 1.4rem;">
        <?php foreach(['Beneficiary full legal name','Bank name & country','Account or IBAN number','SWIFT/BIC code (international)','Routing/sort code (US/UK)','Purpose of transfer'] as $item): ?>
        <div class="d-flex align-items-center gap-2 mb-2" style="font-size:.85rem;">
          <i class="bi bi-check-circle-fill" style="color:var(--green);flex-shrink:0;"></i>
          <span style="color:var(--g600);"><?= $item ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if (!empty($wires)): ?>
<div class="card-box mt-4">
  <div class="card-hdr"><span class="ch-title">Wire Transfer History</span></div>
  <div style="padding:1rem 1.4rem;">
    <?php foreach($wires as $w):
      $status = $w['status'];
      $borderCol = match($status){ 'Completed'=>'#86efac','Failed'=>'#fca5a5','Delayed'=>'#a5b4fc',default=>'#fde68a' };
      $bgCol     = match($status){ 'Completed'=>'#f0fdf4','Failed'=>'#fef2f2','Delayed'=>'#eef2ff',default=>'#fffbeb' };
      $pillCls   = match($status){ 'Completed'=>'pill-green','Failed'=>'pill-red',default=>'' };
      $pillStyle = match($status){ 'Pending'=>'background:#FEF9C3;color:#A16207;','Delayed'=>'background:#EEF2FF;color:#4338CA;border:1px solid #C7D2FE;',default=>'' };
      $dotIcon   = match($status){ 'Completed'=>'bi-check-lg','Failed'=>'bi-x-lg','Delayed'=>'bi-hourglass-split',default=>'bi-clock' };

      $tSteps = [
        ['bi-cloud-upload','Submitted',   'done'],
        ['bi-shield-check','Under Review', match($status){ 'Pending'=>'active',default=>'done' }],
        ['bi-send',        'Processing',   match($status){ 'Delayed'=>'delayed','Completed','Failed'=>'done',default=>'' }],
        ['bi-bank',        'Delivered',    match($status){ 'Completed'=>'done','Failed'=>'error',default=>'' }],
      ];
    ?>
    <div style="border:1.5px solid <?= $borderCol ?>;background:<?= $bgCol ?>;border-radius:12px;padding:1.1rem 1.25rem;margin-bottom:.85rem;">
      <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
        <div>
          <div style="font-weight:700;font-size:.92rem;color:var(--primary);">
            <?= htmlspecialchars($w['wire_account_name'] ?: $w['recipient'] ?: '—') ?>
            <span style="font-weight:400;color:var(--g400);font-size:.8rem;">
              <?php if ($w['wire_bank_name']): ?> @ <?= htmlspecialchars($w['wire_bank_name']) ?><?php endif; ?>
            </span>
          </div>
          <div style="font-size:.77rem;color:var(--g400);margin-top:.2rem;">
            <?php if ($w['wire_country']): ?><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($w['wire_country']) ?><?php endif; ?>
            <?php if ($w['wire_swift']): ?> &bull; SWIFT: <code style="font-size:.74rem;"><?= htmlspecialchars($w['wire_swift']) ?></code><?php endif; ?>
            &bull; <code style="font-size:.74rem;"><?= htmlspecialchars($w['reference']) ?></code>
          </div>
        </div>
        <div class="text-end">
          <div style="font-family:'Playfair Display',serif;font-size:1.05rem;font-weight:700;color:#dc2626;">−<?= formatCurrency($w['amount']) ?></div>
          <div style="font-size:.75rem;color:var(--g400);"><?= date('M d, Y', strtotime($w['created_at'])) ?></div>
        </div>
      </div>

      <!-- Timeline -->
      <div class="wire-timeline mt-2" style="max-width:340px;">
        <?php foreach($tSteps as $ts): ?>
        <div class="wt-step">
          <div class="wt-dot <?= $ts[2] ?>"><i class="bi <?= $ts[0] ?>"></i></div>
          <div class="wt-label"><?= $ts[1] ?></div>
        </div>
        <?php endforeach; ?>
      </div>

      <div class="d-flex align-items-center gap-2 mt-2 flex-wrap">
        <span class="pill <?= $pillCls ?>" style="<?= $pillStyle ?>font-size:.73rem;">
          <i class="bi <?= $dotIcon ?>"></i> <?= htmlspecialchars($status) ?>
        </span>
        <?php if ($w['reviewed_at']): ?>
        <span style="font-size:.73rem;color:var(--g400);">
          <i class="bi bi-person-check me-1"></i>Reviewed <?= date('M d, Y H:i', strtotime($w['reviewed_at'])) ?>
        </span>
        <?php endif; ?>
      </div>

      <?php if (!empty($w['admin_notes'])): ?>
      <div class="admin-note">
        <i class="bi bi-chat-square-text-fill"></i>
        <div><strong>Bank Note:</strong> <?= htmlspecialchars($w['admin_notes']) ?></div>
      </div>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<?php
$extra_js = '<script>
document.querySelectorAll(".pin-cell").forEach((c,i,a)=>{
  c.addEventListener("input",()=>{ c.value=c.value.replace(/\D/,""); if(c.value&&i<a.length-1) a[i+1].focus(); });
  c.addEventListener("keydown",e=>{ if(e.key==="Backspace"&&!c.value&&i>0) a[i-1].focus(); });
});
function compilePIN(){ document.getElementById("pinHidden").value=["p0","p1","p2","p3"].map(id=>document.getElementById(id).value).join(""); }
</script>';
require_once '../includes/user_layout_end.php';
