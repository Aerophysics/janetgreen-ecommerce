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
