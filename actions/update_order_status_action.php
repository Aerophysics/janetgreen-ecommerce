<?php
require_once __DIR__ . '/../core/core.php';
require_admin();
require_post();
verify_csrf();

$id     = positive_int($_POST['order_id'] ?? null);
$status = clean($_POST['order_status'] ?? '');

if (!$id) {
    flash('error', 'Invalid order.');
    redirect('views/admin/orders.php');
}

$result = (new OrderController())->updateOrderStatus($id, $status);
flash($result['success'] ? 'success' : 'error', $result['success'] ? 'Order status updated to "' . $status . '".' : $result['error']);
redirect('views/admin/order.php?order_id=' . $id);
