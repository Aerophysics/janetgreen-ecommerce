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
/** E-mail body. Expects $order. Rendered with render_to_string(). */ ?>
<div style="font-family:Arial,sans-serif;max-width:600px;margin:auto;color:#1d2a22">
    <h2 style="color:#1f7a4d">Thank you for your order!</h2>
    <p>Hi <?= e($order['customer_name'] ?? 'there') ?>, we have received your payment for order <strong>#<?= e($order['invoice_no']) ?></strong>.</p>
    <table style="width:100%;border-collapse:collapse" cellpadding="6">
        <tr style="background:#eef6f1"><th align="left">Product</th><th align="right">Qty</th><th align="right">Total</th></tr>
        <?php foreach ($order['items'] as $it): ?>
            <tr><td><?= e($it['product_title']) ?></td><td align="right"><?= (int) $it['qty'] ?></td><td align="right"><?= e(money($it['line_total'])) ?></td></tr>
        <?php endforeach; ?>
        <tr><td colspan="2" align="right">Pickup</td><td align="right"><?= e(money($order['delivery_fee'])) ?></td></tr>
        <tr><td colspan="2" align="right"><strong>Total paid</strong></td><td align="right"><strong><?= e(money($order['amt'])) ?></strong></td></tr>
    </table>
    <p><?= $order['delivery_method'] === 'delivery' ? 'Delivery to: ' . e($order['delivery_address']) : 'Pickup at our shop: ' . e(STORE_ADDRESS) ?></p>
    <p>Questions? Call <?= e(STORE_PHONE) ?>.</p>
    <p>— Janet Green Plastic Ventures</p>
</div>
