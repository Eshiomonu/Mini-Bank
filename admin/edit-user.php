<?php
require_once '../includes/db.php';
redirectIfNotAdmin();

$admin_page  = 'users';
$admin_title = 'Edit User';

$user_id = intval($_GET['id'] ?? 0);
if (!$user_id) { header("Location: users.php"); exit(); }

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id); $stmt->execute();
$user = $stmt->get_result()->fetch_assoc(); $stmt->close();
if (!$user) { header("Location: users.php"); exit(); }

$errors      = [];
$success_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name   = sanitize($conn, $_POST['first_name']   ?? '');
    $last_name    = sanitize($conn, $_POST['last_name']    ?? '');
    $middle_name  = sanitize($conn, $_POST['middle_name']  ?? '');
    $email        = sanitize($conn, $_POST['email']        ?? '');
    $phone        = sanitize($conn, $_POST['phone']        ?? '');
    $dob          = sanitize($conn, $_POST['date_of_birth']?? '');
    $gender       = sanitize($conn, $_POST['gender']       ?? '');
    $nationality  = sanitize($conn, $_POST['nationality']  ?? '');
    $address      = sanitize($conn, $_POST['address']      ?? '');
    $city         = sanitize($conn, $_POST['city']         ?? '');
    $state        = sanitize($conn, $_POST['state']        ?? '');
    $zip          = sanitize($conn, $_POST['zip_code']     ?? '');
    $country      = sanitize($conn, $_POST['country']      ?? '');
    $id_type      = sanitize($conn, $_POST['id_type']      ?? '');
    $id_number    = sanitize($conn, $_POST['id_number']    ?? '');
    $occupation   = sanitize($conn, $_POST['occupation']   ?? '');
    $income       = sanitize($conn, $_POST['income_range'] ?? '');
    $account_type = sanitize($conn, $_POST['account_type'] ?? '');
    $status       = sanitize($conn, $_POST['status']       ?? '');
    $balance      = floatval($_POST['balance'] ?? 0);
    $pin          = sanitize($conn, $_POST['transaction_pin'] ?? '');
    $new_password = $_POST['new_password'] ?? '';

    // Validate
    if (empty($first_name)) $errors[] = 'First name is required.';
    if (empty($last_name))  $errors[] = 'Last name is required.';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if ($pin && !preg_match('/^\d{4}$/', $pin)) $errors[] = 'PIN must be exactly 4 digits.';

    // Check email uniqueness (excluding self)
    if (empty($errors)) {
        $chk = $conn->prepare("SELECT id FROM users WHERE email=? AND id!=?");
        $chk->bind_param("si", $email, $user_id); $chk->execute();
        if ($chk->get_result()->num_rows > 0) $errors[] = 'Email already in use by another account.';
        $chk->close();
    }

    if (empty($errors)) {
        // Build update query
        $pin_to_save = $pin ?: $user['transaction_pin'];

        if ($new_password) {
            $hashed = password_hash($new_password, PASSWORD_BCRYPT);
            $upd = $conn->prepare("UPDATE users SET first_name=?,last_name=?,middle_name=?,email=?,phone=?,date_of_birth=?,gender=?,nationality=?,address=?,city=?,state=?,zip_code=?,country=?,id_type=?,id_number=?,occupation=?,income_range=?,account_type=?,status=?,balance=?,transaction_pin=?,password=? WHERE id=?");
            $upd->bind_param("ssssssssssssssssssssdsi",
                $first_name,$last_name,$middle_name,$email,$phone,$dob,$gender,$nationality,
                $address,$city,$state,$zip,$country,$id_type,$id_number,$occupation,$income,
                $account_type,$status,$balance,$pin_to_save,$hashed,$user_id);
        } else {
            $upd = $conn->prepare("UPDATE users SET first_name=?,last_name=?,middle_name=?,email=?,phone=?,date_of_birth=?,gender=?,nationality=?,address=?,city=?,state=?,zip_code=?,country=?,id_type=?,id_number=?,occupation=?,income_range=?,account_type=?,status=?,balance=?,transaction_pin=? WHERE id=?");
            $upd->bind_param("sssssssssssssssssssdsi",
                $first_name,$last_name,$middle_name,$email,$phone,$dob,$gender,$nationality,
                $address,$city,$state,$zip,$country,$id_type,$id_number,$occupation,$income,
                $account_type,$status,$balance,$pin_to_save,$user_id);
        }

        if ($upd->execute()) {
            $success_msg = 'User updated successfully.';
            // Refresh user data
            $stmt2 = $conn->prepare("SELECT * FROM users WHERE id=?");
            $stmt2->bind_param("i", $user_id); $stmt2->execute();
            $user = $stmt2->get_result()->fetch_assoc(); $stmt2->close();
        } else {
            $errors[] = 'Database error: ' . $conn->error;
        }
        $upd->close();
    }
}

require_once '../includes/admin_layout.php';
?>

<!-- Breadcrumb -->
<div class="d-flex align-items-center gap-2 mb-3" style="font-size:.84rem;color:var(--g400);">
  <a href="users.php" style="color:var(--accent);">All Users</a>
  <i class="bi bi-chevron-right" style="font-size:.7rem;"></i>
  <a href="view-user.php?id=<?= $user_id ?>" style="color:var(--accent);"><?= htmlspecialchars($user['first_name'].' '.$user['last_name']) ?></a>
  <i class="bi bi-chevron-right" style="font-size:.7rem;"></i>
  <span>Edit</span>
</div>

<?php if ($success_msg): ?>
<div class="a-card mb-3 p-3" style="background:var(--green-lt);border-color:#A7F3D0;">
  <div class="d-flex align-items-center gap-2">
    <i class="bi bi-check-circle-fill" style="color:var(--green);font-size:1.2rem;flex-shrink:0;"></i>
    <span style="font-weight:700;color:var(--green);"><?= htmlspecialchars($success_msg) ?></span>
    <a href="view-user.php?id=<?= $user_id ?>" class="ms-auto act-btn act-btn-view">View Profile</a>
  </div>
</div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger border-0 rounded-3 mb-3" style="font-size:.86rem;">
  <i class="bi bi-exclamation-triangle-fill me-2"></i>
  <ul class="mb-0 mt-1 ps-3"><?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<form method="POST">
  <div class="row g-3">

    <!-- Personal Info -->
    <div class="col-lg-8">
      <div class="a-card mb-3">
        <div class="a-card-hdr"><span class="hdr-t"><i class="bi bi-person-fill me-2"></i>Personal Information</span></div>
        <div class="a-card-body">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">First Name <span class="text-danger">*</span></label>
              <input type="text" name="first_name" class="form-control" value="<?= htmlspecialchars($user['first_name']) ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Middle Name</label>
              <input type="text" name="middle_name" class="form-control" value="<?= htmlspecialchars($user['middle_name']??'') ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Last Name <span class="text-danger">*</span></label>
              <input type="text" name="last_name" class="form-control" value="<?= htmlspecialchars($user['last_name']) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Email Address <span class="text-danger">*</span></label>
              <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Phone</label>
              <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone']) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Date of Birth</label>
              <input type="date" name="date_of_birth" class="form-control" value="<?= htmlspecialchars($user['date_of_birth']??'') ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Gender</label>
              <select name="gender" class="form-select">
                <?php foreach(['Male','Female','Other'] as $g): ?>
                <option value="<?= $g ?>" <?= $user['gender']===$g?'selected':'' ?>><?= $g ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Nationality</label>
              <input type="text" name="nationality" class="form-control" value="<?= htmlspecialchars($user['nationality']??'') ?>">
            </div>
            <div class="col-12">
              <label class="form-label">Address</label>
              <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($user['address']??'') ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">City</label>
              <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($user['city']??'') ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">State</label>
              <input type="text" name="state" class="form-control" value="<?= htmlspecialchars($user['state']??'') ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">Zip Code</label>
              <input type="text" name="zip_code" class="form-control" value="<?= htmlspecialchars($user['zip_code']??'') ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">Country</label>
              <input type="text" name="country" class="form-control" value="<?= htmlspecialchars($user['country']??'') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Occupation</label>
              <input type="text" name="occupation" class="form-control" value="<?= htmlspecialchars($user['occupation']??'') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Income Range</label>
              <select name="income_range" class="form-select">
                <option value="">Select...</option>
                <?php foreach(['Under $20,000','$20,000 - $50,000','$50,000 - $100,000','$100,000 - $250,000','Over $250,000'] as $ir): ?>
                <option value="<?= $ir ?>" <?= $user['income_range']===$ir?'selected':'' ?>><?= $ir ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>
      </div>

      <!-- ID Info -->
      <div class="a-card mb-3">
        <div class="a-card-hdr"><span class="hdr-t"><i class="bi bi-card-text me-2"></i>Identification</span></div>
        <div class="a-card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">ID Type</label>
              <select name="id_type" class="form-select">
                <?php foreach(['Passport','Driver License','National ID','Voter Card'] as $it): ?>
                <option value="<?= $it ?>" <?= $user['id_type']===$it?'selected':'' ?>><?= $it ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">ID Number</label>
              <input type="text" name="id_number" class="form-control" value="<?= htmlspecialchars($user['id_number']??'') ?>">
            </div>
          </div>
        </div>
      </div>

      <!-- Password -->
      <div class="a-card">
        <div class="a-card-hdr"><span class="hdr-t"><i class="bi bi-lock-fill me-2"></i>Security</span></div>
        <div class="a-card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">New Password <span style="color:var(--g400);font-weight:400;">(leave blank to keep current)</span></label>
              <input type="password" name="new_password" class="form-control" placeholder="Enter new password to change...">
            </div>
            <div class="col-md-6">
              <label class="form-label">Transaction PIN</label>
              <input type="text" name="transaction_pin" class="form-control" maxlength="4" pattern="\d{4}"
                value="<?= htmlspecialchars($user['transaction_pin']) ?>" placeholder="4-digit PIN">
              <div class="form-text">Leave blank to keep current PIN.</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Right panel: Account Settings -->
    <div class="col-lg-4">
      <div class="a-card mb-3">
        <div class="a-card-hdr"><span class="hdr-t"><i class="bi bi-bank2 me-2"></i>Account Settings</span></div>
        <div class="a-card-body">
          <div class="mb-3">
            <label class="form-label">Account Number</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($user['account_number']) ?>" disabled style="background:var(--g50);color:var(--g400);">
            <div class="form-text">Account numbers cannot be changed.</div>
          </div>
          <div class="mb-3">
            <label class="form-label">Account Type</label>
            <select name="account_type" class="form-select">
              <?php foreach(['Savings','Checking','Business'] as $at): ?>
              <option value="<?= $at ?>" <?= $user['account_type']===$at?'selected':'' ?>><?= $at ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Account Status</label>
            <select name="status" class="form-select">
              <?php foreach(['Active','Inactive','Suspended'] as $st): ?>
              <option value="<?= $st ?>" <?= $user['status']===$st?'selected':'' ?>><?= $st ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Account Balance (USD)</label>
            <div class="d-flex">
              <span class="ig-pre" style="font-weight:700;">$</span>
              <input type="number" name="balance" class="form-control" style="border-left:none;border-radius:0 9px 9px 0 !important;"
                value="<?= number_format($user['balance'],2,'.','') ?>" min="0" step="0.01">
            </div>
            <div class="form-text">Edit with caution — this directly sets the balance.</div>
          </div>
        </div>
      </div>

      <!-- Quick info -->
      <div class="a-card">
        <div class="a-card-hdr"><span class="hdr-t">Account Summary</span></div>
        <div style="padding:0 1.2rem;">
          <?php foreach ([
            ['Member Since', date('M d, Y',strtotime($user['created_at']))],
            ['Current Balance', formatCurrency($user['balance'])],
            ['Current Status', $user['status']],
            ['Account Type', $user['account_type']],
          ] as $r): ?>
          <div style="display:flex;justify-content:space-between;align-items:center;padding:.7rem 0;border-bottom:1px solid var(--g100);font-size:.84rem;">
            <span style="color:var(--g600);"><?= $r[0] ?></span>
            <span style="font-weight:600;"><?= $r[1] ?></span>
          </div>
          <?php endforeach; ?>
        </div>
        <div style="padding:1rem 1.2rem;display:flex;gap:.5rem;">
          <button type="submit" class="btn fw-bold flex-fill" style="background:var(--primary);color:#fff;border:none;border-radius:9px;padding:.7rem;font-size:.9rem;">
            <i class="bi bi-check-lg me-1"></i>Save Changes
          </button>
          <a href="view-user.php?id=<?= $user_id ?>" class="btn fw-bold" style="border:1.5px solid var(--g200);border-radius:9px;padding:.7rem .9rem;color:var(--g600);font-size:.9rem;">
            Cancel
          </a>
        </div>
      </div>
    </div>

  </div>
</form>

<?php require_once '../includes/admin_layout_end.php'; ?>
