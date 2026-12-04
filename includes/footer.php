<?php defined('APP_ROOT') || exit; ?>
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <section class="footer-col footer-about">
            <h2 class="footer-title">SAJOSPS</h2>
            <p>The South Asian Journal of Socio-Political Studies is a refereed, peer-reviewed, bi-annual international research journal published since 2000.</p>
            <ul class="badge-list">
                <li class="badge badge-red">Impact Factor 3.1028 (UIF)</li>
                <li class="badge">UGC Approved Sl. No. 34425</li>
                <li class="badge">ISSN 0972-4613</li>
            </ul>
        </section>

        <section class="footer-col">
            <h2 class="footer-title">Contact</h2>
            <address>
                <?php foreach (config('contact.address') as $line): ?><?= e($line) ?><br><?php endforeach; ?>
            </address>
            <ul class="footer-contact">
                <?php foreach (config('contact.phones') as $p): ?>
                    <li><i class="fas fa-phone" aria-hidden="true"></i> <?= e($p) ?></li>
                <?php endforeach; ?>
                <li><i class="far fa-envelope" aria-hidden="true"></i> <a href="mailto:<?= e(config('contact.email')) ?>"><?= e(config('contact.email')) ?></a></li>
            </ul>
        </section>

        <section class="footer-col">
            <h2 class="footer-title">Quick links</h2>
            <ul class="footer-links">
                <li><a href="<?= e(url('current')) ?>">Current issue</a></li>
                <li><a href="<?= e(url('issues')) ?>">Issue archive</a></li>
                <li><a href="<?= e(url('about')) ?>">Aims, scope &amp; guidelines</a></li>
                <li><a href="<?= e(url('editorial-board')) ?>">Editorial board</a></li>
                <li><a href="<?= e(url('order-form')) ?>">Order form</a></li>
                <li><a href="<?= e(url('subscription-rates')) ?>">Subscription rates</a></li>
            </ul>
        </section>

        <section class="footer-col">
            <h2 class="footer-title">Newsletter</h2>
            <p>Get notified when a new issue is published.</p>
            <form class="subscribe-form" action="<?= e(url('subscribe')) ?>" method="post">
                <?= csrf_field() ?>
                <div class="hp-field" aria-hidden="true"><label>Leave empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                <label for="subscribe-email" class="sr-only">Email address</label>
                <input id="subscribe-email" type="email" name="email" placeholder="you@example.com" required maxlength="190" autocomplete="email">
                <button type="submit" class="btn btn-primary">Subscribe</button>
            </form>
        </section>
    </div>
    <div class="footer-bottom">
        <div class="container">
            <p>&copy; 2018 - Sajospsglobal. All rights reserved. </p>
        </div>
    </div>
</footer>
</body>
</html>
