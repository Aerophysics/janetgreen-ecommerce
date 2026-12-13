<?php
/*
 * AI Declaration (Actions)
 * Your contribution: 70%
 *     I handled what each form does, the validation rules (real emails, Ghana phone numbers, no stray
 *     spaces) and guest checkout.
 *     Why I did this myself: these rules decide what customers and the owner can do on the site.
 * AI contribution: 30% (Claude by Anthropic, through Claude Code)
 *     AI drafted the request handling and validation code from my instructions.
 *     Why AI: to apply the same safe pattern (CSRF check, validation, redirect) to every form.
 *     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
 *     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
 *     the live site, and can explain how this file works. I take responsibility for it.
 */
/**
 * Forgot password: e-mails a one-time reset link.
 * Shows the same message whether or not the email is registered, so the form
 * can't be used to discover which customers have accounts.
 */
require_once __DIR__ . '/../core/core.php';
require_post();
verify_csrf();

$email = clean_email($_POST['customer_email'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 50) {
    set_old(['customer_email' => $email]);
    flash('error', 'Please enter a valid email address.');
    redirect('views/forgot_password.php');
}

$result = (new CustomerController())->requestPasswordReset($email, get_ip());

// Rate-limited requests get the same neutral message below (no new e-mail is sent),
// so the limit can't be used to tell registered emails from unregistered ones.
if (!$result['success']) {
    log_error('Password reset rate limit hit for ' . $email);
}

if ($result['success'] && $result['token']) {
    $link = absolute_url('views/reset_password.php?token=' . $result['token']);
    $sent = send_mail(
        $result['customer']['customer_email'],
        'Reset your password — ' . APP_NAME,
        render_to_string(__DIR__ . '/../views/emails/password_reset.php', [
            'name' => $result['customer']['customer_name'], 'link' => $link, 'minutes' => $result['minutes'],
        ])
    );
    if (!$sent && !MAIL_ENABLED && APP_DEBUG) {
        $_SESSION['dev_reset_link'] = $link;     // local testing only (never on the live site)
    }
}

flash('success', 'If an account exists for ' . $email . ', a password reset link has been sent to it. Check your inbox (and spam folder).');
redirect('views/forgot_password.php');
