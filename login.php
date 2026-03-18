<?php
$page_title = 'Sign In';
require_once 'includes/db.php';

if (isLoggedIn()) {
    header("Location: /user/dashboard.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $account_number = sanitize($conn, $_POST['account_number'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($account_number) || empty($password)) {
        $error = 'Please enter your account number and password.';
    } else {
        $stmt = $conn->prepare("SELECT id, account_number, first_name, last_name, password, status FROM users WHERE account_number = ?");
        $stmt->bind_param("s", $account_number);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if ($user['status'] === 'Suspended') {
                $error = 'Your account has been suspended. Contact support.';
            } elseif (password_verify($password, $user['password'])) {
                // Store temp session for PIN step
                $_SESSION['pending_user_id'] = $user['id'];
                $_SESSION['pending_name'] = $user['first_name'] . ' ' . $user['last_name'];
                header("Location: /pin-verify.php");
                exit();
            } else {
                $error = 'Invalid account number or password.';
            }
        } else {
            $error = 'Invalid account number or password.';
        }
        $stmt->close();
    }
}

require_once 'includes/header.php';
?>

<style>
    body { background: linear-gradient(135deg, #1F1B44 0%, #3730a3 100%); min-height: 100vh; }
    .login-card {
        background: #fff;
        border-radius: 20px;
        box-shadow: 0 30px 80px rgba(0,0,0,0.3);
        overflow: hidden;
        max-width: 900px;
        margin: 0 auto;
    }
    .login-left {
        background: linear-gradient(160deg, #1F1B44, #3730a3);
        padding: 3rem 2.5rem;
        color: #fff;
        position: relative;
        overflow: hidden;
    }
    .login-left::before {
        content: '';
        position: absolute;
        top: -60px; right: -60px;
        width: 250px; height: 250px;
        background: rgba(255,255,255,0.05);
        border-radius: 50%;
    }
    .login-right { padding: 3rem 2.5rem; }
    .form-control {
        border: 1.5px solid #e5e7eb;
        border-radius: 10px;
        padding: 0.75rem 1rem;
        font-size: 0.95rem;
    }
    .form-control:focus {
        border-color: var(--accent);
        box-shadow: 0 0 0 3px rgba(79,70,229,0.15);
    }
    .btn-login {
        background: var(--primary);
        color: #fff;
        border: none;
        padding: 0.9rem;
        border-radius: 10px;
        font-weight: 700;
        font-size: 1rem;
        width: 100%;
        transition: all 0.3s;
    }
    .btn-login:hover {
        background: var(--accent);
        transform: translateY(-2px);
    }
    .feature-list li {
        color: rgba(255,255,255,0.8);
        font-size: 0.9rem;
        margin-bottom: 1rem;
        display: flex; align-items: center; gap: 0.75rem;
    }
    .feature-list li i { color: var(--gold); font-size: 1.1rem; flex-shrink: 0; }
</style>

<div class="container py-5">
    <div class="login-card">
        <div class="row g-0">
            <!-- Left -->
            <div class="col-lg-5 login-left d-flex flex-column justify-content-between">
                <div>
                    <div style="font-family:'Playfair Display',serif; font-size:1.6rem; font-weight:700; margin-bottom:2rem;">
                        <em>Standard</em> Chartered Bank
                    </div>
                    <h2 style="font-size:1.8rem; margin-bottom:1rem;">Secure Online Banking</h2>
                    <p style="color:rgba(255,255,255,0.65); line-height:1.8; font-size:0.9rem;">
                        Access your account 24/7 from anywhere in the world. Manage transfers, view statements, and more.
                    </p>
                    <ul class="list-unstyled feature-list mt-4">
                        <li><i class="bi bi-shield-check-fill"></i> Bank-grade 256-bit SSL encryption</li>
                        <li><i class="bi bi-phone-fill"></i> Two-factor PIN authentication</li>
                        <li><i class="bi bi-clock-fill"></i> 24/7 account access & support</li>
                        <li><i class="bi bi-bell-fill"></i> Real-time transaction alerts</li>
                    </ul>
                </div>
                <div style="border-top:1px solid rgba(255,255,255,0.15); padding-top:1.5rem; color:rgba(255,255,255,0.5); font-size:0.8rem;">
                    <i class="bi bi-info-circle me-1"></i> Need help? <a href="mailto:support@standardcharteredbnks.com" style="color:var(--gold);">Contact Support</a>
                </div>
            </div>

            <!-- Right -->
            <div class="col-lg-7 login-right">
                <div class="d-flex align-items-center gap-2 mb-4">
                    <i class="bi bi-lock-fill fs-4" style="color:var(--primary);"></i>
                    <div>
                        <h4 class="mb-0" style="font-family:'Playfair Display',serif;">Welcome Back</h4>
                        <div class="text-muted" style="font-size:0.85rem;">Sign in to your account</div>
                    </div>
                </div>

                <?php if ($error): ?>
                <div class="alert alert-danger border-0 rounded-3" style="font-size:0.9rem;">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?>
                </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-4">
                        <label class="form-label fw-semibold" style="font-size:0.875rem;">Account Number</label>
                        <div class="input-group">
                            <span class="input-group-text" style="border:1.5px solid #e5e7eb; border-right:none; background:#f9fafb;">
                                <i class="bi bi-bank text-muted"></i>
                            </span>
                            <input type="text" name="account_number" class="form-control" style="border-left:none;"
                                value="<?= htmlspecialchars($_POST['account_number'] ?? '') ?>"
                                placeholder="Enter your 10-digit account number" required>
                        </div>
                    </div>

                    <div class="mb-4">
                        <div class="d-flex justify-content-between mb-1">
                            <label class="form-label fw-semibold" style="font-size:0.875rem;">Password</label>
                            <a href="#" class="text-primary text-decoration-none" style="font-size:0.8rem;">Forgot password?</a>
                        </div>
                        <div class="input-group">
                            <span class="input-group-text" style="border:1.5px solid #e5e7eb; border-right:none; background:#f9fafb;">
                                <i class="bi bi-key-fill text-muted"></i>
                            </span>
                            <input type="password" name="password" id="loginPass" class="form-control" style="border-left:none;"
                                placeholder="Enter your password" required>
                            <button class="btn btn-outline-secondary" type="button" onclick="toggleLoginPass()" style="border-color:#e5e7eb;">
                                <i class="bi bi-eye" id="loginEye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="mb-4">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="remember">
                            <label class="form-check-label" for="remember" style="font-size:0.88rem;">Keep me signed in</label>
                        </div>
                    </div>

                    <button type="submit" class="btn-login">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                    </button>
                </form>

                <hr class="my-4">
                <div class="text-center text-muted" style="font-size:0.9rem;">
                    Don't have an account?
                    <a href="/register.php" class="text-primary fw-semibold text-decoration-none"> Open Account</a>
                </div>

                <div class="mt-4 p-3 rounded-3" style="background:#f8f9fa; font-size:0.8rem; color:#6b7280;">
                    <i class="bi bi-shield-fill-check text-success me-1"></i>
                    Your connection is secure. Standard Chartered Bank uses industry-standard encryption to protect your information.
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleLoginPass() {
    const inp = document.getElementById('loginPass');
    const eye = document.getElementById('loginEye');
    if (inp.type === 'password') { inp.type = 'text'; eye.className = 'bi bi-eye-slash'; }
    else { inp.type = 'password'; eye.className = 'bi bi-eye'; }
}
</script>

<?php require_once 'includes/footer.php'; ?>
