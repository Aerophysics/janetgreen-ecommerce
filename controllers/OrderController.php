<?php
/*
 * AI Declaration (Controllers)
 * Your contribution: 73%
 *     I handled the MVC structure from the course labs and the rules each step must follow (guest
 *     checkout, bag merge on login, order states).
 *     Why I did this myself: the business rules are what the system is for, so I decided them.
 * AI contribution: 27% (Claude by Anthropic, through Claude Code)
 *     AI drafted the controller methods that link the actions to the classes from my instructions.
 *     Why AI: to write the routine glue code quickly once the rules were set.
 *     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
 *     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
 *     the live site, and can explain how this file works. I take responsibility for it.
 */
/**
 * Controller: orders, payments (Paystack verification) and reports.
 */
class OrderController
{
    private $model;

    public function __construct()
    {
        $this->model = new OrderClass();
    }

    /**
     * Calls Paystack's Verify Transaction API server-side.
     * Returns the decoded 'data' object on success, or null.
     */
    public function verifyPaystack(string $reference): ?array
    {
        $ch = curl_init('https://api.paystack.co/transaction/verify/' . rawurlencode($reference));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . PAYSTACK_SECRET_KEY, 'Cache-Control: no-cache'],
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $response = curl_exec($ch);
        $err      = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            error_log('Paystack verify cURL error: ' . $err);
            return null;
        }
        $json = json_decode($response, true);
        if (!is_array($json) || empty($json['status']) || empty($json['data'])) {
            error_log('Paystack verify bad response: ' . substr((string) $response, 0, 500));
            return null;
        }
        return $json['data'];
    }

    /** True when the webhook body was signed by Paystack with our secret key (HMAC-SHA512). */
    public function isValidWebhookSignature(string $rawBody, string $signature): bool
    {
        if ($signature === '' || PAYSTACK_SECRET_KEY === '') {
            return false;
        }
        return hash_equals(hash_hmac('sha512', $rawBody, PAYSTACK_SECRET_KEY), $signature);
    }

    /** Saves the checkout in the database so the webhook can finish the order without the browser session. */
    public function savePendingPayment(string $reference, int $customerId, int $amountMinor, array $delivery): void
    {
        $this->model->savePendingPayment($reference, $customerId, $amountMinor, $delivery);
    }

    public function getPendingPayment(string $reference): ?array
    {
        return $this->model->getPendingPayment($reference);
    }

    /**
     * Turns a successful Paystack payment into an order. Used by BOTH the browser callback
     * (process_payment_action.php) and the Paystack webhook (paystack_webhook.php), so the
     * order is created even if the customer closes the browser right after paying.
     *
     * Safe to run twice: if the order already exists it returns it (new = false). If both run
     * at the same moment, the UNIQUE payment reference lets only one transaction commit.
     *
     * Returns ['success' => true, 'order_id' => int, 'new' => bool]
     *      or ['success' => false, 'error' => message for the customer, 'paid' => bool, 'retry' => bool (optional)]
     */
    public function completePayment(string $reference, string $source): array
    {
        if ($id = $this->model->getOrderIdByReference($reference)) {
            return ['success' => true, 'order_id' => $id, 'new' => false];
        }

        $pending = $this->model->getPendingPayment($reference);
        if (!$pending) {
            return ['success' => false, 'paid' => false, 'error' => 'This payment does not match a checkout on our system. If you were charged, contact us with this reference.'];
        }

        // 1. Ask Paystack directly — never trust the browser or the webhook body alone.
        $tx = $this->verifyPaystack($reference);
        if (!$tx) {
            // Network / Paystack outage: temporary, the webhook asks Paystack to retry.
            return ['success' => false, 'paid' => false, 'retry' => true, 'error' => 'We could not confirm your payment with Paystack. If you were charged, contact us with this reference.'];
        }
        if (($tx['status'] ?? '') !== 'success') {
            if (in_array($tx['status'] ?? '', ['failed', 'abandoned', 'reversed'], true)) {
                $this->model->updatePendingPayment($reference, 'failed', null, 'Paystack status: ' . $tx['status']);
            }
            return ['success' => false, 'paid' => false, 'error' => 'Payment was not successful (status: ' . ($tx['status'] ?? 'unknown') . ').'];
        }

        // 2. Paystack says it's paid: every detail must match what we asked for.
        if (($tx['reference'] ?? '') !== $reference || strtoupper($tx['currency'] ?? '') !== APP_CURRENCY
            || (int) ($tx['amount'] ?? 0) !== (int) $pending['amount_minor']) {
            $this->model->updatePendingPayment($reference, 'review', null, "Mismatch via $source: amount " . ($tx['amount'] ?? '?') . ' ' . ($tx['currency'] ?? '?'));
            return ['success' => false, 'paid' => true, 'error' => 'The payment details did not match your order total. Your payment was received — please contact us with this reference.'];
        }

        // 3. The customer's cart must still add up to what was paid.
        $cid          = (int) $pending['customer_id'];
        $cartTotal    = (new CartClass())->getCartTotal('', $cid);
        $currentMinor = (int) round(($cartTotal + (float) $pending['delivery_fee']) * 100);
        if ($currentMinor !== (int) $pending['amount_minor']) {
            $this->model->updatePendingPayment($reference, 'review', null, "Cart changed before $source completed the order");
            return ['success' => false, 'paid' => true, 'error' => 'Your cart changed during payment. Your payment was received — please contact us with this reference so we can complete your order.'];
        }

        // 4. Record order + payment, reduce stock, empty the cart (one database transaction).
        $orderId = $this->model->processPayment(
            $cid, '', $reference, (int) $tx['amount'] / 100, APP_CURRENCY, (string) ($tx['channel'] ?? 'paystack'),
            ['method' => $pending['delivery_method'], 'fee' => $pending['delivery_fee'], 'name' => $pending['delivery_name'],
             'phone'  => $pending['delivery_phone'],  'address' => $pending['delivery_address']]
        );
        if (!$orderId) {
            // Lost a race with the other path? Then the order exists now.
            if ($id = $this->model->getOrderIdByReference($reference)) {
                return ['success' => true, 'order_id' => $id, 'new' => false];
            }
            $this->model->updatePendingPayment($reference, 'review', null, "Order could not be saved ($source)");
            return ['success' => false, 'paid' => true, 'error' => 'Your payment was received but we could not save the order. Please contact us with this reference.'];
        }

        $this->model->updatePendingPayment($reference, 'paid', $orderId, "Completed by $source");
        return ['success' => true, 'order_id' => $orderId, 'new' => true];
    }

    public function referenceExists(string $ref): bool
    {
        return $this->model->referenceExists($ref);
    }

    public function processPayment(int $cid, string $ip, string $ref, float $amount, string $currency,
                                   string $channel, array $delivery): ?int
    {
        return $this->model->processPayment($cid, $ip, $ref, $amount, $currency, $channel, $delivery);
    }

    public function getOrderById(int $id): ?array
    {
        return $this->model->getOrderById($id);
    }

    /** Only returns the order if it belongs to $customerId (or the viewer is admin). */
    public function getOrderForViewer(int $orderId, int $customerId, bool $isAdmin): ?array
    {
        $order = $this->model->getOrderById($orderId);
        if (!$order) {
            return null;
        }
        if (!$isAdmin && (int) $order['customer_id'] !== $customerId) {
            return null;
        }
        return $order;
    }

    public function getOrdersByCustomer(int $cid): array   { return $this->model->getOrdersByCustomer($cid); }
    public function getAllOrders(string $status = ''): array
    {
        return $this->model->getAllOrders(in_array($status, ORDER_STATUSES, true) ? $status : '');
    }

    public function updateOrderStatus(int $id, string $status): array
    {
        if (!in_array($status, ORDER_STATUSES, true)) {
            return ['success' => false, 'error' => 'Invalid order status.'];
        }
        if (!$this->model->getOrderById($id)) {
            return ['success' => false, 'error' => 'Order not found.'];
        }
        $this->model->updateOrderStatus($id, $status);
        return ['success' => true];
    }

    /** Everything the admin dashboard needs in one call. */
    public function dashboardStats(): array
    {
        return [
            'revenue'       => $this->model->totalRevenue(),
            'revenue_today' => $this->model->revenueToday(),
            'orders'        => $this->model->countOrders(),
            'by_status'     => $this->model->countOrdersByStatus(),
            'recent'        => $this->model->recentOrders(6),
            'top'           => $this->model->topProducts(5),
            'monthly'       => $this->model->monthlySales(6),
        ];
    }
}
