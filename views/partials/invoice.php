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
/** Invoice block. Expects $order from OrderController::getOrderById(). */ ?>
<div class="invoice card">
    <div class="invoice-head">
        <div>
            <h2>Invoice #<?= e($order['invoice_no']) ?></h2>
            <p class="muted">Order date: <?= e(date('j M Y', strtotime($order['order_date']))) ?></p>
        </div>
        <span class="status status-<?= e(str_replace(' ', '-', $order['order_status'])) ?>"><?= e(ucwords($order['order_status'])) ?></span>
    </div>

    <div class="invoice-parties">
        <div>
            <h4>From</h4>
            <p><strong>Janet Green Plastic Ventures</strong><br><?= e(STORE_ADDRESS) ?><br><?= e(STORE_PHONE) ?></p>
        </div>
        <div>
            <h4><?= $order['delivery_method'] === 'delivery' ? 'Deliver to' : 'Pickup by' ?></h4>
            <p><strong><?= e($order['delivery_name'] ?: ($order['customer_name'] ?? 'Customer')) ?></strong><br>
               <?= e($order['delivery_address']) ?><br><?= e($order['delivery_phone']) ?></p>
        </div>
        <div>
            <h4>Payment</h4>
            <p><?= e($order['channel'] === 'mobile_money' ? 'Mobile Money' : ucwords(str_replace('_', ' ', (string) $order['channel']))) ?><br>
               Ref: <code><?= e($order['reference']) ?></code><br>
               <?= $order['payment_date'] ? e(date('j M Y, H:i', strtotime($order['payment_date']))) : '' ?></p>
        </div>
    </div>

    <div class="table-wrap">
    <table class="table">
        <thead><tr><th>Product</th><th class="num">Qty</th><th class="num">Unit price</th><th class="num">Total</th></tr></thead>
        <tbody>
        <?php $subtotal = 0; foreach ($order['items'] as $it): $subtotal += $it['line_total']; ?>
            <tr>
                <td><?= e($it['product_title']) ?></td>
                <td class="num"><?= (int) $it['qty'] ?></td>
                <td class="num"><?= e(money($it['unit_price'])) ?></td>
                <td class="num"><?= e(money($it['line_total'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr><td colspan="3" class="num">Subtotal</td><td class="num"><?= e(money($subtotal)) ?></td></tr>
            <tr><td colspan="3" class="num"><?= $order['delivery_method'] === 'delivery' ? 'Delivery' : 'Pickup' ?></td><td class="num"><?= e(money($order['delivery_fee'])) ?></td></tr>
            <tr class="grand"><td colspan="3" class="num">Total paid</td><td class="num"><?= e(money($order['amt'])) ?></td></tr>
        </tfoot>
    </table>
    </div>
</div>
