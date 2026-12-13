<?php
/*
 * AI Declaration (Customer views)
 * Your contribution: 70%
 *     I handled the page list and flow, what each page shows, the pickup-only and no-returns wording,
 *     contact details and policies, the reference designs I chose, every layout fix I asked for, and
 *     testing each page on phone and desktop.
 *     Why I did this myself: the look, wording and flow of the shop must match the owner's business
 *     and what customers in Accra expect.
 * AI contribution: 30% (Claude by Anthropic, through Claude Code)
 *     AI drafted the HTML/PHP page templates and form markup, from my page designs from my
 *     instructions.
 *     Why AI: to turn my page designs into consistent markup quickly.
 *     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
 *     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
 *     the live site, and can explain how this file works. I take responsibility for it.
 */
require_once __DIR__ . '/../../core/core.php';
require_login();

$values    = (new CustomerController())->getCustomer(current_customer_id());
$avatar    = customer_image_url($values['customer_image'] ?? null);
$pageTitle = 'Edit Profile';

require __DIR__ . '/../layout/header.php';
?>

<div class="auth-wrap">
    <form id="profile-form" class="card form auth-card wide" action="<?= e(url('actions/update_account_action.php')) ?>"
          method="POST" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>
        <h1>Edit profile</h1>
        <p class="muted">Email: <?= e($values['customer_email']) ?> (cannot be changed)</p>

        <?php require __DIR__ . '/../partials/profile_fields.php'; ?>

        <div class="field">
            <label for="customer_image">Profile photo <small class="muted">(optional · JPG/PNG/WEBP, max 2 MB)</small></label>
            <div class="upload-row">
                <img id="image-preview" class="avatar avatar-sm" src="<?= e($avatar ?: url('images/placeholder.svg')) ?>" alt="">
                <input type="file" id="customer_image" name="customer_image" accept="image/jpeg,image/png,image/gif,image/webp" data-preview="image-preview">
            </div>
            <small class="error-msg" id="customer_image-error"></small>
        </div>

        <div class="cart-actions">
            <a class="btn btn-outline" href="<?= e(url('views/account/my_account.php')) ?>">Cancel</a>
            <span class="spacer"></span>
            <button type="submit" class="btn">Save changes</button>
        </div>
    </form>
</div>

<?php clear_old(); require __DIR__ . '/../layout/footer.php'; ?>
