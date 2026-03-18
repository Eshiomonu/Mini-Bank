<?php
require_once '../includes/db.php';

if (isAdminLoggedIn()) {
    header("Location: dashboard.php"); exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($conn, $_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if (empty($username) || empty($password)) {
        $error = 'Please enter username and password.';
    } else {
        $stmt = $conn->prepare("SELECT id, username, password FROM admins WHERE username = ?");
        $stmt->bind_param("s", $username); $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc(); $stmt->close();
        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_id']       = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            header("Location: dashboard.php"); exit();
        } else {
            $error = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login — Standard Chartered Bank</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--primary:#0D1B2A;--accent:#0EA5E9;--gold:#F59E0B;}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'DM Sans',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#0D1B2A 0%,#1B2D40 50%,#0D1B2A 100%);}
.login-wrap{width:100%;max-width:420px;padding:1.5rem;}
.login-card{background:#fff;border-radius:20px;padding:2.5rem;box-shadow:0 40px 80px rgba(0,0,0,.45);}
.brand{text-align:center;margin-bottom:2rem;}
.brand .logo{width:52px;height:52px;background:var(--primary);border-radius:14px;display:flex;align-items:center;justify-content:center;margin:0 auto .75rem;}
.brand .logo i{color:var(--gold);font-size:1.6rem;}
.brand h1{font-family:'Playfair Display',serif;font-size:1.5rem;color:var(--primary);margin-bottom:.2rem;}
.brand p{font-size:.82rem;color:#94A3B8;}
.form-label{font-weight:600;font-size:.84rem;color:#475569;margin-bottom:.3rem;}
.form-control{border:1.5px solid #E2E8F0;border-radius:9px;padding:.7rem 1rem;font-size:.9rem;font-family:'DM Sans',sans-serif;transition:border-color .18s;}
.form-control:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(14,165,233,.12);outline:none;}
.btn-login{background:var(--primary);color:#fff;border:none;border-radius:9px;padding:.8rem;font-weight:700;font-size:.95rem;width:100%;transition:all .22s;cursor:pointer;}
.btn-login:hover{background:#1B2D40;transform:translateY(-2px);box-shadow:0 8px 20px rgba(13,27,42,.3);}
.err{background:#FEE2E2;border:1.5px solid #FECACA;border-radius:9px;padding:.75rem 1rem;font-size:.84rem;color:#DC2626;margin-bottom:1.25rem;}
.shield{text-align:center;margin-top:1.5rem;font-size:.78rem;color:#94A3B8;}
</style>
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <div class="brand">
      <div class="logo"><i class="bi bi-bank2"></i></div>
      <h1>Standard Chartered</h1>
      <p>Admin Control Panel &mdash; Authorised Access Only</p>
    </div>

    <?php if ($error): ?>
    <div class="err"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="mb-3">
        <label class="form-label">Username</label>
        <input type="text" name="username" class="form-control" placeholder="Enter admin username"
          value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus>
      </div>
      <div class="mb-4">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" placeholder="Enter password" required>
      </div>
      <button type="submit" class="btn-login">
        <i class="bi bi-shield-lock-fill me-2"></i>Sign In to Admin Panel
      </button>
    </form>

    <div class="shield">
      <i class="bi bi-shield-check-fill me-1"></i>
      Secure 256-bit encrypted admin session
    </div>
  </div>
</div>
</body>
</html>
