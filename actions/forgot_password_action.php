<?php
/**
 * Forgot password: e-mails a one-time reset link.
 * Shows the same message whether or not the email is registered, so the form
 * can't be used to discover which customers have accounts.
 */
require_once __DIR__ . '/../core/core.php';
require_post();
verify_csrf();

$email = strtolower(clean($_POST['customer_email'] ?? ''));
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
