<?php
namespace MotoParts\App\Controllers\Storefront;

use MotoParts\App\Core\CartCsrf;
use MotoParts\App\Core\View;
use MotoParts\App\Models\CartProduct;
use MotoParts\App\Services\CartService;

if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

final class CartController
{
    private CartService $cart;
    // Phase 62.1: set by update()/remove() after the CSRF check, so redirect() hands the ticked lines back to the view.
    private bool $keepSelection = false;

    // $json (phase 62.2, cart-quantity.php): login/role refusals answer in JSON (401/403) instead of a redirect.
    public function __construct(bool $json = false)
    {
        ini_set('display_errors', '0');
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        if (session_status() === PHP_SESSION_NONE) session_start();
        if ($json) {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            header('X-Content-Type-Options: nosniff');
            try { $user = \MotoParts\App\Middleware\Authenticate::current(); }
            catch (\Throwable $exception) { $this->json(503, ['ok' => false, 'message' => 'Không thể kiểm tra tài khoản. Vui lòng thử lại sau.']); }
            if (!$user) $this->json(401, ['ok' => false, 'message' => 'Vui lòng đăng nhập để mua hàng.', 'login' => true]);
            if ($user['role'] !== 'customer') {
                \MotoParts\App\Middleware\Authenticate::clearPurchase();
                $this->json(403, ['ok' => false, 'message' => 'Chỉ khách hàng được sử dụng chức năng này.']);
            }
        }
        \MotoParts\App\Middleware\Authenticate::requireCustomer(true);
        $this->cart = new CartService($_SESSION);
    }

    private function model(): CartProduct
    {
        require dirname(__DIR__, 3) . '/backend/config/database.php';
        return new CartProduct($conn);
    }

    private function databaseError(\Throwable $exception): string
    {
        error_log('MotoParts cart: ' . get_class($exception) . ' code=' . (int) $exception->getCode());
        return 'Không thể tải dữ liệu giỏ hàng. Vui lòng thử lại sau.';
    }

    private function redirect(string $message, string $type = 'danger'): void
    {
        if ($this->keepSelection) $this->storeSelection();
        $_SESSION['cart_flash'] = ['message' => $message, 'type' => $type];
        // Fixed local destination; no caller-supplied return URL.
        header('Location: ../pages/cart.php', true, 303);
        exit;
    }

    private function post(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ../pages/cart.php', true, 303);
            exit;
        }
        if (!CartCsrf::valid($_POST['csrf_token'] ?? null)) {
            $this->redirect('Phiên gửi biểu mẫu không hợp lệ. Vui lòng thử lại.');
        }
    }

    // Phase 62.1: "Cập nhật giỏ hàng" / "Xóa" post the lines that were ticked (keep[]). Only integer IDs still in
    // the cart are kept, for the next cart page only; nothing else from the request is used.
    private function storeSelection(): void
    {
        $cart = $this->cart->read();
        $keep = [];
        foreach (is_array($_POST['keep'] ?? null) ? $_POST['keep'] : [] as $value) {
            $id = CartService::integer($value);
            if ($id !== null && isset($cart[$id])) $keep[$id] = $id;
        }
        $_SESSION['cart_selected'] = array_values($keep);
    }

    public function index(): void
    {
        $products = [];
        $total = 0;
        $error = '';
        $notice = '';
        $flash = $_SESSION['cart_flash'] ?? null;
        // Lines are unticked on every visit, except the ones kept by the "Cập nhật giỏ hàng" / "Xóa" just posted.
        $kept = is_array($_SESSION['cart_selected'] ?? null) ? $_SESSION['cart_selected'] : [];
        unset($_SESSION['cart_flash'], $_SESSION['cart_selected']);
        $selectedIds = [];
        $selectedTotal = 0;
        $csrfToken = CartCsrf::token();
        try {
            $ids = array_keys($this->cart->read());
            $rows = $ids ? $this->model()->findMany($ids) : [];
            [$products, $total, $changed] = $this->cart->reconcile($rows);
            foreach ($products as $product) {
                if (!in_array((int) $product['id'], $kept, true)) continue;
                $selectedIds[] = (int) $product['id'];
                $selectedTotal += $product['subtotal'];
            }
            if ($changed) $notice = 'Giỏ hàng đã được điều chỉnh theo tồn kho hiện tại; sản phẩm không còn hoặc hết hàng đã được loại bỏ.';
        } catch (\Throwable $exception) {
            http_response_code(503);
            $error = $this->databaseError($exception);
        }
        View::storefront('storefront/cart/index', compact('products', 'total', 'error', 'notice', 'flash', 'csrfToken', 'selectedIds', 'selectedTotal'));
    }

    // "Mua ngay" failure: back to the product page (validated integer ID only) with the message. Without a
    // valid ID there is no product page, so the message goes to the cart page like "Thêm vào giỏ hàng".
    private function backToProduct(?int $id, string $message): void
    {
        if ($id === null) $this->redirect($message);
        $_SESSION['product_flash'] = $message;
        header('Location: ../pages/product-detail.php?id=' . $id, true, 303);
        exit;
    }

    // "Thêm vào giỏ hàng" (action=add_to_cart or none) and "Mua ngay" (action=buy_now) share this form
    // handler: same login/role/CSRF checks. Phase 62: "Mua ngay" no longer touches the cart. It refuses a
    // quantity over the stock of that product alone, replaces the whole checkout list with this one product
    // (so it never merges with an earlier "Mua ngay" or the cart) and goes to checkout; no order is created here.
    public function add(): void
    {
        $this->post();
        $buyNow = ($_POST['action'] ?? null) === 'buy_now';
        $id = CartService::integer($_POST['product_id'] ?? null);
        $quantity = CartService::integer($_POST['quantity'] ?? null);
        $fail = function (string $message) use ($buyNow, $id): void {
            $buyNow ? $this->backToProduct($id, $message) : $this->redirect($message);
        };
        if ($id === null || $quantity === null) $fail('Mã sản phẩm hoặc số lượng không hợp lệ.');
        try {
            $product = $this->model()->find($id);
            if (!$product) $fail('Sản phẩm không còn tồn tại.');
            if ((int) $product['stock'] < 1) $fail('Sản phẩm đã hết hàng.');
            if ($buyNow && $quantity > (int) $product['stock']) {
                $fail('Số lượng vượt tồn kho: chỉ còn ' . (int) $product['stock'] . ' sản phẩm.');
            }
            if ($buyNow) {
                $this->cart->setCheckout([$id => $quantity], 'buy_now');
                // Fixed local destination; the order is only created by "Đặt hàng" on the checkout page.
                header('Location: ../pages/checkout.php', true, 303);
                exit;
            }
            $limited = $this->cart->add($product, $quantity);
        } catch (\Throwable $exception) {
            $fail($this->databaseError($exception));
        }
        $this->redirect($limited ? 'Số lượng vượt tồn kho; đã giới hạn theo số hàng hiện có.' : 'Đã thêm sản phẩm vào giỏ hàng.', $limited ? 'warning' : 'success');
    }

    // Phase 62: "Tiến hành thanh toán" posts the ticked lines (selected[]). Every ID must be an integer that is
    // in the cart; quantities come from the cart, never from the request. The checkout list is replaced.
    public function checkoutSelected(): void
    {
        $this->post();
        $selected = $_POST['selected'] ?? null;
        if (!is_array($selected) || !$selected) $this->redirect('Vui lòng chọn ít nhất một sản phẩm.');
        $cart = $this->cart->read();
        $items = [];
        foreach ($selected as $value) {
            $id = CartService::integer($value);
            if ($id === null) $this->redirect('Mã sản phẩm không hợp lệ.');
            if (!isset($cart[$id])) $this->redirect('Sản phẩm không có trong giỏ hàng.');
            $items[$id] = $cart[$id];
        }
        $this->cart->setCheckout($items, 'cart');
        header('Location: ../pages/checkout.php', true, 303);
        exit;
    }

    private function json(int $status, array $data): void
    {
        http_response_code($status);
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    // Phase 62.2: the cart quantity box saves itself (fetch POST, cart CSRF). One line per request: the ID must be an
    // integer in the cart, the quantity an integer >= 1 (0 no longer removes; "Xóa" does). Over the stock it is saved
    // as the stock with "Chỉ còn X sản phẩm". The answer carries the quantity really saved.
    public function quantity(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Allow: POST');
            $this->json(405, ['ok' => false, 'message' => 'Phương thức không được hỗ trợ.']);
        }
        if (!CartCsrf::valid($_POST['csrf_token'] ?? null)) {
            $this->json(403, ['ok' => false, 'message' => 'Phiên gửi biểu mẫu không hợp lệ. Vui lòng tải lại trang.']);
        }
        $cart = $this->cart->read();
        $id = CartService::integer($_POST['id'] ?? null);
        if ($id === null) $this->json(422, ['ok' => false, 'message' => 'Mã sản phẩm không hợp lệ.']);
        if (!isset($cart[$id])) $this->json(404, ['ok' => false, 'message' => 'Sản phẩm không có trong giỏ hàng.']);
        $quantity = CartService::integer($_POST['quantity'] ?? null);
        if ($quantity === null) {
            $this->json(422, ['ok' => false, 'quantity' => $cart[$id], 'message' => 'Số lượng phải là số nguyên từ 1 trở lên.']);
        }
        try {
            $product = $this->model()->find($id);
            if (!$product) $this->json(409, ['ok' => false, 'quantity' => $cart[$id], 'message' => 'Sản phẩm không còn tồn tại.']);
            $stock = (int) $product['stock'];
            if ($stock < 1) $this->json(409, ['ok' => false, 'quantity' => $cart[$id], 'message' => 'Sản phẩm đã hết hàng.']);
            $saved = min($quantity, $stock);
            $this->cart->update([$id => $saved], [$product]);
        } catch (\Throwable $exception) {
            $this->json(503, ['ok' => false, 'quantity' => $cart[$id], 'message' => $this->databaseError($exception)]);
        }
        $subtotal = (float) $product['price'] * $saved;
        $this->json(200, [
            'ok' => true,
            'quantity' => $saved,
            'subtotal' => $subtotal,
            'subtotal_text' => \MotoParts\App\Core\Money::format($subtotal),
            'cart_count' => $this->cart->totalQuantity(),
            'message' => $saved < $quantity ? 'Chỉ còn ' . $stock . ' sản phẩm' : '',
        ]);
    }

    public function update(): void
    {
        $this->post();
        $this->keepSelection = true;
        $input = $_POST['quantities'] ?? null;
        if (!is_array($input) || !$input) $this->redirect('Số lượng không hợp lệ.');
        $quantities = [];
        $current = $this->cart->read();
        foreach ($input as $key => $value) {
            $id = CartService::integer($key);
            $quantity = CartService::integer($value, true);
            if ($id === null || $quantity === null) $this->redirect('Mã sản phẩm hoặc số lượng không hợp lệ.');
            if (!isset($current[$id])) $this->redirect('Sản phẩm không có trong giỏ hàng.');
            $quantities[$id] = $quantity;
        }
        try {
            $products = $this->model()->findMany(array_keys($quantities));
            $this->cart->update($quantities, $products);
        } catch (\InvalidArgumentException $exception) {
            $this->redirect($exception->getMessage());
        } catch (\Throwable $exception) {
            $this->redirect($this->databaseError($exception));
        }
        $this->redirect('Đã cập nhật giỏ hàng.', 'success');
    }

    public function remove(): void
    {
        $this->post();
        $this->keepSelection = true;
        $id = CartService::integer($_POST['id'] ?? null);
        if ($id === null) $this->redirect('Mã sản phẩm không hợp lệ.');
        if (!$this->cart->remove($id)) $this->redirect('Sản phẩm không có trong giỏ hàng.');
        $this->redirect('Đã xóa sản phẩm khỏi giỏ hàng.', 'success');
    }
}
