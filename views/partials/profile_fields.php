<?php
/**
 * Name / country / city / contact / address fields shared by register and edit-account.
 * Expects $values = [field => value].
 */
$countries = ['Ghana', 'Nigeria', 'Togo', "Côte d'Ivoire", 'Burkina Faso', 'Benin', 'Other'];
$v = function (string $k) use ($values) { return e($_SESSION['old'][$k] ?? ($values[$k] ?? '')); };
$currentCountry = $_SESSION['old']['customer_country'] ?? ($values['customer_country'] ?? 'Ghana');
?>
<div class="field">
    <label for="customer_name">Full name</label>
    <input type="text" id="customer_name" name="customer_name" required maxlength="100" autocomplete="name" value="<?= $v('customer_name') ?>">
    <small class="error-msg" id="customer_name-error"></small>
</div>
<div class="field-row">
    <div class="field">
        <label for="customer_country">Country</label>
        <select id="customer_country" name="customer_country" required>
            <?php foreach ($countries as $c): ?>
                <option value="<?= e($c) ?>" <?= $currentCountry === $c ? 'selected' : '' ?>><?= e($c) ?></option>
            <?php endforeach; ?>
        </select>
        <small class="error-msg" id="customer_country-error"></small>
    </div>
    <div class="field">
        <label for="customer_city">City / Town</label>
        <input type="text" id="customer_city" name="customer_city" required maxlength="30" value="<?= $v('customer_city') ?>" placeholder="e.g. Accra">
        <small class="error-msg" id="customer_city-error"></small>
    </div>
</div>
<div class="field">
    <label for="customer_contact">Phone number</label>
    <input id="customer_contact" name="customer_contact" type="tel" required maxlength="20" value="<?= $v('customer_contact') ?>" placeholder="e.g. 0241234567" inputmode="tel">
    <small class="error-msg" id="customer_contact-error"></small>
</div>
<div class="field">
    <label for="customer_address">Address <small class="muted">(optional — area, landmark or GPS address)</small></label>
    <input type="text" id="customer_address" name="customer_address" maxlength="255" value="<?= $v('customer_address') ?>">
</div>
