<?php
$page_title  = 'Wire Transfers';
$active_page = 'services';
require_once '../includes/header.php';
?>
<div class="page-hero">
  <div class="container">
    <nav aria-label="breadcrumb" class="mb-3">
      <ol class="breadcrumb mb-0" style="font-size:.84rem;">
        <li class="breadcrumb-item"><a href="/index.php">Home</a></li>
        <li class="breadcrumb-item"><a href="#">Services</a></li>
        <li class="breadcrumb-item active">Wire Transfers</li>
      </ol>
    </nav>
    <h1>Wire Transfers</h1>
    <p>Send and receive funds domestically or internationally with speed, security, and full transparency on fees.</p>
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
        <span class="section-badge">Services</span>
        <h2 style="font-size:1.9rem;font-weight:700;color:var(--primary);margin-bottom:1rem;">Wire Transfers</h2>
        <p style="color:#6b7280;line-height:1.85;">Our wire transfer service supports both domestic (ACH and Fedwire) and international (SWIFT) transfers. Domestic wires are processed same business day when submitted before 3:00 PM EST. International transfers typically arrive within 1–3 business days depending on destination and correspondent bank processing. All fees are disclosed upfront before you confirm the transaction.</p>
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
