<?php
/**
 * Browser callback: Paystack's popup sends the customer here after paying.
 * The order itself is created by OrderController::completePayment(), which
 * verifies the transaction with Paystack's API (status, reference, currency,
 * exact amount) — the same code the webhook uses, so an order is only ever
 * recorded once even if both arrive.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/_order_email.php';
require_login();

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

// The reference must belong to the customer who is logged in.
if (!$pending || (int) $pending['customer_id'] !== current_customer_id()) {
    payment_fail('This payment does not match your account. If you were charged, contact us with this reference.', $ref);
}

$result = $orders->completePayment($ref, 'browser callback');
if (!$result['success']) {
    payment_fail($result['error'], $ref);
}

unset($_SESSION['checkout']);
if ($result['new']) {                 // the webhook may already have done this and sent the e-mail
    send_order_confirmation($orders, $result['order_id']);
}
redirect('views/payment_success.php?order_id=' . $result['order_id']);
