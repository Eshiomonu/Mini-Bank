<?php
$page_title  = 'Lost or Stolen Cards';
$active_page = 'services';
require_once '../includes/header.php';
?>
<div class="page-hero">
  <div class="container">
    <nav aria-label="breadcrumb" class="mb-3">
      <ol class="breadcrumb mb-0" style="font-size:.84rem;">
        <li class="breadcrumb-item"><a href="/index.php">Home</a></li>
        <li class="breadcrumb-item"><a href="#">Services</a></li>
        <li class="breadcrumb-item active">Lost or Stolen Cards</li>
      </ol>
    </nav>
    <h1>Lost or Stolen Cards</h1>
    <p>Lost your debit card? Act fast. We make it easy to freeze, report, and replace your card so your account stays protected.</p>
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
        <h2 style="font-size:1.9rem;font-weight:700;color:var(--primary);margin-bottom:1rem;">Lost or Stolen Cards</h2>
        <p style="color:#6b7280;line-height:1.85;">If your debit card is lost or stolen, contact us immediately at 1-800-STD-CHART or log into Online Banking to instantly freeze your card. We'll issue a replacement card and mail it to your address on file within 3–5 business days. Expedited delivery is available upon request. In the meantime, you can continue to make purchases using your Online Banking virtual card or mobile wallet.</p>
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
