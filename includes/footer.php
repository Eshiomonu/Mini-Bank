<?php
// includes/footer.php - Reusable public footer
?>

<!-- ===== FOOTER ===== -->
<footer style="background: var(--primary); color: #fff; padding: 4rem 0 0;">
    <div class="container">
        <div class="row g-4">
            <!-- Brand Column -->
            <div class="col-lg-4 col-md-6">
                <div class="mb-3">
                    <span style="font-family:'Playfair Display',serif; font-size:1.8rem; font-weight:700; color:#fff;">
                        Standard <span style="color:var(--gold);">Charter</span>
                    </span>
                </div>
                <p style="color:rgba(255,255,255,0.65); font-size:0.9rem; line-height:1.8;">
                    Serving your financial needs since 2010. We provide diverse banking solutions for individuals, businesses, and communities worldwide.
                </p>
                <div class="d-flex gap-3 mt-3">
                    <a href="#" class="text-warning fs-5"><i class="bi bi-twitter-x"></i></a>
                    <a href="#" class="text-warning fs-5"><i class="bi bi-facebook"></i></a>
                    <a href="#" class="text-warning fs-5"><i class="bi bi-instagram"></i></a>
                    <a href="#" class="text-warning fs-5"><i class="bi bi-linkedin"></i></a>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="col-lg-2 col-md-6 col-6">
                <h6 class="text-warning fw-bold mb-3 text-uppercase" style="font-size:0.8rem; letter-spacing:0.1em;">Company</h6>
                <ul class="list-unstyled" style="color:rgba(255,255,255,0.65); font-size:0.9rem;">
                    <li class="mb-2"><a href="#" class="text-decoration-none" style="color:inherit;">About Us</a></li>
                    <li class="mb-2"><a href="#" class="text-decoration-none" style="color:inherit;">Careers</a></li>
                    <li class="mb-2"><a href="#" class="text-decoration-none" style="color:inherit;">Press Room</a></li>
                    <li class="mb-2"><a href="#" class="text-decoration-none" style="color:inherit;">Investor Relations</a></li>
                    <li class="mb-2"><a href="#" class="text-decoration-none" style="color:inherit;">Contact Us</a></li>
                </ul>
            </div>

            <!-- Services -->
            <div class="col-lg-2 col-md-6 col-6">
                <h6 class="text-warning fw-bold mb-3 text-uppercase" style="font-size:0.8rem; letter-spacing:0.1em;">Services</h6>
                <ul class="list-unstyled" style="color:rgba(255,255,255,0.65); font-size:0.9rem;">
                    <li class="mb-2"><a href="#" class="text-decoration-none" style="color:inherit;">Online Banking</a></li>
                    <li class="mb-2"><a href="#" class="text-decoration-none" style="color:inherit;">Wire Transfers</a></li>
                    <li class="mb-2"><a href="#" class="text-decoration-none" style="color:inherit;">Personal Loans</a></li>
                    <li class="mb-2"><a href="#" class="text-decoration-none" style="color:inherit;">Business Accounts</a></li>
                    <li class="mb-2"><a href="#" class="text-decoration-none" style="color:inherit;">Investments</a></li>
                </ul>
            </div>

            <!-- Contact -->
            <div class="col-lg-4 col-md-6">
                <h6 class="text-warning fw-bold mb-3 text-uppercase" style="font-size:0.8rem; letter-spacing:0.1em;">Get In Touch</h6>
                <ul class="list-unstyled" style="color:rgba(255,255,255,0.65); font-size:0.9rem;">
                    <li class="mb-2">
                        <i class="bi bi-envelope-fill text-warning me-2"></i>
                        <a href="mailto:support@standardcharteredbnks.com" class="text-decoration-none" style="color:inherit;">support@standardcharter.com</a>
                    </li>
                    <li class="mb-2">
                        <i class="bi bi-telephone-fill text-warning me-2"></i>
                        <span>1-800-STD-CHART</span>
                    </li>
                    <li class="mb-2">
                        <i class="bi bi-geo-alt-fill text-warning me-2"></i>
                        <span>1301 2nd Ave, Suite 2600, Seattle, WA 98101</span>
                    </li>
                    <li class="mt-3">
                        <i class="bi bi-clock-fill text-warning me-2"></i>
                        <span>Mon-Fri: 8AM - 6PM EST</span>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Divider -->
        <hr style="border-color:rgba(255,255,255,0.1); margin-top:3rem;">

        <!-- Footer Bottom -->
        <div class="row align-items-center py-3">
            <div class="col-md-6 text-center text-md-start" style="color:rgba(255,255,255,0.5); font-size:0.85rem;">
                &copy; <?= date('Y') ?> <strong style="color:rgba(255,255,255,0.8);">Standard Charter</strong>. All Rights Reserved.
                &nbsp;|&nbsp; <span>FDIC Insured</span>
                &nbsp;|&nbsp; <span>Equal Housing Lender</span>
            </div>
            <div class="col-md-6 text-center text-md-end mt-2 mt-md-0" style="color:rgba(255,255,255,0.5); font-size:0.85rem;">
                <a href="#" class="text-decoration-none me-3" style="color:inherit;">Privacy Policy</a>
                <a href="#" class="text-decoration-none me-3" style="color:inherit;">Terms of Use</a>
                <a href="#" class="text-decoration-none" style="color:inherit;">Security</a>
            </div>
        </div>
    </div>
</footer>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Smooth scroll
    document.querySelectorAll('a[href^="#"]').forEach(a => {
        a.addEventListener('click', function(e) {
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth' });
            }
        });
    });
</script>
</body>
</html>
