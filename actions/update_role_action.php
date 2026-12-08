<?php
require_once __DIR__ . '/../core/core.php';
require_admin();
require_post();
verify_csrf();

$targetId = positive_int($_POST['customer_id'] ?? null);
$role     = positive_int($_POST['user_role'] ?? null);

if (!$targetId || !$role) {
    flash('error', 'Invalid request.');
    redirect('views/admin/customers.php');
}

$result = (new CustomerController())->setRole($targetId, $role, current_customer_id());
flash($result['success'] ? 'success' : 'error',
      $result['success'] ? ($role === 1 ? 'User promoted to administrator.' : 'Admin rights removed.') : $result['error']);
redirect('views/admin/customers.php');
