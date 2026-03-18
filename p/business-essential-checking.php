<?php
$page_title  = 'Business Essential Checking';
$active_page = 'business';
require_once '../includes/header.php';
?>
<div class="page-hero">
  <div class="container">
    <nav aria-label="breadcrumb" class="mb-3">
      <ol class="breadcrumb mb-0" style="font-size:.84rem;">
        <li class="breadcrumb-item"><a href="/index.php">Home</a></li>
        <li class="breadcrumb-item"><a href="#">Business</a></li>
        <li class="breadcrumb-item active">Business Essential Checking</li>
      </ol>
    </nav>
    <h1>Business Essential Checking</h1>
    <p>Everything a growing business needs in one powerful checking account — streamlined banking with no unnecessary complexity.</p>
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
        <span class="section-badge">Business</span>
        <h2 style="font-size:1.9rem;font-weight:700;color:var(--primary);margin-bottom:1rem;">Business Essential Checking</h2>
        <p style="color:#6b7280;line-height:1.85;">Business Essential Checking is designed for businesses that demand efficiency. With competitive transaction allowances, online bill pay, free incoming wires, and seamless integration with our cash management tools, it gives your team the financial foundation to operate with confidence. Ideal for small to mid-size businesses looking for reliable, full-featured business banking.</p>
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
