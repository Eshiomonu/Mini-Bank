<?php
// includes/header.php - Reusable public header
$page_title = $page_title ?? 'Standard Chartered Bank';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - Standard Charter</title>
    <link rel="icon" href="/assets/img/favicon.png" type="image/x-icon">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #1F1B44;
            --accent: #4F46E5;
            --gold: #F59E0B;
            --light-bg: #F8F7FF;
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'DM Sans', sans-serif;
            color: var(--primary);
            background: #fff;
        }

        h1, h2, h3, h4, h5 {
            font-family: 'Playfair Display', serif;
        }

        /* ---- NAVBAR ---- */
        .main-navbar {
            background: var(--primary);
            padding: 0;
            position: sticky;
            top: 0;
            z-index: 1050;
            box-shadow: 0 2px 20px rgba(0,0,0,0.3);
        }

        .navbar-brand img {
            height: 50px;
        }

        .main-navbar .nav-link {
            color: rgba(255,255,255,0.85) !important;
            font-weight: 500;
            font-size: 0.92rem;
            padding: 1.2rem 1rem !important;
            letter-spacing: 0.02em;
            transition: color 0.2s;
            position: relative;
        }

        .main-navbar .nav-link:hover,
        .main-navbar .nav-link.active {
            color: var(--gold) !important;
        }

        .main-navbar .nav-link::after {
            content: '';
            position: absolute;
            bottom: 0; left: 50%; right: 50%;
            height: 2px;
            background: var(--gold);
            transition: left 0.3s, right 0.3s;
        }

        .main-navbar .nav-link:hover::after {
            left: 1rem; right: 1rem;
        }

        .navbar-toggler {
            border-color: rgba(255,255,255,0.3);
        }

        .navbar-toggler-icon {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba%28255, 255, 255, 0.75%29' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
        }

        .btn-signin {
            background: var(--gold);
            color: var(--primary) !important;
            font-weight: 700;
            border-radius: 6px;
            padding: 0.5rem 1.4rem !important;
            margin-left: 0.5rem;
            transition: all 0.2s;
        }

        .btn-signin:hover {
            background: #d97706;
            transform: translateY(-1px);
        }

        .dropdown-menu {
            background: var(--primary);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 8px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }

        .dropdown-item {
            color: rgba(255,255,255,0.8) !important;
            font-size: 0.9rem;
            padding: 0.6rem 1.2rem;
            transition: all 0.2s;
        }

        .dropdown-item:hover {
            background: rgba(255,255,255,0.1);
            color: var(--gold) !important;
        }

        /* Top bar */
        .top-bar {
            background: rgba(255,255,255,0.05);
            border-bottom: 1px solid rgba(255,255,255,0.1);
            padding: 0.4rem 0;
            font-size: 0.82rem;
            color: rgba(255,255,255,0.7);
        }

        .top-bar a {
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            transition: color 0.2s;
        }

        .top-bar a:hover { color: var(--gold); }

        /* Page hero */
        .page-hero {
            background: var(--primary);
            padding: 5rem 0 4rem;
            position: relative;
            overflow: hidden;
        }
        .page-hero::before {
            content: '';
            position: absolute; inset: 0;
            background: url('https://images.pexels.com/photos/259200/pexels-photo-259200.jpeg?auto=compress&cs=tinysrgb&w=1600') center/cover no-repeat;
            opacity: 0.12;
        }
        .page-hero .container { position: relative; z-index: 1; }
        .page-hero h1 { font-family: 'Playfair Display', serif; font-size: clamp(2rem, 5vw, 3rem); font-weight: 700; color: #fff; margin-bottom: 1rem; }
        .page-hero p  { color: rgba(255,255,255,0.75); font-size: 1.05rem; max-width: 620px; line-height: 1.8; }
        .breadcrumb-item + .breadcrumb-item::before { color: rgba(255,255,255,0.4); }
        .breadcrumb-item a { color: var(--gold); text-decoration: none; }
        .breadcrumb-item.active { color: rgba(255,255,255,0.6); }

        /* Feature list */
        .feature-list { list-style: none; padding: 0; margin: 0; }
        .feature-list li {
            display: flex; align-items: flex-start; gap: 0.85rem;
            padding: 0.85rem 0; border-bottom: 1px solid #f1f5f9;
            font-size: 0.95rem; color: #374151;
        }
        .feature-list li:last-child { border-bottom: none; }
        .feature-list li::before {
            content: '';
            width: 22px; height: 22px; border-radius: 50%;
            background: #dcfce7; flex-shrink: 0; margin-top: 1px;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 16 16'%3E%3Cpath fill='%2316a34a' d='M13.854 3.646a.5.5 0 0 1 0 .708l-7 7a.5.5 0 0 1-.708 0l-3.5-3.5a.5.5 0 1 1 .708-.708L6.5 10.293l6.646-6.647a.5.5 0 0 1 .708 0z'/%3E%3C/svg%3E");
            background-repeat: no-repeat; background-position: center;
        }

        /* Content section */
        .content-section { padding: 5rem 0; }
        .section-badge {
            display: inline-block; background: #ede9fe; color: #6d28d9;
            font-size: 0.75rem; font-weight: 700; letter-spacing: 0.1em;
            text-transform: uppercase; padding: 0.3rem 0.9rem; border-radius: 50px;
            margin-bottom: 1rem;
        }
        .info-card {
            background: #fff; border: 1.5px solid #e5e7eb; border-radius: 16px;
            padding: 1.75rem; height: 100%;
            transition: all 0.25s;
        }
        .info-card:hover { border-color: var(--accent); box-shadow: 0 8px 30px rgba(79,70,229,0.1); transform: translateY(-4px); }
        .info-card .ic-icon {
            width: 52px; height: 52px; border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.4rem; margin-bottom: 1rem;
        }
        .info-card h5 { font-size: 1rem; font-weight: 700; color: var(--primary); margin-bottom: 0.5rem; }
        .info-card p  { font-size: 0.88rem; color: #6b7280; margin: 0; line-height: 1.7; }

        /* CTA strip */
        .cta-strip {
            background: linear-gradient(135deg, var(--primary) 0%, #2D2870 100%);
            padding: 4rem 0; text-align: center;
        }
        .cta-strip h2 { font-family: 'Playfair Display', serif; color: #fff; margin-bottom: 0.75rem; }
        .cta-strip p  { color: rgba(255,255,255,0.7); margin-bottom: 1.5rem; }
        .btn-gold { background: var(--gold); color: var(--primary); font-weight: 700; border: none; border-radius: 8px; padding: 0.75rem 2rem; font-size: 0.95rem; transition: all 0.2s; text-decoration: none; display: inline-block; }
        .btn-gold:hover { background: #d97706; color: var(--primary); transform: translateY(-2px); box-shadow: 0 8px 20px rgba(245,158,11,0.35); }
        .btn-outline-light-custom { border: 2px solid rgba(255,255,255,0.4); color: #fff; border-radius: 8px; padding: 0.75rem 2rem; font-size: 0.95rem; font-weight: 600; background: transparent; text-decoration: none; display: inline-block; transition: all 0.2s; }
        .btn-outline-light-custom:hover { border-color: #fff; background: rgba(255,255,255,0.1); color: #fff; }
    </style>
<?php if (!empty($page_styles)) echo $page_styles; ?>
</head>
<body>

<!-- Top Bar -->
<div class="main-navbar">
    <div class="top-bar d-none d-md-block" style="background: rgba(0,0,0,0.2);">
        <div class="container-fluid px-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <i class="bi bi-envelope-fill me-1"></i>
                    <a href="mailto:support@standardcharteredbnks.com">support@standar.com</a>
                    <span class="mx-3">|</span>
                    <i class="bi bi-shield-check-fill me-1 text-warning"></i>
                    <span>FDIC Insured &bull; Member Since 2010</span>
                </div>
                <div>
                    <a href="/login.php"><i class="bi bi-globe me-1"></i>Internet Banking</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Nav -->
    <nav class="navbar navbar-expand-lg" style="padding: 0.3rem 0;">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="/index.php">
                <span style="font-family:'Playfair Display',serif; font-size:1.5rem; font-weight:700; color:#fff;">
                    Standard <span style="color:var(--gold);">Charter</span>
                </span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav ms-auto align-items-lg-center">
                    <li class="nav-item">
                        <a class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : '' ?>" href="/index.php">Home</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Personal</a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="/p/ultimate-checking.php"><i class="bi bi-check-circle me-2"></i>Ultimate Checking</a></li>
                            <li><a class="dropdown-item" href="/p/health-savings-account.php"><i class="bi bi-heart-pulse me-2"></i>Health Savings (HSA)</a></li>
                            <li><a class="dropdown-item" href="/p/individual-retirement-account.php"><i class="bi bi-piggy-bank me-2"></i>Individual Retirement (IRA)</a></li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Business</a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="/p/overdraft-protection.php"><i class="bi bi-shield me-2"></i>Overdraft Protection</a></li>
                            <li><a class="dropdown-item" href="/p/business-essential-checking.php"><i class="bi bi-building me-2"></i>Business Essential Checking</a></li>
                            <li><a class="dropdown-item" href="/p/business-savings-account.php"><i class="bi bi-safe me-2"></i>Business Savings</a></li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Loans</a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="/p/home-mortgage-loans.php"><i class="bi bi-house me-2"></i>Home Mortgage Loans</a></li>
                            <li><a class="dropdown-item" href="/p/personal-loans.php"><i class="bi bi-person me-2"></i>Personal Loans</a></li>
                            <li><a class="dropdown-item" href="/p/working-capital-loans.php"><i class="bi bi-briefcase me-2"></i>Working Capital Loans</a></li>
                            <li><a class="dropdown-item" href="/p/investment-property-loans.php"><i class="bi bi-graph-up me-2"></i>Investment Property Loans</a></li>
                            <li><a class="dropdown-item" href="/p/commercial-real-estate-loans.php"><i class="bi bi-building-fill me-2"></i>Commercial Real Estate</a></li>
                            <li><a class="dropdown-item" href="/p/business-term-loans.php"><i class="bi bi-calendar-check me-2"></i>Business Term Loans</a></li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Services</a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="/p/online-banking.php"><i class="bi bi-laptop me-2"></i>Online Banking</a></li>
                            <li><a class="dropdown-item" href="/p/wire-transfers.php"><i class="bi bi-arrow-left-right me-2"></i>Wire Transfers</a></li>
                            <li><a class="dropdown-item" href="/p/lost-cards.php"><i class="bi bi-credit-card me-2"></i>Lost or Stolen Cards</a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'contact.php') ? 'active' : '' ?>" href="/p/contact.php">Contact</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link btn-signin" href="/login.php">
                            <i class="bi bi-lock-fill me-1"></i>SIGN IN
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/register.php" style="color:rgba(255,255,255,0.7)!important; font-size:0.85rem;">
                            Open Account
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
</div>
