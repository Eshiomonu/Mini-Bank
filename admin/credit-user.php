<?php
require_once '../includes/db.php';
redirectIfNotAdmin();

$admin_page  = 'credit-user';
$admin_title = 'Credit Account';

$success = '';
$error   = '';
$credited_user = null;

// Fetch all users for dropdown
$allUsers = $conn->query("SELECT id, first_name, last_name, account_number, balance FROM users WHERE status='Active' ORDER BY first_name")->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $account     = sanitize($conn, $_POST['account_number'] ?? '');
    $amount      = floatval($_POST['amount'] ?? 0);
    $description = sanitize($conn, $_POST['description'] ?? 'Credit by Admin');

    if (empty($account))  $error = 'Account number is required.';
    elseif ($amount <= 0) $error = 'Amount must be greater than $0.';
    else {
        $stmt = $conn->prepare("SELECT id, first_name, last_name, balance FROM users WHERE account_number = ?");
        $stmt->bind_param("s", $account);
        $stmt->execute();
        $u = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$u) {
            $error = 'Account number not found.';
        } else {
            $newBalance = $u['balance'] + $amount;

            // Update balance
            $upd = $conn->prepare("UPDATE users SET balance = ? WHERE id = ?");
            $upd->bind_param("di", $newBalance, $u['id']);
            $upd->execute(); $upd->close();

            // Log transaction
            $ref    = 'ADMCR' . strtoupper(substr(uniqid(), -6));
            $type   = 'Credit';
            $status = 'Completed';
            $sender = 'Standard Chartered Admin';
            $tx = $conn->prepare("INSERT INTO transactions (user_id, type, amount, description, sender, status, reference) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $tx->bind_param("isdssss", $u['id'], $type, $amount, $description, $sender, $status, $ref);
            $tx->execute(); $tx->close();

            $credited_user = $u;
            $credited_user['new_balance'] = $newBalance;
            $success = 'Successfully credited ' . formatCurrency($amount) . ' to ' . htmlspecialchars($u['first_name'].' '.$u['last_name']) . '.';
        }
    }
}

// Recent credits
$recentCredits = $conn->query("
    SELECT t.*, u.first_name, u.last_name, u.account_number
    FROM transactions t JOIN users u ON t.user_id = u.id
    WHERE t.type='Credit' AND t.sender LIKE '%Admin%'
    ORDER BY t.created_at DESC LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

require_once '../includes/admin_layout.php';
?>

<?php if ($success): ?>
<div class="a-card mb-3 p-3" style="background:var(--green-lt);border-color:#A7F3D0;">
  <div class="d-flex align-items-center gap-2">
    <i class="bi bi-check-circle-fill" style="color:var(--green);font-size:1.3rem;flex-shrink:0;"></i>
    <div>
      <div style="font-weight:700;color:var(--green);">Credit Successful!</div>
      <div style="font-size:.85rem;color:#065F46;"><?= $success ?>
        <?php if ($credited_user): ?> New balance: <strong><?= formatCurrency($credited_user['new_balance']) ?></strong><?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="a-card">
      <div class="a-card-hdr">
        <span class="hdr-t"><i class="bi bi-plus-circle-fill me-2" style="color:var(--green);"></i>Credit Customer Account</span>
      </div>
      <div class="a-card-body">
        <!-- Notice -->
        <div style="background:var(--green-lt);border:1.5px solid #A7F3D0;border-radius:9px;padding:.85rem 1rem;display:flex;gap:.75rem;margin-bottom:1.25rem;font-size:.84rem;">
          <i class="bi bi-info-circle-fill" style="color:var(--green);flex-shrink:0;margin-top:.05rem;"></i>
          <div>Credits are applied <strong>immediately</strong> and logged as Completed transactions.</div>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-danger border-0 rounded-3 mb-3" style="font-size:.86rem;">
          <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST">
          <div class="mb-3">
            <label class="form-label">Customer Account <span class="text-danger">*</span></label>
            <select name="account_number" id="acctSelect" class="form-select" required onchange="updatePreview()">
              <option value="">-- Select customer account --</option>
              <?php foreach ($allUsers as $u): ?>
              <option value="<?= htmlspecialchars($u['account_number']) ?>"
                data-name="<?= htmlspecialchars($u['first_name'].' '.$u['last_name']) ?>"
                data-bal="<?= $u['balance'] ?>"
                <?= (($_POST['account_number']??'')===$u['account_number'])?'selected':'' ?>>
                <?= htmlspecialchars($u['first_name'].' '.$u['last_name']) ?> — <?= htmlspecialchars($u['account_number']) ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Preview box -->
          <div id="previewBox" style="display:none;background:var(--g50);border:1.5px solid var(--g200);border-radius:9px;padding:.85rem 1.1rem;margin-bottom:1rem;">
            <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--g400);margin-bottom:.2rem;">Current Balance</div>
            <div style="font-family:'Playfair Display',serif;font-size:1.5rem;font-weight:700;color:var(--primary);" id="previewBal">—</div>
            <div style="font-size:.78rem;color:var(--g400);margin-top:.2rem;" id="previewName"></div>
          </div>

          <div class="mb-3">
            <label class="form-label">Amount to Credit <span class="text-danger">*</span></label>
            <div class="d-flex">
              <span class="ig-pre" style="font-weight:700;">$</span>
              <input type="number" name="amount" class="form-control" style="border-left:none;border-radius:0 9px 9px 0 !important;"
                value="<?= htmlspecialchars($_POST['amount'] ?? '') ?>" placeholder="0.00" min="1" step="0.01" required>
            </div>
          </div>
          <div class="mb-4">
            <label class="form-label">Description / Narration</label>
            <input type="text" name="description" class="form-control"
              value="<?= htmlspecialchars($_POST['description'] ?? '') ?>"
              placeholder="e.g. Initial deposit, Wire credit, Salary...">
          </div>
          <button type="submit" class="btn w-100 fw-bold" style="background:var(--green);color:#fff;border:none;border-radius:9px;padding:.8rem;font-size:.95rem;transition:all .2s;">
            <i class="bi bi-plus-circle-fill me-2"></i>Confirm Credit
          </button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="a-card mb-3">
      <div class="a-card-hdr"><span class="hdr-t">How Credits Work</span></div>
      <div class="a-card-body">
        <?php foreach ([
          ['bi-lightning-fill','var(--green)','Instant','Balance is updated immediately — no delay.'],
          ['bi-journal-text','var(--blue)','Auto-Logged','Every credit is recorded as a Completed transaction.'],
          ['bi-eye-fill','var(--amber)','Visible to User','Customer sees the credit on their dashboard.'],
          ['bi-shield-check-fill','var(--accent)','Admin Tracked','Logged under Standard Chartered Admin credits.'],
        ] as $n): ?>
        <div class="d-flex gap-3 mb-3">
          <div style="width:36px;height:36px;border-radius:9px;background:var(--g50);border:1px solid var(--g200);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <i class="bi <?= $n[0] ?>" style="color:<?= $n[1] ?>;"></i>
          </div>
          <div>
            <div style="font-weight:700;font-size:.86rem;margin-bottom:.1rem;"><?= $n[2] ?></div>
            <div style="font-size:.79rem;color:var(--g600);"><?= $n[3] ?></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<!-- Recent Credits -->
<?php if (!empty($recentCredits)): ?>
<div class="a-card mt-3">
  <div class="a-card-hdr"><span class="hdr-t">Recent Admin Credits</span></div>
  <div class="table-responsive">
    <table class="a-table">
      <thead><tr><th>Customer</th><th>Account</th><th>Amount</th><th>Description</th><th>Date</th></tr></thead>
      <tbody>
      <?php foreach ($recentCredits as $r): ?>
      <tr>
        <td style="font-weight:600;"><?= htmlspecialchars($r['first_name'].' '.$r['last_name']) ?></td>
        <td><code style="font-size:.76rem;background:var(--g100);padding:.15rem .4rem;border-radius:4px;"><?= htmlspecialchars($r['account_number']) ?></code></td>
        <td><span class="pill pill-green">+<?= formatCurrency($r['amount']) ?></span></td>
        <td style="color:var(--g600);font-size:.82rem;"><?= htmlspecialchars($r['description']??'—') ?></td>
        <td style="color:var(--g400);font-size:.8rem;white-space:nowrap;"><?= date('M d, Y H:i',strtotime($r['created_at'])) ?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php
$extra_js = '
<script>
function updatePreview(){
  const sel = document.getElementById("acctSelect");
  const opt = sel.options[sel.selectedIndex];
  const box = document.getElementById("previewBox");
  if(sel.value){
    document.getElementById("previewBal").textContent = "$" + parseFloat(opt.dataset.bal||0).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g,",");
    document.getElementById("previewName").textContent = opt.dataset.name || "";
    box.style.display="block";
  } else { box.style.display="none"; }
}
document.addEventListener("DOMContentLoaded", updatePreview);
</script>';
require_once '../includes/admin_layout_end.php';
?>
