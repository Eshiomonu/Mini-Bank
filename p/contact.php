<?php
$page_title   = 'Contact Us';
$active_page  = 'contact';

$success_msg = '';
$error_msg   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = htmlspecialchars(trim($_POST['name']    ?? ''));
    $email   = htmlspecialchars(trim($_POST['email']   ?? ''));
    $phone   = htmlspecialchars(trim($_POST['phone']   ?? ''));
    $message = htmlspecialchars(trim($_POST['message'] ?? ''));
    $subject = htmlspecialchars(trim($_POST['subject'] ?? 'General Inquiry'));

    if (empty($name) || empty($email) || empty($message)) {
        $error_msg = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_msg = 'Please enter a valid email address.';
    } else {
        // In production: send email via mail() or SMTP
        $success_msg = "Thank you, {$name}! Your message has been received. We'll be in touch within 1–2 business days.";
    }
}

require_once '../includes/header.php';
?>

<!-- Hero -->
<div class="page-hero">
  <div class="container">
    <nav aria-label="breadcrumb" class="mb-3">
      <ol class="breadcrumb mb-0" style="font-size:.84rem;">
        <li class="breadcrumb-item"><a href="/index.php">Home</a></li>
        <li class="breadcrumb-item active">Contact Us</li>
      </ol>
    </nav>
    <h1>Get In <span style="color:var(--gold);">Touch</span></h1>
    <p>Have a question, need help with your account, or want to speak with a banking advisor? We're here for you — reach out any time.</p>
  </div>
</div>

<!-- Contact Info Cards -->
<section style="padding:4rem 0; background:#f8f7ff;">
  <div class="container">
    <div class="row g-4">
      <?php foreach ([
        ['bi-geo-alt-fill','#dbeafe','#2563eb','Our Office','Office No. 47c, 163 Old Chester Road, Birkenhead, United Kingdom, CH63 8NE'],
        ['bi-envelope-fill','#dcfce7','#16a34a','Email Us','support@standardcharteredbnks.com','mailto:support@standardcharteredbnks.com'],
        ['bi-telephone-fill','#fff7ed','#ea580c','Call Us','1-800-STD-CHART<br><span style="font-size:.8rem;color:#9ca3af;">Mon–Sat 8:00 – 17:00</span>'],
        ['bi-clock-fill','#fef9c3','#ca8a04','Office Hours','Monday to Friday: 8AM – 6PM EST<br>Saturday: 9AM – 1PM EST'],
      ] as $ci): ?>
      <div class="col-md-6 col-lg-3">
        <div class="info-card text-center">
          <div class="ic-icon mx-auto" style="background:<?= $ci[1] ?>;">
            <i class="bi <?= $ci[0] ?>" style="color:<?= $ci[2] ?>;"></i>
          </div>
          <h5><?= $ci[3] ?></h5>
          <p>
            <?php if (!empty($ci[5])): ?>
            <a href="<?= $ci[5] ?>" style="color:var(--accent); text-decoration:none;"><?= $ci[4] ?></a>
            <?php else: ?>
            <?= $ci[4] ?>
            <?php endif; ?>
          </p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Map + Form -->
<section class="content-section">
  <div class="container">
    <div class="row g-5">

      <!-- Map -->
      <div class="col-lg-6">
        <h2 style="font-size:1.6rem; font-weight:700; color:var(--primary); margin-bottom:1.5rem;">Find Our Office</h2>
        <div style="border-radius:16px; overflow:hidden; border:1.5px solid #e5e7eb; box-shadow:0 4px 20px rgba(0,0,0,.08);">
          <iframe
            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d2689.961936781822!2d-122.34013238480624!3d47.60742979591455!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x54906ab3cbba9c83%3A0x548849e16a192f92!2s1301%202nd%20Ave%20%232600%2C%20Seattle%2C%20WA%2098101%2C%20USA!5e0!3m2!1sen!2sng!4v1626796438815!5m2!1sen!2sng"
            width="100%" height="380" style="border:0; display:block;" allowfullscreen loading="lazy">
          </iframe>
        </div>
        <div class="mt-4 p-4" style="background:#f8f7ff; border-radius:14px;">
          <h6 style="font-weight:700; color:var(--primary); margin-bottom:.75rem;"><i class="bi bi-info-circle-fill me-2" style="color:var(--accent);"></i>Before You Visit</h6>
          <p style="font-size:.88rem; color:#6b7280; margin:0; line-height:1.8;">Please bring a valid government-issued photo ID for in-branch services. Appointments are recommended for account openings and loan consultations.</p>
        </div>
      </div>

      <!-- Form -->
      <div class="col-lg-6">
        <h2 style="font-size:1.6rem; font-weight:700; color:var(--primary); margin-bottom:.5rem;">Send Us a Message</h2>
        <p style="color:#6b7280; margin-bottom:1.5rem; font-size:.92rem;">We're always here to help — fill out the form and we'll respond within 1–2 business days.</p>

        <?php if ($success_msg): ?>
        <div style="background:#dcfce7; border:1.5px solid #a7f3d0; border-radius:12px; padding:1.2rem 1.5rem; margin-bottom:1.5rem; display:flex; align-items:center; gap:.75rem;">
          <i class="bi bi-check-circle-fill" style="color:#16a34a; font-size:1.3rem; flex-shrink:0;"></i>
          <span style="font-weight:600; color:#15803d;"><?= $success_msg ?></span>
        </div>
        <?php endif; ?>
        <?php if ($error_msg): ?>
        <div class="alert alert-danger border-0 rounded-3 mb-3"><?= htmlspecialchars($error_msg) ?></div>
        <?php endif; ?>

        <div style="background:#fff; border:1.5px solid #e5e7eb; border-radius:18px; padding:2rem;">
          <form method="POST" action="">
            <div class="row g-3">
              <div class="col-md-6">
                <label style="font-weight:600; font-size:.84rem; color:#475569; margin-bottom:.3rem; display:block;">Full Name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" placeholder="Your full name"
                  value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required
                  style="border:1.5px solid #e2e8f0; border-radius:9px; padding:.65rem .9rem;">
              </div>
              <div class="col-md-6">
                <label style="font-weight:600; font-size:.84rem; color:#475569; margin-bottom:.3rem; display:block;">Email Address <span class="text-danger">*</span></label>
                <input type="email" name="email" class="form-control" placeholder="your@email.com"
                  value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required
                  style="border:1.5px solid #e2e8f0; border-radius:9px; padding:.65rem .9rem;">
              </div>
              <div class="col-md-6">
                <label style="font-weight:600; font-size:.84rem; color:#475569; margin-bottom:.3rem; display:block;">Phone Number</label>
                <input type="tel" name="phone" class="form-control" placeholder="+1 (555) 000-0000"
                  value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                  style="border:1.5px solid #e2e8f0; border-radius:9px; padding:.65rem .9rem;">
              </div>
              <div class="col-md-6">
                <label style="font-weight:600; font-size:.84rem; color:#475569; margin-bottom:.3rem; display:block;">Subject</label>
                <select name="subject" class="form-select" style="border:1.5px solid #e2e8f0; border-radius:9px; padding:.65rem .9rem; font-size:.88rem;">
                  <option value="General Inquiry">General Inquiry</option>
                  <option value="Account Opening">Account Opening</option>
                  <option value="Loan Application">Loan Application</option>
                  <option value="Technical Support">Technical Support</option>
                  <option value="Wire Transfer">Wire Transfer</option>
                  <option value="Other">Other</option>
                </select>
              </div>
              <div class="col-12">
                <label style="font-weight:600; font-size:.84rem; color:#475569; margin-bottom:.3rem; display:block;">Message <span class="text-danger">*</span></label>
                <textarea name="message" class="form-control" rows="5" placeholder="How can we help you today?"
                  required style="border:1.5px solid #e2e8f0; border-radius:9px; padding:.65rem .9rem; resize:vertical;"><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
              </div>
              <div class="col-12">
                <button type="submit" class="btn-gold w-100" style="display:block; text-align:center; padding:.85rem;">
                  <i class="bi bi-send-fill me-2"></i>Send Message
                </button>
              </div>
            </div>
          </form>
        </div>
      </div>

    </div>
  </div>
</section>

<!-- CTA -->
<div class="cta-strip">
  <div class="container">
    <h2>Ready to Open an Account?</h2>
    <p>Join thousands of satisfied customers and start your banking journey today.</p>
    <div class="d-flex gap-3 justify-content-center flex-wrap">
      <a href="/register.php" class="btn-gold">Open an Account</a>
      <a href="/login.php" class="btn-outline-light-custom">Sign In to Online Banking</a>
    </div>
  </div>
</div>

<?php require_once '../includes/footer.php'; ?>
