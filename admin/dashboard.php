<?php
require_once '../includes/db.php';
redirectIfNotAdmin();

$admin_page  = 'dashboard';
$admin_title = 'Dashboard';

$totalUsers   = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
$activeUsers  = $conn->query("SELECT COUNT(*) as c FROM users WHERE status='Active'")->fetch_assoc()['c'];
$totalBalance = $conn->query("SELECT SUM(balance) as s FROM users")->fetch_assoc()['s'] ?? 0;
$totalTx      = $conn->query("SELECT COUNT(*) as c FROM transactions")->fetch_assoc()['c'];
$pendingTx    = $conn->query("SELECT COUNT(*) as c FROM transactions WHERE status='Pending'")->fetch_assoc()['c'];
$todayUsers   = $conn->query("SELECT COUNT(*) as c FROM users WHERE DATE(created_at)=CURDATE()")->fetch_assoc()['c'];
$recentUsers  = $conn->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 8")->fetch_all(MYSQLI_ASSOC);
$recentTx     = $conn->query("SELECT t.*,u.first_name,u.last_name FROM transactions t JOIN users u ON t.user_id=u.id ORDER BY t.created_at DESC LIMIT 6")->fetch_all(MYSQLI_ASSOC);

require_once '../includes/admin_layout.php';
?>

<!-- Stat Cards -->
<div class="row g-3 mb-3">
<?php
$stats = [
  ['Total Users',    number_format($totalUsers),           'bi-people-fill',        '#DBEAFE','#2563EB', $activeUsers.' active'],
  ['Total Balance',  formatCurrency($totalBalance),        'bi-currency-dollar',    '#DCFCE7','#16A34A', 'Across all accounts'],
  ['Transactions',   number_format($totalTx),              'bi-arrow-left-right',   '#F3E8FF','#7C3AED', 'All time'],
  ['Pending',        number_format($pendingTx),            'bi-clock-fill',         '#FEF9C3','#CA8A04', 'Awaiting approval'],
  ['New Today',      number_format($todayUsers),           'bi-person-plus-fill',   '#FFF7ED','#EA580C', 'Registrations today'],
  ['Active Accounts',number_format($activeUsers),          'bi-shield-check-fill',  '#DCFCE7','#16A34A', 'Currently active'],
];
foreach ($stats as $s): ?>
<div class="col-6 col-lg-4 col-xl-2">
  <div class="a-card" style="padding:1.1rem 1.2rem;">
    <div class="d-flex justify-content-between align-items-start mb-2">
      <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--g400);"><?= $s[0] ?></div>
      <div style="width:34px;height:34px;border-radius:9px;background:<?= $s[3] ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
        <i class="bi <?= $s[2] ?>" style="color:<?= $s[4] ?>;font-size:.9rem;"></i>
      </div>
    </div>
    <div style="font-family:'Playfair Display',serif;font-size:1.5rem;font-weight:700;color:var(--primary);line-height:1;"><?= $s[1] ?></div>
    <div style="font-size:.74rem;color:var(--g400);margin-top:.4rem;"><?= $s[5] ?></div>
  </div>
</div>
<?php endforeach; ?>
</div>

<!-- Quick Actions -->
<div class="row g-2 mb-3">
<?php
$qa = [
  ['create-user.php', 'bi-person-plus-fill', '#DBEAFE','#2563EB', 'Create User'],
  ['credit-user.php', 'bi-plus-circle-fill', '#DCFCE7','#16A34A', 'Credit Account'],
  ['debit-user.php',  'bi-dash-circle-fill', '#FEE2E2','#DC2626', 'Debit Account'],
  ['transfers.php',   'bi-arrow-left-right', '#FEF9C3','#CA8A04', 'Transfers'],
  ['users.php',       'bi-people-fill',      '#F3E8FF','#7C3AED', 'Manage Users'],
  ['transactions.php','bi-receipt-cutoff',   '#EFF6FF','#3B82F6', 'Transactions'],
];
foreach ($qa as $q): ?>
<div class="col-6 col-md-4 col-lg-2">
  <a href="<?= $q[0] ?>" class="a-card d-flex align-items-center gap-2" style="padding:.85rem;transition:all .2s;" onmouseover="this.style.borderColor='var(--accent)';this.style.transform='translateY(-2px)'" onmouseout="this.style.borderColor='var(--g200)';this.style.transform=''">
    <div style="width:36px;height:36px;border-radius:9px;background:<?= $q[2] ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
      <i class="bi <?= $q[1] ?>" style="color:<?= $q[3] ?>;font-size:.95rem;"></i>
    </div>
    <span style="font-size:.82rem;font-weight:700;color:var(--primary);"><?= $q[4] ?></span>
  </a>
</div>
<?php endforeach; ?>
</div>

<div class="row g-3">
  <!-- Recent Registrations -->
  <div class="col-lg-7">
    <div class="a-card">
      <div class="a-card-hdr">
        <span class="hdr-t">Recent Registrations</span>
        <a href="users.php" style="font-size:.78rem;font-weight:600;color:var(--accent);">View All <i class="bi bi-arrow-right"></i></a>
      </div>
      <div class="table-responsive">
        <table class="a-table">
          <thead><tr><th>Customer</th><th>Account</th><th>Balance</th><th>Status</th><th>Action</th></tr></thead>
          <tbody>
          <?php foreach ($recentUsers as $u): ?>
          <tr>
            <td>
              <div class="d-flex align-items-center gap-2">
                <div style="width:32px;height:32px;border-radius:50%;background:var(--accent);display:flex;align-items:center;justify-content:center;color:#fff;font-size:.72rem;font-weight:700;flex-shrink:0;"><?= strtoupper(substr($u['first_name'],0,1).substr($u['last_name'],0,1)) ?></div>
                <div>
                  <div style="font-weight:600;font-size:.84rem;"><?= htmlspecialchars($u['first_name'].' '.$u['last_name']) ?></div>
                  <div style="font-size:.72rem;color:var(--g400);"><?= htmlspecialchars($u['email']) ?></div>
                </div>
              </div>
            </td>
            <td><code style="font-size:.76rem;background:var(--g100);padding:.15rem .4rem;border-radius:5px;"><?= htmlspecialchars($u['account_number']) ?></code></td>
            <td style="font-weight:700;font-size:.84rem;"><?= formatCurrency($u['balance']) ?></td>
            <td><span class="pill <?= $u['status']==='Active'?'pill-green':($u['status']==='Suspended'?'pill-red':'pill-gray') ?>"><?= $u['status'] ?></span></td>
            <td>
              <div class="d-flex gap-1">
                <a href="view-user.php?id=<?= $u['id'] ?>" class="act-btn act-btn-view"><i class="bi bi-eye"></i></a>
                <a href="edit-user.php?id=<?= $u['id'] ?>" class="act-btn act-btn-edit"><i class="bi bi-pencil"></i></a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Recent Transactions -->
  <div class="col-lg-5">
    <div class="a-card">
      <div class="a-card-hdr">
        <span class="hdr-t">Recent Transactions</span>
        <a href="transactions.php" style="font-size:.78rem;font-weight:600;color:var(--accent);">View All</a>
      </div>
      <div style="padding:0 1.1rem;">
        <?php foreach ($recentTx as $tx):
          $isC = $tx['type']==='Credit';
          $sp  = match($tx['status']){'Completed'=>['pill-green','bi-check-circle-fill'],'Pending'=>['pill-amber','bi-clock'],'Failed'=>['pill-red','bi-x-circle-fill'],default=>['pill-gray','bi-dash']};
        ?>
        <div class="d-flex align-items-center gap-2 py-2" style="border-bottom:1px solid var(--g100);">
          <div style="width:34px;height:34px;border-radius:9px;background:<?= $isC?'var(--green-lt)':'var(--red-lt)' ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <i class="bi <?= $isC?'bi-arrow-down-left':'bi-arrow-up-right' ?>" style="color:<?= $isC?'var(--green)':'var(--red)' ?>;"></i>
          </div>
          <div style="flex:1;min-width:0;">
            <div style="font-weight:600;font-size:.82rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($tx['first_name'].' '.$tx['last_name']) ?></div>
            <div style="font-size:.72rem;color:var(--g400);"><?= htmlspecialchars($tx['type']) ?> &bull; <?= date('M d',strtotime($tx['created_at'])) ?></div>
          </div>
          <div style="font-weight:700;font-size:.84rem;color:<?= $isC?'var(--green)':'var(--red)' ?>;white-space:nowrap;"><?= ($isC?'+':'−').formatCurrency($tx['amount']) ?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<?php require_once '../includes/admin_layout_end.php'; ?>
