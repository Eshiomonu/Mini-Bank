<?php
$page_title   = 'Ultimate Checking';
$active_page  = 'personal';
require_once '../includes/header.php';
?>

<!-- Hero -->
<div class="page-hero" style="background-image:none;">
  <div style="position:absolute;inset:0;background:url('https://images.pexels.com/photos/7979447/pexels-photo-7979447.jpeg?auto=compress&cs=tinysrgb&w=1600') center/cover no-repeat;opacity:.15;"></div>
  <div class="container">
    <nav aria-label="breadcrumb" class="mb-3">
      <ol class="breadcrumb mb-0" style="font-size:.84rem;">
        <li class="breadcrumb-item"><a href="/index.php">Home</a></li>
        <li class="breadcrumb-item"><a href="#">Personal</a></li>
        <li class="breadcrumb-item active">Ultimate Checking</li>
      </ol>
    </nav>
    <h1>Ultimate Checking</h1>
    <p>Why settle for just any checking when you can have the ultimate? Earn higher interest as your balance grows — with zero compromise on access or flexibility.</p>
    <div class="d-flex flex-wrap gap-3 mt-4">
      <a href="/register.php" class="btn-gold">Open an Account</a>
      <a href="/p/contact.php" class="btn-outline-light-custom">Talk to an Advisor</a>
    </div>
  </div>
</div>

<!-- Main Content -->
<section class="content-section">
  <div class="container">
    <div class="row g-5 align-items-start">

      <!-- Left: Description -->
      <div class="col-lg-6">
        <span class="section-badge">Personal Banking</span>
        <h2 style="font-size:2rem; font-weight:700; color:var(--primary); margin-bottom:1rem;">The Smarter Way to Check</h2>
        <p style="color:#6b7280; line-height:1.85; font-size:0.97rem; margin-bottom:1.5rem;">
          Our Ultimate Checking account rewards you with tiered interest rates that climb as your balance grows. You get the full power of a premium checking account — unlimited check writing, free online banking, and mobile access — without sacrificing a cent of your earnings.
        </p>
        <p style="color:#6b7280; line-height:1.85; font-size:0.97rem;">
          Interest is compounded and credited monthly, so your money works harder every single day. The $25 monthly fee is automatically waived when you maintain a $10,000 minimum daily balance.
        </p>
        <div class="mt-4 p-4" style="background:#f8f7ff; border-radius:14px; border-left:4px solid var(--accent);">
          <div style="font-weight:700; color:var(--primary); margin-bottom:.25rem;">Minimum to Open</div>
          <div style="font-size:2rem; font-family:'Playfair Display',serif; font-weight:700; color:var(--accent);">$50</div>
          <div style="font-size:.85rem; color:#6b7280; margin-top:.25rem;">No complex requirements to get started</div>
        </div>
      </div>

      <!-- Right: Feature List -->
      <div class="col-lg-6">
        <div style="background:#fff; border:1.5px solid #e5e7eb; border-radius:18px; padding:2rem;">
          <h5 style="font-weight:700; color:var(--primary); margin-bottom:1.25rem;">What's Included</h5>
          <ul class="feature-list">
            <li>Tiered interest — larger balances earn higher rates</li>
            <li>Interest compounded and credited monthly</li>
            <li>$25 monthly fee waived with $10,000 minimum daily balance</li>
            <li>Free online banking — anytime, anywhere</li>
            <li>Free mobile banking app</li>
            <li>Free online statements — go paperless</li>
            <li>Free Visa debit card</li>
            <li>Free online check image access</li>
            <li>Unlimited check writing — no per-check fees</li>
            <li>$50 minimum deposit to open</li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Benefits Cards -->
<section style="padding: 0 0 5rem; background:#f8f7ff;">
  <div class="container" style="padding-top:4rem;">
    <div class="text-center mb-4">
      <span class="section-badge">Why Choose Us</span>
      <h2 style="font-size:1.9rem; font-weight:700; color:var(--primary); margin-top:.5rem;">Built for Your Financial Growth</h2>
    </div>
    <div class="row g-4">
      <?php
      $cards = [
        ['bi-graph-up-arrow','#ede9fe','#7c3aed','Tiered Interest','Earn more as your balance grows. Our interest tiers reward discipline and smart saving.'],
        ['bi-phone-fill','#dcfce7','#16a34a','Mobile Access','Bank from anywhere with our secure mobile app — check balances, pay bills, transfer funds.'],
        ['bi-shield-check-fill','#dbeafe','#2563eb','FDIC Insured','Your deposits are federally insured up to $250,000. Your money is always protected.'],
        ['bi-infinity','#fff7ed','#ea580c','Unlimited Checks','Write as many checks as you need — no per-transaction fees, ever.'],
      ];
      foreach ($cards as $c): ?>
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
    <h2>Ready to Open Your Ultimate Checking Account?</h2>
    <p>Join thousands of customers who earn more from their checking account every month.</p>
    <div class="d-flex gap-3 justify-content-center flex-wrap">
      <a href="/register.php" class="btn-gold">Get Started Today</a>
      <a href="/p/contact.php" class="btn-outline-light-custom">Ask a Question</a>
    </div>
  </div>
</div>

<?php require_once '../includes/footer.php'; ?>
