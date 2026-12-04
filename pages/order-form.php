<?php
defined('APP_ROOT') || exit;
require_once APP_ROOT . '/includes/submissions.php';

$subscriptionTypes = [
    'single-issue'     => 'Single issue',
    'annual-inland'    => 'Annual subscription – Inland',
    'annual-foreign'   => 'Annual subscription – Foreign',
    'multi-year'       => 'Multi-year subscription',
    'back-issues'      => 'Back issues',
];
$values = ['name' => '', 'institution' => '', 'email' => '', 'phone' => '', 'address' => '', 'subscription_type' => '', 'copies' => '1', 'message' => ''];
$errors = [];

if (is_post()) {
    csrf_verify();
    if (is_spam_submission()) {
        flash('success', 'Thank you – your order request has been received.');
        redirect(url('order-form'));
    }
    [$values, $errors] = validate_fields([
        'name'              => ['Name', true, 150],
        'institution'       => ['Institution', false, 255],
        'email'             => ['Email', true, 190],
        'phone'             => ['Phone', true, 40],
        'address'           => ['Postal address', true, 1000],
        'subscription_type' => ['Subscription type', true, 60],
        'copies'            => ['Number of copies', true, 4],
        'message'           => ['Notes', false, 3000],
    ]);
    if (!isset($errors['subscription_type']) && !isset($subscriptionTypes[$values['subscription_type']])) {
        $errors['subscription_type'] = 'Please choose a subscription type.';
    }
    $copies = filter_var($values['copies'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 500]]);
    if (!isset($errors['copies']) && $copies === false) {
        $errors['copies'] = 'Number of copies must be between 1 and 500.';
    }
    if (!$errors && submission_throttled()) {
        $errors['_form'] = 'Please wait a few seconds before sending another request.';
    }
    if (!$errors) {
        $data = $values;
        $data['copies']  = (int) $copies;
        $data['subject'] = 'Order request: ' . $subscriptionTypes[$values['subscription_type']];
        store_submission('order', $data);
        flash('success', 'Thank you – your order request has been received. The office will contact you with payment details.');
        redirect(url('order-form'));
    }
}

$pageTitle   = 'Order Form';
$activeNav   = 'order-form';
$breadcrumbs = [['Order Form', null]];
require APP_ROOT . '/includes/header.php';
?>
<section class="section">
    <div class="container order-split">
        <div>
            <h2 class="section-title">Printable <strong>order form</strong></h2>
            <p>Download, fill in and post the order form along with your payment to the editorial office – or send a request online and we will get back to you.</p>
            <figure class="order-figure">
                <img src="<?= e(asset('media/issues/orderform.jpg')) ?>" alt="SAJOSPS printable order form" loading="lazy">
            </figure>
            <p class="btn-row">
                <a class="btn btn-outline" href="<?= e(asset('media/issues/orderform.jpg')) ?>" download><i class="fas fa-download" aria-hidden="true"></i> Download order form</a>
                <a class="btn btn-link" href="<?= e(url('subscription-rates')) ?>">See subscription rates</a>
            </p>
        </div>

        <form class="card form" method="post" action="<?= e(url('order-form')) ?>" novalidate>
            <h2 class="form-title">Online order request</h2>
            <?= csrf_field() ?>
            <?php if (isset($errors['_form'])): ?><div class="alert alert-error" role="alert"><?= e($errors['_form']) ?></div><?php endif; ?>
            <div class="hp-field" aria-hidden="true"><label>Leave empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

            <div class="field">
                <label for="o-name">Name <span class="req">*</span></label>
                <input id="o-name" name="name" type="text" required maxlength="150" autocomplete="name" value="<?= e($values['name']) ?>"<?= field_aria($errors, 'name') ?>>
                <?= field_error($errors, 'name') ?>
            </div>
            <div class="field">
                <label for="o-inst">Institution / Library</label>
                <input id="o-inst" name="institution" type="text" maxlength="255" autocomplete="organization" value="<?= e($values['institution']) ?>"<?= field_aria($errors, 'institution') ?>>
                <?= field_error($errors, 'institution') ?>
            </div>
            <div class="form-row">
                <div class="field">
                    <label for="o-email">Email <span class="req">*</span></label>
                    <input id="o-email" name="email" type="email" required maxlength="190" autocomplete="email" value="<?= e($values['email']) ?>"<?= field_aria($errors, 'email') ?>>
                    <?= field_error($errors, 'email') ?>
                </div>
                <div class="field">
                    <label for="o-phone">Phone <span class="req">*</span></label>
                    <input id="o-phone" name="phone" type="tel" required maxlength="40" autocomplete="tel" value="<?= e($values['phone']) ?>"<?= field_aria($errors, 'phone') ?>>
                    <?= field_error($errors, 'phone') ?>
                </div>
            </div>
            <div class="field">
                <label for="o-address">Postal address <span class="req">*</span></label>
                <textarea id="o-address" name="address" rows="3" required maxlength="1000" autocomplete="street-address"<?= field_aria($errors, 'address') ?>><?= e($values['address']) ?></textarea>
                <?= field_error($errors, 'address') ?>
            </div>
            <div class="form-row">
                <div class="field">
                    <label for="o-type">Subscription type <span class="req">*</span></label>
                    <select id="o-type" name="subscription_type" required<?= field_aria($errors, 'subscription_type') ?>>
                        <option value="">Choose…</option>
                        <?php foreach ($subscriptionTypes as $k => $label): ?>
                            <option value="<?= e($k) ?>"<?= $values['subscription_type'] === $k ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error($errors, 'subscription_type') ?>
                </div>
                <div class="field">
                    <label for="o-copies">Copies <span class="req">*</span></label>
                    <input id="o-copies" name="copies" type="number" min="1" max="500" required value="<?= e($values['copies']) ?>"<?= field_aria($errors, 'copies') ?>>
                    <?= field_error($errors, 'copies') ?>
                </div>
            </div>
            <div class="field">
                <label for="o-msg">Notes (issues required, billing details…)</label>
                <textarea id="o-msg" name="message" rows="3" maxlength="3000"<?= field_aria($errors, 'message') ?>><?= e($values['message']) ?></textarea>
                <?= field_error($errors, 'message') ?>
            </div>
            <button class="btn btn-primary" type="submit">Send order request</button>
        </form>
    </div>
</section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
