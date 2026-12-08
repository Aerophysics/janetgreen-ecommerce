<?php /** E-mail body. Expects $order. Rendered with render_to_string(). */ ?>
<div style="font-family:Arial,sans-serif;max-width:600px;margin:auto;color:#1d2a22">
    <h2 style="color:#1f7a4d">Thank you for your order!</h2>
    <p>Hi <?= e($order['customer_name'] ?? 'there') ?>, we have received your payment for order <strong>#<?= e($order['invoice_no']) ?></strong>.</p>
    <table style="width:100%;border-collapse:collapse" cellpadding="6">
        <tr style="background:#eef6f1"><th align="left">Product</th><th align="right">Qty</th><th align="right">Total</th></tr>
        <?php foreach ($order['items'] as $it): ?>
            <tr><td><?= e($it['product_title']) ?></td><td align="right"><?= (int) $it['qty'] ?></td><td align="right"><?= e(money($it['line_total'])) ?></td></tr>
        <?php endforeach; ?>
        <tr><td colspan="2" align="right">Delivery</td><td align="right"><?= e(money($order['delivery_fee'])) ?></td></tr>
        <tr><td colspan="2" align="right"><strong>Total paid</strong></td><td align="right"><strong><?= e(money($order['amt'])) ?></strong></td></tr>
    </table>
    <p><?= $order['delivery_method'] === 'delivery' ? 'Delivery to: ' . e($order['delivery_address']) : 'Pickup at our shop: ' . e(STORE_ADDRESS) ?></p>
    <p>Questions? Call <?= e(STORE_PHONE) ?>.</p>
    <p>— Janet Green Plastic Ventures</p>
</div>
