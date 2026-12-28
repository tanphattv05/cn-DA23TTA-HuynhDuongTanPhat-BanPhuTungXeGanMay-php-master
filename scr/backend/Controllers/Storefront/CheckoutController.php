<?php
namespace MotoParts\App\Controllers\Storefront;

use MotoParts\App\Core\CartCsrf;
use MotoParts\App\Core\View;
use MotoParts\App\Models\Checkout;
use MotoParts\App\Models\ShippingAddress;
use MotoParts\App\Middleware\Authenticate;
use MotoParts\App\Services\CartService;
use MotoParts\App\Services\CheckoutService;

if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

final class CheckoutController
{
    public function __construct()
    {
        ini_set('display_errors', '0');
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        // Keep the PHP session lock until commit AND token/cart updates complete.
        if (session_status() === PHP_SESSION_NONE) session_start();
        Authenticate::requireCustomer(true);
    }

    private function model(): Checkout
    {
        require dirname(__DIR__, 3) . '/backend/config/database.php';
        return new Checkout($conn);
    }

    private function redirect(string $page): void
    {
        header('Location: ../pages/' . $page, true, 303);
        exit;
    }

    private function userId(): int
    {
        return Authenticate::requireCustomer(true)['id'];
    }

    private function databaseError(\Throwable $exception): string
    {
        error_log('MotoParts checkout: ' . get_class($exception) . ' code=' . (int) $exception->getCode());
        return 'Không thể xử lý thanh toán. Vui lòng thử lại sau.';
    }

    private function submissionToken(): string
    {
        if (empty($_SESSION['checkout_submit_token']) || !is_string($_SESSION['checkout_submit_token'])) {
            $_SESSION['checkout_submit_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['checkout_submit_token'];
    }

    private function recipient(array $input): array
    {
        $data = [];
        $errors = [];
        $labels = ['fullname' => 'Họ và tên', 'phone' => 'Số điện thoại', 'address' => 'Địa chỉ', 'note' => 'Ghi chú'];
        foreach (['fullname' => 100, 'phone' => 20, 'address' => 500, 'note' => 500] as $key => $limit) {
            $value = $input[$key] ?? '';
            if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
                $errors[] = $labels[$key] . ' không hợp lệ.';
                $value = '';
            }
            $value = preg_replace('/\A\s+|\s+\z/u', '', $value);
            if ($key === 'phone') $value = preg_replace('/\s+/u', '', $value);
            if (mb_strlen($value, 'UTF-8') > $limit) $errors[] = $labels[$key] . ' không được vượt quá ' . $limit . ' ký tự.';
            if ($key !== 'note' && $value === '') $errors[] = $labels[$key] . ' là bắt buộc.';
            // Bound flash-session size while retaining ordinary invalid values.
            $data[$key] = mb_substr($value, 0, $limit + 1, 'UTF-8');
        }
        // Phase 39: shared phone rule; the order stores the normalized number.
        $phone = \MotoParts\App\Core\Phone::normalize($data['phone']);
        if ($phone === null) $errors[] = \MotoParts\App\Core\Phone::MESSAGE;
        else $data['phone'] = $phone;
        return [$data, array_unique($errors)];
    }

    // Phase 62: no valid checkout list -> back to the cart with this message.
    private function noItems(): void
    {
        $_SESSION['cart_flash'] = ['type' => 'warning', 'message' => 'Vui lòng chọn sản phẩm để thanh toán.'];
        $this->redirect('cart.php');
    }

    // "Quay lại": the cart for a cart checkout, the product page (integer ID only) for "Mua ngay".
    private static function back(?string $source, array $items): array
    {
        $id = array_key_first($items);
        if ($source === 'buy_now' && is_int($id)) return ['product-detail.php?id=' . $id, 'Quay lại sản phẩm'];
        return ['cart.php', 'Quay lại giỏ hàng'];
    }

    public function index(): void
    {
        $cart = new CartService($_SESSION);
        $source = $cart->checkoutSource();
        if ($source === null) $this->noItems();
        [$backUrl, $backLabel] = self::back($source, $cart->checkoutItems());
        $products = [];
        $savedAddresses = [];
        $total = '0.00';
        $error = $_SESSION['checkout_error'] ?? '';
        $old = $_SESSION['checkout_old'] ?? [];
        unset($_SESSION['checkout_error'], $_SESSION['checkout_old']);
        $unavailable = false;
        $csrfToken = CartCsrf::token();
        $submitToken = $this->submissionToken();
        try {
            $model = $this->model();
            $userId = $this->userId();
            if ($userId !== null) {
                $user = $model->user($userId);
                if (!$user) throw new \DomainException('Tài khoản không còn hợp lệ. Vui lòng đăng nhập lại.');
                if ($user['role'] === 'customer') {
                    try { $savedAddresses = (new ShippingAddress(Authenticate::connection()))->all($userId); }
                    catch (\mysqli_sql_exception $e) { if ($e->getCode() !== 1146) throw $e; }
                    // Existing checkout drafts, even empty fields, always take precedence.
                    if (!$old && $savedAddresses && (int) $savedAddresses[0]['is_default'] === 1) {
                        $default = $savedAddresses[0];
                        $old = ['fullname'=>$default['fullname'], 'phone'=>$default['phone'], 'address'=>$default['address'], 'address_id'=>(string) $default['id']];
                    }
                }
                $old['fullname'] = $old['fullname'] ?? $user['fullname'];
                $old['phone'] = $old['phone'] ?? ($user['phone'] ?? '');
            }
            $rows = $model->products(array_keys($cart->checkoutItems()));
            // Stock changed since the list was made: adjust it like the cart, then send the customer back.
            if ($cart->reconcileCheckout($rows) || !$cart->checkoutItems()) {
                $message = 'Sản phẩm thanh toán đã thay đổi theo tồn kho. Vui lòng kiểm tra trước khi thanh toán.';
                $_SESSION['checkout_old'] = $old;
                if ($error !== '') $_SESSION['checkout_error'] = $error;
                if (!$cart->checkoutItems()) $cart->clearCheckout();
                if ($source === 'buy_now' && $backUrl !== 'cart.php') {
                    $_SESSION['product_flash'] = $message;
                    $this->redirect($backUrl);
                }
                $_SESSION['cart_flash'] = ['type' => 'warning', 'message' => $message];
                $this->redirect('cart.php');
            }
            [$products, $total] = (new CheckoutService($model))->summarize(CheckoutService::normalize($cart->checkoutItems()), $rows);
        } catch (\DomainException $exception) {
            http_response_code(409);
            $error = $exception->getMessage();
            $unavailable = true;
        } catch (\Throwable $exception) {
            http_response_code(503);
            $error = $this->databaseError($exception);
            $unavailable = true;
            $_SESSION['checkout_old'] = $old;
        }
        View::storefront('storefront/checkout/index', compact('products', 'total', 'error', 'old', 'csrfToken', 'submitToken', 'unavailable', 'savedAddresses', 'backUrl', 'backLabel'));
    }

    public function place(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('checkout.php');
        if (!CartCsrf::valid($_POST['csrf_token'] ?? null)) {
            $_SESSION['checkout_error'] = 'Phiên gửi biểu mẫu không hợp lệ. Vui lòng thử lại.';
            $this->redirect('checkout.php');
        }
        $token = $_POST['submit_token'] ?? null;
        if (!is_string($token) || empty($_SESSION['checkout_submit_token'])
            || !hash_equals($_SESSION['checkout_submit_token'], $token)) {
            $_SESSION['checkout_error'] = 'Phiếu đặt hàng đã được xử lý hoặc hết hiệu lực. Vui lòng kiểm tra lại.';
            $this->redirect('checkout.php');
        }
        $cart = new CartService($_SESSION);
        $source = $cart->checkoutSource();
        $items = $cart->checkoutItems();
        if ($source === null) $this->noItems();
        try {
            $userId = $this->userId();
            $input = $_POST;
            $selected = $_POST['address_id'] ?? '';
            // Keep only bounded recipient fields in session, never a client-supplied user ID.
            [$draft] = $this->recipient($input);
            $_SESSION['checkout_old'] = $draft + ['address_id'=>''];
            if ($selected !== '') {
                $id = CartService::integer($selected);
                if (!$id || $userId === null || ($_SESSION['user']['role'] ?? '') !== 'customer') throw new \DomainException('Địa chỉ đã chọn không hợp lệ.');
                $address = (new ShippingAddress(Authenticate::connection()))->owned($id, $userId);
                if (!$address) throw new \DomainException('Địa chỉ không còn tồn tại hoặc không thuộc tài khoản của bạn.');
                foreach (['fullname', 'phone', 'address'] as $field) $input[$field] = $address[$field];
            }
            [$data, $errors] = $this->recipient($input);
            $_SESSION['checkout_old'] = $data + ['address_id'=>$selected];
            if ($errors) throw new \DomainException(implode(' ', $errors));
            $orderId = (new CheckoutService($this->model()))->place($items, $data, $userId);
        } catch (\DomainException $exception) {
            $_SESSION['checkout_error'] = $exception->getMessage();
            $this->redirect('checkout.php');
        } catch (\Throwable $exception) {
            $_SESSION['checkout_error'] = $this->databaseError($exception);
            $this->redirect('checkout.php');
        }
        // Only after a successful commit; no session unlock before consuming the token.
        // Phase 62: a cart checkout removes only the ordered products from the cart; "Mua ngay" leaves it as it is.
        if ($source === 'cart') $cart->removeMany(array_keys($items));
        $cart->clearCheckout();
        unset($_SESSION['checkout_old'], $_SESSION['checkout_error'], $_SESSION['checkout_submit_token']);
        $_SESSION['completed_order_id'] = $orderId;
        $_SESSION['completed_order_user_id'] = $userId;
        $this->redirect('order-success.php');
    }

    public function success(): void
    {
        $orderId = CartService::integer($_SESSION['completed_order_id'] ?? null);
        $ownerId = $_SESSION['completed_order_user_id'] ?? null;
        unset($_SESSION['completed_order_id'], $_SESSION['completed_order_user_id']);
        if (!$orderId) $this->redirect('products.php');
        $canViewOrder = $ownerId !== null && $ownerId === ($_SESSION['user']['id'] ?? null);
        View::storefront('storefront/checkout/success', compact('orderId', 'canViewOrder'));
    }
}
