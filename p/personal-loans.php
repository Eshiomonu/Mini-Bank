<?php
$page_title  = 'Personal Loans';
$active_page = 'loans';
require_once '../includes/header.php';
?>
<div class="page-hero">
  <div class="container">
    <nav aria-label="breadcrumb" class="mb-3">
      <ol class="breadcrumb mb-0" style="font-size:.84rem;">
        <li class="breadcrumb-item"><a href="/index.php">Home</a></li>
        <li class="breadcrumb-item"><a href="#">Loans</a></li>
        <li class="breadcrumb-item active">Personal Loans</li>
      </ol>
    </nav>
    <h1>Personal Loans</h1>
    <p>Fund life's big moments — from home improvements to debt consolidation — with competitive fixed-rate personal loans.</p>
    <div class="d-flex flex-wrap gap-3 mt-4">
      <a href="/register.php" class="btn-gold">Get Started</a>
      <a href="/p/contact.php" class="btn-outline-light-custom">Talk to an Advisor</a>
    </div>
  </div>
</div>
<section class="content-section">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-8">
        <span class="section-badge">Loans</span>
        <h2 style="font-size:1.9rem;font-weight:700;color:var(--primary);margin-bottom:1rem;">Personal Loans</h2>
        <p style="color:#6b7280;line-height:1.85;">Standard Chartered personal loans offer fixed monthly payments, no collateral required, and funds deposited as quickly as the next business day upon approval. Whether you're consolidating high-interest debt, covering unexpected expenses, or making a major purchase, our flexible terms from 12 to 60 months let you choose a repayment schedule that works for your budget.</p>
      </div>
      <div class="col-lg-4">
        <div style="background:#f8f7ff;border-radius:16px;padding:1.75rem;">
          <h5 style="font-weight:700;color:var(--primary);margin-bottom:1rem;">Need Help?</h5>
          <p style="font-size:.9rem;color:#6b7280;margin-bottom:1.25rem;">Our banking specialists are ready to answer any questions you have.</p>
          <a href="/p/contact.php" class="btn-gold d-block text-center">Contact Us</a>
        </div>
      </div>
    </div>
  </div>
</section>
<div class="cta-strip">
  <div class="container">
    <h2>Ready to Get Started?</h2>
    <p>Open an account today and experience banking built around you.</p>
    <a href="/register.php" class="btn-gold">Open an Account</a>
  </div>
</div>
<?php require_once '../includes/footer.php'; ?>
