<?php
require_once '../includes/db.php';
redirectIfNotAdmin();

$user_id = intval($_GET['id'] ?? 0);
if (!$user_id) { header("Location: users.php"); exit(); }

$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param("i", $user_id); $stmt->execute();
$user = $stmt->get_result()->fetch_assoc(); $stmt->close();
if (!$user) { header("Location: users.php"); exit(); }

// Toggle status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status'])) {
    $newStatus = $user['status'] === 'Active' ? 'Suspended' : 'Active';
    $upd = $conn->prepare("UPDATE users SET status=? WHERE id=?");
    $upd->bind_param("si", $newStatus, $user_id); $upd->execute(); $upd->close();
    $user['status'] = $newStatus;
}

$admin_page  = 'users';
$admin_title = htmlspecialchars($user['first_name'].' '.$user['last_name']);

$txQ = $conn->prepare("SELECT * FROM transactions WHERE user_id=? ORDER BY created_at DESC LIMIT 20");
$txQ->bind_param("i", $user_id); $txQ->execute();
$transactions = $txQ->get_result()->fetch_all(MYSQLI_ASSOC); $txQ->close();

$lnQ = $conn->prepare("SELECT * FROM loans WHERE user_id=? ORDER BY created_at DESC");
$lnQ->bind_param("i", $user_id); $lnQ->execute();
$loans = $lnQ->get_result()->fetch_all(MYSQLI_ASSOC); $lnQ->close();

$statsQ = $conn->prepare("SELECT type, COUNT(*) as cnt, SUM(amount) as total FROM transactions WHERE user_id=? GROUP BY type");
$statsQ->bind_param("i", $user_id); $statsQ->execute();
$statsMap = [];
foreach ($statsQ->get_result()->fetch_all(MYSQLI_ASSOC) as $s) $statsMap[$s['type']] = $s;
$statsQ->close();

$initials = strtoupper(substr($user['first_name'],0,1).substr($user['last_name'],0,1));

require_once '../includes/admin_layout.php';
?>

<!-- Breadcrumb -->
<div class="d-flex align-items-center gap-2 mb-3" style="font-size:.84rem;color:var(--g400);">
  <a href="users.php" style="color:var(--accent);">All Users</a>
  <i class="bi bi-chevron-right" style="font-size:.7rem;"></i>
  <span><?= htmlspecialchars($user['first_name'].' '.$user['last_name']) ?></span>
</div>

<!-- Actions bar -->
<div class="d-flex flex-wrap gap-2 mb-3">
  <a href="credit-user.php?user_id=<?= $user_id ?>" class="act-btn act-btn-ok"><i class="bi bi-plus-circle-fill"></i> Credit</a>
  <a href="debit-user.php?user_id=<?= $user_id ?>"  class="act-btn act-btn-ban"><i class="bi bi-dash-circle-fill"></i> Debit</a>
  <a href="edit-user.php?id=<?= $user_id ?>"         class="act-btn act-btn-edit"><i class="bi bi-pencil"></i> Edit</a>
  <form method="POST" style="display:inline;" onsubmit="return confirm('Toggle account status?')">
    <input type="hidden" name="toggle_status" value="1">
    <button type="submit" class="act-btn <?= $user['status']==='Active'?'act-btn-ban':'act-btn-ok' ?>">
      <i class="bi <?= $user['status']==='Active'?'bi-pause-circle-fill':'bi-play-circle-fill' ?>"></i>
      <?= $user['status']==='Active'?'Suspend':'Activate' ?>
    </button>
  </form>
  <a href="users.php" class="act-btn act-btn-view ms-auto"><i class="bi bi-arrow-left"></i> Back</a>
</div>

<!-- Stats -->
<div class="row g-3 mb-3">
<?php
$sc = [
  ['Balance', '$'.number_format($user['balance'],2), 'bi-wallet2', '#DBEAFE','#2563EB'],
  ['Credits', formatCurrency($statsMap['Credit']['total']??0), 'bi-arrow-down-circle-fill','#DCFCE7','#16A34A'],
  ['Debits', formatCurrency(($statsMap['Debit']['total']??0)+($statsMap['Transfer']['total']??0)), 'bi-arrow-up-circle-fill','#FEE2E2','#DC2626'],
  ['Transactions', number_format(array_sum(array_column($statsMap,'cnt'))), 'bi-receipt-cutoff','#FEF9C3','#CA8A04'],
];
foreach ($sc as $s): ?>
<div class="col-6 col-lg-3">
  <div class="a-card" style="padding:1.1rem 1.2rem;">
    <div class="d-flex justify-content-between align-items-start mb-2">
      <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--g400);"><?= $s[0] ?></div>
      <div style="width:34px;height:34px;border-radius:9px;background:<?= $s[3] ?>;display:flex;align-items:center;justify-content:center;">
        <i class="bi <?= $s[2] ?>" style="color:<?= $s[4] ?>;font-size:.9rem;"></i>
      </div>
    </div>
    <div style="font-family:'Playfair Display',serif;font-size:1.35rem;font-weight:700;"><?= $s[1] ?></div>
  </div>
</div>
<?php endforeach; ?>
</div>

<div class="row g-3">
  <!-- Personal Info -->
  <div class="col-lg-6">
    <div class="a-card">
      <div class="a-card-hdr">
        <span class="hdr-t"><i class="bi bi-person-fill me-2"></i>Personal Information</span>
        <span class="pill <?= $user['status']==='Active'?'pill-green':($user['status']==='Suspended'?'pill-red':'pill-gray') ?>"><?= $user['status'] ?></span>
      </div>
      <div style="padding:0 1.2rem;">
        <?php foreach ([
          ['Full Name',    htmlspecialchars($user['first_name'].' '.$user['last_name'])],
          ['Email',        htmlspecialchars($user['email'])],
          ['Phone',        htmlspecialchars($user['phone'])],
          ['Date of Birth',$user['date_of_birth']?date('M d, Y',strtotime($user['date_of_birth'])):'—'],
          ['Gender',       htmlspecialchars($user['gender'])],
          ['Nationality',  htmlspecialchars($user['nationality']??'—')],
          ['Occupation',   htmlspecialchars($user['occupation']??'—')],
        ] as $f): ?>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:.7rem 0;border-bottom:1px solid var(--g100);font-size:.84rem;">
          <span style="color:var(--g600);"><?= $f[0] ?></span>
          <span style="font-weight:600;"><?= $f[1] ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- Account Info -->
  <div class="col-lg-6">
    <div class="a-card">
      <div class="a-card-hdr"><span class="hdr-t"><i class="bi bi-bank2 me-2"></i>Account Details</span></div>
      <div style="padding:0 1.2rem;">
        <?php foreach ([
          ['Account Number','<code style="font-size:.82rem;background:var(--g100);padding:.18rem .4rem;border-radius:4px;">'.htmlspecialchars($user['account_number']).'</code>'],
          ['Account Type',  htmlspecialchars($user['account_type'])],
          ['Balance',       '<strong style="color:var(--primary);">'.formatCurrency($user['balance']).'</strong>'],
          ['PIN',           '<code style="font-size:.82rem;background:var(--g100);padding:.18rem .4rem;border-radius:4px;">'.htmlspecialchars($user['transaction_pin']).'</code>'],
          ['ID Type',       htmlspecialchars($user['id_type'])],
          ['ID Number',     htmlspecialchars($user['id_number'])],
          ['Member Since',  date('M d, Y',strtotime($user['created_at']))],
        ] as $f): ?>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:.7rem 0;border-bottom:1px solid var(--g100);font-size:.84rem;">
          <span style="color:var(--g600);"><?= $f[0] ?></span>
          <span style="font-weight:600;"><?= $f[1] ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<!-- Transactions -->
<div class="a-card mt-3">
  <div class="a-card-hdr">
    <span class="hdr-t">Recent Transactions (<?= count($transactions) ?>)</span>
  </div>
  <?php if (empty($transactions)): ?>
  <div class="empty-state"><i class="bi bi-receipt"></i><p>No transactions yet.</p></div>
  <?php else: ?>
  <div class="table-responsive">
    <table class="a-table">
      <thead><tr><th>Description</th><th>Type</th><th>Amount</th><th class="hide-sm">Date</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($transactions as $tx):
        $isC = $tx['type']==='Credit';
        $sp  = match($tx['status']){'Completed'=>'pill-green','Pending'=>'pill-amber','Failed'=>'pill-red',default=>'pill-gray'};
      ?>
      <tr>
        <td>
          <div style="font-weight:600;font-size:.85rem;"><?= htmlspecialchars($tx['description']?:$tx['type']) ?></div>
          <?php if (!empty($tx['recipient'])): ?><div style="font-size:.74rem;color:var(--g400);">To: <?= htmlspecialchars($tx['recipient']) ?></div><?php endif; ?>
        </td>
        <td><span class="pill <?= $isC?'pill-green':'pill-red' ?>"><?= $tx['type'] ?></span></td>
        <td style="font-weight:700;color:<?= $isC?'var(--green)':'var(--red)' ?>;"><?= ($isC?'+':'−').formatCurrency($tx['amount']) ?></td>
        <td class="hide-sm" style="color:var(--g400);font-size:.8rem;white-space:nowrap;"><?= date('M d, Y',strtotime($tx['created_at'])) ?></td>
        <td><span class="pill <?= $sp ?>"><?= $tx['status'] ?></span></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<?php if (!empty($loans)): ?>
<div class="a-card mt-3">
  <div class="a-card-hdr"><span class="hdr-t">Loan Applications (<?= count($loans) ?>)</span></div>
  <div class="table-responsive">
    <table class="a-table">
      <thead><tr><th>Amount</th><th>Duration</th><th>Purpose</th><th class="hide-sm">Applied</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($loans as $loan):
        $sp = match($loan['status']){'Approved'=>'pill-green','Pending'=>'pill-amber','Rejected'=>'pill-red','Active'=>'pill-blue','Paid'=>'pill-gray',default=>'pill-gray'};
      ?>
      <tr>
        <td style="font-weight:700;"><?= formatCurrency($loan['amount']) ?></td>
        <td style="color:var(--g600);"><?= $loan['duration_months'] ?> months</td>
        <td style="color:var(--g600);font-size:.83rem;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($loan['purpose']) ?></td>
        <td class="hide-sm" style="color:var(--g400);font-size:.8rem;"><?= date('M d, Y',strtotime($loan['created_at'])) ?></td>
        <td><span class="pill <?= $sp ?>"><?= $loan['status'] ?></span></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php require_once '../includes/admin_layout_end.php'; ?>
