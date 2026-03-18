<?php
require_once '../includes/db.php';
redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param("i",$user_id); $stmt->execute();
$user = $stmt->get_result()->fetch_assoc(); $stmt->close();

$page_title  = 'Settings';
$active_link = 'settings.php';

$success_msg = '';
$error_msg   = '';
$active_tab  = $_GET['tab'] ?? 'notifications';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    /* ── Close / Deactivate account request ── */
    if ($action === 'deactivate_request') {
        $pin = $_POST['deactivate_pin'] ?? '';
        if ($pin !== $user['transaction_pin']) {
            $error_msg = 'Incorrect PIN. Account deactivation cancelled.';
        } else {
            // Just log the request — admin will handle it
            $ref  = 'CLOSE' . strtoupper(substr(uniqid(),-6));
            $desc = 'Account closure requested by user';
            $type = 'Debit'; $amount = 0; $status = 'Pending';
            $sender = $user['first_name'].' '.$user['last_name'];
            $ins = $conn->prepare("INSERT INTO transactions (user_id,type,amount,description,sender,status,reference) VALUES (?,?,?,?,?,?,?)");
            $ins->bind_param("idssss",$user_id,$type,$amount,$desc,$sender,$status,$ref);
            $ins->execute(); $ins->close();
            $success_msg = 'Your account closure request has been submitted. Our team will contact you within 24 hours.';
        }
        $active_tab = 'danger';
    }

    /* ── Update notification preferences (stored in session as demo) ── */
    if ($action === 'save_notifications') {
        // In a real app you'd save these to a user_settings table
        $_SESSION['notif_email']    = isset($_POST['notif_email']);
        $_SESSION['notif_sms']      = isset($_POST['notif_sms']);
        $_SESSION['notif_transfer'] = isset($_POST['notif_transfer']);
        $_SESSION['notif_login']    = isset($_POST['notif_login']);
        $_SESSION['notif_balance']  = isset($_POST['notif_balance']);
        $success_msg = 'Notification preferences saved.';
        $active_tab  = 'notifications';
    }

    /* ── Update display preferences ── */
    if ($action === 'save_preferences') {
        $_SESSION['pref_currency'] = sanitize($conn, $_POST['currency'] ?? 'USD');
        $_SESSION['pref_language'] = sanitize($conn, $_POST['language'] ?? 'English');
        $success_msg = 'Preferences saved successfully.';
        $active_tab  = 'preferences';
    }
}

require_once '../includes/user_layout.php';
?>

<style>
/* Tabs */
.stabs { display:flex; gap:.5rem; border-bottom:2px solid var(--g200); margin-bottom:1.75rem; flex-wrap:wrap; }
.stab  {
    padding:.6rem 1.2rem; border:none; background:none;
    font-size:.87rem; font-weight:600; color:var(--g400);
    cursor:pointer; border-bottom:2px solid transparent;
    margin-bottom:-2px; transition:all .18s;
    display:flex; align-items:center; gap:.4rem; border-radius:8px 8px 0 0;
}
.stab:hover { color:var(--primary); background:var(--g50); }
.stab.active { color:var(--accent); border-bottom-color:var(--accent); }

/* Toggle Switch */
.toggle-wrap { display:flex; justify-content:space-between; align-items:flex-start; padding:1rem 0; border-bottom:1px solid var(--g100); }
.toggle-wrap:last-child { border-bottom:none; }
.toggle-info { flex:1; padding-right:1rem; }
.toggle-label { font-weight:600; font-size:.88rem; color:var(--primary); margin-bottom:.18rem; }
.toggle-desc  { font-size:.78rem; color:var(--g400); line-height:1.5; }

.toggle-switch { position:relative; width:46px; height:26px; flex-shrink:0; }
.toggle-switch input { opacity:0; width:0; height:0; }
.slider {
    position:absolute; inset:0; background:var(--g200);
    border-radius:26px; cursor:pointer; transition:.25s;
}
.slider::before {
    content:''; position:absolute;
    height:18px; width:18px; left:4px; bottom:4px;
    background:#fff; border-radius:50%; transition:.25s;
    box-shadow:0 1px 4px rgba(0,0,0,.2);
}
input:checked + .slider { background:var(--accent); }
input:checked + .slider::before { transform:translateX(20px); }

/* Setting rows */
.setting-row { display:flex; justify-content:space-between; align-items:center; padding:.85rem 0; border-bottom:1px solid var(--g100); }
.setting-row:last-child { border-bottom:none; }
.sr-left  { flex:1; }
.sr-label { font-weight:600; font-size:.88rem; color:var(--primary); }
.sr-desc  { font-size:.78rem; color:var(--g400); margin-top:.1rem; }

/* Danger zone */
.danger-card { background:#fff; border:1.5px solid #FECACA; border-radius:var(--radius); overflow:hidden; }
.danger-hdr  { background:var(--red-lt); padding:1rem 1.4rem; border-bottom:1px solid #FECACA; }
.danger-hdr .dh-title { font-weight:700; color:var(--red); font-size:.95rem; }
.danger-action { display:flex; justify-content:space-between; align-items:flex-start; padding:1.1rem 1.4rem; border-bottom:1px solid #FEE2E2; }
.danger-action:last-child { border-bottom:none; }
.da-title { font-weight:600; font-size:.88rem; color:var(--primary); margin-bottom:.2rem; }
.da-desc  { font-size:.78rem; color:var(--g600); line-height:1.5; }
.btn-danger-outline {
    border:1.5px solid var(--red); border-radius:8px;
    padding:.4rem 1rem; font-size:.82rem; font-weight:700;
    color:var(--red); background:#fff; cursor:pointer;
    transition:all .18s; white-space:nowrap; flex-shrink:0;
}
.btn-danger-outline:hover { background:var(--red); color:#fff; }
.btn-danger-solid {
    border:none; border-radius:8px;
    padding:.4rem 1rem; font-size:.82rem; font-weight:700;
    color:#fff; background:var(--red); cursor:pointer;
    transition:all .18s; white-space:nowrap;
}
.btn-danger-solid:hover { background:#b91c1c; }

/* PIN row (settings) */
.pin-row-sm { display:flex; gap:.4rem; }
.pin-sm {
    width:44px; height:48px; border:1.5px solid var(--g200); border-radius:8px;
    text-align:center; font-size:1.1rem; font-weight:700; transition:all .18s;
}
.pin-sm:focus { border-color:var(--accent); box-shadow:0 0 0 3px rgba(79,70,229,.12); outline:none; }

/* Session table */
.sess-row { display:flex; align-items:center; gap:1rem; padding:.9rem 0; border-bottom:1px solid var(--g100); }
.sess-row:last-child { border-bottom:none; }
.sess-icon { width:40px; height:40px; border-radius:10px; background:var(--g100); display:flex; align-items:center; justify-content:center; font-size:1.1rem; flex-shrink:0; }
</style>

<div class="page-header">
    <h4><i class="bi bi-gear-fill me-2"></i>Settings</h4>
    <p>Manage your account preferences and security settings</p>
</div>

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
<div class="stabs">
    <?php
    $tabs = [
        ['notifications', 'bi-bell-fill',        'Notifications'],
        ['preferences',   'bi-sliders',           'Preferences'],
        ['privacy',       'bi-shield-fill',        'Privacy & Security'],
        ['sessions',      'bi-pc-display-horizontal','Active Sessions'],
        ['danger',        'bi-exclamation-triangle-fill','Danger Zone'],
    ];
    foreach ($tabs as $t): ?>
    <button class="stab <?= $active_tab===$t[0]?'active':'' ?>" onclick="showTab('<?= $t[0] ?>')">
        <i class="bi <?= $t[1] ?>" style="<?= $t[0]==='danger'?'color:var(--red);':'' ?>"></i>
        <span <?= $t[0]==='danger'?'style="color:var(--red);"':'' ?>><?= $t[2] ?></span>
    </button>
    <?php endforeach; ?>
</div>

<!-- ── TAB: Notifications ── -->
<div id="tab-notifications" class="tab-pane" style="display:<?= $active_tab==='notifications'?'block':'none' ?>;">
    <div class="card-box">
        <div class="card-hdr"><span class="ch-title">Notification Preferences</span></div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="save_notifications">
                <?php
                $notifs = [
                    ['notif_email',    'Email Notifications',       'Receive account updates and alerts via email'],
                    ['notif_sms',      'SMS Notifications',         'Get text messages for important account activity'],
                    ['notif_transfer', 'Transfer Alerts',           'Be notified when money is sent from or received in your account'],
                    ['notif_login',    'Login Alerts',              'Get alerted whenever your account is logged into from a new device'],
                    ['notif_balance',  'Low Balance Warning',       'Receive a notification when your balance drops below $100'],
                ];
                foreach ($notifs as $n):
                    $checked = $_SESSION[$n[0]] ?? true;
                ?>
                <div class="toggle-wrap">
                    <div class="toggle-info">
                        <div class="toggle-label"><?= $n[1] ?></div>
                        <div class="toggle-desc"><?= $n[2] ?></div>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="<?= $n[0] ?>" <?= $checked?'checked':'' ?>>
                        <span class="slider"></span>
                    </label>
                </div>
                <?php endforeach; ?>
                <div class="mt-4">
                    <button type="submit" class="btn-primary-custom"><i class="bi bi-check-lg"></i> Save Notifications</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ── TAB: Preferences ── -->
<div id="tab-preferences" class="tab-pane" style="display:<?= $active_tab==='preferences'?'block':'none' ?>;">
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card-box">
                <div class="card-hdr"><span class="ch-title">Display Preferences</span></div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="save_preferences">
                        <div class="mb-3">
                            <label class="form-label">Currency Display</label>
                            <select name="currency" class="form-select">
                                <?php foreach(['USD – US Dollar','GBP – British Pound','EUR – Euro','CAD – Canadian Dollar','AUD – Australian Dollar','NGN – Nigerian Naira','GHS – Ghanaian Cedi','ZAR – South African Rand'] as $c): ?>
                                <option value="<?= $c ?>" <?= (($_SESSION['pref_currency']??'USD – US Dollar')===$c)?'selected':'' ?>><?= $c ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Language</label>
                            <select name="language" class="form-select">
                                <?php foreach(['English','French','Spanish','German','Portuguese','Swahili'] as $l): ?>
                                <option value="<?= $l ?>" <?= (($_SESSION['pref_language']??'English')===$l)?'selected':'' ?>><?= $l ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Date Format</label>
                            <select name="date_format" class="form-select">
                                <option value="MM/DD/YYYY">MM/DD/YYYY (US)</option>
                                <option value="DD/MM/YYYY">DD/MM/YYYY (EU)</option>
                                <option value="YYYY-MM-DD">YYYY-MM-DD (ISO)</option>
                            </select>
                        </div>
                        <button type="submit" class="btn-primary-custom"><i class="bi bi-check-lg"></i> Save Preferences</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card-box">
                <div class="card-hdr"><span class="ch-title">Accessibility</span></div>
                <div class="card-body">
                    <?php
                    $a11y = [
                        ['High Contrast Mode',   'Increase contrast for better visibility'],
                        ['Large Text Mode',      'Increase font sizes across the dashboard'],
                        ['Reduce Animations',    'Turn off transitions and animations'],
                        ['Screen Reader Mode',   'Optimize for screen reader software'],
                    ];
                    foreach ($a11y as $a): ?>
                    <div class="toggle-wrap">
                        <div class="toggle-info">
                            <div class="toggle-label"><?= $a[0] ?></div>
                            <div class="toggle-desc"><?= $a[1] ?></div>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox">
                            <span class="slider"></span>
                        </label>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ── TAB: Privacy & Security ── -->
<div id="tab-privacy" class="tab-pane" style="display:<?= $active_tab==='privacy'?'block':'none' ?>;">
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card-box">
                <div class="card-hdr"><span class="ch-title">Security Settings</span></div>
                <div class="card-body" style="padding:0 1.4rem;">
                    <?php
                    $secSettings = [
                        ['Two-Factor Authentication',  'Add an extra layer of security to your login', true],
                        ['Transaction Confirmation',   'Always require PIN before processing any payment', true],
                        ['Login Notification',         'Get notified of every successful sign-in', true],
                        ['Auto-Logout on Inactivity',  'Automatically log out after 15 minutes of inactivity', false],
                        ['Biometric Login',            'Use fingerprint or face ID (mobile app only)', false],
                    ];
                    foreach ($secSettings as $s): ?>
                    <div class="toggle-wrap">
                        <div class="toggle-info">
                            <div class="toggle-label"><?= $s[0] ?></div>
                            <div class="toggle-desc"><?= $s[1] ?></div>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" <?= $s[2]?'checked':'' ?>>
                            <span class="slider"></span>
                        </label>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card-box">
                <div class="card-hdr"><span class="ch-title">Privacy Controls</span></div>
                <div class="card-body">
                    <div class="setting-row">
                        <div class="sr-left">
                            <div class="sr-label">Profile Visibility</div>
                            <div class="sr-desc">Control who can see your profile information</div>
                        </div>
                        <select class="form-select form-select-sm" style="width:120px;">
                            <option>Private</option>
                            <option>Bank Only</option>
                        </select>
                    </div>
                    <div class="setting-row">
                        <div class="sr-left">
                            <div class="sr-label">Transaction History</div>
                            <div class="sr-desc">Manage who can view your transactions</div>
                        </div>
                        <select class="form-select form-select-sm" style="width:120px;">
                            <option>Private</option>
                            <option>Admin Only</option>
                        </select>
                    </div>
                    <div class="setting-row">
                        <div class="sr-left">
                            <div class="sr-label">Data Analytics</div>
                            <div class="sr-desc">Allow the bank to use your data to improve services</div>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" checked>
                            <span class="slider"></span>
                        </label>
                    </div>
                    <div class="mt-4 p-3" style="background:var(--blue-lt);border-radius:10px;border:1px solid #BFDBFE;font-size:.82rem;color:#1e40af;">
                        <i class="bi bi-info-circle-fill me-1"></i>
                        Your data is protected under our Privacy Policy and applicable data protection laws.
                        <a href="#" style="color:#1e40af;font-weight:700;">Read our Privacy Policy</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ── TAB: Active Sessions ── -->
<div id="tab-sessions" class="tab-pane" style="display:<?= $active_tab==='sessions'?'block':'none' ?>;">
    <div class="card-box">
        <div class="card-hdr">
            <span class="ch-title">Active Sessions</span>
            <a href="logout.php" class="btn btn-sm fw-bold" style="border:1.5px solid var(--red);border-radius:8px;font-size:.8rem;color:var(--red);padding:.3rem .85rem;">
                <i class="bi bi-box-arrow-left me-1"></i>Logout All
            </a>
        </div>
        <div style="padding:0 1.4rem;">
            <!-- Current session -->
            <div class="sess-row">
                <div class="sess-icon"><i class="bi bi-pc-display-horizontal text-primary"></i></div>
                <div style="flex:1;">
                    <div style="font-weight:700;font-size:.88rem;">Current Session</div>
                    <div style="font-size:.78rem;color:var(--g400);">
                        <?= $_SERVER['HTTP_USER_AGENT'] ? htmlspecialchars(substr($_SERVER['HTTP_USER_AGENT'],0,60)).'...' : 'Unknown device' ?>
                    </div>
                    <div style="font-size:.75rem;color:var(--g400);">IP: <?= htmlspecialchars($_SERVER['REMOTE_ADDR'] ?? '—') ?> &bull; Just now</div>
                </div>
                <span class="pill pill-green"><i class="bi bi-circle-fill" style="font-size:.4rem;"></i> Active</span>
            </div>
            <!-- Past sessions (simulated) -->
            <?php
            $fakeSessions = [
                ['bi-phone','Mobile Browser','iPhone / Safari','2 hours ago'],
                ['bi-laptop','Desktop Browser','Windows / Chrome','Yesterday 8:42 PM'],
            ];
            foreach ($fakeSessions as $fs): ?>
            <div class="sess-row">
                <div class="sess-icon"><i class="bi <?= $fs[0] ?>" style="color:var(--g400);"></i></div>
                <div style="flex:1;">
                    <div style="font-weight:600;font-size:.88rem;"><?= $fs[1] ?></div>
                    <div style="font-size:.78rem;color:var(--g400);"><?= $fs[2] ?></div>
                    <div style="font-size:.75rem;color:var(--g400);"><?= $fs[3] ?></div>
                </div>
                <span class="pill pill-gray">Ended</span>
            </div>
            <?php endforeach; ?>
        </div>
        <div style="padding:1rem 1.4rem;border-top:1px solid var(--g100);">
            <div class="d-flex align-items-center gap-2 p-2" style="background:var(--amber-lt);border-radius:8px;font-size:.8rem;color:#92400E;">
                <i class="bi bi-exclamation-triangle-fill"></i>
                If you see a session you don't recognize, change your password immediately.
            </div>
        </div>
    </div>
</div>

<!-- ── TAB: Danger Zone ── -->
<div id="tab-danger" class="tab-pane" style="display:<?= $active_tab==='danger'?'block':'none' ?>;">
    <div class="danger-card mb-4">
        <div class="danger-hdr">
            <div class="dh-title"><i class="bi bi-exclamation-triangle-fill me-2"></i>Danger Zone</div>
        </div>

        <!-- Freeze Account -->
        <div class="danger-action">
            <div style="flex:1;padding-right:1.5rem;">
                <div class="da-title">Temporarily Freeze Account</div>
                <div class="da-desc">Freeze your account to prevent all transactions. You can unfreeze it at any time by contacting support.</div>
            </div>
            <button class="btn-danger-outline" onclick="showFreezeModal()"><i class="bi bi-snow2 me-1"></i>Freeze Account</button>
        </div>

        <!-- Close Account -->
        <div class="danger-action">
            <div style="flex:1;padding-right:1.5rem;">
                <div class="da-title">Close Account</div>
                <div class="da-desc">Permanently close your Standard Chartered Bank account. All data will be retained for 90 days per regulatory requirements. Your remaining balance will be transferred to you.</div>
            </div>
            <button class="btn-danger-solid" onclick="showCloseModal()"><i class="bi bi-x-circle-fill me-1"></i>Close Account</button>
        </div>
    </div>

    <!-- Export Data -->
    <div class="card-box">
        <div class="card-hdr"><span class="ch-title">Your Data</span></div>
        <div class="card-body">
            <div class="setting-row">
                <div class="sr-left">
                    <div class="sr-label">Download Account Statement</div>
                    <div class="sr-desc">Download a PDF of your complete transaction history</div>
                </div>
                <a href="transactions.php" class="btn btn-sm fw-bold" style="border:1.5px solid var(--g200);border-radius:8px;font-size:.82rem;color:var(--primary);padding:.38rem .9rem;">
                    <i class="bi bi-download me-1"></i>Download
                </a>
            </div>
            <div class="setting-row">
                <div class="sr-left">
                    <div class="sr-label">Request Data Export</div>
                    <div class="sr-desc">Get a full export of all your personal data (GDPR/CCPA compliant)</div>
                </div>
                <button class="btn btn-sm fw-bold" style="border:1.5px solid var(--g200);border-radius:8px;font-size:.82rem;color:var(--primary);padding:.38rem .9rem;">
                    <i class="bi bi-envelope me-1"></i>Request
                </button>
            </div>
        </div>
    </div>
</div>

<!-- FREEZE MODAL -->
<div class="modal fade" id="freezeModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0" style="border-radius:var(--radius);">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" style="color:var(--primary);font-family:'Playfair Display',serif;">Freeze Account</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="p-3 mb-3" style="background:var(--amber-lt);border-radius:10px;border:1px solid #FDE68A;font-size:.88rem;">
                    <i class="bi bi-exclamation-triangle-fill me-2" style="color:var(--amber);"></i>
                    Freezing your account will block all outgoing transfers and card transactions until you contact our support team to unfreeze it.
                </div>
                <p style="font-size:.88rem;color:var(--g600);">Enter your transaction PIN to confirm:</p>
                <div class="pin-row-sm">
                    <input class="pin-sm" type="password" maxlength="1" inputmode="numeric" id="fp0">
                    <input class="pin-sm" type="password" maxlength="1" inputmode="numeric" id="fp1">
                    <input class="pin-sm" type="password" maxlength="1" inputmode="numeric" id="fp2">
                    <input class="pin-sm" type="password" maxlength="1" inputmode="numeric" id="fp3">
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn fw-semibold" data-bs-dismiss="modal" style="border:1.5px solid var(--g200);border-radius:8px;color:var(--primary);">Cancel</button>
                <button type="button" class="btn-danger-outline" style="border-radius:8px;padding:.5rem 1.2rem;" onclick="submitFreeze()">
                    <i class="bi bi-snow2 me-1"></i>Freeze Account
                </button>
            </div>
        </div>
    </div>
</div>

<!-- CLOSE ACCOUNT MODAL -->
<div class="modal fade" id="closeModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0" style="border-radius:var(--radius);">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" style="color:var(--red);font-family:'Playfair Display',serif;">Close Account</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="p-3 mb-3" style="background:var(--red-lt);border-radius:10px;border:1px solid #FECACA;font-size:.88rem;color:var(--red);">
                    <i class="bi bi-x-circle-fill me-2"></i>
                    <strong>This action cannot be undone.</strong> Your account closure request will be submitted to our team. Current balance of <strong><?= formatCurrency($user['balance']) ?></strong> will be refunded to you within 7 business days.
                </div>
                <form method="POST" id="closeAccountForm">
                    <input type="hidden" name="action" value="deactivate_request">
                    <p style="font-size:.88rem;color:var(--g600);">Enter your transaction PIN to confirm closure request:</p>
                    <div class="pin-row-sm mb-3">
                        <input class="pin-sm" type="password" maxlength="1" inputmode="numeric" id="clp0">
                        <input class="pin-sm" type="password" maxlength="1" inputmode="numeric" id="clp1">
                        <input class="pin-sm" type="password" maxlength="1" inputmode="numeric" id="clp2">
                        <input class="pin-sm" type="password" maxlength="1" inputmode="numeric" id="clp3">
                    </div>
                    <input type="hidden" name="deactivate_pin" id="closePinHidden">
                </form>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn fw-semibold" data-bs-dismiss="modal" style="border:1.5px solid var(--g200);border-radius:8px;color:var(--primary);">Cancel</button>
                <button type="button" class="btn-danger-solid" style="border-radius:8px;padding:.5rem 1.2rem;" onclick="submitClose()">
                    <i class="bi bi-x-circle-fill me-1"></i>Submit Closure Request
                </button>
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
    document.querySelectorAll('.stab').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + id).style.display = 'block';
    document.querySelectorAll('.stab').forEach(b => {
        if (b.getAttribute('onclick')?.includes("'" + id + "'")) b.classList.add('active');
    });
}

/* Generic PIN cell setup */
function setupPinRow(ids) {
    const cells = ids.map(id => document.getElementById(id));
    cells.forEach((c, i) => {
        if (!c) return;
        c.addEventListener('input', () => {
            c.value = c.value.replace(/\D/, '');
            if (c.value && i < cells.length - 1) cells[i + 1].focus();
        });
        c.addEventListener('keydown', e => {
            if (e.key === 'Backspace' && !c.value && i > 0) cells[i - 1].focus();
        });
    });
}
setupPinRow(['fp0','fp1','fp2','fp3']);
setupPinRow(['clp0','clp1','clp2','clp3']);

function showFreezeModal() { new bootstrap.Modal(document.getElementById('freezeModal')).show(); }
function showCloseModal()  { new bootstrap.Modal(document.getElementById('closeModal')).show();  }

function submitFreeze() {
    const pin = ['fp0','fp1','fp2','fp3'].map(id => document.getElementById(id).value).join('');
    if (pin.length < 4) { alert('Please enter your 4-digit PIN.'); return; }
    alert('Account freeze request submitted. Our team will process this shortly.');
    bootstrap.Modal.getInstance(document.getElementById('freezeModal')).hide();
}

function submitClose() {
    const pin = ['clp0','clp1','clp2','clp3'].map(id => document.getElementById(id).value).join('');
    if (pin.length < 4) { alert('Please enter your 4-digit PIN.'); return; }
    document.getElementById('closePinHidden').value = pin;
    document.getElementById('closeAccountForm').submit();
}
</script>
JS;
require_once '../includes/user_layout_end.php';
?>
