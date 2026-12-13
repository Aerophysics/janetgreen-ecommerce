<?php
/*
 * AI Declaration (Models / classes)
 * Your contribution: 69%
 *     I handled the data the business needs (products, bags, orders, payments, customers), the rules
 *     on top of it, and checking the queries.
 *     Why I did this myself: the data model reflects how the business actually works.
 * AI contribution: 31% (Claude by Anthropic, through Claude Code)
 *     AI drafted the prepared-statement database queries from my instructions.
 *     Why AI: to write secure prepared statements consistently.
 *     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
 *     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
 *     the live site, and can explain how this file works. I take responsibility for it.
 */
/**
 * Model: shopping cart.
 * Guests: rows keyed by the browser's guest bag key, guest_bag_key() in core.php (stored in ip_add, c_id NULL).
 * Logged-in customers: rows keyed by c_id. Guest rows are merged on login.
 */
class CartClass extends Database
{
    /** WHERE fragment that selects the current owner's cart rows. */
    private function owner(string $guestKey, ?int $cid): array
    {
        return $cid
            ? ['cart.c_id = ?', 'i', [$cid]]
            : ['cart.ip_add = ? AND cart.c_id IS NULL', 's', [$guestKey]];
    }

    public function isInCart(int $productId, string $guestKey, ?int $cid): bool
    {
        [$w, $t, $p] = $this->owner($guestKey, $cid);
        return $this->fetchOne("SELECT cart_id FROM cart WHERE cart.p_id = ? AND $w",
                               'i' . $t, array_merge([$productId], $p)) !== null;
    }

    public function addToCart(int $productId, int $qty, string $guestKey, ?int $cid): bool
    {
        $this->insert('INSERT INTO cart (p_id, ip_add, c_id, qty) VALUES (?, ?, ?, ?)',
                      'isii', [$productId, $guestKey, $cid, $qty]);
        return true;
    }

    public function getQtyInCart(int $productId, string $guestKey, ?int $cid): int
    {
        [$w, $t, $p] = $this->owner($guestKey, $cid);
        return (int) $this->fetchValue("SELECT COALESCE(SUM(qty), 0) FROM cart WHERE cart.p_id = ? AND $w",
                                       'i' . $t, array_merge([$productId], $p));
    }

    public function getCartItems(string $guestKey, ?int $cid): array
    {
        [$w, $t, $p] = $this->owner($guestKey, $cid);
        return $this->fetchAll(
            "SELECT cart.*, products.product_title, products.product_price, products.product_image,
                    products.product_stock, (cart.qty * products.product_price) AS line_total,
                    c.cat_name, m.material_name
             FROM cart JOIN products ON cart.p_id = products.product_id
             LEFT JOIN categories c ON c.cat_id = products.product_cat
             LEFT JOIN materials m  ON m.material_id = products.product_material
             WHERE $w ORDER BY cart.cart_id",
            $t, $p
        );
    }

    /** Total number of units in the cart. */
    public function getCartCount(string $guestKey, ?int $cid): int
    {
        [$w, $t, $p] = $this->owner($guestKey, $cid);
        return (int) $this->fetchValue("SELECT COALESCE(SUM(qty), 0) FROM cart WHERE $w", $t, $p);
    }

    public function getCartTotal(string $guestKey, ?int $cid): float
    {
        [$w, $t, $p] = $this->owner($guestKey, $cid);
        return (float) $this->fetchValue(
            "SELECT COALESCE(SUM(cart.qty * products.product_price), 0)
             FROM cart JOIN products ON cart.p_id = products.product_id WHERE $w",
            $t, $p
        );
    }

    public function removeFromCart(int $productId, string $guestKey, ?int $cid): bool
    {
        [$w, $t, $p] = $this->owner($guestKey, $cid);
        return $this->execute("DELETE FROM cart WHERE cart.p_id = ? AND $w", 'i' . $t, array_merge([$productId], $p)) > 0;
    }

    public function updateQty(int $productId, int $newQty, string $guestKey, ?int $cid): bool
    {
        if ($newQty < 1) {
            return false;
        }
        [$w, $t, $p] = $this->owner($guestKey, $cid);
        $this->execute("UPDATE cart SET qty = ? WHERE cart.p_id = ? AND $w", 'ii' . $t, array_merge([$newQty, $productId], $p));
        return true;
    }

    public function emptyCart(string $guestKey, ?int $cid): void
    {
        [$w, $t, $p] = $this->owner($guestKey, $cid);
        $this->execute("DELETE FROM cart WHERE $w", $t, $p);
    }

    /** On login: move this IP's guest rows into the customer's cart (combining duplicates). */
    public function mergeGuestCart(string $guestKey, int $cid): void
    {
        $guestRows = $this->fetchAll('SELECT cart_id, p_id, qty FROM cart WHERE ip_add = ? AND c_id IS NULL', 's', [$guestKey]);
        foreach ($guestRows as $row) {
            $existing = $this->fetchOne('SELECT cart_id FROM cart WHERE c_id = ? AND p_id = ?', 'ii', [$cid, $row['p_id']]);
            if ($existing) {
                $this->execute('UPDATE cart SET qty = qty + ? WHERE cart_id = ?', 'ii', [$row['qty'], $existing['cart_id']]);
                $this->execute('DELETE FROM cart WHERE cart_id = ?', 'i', [$row['cart_id']]);
            } else {
                $this->execute('UPDATE cart SET c_id = ? WHERE cart_id = ?', 'ii', [$cid, $row['cart_id']]);
            }
        }
    }

    /** Moves one customer's cart rows onto another (guest checkout → account, or guest → guest). */
    public function mergeCustomerCart(int $fromCid, int $toCid): void
    {
        if ($fromCid === $toCid) {
            return;
        }
        foreach ($this->fetchAll('SELECT cart_id, p_id, qty FROM cart WHERE c_id = ?', 'i', [$fromCid]) as $row) {
            $existing = $this->fetchOne('SELECT cart_id FROM cart WHERE c_id = ? AND p_id = ?', 'ii', [$toCid, $row['p_id']]);
            if ($existing) {
                $this->execute('UPDATE cart SET qty = qty + ? WHERE cart_id = ?', 'ii', [$row['qty'], $existing['cart_id']]);
                $this->execute('DELETE FROM cart WHERE cart_id = ?', 'i', [$row['cart_id']]);
            } else {
                $this->execute('UPDATE cart SET c_id = ? WHERE cart_id = ?', 'ii', [$toCid, $row['cart_id']]);
            }
        }
    }
}
