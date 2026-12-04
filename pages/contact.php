<?php
defined('APP_ROOT') || exit;
require_once APP_ROOT . '/includes/submissions.php';

$values = ['name' => '', 'email' => '', 'phone' => '', 'subject' => '', 'message' => ''];
$errors = [];

if (is_post()) {
    csrf_verify();
    if (is_spam_submission()) {
        flash('success', 'Thank you – your message has been sent.');
        redirect(url('contact'));
    }
    [$values, $errors] = validate_fields([
        'name'    => ['Name', true, 150],
        'email'   => ['Email', true, 190],
        'phone'   => ['Phone', false, 40],
        'subject' => ['Subject', true, 200],
        'message' => ['Message', true, 5000],
    ]);
    if (!$errors && submission_throttled()) {
        $errors['_form'] = 'Please wait a few seconds before sending another message.';
    }
    if (!$errors) {
        store_submission('contact', $values);
        flash('success', 'Thank you – your message has been sent. The editorial office will reply by email.');
        redirect(url('contact'));
    }
}

$pageTitle   = 'Contact Us';
$activeNav   = 'contact';
$breadcrumbs = [['Contact', null]];
require APP_ROOT . '/includes/header.php';
?>
<section class="section">
    <div class="container">
        <div class="contact-cards">
            <article class="contact-card">
                <span class="contact-icon"><i class="fas fa-map-marker-alt" aria-hidden="true"></i></span>
                <h2>Address</h2>
                <address><?php foreach (config('contact.address') as $line): ?><?= e($line) ?><br><?php endforeach; ?></address>
            </article>
            <article class="contact-card">
                <span class="contact-icon"><i class="fas fa-phone" aria-hidden="true"></i></span>
                <h2>Call us</h2>
                <ul class="plain"><?php foreach (config('contact.phones') as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ul>
            </article>
            <article class="contact-card">
                <span class="contact-icon"><i class="fas fa-envelope-open" aria-hidden="true"></i></span>
                <h2>Email</h2>
                <p><a href="mailto:<?= e(config('contact.email')) ?>"><?= e(config('contact.email')) ?></a></p>
                <p class="muted">We try to respond to all queries within 24 hours.</p>
            </article>
        </div>

        <div class="contact-split">
            <form class="card form" method="post" action="<?= e(url('contact')) ?>" novalidate>
                <h2 class="form-title">Send us a message</h2>
                <?= csrf_field() ?>
                <?php if (isset($errors['_form'])): ?><div class="alert alert-error" role="alert"><?= e($errors['_form']) ?></div><?php endif; ?>
                <div class="hp-field" aria-hidden="true"><label>Leave empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                <div class="form-row">
                    <div class="field">
                        <label for="c-name">Name <span class="req">*</span></label>
                        <input id="c-name" name="name" type="text" required maxlength="150" autocomplete="name" value="<?= e($values['name']) ?>"<?= field_aria($errors, 'name') ?>>
                        <?= field_error($errors, 'name') ?>
                    </div>
                    <div class="field">
                        <label for="c-email">Email <span class="req">*</span></label>
                        <input id="c-email" name="email" type="email" required maxlength="190" autocomplete="email" value="<?= e($values['email']) ?>"<?= field_aria($errors, 'email') ?>>
                        <?= field_error($errors, 'email') ?>
                    </div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="c-phone">Phone</label>
                        <input id="c-phone" name="phone" type="tel" maxlength="40" autocomplete="tel" value="<?= e($values['phone']) ?>"<?= field_aria($errors, 'phone') ?>>
                        <?= field_error($errors, 'phone') ?>
                    </div>
                    <div class="field">
                        <label for="c-subject">Subject <span class="req">*</span></label>
                        <input id="c-subject" name="subject" type="text" required maxlength="200" value="<?= e($values['subject']) ?>"<?= field_aria($errors, 'subject') ?>>
                        <?= field_error($errors, 'subject') ?>
                    </div>
                </div>
                <div class="field">
                    <label for="c-message">Message <span class="req">*</span></label>
                    <textarea id="c-message" name="message" rows="6" required maxlength="5000"<?= field_aria($errors, 'message') ?>><?= e($values['message']) ?></textarea>
                    <?= field_error($errors, 'message') ?>
                </div>
                <button class="btn btn-primary" type="submit">Send message</button>
            </form>

            <div class="map-wrap">
                <iframe src="<?= e(config('contact.map_embed')) ?>" title="Map showing the SAJOSPS editorial office in Kollam, Kerala" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>
        </div>
    </div>
</section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
