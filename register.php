<?php
$page_title = 'Open Account';
require_once 'includes/db.php';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate inputs
    $first_name   = sanitize($conn, $_POST['first_name'] ?? '');
    $last_name    = sanitize($conn, $_POST['last_name'] ?? '');
    $middle_name  = sanitize($conn, $_POST['middle_name'] ?? '');
    $email        = sanitize($conn, $_POST['email'] ?? '');
    $phone        = sanitize($conn, $_POST['phone'] ?? '');
    $dob          = sanitize($conn, $_POST['date_of_birth'] ?? '');
    $gender       = sanitize($conn, $_POST['gender'] ?? '');
    $nationality  = sanitize($conn, $_POST['nationality'] ?? '');
    $address      = sanitize($conn, $_POST['address'] ?? '');
    $city         = sanitize($conn, $_POST['city'] ?? '');
    $state        = sanitize($conn, $_POST['state'] ?? '');
    $zip_code     = sanitize($conn, $_POST['zip_code'] ?? '');
    $country      = sanitize($conn, $_POST['country'] ?? '');
    $id_type      = sanitize($conn, $_POST['id_type'] ?? '');
    $id_number    = sanitize($conn, $_POST['id_number'] ?? '');
    $occupation   = sanitize($conn, $_POST['occupation'] ?? '');
    $income_range = sanitize($conn, $_POST['income_range'] ?? '');
    $account_type = sanitize($conn, $_POST['account_type'] ?? 'Savings');
    $password     = $_POST['password'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';
    $pin          = $_POST['transaction_pin'] ?? '';
    $confirm_pin  = $_POST['confirm_pin'] ?? '';

    // Validations
    if (empty($first_name)) $errors[] = 'First name is required.';
    if (empty($last_name))  $errors[] = 'Last name is required.';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (empty($phone))  $errors[] = 'Phone number is required.';
    if (empty($dob))    $errors[] = 'Date of birth is required.';
    if (empty($gender)) $errors[] = 'Gender is required.';
    if (empty($address)) $errors[] = 'Address is required.';
    if (empty($id_type)) $errors[] = 'ID type is required.';
    if (empty($id_number)) $errors[] = 'ID number is required.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirm_pass) $errors[] = 'Passwords do not match.';
    if (!preg_match('/^\d{4}$/', $pin)) $errors[] = 'Transaction PIN must be exactly 4 digits.';
    if ($pin !== $confirm_pin) $errors[] = 'PINs do not match.';

    // Check email uniqueness
    if (empty($errors)) {
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'An account with this email already exists.';
        }
        $check->close();
    }

    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        $account_number  = generateAccountNumber();

        // Ensure unique account number
        while (true) {
            $chk = $conn->prepare("SELECT id FROM users WHERE account_number = ?");
            $chk->bind_param("s", $account_number);
            $chk->execute();
            if ($chk->get_result()->num_rows === 0) { $chk->close(); break; }
            $chk->close();
            $account_number = generateAccountNumber();
        }

        $stmt = $conn->prepare("INSERT INTO users 
            (account_number, first_name, last_name, middle_name, email, phone, date_of_birth,
             gender, nationality, address, city, state, zip_code, country, id_type, id_number,
             occupation, income_range, account_type, password, transaction_pin) 
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param(
            "sssssssssssssssssssss",
            $account_number, $first_name, $last_name, $middle_name, $email, $phone, $dob,
            $gender, $nationality, $address, $city, $state, $zip_code, $country,
            $id_type, $id_number, $occupation, $income_range, $account_type,
            $hashed_password, $pin
        );

        if ($stmt->execute()) {
            $success = true;
            $_SESSION['reg_account'] = $account_number;
            $_SESSION['reg_name'] = $first_name . ' ' . $last_name;
        } else {
            $errors[] = 'Registration failed. Please try again.';
        }
        $stmt->close();
    }
}
require_once 'includes/header.php';
?>

<style>
    body { background: #f0f2ff; }
    .reg-card {
        background: #fff;
        border-radius: 20px;
        box-shadow: 0 20px 60px rgba(31,27,68,0.1);
        overflow: hidden;
    }
    .reg-sidebar {
        background: linear-gradient(160deg, var(--primary), #3730a3);
        padding: 3rem 2rem;
        color: #fff;
        min-height: 100%;
    }
    .form-section-title {
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        color: var(--accent);
        border-bottom: 2px solid var(--light-bg);
        padding-bottom: 0.5rem;
        margin-bottom: 1.5rem;
        margin-top: 2rem;
    }
    .form-label { font-weight: 600; font-size: 0.875rem; color: #374151; margin-bottom: 0.35rem; }
    .form-control, .form-select {
        border: 1.5px solid #e5e7eb;
        border-radius: 8px;
        padding: 0.65rem 0.9rem;
        font-size: 0.9rem;
        transition: border-color 0.2s, box-shadow 0.2s;
    }
    .form-control:focus, .form-select:focus {
        border-color: var(--accent);
        box-shadow: 0 0 0 3px rgba(79,70,229,0.15);
    }
    .step-badge {
        width: 32px; height: 32px;
        background: rgba(255,255,255,0.15);
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 0.8rem; font-weight: 700; flex-shrink: 0;
    }
    .step-badge.done { background: var(--gold); color: var(--primary); }
</style>

<div class="container py-5">
    <?php if ($success): ?>
    <div class="row justify-content-center">
        <div class="col-md-7 text-center">
            <div class="reg-card p-5">
                <div style="width:80px;height:80px;background:#dcfce7;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 1.5rem;">
                    <i class="bi bi-check-circle-fill text-success" style="font-size:2.5rem;"></i>
                </div>
                <h2 style="font-family:'Playfair Display',serif; color:var(--primary);">Account Created!</h2>
                <p class="text-muted mb-3">Welcome, <strong><?= htmlspecialchars($_SESSION['reg_name']) ?></strong>. Your account has been successfully created.</p>
                <div style="background:#f0f4ff; border-radius:12px; padding:1.5rem; margin-bottom:2rem;">
                    <div class="text-muted mb-1" style="font-size:0.85rem;">Your Account Number</div>
                    <div style="font-family:'Playfair Display',serif; font-size:2rem; font-weight:700; color:var(--primary); letter-spacing:0.1em;">
                        <?= htmlspecialchars($_SESSION['reg_account']) ?>
                    </div>
                    <div class="text-muted mt-1" style="font-size:0.8rem;"><i class="bi bi-info-circle me-1"></i>Please save this number — use it to log in</div>
                </div>
                <a href="/login.php" class="btn btn-primary btn-lg px-5 fw-bold" style="background:var(--primary); border-color:var(--primary);">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Proceed to Login
                </a>
            </div>
        </div>
    </div>
    <?php else: ?>

    <div class="row justify-content-center">
        <div class="col-xl-10">
            <h2 class="text-center mb-1" style="font-family:'Playfair Display',serif;">Open a New Account</h2>
            <p class="text-center text-muted mb-4">Complete the form below to create your Standard Chartered Bank account</p>

            <?php if (!empty($errors)): ?>
            <div class="alert alert-danger border-0 rounded-3 mb-4">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <strong>Please fix the following:</strong>
                <ul class="mb-0 mt-2 ps-3">
                    <?php foreach ($errors as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <div class="reg-card">
                <div class="row g-0">
                    <!-- Sidebar -->
                    <div class="col-lg-3 reg-sidebar">
                        <div style="font-family:'Playfair Display',serif; font-size:1.3rem; font-weight:700; margin-bottom:2rem;">
                            <span style="color:var(--gold);">H</span>untingtone Bank
                        </div>
                        <div style="color:rgba(255,255,255,0.65); font-size:0.85rem; margin-bottom:2rem;">
                            Fill out all sections of this form to open your account. It only takes a few minutes.
                        </div>
                        <?php
                        $steps = [
                            ['Personal Information', 'bi-person-fill'],
                            ['Contact & Address', 'bi-geo-alt-fill'],
                            ['Identity Verification', 'bi-card-checklist'],
                            ['Account Preferences', 'bi-bank'],
                            ['Security Setup', 'bi-shield-lock-fill'],
                        ];
                        foreach ($steps as $i => $s): ?>
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="step-badge">
                                <i class="bi <?= $s[1] ?>"></i>
                            </div>
                            <div style="color:rgba(255,255,255,0.85); font-size:0.88rem;"><?= $s[0] ?></div>
                        </div>
                        <?php endforeach; ?>

                        <div class="mt-4 pt-3" style="border-top:1px solid rgba(255,255,255,0.15); color:rgba(255,255,255,0.5); font-size:0.78rem;">
                            <i class="bi bi-shield-check me-1"></i> 256-bit SSL Encrypted<br>
                            <i class="bi bi-lock me-1 mt-2 d-inline-block"></i> Your data is secure with us
                        </div>
                    </div>

                    <!-- Form -->
                    <div class="col-lg-9 p-4 p-lg-5">
                        <form method="POST" action="">

                            <!-- Personal Info -->
                            <div class="form-section-title"><i class="bi bi-person-fill me-2"></i>Personal Information</div>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">First Name <span class="text-danger">*</span></label>
                                    <input type="text" name="first_name" class="form-control" value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>" placeholder="John" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Middle Name</label>
                                    <input type="text" name="middle_name" class="form-control" value="<?= htmlspecialchars($_POST['middle_name'] ?? '') ?>" placeholder="Optional">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Last Name <span class="text-danger">*</span></label>
                                    <input type="text" name="last_name" class="form-control" value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>" placeholder="Doe" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Date of Birth <span class="text-danger">*</span></label>
                                    <input type="date" name="date_of_birth" class="form-control" value="<?= htmlspecialchars($_POST['date_of_birth'] ?? '') ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Gender <span class="text-danger">*</span></label>
                                    <select name="gender" class="form-select" required>
                                        <option value="">Select Gender</option>
                                        <option value="Male" <?= (($_POST['gender'] ?? '') === 'Male') ? 'selected' : '' ?>>Male</option>
                                        <option value="Female" <?= (($_POST['gender'] ?? '') === 'Female') ? 'selected' : '' ?>>Female</option>
                                        <option value="Other" <?= (($_POST['gender'] ?? '') === 'Other') ? 'selected' : '' ?>>Other</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Nationality</label>
                                    <input type="text" name="nationality" class="form-control" value="<?= htmlspecialchars($_POST['nationality'] ?? '') ?>" placeholder="American">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Occupation</label>
                                    <input type="text" name="occupation" class="form-control" value="<?= htmlspecialchars($_POST['occupation'] ?? '') ?>" placeholder="e.g. Engineer">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Annual Income Range</label>
                                    <select name="income_range" class="form-select">
                                        <option value="">Select Range</option>
                                        <option value="Under $25,000">Under $25,000</option>
                                        <option value="$25,000 - $50,000">$25,000 - $50,000</option>
                                        <option value="$50,000 - $100,000">$50,000 - $100,000</option>
                                        <option value="$100,000 - $250,000">$100,000 - $250,000</option>
                                        <option value="Over $250,000">Over $250,000</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Contact & Address -->
                            <div class="form-section-title"><i class="bi bi-geo-alt-fill me-2"></i>Contact & Address</div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Email Address <span class="text-danger">*</span></label>
                                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" placeholder="john@example.com" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Phone Number <span class="text-danger">*</span></label>
                                    <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" placeholder="+1 234 567 8900" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Residential Address <span class="text-danger">*</span></label>
                                    <textarea name="address" class="form-control" rows="2" placeholder="123 Main Street" required><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">City</label>
                                    <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($_POST['city'] ?? '') ?>" placeholder="New York">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">State</label>
                                    <input type="text" name="state" class="form-control" value="<?= htmlspecialchars($_POST['state'] ?? '') ?>" placeholder="NY">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">ZIP Code</label>
                                    <input type="text" name="zip_code" class="form-control" value="<?= htmlspecialchars($_POST['zip_code'] ?? '') ?>" placeholder="10001">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Country</label>
                                    <select name="country" class="form-select">
                                        <option value="United States">United States</option>
                                        <option value="United Kingdom">United Kingdom</option>
                                        <option value="Canada">Canada</option>
                                        <option value="Australia">Australia</option>
                                        <option value="Nigeria">Nigeria</option>
                                        <option value="Ghana">Ghana</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Identity -->
                            <div class="form-section-title"><i class="bi bi-card-checklist me-2"></i>Identity Verification</div>
                            <div class="row g-3">
                                <div class="col-md-5">
                                    <label class="form-label">ID Type <span class="text-danger">*</span></label>
                                    <select name="id_type" class="form-select" required>
                                        <option value="">Select ID Type</option>
                                        <option value="Passport">International Passport</option>
                                        <option value="Driver License">Driver's License</option>
                                        <option value="National ID">National ID Card</option>
                                        <option value="Voter Card">Voter's Card</option>
                                    </select>
                                </div>
                                <div class="col-md-7">
                                    <label class="form-label">ID Number <span class="text-danger">*</span></label>
                                    <input type="text" name="id_number" class="form-control" value="<?= htmlspecialchars($_POST['id_number'] ?? '') ?>" placeholder="Enter your ID number" required>
                                </div>
                            </div>

                            <!-- Account Preferences -->
                            <div class="form-section-title"><i class="bi bi-bank me-2"></i>Account Preferences</div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Account Type <span class="text-danger">*</span></label>
                                    <select name="account_type" class="form-select" required>
                                        <option value="Savings" <?= (($_POST['account_type'] ?? '') === 'Savings') ? 'selected' : '' ?>>Savings Account</option>
                                        <option value="Checking" <?= (($_POST['account_type'] ?? '') === 'Checking') ? 'selected' : '' ?>>Checking Account</option>
                                        <option value="Business" <?= (($_POST['account_type'] ?? '') === 'Business') ? 'selected' : '' ?>>Business Account</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Security -->
                            <div class="form-section-title"><i class="bi bi-shield-lock-fill me-2"></i>Security Setup</div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Password <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="password" name="password" id="password" class="form-control" placeholder="Min. 8 characters" required>
                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePass('password')"><i class="bi bi-eye" id="eye-password"></i></button>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Re-enter password" required>
                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePass('confirm_password')"><i class="bi bi-eye" id="eye-confirm_password"></i></button>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Transaction PIN (4 digits) <span class="text-danger">*</span></label>
                                    <input type="password" name="transaction_pin" class="form-control" maxlength="4" pattern="\d{4}" placeholder="e.g. 1234" required>
                                    <div class="form-text">Used to authorize transactions</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Confirm PIN <span class="text-danger">*</span></label>
                                    <input type="password" name="confirm_pin" class="form-control" maxlength="4" pattern="\d{4}" placeholder="Re-enter PIN" required>
                                </div>
                            </div>

                            <!-- Terms -->
                            <div class="mt-4">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="terms" required>
                                    <label class="form-check-label" for="terms" style="font-size:0.88rem;">
                                        I agree to the <a href="#" class="text-primary">Terms & Conditions</a> and <a href="#" class="text-primary">Privacy Policy</a> of Standard Chartered Bank
                                    </label>
                                </div>
                            </div>

                            <div class="mt-4 d-flex justify-content-between align-items-center">
                                <a href="/login.php" class="text-muted text-decoration-none"><i class="bi bi-arrow-left me-1"></i> Already have an account?</a>
                                <button type="submit" class="btn btn-primary btn-lg px-5 fw-bold" style="background:var(--primary); border-color:var(--primary);">
                                    <i class="bi bi-person-plus-fill me-2"></i>Create Account
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function togglePass(id) {
    const inp = document.getElementById(id);
    const icon = document.getElementById('eye-' + id);
    if (inp.type === 'password') {
        inp.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        inp.type = 'password';
        icon.className = 'bi bi-eye';
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>
