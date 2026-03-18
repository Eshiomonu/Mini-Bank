<?php
require_once '../includes/db.php';
redirectIfNotAdmin();

$admin_page  = 'debit-user';
$admin_title = 'Debit Account';

$errors = []; $success = false;
$preselect_id = intval($_GET['user_id'] ?? 0);

$allUsers = $conn->query("SELECT id, first_name, last_name, account_number, balance FROM users WHERE status='Active' ORDER BY first_name")->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $target_id   = intval($_POST['user_id']     ?? 0);
    $amount      = floatval($_POST['amount']    ?? 0);
    $description = sanitize($conn, $_POST['description'] ?? '');

    $uQ = $conn->prepare("SELECT * FROM users WHERE id=? AND status='Active'");
    $uQ->bind_param("i", $target_id); $uQ->execute();
    $target = $uQ->get_result()->fetch_assoc(); $uQ->close();

    if (!$target)    $errors[] = 'User not found or inactive.';
    if ($amount <= 0) $errors[] = 'Enter a valid amount greater than $0.';
    if ($target && $amount > $target['balance']) $errors[] = 'Exceeds user balance of '.formatCurrency($target['balance']).'.';
    if (empty($description)) $errors[] = 'Description / reason is required.';

    if (empty($errors)) {
        $newBal = $target['balance'] - $amount;
        $upd = $conn->prepare("UPDATE users SET balance=? WHERE id=?");
        $upd->bind_param("di", $newBal, $target_id); $upd->execute(); $upd->close();

        $ref    = 'ADMDB'.strtoupper(substr(uniqid(),-6));
        $type   = 'Debit'; $status = 'Completed';
        $sender = 'Standard Chartered Admin';
        $tx = $conn->prepare("INSERT INTO transactions (user_id,type,amount,description,sender,status,reference) VALUES (?,?,?,?,?,?,?)");
        $tx->bind_param("isdssss", $target_id, $type, $amount, $description, $sender, $status, $ref);
        $tx->execute(); $tx->close();

        $success = true; $preselect_id = $target_id;
    }
}

$recentDebits = $conn->query("
    SELECT t.*, u.first_name, u.last_name, u.account_number
    FROM transactions t JOIN users u ON t.user_id=u.id
    WHERE t.type='Debit' AND t.sender LIKE '%Admin%'
    ORDER BY t.created_at DESC LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

require_once '../includes/admin_layout.php';
?>

<?php if ($success): ?>
<div class="a-card mb-3 p-3" style="background:var(--green-lt);border-color:#A7F3D0;">
  <div class="d-flex align-items-center gap-2">
    <i class="bi bi-check-circle-fill" style="color:var(--green);font-size:1.3rem;flex-shrink:0;"></i>
    <div style="font-weight:700;color:var(--green);">Debit applied successfully. Balance updated and transaction logged.</div>
  </div>
</div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="a-card">
      <div class="a-card-hdr">
        <span class="hdr-t"><i class="bi bi-dash-circle-fill me-2" style="color:var(--red);"></i>Debit Customer Account</span>
      </div>
      <div class="a-card-body">
        <div style="background:var(--red-lt);border:1.5px solid #FECACA;border-radius:9px;padding:.85rem 1rem;display:flex;gap:.75rem;margin-bottom:1.25rem;font-size:.84rem;">
          <i class="bi bi-exclamation-triangle-fill" style="color:var(--red);flex-shrink:0;margin-top:.05rem;"></i>
          <div>This <strong>deducts funds immediately</strong>. Double-check the amount and reason before confirming.</div>
        </div>

        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger border-0 rounded-3 mb-3" style="font-size:.86rem;">
          <i class="bi bi-exclamation-triangle-fill me-2"></i>
          <ul class="mb-0 mt-1 ps-3"><?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>

        <form method="POST">
          <div class="mb-3">
            <label class="form-label">Select Customer <span class="text-danger">*</span></label>
            <select name="user_id" id="userSel" class="form-select" required onchange="updateBal()">
              <option value="">-- Select customer --</option>
              <?php foreach ($allUsers as $u): ?>
              <option value="<?= $u['id'] ?>" data-bal="<?= $u['balance'] ?>"
                <?= ($preselect_id===$u['id'])?'selected':'' ?>>
                <?= htmlspecialchars($u['first_name'].' '.$u['last_name']) ?> — <?= htmlspecialchars($u['account_number']) ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div id="balBox" style="display:none;background:var(--red-lt);border:1.5px solid #FECACA;border-radius:9px;padding:.85rem 1.2rem;margin-bottom:1rem;">
            <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--red);margin-bottom:.2rem;">Current Balance</div>
            <div style="font-family:'Playfair Display',serif;font-size:1.5rem;font-weight:700;" id="balDisplay">—</div>
          </div>

          <div class="mb-3">
            <label class="form-label">Amount to Debit <span class="text-danger">*</span></label>
            <div class="d-flex">
              <span class="ig-pre" style="font-weight:700;">$</span>
              <input type="number" name="amount" class="form-control" style="border-left:none;border-radius:0 9px 9px 0 !important;"
                placeholder="0.00" min="1" step="0.01" required value="<?= htmlspecialchars($_POST['amount']??'') ?>">
            </div>
          </div>
          <div class="mb-4">
            <label class="form-label">Reason / Description <span class="text-danger">*</span></label>
            <input type="text" name="description" class="form-control"
              placeholder="e.g. Service fee, Penalty, Correction..."
              value="<?= htmlspecialchars($_POST['description']??'') ?>" required>
          </div>
          <button type="submit" class="btn w-100 fw-bold" style="background:var(--red);color:#fff;border:none;border-radius:9px;padding:.8rem;font-size:.95rem;transition:all .2s;"
            onclick="return confirm('Confirm debit from this account?')">
            <i class="bi bi-dash-circle-fill me-2"></i>Confirm Debit
          </button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="a-card">
      <div class="a-card-hdr"><span class="hdr-t">Important Notes</span></div>
      <div class="a-card-body">
        <?php foreach ([
          ['bi-lightning-fill','var(--red)','Immediate','Debit is applied instantly — no approval step.'],
          ['bi-journal-text','var(--blue)','Auto-Logged','Every debit is recorded in transaction history.'],
          ['bi-eye-fill','var(--amber)','Customer Visible','Customer will see the debit on their dashboard.'],
          ['bi-shield-exclamation','var(--accent)','Admin Tracked','Logged as Standard Chartered Admin debit.'],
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

<?php if (!empty($recentDebits)): ?>
<div class="a-card mt-3">
  <div class="a-card-hdr"><span class="hdr-t">Recent Admin Debits</span></div>
  <div class="table-responsive">
    <table class="a-table">
      <thead><tr><th>Customer</th><th>Account</th><th>Amount</th><th>Description</th><th>Date</th></tr></thead>
      <tbody>
      <?php foreach ($recentDebits as $r): ?>
      <tr>
        <td style="font-weight:600;"><?= htmlspecialchars($r['first_name'].' '.$r['last_name']) ?></td>
        <td><code style="font-size:.76rem;background:var(--g100);padding:.15rem .4rem;border-radius:4px;"><?= htmlspecialchars($r['account_number']) ?></code></td>
        <td><span class="pill pill-red">−<?= formatCurrency($r['amount']) ?></span></td>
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
function updateBal(){
  const sel = document.getElementById("userSel");
  const opt = sel.options[sel.selectedIndex];
  const box = document.getElementById("balBox");
  if(sel.value){
    document.getElementById("balDisplay").textContent = "$" + parseFloat(opt.dataset.bal||0).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g,",");
    box.style.display="block";
  } else { box.style.display="none"; }
}
document.addEventListener("DOMContentLoaded", updateBal);
</script>';
require_once '../includes/admin_layout_end.php';
?>
