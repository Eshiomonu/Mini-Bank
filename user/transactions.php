<?php
require_once '../includes/db.php';
redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param("i",$user_id); $stmt->execute();
$user = $stmt->get_result()->fetch_assoc(); $stmt->close();

$page_title  = 'Transactions';
$active_link = 'transactions.php';

// Filters
$filter_type   = sanitize($conn, $_GET['type']   ?? '');
$filter_status = sanitize($conn, $_GET['status'] ?? '');
$filter_from   = sanitize($conn, $_GET['from']   ?? '');
$filter_to     = sanitize($conn, $_GET['to']     ?? '');

$where = "WHERE user_id = $user_id";
if ($filter_type)   $where .= " AND type = '$filter_type'";
if ($filter_status) $where .= " AND status = '$filter_status'";
if ($filter_from)   $where .= " AND DATE(created_at) >= '$filter_from'";
if ($filter_to)     $where .= " AND DATE(created_at) <= '$filter_to'";

$txResult = $conn->query("SELECT * FROM transactions $where ORDER BY created_at DESC LIMIT 100");
$transactions = $txResult->fetch_all(MYSQLI_ASSOC);

// Summary counts
$totals = $conn->query("SELECT type, COUNT(*) as cnt, SUM(amount) as total FROM transactions WHERE user_id=$user_id GROUP BY type")->fetch_all(MYSQLI_ASSOC);
$summaryMap = [];
foreach ($totals as $t) $summaryMap[$t['type']] = $t;

require_once '../includes/user_layout.php';
?>

<div class="page-header">
  <h4><i class="bi bi-receipt-cutoff me-2"></i>All Transactions</h4>
  <p>Your complete transaction history</p>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
  <?php
  $cards = [
    ['Credit',        'var(--green)',  'var(--green-lt)',  'bi-arrow-down-circle-fill', 'Total Credits'],
    ['Debit',         'var(--red)',    'var(--red-lt)',    'bi-arrow-up-circle-fill',   'Total Debits'],
    ['Transfer',      'var(--blue)',   'var(--blue-lt)',   'bi-arrow-left-right',       'Transfers'],
    ['Wire Transfer', 'var(--amber)',  'var(--amber-lt)',  'bi-globe-americas',          'Wire Transfers'],
  ];
  foreach ($cards as $c):
    $d = $summaryMap[$c[0]] ?? ['cnt'=>0,'total'=>0];
  ?>
  <div class="col-6 col-lg-3">
    <div style="background:#fff;border-radius:var(--radius);border:1.5px solid var(--g200);padding:1.2rem;box-shadow:var(--shadow);">
      <div class="d-flex justify-content-between align-items-start mb-2">
        <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--g400);"><?= $c[4] ?></div>
        <div style="width:36px;height:36px;border-radius:10px;background:<?= $c[2] ?>;display:flex;align-items:center;justify-content:center;">
          <i class="bi <?= $c[3] ?>" style="color:<?= $c[1] ?>;"></i>
        </div>
      </div>
      <div style="font-family:'Playfair Display',serif;font-size:1.35rem;font-weight:700;color:var(--primary);"><?= formatCurrency($d['total']) ?></div>
      <div style="font-size:.78rem;color:var(--g400);margin-top:.3rem;"><?= number_format($d['cnt']) ?> transaction<?= $d['cnt']!=1?'s':'' ?></div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Filter Bar -->
<div class="card-box mb-4">
  <div class="card-body" style="padding:1.2rem 1.4rem;">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-sm-6 col-md-3">
        <label class="form-label" style="font-size:.78rem;">Type</label>
        <select name="type" class="form-select form-select-sm">
          <option value="">All Types</option>
          <?php foreach(['Credit','Debit','Transfer','Wire Transfer'] as $t): ?>
          <option value="<?= $t ?>" <?= $filter_type===$t?'selected':'' ?>><?= $t ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-6 col-md-3">
        <label class="form-label" style="font-size:.78rem;">Status</label>
        <select name="status" class="form-select form-select-sm">
          <option value="">All Statuses</option>
          <?php foreach(['Completed','Pending','Failed'] as $s): ?>
          <option value="<?= $s ?>" <?= $filter_status===$s?'selected':'' ?>><?= $s ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-6 col-md-2">
        <label class="form-label" style="font-size:.78rem;">From Date</label>
        <input type="date" name="from" class="form-control form-control-sm" value="<?= $filter_from ?>">
      </div>
      <div class="col-sm-6 col-md-2">
        <label class="form-label" style="font-size:.78rem;">To Date</label>
        <input type="date" name="to" class="form-control form-control-sm" value="<?= $filter_to ?>">
      </div>
      <div class="col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-sm fw-bold flex-fill" style="background:var(--primary);color:#fff;border-radius:8px;">Filter</button>
        <a href="transactions.php" class="btn btn-sm fw-bold" style="border:1.5px solid var(--g200);border-radius:8px;color:var(--primary);">✕</a>
      </div>
    </form>
  </div>
</div>

<!-- Transactions Table -->
<div class="card-box">
  <div class="card-hdr">
    <span class="ch-title"><?= count($transactions) ?> transaction<?= count($transactions)!=1?'s':'' ?> found</span>
  </div>
  <?php if (empty($transactions)): ?>
  <div class="empty-state">
    <i class="bi bi-receipt"></i>
    <p class="fw-semibold mb-1" style="color:var(--g600);">No transactions found</p>
    <p>Try adjusting your filters.</p>
  </div>
  <?php else: ?>
  <div class="table-responsive">
    <table class="tx-table">
      <thead>
        <tr>
          <th>#</th><th>Description</th><th>Type</th>
          <th>Amount</th><th>Ref</th><th>Date</th><th>Status</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($transactions as $i => $tx):
        $isC  = $tx['type']==='Credit';
        $iBg  = $isC ? 'var(--green-lt)' : 'var(--red-lt)';
        $iCl  = $isC ? 'var(--green)'    : 'var(--red)';
        $iIco = $isC ? 'bi-arrow-down-left' : 'bi-arrow-up-right';
        $sp   = match($tx['status']){'Completed'=>['pill-green','bi-check-circle-fill'],'Pending'=>['pill-amber','bi-clock'],'Failed'=>['pill-red','bi-x-circle-fill'],default=>['pill-gray','bi-dash-circle']};
      ?>
      <tr>
        <td style="color:var(--g400);"><?= $i+1 ?></td>
        <td>
          <div class="d-flex align-items-center gap-2">
            <div style="width:34px;height:34px;border-radius:10px;background:<?= $iBg ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
              <i class="bi <?= $iIco ?>" style="color:<?= $iCl ?>;font-size:.85rem;"></i>
            </div>
            <div>
              <div style="font-weight:600;color:var(--primary);font-size:.87rem;"><?= htmlspecialchars($tx['description']?:$tx['type']) ?></div>
              <?php if(!empty($tx['sender'])&&!$isC): ?>
              <div style="font-size:.74rem;color:var(--g400);">To: <?= htmlspecialchars($tx['recipient']??'') ?></div>
              <?php elseif(!empty($tx['sender'])&&$isC): ?>
              <div style="font-size:.74rem;color:var(--g400);">From: <?= htmlspecialchars($tx['sender']) ?></div>
              <?php endif; ?>
            </div>
          </div>
        </td>
        <td><span class="pill <?= $isC?'pill-green':'pill-red' ?>"><?= htmlspecialchars($tx['type']) ?></span></td>
        <td style="font-weight:700;color:<?= $isC?'var(--green)':'var(--red)' ?>;"><?= ($isC?'+':'−').formatCurrency($tx['amount']) ?></td>
        <td><code style="font-size:.75rem;background:var(--g100);padding:.15rem .4rem;border-radius:4px;"><?= htmlspecialchars($tx['reference']??'—') ?></code></td>
        <td style="color:var(--g600);font-size:.8rem;white-space:nowrap;"><?= date('M d, Y',strtotime($tx['created_at'])) ?></td>
        <td><span class="pill <?= $sp[0] ?>"><i class="bi <?= $sp[1] ?>"></i> <?= $tx['status'] ?></span></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<?php require_once '../includes/user_layout_end.php'; ?>
