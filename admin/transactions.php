<?php
require_once '../includes/db.php';
redirectIfNotAdmin();

$admin_page  = 'transactions';
$admin_title = 'All Transactions';

$f_type   = sanitize($conn, $_GET['type']   ?? '');
$f_status = sanitize($conn, $_GET['status'] ?? '');
$f_search = sanitize($conn, $_GET['search'] ?? '');
$f_from   = sanitize($conn, $_GET['from']   ?? '');
$f_to     = sanitize($conn, $_GET['to']     ?? '');

$where = "WHERE 1=1";
if ($f_type)   $where .= " AND t.type='$f_type'";
if ($f_status) $where .= " AND t.status='$f_status'";
if ($f_from)   $where .= " AND DATE(t.created_at)>='$f_from'";
if ($f_to)     $where .= " AND DATE(t.created_at)<='$f_to'";
if ($f_search) $where .= " AND (u.first_name LIKE '%$f_search%' OR u.last_name LIKE '%$f_search%' OR u.account_number LIKE '%$f_search%' OR t.reference LIKE '%$f_search%')";

$transactions = $conn->query("
    SELECT t.*, u.first_name, u.last_name, u.account_number
    FROM transactions t JOIN users u ON t.user_id = u.id
    $where ORDER BY t.created_at DESC LIMIT 200
")->fetch_all(MYSQLI_ASSOC);

// Summary
$summary = $conn->query("SELECT type, COUNT(*) as cnt, SUM(amount) as total FROM transactions GROUP BY type")->fetch_all(MYSQLI_ASSOC);
$sumMap = [];
foreach ($summary as $s) $sumMap[$s['type']] = $s;

require_once '../includes/admin_layout.php';
?>

<!-- Summary Chips -->
<div class="row g-3 mb-3">
<?php
$sc = [
  ['Credit',       'pill-green', 'bi-arrow-down-circle-fill'],
  ['Debit',        'pill-red',   'bi-arrow-up-circle-fill'],
  ['Transfer',     'pill-amber', 'bi-arrow-left-right'],
  ['Wire Transfer','pill-blue',  'bi-globe-americas'],
];
foreach ($sc as $s):
  $d = $sumMap[$s[0]] ?? ['cnt'=>0,'total'=>0];
?>
<div class="col-6 col-lg-3">
  <div class="a-card" style="padding:1rem 1.2rem;">
    <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--g400);margin-bottom:.3rem;"><?= $s[0] ?></div>
    <div style="font-family:'Playfair Display',serif;font-size:1.3rem;font-weight:700;"><?= formatCurrency($d['total']) ?></div>
    <div style="font-size:.76rem;color:var(--g400);margin-top:.25rem;"><?= number_format($d['cnt']) ?> txn<?= $d['cnt']!=1?'s':'' ?></div>
  </div>
</div>
<?php endforeach; ?>
</div>

<!-- Filters -->
<div class="a-card mb-3">
  <div class="a-card-body">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-12 col-md-3">
        <label class="form-label">Search</label>
        <div class="d-flex">
          <span class="ig-pre"><i class="bi bi-search"></i></span>
          <input type="text" name="search" class="form-control" style="border-left:none;border-radius:0 9px 9px 0 !important;" value="<?= htmlspecialchars($f_search) ?>" placeholder="Name, account, ref...">
        </div>
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label">Type</label>
        <select name="type" class="form-select">
          <option value="">All Types</option>
          <?php foreach(['Credit','Debit','Transfer','Wire Transfer'] as $t): ?>
          <option value="<?= $t ?>" <?= $f_type===$t?'selected':'' ?>><?= $t ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
          <option value="">All Statuses</option>
          <?php foreach(['Completed','Pending','Failed'] as $s): ?>
          <option value="<?= $s ?>" <?= $f_status===$s?'selected':'' ?>><?= $s ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label">From</label>
        <input type="date" name="from" class="form-control" value="<?= $f_from ?>">
      </div>
      <div class="col-6 col-md-1">
        <label class="form-label">To</label>
        <input type="date" name="to" class="form-control" value="<?= $f_to ?>">
      </div>
      <div class="col-6 col-md-1">
        <button type="submit" class="btn w-100 fw-bold" style="background:var(--accent);color:#fff;border:none;border-radius:9px;padding:.65rem;font-size:.85rem;">Go</button>
      </div>
      <div class="col-6 col-md-1">
        <a href="transactions.php" class="btn w-100 fw-bold" style="border:1.5px solid var(--g200);border-radius:9px;padding:.65rem;font-size:.85rem;color:var(--g600);">✕</a>
      </div>
    </form>
  </div>
</div>

<!-- Table -->
<div class="a-card">
  <div class="a-card-hdr">
    <span class="hdr-t"><?= count($transactions) ?> transaction<?= count($transactions)!=1?'s':'' ?> found</span>
  </div>
  <div class="table-responsive">
    <table class="a-table">
      <thead>
        <tr>
          <th>#</th>
          <th>Customer</th>
          <th class="hide-sm">Account</th>
          <th>Type</th>
          <th>Amount</th>
          <th class="hide-sm">Description</th>
          <th class="hide-sm">Reference</th>
          <th>Status</th>
          <th>Date</th>
        </tr>
      </thead>
      <tbody>
      <?php if (empty($transactions)): ?>
      <tr><td colspan="9" class="text-center py-4" style="color:var(--g400);">No transactions match the filters.</td></tr>
      <?php endif; ?>
      <?php foreach ($transactions as $i => $tx):
        $isC = $tx['type']==='Credit';
        $sp  = match($tx['status']){'Completed'=>'pill-green','Pending'=>'pill-amber','Failed'=>'pill-red',default=>'pill-gray'};
      ?>
      <tr>
        <td style="color:var(--g400);font-size:.8rem;"><?= $i+1 ?></td>
        <td style="font-weight:600;font-size:.84rem;"><?= htmlspecialchars($tx['first_name'].' '.$tx['last_name']) ?></td>
        <td class="hide-sm"><code style="font-size:.76rem;background:var(--g100);padding:.15rem .4rem;border-radius:4px;"><?= htmlspecialchars($tx['account_number']) ?></code></td>
        <td>
          <span class="pill <?= $isC?'pill-green':'pill-red' ?>">
            <?= htmlspecialchars($tx['type']) ?>
          </span>
        </td>
        <td style="font-weight:700;font-size:.84rem;color:<?= $isC?'var(--green)':'var(--red)' ?>;">
          <?= ($isC?'+':'−').formatCurrency($tx['amount']) ?>
        </td>
        <td class="hide-sm" style="color:var(--g600);font-size:.8rem;max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($tx['description']??'—') ?></td>
        <td class="hide-sm"><code style="font-size:.73rem;color:var(--g400);"><?= htmlspecialchars($tx['reference']??'—') ?></code></td>
        <td><span class="pill <?= $sp ?>"><?= htmlspecialchars($tx['status']) ?></span></td>
        <td style="color:var(--g400);font-size:.8rem;white-space:nowrap;"><?= date('M d, Y', strtotime($tx['created_at'])) ?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once '../includes/admin_layout_end.php'; ?>
