<?php
$page_title = 'Enter PIN';
require_once 'includes/db.php';

// Must have pending login session
if (!isset($_SESSION['pending_user_id'])) {
    header("Location: /login.php");
    exit();
}

$error = '';
$user_id = $_SESSION['pending_user_id'];
$user_name = $_SESSION['pending_name'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pin = $_POST['pin'] ?? '';

    if (empty($pin)) {
        $error = 'Please enter your PIN.';
    } else {
        $stmt = $conn->prepare("SELECT id, transaction_pin FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && $user['transaction_pin'] === $pin) {
            // Full login
            $_SESSION['user_id'] = $user_id;
            $_SESSION['user_name'] = $user_name;
            unset($_SESSION['pending_user_id'], $_SESSION['pending_name']);
            header("Location: /user/dashboard.php");
            exit();
        } else {
            $error = 'Incorrect PIN. Please try again.';
        }
    }
}

require_once 'includes/header.php';
?>

<style>
    body { background: linear-gradient(135deg, #1F1B44 0%, #3730a3 100%); min-height: 100vh; }
    .pin-card {
        background: #fff;
        border-radius: 24px;
        box-shadow: 0 30px 80px rgba(0,0,0,0.3);
        padding: 3rem 2.5rem;
        max-width: 460px;
        margin: 0 auto;
        text-align: center;
    }
    .pin-avatar {
        width: 80px; height: 80px;
        background: linear-gradient(135deg, var(--primary), var(--accent));
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        margin: 0 auto 1.5rem;
        font-size: 2rem; color: #fff;
    }
    .pin-dots {
        display: flex; justify-content: center; gap: 1rem; margin: 2rem 0 1rem;
    }
    .pin-dot {
        width: 18px; height: 18px;
        border: 2.5px solid #d1d5db;
        border-radius: 50%;
        transition: all 0.2s;
    }
    .pin-dot.filled {
        background: var(--primary);
        border-color: var(--primary);
        transform: scale(1.1);
    }
    .pin-keypad {
        display: grid; grid-template-columns: repeat(3, 1fr);
        gap: 0.75rem; max-width: 280px; margin: 0 auto;
    }
    .pin-btn {
        aspect-ratio: 1;
        border: 1.5px solid #e5e7eb;
        border-radius: 14px;
        background: #fff;
        font-size: 1.3rem;
        font-weight: 700;
        color: var(--primary);
        cursor: pointer;
        transition: all 0.15s;
        display: flex; align-items: center; justify-content: center;
    }
    .pin-btn:hover { background: var(--light-bg); border-color: var(--accent); transform: scale(1.05); }
    .pin-btn:active { transform: scale(0.95); background: #e0e7ff; }
    .pin-btn.danger { color: #dc2626; }
    .pin-btn.submit {
        background: var(--primary); color: #fff; border-color: var(--primary);
        font-size: 1rem;
    }
    .pin-btn.submit:hover { background: var(--accent); border-color: var(--accent); }
    #pinInput { position: absolute; opacity: 0; pointer-events: none; }
</style>

<div class="container py-5">
    <div class="pin-card">
        <div class="pin-avatar">
            <i class="bi bi-person-fill"></i>
        </div>
        <h4 style="font-family:'Playfair Display',serif; color:var(--primary);">
            Welcome, <?= htmlspecialchars(explode(' ', $user_name)[0]) ?>!
        </h4>
        <p class="text-muted" style="font-size:0.9rem; margin-bottom:0.5rem;">
            Enter your 4-digit transaction PIN to access your account
        </p>

        <?php if ($error): ?>
        <div class="alert alert-danger border-0 rounded-3 mt-3" style="font-size:0.88rem;">
            <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <div class="pin-dots">
            <div class="pin-dot" id="dot-0"></div>
            <div class="pin-dot" id="dot-1"></div>
            <div class="pin-dot" id="dot-2"></div>
            <div class="pin-dot" id="dot-3"></div>
        </div>

        <form method="POST" id="pinForm">
            <input type="hidden" name="pin" id="pinInput">
            <div class="pin-keypad">
                <?php for ($i = 1; $i <= 9; $i++): ?>
                <button type="button" class="pin-btn" onclick="addDigit(<?= $i ?>)"><?= $i ?></button>
                <?php endfor; ?>
                <button type="button" class="pin-btn danger" onclick="clearPin()">
                    <i class="bi bi-x-lg"></i>
                </button>
                <button type="button" class="pin-btn" onclick="addDigit(0)">0</button>
                <button type="button" class="pin-btn danger" onclick="deleteDigit()">
                    <i class="bi bi-backspace-fill"></i>
                </button>
            </div>
        </form>

        <div class="mt-4">
            <a href="/login.php" class="text-muted text-decoration-none" style="font-size:0.85rem;">
                <i class="bi bi-arrow-left me-1"></i> Back to Login
            </a>
        </div>

        <div class="mt-3 p-2 rounded-3" style="background:#f0f4ff; font-size:0.78rem; color:#6b7280;">
            <i class="bi bi-shield-lock-fill text-primary me-1"></i>
            Your PIN is encrypted and never stored in plain text
        </div>
    </div>
</div>

<script>
let pinValue = '';

function updateDots() {
    for (let i = 0; i < 4; i++) {
        const dot = document.getElementById('dot-' + i);
        dot.classList.toggle('filled', i < pinValue.length);
    }
}

function addDigit(digit) {
    if (pinValue.length < 4) {
        pinValue += digit;
        updateDots();
        if (pinValue.length === 4) {
            setTimeout(submitPin, 300);
        }
    }
}

function deleteDigit() {
    pinValue = pinValue.slice(0, -1);
    updateDots();
}

function clearPin() {
    pinValue = '';
    updateDots();
}

function submitPin() {
    document.getElementById('pinInput').value = pinValue;
    document.getElementById('pinForm').submit();
}

// Also support keyboard input
document.addEventListener('keydown', function(e) {
    if (e.key >= '0' && e.key <= '9') addDigit(parseInt(e.key));
    else if (e.key === 'Backspace') deleteDigit();
    else if (e.key === 'Escape') clearPin();
});
</script>

<?php require_once 'includes/footer.php'; ?>
