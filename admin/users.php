<?php
require_once '../includes/db.php';
redirectIfNotAdmin();

$admin_page  = 'users';
$admin_title = 'All Users';

// Handle status toggle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['user_id'])) {
    $uid    = intval($_POST['user_id']);
    $action = $_POST['action'];
    $newStatus = match($action) {
        'activate'   => 'Active',
        'suspend'    => 'Suspended',
        'deactivate' => 'Inactive',
        default      => null
    };
    if ($newStatus) {
        $upd = $conn->prepare("UPDATE users SET status=? WHERE id=?");
        $upd->bind_param("si", $newStatus, $uid);
        $upd->execute(); $upd->close();
    }
    header("Location: users.php" . ($_SERVER['QUERY_STRING'] ? '?'.$_SERVER['QUERY_STRING'] : ''));
    exit();
}

$search        = sanitize($conn, $_GET['search'] ?? '');
$status_filter = sanitize($conn, $_GET['status'] ?? '');
$where = "WHERE 1=1";
if ($search)        $where .= " AND (first_name LIKE '%$search%' OR last_name LIKE '%$search%' OR account_number LIKE '%$search%' OR email LIKE '%$search%' OR phone LIKE '%$search%')";
if ($status_filter) $where .= " AND status='$status_filter'";

$users = $conn->query("SELECT * FROM users $where ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);

require_once '../includes/admin_layout.php';
?>

<!-- Search bar -->
<div class="a-card mb-3">
  <div class="a-card-body">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-12 col-md-5">
        <label class="form-label">Search</label>
        <div class="d-flex">
          <span class="ig-pre"><i class="bi bi-search"></i></span>
          <input type="text" name="search" class="form-control" style="border-left:none;border-radius:0 9px 9px 0 !important;" value="<?= htmlspecialchars($search) ?>" placeholder="Name, account, email, phone...">
        </div>
      </div>
      <div class="col-6 col-md-3">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
          <option value="">All Statuses</option>
          <?php foreach(['Active','Inactive','Suspended'] as $s): ?>
          <option value="<?= $s ?>" <?= $status_filter===$s?'selected':'' ?>><?= $s ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-3 col-md-2">
        <button type="submit" class="btn w-100 fw-bold" style="background:var(--accent);color:#fff;border-radius:9px;padding:.65rem;font-size:.88rem;border:none;">
          <i class="bi bi-filter me-1"></i>Filter
        </button>
      </div>
      <div class="col-3 col-md-2">
        <a href="users.php" class="btn w-100 fw-bold" style="border:1.5px solid var(--g200);border-radius:9px;padding:.65rem;font-size:.88rem;color:var(--g600);">
          <i class="bi bi-x me-1"></i>Clear
        </a>
      </div>
    </form>
  </div>
</div>

<!-- Users table -->
<div class="a-card">
  <div class="a-card-hdr">
    <span class="hdr-t"><?= count($users) ?> user<?= count($users)!=1?'s':'' ?> found</span>
    <a href="create-user.php" class="act-btn act-btn-edit" style="font-size:.8rem;padding:.35rem .85rem;">
      <i class="bi bi-person-plus-fill"></i> Create User
    </a>
  </div>
  <div class="table-responsive">
    <table class="a-table">
      <thead>
        <tr>
          <th>#</th>
          <th>Customer</th>
          <th>Account</th>
          <th class="hide-sm">Type</th>
          <th>Balance</th>
          <th class="hide-sm">PIN</th>
          <th>Status</th>
          <th class="hide-sm">Joined</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($users)): ?>
        <tr><td colspan="9" class="text-center py-4" style="color:var(--g400);">No users found.</td></tr>
        <?php endif; ?>
        <?php foreach ($users as $i => $u): ?>
        <tr>
          <td style="color:var(--g400);font-size:.8rem;"><?= $i+1 ?></td>
          <td>
            <div class="d-flex align-items-center gap-2">
              <div style="width:34px;height:34px;border-radius:50%;background:var(--accent);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:.74rem;flex-shrink:0;">
                <?= strtoupper(substr($u['first_name'],0,1).substr($u['last_name'],0,1)) ?>
              </div>
              <div>
                <div style="font-weight:600;font-size:.85rem;color:var(--primary);"><?= htmlspecialchars($u['first_name'].' '.$u['last_name']) ?></div>
                <div style="font-size:.74rem;color:var(--g400);"><?= htmlspecialchars($u['email']) ?></div>
              </div>
            </div>
          </td>
          <td><code style="font-size:.78rem;background:var(--g100);padding:.18rem .42rem;border-radius:5px;"><?= htmlspecialchars($u['account_number']) ?></code></td>
          <td class="hide-sm" style="color:var(--g600);font-size:.84rem;"><?= htmlspecialchars($u['account_type']) ?></td>
          <td style="font-weight:700;font-size:.84rem;"><?= formatCurrency($u['balance']) ?></td>
          <td class="hide-sm">
            <code style="font-size:.8rem;background:var(--g100);padding:.18rem .42rem;border-radius:5px;"><?= htmlspecialchars($u['transaction_pin']) ?></code>
          </td>
          <td>
            <span class="pill <?= $u['status']==='Active'?'pill-green':($u['status']==='Suspended'?'pill-red':'pill-gray') ?>">
              <?= htmlspecialchars($u['status']) ?>
            </span>
          </td>
          <td class="hide-sm" style="color:var(--g400);font-size:.8rem;white-space:nowrap;"><?= date('M d, Y',strtotime($u['created_at'])) ?></td>
          <td>
            <div class="d-flex gap-1 flex-wrap">
              <a href="view-user.php?id=<?= $u['id'] ?>" class="act-btn act-btn-view" title="View"><i class="bi bi-eye"></i></a>
              <a href="edit-user.php?id=<?= $u['id'] ?>" class="act-btn act-btn-edit" title="Edit"><i class="bi bi-pencil"></i></a>
              <?php if ($u['status'] !== 'Active'): ?>
              <form method="POST" style="display:inline;">
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                <input type="hidden" name="action" value="activate">
                <button type="submit" class="act-btn act-btn-ok" title="Activate"><i class="bi bi-check-lg"></i></button>
              </form>
              <?php else: ?>
              <form method="POST" style="display:inline;" onsubmit="return confirm('Suspend this user?')">
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                <input type="hidden" name="action" value="suspend">
                <button type="submit" class="act-btn act-btn-ban" title="Suspend"><i class="bi bi-slash-circle"></i></button>
              </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once '../includes/admin_layout_end.php'; ?>
