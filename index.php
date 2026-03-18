<?php
$page_title = 'Home';
require_once 'includes/db.php';
require_once 'includes/header.php';
?>

<style>
    /* Hero Section */
    .hero-section {
        background: linear-gradient(135deg, var(--primary) 0%, #2D2870 50%, #1a1840 100%);
        min-height: 620px;
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
    }

    .hero-section::before {
        content: '';
        position: absolute;
        top: -50%; right: -20%;
        width: 700px; height: 700px;
        background: radial-gradient(circle, rgba(79,70,229,0.3) 0%, transparent 70%);
        border-radius: 50%;
    }

    .hero-section::after {
        content: '';
        position: absolute;
        bottom: -30%; left: -10%;
        width: 500px; height: 500px;
        background: radial-gradient(circle, rgba(245,158,11,0.15) 0%, transparent 70%);
        border-radius: 50%;
    }

    .hero-badge {
        display: inline-block;
        background: rgba(245,158,11,0.15);
        border: 1px solid rgba(245,158,11,0.4);
        color: var(--gold);
        padding: 0.4rem 1.2rem;
        border-radius: 50px;
        font-size: 0.82rem;
        font-weight: 600;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        margin-bottom: 1.5rem;
    }

    .hero-title {
        font-size: clamp(2.5rem, 5vw, 4rem);
        font-weight: 700;
        color: #fff;
        line-height: 1.15;
        margin-bottom: 1.5rem;
    }

    .hero-title span { color: var(--gold); }

    .hero-subtitle {
        color: rgba(255,255,255,0.7);
        font-size: 1.1rem;
        line-height: 1.8;
        max-width: 550px;
        margin-bottom: 2.5rem;
    }

    .btn-hero-primary {
        background: var(--gold);
        color: var(--primary);
        font-weight: 700;
        padding: 0.9rem 2.2rem;
        border-radius: 8px;
        border: none;
        font-size: 1rem;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        transition: all 0.3s;
        box-shadow: 0 4px 20px rgba(245,158,11,0.4);
    }

    .btn-hero-primary:hover {
        background: #d97706;
        color: var(--primary);
        transform: translateY(-2px);
        box-shadow: 0 8px 30px rgba(245,158,11,0.5);
    }

    .btn-hero-secondary {
        background: transparent;
        color: rgba(255,255,255,0.85);
        font-weight: 600;
        padding: 0.9rem 2rem;
        border-radius: 8px;
        border: 1px solid rgba(255,255,255,0.3);
        font-size: 1rem;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        transition: all 0.3s;
        margin-left: 1rem;
    }

    .btn-hero-secondary:hover {
        background: rgba(255,255,255,0.1);
        color: #fff;
    }

    /* Stats Cards */
    .stats-row {
        background: #fff;
        margin-top: -60px;
        position: relative;
        z-index: 10;
        border-radius: 16px;
        box-shadow: 0 20px 60px rgba(31,27,68,0.12);
        padding: 2rem;
        margin-left: 1rem;
        margin-right: 1rem;
    }

    .stat-item { text-align: center; }
    .stat-item .number {
        font-family: 'Playfair Display', serif;
        font-size: 2.2rem;
        font-weight: 700;
        color: var(--primary);
    }
    .stat-item .label {
        color: #6b7280;
        font-size: 0.88rem;
        font-weight: 500;
    }
    .stat-divider {
        border-left: 1px solid #e5e7eb;
    }

    /* CTA Banner */
    .cta-banner {
        background: linear-gradient(90deg, var(--accent), var(--primary));
        padding: 3rem;
        border-radius: 16px;
        color: #fff;
    }

    /* About Section */
    .section-label {
        font-size: 0.8rem;
        font-weight: 700;
        letter-spacing: 0.15em;
        text-transform: uppercase;
        color: var(--accent);
        margin-bottom: 0.5rem;
    }

    /* Service Cards */
    .service-card {
        border: 1px solid #e5e7eb;
        border-radius: 16px;
        padding: 2rem;
        transition: all 0.3s;
        background: #fff;
        height: 100%;
    }

    .service-card:hover {
        border-color: var(--accent);
        transform: translateY(-6px);
        box-shadow: 0 20px 40px rgba(79,70,229,0.12);
    }

    .service-icon {
        width: 60px; height: 60px;
        background: var(--light-bg);
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.6rem;
        color: var(--accent);
        margin-bottom: 1.2rem;
    }

    /* Values Section */
    .values-section { background: var(--light-bg); }

    .value-chip {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 0.6rem 1.2rem;
        font-weight: 600;
        font-size: 0.9rem;
        color: var(--primary);
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    /* Features */
    .feature-item { display: flex; gap: 1rem; margin-bottom: 1.5rem; }
    .feature-icon {
        width: 44px; height: 44px; flex-shrink: 0;
        background: rgba(79,70,229,0.1);
        border-radius: 10px;
        display: flex; align-items: center; justify-content: center;
        color: var(--accent); font-size: 1.2rem;
    }
</style>

<!-- Hero Section -->
<div class="hero-section">
    <div class="container position-relative" style="z-index:2;">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <div class="hero-badge">
                    <i class="bi bi-shield-check me-1"></i> FDIC Insured &bull; Est. 2010
                </div>
                <h1 class="hero-title">
                    Offering <span>Financial Inclusion</span> for All
                </h1>
                <p class="hero-subtitle">
                    Standard Chartered Bank continues to offer diverse financial products through our many product lines — serving individuals, farmers, businesses, and industries.
                </p>
                <div>
                    <a href="/register.php" class="btn-hero-primary">
                        <i class="bi bi-person-plus-fill"></i> Open Account Now
                    </a>
                    <a href="/login.php" class="btn-hero-secondary">
                        <i class="bi bi-box-arrow-in-right"></i> Sign In
                    </a>
                </div>
            </div>
            <div class="col-lg-5 d-none d-lg-block text-center">
                <div style="background:rgba(255,255,255,0.06); backdrop-filter:blur(10px); border:1px solid rgba(255,255,255,0.15); border-radius:20px; padding:2rem;">
                    <div class="text-warning mb-3" style="font-size:0.8rem; font-weight:600; letter-spacing:0.1em; text-transform:uppercase;">Your Financial Dashboard</div>
                    <div style="background:rgba(255,255,255,0.08); border-radius:12px; padding:1.5rem; margin-bottom:1rem;">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span style="color:rgba(255,255,255,0.6); font-size:0.85rem;">Account Balance</span>
                            <i class="bi bi-eye text-warning"></i>
                        </div>
                        <div style="font-family:'Playfair Display',serif; font-size:2.5rem; color:#fff; font-weight:700;">$24,850<span style="font-size:1.2rem;">.00</span></div>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <div style="background:rgba(245,158,11,0.15); border:1px solid rgba(245,158,11,0.3); border-radius:10px; padding:1rem; text-align:center;">
                                <i class="bi bi-arrow-down-circle-fill text-warning mb-1 d-block fs-5"></i>
                                <div style="color:rgba(255,255,255,0.7); font-size:0.8rem;">Deposit</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div style="background:rgba(79,70,229,0.2); border:1px solid rgba(79,70,229,0.3); border-radius:10px; padding:1rem; text-align:center;">
                                <i class="bi bi-arrow-up-circle-fill text-info mb-1 d-block fs-5"></i>
                                <div style="color:rgba(255,255,255,0.7); font-size:0.8rem;">Transfer</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Stats Row -->
<div class="container">
    <div class="stats-row">
        <div class="row g-3">
            <div class="col-6 col-md-3 stat-item">
                <div class="number">15K+</div>
                <div class="label">Happy Customers</div>
            </div>
            <div class="col-6 col-md-3 stat-item stat-divider">
                <div class="number">$2B+</div>
                <div class="label">Assets Managed</div>
            </div>
            <div class="col-6 col-md-3 stat-item stat-divider">
                <div class="number">15+</div>
                <div class="label">Years Experience</div>
            </div>
            <div class="col-6 col-md-3 stat-item stat-divider">
                <div class="number">99.9%</div>
                <div class="label">Uptime Guarantee</div>
            </div>
        </div>
    </div>
</div>

<!-- CTA Banner -->
<section class="py-5">
    <div class="container">
        <div class="cta-banner">
            <div class="row align-items-center g-3">
                <div class="col-lg-8">
                    <h3 style="font-family:'Playfair Display',serif; margin:0; font-size:1.8rem;">
                        For Enquiries Or Support — <span style="color:var(--gold);">Send an Email!</span>
                    </h3>
                    <p class="mb-0 mt-2" style="color:rgba(255,255,255,0.75);">We provide dedicated support 24/7 for any of your questions</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="mailto:support@standardcharteredbnks.com" class="btn btn-warning btn-lg fw-bold" style="color:var(--primary);">
                        <i class="bi bi-envelope-fill me-2"></i>Email Us
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- About Section -->
<section class="py-5">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div style="background:linear-gradient(135deg, var(--primary), var(--accent)); border-radius:20px; padding:3rem; color:#fff; position:relative; overflow:hidden;">
                    <div style="position:absolute;top:-30px;right:-30px;width:150px;height:150px;background:rgba(255,255,255,0.05);border-radius:50%;"></div>
                    <div class="section-label" style="color:var(--gold);">About Us</div>
                    <h2 style="font-size:2.5rem; margin-bottom:1.5rem; color:#fff;">Standard Chartered Bank</h2>
                    <p style="color:rgba(255,255,255,0.75); line-height:1.9;">
                        Standard Chartered Bank continues to serve the financial needs of individuals, farmers, businesses, and industries by offering traditional banking products, as well as online, mobile and telephone banking.
                    </p>
                    <div class="mt-4 pt-3" style="border-top:1px solid rgba(255,255,255,0.15);">
                        <div class="row g-3">
                            <div class="col-6">
                                <div style="color:var(--gold); font-family:'Playfair Display',serif; font-size:1.8rem; font-weight:700;">FDIC</div>
                                <div style="color:rgba(255,255,255,0.65); font-size:0.85rem;">Insured Institution</div>
                            </div>
                            <div class="col-6">
                                <div style="color:var(--gold); font-family:'Playfair Display',serif; font-size:1.8rem; font-weight:700;">256-bit</div>
                                <div style="color:rgba(255,255,255,0.65); font-size:0.85rem;">SSL Encryption</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="section-label">Why Choose Us</div>
                <h2 style="font-size:2rem; margin-bottom:1.5rem;">Your Success Means <span style="color:var(--accent);">a Lot to Us</span></h2>
                <div class="feature-item">
                    <div class="feature-icon"><i class="bi bi-eye-fill"></i></div>
                    <div>
                        <h6 class="fw-bold mb-1">Our Vision</h6>
                        <p class="mb-0 text-muted" style="font-size:0.9rem; line-height:1.7;">To be a leading bank in the world, supporting the development of small businesses and financial inclusion around the world.</p>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon"><i class="bi bi-bullseye"></i></div>
                    <div>
                        <h6 class="fw-bold mb-1">Our Mission</h6>
                        <p class="mb-0 text-muted" style="font-size:0.9rem; line-height:1.7;">To contribute to the sustainable development of the international banking sector by providing responsible financial services and solutions to households and enterprises.</p>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon"><i class="bi bi-shield-check-fill"></i></div>
                    <div>
                        <h6 class="fw-bold mb-1">Security First</h6>
                        <p class="mb-0 text-muted" style="font-size:0.9rem; line-height:1.7;">Your funds are protected with bank-grade 256-bit SSL encryption and multi-factor authentication on every transaction.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Services Section -->
<section class="py-5" style="background:#f9fafb;">
    <div class="container">
        <div class="text-center mb-5">
            <div class="section-label">Our Services</div>
            <h2 style="font-size:2.2rem;">Best Solutions for <span style="color:var(--accent);">Your Business</span></h2>
        </div>
        <div class="row g-4">
            <div class="col-lg-3 col-md-6">
                <div class="service-card">
                    <div class="service-icon"><i class="bi bi-shield-lock-fill"></i></div>
                    <h5 class="fw-bold mb-2">Secure Transactions</h5>
                    <p class="text-muted mb-0" style="font-size:0.9rem; line-height:1.7;">Very secured and supervised means to save, invest and transfer your funds at full guarantee.</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="service-card">
                    <div class="service-icon"><i class="bi bi-house-fill"></i></div>
                    <h5 class="fw-bold mb-2">Real Estate</h5>
                    <p class="text-muted mb-0" style="font-size:0.9rem; line-height:1.7;">Invest in Real Estate — the fastest and largest income generator. We give you a superior and unique edge.</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="service-card">
                    <div class="service-icon"><i class="bi bi-currency-bitcoin"></i></div>
                    <h5 class="fw-bold mb-2">Digital Assets</h5>
                    <p class="text-muted mb-0" style="font-size:0.9rem; line-height:1.7;">Digital assets like Bitcoin are an emerging asset class. Our digital asset fund offers investors broad exposure.</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="service-card">
                    <div class="service-icon"><i class="bi bi-cash-coin"></i></div>
                    <h5 class="fw-bold mb-2">Quick Loans</h5>
                    <p class="text-muted mb-0" style="font-size:0.9rem; line-height:1.7;">Great loan offers to help meet your needs with very low interest rates — available to everyone regardless of status.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Values Section -->
<section class="py-5 values-section">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-5">
                <div class="section-label">Our Core Values</div>
                <h2 style="font-size:2rem; margin-bottom:1.5rem;">What We <span style="color:var(--accent);">Stand For</span></h2>
                <p class="text-muted" style="line-height:1.9;">The mission of Standard Chartered Bank is to contribute to the sustainable development of the international banking sector. Below are the values that drive everything we do.</p>
            </div>
            <div class="col-lg-7">
                <div class="d-flex flex-wrap gap-3">
                    <?php
                    $values = [
                        ['bi-patch-check-fill', 'Integrity & Honesty'],
                        ['bi-heart-fill', 'Loyalty'],
                        ['bi-people-fill', 'Teamwork'],
                        ['bi-house-heart-fill', 'Community'],
                        ['bi-person-check-fill', 'Accountability'],
                        ['bi-star-fill', 'Excellence'],
                        ['bi-lock-fill', 'Confidentiality'],
                        ['bi-handshake-fill', 'Relationship'],
                    ];
                    foreach ($values as $v): ?>
                    <div class="value-chip">
                        <i class="bi <?= $v[0] ?> text-primary"></i> <?= $v[1] ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Open Account CTA -->
<section class="py-5">
    <div class="container">
        <div class="text-center" style="max-width:600px; margin:0 auto;">
            <div class="section-label">Get Started Today</div>
            <h2 style="font-size:2.2rem; margin-bottom:1rem;">Ready to Join <span style="color:var(--accent);">Standard Chartered Bank?</span></h2>
            <p class="text-muted mb-4">Open your account in minutes. No hidden fees, no complicated forms — just straightforward banking.</p>
            <a href="/register.php" class="btn btn-primary btn-lg me-3 px-4 fw-bold" style="background:var(--primary); border-color:var(--primary);">
                <i class="bi bi-person-plus-fill me-2"></i>Open Account
            </a>
            <a href="/login.php" class="btn btn-outline-secondary btn-lg px-4 fw-bold">
                <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
            </a>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
