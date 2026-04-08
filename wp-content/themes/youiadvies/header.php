<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="YOUI Advies - Uw partner voor boekhouding, belastingaangiften en financieel advies. Specialist voor MKB, ZZP en e-commerce.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<header class="site-header" id="site-header">
    <div class="container">
        <div class="header-inner">
            <a href="<?php echo esc_url(home_url('/')); ?>" class="site-logo">
                YOUI<span>.</span>advies
            </a>

            <nav class="main-nav">
                <a href="#home">Home</a>
                <a href="#diensten">Diensten</a>
                <a href="#over-ons">Over ons</a>
                <a href="#specialisaties">Specialisaties</a>
                <a href="#reviews">Reviews</a>
                <a href="#contact">Contact</a>
            </nav>

            <div class="header-cta">
                <a href="tel:+31" class="btn btn-outline" style="padding:10px 18px;font-size:0.85rem;">
                    &#128222; Bel ons
                </a>
                <a href="#contact" class="btn btn-primary" style="padding:10px 18px;font-size:0.85rem;">
                    Gratis gesprek
                </a>
            </div>

            <div class="hamburger" id="hamburger" aria-label="Menu openen" role="button" tabindex="0">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </div>
</header>

<!-- Mobile Menu -->
<div id="mobile-menu" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:var(--navy);z-index:99;padding:80px 24px 40px;flex-direction:column;gap:24px;">
    <nav style="display:flex;flex-direction:column;gap:20px;">
        <a href="#home" style="color:#fff;font-size:1.3rem;font-weight:600;">Home</a>
        <a href="#diensten" style="color:#fff;font-size:1.3rem;font-weight:600;">Diensten</a>
        <a href="#over-ons" style="color:#fff;font-size:1.3rem;font-weight:600;">Over ons</a>
        <a href="#specialisaties" style="color:#fff;font-size:1.3rem;font-weight:600;">Specialisaties</a>
        <a href="#reviews" style="color:#fff;font-size:1.3rem;font-weight:600;">Reviews</a>
        <a href="#contact" style="color:#fff;font-size:1.3rem;font-weight:600;">Contact</a>
    </nav>
    <a href="#contact" class="btn btn-primary" style="margin-top:16px;justify-content:center;">Gratis gesprek aanvragen</a>
</div>

<script>
(function() {
    // Sticky header
    var header = document.getElementById('site-header');
    window.addEventListener('scroll', function() {
        header.classList.toggle('scrolled', window.scrollY > 60);
    });

    // Mobile menu
    var hamburger = document.getElementById('hamburger');
    var mobileMenu = document.getElementById('mobile-menu');
    hamburger.addEventListener('click', function() {
        var isOpen = mobileMenu.style.display === 'flex';
        mobileMenu.style.display = isOpen ? 'none' : 'flex';
    });

    // Close mobile menu on link click
    mobileMenu.querySelectorAll('a').forEach(function(link) {
        link.addEventListener('click', function() {
            mobileMenu.style.display = 'none';
        });
    });
})();
</script>
