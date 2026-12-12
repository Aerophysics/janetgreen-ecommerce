/**
 * Client-side validation (UX only — every rule is re-checked in PHP).
 * Regexes match the lab patterns and the server-side checks in core.php.
 */
(function () {
    'use strict';

    var RX = {
        email: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
        phone: /^[0-9+\-\s]{7,15}$/,
        pass:  /^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,72}$/
    };
    var MAX_IMAGE_BYTES = 2 * 1024 * 1024;
    var IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    function $(id) { return document.getElementById(id); }
    function val(id) { var el = $(id); return el ? el.value.trim() : ''; }

    function showError(id, msg) {
        var box = $(id + '-error');
        var input = $(id);
        if (box) box.textContent = msg;
        if (input && input.closest('.field')) input.closest('.field').classList.add('has-error');
    }

    function clearErrors(form) {
        form.querySelectorAll('.error-msg').forEach(function (el) { el.textContent = ''; });
        form.querySelectorAll('.has-error').forEach(function (el) { el.classList.remove('has-error'); });
    }

    /** Wires a form: rules(form) returns the number of errors found. */
    function guard(formId, rules) {
        var form = $(formId);
        if (!form) return;
        form.addEventListener('submit', function (e) {
            clearErrors(form);
            var errors = rules(form);
            if (errors > 0) {
                e.preventDefault();
                var first = form.querySelector('.has-error input, .has-error select, .has-error textarea');
                if (first) first.focus();
                return;
            }
            var btn = form.querySelector('button[type=submit]');
            if (btn) { btn.classList.add('is-loading'); btn.dataset.label = btn.textContent; btn.textContent = 'Please wait…'; }
        });
    }

    function checkImage(inputId) {
        var input = $(inputId);
        if (!input || !input.files || !input.files[0]) return 0;
        var f = input.files[0];
        if (IMAGE_TYPES.indexOf(f.type) === -1) { showError(inputId, 'Only JPG, PNG, GIF or WEBP images.'); return 1; }
        if (f.size > MAX_IMAGE_BYTES) { showError(inputId, 'Image must be 2 MB or smaller.'); return 1; }
        return 0;
    }

    function profileRules() {
        var n = 0;
        if (val('customer_name').length < 2) { showError('customer_name', 'Please enter your full name.'); n++; }
        if (!val('customer_country')) { showError('customer_country', 'Choose your country.'); n++; }
        if (val('customer_city').length < 2) { showError('customer_city', 'Enter your city or town.'); n++; }
        if (!RX.phone.test(val('customer_contact'))) { showError('customer_contact', 'Enter a valid phone number (7–15 digits).'); n++; }
        return n;
    }

    // ---- Register -----------------------------------------------------
    guard('register-form', function () {
        var n = profileRules();
        if (!RX.email.test(val('customer_email'))) { showError('customer_email', 'Enter a valid email address.'); n++; }
        if (!RX.pass.test($('customer_pass').value)) { showError('customer_pass', 'At least 8 characters with an uppercase and lowercase letter, a number and a special character.'); n++; }
        if ($('customer_pass').value !== $('confirm_pass').value) { showError('confirm_pass', 'Passwords do not match.'); n++; }
        if (!$('consent').checked) { showError('consent', 'Please accept the terms to continue.'); n++; }
        return n;
    });

    // ---- Login --------------------------------------------------------
    guard('login-form', function () {
        var n = 0;
        if (!RX.email.test(val('customer_email'))) { showError('customer_email', 'Enter a valid email address.'); n++; }
        if (!$('customer_pass').value) { showError('customer_pass', 'Enter your password.'); n++; }
        return n;
    });

    // ---- Create account (sign-in page) --------------------------------
    guard('signup-form', function () {
        var n = 0;
        if (val('first_name').length < 1) { showError('first_name', 'Enter your first name.'); n++; }
        if (val('last_name').length < 1) { showError('last_name', 'Enter your last name.'); n++; }
        if (!RX.email.test(val('reg_email'))) { showError('reg_email', 'Enter a valid email address.'); n++; }
        if (!RX.pass.test($('reg_pass').value)) { showError('reg_pass', 'At least 8 characters with an uppercase and lowercase letter, a number and a special character.'); n++; }
        if (!RX.phone.test(val('customer_contact'))) { showError('customer_contact', 'Enter a valid phone number (7–15 digits).'); n++; }
        if (val('customer_city').length < 2) { showError('customer_city', 'Enter your city or town.'); n++; }
        if (!$('consent').checked) { showError('consent', 'Please accept the terms to continue.'); n++; }
        return n;
    });

    // ---- Forgot password / reset password --------------------------------
    guard('forgot-form', function () {
        if (!RX.email.test(val('customer_email'))) { showError('customer_email', 'Enter a valid email address.'); return 1; }
        return 0;
    });
    guard('reset-form', function () {
        var n = 0;
        if (!RX.pass.test($('customer_pass').value)) { showError('customer_pass', 'At least 8 characters with an uppercase and lowercase letter, a number and a special character.'); n++; }
        if ($('customer_pass').value !== $('confirm_pass').value) { showError('confirm_pass', 'Passwords do not match.'); n++; }
        return n;
    });

    // ---- Edit profile -------------------------------------------------
    guard('profile-form', function () { return profileRules() + checkImage('customer_image'); });

    // ---- Change password ----------------------------------------------
    guard('password-form', function () {
        var n = 0;
        if (!$('current_pass').value) { showError('current_pass', 'Enter your current password.'); n++; }
        if (!RX.pass.test($('customer_pass').value)) { showError('customer_pass', 'At least 8 characters with an uppercase and lowercase letter, a number and a special character.'); n++; }
        if ($('customer_pass').value !== $('confirm_pass').value) { showError('confirm_pass', 'Passwords do not match.'); n++; }
        return n;
    });

    // ---- Checkout -----------------------------------------------------
    guard('checkout-form', function (form) {
        var n = 0;
        if (val('delivery_name').length < 2) { showError('delivery_name', 'Enter the recipient\'s name.'); n++; }
        if ($('guest_email') && !RX.email.test(val('guest_email'))) { showError('guest_email', 'Enter a valid email address for your receipt.'); n++; }
        if (!RX.phone.test(val('delivery_phone'))) { showError('delivery_phone', 'Enter a valid phone number.'); n++; }
        var method = form.querySelector('input[name=delivery_method]:checked');
        if (method && method.value === 'delivery' && val('delivery_address').length < 5) {
            showError('delivery_address', 'Enter your delivery address or landmark.'); n++;
        }
        if (method && method.value === 'delivery' && val('delivery_city').length < 2) {
            showError('delivery_city', 'Enter the city or area.'); n++;
        }
        return n;
    });

    // ---- Admin: product -----------------------------------------------
    guard('product-form', function () {
        var n = 0;
        if (val('product_title').length < 2) { showError('product_title', 'Enter a product title.'); n++; }
        var price = parseFloat(val('product_price'));
        if (isNaN(price) || price <= 0) { showError('product_price', 'Enter a price greater than 0.'); n++; }
        if (!/^\d+$/.test(val('product_stock'))) { showError('product_stock', 'Whole number, 0 or more.'); n++; }
        ['product_cat', 'product_material'].forEach(function (id) {
            if (!val(id)) { showError(id, 'Required.'); n++; }
        });
        return n + checkImage('product_image');
    });

    // ---- Admin: category / material ---------------------------
    ['category-form', 'material-form'].forEach(function (id) {
        guard(id, function (form) {
            var input = form.querySelector('[data-validate=name]');
            if (input && input.value.trim().length < 2) { showError(input.id, 'At least 2 characters.'); return 1; }
            return 0;
        });
    });

    // ---- Image preview for any <input type=file data-preview="imgId"> ----
    document.querySelectorAll('input[type=file][data-preview]').forEach(function (input) {
        input.addEventListener('change', function () {
            var img = $(input.dataset.preview);
            var errBox = $(input.id + '-error');
            if (errBox) errBox.textContent = '';
            if (!input.files || !input.files[0] || !img) return;
            if (checkImage(input.id)) { input.value = ''; return; }
            img.src = URL.createObjectURL(input.files[0]);
        });
    });
})();
