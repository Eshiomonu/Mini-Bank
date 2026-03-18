<?php
require_once '../includes/db.php';
redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id); $stmt->execute();
$user = $stmt->get_result()->fetch_assoc(); $stmt->close();

$page_title  = 'My Profile';
$active_link = 'profile.php';

$success_msg = '';
$error_msg   = '';
$active_tab  = $_GET['tab'] ?? 'personal';

/* ── Handle form submissions ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    /* ── 1. Update Personal Info ── */
    if ($action === 'update_personal') {
        $first_name  = sanitize($conn, $_POST['first_name']  ?? '');
        $last_name   = sanitize($conn, $_POST['last_name']   ?? '');
        $middle_name = sanitize($conn, $_POST['middle_name'] ?? '');
        $phone       = sanitize($conn, $_POST['phone']       ?? '');
        $dob         = sanitize($conn, $_POST['date_of_birth'] ?? '');
        $gender      = sanitize($conn, $_POST['gender']      ?? '');
        $nationality = sanitize($conn, $_POST['nationality'] ?? '');
        $occupation  = sanitize($conn, $_POST['occupation']  ?? '');
        $income_range= sanitize($conn, $_POST['income_range']?? '');

        if (empty($first_name) || empty($last_name) || empty($phone)) {
            $error_msg = 'First name, last name, and phone are required.';
        } else {
            $upd = $conn->prepare("UPDATE users SET first_name=?,last_name=?,middle_name=?,phone=?,date_of_birth=?,gender=?,nationality=?,occupation=?,income_range=? WHERE id=?");
            $upd->bind_param("sssssssssi", $first_name,$last_name,$middle_name,$phone,$dob,$gender,$nationality,$occupation,$income_range,$user_id);
            if ($upd->execute()) {
                $success_msg = 'Personal information updated successfully.';
                // Refresh user
                $stmt2 = $conn->prepare("SELECT * FROM users WHERE id=?");
                $stmt2->bind_param("i",$user_id); $stmt2->execute();
                $user = $stmt2->get_result()->fetch_assoc(); $stmt2->close();
            } else {
                $error_msg = 'Update failed. Please try again.';
            }
            $upd->close();
        }
        $active_tab = 'personal';
    }

    /* ── 2. Update Address ── */
    if ($action === 'update_address') {
        $address  = sanitize($conn, $_POST['address']  ?? '');
        $city     = sanitize($conn, $_POST['city']     ?? '');
        $state    = sanitize($conn, $_POST['state']    ?? '');
        $zip      = sanitize($conn, $_POST['zip_code'] ?? '');
        $country  = sanitize($conn, $_POST['country']  ?? '');

        if (empty($address) || empty($city)) {
            $error_msg = 'Address and city are required.';
        } else {
            $upd = $conn->prepare("UPDATE users SET address=?,city=?,state=?,zip_code=?,country=? WHERE id=?");
            $upd->bind_param("sssssi",$address,$city,$state,$zip,$country,$user_id);
            if ($upd->execute()) {
                $success_msg = 'Address updated successfully.';
                $stmt2 = $conn->prepare("SELECT * FROM users WHERE id=?");
                $stmt2->bind_param("i",$user_id); $stmt2->execute();
                $user = $stmt2->get_result()->fetch_assoc(); $stmt2->close();
            } else { $error_msg = 'Update failed.'; }
            $upd->close();
        }
        $active_tab = 'address';
    }

    /* ── 3. Change Password ── */
    if ($action === 'change_password') {
        $current  = $_POST['current_password'] ?? '';
        $new_pass = $_POST['new_password']     ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if (!password_verify($current, $user['password'])) {
            $error_msg = 'Current password is incorrect.';
        } elseif (strlen($new_pass) < 8) {
            $error_msg = 'New password must be at least 8 characters.';
        } elseif ($new_pass !== $confirm) {
            $error_msg = 'New passwords do not match.';
        } else {
            $hash = password_hash($new_pass, PASSWORD_BCRYPT);
            $upd  = $conn->prepare("UPDATE users SET password=? WHERE id=?");
            $upd->bind_param("si",$hash,$user_id);
            if ($upd->execute()) $success_msg = 'Password changed successfully.';
            else $error_msg = 'Password change failed.';
            $upd->close();
        }
        $active_tab = 'security';
    }

    /* ── 4. Change PIN ── */
    if ($action === 'change_pin') {
        $current_pin = $_POST['current_pin'] ?? '';
        $new_pin     = $_POST['new_pin']     ?? '';
        $confirm_pin = $_POST['confirm_pin'] ?? '';

        if ($current_pin !== $user['transaction_pin']) {
            $error_msg = 'Current PIN is incorrect.';
        } elseif (!preg_match('/^\d{4}$/', $new_pin)) {
            $error_msg = 'PIN must be exactly 4 digits.';
        } elseif ($new_pin !== $confirm_pin) {
            $error_msg = 'New PINs do not match.';
        } else {
            $upd = $conn->prepare("UPDATE users SET transaction_pin=? WHERE id=?");
            $upd->bind_param("si",$new_pin,$user_id);
            if ($upd->execute()) $success_msg = 'Transaction PIN changed successfully.';
            else $error_msg = 'PIN change failed.';
            $upd->close();
        }
        $active_tab = 'security';
    }

    /* ── 5. Upload Profile Photo ── */
    if ($action === 'upload_photo') {
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
            $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
            $maxSize = 2 * 1024 * 1024; // 2MB

            if (!in_array($_FILES['photo']['type'], $allowed)) {
                $error_msg = 'Only JPG, PNG, GIF, WEBP images allowed.';
            } elseif ($_FILES['photo']['size'] > $maxSize) {
                $error_msg = 'Image must be under 2MB.';
            } else {
                $ext      = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                $filename = 'avatar_' . $user_id . '_' . time() . '.' . $ext;
                $uploadDir = '../assets/uploads/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . $filename)) {
                    $upd = $conn->prepare("UPDATE users SET profile_photo=? WHERE id=?");
                    $upd->bind_param("si",$filename,$user_id);
                    $upd->execute(); $upd->close();
                    $success_msg = 'Profile photo updated.';
                    $stmt2 = $conn->prepare("SELECT * FROM users WHERE id=?");
                    $stmt2->bind_param("i",$user_id); $stmt2->execute();
                    $user = $stmt2->get_result()->fetch_assoc(); $stmt2->close();
                } else { $error_msg = 'Upload failed. Check folder permissions.'; }
            }
        } else { $error_msg = 'No file selected.'; }
        $active_tab = 'personal';
    }
}

$initials = strtoupper(substr($user['first_name'],0,1).substr($user['last_name'],0,1));

require_once '../includes/user_layout.php';
?>

<style>
/* Tabs */
.profile-tabs { display:flex; gap:.5rem; border-bottom:2px solid var(--g200); margin-bottom:1.75rem; flex-wrap:wrap; }
.ptab {
    padding:.6rem 1.2rem; border:none; background:none;
    font-size:.87rem; font-weight:600; color:var(--g400);
    cursor:pointer; border-bottom:2px solid transparent;
    margin-bottom:-2px; transition:all .18s; border-radius:8px 8px 0 0;
    display:flex; align-items:center; gap:.4rem;
}
.ptab:hover  { color:var(--primary); background:var(--g50); }
.ptab.active { color:var(--accent); border-bottom-color:var(--accent); }

/* Avatar */
.avatar-wrap { position:relative; display:inline-block; }
.avatar-img  {
    width:96px; height:96px; border-radius:50%;
    object-fit:cover; border:3px solid #fff;
    box-shadow:0 4px 16px rgba(31,27,68,.15);
}
.avatar-fallback {
    width:96px; height:96px; border-radius:50%;
    background:linear-gradient(135deg,var(--accent),#7C3AED);
    display:flex; align-items:center; justify-content:center;
    font-size:2rem; font-weight:700; color:#fff;
    border:3px solid #fff; box-shadow:0 4px 16px rgba(31,27,68,.15);
}
.avatar-edit {
    position:absolute; bottom:2px; right:2px;
    width:30px; height:30px; border-radius:50%;
    background:var(--accent); color:#fff;
    display:flex; align-items:center; justify-content:center;
    font-size:.75rem; cursor:pointer; border:2px solid #fff;
    transition:background .18s;
}
.avatar-edit:hover { background:var(--primary); }

/* Profile header card */
.profile-hero {
    background:linear-gradient(135deg,var(--primary),var(--primary-d));
    border-radius:var(--radius); padding:1.75rem;
    color:#fff; display:flex; align-items:center; gap:1.5rem;
    margin-bottom:1.75rem; position:relative; overflow:hidden;
    flex-wrap:wrap;
}
.profile-hero::after {
    content:''; position:absolute;
    top:-60px; right:-60px; width:200px; height:200px;
    background:rgba(255,255,255,.05); border-radius:50%; pointer-events:none;
}
.ph-name  { font-family:'Playfair Display',serif; font-size:1.4rem; font-weight:700; }
.ph-acct  { font-size:.82rem; color:rgba(255,255,255,.5); margin-top:.2rem; }
.ph-stats { display:flex; gap:1.5rem; margin-top:.75rem; flex-wrap:wrap; }
.ph-stat  { text-align:center; }
.ph-stat-val { font-weight:700; font-size:1.1rem; }
.ph-stat-lbl { font-size:.7rem; color:rgba(255,255,255,.45); text-transform:uppercase; letter-spacing:.08em; }

/* Section label inside form */
.fsec { font-size:.72rem; font-weight:700; letter-spacing:.1em; text-transform:uppercase; color:var(--accent); border-bottom:2px solid var(--g100); padding-bottom:.4rem; margin-bottom:1rem; }

/* PIN input */
.pin-row { display:flex; gap:.5rem; }
.pin-cell {
    width:52px; height:56px; border:1.5px solid var(--g200); border-radius:10px;
    text-align:center; font-size:1.3rem; font-weight:700; transition:all .18s;
}
.pin-cell:focus { border-color:var(--accent); box-shadow:0 0 0 3px rgba(79,70,229,.12); outline:none; }

/* Info rows (read-only display) */
.info-row { display:flex; justify-content:space-between; align-items:center; padding:.7rem 0; border-bottom:1px solid var(--g100); font-size:.88rem; }
.info-row:last-child { border-bottom:none; }
.ir-label { color:var(--g400); font-weight:500; }
.ir-value { font-weight:600; color:var(--primary); }
</style>

<!-- Profile Hero -->
<div class="profile-hero">
    <div class="avatar-wrap" style="position:relative;">
        <?php if (!empty($user['profile_photo']) && file_exists("../assets/uploads/".$user['profile_photo'])): ?>
        <img src="../assets/uploads/<?= htmlspecialchars($user['profile_photo']) ?>" class="avatar-img" alt="Photo">
        <?php else: ?>
        <div class="avatar-fallback"><?= $initials ?></div>
        <?php endif; ?>
        <label for="quickPhotoInput" class="avatar-edit" title="Change photo"><i class="bi bi-camera-fill"></i></label>
    </div>
    <div style="flex:1;position:relative;z-index:1;">
        <div class="ph-name"><?= htmlspecialchars($user['first_name'].' '.$user['last_name']) ?></div>
        <div class="ph-acct"><i class="bi bi-bank2 me-1"></i><?= htmlspecialchars($user['account_number']) ?> &bull; <?= htmlspecialchars($user['account_type']) ?> Account</div>
        <div class="ph-stats">
            <div class="ph-stat">
                <div class="ph-stat-val"><?= formatCurrency($user['balance']) ?></div>
                <div class="ph-stat-lbl">Balance</div>
            </div>
            <div class="ph-stat">
                <div class="ph-stat-val">
                    <?php $tc=$conn->prepare("SELECT COUNT(*) c FROM transactions WHERE user_id=?"); $tc->bind_param("i",$user_id); $tc->execute(); echo $tc->get_result()->fetch_assoc()['c']; $tc->close(); ?>
                </div>
                <div class="ph-stat-lbl">Transactions</div>
            </div>
            <div class="ph-stat">
                <div class="ph-stat-val"><?= date('M Y', strtotime($user['created_at'])) ?></div>
                <div class="ph-stat-lbl">Member Since</div>
            </div>
            <div class="ph-stat">
                <div class="ph-stat-val">
                    <span style="color:<?= $user['status']==='Active'?'#6EE7B7':'#FCA5A5' ?>;"><?= htmlspecialchars($user['status']) ?></span>
                </div>
                <div class="ph-stat-lbl">Status</div>
            </div>
        </div>
    </div>
</div>

<!-- Quick photo upload form (hidden) -->
<form method="POST" enctype="multipart/form-data" id="quickPhotoForm" style="display:none;">
    <input type="hidden" name="action" value="upload_photo">
    <input type="file" name="photo" id="quickPhotoInput" accept="image/*" onchange="document.getElementById('quickPhotoForm').submit();">
</form>

<!-- Alerts -->
<?php if ($success_msg): ?>
<div class="alert border-0 rounded-3 mb-4 d-flex align-items-center gap-2" style="background:var(--green-lt);color:var(--green);font-size:.88rem;">
    <i class="bi bi-check-circle-fill fs-5"></i><?= htmlspecialchars($success_msg) ?>
</div>
<?php endif; ?>
<?php if ($error_msg): ?>
<div class="alert alert-danger border-0 rounded-3 mb-4 d-flex align-items-center gap-2" style="font-size:.88rem;">
    <i class="bi bi-x-circle-fill fs-5"></i><?= htmlspecialchars($error_msg) ?>
</div>
<?php endif; ?>

<!-- Tabs -->
<div class="profile-tabs">
    <?php
    $tabs = [
        ['personal', 'bi-person-fill',       'Personal Info'],
        ['address',  'bi-geo-alt-fill',       'Address'],
        ['security', 'bi-shield-lock-fill',   'Security'],
        ['account',  'bi-bank2',              'Account Info'],
    ];
    foreach ($tabs as $t): ?>
    <button class="ptab <?= $active_tab===$t[0]?'active':'' ?>" onclick="showTab('<?= $t[0] ?>')">
        <i class="bi <?= $t[1] ?>"></i><?= $t[2] ?>
    </button>
    <?php endforeach; ?>
</div>

<!-- ── TAB: Personal Info ── -->
<div id="tab-personal" class="tab-pane" style="display:<?= $active_tab==='personal'?'block':'none' ?>;">
    <div class="card-box">
        <div class="card-hdr"><span class="ch-title">Personal Information</span></div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_personal">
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
                        <label class="form-label">Phone Number <span class="text-danger">*</span></label>
                        <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone']) ?>" required>
                    </div>
                    <div class="col-md-6">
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
                    <div class="col-md-4">
                        <label class="form-label">Occupation</label>
                        <input type="text" name="occupation" class="form-control" value="<?= htmlspecialchars($user['occupation']??'') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Income Range</label>
                        <select name="income_range" class="form-select">
                            <option value="">Prefer not to say</option>
                            <?php foreach(['Below $20,000','$20,000 – $50,000','$50,000 – $100,000','$100,000 – $250,000','Above $250,000'] as $ir): ?>
                            <option value="<?= $ir ?>" <?= $user['income_range']===$ir?'selected':'' ?>><?= $ir ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Email Address</label>
                        <input type="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" disabled style="background:var(--g50);color:var(--g400);">
                        <div class="form-text">Email cannot be changed. Contact support.</div>
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn-primary-custom"><i class="bi bi-check-lg"></i> Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ── TAB: Address ── -->
<div id="tab-address" class="tab-pane" style="display:<?= $active_tab==='address'?'block':'none' ?>;">
    <div class="card-box">
        <div class="card-hdr"><span class="ch-title">Address Information</span></div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="update_address">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Street Address <span class="text-danger">*</span></label>
                        <textarea name="address" class="form-control" rows="2" required><?= htmlspecialchars($user['address']??'') ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">City <span class="text-danger">*</span></label>
                        <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($user['city']??'') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">State / Province</label>
                        <input type="text" name="state" class="form-control" value="<?= htmlspecialchars($user['state']??'') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">ZIP / Postal Code</label>
                        <input type="text" name="zip_code" class="form-control" value="<?= htmlspecialchars($user['zip_code']??'') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Country</label>
                        <select name="country" class="form-select">
                            <?php foreach(['United States','United Kingdom','Canada','Australia','Nigeria','Ghana','South Africa','Germany','France','India','UAE','Singapore','Other'] as $c): ?>
                            <option value="<?= $c ?>" <?= $user['country']===$c?'selected':'' ?>><?= $c ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn-primary-custom"><i class="bi bi-check-lg"></i> Save Address</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ── TAB: Security ── -->
<div id="tab-security" class="tab-pane" style="display:<?= $active_tab==='security'?'block':'none' ?>;">
    <div class="row g-4">
        <!-- Change Password -->
        <div class="col-lg-6">
            <div class="card-box">
                <div class="card-hdr"><span class="ch-title"><i class="bi bi-lock-fill me-2"></i>Change Password</span></div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="change_password">
                        <div class="mb-3">
                            <label class="form-label">Current Password <span class="text-danger">*</span></label>
                            <div class="d-flex position-relative">
                                <input type="password" name="current_password" id="cp" class="form-control" required>
                                <button type="button" onclick="togglePwd('cp','eye_cp')" class="btn position-absolute end-0 top-0 h-100 px-3 border-0 bg-transparent" style="color:var(--g400);">
                                    <i class="bi bi-eye" id="eye_cp"></i>
                                </button>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">New Password <span class="text-danger">*</span></label>
                            <div class="d-flex position-relative">
                                <input type="password" name="new_password" id="np" class="form-control" required minlength="8" oninput="checkStrength(this.value)">
                                <button type="button" onclick="togglePwd('np','eye_np')" class="btn position-absolute end-0 top-0 h-100 px-3 border-0 bg-transparent" style="color:var(--g400);">
                                    <i class="bi bi-eye" id="eye_np"></i>
                                </button>
                            </div>
                            <div id="strengthBar" class="mt-1" style="height:4px;border-radius:2px;background:var(--g200);overflow:hidden;">
                                <div id="strengthFill" style="height:100%;width:0;border-radius:2px;transition:all .3s;"></div>
                            </div>
                            <div id="strengthText" class="form-text"></div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                            <input type="password" name="confirm_password" class="form-control" required minlength="8">
                        </div>
                        <button type="submit" class="btn-primary-custom w-100" style="justify-content:center;">
                            <i class="bi bi-shield-lock-fill"></i> Update Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <!-- Change PIN -->
        <div class="col-lg-6">
            <div class="card-box">
                <div class="card-hdr"><span class="ch-title"><i class="bi bi-key-fill me-2"></i>Change Transaction PIN</span></div>
                <div class="card-body">
                    <p style="font-size:.85rem;color:var(--g600);margin-bottom:1.2rem;">
                        Your 4-digit PIN is required to authorize all transfers and payments.
                    </p>
                    <form method="POST">
                        <input type="hidden" name="action" value="change_pin">
                        <div class="mb-3">
                            <label class="form-label">Current PIN</label>
                            <div class="pin-row">
                                <input class="pin-cell" type="password" maxlength="1" inputmode="numeric" id="cp0">
                                <input class="pin-cell" type="password" maxlength="1" inputmode="numeric" id="cp1">
                                <input class="pin-cell" type="password" maxlength="1" inputmode="numeric" id="cp2">
                                <input class="pin-cell" type="password" maxlength="1" inputmode="numeric" id="cp3">
                            </div>
                            <input type="hidden" name="current_pin" id="currentPinHidden">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">New PIN</label>
                            <div class="pin-row">
                                <input class="pin-cell" type="password" maxlength="1" inputmode="numeric" id="np0">
                                <input class="pin-cell" type="password" maxlength="1" inputmode="numeric" id="np1">
                                <input class="pin-cell" type="password" maxlength="1" inputmode="numeric" id="np2">
                                <input class="pin-cell" type="password" maxlength="1" inputmode="numeric" id="np3">
                            </div>
                            <input type="hidden" name="new_pin" id="newPinHidden">
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Confirm New PIN</label>
                            <div class="pin-row">
                                <input class="pin-cell" type="password" maxlength="1" inputmode="numeric" id="cnp0">
                                <input class="pin-cell" type="password" maxlength="1" inputmode="numeric" id="cnp1">
                                <input class="pin-cell" type="password" maxlength="1" inputmode="numeric" id="cnp2">
                                <input class="pin-cell" type="password" maxlength="1" inputmode="numeric" id="cnp3">
                            </div>
                            <input type="hidden" name="confirm_pin" id="confirmPinHidden">
                        </div>
                        <button type="submit" class="btn-primary-custom w-100" style="justify-content:center;" onclick="compilePins()">
                            <i class="bi bi-key-fill"></i> Update PIN
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ── TAB: Account Info ── -->
<div id="tab-account" class="tab-pane" style="display:<?= $active_tab==='account'?'block':'none' ?>;">
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card-box">
                <div class="card-hdr"><span class="ch-title">Account Details</span></div>
                <div style="padding:0 1.4rem;">
                    <?php
                    $rows = [
                        ['Account Number',  $user['account_number']],
                        ['Account Type',    $user['account_type']],
                        ['Account Status',  $user['status']],
                        ['Current Balance', formatCurrency($user['balance'])],
                        ['Email Address',   $user['email']],
                        ['Phone Number',    $user['phone']],
                        ['Member Since',    date('F j, Y', strtotime($user['created_at']))],
                        ['Last Updated',    date('F j, Y', strtotime($user['updated_at']??$user['created_at']))],
                    ];
                    foreach ($rows as $r): ?>
                    <div class="info-row">
                        <span class="ir-label"><?= $r[0] ?></span>
                        <span class="ir-value"><?= htmlspecialchars($r[1]) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div style="padding:1rem 1.4rem;border-top:1px solid var(--g100);">
                    <div class="d-flex gap-2 flex-wrap">
                        <button onclick="copyToClipboard('<?= $user['account_number'] ?>')" class="btn btn-sm fw-semibold" style="border:1.5px solid var(--g200);border-radius:8px;font-size:.8rem;color:var(--primary);">
                            <i class="bi bi-copy me-1"></i>Copy Account No.
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card-box">
                <div class="card-hdr"><span class="ch-title">ID & Verification</span></div>
                <div style="padding:0 1.4rem;">
                    <?php
                    $idRows = [
                        ['ID Type',    $user['id_type']],
                        ['ID Number',  $user['id_number']],
                        ['Nationality',$user['nationality']??'—'],
                        ['Date of Birth', !empty($user['date_of_birth']) ? date('F j, Y',strtotime($user['date_of_birth'])) : '—'],
                        ['Gender',     $user['gender']],
                        ['Occupation', $user['occupation']??'—'],
                    ];
                    foreach ($idRows as $r): ?>
                    <div class="info-row">
                        <span class="ir-label"><?= $r[0] ?></span>
                        <span class="ir-value"><?= htmlspecialchars($r[1]) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <!-- Verified badge -->
            <div class="mt-3 p-3 d-flex align-items-center gap-3" style="background:var(--green-lt);border:1.5px solid #A7F3D0;border-radius:var(--radius);">
                <i class="bi bi-patch-check-fill text-success" style="font-size:1.8rem;"></i>
                <div>
                    <div style="font-weight:700;color:var(--green);">Identity Verified</div>
                    <div style="font-size:.78rem;color:#065F46;">Your account has been verified by Standard Chartered Bank</div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$extra_js = <<<JS
<script>
/* Tab switching */
function showTab(id) {
    document.querySelectorAll('.tab-pane').forEach(p => p.style.display = 'none');
    document.querySelectorAll('.ptab').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + id).style.display = 'block';
    document.querySelectorAll('.ptab').forEach(b => {
        if (b.getAttribute('onclick').includes("'" + id + "'")) b.classList.add('active');
    });
}

/* Password show/hide */
function togglePwd(fieldId, eyeId) {
    const f = document.getElementById(fieldId);
    const e = document.getElementById(eyeId);
    if (f.type === 'password') { f.type = 'text'; e.className = 'bi bi-eye-slash'; }
    else { f.type = 'password'; e.className = 'bi bi-eye'; }
}

/* Password strength */
function checkStrength(val) {
    const fill = document.getElementById('strengthFill');
    const text = document.getElementById('strengthText');
    let score = 0;
    if (val.length >= 8)  score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;
    const levels = [
        {w:'25%',  bg:'var(--red)',   t:'Weak'},
        {w:'50%',  bg:'var(--amber)', t:'Fair'},
        {w:'75%',  bg:'var(--blue)',  t:'Good'},
        {w:'100%', bg:'var(--green)', t:'Strong'},
    ];
    const l = levels[score - 1] || {w:'0%', bg:'transparent', t:''};
    fill.style.width = l.w; fill.style.background = l.bg;
    text.textContent = l.t ? 'Strength: ' + l.t : '';
    text.style.color = l.bg;
}

/* PIN cells auto-advance */
function setupPinRow(ids, hiddenId) {
    const cells = ids.map(id => document.getElementById(id));
    cells.forEach((c, i) => {
        c.addEventListener('input', () => {
            c.value = c.value.replace(/\D/, '');
            if (c.value && i < cells.length - 1) cells[i + 1].focus();
        });
        c.addEventListener('keydown', e => {
            if (e.key === 'Backspace' && !c.value && i > 0) cells[i - 1].focus();
        });
    });
}
setupPinRow(['cp0','cp1','cp2','cp3'], 'currentPinHidden');
setupPinRow(['np0','np1','np2','np3'], 'newPinHidden');
setupPinRow(['cnp0','cnp1','cnp2','cnp3'], 'confirmPinHidden');

function compilePins() {
    document.getElementById('currentPinHidden').value = ['cp0','cp1','cp2','cp3'].map(id=>document.getElementById(id).value).join('');
    document.getElementById('newPinHidden').value     = ['np0','np1','np2','np3'].map(id=>document.getElementById(id).value).join('');
    document.getElementById('confirmPinHidden').value = ['cnp0','cnp1','cnp2','cnp3'].map(id=>document.getElementById(id).value).join('');
}

/* Copy to clipboard */
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        const t = document.createElement('div');
        t.textContent = 'Copied!';
        Object.assign(t.style, {position:'fixed',bottom:'24px',right:'24px',background:'#111',color:'#fff',
            padding:'.6rem 1.2rem',borderRadius:'8px',fontSize:'.85rem',fontWeight:'700',zIndex:'9999',opacity:'1',transition:'opacity .4s'});
        document.body.appendChild(t);
        setTimeout(() => { t.style.opacity = '0'; setTimeout(() => t.remove(), 400); }, 2000);
    });
}
</script>
JS;
require_once '../includes/user_layout_end.php';
?>
