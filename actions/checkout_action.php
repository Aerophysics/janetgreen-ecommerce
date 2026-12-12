<?php
/**
 * Checkout: validates delivery details and stock, then fixes the amount
 * and a server-generated payment reference in the session. The payment
 * page and the verification step both check against these values.
 */
require_once __DIR__ . '/../core/core.php';
require_post();
verify_csrf();

$isGuest = !is_logged_in();
$cid  = cart_customer_id();
$ip   = get_ip();
$cart = new CartController();

if ($cart->getCartCount($ip, $cid) < 1) {
    flash('error', 'Your cart is empty.');
    redirect('views/cart.php');
}
if ($problems = $cart->stockProblems($ip, $cid)) {
    flash('error', implode(' ', $problems) . ' Please update your cart.');
    redirect('views/cart.php');
}

$method  = ($_POST['delivery_method'] ?? '') === 'delivery' ? 'delivery' : 'pickup';
$name    = clean($_POST['delivery_name'] ?? '');
$phone   = clean($_POST['delivery_phone'] ?? '');
$address = clean($_POST['delivery_address'] ?? '');
$city    = clean($_POST['delivery_city'] ?? '');
$channel = ($_POST['payment_channel'] ?? '') === 'card' ? 'card' : 'mobile_money';

$errors = [];
if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors[] = 'Enter the recipient\'s name.';
if (!preg_match('/^[0-9+\-\s]{7,15}$/', $phone))     $errors[] = 'Enter a valid phone number.';
if ($method === 'delivery') {
    if (mb_strlen($address) < 5 || mb_strlen($address) > 200) $errors[] = 'Enter a delivery address (street, landmark or GhanaPost GPS).';
    if (mb_strlen($city) < 2 || mb_strlen($city) > 50)        $errors[] = 'Enter the city or area for delivery.';
}
$guestEmail = strtolower(clean($_POST['guest_email'] ?? ''));
if ($isGuest && (!filter_var($guestEmail, FILTER_VALIDATE_EMAIL) || strlen($guestEmail) > 50)) {
    $errors[] = 'Enter a valid email address for your receipt.';
}
if ($errors) {
    set_old($_POST);
    flash('error', implode(' ', $errors));
    redirect('views/checkout.php');
}

// Guest checkout: save the order under a guest record for this email and move the bag onto it,
// so payment, the Paystack webhook and the receipt e-mail work exactly as for an account.
if ($isGuest) {
    $guest = (new CustomerController())->guestForCheckout($guestEmail, $name, $phone, $city);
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
    $cart->mergeGuestCart($ip, $gid);              // bag kept by IP before checkout
    $_SESSION['guest_customer_id'] = $gid;
    $_SESSION['guest_email']       = $guestEmail;
    $cid = $gid;
    if ($problems = $cart->stockProblems($ip, $cid)) {
        flash('error', implode(' ', $problems) . ' Please update your cart.');
        redirect('views/cart.php');
    }
}
clear_old();

$fee      = $method === 'delivery' ? (float) DELIVERY_FEE : 0.0;
$subtotal = $cart->getCartTotal($ip, $cid);
$total    = round($subtotal + $fee, 2);

$_SESSION['checkout'] = [
    'reference'      => 'JGP-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(4))),
    'method'         => $method,
    'fee'            => $fee,
    'name'           => $name,
    'phone'          => $phone,
    'address'        => $method === 'delivery' ? $address . ', ' . $city : 'Pickup at shop — ' . STORE_ADDRESS,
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
