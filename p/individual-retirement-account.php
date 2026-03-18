<?php
$page_title   = 'Individual Retirement Account (IRA)';
$active_page  = 'personal';
require_once '../includes/header.php';
?>

<!-- Hero -->
<div class="page-hero">
  <div style="position:absolute;inset:0;background:url('https://images.pexels.com/photos/5816286/pexels-photo-5816286.jpeg?auto=compress&cs=tinysrgb&w=1600') center/cover no-repeat;opacity:.15;"></div>
  <div class="container">
    <nav aria-label="breadcrumb" class="mb-3">
      <ol class="breadcrumb mb-0" style="font-size:.84rem;">
        <li class="breadcrumb-item"><a href="/index.php">Home</a></li>
        <li class="breadcrumb-item"><a href="#">Personal</a></li>
        <li class="breadcrumb-item active">Individual Retirement Account</li>
      </ol>
    </nav>
    <h1>Individual Retirement <span style="color:var(--gold);">Account (IRA)</span></h1>
    <p>Prepare for a secure, comfortable retirement. Earn higher returns than standard savings, with flexible tax advantages tailored to your life plans and income.</p>
    <div class="d-flex flex-wrap gap-3 mt-4">
      <a href="/register.php" class="btn-gold">Open an IRA Today</a>
      <a href="/p/contact.php" class="btn-outline-light-custom">Talk to an Advisor</a>
    </div>
  </div>
</div>

<!-- Key Details -->
<section class="content-section">
  <div class="container">
    <div class="row g-5 align-items-start">

      <div class="col-lg-5">
        <span class="section-badge">Retirement Savings</span>
        <h2 style="font-size:2rem; font-weight:700; color:var(--primary); margin-bottom:1rem;">Your Future Starts Today</h2>
        <p style="color:#6b7280; line-height:1.85; font-size:0.97rem; margin-bottom:1.25rem;">
          An IRA can prepare you for a secure retirement, offering greater returns than standard savings and a variety of tax advantages to fit your needs. Whether you plan to travel, pursue a new hobby, or spend time with loved ones — we'll help you get there financially.
        </p>
        <p style="color:#6b7280; line-height:1.85; font-size:0.97rem;">
          Available in both Traditional and Roth options, our IRAs carry no annual or setup fees. The sooner you start, the more you'll have when it counts.
        </p>
        <div class="row g-3 mt-2">
          <div class="col-6">
            <div style="background:#f8f7ff; border-radius:12px; padding:1.25rem; text-align:center;">
              <div style="font-family:'Playfair Display',serif; font-size:1.6rem; font-weight:700; color:var(--accent);">$2,500</div>
              <div style="font-size:.8rem; color:#6b7280; margin-top:.2rem;">Minimum to open</div>
            </div>
          </div>
          <div class="col-6">
            <div style="background:#f8f7ff; border-radius:12px; padding:1.25rem; text-align:center;">
              <div style="font-family:'Playfair Display',serif; font-size:1.6rem; font-weight:700; color:var(--accent);">$1,000</div>
              <div style="font-size:.8rem; color:#6b7280; margin-top:.2rem;">Catch-up for age 50+</div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-7">
        <!-- Accordion-style panels -->
        <div class="accordion" id="iraAccordion" style="--bs-accordion-border-radius:14px;">

          <div class="accordion-item" style="border:1.5px solid #e5e7eb; border-radius:14px; overflow:hidden; margin-bottom:1rem;">
            <h2 class="accordion-header">
              <button class="accordion-button fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#details" style="background:#f8f7ff; color:var(--primary); font-size:.95rem;">
                <i class="bi bi-list-check me-2" style="color:var(--accent);"></i> Account Details
              </button>
            </h2>
            <div id="details" class="accordion-collapse collapse show" data-bs-parent="#iraAccordion">
              <div class="accordion-body p-0">
                <ul class="feature-list px-3">
                  <li>Save for retirement with significant tax advantages</li>
                  <li>Earn competitive interest — higher than regular savings</li>
                  <li>Available in Traditional and Roth varieties</li>
                  <li>Annual contribution limits apply (IRS guidelines)</li>
                  <li>$1,000 annual "catch-up" contributions for ages 50+</li>
                  <li>No annual fees or setup fees</li>
                  <li>Federally insured up to $250,000</li>
                  <li>$2,500 minimum deposit to open</li>
                </ul>
              </div>
            </div>
          </div>

          <div class="accordion-item" style="border:1.5px solid #e5e7eb; border-radius:14px; overflow:hidden; margin-bottom:1rem;">
            <h2 class="accordion-header">
              <button class="accordion-button collapsed fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#tradVsRoth" style="background:#fff; color:var(--primary); font-size:.95rem;">
                <i class="bi bi-arrow-left-right me-2" style="color:var(--gold);"></i> Traditional vs. Roth IRA
              </button>
            </h2>
            <div id="tradVsRoth" class="accordion-collapse collapse" data-bs-parent="#iraAccordion">
              <div class="accordion-body">
                <p style="color:#6b7280; font-size:.92rem; line-height:1.8; margin-bottom:1rem;">Both have compelling advantages — the key difference is <strong>when</strong> you receive the tax benefit.</p>
                <div class="row g-3">
                  <div class="col-6">
                    <div style="background:#f0f4ff; border-radius:10px; padding:1rem;">
                      <div style="font-weight:700; color:var(--primary); margin-bottom:.4rem; font-size:.9rem;">Traditional IRA</div>
                      <p style="font-size:.83rem; color:#6b7280; margin:0; line-height:1.7;">Tax relief today — contributions may be tax-deductible, reducing your taxable income now.</p>
                    </div>
                  </div>
                  <div class="col-6">
                    <div style="background:#f0fdf4; border-radius:10px; padding:1rem;">
                      <div style="font-weight:700; color:var(--primary); margin-bottom:.4rem; font-size:.9rem;">Roth IRA</div>
                      <p style="font-size:.83rem; color:#6b7280; margin:0; line-height:1.7;">Tax benefit at retirement — contributions are after-tax, but qualified withdrawals are completely tax-free.</p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="accordion-item" style="border:1.5px solid #e5e7eb; border-radius:14px; overflow:hidden;">
            <h2 class="accordion-header">
              <button class="accordion-button collapsed fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#coverdell" style="background:#fff; color:var(--primary); font-size:.95rem;">
                <i class="bi bi-mortarboard-fill me-2" style="color:#16a34a;"></i> Coverdell Education Savings (ESA)
              </button>
            </h2>
            <div id="coverdell" class="accordion-collapse collapse" data-bs-parent="#iraAccordion">
              <div class="accordion-body">
                <p style="color:#6b7280; font-size:.92rem; line-height:1.8; margin:0;">
                  Create an easier transition into college for yourself or your student by saving early. A Coverdell ESA provides a <strong>tax-free</strong> environment to grow competitive dividends, giving you financial confidence as a new chapter begins. Funds can be used for qualified K–12 and higher education expenses.
                </p>
              </div>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>
</section>

<!-- Why IRA -->
<section style="background:#f8f7ff; padding:4rem 0;">
  <div class="container">
    <div class="text-center mb-5">
      <h2 style="font-size:1.9rem; font-weight:700; color:var(--primary);">Why Open an IRA with Standard Chartered?</h2>
    </div>
    <div class="row g-4">
      <?php foreach ([
        ['bi-currency-dollar','#dcfce7','#16a34a','Higher Returns','Earn competitive interest rates well above standard savings accounts — your money works harder.'],
        ['bi-receipt-cutoff','#dbeafe','#2563eb','Tax Advantages','Choose the tax strategy that fits your life — reduce taxes now (Traditional) or at retirement (Roth).'],
        ['bi-shield-fill-check','#ede9fe','#7c3aed','Federally Insured','All IRA deposits are fully insured by the FDIC up to $250,000. Your future is safe with us.'],
        ['bi-people-fill','#fff7ed','#ea580c','Expert Guidance','Our retirement specialists will help you choose the right IRA type, contribution amount, and growth strategy.'],
      ] as $c): ?>
      <div class="col-md-6 col-lg-3">
        <div class="info-card">
          <div class="ic-icon" style="background:<?= $c[1] ?>;">
            <i class="bi <?= $c[0] ?>" style="color:<?= $c[2] ?>;"></i>
          </div>
          <h5><?= $c[3] ?></h5>
          <p><?= $c[4] ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CTA -->
<div class="cta-strip">
  <div class="container">
    <h2>Secure Your Retirement — Start an IRA Today</h2>
    <p>The best time to start saving for retirement was yesterday. The second best time is right now.</p>
    <div class="d-flex gap-3 justify-content-center flex-wrap">
      <a href="/register.php" class="btn-gold">Open an IRA Account</a>
      <a href="/p/contact.php" class="btn-outline-light-custom">Get Advice First</a>
    </div>
  </div>
</div>

<?php require_once '../includes/footer.php'; ?>
