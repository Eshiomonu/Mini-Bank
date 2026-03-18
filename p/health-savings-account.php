<?php
$page_title   = 'Health Savings Account (HSA)';
$active_page  = 'personal';
require_once '../includes/header.php';
?>

<!-- Hero -->
<div class="page-hero">
  <div style="position:absolute;inset:0;background:url('https://images.pexels.com/photos/7979418/pexels-photo-7979418.jpeg?auto=compress&cs=tinysrgb&w=1600') center/cover no-repeat;opacity:.15;"></div>
  <div class="container">
    <nav aria-label="breadcrumb" class="mb-3">
      <ol class="breadcrumb mb-0" style="font-size:.84rem;">
        <li class="breadcrumb-item"><a href="/index.php">Home</a></li>
        <li class="breadcrumb-item"><a href="#">Personal</a></li>
        <li class="breadcrumb-item active">Health Savings Account</li>
      </ol>
    </nav>
    <h1>Health Savings Account <span style="color:var(--gold);">(HSA)</span></h1>
    <p>Save for future medical expenses tax-free. Both you and your employees contribute to a competitive interest-bearing account, giving you financial confidence when health costs arise.</p>
    <div class="d-flex flex-wrap gap-3 mt-4">
      <a href="/register.php" class="btn-gold">Open an HSA Account</a>
      <a href="/p/contact.php" class="btn-outline-light-custom">Learn More</a>
    </div>
  </div>
</div>

<!-- Main Content -->
<section class="content-section">
  <div class="container">
    <div class="row g-5 align-items-start">

      <!-- Left: Employer Benefits -->
      <div class="col-lg-6">
        <span class="section-badge">Employment Benefits</span>
        <h2 style="font-size:2rem; font-weight:700; color:var(--primary); margin-bottom:1rem;">Great for Employers</h2>
        <p style="color:#6b7280; line-height:1.85; font-size:0.97rem; margin-bottom:1.5rem;">
          An HSA is one of the most powerful benefits you can offer your team. It helps retain and attract quality employees while reducing your insurance costs — and all contributions are fully tax-deductible.
        </p>
        <div style="background:#fff; border:1.5px solid #e5e7eb; border-radius:18px; padding:1.75rem;">
          <h5 style="font-weight:700; color:var(--primary); margin-bottom:1rem;">Employer Advantages</h5>
          <ul class="feature-list">
            <li>Provide a great benefit to employees</li>
            <li>Helps retain and attract good employees</li>
            <li>Employer contributions are tax-deductible</li>
            <li>Reduced insurance premiums</li>
            <li>Minimal administrative burden</li>
          </ul>
        </div>
      </div>

      <!-- Right: Employee Benefits -->
      <div class="col-lg-6">
        <span class="section-badge" style="background:#dcfce7;color:#16a34a;">Employee Benefits</span>
        <h2 style="font-size:2rem; font-weight:700; color:var(--primary); margin-bottom:1rem;">Great for Employees</h2>
        <p style="color:#6b7280; line-height:1.85; font-size:0.97rem; margin-bottom:1.5rem;">
          Balances over $100 earn competitive, tiered interest. Employees can pay for any qualified medical expense at any time — without penalty for withdrawal. Unused funds carry over toward retirement.
        </p>
        <div style="background:#fff; border:1.5px solid #e5e7eb; border-radius:18px; padding:1.75rem;">
          <h5 style="font-weight:700; color:var(--primary); margin-bottom:1rem;">Account Features</h5>
          <ul class="feature-list">
            <li>Interest-bearing account on balances over $100</li>
            <li>Use funds on any qualified medical expense</li>
            <li>Employee contributions are tax-deductible</li>
            <li>Earnings grow tax-deferred</li>
            <li>Reduce High Deductible Health Plan (HDHP) costs</li>
            <li>Unused funds roll over toward retirement savings</li>
            <li>Free Visa debit card included</li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- How It Works -->
<section style="background:#f8f7ff; padding:5rem 0;">
  <div class="container">
    <div class="text-center mb-5">
      <span class="section-badge">Simple Process</span>
      <h2 style="font-size:1.9rem; font-weight:700; color:var(--primary); margin-top:.5rem;">How Your HSA Works</h2>
    </div>
    <div class="row g-4 justify-content-center">
      <?php
      $steps = [
        ['1','bi-person-plus-fill','#dbeafe','#2563eb','Open Your HSA','Register your account with just a minimum deposit. Both employer and employee can start contributing immediately.'],
        ['2','bi-plus-circle-fill','#dcfce7','#16a34a','Contribute Tax-Free','Contributions from both you and your employer are made pre-tax, lowering your overall taxable income.'],
        ['3','bi-heart-pulse-fill','#ffe4e6','#dc2626','Pay Medical Bills','Use your debit card or reimburse yourself for any qualified medical, dental, or vision expense.'],
        ['4','bi-piggy-bank-fill','#fef9c3','#ca8a04','Save for Retirement','Unused funds never expire — they carry over year after year, growing interest toward your retirement.'],
      ];
      foreach ($steps as $s): ?>
      <div class="col-md-6 col-lg-3">
        <div class="info-card text-center">
          <div style="width:36px;height:36px;background:var(--accent);border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:.9rem;margin:0 auto .75rem;"><?= $s[0] ?></div>
          <div class="ic-icon mx-auto" style="background:<?= $s[2] ?>;">
            <i class="bi <?= $s[1] ?>" style="color:<?= $s[3] ?>;"></i>
          </div>
          <h5><?= $s[4] ?></h5>
          <p><?= $s[5] ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CTA -->
<div class="cta-strip">
  <div class="container">
    <h2>Start Saving for Healthcare Today</h2>
    <p>A Health Savings Account is one of the smartest financial moves you can make for you and your team.</p>
    <div class="d-flex gap-3 justify-content-center flex-wrap">
      <a href="/register.php" class="btn-gold">Open an HSA Account</a>
      <a href="/p/contact.php" class="btn-outline-light-custom">Speak With an Advisor</a>
    </div>
  </div>
</div>

<?php require_once '../includes/footer.php'; ?>
