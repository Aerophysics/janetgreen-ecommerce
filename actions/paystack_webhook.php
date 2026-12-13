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
 * Paystack webhook — Paystack's servers call this URL directly when a payment succeeds.
 * Set it in the Paystack dashboard: Settings → API Keys & Webhooks → Webhook URL:
 *     https://YOUR-DOMAIN/actions/paystack_webhook.php
 *
 * Why: if the customer pays and then closes the browser (or loses data) before being
 * redirected back, the browser callback never runs. The webhook still records the order.
 *
 * Security: the request body must carry a valid HMAC-SHA512 signature made with our secret
 * key, and the payment is then re-verified with Paystack's API before anything is saved.
 * No session, login or CSRF token here — Paystack is the caller, not a browser.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/_order_email.php';

function webhook_reply(int $code, string $text): void
{
    http_response_code($code);
    header('Content-Type: text/plain');
    echo $text;
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    webhook_reply(405, 'Method not allowed');
}

$raw       = (string) file_get_contents('php://input');
$signature = (string) ($_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '');
$orders    = new OrderController();

if (!$orders->isValidWebhookSignature($raw, $signature)) {
    log_error('Paystack webhook: invalid signature rejected');
    webhook_reply(401, 'Invalid signature');
}

$event = json_decode($raw, true);
if (!is_array($event) || empty($event['event'])) {
    webhook_reply(400, 'Bad payload');
}

// Only successful charges create orders; acknowledge everything else so Paystack stops retrying.
if ($event['event'] !== 'charge.success') {
    webhook_reply(200, 'Ignored: ' . $event['event']);
}

$ref = (string) ($event['data']['reference'] ?? '');
if (!preg_match('/^[A-Za-z0-9._\-]{6,100}$/', $ref)) {
    webhook_reply(400, 'Bad reference');
}

$result = $orders->completePayment($ref, 'webhook');
if ($result['success']) {
    if ($result['new']) {
        send_order_confirmation($orders, $result['order_id']);
    }
    webhook_reply(200, 'OK order ' . $result['order_id']);
}

log_error("Paystack webhook [$ref]: " . $result['error']);
// 200 when there is nothing more Paystack can do (unknown checkout / needs staff review);
// 500 when verification failed temporarily so Paystack retries later.
$retry = !empty($result['retry']);
webhook_reply($retry ? 500 : 200, $retry ? 'Retry later' : 'Recorded for review');
