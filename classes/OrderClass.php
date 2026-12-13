<?php
/*
 * AI Declaration (Models / classes)
 * Your contribution: 69%
 *     I handled the data the business needs (products, bags, orders, payments, customers), the rules
 *     on top of it, and checking the queries.
 *     Why I did this myself: the data model reflects how the business actually works.
 * AI contribution: 31% (Claude by Anthropic, through Claude Code)
 *     AI drafted the prepared-statement database queries from my instructions.
 *     Why AI: to write secure prepared statements consistently.
 *     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
 *     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
 *     the live site, and can explain how this file works. I take responsibility for it.
 */
/**
 * Model: orders, order details, payments and sales reporting.
 */
class OrderClass extends Database
{
    public function referenceExists(string $reference): bool
    {
        return $this->fetchOne('SELECT pay_id FROM payment WHERE reference = ?', 's', [$reference]) !== null;
    }

    public function getOrderIdByReference(string $reference): ?int
    {
        $id = $this->fetchValue('SELECT order_id FROM payment WHERE reference = ?', 's', [$reference]);
        return $id === null ? null : (int) $id;
    }

    // ---- Pending payments (checkout saved before the customer pays) ---------

    public function savePendingPayment(string $reference, int $customerId, int $amountMinor, array $d): void
    {
        $this->execute(
            'INSERT INTO pending_payments (reference, customer_id, amount_minor, delivery_method, delivery_fee,
                                           delivery_name, delivery_phone, delivery_address)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            'siisdsss',
            [$reference, $customerId, $amountMinor, $d['method'], (float) $d['fee'], $d['name'], $d['phone'], $d['address']]
        );
    }

    public function getPendingPayment(string $reference): ?array
    {
        return $this->fetchOne('SELECT * FROM pending_payments WHERE reference = ?', 's', [$reference]);
    }

    /** status: pending | paid | failed | review (paid but needs a person to check) */
    public function updatePendingPayment(string $reference, string $status, ?int $orderId = null, ?string $note = null): void
    {
        $this->execute('UPDATE pending_payments SET status = ?, order_id = ?, note = ? WHERE reference = ?',
                       'siss', [$status, $orderId, $note === null ? null : mb_substr($note, 0, 255), $reference]);
    }

    private function newInvoiceNo(): int
    {
        do {
            $no = random_int(100000, 999999);
        } while ($this->fetchOne('SELECT order_id FROM orders WHERE invoice_no = ?', 'i', [$no]) !== null);
        return $no;
    }

    /**
     * Records a verified payment in ONE transaction:
     *  1. invoice number  2. orders row  3. cart → orderdetails (price snapshot)
     *  4. reduce stock    5. payment row 6. empty the cart
     * Returns the new order_id, or null on failure (everything rolled back).
     *
     * $delivery keys: method, fee, name, phone, address
     */
    public function processPayment(int $customerId, string $ip, string $reference, float $amount,
                                   string $currency, string $channel, array $delivery): ?int
    {
        $this->conn->begin_transaction();
        try {
            $items = $this->fetchAll(
                'SELECT cart.p_id, cart.qty, products.product_price
                 FROM cart JOIN products ON cart.p_id = products.product_id
                 WHERE cart.c_id = ? FOR UPDATE',
                'i', [$customerId]
            );
            if (!$items) {
                throw new RuntimeException('Cart is empty');
            }

            $invoice = $this->newInvoiceNo();
            $orderId = $this->insert(
                "INSERT INTO orders (customer_id, invoice_no, order_date, order_status, delivery_method,
                                     delivery_fee, delivery_name, delivery_phone, delivery_address)
                 VALUES (?, ?, CURDATE(), 'paid', ?, ?, ?, ?, ?)",
                'iisdsss',
                [$customerId, $invoice, $delivery['method'], (float) $delivery['fee'],
                 $delivery['name'], $delivery['phone'], $delivery['address']]
            );

            foreach ($items as $item) {
                $this->execute('INSERT INTO orderdetails (order_id, product_id, qty, unit_price) VALUES (?, ?, ?, ?)',
                               'iiid', [$orderId, $item['p_id'], $item['qty'], $item['product_price']]);
                $this->execute('UPDATE products SET product_stock = GREATEST(product_stock - ?, 0) WHERE product_id = ?',
                               'ii', [$item['qty'], $item['p_id']]);
            }

            $this->insert(
                'INSERT INTO payment (amt, customer_id, order_id, currency, channel, reference, payment_date)
                 VALUES (?, ?, ?, ?, ?, ?, NOW())',
                'diisss', [$amount, $customerId, $orderId, $currency, $channel, $reference]
            );

            $this->execute('DELETE FROM cart WHERE c_id = ?', 'i', [$customerId]);

            $this->conn->commit();
            return $orderId;
        } catch (Throwable $e) {
            $this->conn->rollback();
            error_log('processPayment failed (ref ' . $reference . '): ' . $e->getMessage());
            return null;
        }
    }

    /** Order header + payment + customer, plus 'items'. */
    public function getOrderById(int $orderId): ?array
    {
        $order = $this->fetchOne(
            'SELECT o.*, p.amt, p.currency, p.channel, p.reference, p.payment_date,
                    c.customer_name, c.customer_email, c.customer_contact
             FROM orders o
             LEFT JOIN payment p  ON p.order_id = o.order_id
             LEFT JOIN customer c ON c.customer_id = o.customer_id
             WHERE o.order_id = ?',
            'i', [$orderId]
        );
        if (!$order) {
            return null;
        }
        $order['items'] = $this->fetchAll(
            'SELECT od.qty, od.unit_price, (od.qty * od.unit_price) AS line_total,
                    pr.product_id, pr.product_title, pr.product_image
             FROM orderdetails od JOIN products pr ON pr.product_id = od.product_id
             WHERE od.order_id = ?',
            'i', [$orderId]
        );
        return $order;
    }

    public function getOrdersByCustomer(int $customerId): array
    {
        return $this->fetchAll(
            'SELECT o.order_id, o.invoice_no, o.order_date, o.order_status, p.amt,
                    (SELECT SUM(qty) FROM orderdetails WHERE order_id = o.order_id) AS item_count
             FROM orders o LEFT JOIN payment p ON p.order_id = o.order_id
             WHERE o.customer_id = ? ORDER BY o.order_id DESC',
            'i', [$customerId]
        );
    }

    public function getAllOrders(string $status = ''): array
    {
        $sql = 'SELECT o.order_id, o.invoice_no, o.order_date, o.order_status, o.delivery_method,
                       p.amt, p.channel, c.customer_name, c.customer_email
                FROM orders o
                LEFT JOIN payment p  ON p.order_id = o.order_id
                LEFT JOIN customer c ON c.customer_id = o.customer_id';
        if ($status !== '') {
            return $this->fetchAll($sql . ' WHERE o.order_status = ? ORDER BY o.order_id DESC', 's', [$status]);
        }
        return $this->fetchAll($sql . ' ORDER BY o.order_id DESC');
    }

    public function updateOrderStatus(int $orderId, string $status): bool
    {
        $this->execute('UPDATE orders SET order_status = ? WHERE order_id = ?', 'si', [$status, $orderId]);
        return true;
    }

    // ---- Reporting (admin dashboard) ----------------------------------

    public function totalRevenue(): float
    {
        return (float) $this->fetchValue(
            "SELECT COALESCE(SUM(p.amt), 0) FROM payment p
             JOIN orders o ON o.order_id = p.order_id WHERE o.order_status <> 'cancelled'"
        );
    }

    public function revenueToday(): float
    {
        return (float) $this->fetchValue(
            "SELECT COALESCE(SUM(p.amt), 0) FROM payment p
             JOIN orders o ON o.order_id = p.order_id
             WHERE o.order_status <> 'cancelled' AND DATE(p.payment_date) = CURDATE()"
        );
    }

    public function countOrders(): int
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM orders');
    }

    public function countOrdersByStatus(): array
    {
        $rows = $this->fetchAll('SELECT order_status, COUNT(*) AS n FROM orders GROUP BY order_status');
        return array_column($rows, 'n', 'order_status');
    }

    public function recentOrders(int $limit = 5): array
    {
        return $this->fetchAll(
            'SELECT o.order_id, o.invoice_no, o.order_date, o.order_status, p.amt, c.customer_name
             FROM orders o
             LEFT JOIN payment p  ON p.order_id = o.order_id
             LEFT JOIN customer c ON c.customer_id = o.customer_id
             ORDER BY o.order_date DESC, o.order_id DESC LIMIT ?',
            'i', [$limit]
        );
    }

    public function topProducts(int $limit = 5): array
    {
        return $this->fetchAll(
            "SELECT pr.product_id, pr.product_title, pr.product_image, SUM(od.qty) AS units, SUM(od.qty * od.unit_price) AS revenue
             FROM orderdetails od
             JOIN orders o    ON o.order_id = od.order_id
             JOIN products pr ON pr.product_id = od.product_id
             WHERE o.order_status <> 'cancelled'
             GROUP BY pr.product_id, pr.product_title, pr.product_image ORDER BY units DESC LIMIT ?",
            'i', [$limit]
        );
    }

    /** Revenue per month for the last $months months (oldest first). */
    public function monthlySales(int $months = 6): array
    {
        $rows = $this->fetchAll(
            "SELECT DATE_FORMAT(p.payment_date, '%Y-%m') AS ym, SUM(p.amt) AS total
             FROM payment p JOIN orders o ON o.order_id = p.order_id
             WHERE o.order_status <> 'cancelled'
               AND p.payment_date >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL ? MONTH)
             GROUP BY ym",
            'i', [$months - 1]
        );
        $byMonth = array_column($rows, 'total', 'ym');
        $out = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $ts = mktime(0, 0, 0, (int) date('n') - $i, 1, (int) date('Y'));
            $ym = date('Y-m', $ts);
            $out[] = ['label' => date('M', $ts), 'total' => (float) ($byMonth[$ym] ?? 0)];
        }
        return $out;
    }
}
