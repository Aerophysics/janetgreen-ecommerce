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
/**
 * Shared server-side validation for add/update product actions.
 * Returns [$data, $errors]. Not reachable directly (see actions/.htaccess).
 */
function read_product_input(array $in): array
{
    $d = [
        'title'    => clean($in['product_title'] ?? ''),
        'cat'      => positive_int($in['product_cat'] ?? null),
        'material' => positive_int($in['product_material'] ?? null),
        'price'    => filter_var($in['product_price'] ?? '', FILTER_VALIDATE_FLOAT),
        'stock'    => filter_var($in['product_stock'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]),
        'desc'     => clean($in['product_desc'] ?? ''),
        'keywords' => clean($in['product_keywords'] ?? ''),
    ];
    $errors = [];
    if (mb_strlen($d['title']) < 2 || mb_strlen($d['title']) > 200) $errors[] = 'Title must be 2–200 characters.';
    if (!$d['cat'] || !$d['material'])             $errors[] = 'Choose a category and material.';
    if ($d['price'] === false || $d['price'] <= 0 || $d['price'] > 1000000) $errors[] = 'Enter a valid price.';
    if ($d['stock'] === false)                                      $errors[] = 'Stock must be a whole number (0 or more).';
    if (mb_strlen($d['desc']) > 5000)                               $errors[] = 'Description is too long.';
    if (mb_strlen($d['keywords']) > 200)                            $errors[] = 'Keywords must be 200 characters or fewer.';

    $d['price'] = round((float) $d['price'], 2);
    $d['stock'] = (int) $d['stock'];
    return [$d, $errors];
}
