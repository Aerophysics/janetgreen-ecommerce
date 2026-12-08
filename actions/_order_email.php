<?php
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
