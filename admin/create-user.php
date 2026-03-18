<?php
require_once '../includes/db.php';
redirectIfNotAdmin();

$admin_page  = 'create-user';
$admin_title = 'Create New User';

$errors = []; $success = false; $generated_account = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name   = sanitize($conn, $_POST['first_name']   ?? '');
    $last_name    = sanitize($conn, $_POST['last_name']    ?? '');
    $middle_name  = sanitize($conn, $_POST['middle_name']  ?? '');
    $email        = sanitize($conn, $_POST['email']        ?? '');
    $phone        = sanitize($conn, $_POST['phone']        ?? '');
    $dob          = sanitize($conn, $_POST['date_of_birth']?? '');
    $gender       = sanitize($conn, $_POST['gender']       ?? '');
    $address      = sanitize($conn, $_POST['address']      ?? '');
    $city         = sanitize($conn, $_POST['city']         ?? '');
    $state        = sanitize($conn, $_POST['state']        ?? '');
    $country      = sanitize($conn, $_POST['country']      ?? 'United States');
    $id_type      = sanitize($conn, $_POST['id_type']      ?? '');
    $id_number    = sanitize($conn, $_POST['id_number']    ?? '');
    $account_type = sanitize($conn, $_POST['account_type'] ?? 'Savings');
    $initial_bal  = floatval($_POST['initial_balance']     ?? 0);
    $password     = $_POST['password']                     ?? '';
    $pin          = $_POST['transaction_pin']              ?? '';
    $status       = sanitize($conn, $_POST['status']       ?? 'Active');

    if (empty($first_name)) $errors[] = 'First name is required.';
    if (empty($last_name))  $errors[] = 'Last name is required.';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (empty($phone))      $errors[] = 'Phone is required.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if (!preg_match('/^\d{4}$/', $pin)) $errors[] = 'Transaction PIN must be exactly 4 digits.';

    if (empty($errors)) {
        $chk = $conn->prepare("SELECT id FROM users WHERE email=?");
        $chk->bind_param("s", $email); $chk->execute();
        if ($chk->get_result()->num_rows > 0) $errors[] = 'Email already exists.';
        $chk->close();
    }

    if (empty($errors)) {
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $acct   = generateAccountNumber();
        do {
            $c = $conn->prepare("SELECT id FROM users WHERE account_number=?");
            $c->bind_param("s", $acct); $c->execute();
            $exists = $c->get_result()->num_rows > 0; $c->close();
            if ($exists) $acct = generateAccountNumber();
        } while ($exists);

        $stmt = $conn->prepare("INSERT INTO users (account_number,first_name,last_name,middle_name,email,phone,date_of_birth,gender,address,city,state,country,id_type,id_number,account_type,password,transaction_pin,balance,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("sssssssssssssssssds",
            $acct,$first_name,$last_name,$middle_name,$email,$phone,$dob,$gender,
            $address,$city,$state,$country,$id_type,$id_number,$account_type,$hashed,$pin,$initial_bal,$status);
        if ($stmt->execute()) { $generated_account = $acct; $success = true; }
        else $errors[] = 'Database error. Please try again.';
        $stmt->close();
    }
}

require_once '../includes/admin_layout.php';
?>

<?php if ($success): ?>
<div class="a-card text-center" style="padding:3.5rem 2rem;">
  <div style="width:72px;height:72px;background:var(--green-lt);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 1.5rem;font-size:2rem;">✅</div>
  <h4 style="font-family:'Playfair Display',serif;margin-bottom:.5rem;">Account Created!</h4>
  <p style="color:var(--g600);font-size:.9rem;max-width:380px;margin:0 auto 1.5rem;">The customer account has been created. Share the account number below with the customer.</p>
  <div style="background:#F0F4FF;border:1.5px solid #C7D2FE;border-radius:12px;padding:1.25rem 2rem;display:inline-block;margin-bottom:2rem;">
    <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:var(--accent);margin-bottom:.35rem;">Account Number</div>
    <div style="font-family:'Playfair Display',serif;font-size:2rem;font-weight:700;color:var(--primary);letter-spacing:.12em;"><?= htmlspecialchars($generated_account) ?></div>
  </div><br>
  <div class="d-flex gap-2 justify-content-center flex-wrap">
    <a href="create-user.php" class="act-btn act-btn-edit" style="padding:.6rem 1.3rem;font-size:.88rem;"><i class="bi bi-person-plus-fill me-1"></i>Create Another</a>
    <a href="users.php" class="act-btn act-btn-view" style="padding:.6rem 1.3rem;font-size:.88rem;"><i class="bi bi-people me-1"></i>View All Users</a>
  </div>
</div>

<?php else: ?>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger border-0 rounded-3 mb-3" style="font-size:.86rem;">
  <i class="bi bi-exclamation-triangle-fill me-2"></i>
  <ul class="mb-0 mt-1 ps-3"><?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<div class="a-card">
  <div class="a-card-hdr">
    <span class="hdr-t"><i class="bi bi-person-plus-fill me-2"></i>New Customer Account</span>
    <span style="font-size:.78rem;color:var(--g400);">Account number auto-generated</span>
  </div>
  <div class="a-card-body">
    <form method="POST">

      <!-- Section: Personal -->
      <div style="font-size:.7rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--accent);border-bottom:1.5px solid var(--g100);padding-bottom:.4rem;margin-bottom:1rem;">Personal Information</div>
      <div class="row g-3 mb-3">
        <div class="col-md-4"><label class="form-label">First Name <span class="text-danger">*</span></label><input type="text" name="first_name" class="form-control" value="<?= htmlspecialchars($_POST['first_name']??'') ?>" required></div>
        <div class="col-md-4"><label class="form-label">Middle Name</label><input type="text" name="middle_name" class="form-control" value="<?= htmlspecialchars($_POST['middle_name']??'') ?>"></div>
        <div class="col-md-4"><label class="form-label">Last Name <span class="text-danger">*</span></label><input type="text" name="last_name" class="form-control" value="<?= htmlspecialchars($_POST['last_name']??'') ?>" required></div>
        <div class="col-md-4"><label class="form-label">Date of Birth</label><input type="date" name="date_of_birth" class="form-control" value="<?= htmlspecialchars($_POST['date_of_birth']??'') ?>"></div>
        <div class="col-md-4"><label class="form-label">Gender</label>
          <select name="gender" class="form-select"><option value="">Select</option><?php foreach(['Male','Female','Other'] as $g): ?><option value="<?= $g ?>" <?= (($_POST['gender']??'')===$g)?'selected':'' ?>><?= $g ?></option><?php endforeach; ?></select>
        </div>
        <div class="col-md-4"><label class="form-label">Phone <span class="text-danger">*</span></label><input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($_POST['phone']??'') ?>" required></div>
        <div class="col-md-6"><label class="form-label">Email <span class="text-danger">*</span></label><input type="email" name="email" class="form-control" value="<?= htmlspecialchars($_POST['email']??'') ?>" required></div>
        <div class="col-md-6"><label class="form-label">Address</label><input type="text" name="address" class="form-control" value="<?= htmlspecialchars($_POST['address']??'') ?>"></div>
        <div class="col-md-3"><label class="form-label">City</label><input type="text" name="city" class="form-control" value="<?= htmlspecialchars($_POST['city']??'') ?>"></div>
        <div class="col-md-3"><label class="form-label">State</label><input type="text" name="state" class="form-control" value="<?= htmlspecialchars($_POST['state']??'') ?>"></div>
        <div class="col-md-6"><label class="form-label">Country</label>
          <select name="country" class="form-select">
            <?php foreach(['United States','United Kingdom','Canada','Nigeria','Ghana','South Africa','India','Australia','Other'] as $c): ?>
            <option value="<?= $c ?>" <?= (($_POST['country']??'United States')===$c)?'selected':'' ?>><?= $c ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <!-- Section: Identity & Account -->
      <div style="font-size:.7rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--accent);border-bottom:1.5px solid var(--g100);padding-bottom:.4rem;margin-bottom:1rem;margin-top:.5rem;">Identity &amp; Account</div>
      <div class="row g-3 mb-3">
        <div class="col-md-4"><label class="form-label">ID Type</label>
          <select name="id_type" class="form-select"><option value="">Select</option><?php foreach(['Passport','Driver License','National ID','Voter Card'] as $it): ?><option value="<?= $it ?>" <?= (($_POST['id_type']??'')===$it)?'selected':'' ?>><?= $it ?></option><?php endforeach; ?></select>
        </div>
        <div class="col-md-4"><label class="form-label">ID Number</label><input type="text" name="id_number" class="form-control" value="<?= htmlspecialchars($_POST['id_number']??'') ?>"></div>
        <div class="col-md-4"><label class="form-label">Account Type</label>
          <select name="account_type" class="form-select"><?php foreach(['Savings','Checking','Business'] as $at): ?><option value="<?= $at ?>" <?= (($_POST['account_type']??'Savings')===$at)?'selected':'' ?>><?= $at ?></option><?php endforeach; ?></select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Initial Balance ($)</label>
          <div class="d-flex"><span class="ig-pre" style="font-weight:700;">$</span><input type="number" name="initial_balance" class="form-control" style="border-left:none;border-radius:0 9px 9px 0 !important;" value="<?= htmlspecialchars($_POST['initial_balance']??'0') ?>" min="0" step="0.01"></div>
        </div>
        <div class="col-md-4"><label class="form-label">Account Status</label>
          <select name="status" class="form-select"><?php foreach(['Active','Inactive','Suspended'] as $st): ?><option value="<?= $st ?>" <?= (($_POST['status']??'Active')===$st)?'selected':'' ?>><?= $st ?></option><?php endforeach; ?></select>
        </div>
      </div>

      <!-- Section: Security -->
      <div style="font-size:.7rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--accent);border-bottom:1.5px solid var(--g100);padding-bottom:.4rem;margin-bottom:1rem;margin-top:.5rem;">Security</div>
      <div class="row g-3 mb-4">
        <div class="col-md-5"><label class="form-label">Password <span class="text-danger">*</span></label><input type="password" name="password" class="form-control" placeholder="Minimum 8 characters" required></div>
        <div class="col-md-3"><label class="form-label">Transaction PIN <span class="text-danger">*</span></label><input type="text" name="transaction_pin" class="form-control" maxlength="4" pattern="\d{4}" placeholder="4 digits" required></div>
      </div>

      <div class="d-flex gap-2 flex-wrap">
        <button type="submit" class="act-btn act-btn-edit" style="padding:.65rem 1.5rem;font-size:.9rem;">
          <i class="bi bi-person-plus-fill me-1"></i>Create Account
        </button>
        <a href="users.php" class="act-btn act-btn-view" style="padding:.65rem 1.2rem;font-size:.9rem;">Cancel</a>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php require_once '../includes/admin_layout_end.php'; ?>
