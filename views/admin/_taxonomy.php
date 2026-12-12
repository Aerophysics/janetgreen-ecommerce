<?php
/**
 * Shared add/edit/list screen for categories and materials.
 * The including view sets $tx = [
 *   'key' => 'material', 'label' => 'Material', 'plural' => 'Materials',
 *   'id' => 'material_id', 'name' => 'material_name', 'rows' => [...], 'editing' => row|null
 * ]
 */
$editing = $tx['editing'];
?>
<h1 class="page-title"><?= e($tx['plural']) ?></h1>

<div class="tax-layout">
    <form id="<?= e($tx['key']) ?>-form" class="card form tax-form"
          action="<?= e(url('actions/' . ($editing ? 'update_' : 'add_') . $tx['key'] . '_action.php')) ?>" method="POST" novalidate>
        <?= csrf_field() ?>
        <h3><?= $editing ? 'Edit ' . e(strtolower($tx['label'])) : 'Add a ' . e(strtolower($tx['label'])) ?></h3>
        <?php if ($editing): ?>
            <input type="hidden" name="<?= e($tx['id']) ?>" value="<?= (int) $editing[$tx['id']] ?>">
        <?php endif; ?>
        <div class="field">
            <label for="<?= e($tx['name']) ?>"><?= e($tx['label']) ?> name</label>
            <input type="text" id="<?= e($tx['name']) ?>" name="<?= e($tx['name']) ?>" required minlength="2" maxlength="100"
                   value="<?= e($editing[$tx['name']] ?? '') ?>" data-validate="name">
            <small class="error-msg" id="<?= e($tx['name']) ?>-error"></small>
        </div>
        <button type="submit" class="btn btn-block"><?= $editing ? 'Update ' : 'Add ' ?><?= e(strtolower($tx['label'])) ?></button>
        <?php if ($editing): ?>
            <a class="btn btn-outline btn-block" href="<?= e(url('views/admin/' . $tx['key'] . '.php')) ?>">Cancel</a>
        <?php endif; ?>
    </form>

    <div class="card">
        <?php if (!$tx['rows']): ?>
            <p class="muted">No <?= e(strtolower($tx['plural'])) ?> yet.</p>
        <?php else: ?>
        <table class="table">
            <thead><tr><th>#</th><th>Name</th><th class="num">Products</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($tx['rows'] as $row): ?>
                <tr class="<?= $editing && (int) $editing[$tx['id']] === (int) $row[$tx['id']] ? 'highlight' : '' ?>">
                    <td><?= (int) $row[$tx['id']] ?></td>
                    <td><?= e($row[$tx['name']]) ?></td>
                    <td class="num"><?= (int) $row['product_count'] ?></td>
                    <td class="actions">
                        <a class="btn btn-sm" href="?edit_id=<?= (int) $row[$tx['id']] ?>">Edit</a>
                        <form action="<?= e(url('actions/delete_' . $tx['key'] . '_action.php')) ?>" method="POST"
                              onsubmit="return confirm('Delete this <?= e(strtolower($tx['label'])) ?>?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="<?= e($tx['id']) ?>" value="<?= (int) $row[$tx['id']] ?>">
                            <button class="btn btn-sm btn-outline btn-danger" <?= (int) $row['product_count'] > 0 ? 'disabled title="In use by products"' : '' ?>>Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
