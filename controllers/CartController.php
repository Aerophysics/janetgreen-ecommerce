<?php
/*
 * AI Declaration (Controllers)
 * Your contribution: 73%
 *     I handled the MVC structure from the course labs and the rules each step must follow (guest
 *     checkout, bag merge on login, order states).
 *     Why I did this myself: the business rules are what the system is for, so I decided them.
 * AI contribution: 27% (Claude by Anthropic, through Claude Code)
 *     AI drafted the controller methods that link the actions to the classes from my instructions.
 *     Why AI: to write the routine glue code quickly once the rules were set.
 *     Implications: AI can produce code that looks right but hides mistakes or security gaps, and
 *     leaning on it risks not understanding my own system. So I reviewed every change, tested it on
 *     the live site, and can explain how this file works. I take responsibility for it.
 */
/**
 * Controller: shopping cart. Enforces stock limits before touching the Model.
 */
class CartController
{
    private $model;
    private $products;

    public function __construct()
    {
        $this->model    = new CartClass();
        $this->products = new ProductClass();
    }

    public function isInCart(int $pid, string $guestKey, ?int $cid): bool
    {
        return $this->model->isInCart($pid, $guestKey, $cid);
    }

    public function addToCart(int $pid, int $qty, string $guestKey, ?int $cid): array
    {
        $product = $this->products->getProductById($pid);
        if (!$product) {
            return ['success' => false, 'error' => 'Product not found.'];
        }
        if ((int) $product['product_stock'] < 1) {
            return ['success' => false, 'error' => 'Sorry, this item is out of stock.'];
        }
        if ($this->model->isInCart($pid, $guestKey, $cid)) {
            return ['success' => false, 'error' => 'This item is already in your cart. Go to cart to update quantity.'];
        }
        $qty = max(1, min($qty, (int) $product['product_stock']));
        $this->model->addToCart($pid, $qty, $guestKey, $cid);
        return ['success' => true, 'title' => $product['product_title']];
    }

    public function getCartItems(string $guestKey, ?int $cid): array { return $this->model->getCartItems($guestKey, $cid); }
    public function getCartCount(string $guestKey, ?int $cid): int   { return $this->model->getCartCount($guestKey, $cid); }
    public function getCartTotal(string $guestKey, ?int $cid): float { return $this->model->getCartTotal($guestKey, $cid); }

    public function removeFromCart(int $pid, string $guestKey, ?int $cid): bool
    {
        return $this->model->removeFromCart($pid, $guestKey, $cid);
    }

    /** Returns a warning message if a quantity had to be capped at available stock. */
    public function updateQty(int $pid, int $qty, string $guestKey, ?int $cid): ?string
    {
        $product = $this->products->getProductById($pid);
        if (!$product || $qty < 1) {
            return null;
        }
        $stock = (int) $product['product_stock'];
        if ($stock < 1) {
            return $product['product_title'] . ' is out of stock — please remove it.';
        }
        $warning = null;
        if ($qty > $stock) {
            $qty     = $stock;
            $warning = 'Only ' . $stock . ' of ' . $product['product_title'] . ' available — quantity adjusted.';
        }
        $this->model->updateQty($pid, $qty, $guestKey, $cid);
        return $warning;
    }

    public function mergeGuestCart(string $guestKey, int $cid): void
    {
        $this->model->mergeGuestCart($guestKey, $cid);
    }

    public function clearCustomerCart(int $cid): void
    {
        $this->model->emptyCart('', $cid);
    }

    public function mergeCustomerCart(int $fromCid, int $toCid): void
    {
        $this->model->mergeCustomerCart($fromCid, $toCid);
    }

    /** Lists problems (out of stock / not enough stock) that block checkout. */
    public function stockProblems(string $guestKey, ?int $cid): array
    {
        $problems = [];
        foreach ($this->model->getCartItems($guestKey, $cid) as $item) {
            if ((int) $item['qty'] > (int) $item['product_stock']) {
                $problems[] = $item['product_stock'] > 0
                    ? 'Only ' . $item['product_stock'] . ' of "' . $item['product_title'] . '" left in stock.'
                    : '"' . $item['product_title'] . '" is now out of stock.';
            }
        }
        return $problems;
    }
}
