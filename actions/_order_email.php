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
 * Shared by process_payment_action.php and paystack_webhook.php.
 * Sends the order confirmation e-mail (only when MAIL_ENABLED is true in db_cred.php).
 * Not reachable directly (files starting with "_" are blocked in actions/.htaccess).
 */
function send_order_confirmation(OrderController $orders, int $orderId): void
{
    $order = $orders->getOrderById($orderId);
    if (!$order || empty($order['customer_email'])) {
        return;
    }
    send_mail(
        $order['customer_email'],
        'Your order #' . $order['invoice_no'] . ' — ' . APP_NAME,
        render_to_string(__DIR__ . '/../views/emails/order_confirmation.php', ['order' => $order])
    );
}
