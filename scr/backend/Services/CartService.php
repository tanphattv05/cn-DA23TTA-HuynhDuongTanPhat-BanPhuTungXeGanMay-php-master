<?php
namespace MotoParts\App\Services;

if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

final class CartService
{
    private array $session;

    public function __construct(array &$session)
    {
        $this->session =& $session;
    }

    public static function integer($value, bool $allowZero = false): ?int
    {
        if (!is_int($value) && !is_string($value)) return null;
        if (!preg_match('/\A(?:0|[1-9][0-9]{0,9})\z/', (string) $value)) return null;
        $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => [
            'min_range' => $allowZero ? 0 : 1, 'max_range' => 2147483647
        ]]);
        return $number === false ? null : $number;
    }

    public function read(): array
    {
        $cart = [];
        foreach (is_array($this->session['cart'] ?? null) ? $this->session['cart'] : [] as $key => $value) {
            $id = self::integer($key);
            $quantity = self::integer($value);
            if ($id !== null && $quantity !== null) $cart[$id] = $quantity;
        }
        return $cart;
    }

    // Phase 62: the checkout list is separate from the cart. $_SESSION['checkout_items'] (product_id => quantity)
    // is what the checkout page shows and orders; $_SESSION['checkout_source'] says where it came from:
    // 'buy_now' (one product from "Mua ngay", the cart is not touched) or 'cart' (the lines ticked in the cart).
    public const SOURCES = ['buy_now', 'cart'];

    private static function quantities($input): array
    {
        $items = [];
        foreach (is_array($input) ? $input : [] as $key => $value) {
            $id = self::integer($key);
            $quantity = self::integer($value);
            if ($id !== null && $quantity !== null) $items[$id] = $quantity;
        }
        return $items;
    }

    public function checkoutItems(): array
    {
        if (!in_array($this->session['checkout_source'] ?? null, self::SOURCES, true)) return [];
        return self::quantities($this->session['checkout_items'] ?? null);
    }

    public function checkoutSource(): ?string
    {
        $source = $this->session['checkout_source'] ?? null;
        return in_array($source, self::SOURCES, true) && $this->checkoutItems() ? $source : null;
    }

    // Each call replaces the whole list, so a "Mua ngay" never merges with an earlier one.
    public function setCheckout(array $items, string $source): void
    {
        if (!in_array($source, self::SOURCES, true)) throw new \InvalidArgumentException('Nguồn thanh toán không hợp lệ.');
        $this->session['checkout_items'] = self::quantities($items);
        $this->session['checkout_source'] = $source;
    }

    public function clearCheckout(): void
    {
        unset($this->session['checkout_items'], $this->session['checkout_source']);
    }

    // Same rule as reconcile() for the cart: a missing / hidden product is dropped, a quantity over the current
    // stock is lowered to the stock, zero stock drops the line. Returns true when the list changed.
    public function reconcileCheckout(array $products): bool
    {
        $items = $this->checkoutItems();
        $byId = array_column($products, null, 'id');
        $next = [];
        foreach ($items as $id => $quantity) {
            if (!isset($byId[$id])) continue;
            $quantity = min($quantity, max(0, (int) $byId[$id]['stock']));
            if ($quantity > 0) $next[$id] = $quantity;
        }
        if ($next === $items) return false;
        $this->session['checkout_items'] = $next;
        return true;
    }

    // After an order from the cart: only the ordered products leave the cart; unticked lines stay.
    public function removeMany(array $ids): void
    {
        $cart = $this->read();
        foreach ($ids as $id) unset($cart[(int) $id]);
        $this->session['cart'] = $cart;
    }

    public function totalQuantity(): int
    {
        return array_sum($this->read());
    }

    public function add(array $product, int $quantity): bool
    {
        $cart = $this->read();
        $id = (int) $product['id'];
        $wanted = ($cart[$id] ?? 0) + $quantity;
        $cart[$id] = min($wanted, (int) $product['stock']);
        $this->session['cart'] = $cart;
        return $wanted > (int) $product['stock'];
    }

    public function update(array $quantities, array $products): void
    {
        $cart = $this->read();
        $byId = array_column($products, null, 'id');
        // Validate every line before replacing the session cart.
        foreach ($quantities as $id => $quantity) {
            if (!isset($cart[$id])) throw new \InvalidArgumentException('Sản phẩm không có trong giỏ hàng.');
            if ($quantity === 0) {
                unset($cart[$id]);
                continue;
            }
            if (!isset($byId[$id])) throw new \InvalidArgumentException('Sản phẩm không còn tồn tại.');
            if ((int) $byId[$id]['stock'] < 1) throw new \InvalidArgumentException('Sản phẩm đã hết hàng.');
            if ($quantity > (int) $byId[$id]['stock']) throw new \InvalidArgumentException('Số lượng vượt tồn kho. Giỏ hàng chưa được cập nhật.');
            $cart[$id] = $quantity;
        }
        $this->session['cart'] = $cart;
    }

    public function remove(int $id): bool
    {
        $cart = $this->read();
        if (!isset($cart[$id])) return false;
        unset($cart[$id]);
        $this->session['cart'] = $cart;
        return true;
    }

    public function reconcile(array $products): array
    {
        $cart = $this->read();
        $next = [];
        $rows = [];
        $total = 0;
        foreach ($products as $product) {
            $id = (int) $product['id'];
            $quantity = min($cart[$id] ?? 0, max(0, (int) $product['stock']));
            if ($quantity < 1) continue;
            $next[$id] = $quantity;
            $product['quantity'] = $quantity;
            $product['subtotal'] = (float) $product['price'] * $quantity;
            $total += $product['subtotal'];
            $rows[] = $product;
        }
        $changed = $next != ($this->session['cart'] ?? []);
        $this->session['cart'] = $next;
        return [$rows, $total, $changed];
    }
}
