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
require_once __DIR__ . '/_product_input.php';
require_admin();
require_post();
verify_csrf();

[$data, $errors] = read_product_input($_POST);
if ($errors) {
    set_old($_POST);
    flash('error', implode(' ', $errors));
    redirect('views/admin/product.php');
}

$upload = handle_image_upload('product_image', 'products');
if (!$upload['ok']) {
    set_old($_POST);
    flash('error', $upload['error']);
    redirect('views/admin/product.php');
}
$data['image'] = $upload['filename'];

$extras = handle_image_uploads('gallery', 'products', ProductController::MAX_EXTRA_IMAGES);
if (!$extras['ok']) {
    delete_image($data['image'], 'products');
    set_old($_POST);
    flash('error', $extras['error']);
    redirect('views/admin/product.php');
}

$controller = new ProductController();
$result     = $controller->addProduct($data);
if (!$result['success']) {
    foreach (array_merge([$data['image']], $extras['filenames']) as $f) {
        delete_image($f, 'products');
    }
    set_old($_POST);
    flash('error', $result['error']);
    redirect('views/admin/product.php');
}

$controller->addProductImages($result['product_id'], $extras['filenames']);

clear_old();
flash('success', 'Product "' . $data['title'] . '" added.');
redirect('views/admin/products.php');
