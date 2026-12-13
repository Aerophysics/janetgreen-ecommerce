<?php
/*
 * AI Declaration (Payment)
 * Your contribution: 75%
 *     I handled the Paystack account, keys and webhook set-up, choosing Mobile Money plus card, and
 *     testing live payments.
 *     Why I did this myself: the payment accounts and money flow belong to the owner and me, and I had
 *     to be sure every payment is recorded correctly.
 * AI contribution: 25% (Claude by Anthropic, through Claude Code)
 *     AI drafted the Paystack initialise, verify and webhook code from my instructions.
 *     Why AI: to follow Paystack's API documentation accurately and verify payments on the server.
 *     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
 *     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
 *     the live site, and can explain how this file works. I take responsibility for it.
 */
/**
 * Browser callback: Paystack's popup sends the customer here after paying.
 * The order itself is created by OrderController::completePayment(), which
 * verifies the transaction with Paystack's API (status, reference, currency,
 * exact amount) — the same code the webhook uses, so an order is only ever
 * recorded once even if both arrive.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/_order_email.php';
// No require_login(): guests pay too. The reference must belong to this browser's
// customer or guest record (checked below).

function payment_fail(string $message, string $ref = ''): void
{
    log_error('Payment failed' . ($ref ? " [$ref]" : '') . ': ' . $message);
    $_SESSION['payment_error'] = ['message' => $message, 'reference' => $ref];
    redirect('views/payment_failed.php');
}

$ref = clean($_GET['reference'] ?? '');
if ($ref === '' || !preg_match('/^[A-Za-z0-9._\-]{6,100}$/', $ref)) {
    payment_fail('Missing or invalid payment reference.');
}

$orders  = new OrderController();
$pending = $orders->getPendingPayment($ref);

// The reference must belong to the customer (or guest) using this browser session.
if (!$pending || cart_customer_id() === null || (int) $pending['customer_id'] !== cart_customer_id()) {
    payment_fail('This payment does not match your account. If you were charged, contact us with this reference.', $ref);
}

$result = $orders->completePayment($ref, 'browser callback');
if (!$result['success']) {
    payment_fail($result['error'], $ref);
}

unset($_SESSION['checkout']);
if (!is_logged_in()) {                 // a guest may view only the orders placed in this session
    $_SESSION['guest_orders'][] = (int) $result['order_id'];
    $_SESSION['guest_orders']   = array_values(array_unique($_SESSION['guest_orders']));
}
if ($result['new']) {                 // the webhook may already have done this and sent the e-mail
    send_order_confirmation($orders, $result['order_id']);
}
redirect('views/payment_success.php?order_id=' . $result['order_id']);
