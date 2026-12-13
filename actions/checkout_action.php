<?php
/*
 * AI Declaration (Payment)
 * Your contribution: 75%
 *     I handled the Paystack account, keys and webhook set-up, choosing Mobile Money plus card, and
 *     testing live payments.
 *     Why I did this myself: the payment accounts and money flow belong to the owner and me, and I had
 *     to be sure every payment is recorded correctly.
 * AI contribution: 25% (Claude by Anthropic, through Claude Code)
 *     AI drafted the Paystack initialise, verify and webhook code from my instructions.
 *     Why AI: to follow Paystack's API documentation accurately and verify payments on the server.
 *     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
 *     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
 *     the live site, and can explain how this file works. I take responsibility for it.
 */
/**
 * Checkout (pickup only): validates contact details and stock, then fixes the amount
 * and a server-generated payment reference in the session. The payment
 * page and the verification step both check against these values.
 */
require_once __DIR__ . '/../core/core.php';
require_post();
verify_csrf();

$isGuest = !is_logged_in();
$cid  = cart_customer_id();
$bag  = guest_bag_key();   // the guest's own bag (cookie), not their network address
$cart = new CartController();

if ($cart->getCartCount($bag, $cid) < 1) {
    flash('error', 'Your cart is empty.');
    redirect('views/cart.php');
}
if ($problems = $cart->stockProblems($bag, $cid)) {
    flash('error', implode(' ', $problems) . ' Please update your cart.');
    redirect('views/cart.php');
}

$method  = 'pickup';                     // the shop does not deliver
$name    = clean_line($_POST['delivery_name'] ?? '');
$phone   = clean_phone($_POST['delivery_phone'] ?? '');
$channel = ($_POST['payment_channel'] ?? '') === 'card' ? 'card' : 'mobile_money';
$_POST['delivery_name'] = $name;          // so a redisplayed form shows the cleaned values
$_POST['delivery_phone'] = $phone;

$errors = [];
if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors[] = 'Enter the recipient\'s name.';
if (!valid_phone($phone))                            $errors[] = 'Enter a valid phone number, e.g. 0241234567.';
$guestEmail = clean_email($_POST['guest_email'] ?? '');
$_POST['guest_email'] = $guestEmail;
if ($isGuest && !valid_email($guestEmail)) {
    $errors[] = 'Enter a real email address for your receipt. We couldn\'t find a mail server for this one; check the spelling.';
}
if ($errors) {
    set_old($_POST);
    flash('error', implode(' ', $errors));
    redirect('views/checkout.php');
}

// Guest checkout: save the order under a guest record for this email and move the bag onto it,
// so payment, the Paystack webhook and the receipt e-mail work exactly as for an account.
if ($isGuest) {
    $guest = (new CustomerController())->guestForCheckout($guestEmail, $name, $phone, '');
    if (!$guest['success']) {
        set_old($_POST);
        flash('error', $guest['error']);
        redirect('views/checkout.php');
    }
    $gid = (int) $guest['customer_id'];
    if ($cid !== $gid) {
        // A reused guest record may still hold a bag from an abandoned checkout elsewhere: start clean.
        $cart->clearCustomerCart($gid);
    }
    if ($cid !== null && $cid !== $gid) {
        $cart->mergeCustomerCart($cid, $gid);      // bag from an earlier guest checkout in this session
    }
    $cart->mergeGuestCart($bag, $gid);              // guest bag (cookie key) from before checkout
    $_SESSION['guest_customer_id'] = $gid;
    $_SESSION['guest_email']       = $guestEmail;
    $cid = $gid;
    if ($problems = $cart->stockProblems($bag, $cid)) {
        flash('error', implode(' ', $problems) . ' Please update your cart.');
        redirect('views/cart.php');
    }
}
clear_old();

$fee      = 0.0;                          // pickup is free
$subtotal = $cart->getCartTotal($bag, $cid);
$total    = round($subtotal + $fee, 2);

$_SESSION['checkout'] = [
    'reference'      => 'JGP-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(4))),
    'method'         => $method,
    'fee'            => $fee,
    'name'           => $name,
    'phone'          => $phone,
    'address'        => 'Pickup at shop — ' . STORE_ADDRESS,
    'channel'        => $channel,
    'email'          => $isGuest ? $guestEmail : ($_SESSION['customer_email'] ?? ''),                     // Paystack opens straight on this method
    'subtotal'       => $subtotal,
    'total'          => $total,
    'amount_minor'   => (int) round($total * 100),  // pesewas
];

// Also store the checkout in the database: the Paystack webhook has no browser
// session, so this is what lets it finish the order if the customer closes the page.
$co = $_SESSION['checkout'];
(new OrderController())->savePendingPayment($co['reference'], $cid, $co['amount_minor'], [
    'method' => $co['method'], 'fee' => $co['fee'], 'name' => $co['name'], 'phone' => $co['phone'], 'address' => $co['address'],
]);

redirect('views/payment.php');
