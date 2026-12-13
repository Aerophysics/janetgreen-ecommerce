<?php
/*
 * AI Declaration (Admin views)
 * Your contribution: 75%
 *     I handled what the owner needs to manage (products, stock, categories, materials, orders,
 *     customers), the admin workflow, and testing it with real data.
 *     Why I did this myself: these screens follow the functionalities agreed and signed with the
 *     owner.
 * AI contribution: 25% (Claude by Anthropic, through Claude Code)
 *     AI drafted the admin table and form templates from my instructions.
 *     Why AI: the tables and forms are repetitive, so AI drafted them from my list of fields.
 *     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
 *     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
 *     the live site, and can explain how this file works. I take responsibility for it.
 */
require_once __DIR__ . '/../../core/core.php';
require_admin();

$search    = mb_substr(clean($_GET['q'] ?? ''), 0, 100);
$customers = (new CustomerController())->getAllCustomers($search);
$pageTitle = 'Customers';

require __DIR__ . '/../layout/header.php';
?>

<div class="toolbar">
    <div>
        <h1 class="page-title">Customers &amp; admins</h1>
        <p class="muted">To register a new admin: ask them to create a normal account, then click “Make admin”.</p>
    </div>
    <form method="GET" class="inline-form">
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Name or email" aria-label="Search customers">
        <button class="btn btn-outline btn-sm">Search</button>
    </form>
</div>

<div class="table-wrap card">
<table class="table">
    <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>City</th><th class="num">Orders</th><th>Joined</th><th>Role</th></tr></thead>
    <tbody>
    <?php foreach ($customers as $c): $isAdmin = (int) $c['user_role'] === 1; ?>
        <tr>
            <td><?= e($c['customer_name']) ?></td>
            <td><?= e($c['customer_email']) ?></td>
            <td><?= e($c['customer_contact']) ?></td>
            <td><?= e($c['customer_city']) ?></td>
            <td class="num"><?= (int) $c['order_count'] ?></td>
            <td><?= e(date('j M Y', strtotime($c['created_at']))) ?></td>
            <td>
                <?php if ((int) $c['customer_id'] === current_customer_id()): ?>
                    <span class="badge badge-admin">Admin (you)</span>
                <?php elseif ((int) $c['user_role'] === ROLE_GUEST): ?>
                    <span class="badge" title="Checked out without an account">Guest</span>
                <?php else: ?>
                    <form action="<?= e(url('actions/update_role_action.php')) ?>" method="POST"
                          onsubmit="return confirm('<?= $isAdmin ? 'Remove admin rights from this user?' : 'Give this user full admin access?' ?>');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="customer_id" value="<?= (int) $c['customer_id'] ?>">
                        <input type="hidden" name="user_role" value="<?= $isAdmin ? 2 : 1 ?>">
                        <?php if ($isAdmin): ?><span class="badge badge-admin">Admin</span><?php endif; ?>
                        <button class="btn btn-sm btn-outline"><?= $isAdmin ? 'Remove admin' : 'Make admin' ?></button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
