<?php
require_once __DIR__ . '/db.php';
page_start('A brighter way to manage your library', true);
?>
<section class="hero">
    <div class="hero-copy">
        <span class="eyebrow"><span class="eyebrow-dot"></span> YOUR LIBRARY, IN GOOD HANDS</span>
        <h1>Make room for<br><span>great stories.</span></h1>
        <p>Keep your collection organized, your readers connected, and every book exactly where it belongs.</p>
        <div class="hero-actions"><a class="button button-primary" href="login.php">Open your dashboard <span aria-hidden="true">→</span></a><a class="button button-outline" href="register.php">Set up your library</a></div>
        <div class="hero-note"><span class="avatar-stack"><i>R</i><i>M</i><i>A</i></span><span>Simple tools for thriving libraries</span></div>
    </div>
    <div class="hero-art" aria-label="Illustration of a library bookshelf">
        <div class="art-sun"></div><div class="art-card"><span class="art-kicker">A WORLD<br>BETWEEN<br>THE COVERS</span><div class="art-books"><i></i><i></i><i></i><i></i><i></i></div><div class="art-shelf"></div><span class="art-small">READ · DISCOVER · REPEAT</span></div><div class="art-pill">Your next chapter starts here <span>↗</span></div>
    </div>
</section>
<section class="features-section"><div class="section-heading"><span class="eyebrow">MADE FOR THE EVERYDAY</span><h2>Less admin. More reading.</h2><p>Everything you need to keep a library running smoothly, in one calm and clear workspace.</p></div><div class="feature-grid"><article class="feature-card"><span class="feature-icon">▤</span><h3>A catalog that stays current</h3><p>Track titles, ISBNs, authors, and copies without losing your place.</p></article><article class="feature-card"><span class="feature-icon feature-icon-blue">⇄</span><h3>Loans without the guesswork</h3><p>See what's out, who's reading it, and when it's due back.</p></article><article class="feature-card"><span class="feature-icon feature-icon-gold">♙</span><h3>Readers, all in one place</h3><p>Keep student details and borrowing history organized and easy to find.</p></article></div></section>
<section class="cta-banner"><div><span class="eyebrow">A FRESH START FOR YOUR LIBRARY</span><h2>Ready to turn the page?</h2></div><a class="button button-light" href="register.php">Create your admin account <span aria-hidden="true">→</span></a></section>
<?php page_end(true); ?>
