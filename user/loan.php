<?php
require_once '../includes/db.php';
redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param("i",$user_id); $stmt->execute();
$user = $stmt->get_result()->fetch_assoc(); $stmt->close();

$page_title  = 'Loan & Mortgages';
$active_link = 'loan.php';

$errors = []; $success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loan_type   = sanitize($conn, $_POST['loan_type']   ?? '');
    $amount      = floatval($_POST['amount'] ?? 0);
    $duration    = intval($_POST['duration'] ?? 0);
    $purpose     = sanitize($conn, $_POST['purpose']     ?? '');
    $employment  = sanitize($conn, $_POST['employment']  ?? '');
    $income      = sanitize($conn, $_POST['income']      ?? '');

    if (empty($loan_type)) $errors[] = 'Loan type is required.';
    if ($amount < 500)     $errors[] = 'Minimum loan amount is $500.';
    if ($duration < 3)     $errors[] = 'Minimum duration is 3 months.';
    if (empty($purpose))   $errors[] = 'Loan purpose is required.';

    if (empty($errors)) {
        $stmt2 = $conn->prepare("INSERT INTO loans (user_id,amount,duration_months,purpose,status) VALUES (?,?,?,?,'Pending')");
        $stmt2->bind_param("idis",$user_id,$amount,$duration,$purpose);
        if ($stmt2->execute()) $success = true;
        else $errors[] = 'Failed to submit application. Please try again.';
        $stmt2->close();
    }
}

// Existing loans
$loansQ = $conn->prepare("SELECT * FROM loans WHERE user_id=? ORDER BY created_at DESC");
$loansQ->bind_param("i",$user_id); $loansQ->execute();
$myLoans = $loansQ->get_result()->fetch_all(MYSQLI_ASSOC); $loansQ->close();

require_once '../includes/user_layout.php';
?>

<div class="page-header">
  <h4><i class="bi bi-bank2 me-2"></i>Loan & Mortgages</h4>
  <p>Apply for a personal, business, or mortgage loan</p>
</div>

<!-- Loan Products -->
<div class="row g-3 mb-4">
  <?php
  $products = [
    ['Personal Loan',    'bi-person-fill',     '#DBEAFE','#2563EB', 'Up to $50,000', 'Low interest, fast approval, no collateral required.'],
    ['Business Loan',    'bi-briefcase-fill',  '#DCFCE7','#16A34A', 'Up to $500,000','Grow your business with flexible repayment terms.'],
    ['Home Mortgage',    'bi-house-fill',      '#FEF9C3','#CA8A04', 'Up to $2,000,000','Finance your dream home at competitive rates.'],
    ['Working Capital',  'bi-cash-coin',       '#F3E8FF','#7C3AED', 'Up to $250,000','Short-term finance to keep your business running.'],
  ];
  foreach ($products as $p): ?>
  <div class="col-sm-6 col-lg-3">
    <div style="background:#fff;border-radius:var(--radius);border:1.5px solid var(--g200);padding:1.3rem;box-shadow:var(--shadow);height:100%;">
      <div style="width:44px;height:44px;border-radius:12px;background:<?= $p[2] ?>;display:flex;align-items:center;justify-content:center;margin-bottom:.85rem;">
        <i class="bi <?= $p[1] ?>" style="color:<?= $p[3] ?>;font-size:1.2rem;"></i>
      </div>
      <div style="font-weight:700;font-size:.9rem;margin-bottom:.2rem;"><?= $p[0] ?></div>
      <div style="font-size:.78rem;color:var(--accent);font-weight:700;margin-bottom:.4rem;"><?= $p[4] ?></div>
      <div style="font-size:.8rem;color:var(--g600);line-height:1.6;"><?= $p[5] ?></div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<?php if ($success): ?>
<div class="card-box text-center" style="padding:3rem 2rem;">
  <div style="width:80px;height:80px;border-radius:50%;background:var(--green-lt);display:flex;align-items:center;justify-content:center;margin:0 auto 1.5rem;font-size:2rem;">✅</div>
  <h4 style="font-family:'Playfair Display',serif;">Application Submitted!</h4>
  <p class="text-muted mt-2 mb-4" style="max-width:400px;margin-left:auto;margin-right:auto;font-size:.9rem;">
    Your loan application has been received and is under review. Our team will contact you within 2–3 business days.
  </p>
  <a href="loan.php" class="btn-primary-custom" style="font-size:.88rem;padding:.6rem 1.4rem;">Apply for Another</a>
</div>
<?php else: ?>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger border-0 rounded-3 mb-4" style="font-size:.87rem;">
  <i class="bi bi-exclamation-triangle-fill me-2"></i>
  <ul class="mb-0 mt-1 ps-3"><?php foreach($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card-box">
      <div class="card-hdr"><span class="ch-title"><i class="bi bi-file-earmark-text me-2"></i>Loan Application</span></div>
      <div class="card-body">
        <form method="POST">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Loan Type <span class="text-danger">*</span></label>
              <select name="loan_type" class="form-select" required>
                <option value="">Select Loan Type</option>
                <?php foreach(['Personal Loan','Business Loan','Home Mortgage','Working Capital','Investment Property','Business Term Loan'] as $lt): ?>
                <option value="<?= $lt ?>" <?= (($_POST['loan_type']??'')===$lt)?'selected':'' ?>><?= $lt ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Loan Amount (USD) <span class="text-danger">*</span></label>
              <div class="d-flex">
                <span class="input-prefix">$</span>
                <input type="number" name="amount" class="form-control" value="<?= htmlspecialchars($_POST['amount']??'') ?>" placeholder="0.00" min="500" required>
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Repayment Duration (months) <span class="text-danger">*</span></label>
              <select name="duration" class="form-select" required>
                <option value="">Select Duration</option>
                <?php foreach([3,6,12,18,24,36,48,60,72,84,96,120,180,240,360] as $m): ?>
                <option value="<?= $m ?>" <?= (($_POST['duration']??'')==$m)?'selected':'' ?>><?= $m ?> months<?= $m>=12?' ('.intdiv($m,12).' yr'.(($m>=24)&&($m%12==0)?'s':'').')':'' ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Employment Status</label>
              <select name="employment" class="form-select">
                <option value="">Select Status</option>
                <?php foreach(['Employed (Full-time)','Employed (Part-time)','Self-Employed','Business Owner','Retired','Student','Unemployed'] as $e): ?>
                <option value="<?= $e ?>" <?= (($_POST['employment']??'')===$e)?'selected':'' ?>><?= $e ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Monthly Income (USD)</label>
              <div class="d-flex">
                <span class="input-prefix">$</span>
                <input type="number" name="income" class="form-control" value="<?= htmlspecialchars($_POST['income']??'') ?>" placeholder="0.00" min="0">
              </div>
            </div>
            <div class="col-12">
              <label class="form-label">Purpose of Loan <span class="text-danger">*</span></label>
              <textarea name="purpose" class="form-control" rows="3" placeholder="Describe what you need this loan for..." required><?= htmlspecialchars($_POST['purpose']??'') ?></textarea>
            </div>
          </div>
          <!-- EMI Calculator Preview -->
          <div id="emiPreview" style="display:none;background:#F0F4FF;border:1.5px solid #C7D2FE;border-radius:10px;padding:1rem 1.2rem;margin-top:1.2rem;">
            <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--accent);margin-bottom:.6rem;">Estimated Monthly Payment</div>
            <div style="font-family:'Playfair Display',serif;font-size:1.8rem;font-weight:700;color:var(--primary);" id="emiAmount">—</div>
            <div style="font-size:.78rem;color:var(--g400);margin-top:.3rem;">Based on 7% annual interest rate (indicative only)</div>
          </div>
          <div class="mt-4">
            <button type="submit" class="btn-primary-custom">
              <i class="bi bi-send-fill"></i> Submit Application
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card-box mb-3">
      <div class="card-hdr"><span class="ch-title">Loan Terms</span></div>
      <div style="padding:1.2rem 1.4rem;">
        <?php foreach([['Interest Rate','From 4.5% p.a.'],['Min Amount','$500'],['Max Amount','$2,000,000'],['Duration','3–360 months'],['Decision','2–3 business days'],['Disbursement','Within 24 hrs of approval']] as $r): ?>
        <div class="d-flex justify-content-between mb-3 pb-3" style="border-bottom:1px solid var(--g100);font-size:.84rem;">
          <span style="color:var(--g600);"><?= $r[0] ?></span>
          <span style="font-weight:700;"><?= $r[1] ?></span>
        </div>
        <?php endforeach; ?>
        <div class="d-flex justify-content-between" style="font-size:.84rem;">
          <span style="color:var(--g600);">Approval</span>
          <span class="pill pill-amber"><i class="bi bi-clock"></i> Admin Review</span>
        </div>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- My Loan Applications -->
<?php if (!empty($myLoans)): ?>
<div class="card-box mt-4">
  <div class="card-hdr"><span class="ch-title">My Loan Applications</span></div>
  <div class="table-responsive">
    <table class="tx-table">
      <thead><tr><th>#</th><th>Amount</th><th>Duration</th><th>Purpose</th><th>Applied</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach($myLoans as $i=>$loan):
        $sp=match($loan['status']){'Approved'=>['pill-green','bi-check-circle-fill'],'Pending'=>['pill-amber','bi-clock'],'Rejected'=>['pill-red','bi-x-circle-fill'],'Active'=>['pill-blue','bi-lightning-fill'],'Paid'=>['pill-gray','bi-check2-circle'],default=>['pill-gray','bi-dash-circle']};
      ?>
      <tr>
        <td style="color:var(--g400);"><?= $i+1 ?></td>
        <td style="font-weight:700;"><?= formatCurrency($loan['amount']) ?></td>
        <td style="color:var(--g600);"><?= $loan['duration_months'] ?> months</td>
        <td style="color:var(--g600);max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($loan['purpose']) ?></td>
        <td style="color:var(--g600);font-size:.8rem;"><?= date('M d, Y',strtotime($loan['created_at'])) ?></td>
        <td><span class="pill <?= $sp[0] ?>"><i class="bi <?= $sp[1] ?>"></i> <?= $loan['status'] ?></span></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php
$extra_js = '<script>
function calcEMI(){
  const amt = parseFloat(document.querySelector("[name=amount]").value||0);
  const dur = parseInt(document.querySelector("[name=duration]").value||0);
  const prev = document.getElementById("emiPreview");
  if(amt>0 && dur>0){
    const r = (7/12)/100;
    const emi = amt * r * Math.pow(1+r,dur) / (Math.pow(1+r,dur)-1);
    document.getElementById("emiAmount").textContent = "$"+emi.toFixed(2)+"/mo";
    prev.style.display="block";
  } else { prev.style.display="none"; }
}
document.querySelector("[name=amount]")?.addEventListener("input",calcEMI);
document.querySelector("[name=duration]")?.addEventListener("change",calcEMI);
</script>';
require_once '../includes/user_layout_end.php';
