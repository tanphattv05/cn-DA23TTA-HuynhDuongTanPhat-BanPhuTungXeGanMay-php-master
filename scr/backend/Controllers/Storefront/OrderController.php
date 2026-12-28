<?php
namespace MotoParts\App\Controllers\Storefront;

use MotoParts\App\Core\CartCsrf;
use MotoParts\App\Core\OrderCode;
use MotoParts\App\Core\OrderStatus;
use MotoParts\App\Core\View;
use MotoParts\App\Middleware\Authenticate;
use MotoParts\App\Models\StorefrontOrder;
use MotoParts\App\Services\OrderCancelService;

if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

final class OrderController
{
    private int $userId;

    public function __construct()
    {
        ini_set('display_errors', '0');
        $this->userId = Authenticate::requireCustomer()['id'];
    }

    private function model(): StorefrontOrder
    {
        return new StorefrontOrder(Authenticate::connection());
    }

    private function render(string $view, array $data): void
    {
        $data['statusLabels'] = OrderStatus::labels();
        $data['statusClasses'] = OrderStatus::classes();
        // Phase 55: cancel form token and the one-time message after a cancel.
        $data['csrfToken'] = CartCsrf::token();
        $data['flash'] = $_SESSION['order_flash'] ?? null;
        unset($_SESSION['order_flash']);
        View::storefront('storefront/orders/' . $view, $data);
    }

    private function error(\Throwable $exception): string
    {
        http_response_code(503);
        error_log('MotoParts storefront orders: ' . get_class($exception) . ' code=' . (int) $exception->getCode());
        return 'Không thể tải đơn hàng. Vui lòng thử lại sau.';
    }

    public function index(): void
    {
        $orders = [];
        $error = '';
        try { $orders = $this->model()->forCustomer($this->userId); }
        catch (\Throwable $exception) { $error = $this->error($exception); }
        $this->render('index', compact('orders', 'error'));
    }

    public function detail(): void
    {
        $input = $_GET['id'] ?? null;
        $id = is_string($input) ? filter_var($input, FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 2147483647]]) : false;
        $order = null;
        $orderDetails = [];
        $error = '';
        try {
            if ($id !== false) {
                $model = $this->model();
                $order = $model->findOwned($id, $this->userId);
                if ($order) {
                    $orderDetails = $model->items($id, $this->userId);
                    foreach ($orderDetails as &$item) {
                        $item['name'] = $item['name'] ?? 'Sản phẩm không còn tồn tại';
                        // Phase 42: a product still in the shop opens its page; a deleted one gets no link.
                        $item['productUrl'] = (int) $item['product_exists'] === 1 ? 'product-detail.php?id=' . (int) $item['product_id'] : null;
                        $filename = basename((string) ($item['image'] ?? ''));
                        $item['imageUrl'] = $filename !== '' && is_file(dirname(__DIR__, 3) . '/assets/images/products/' . $filename)
                            ? '../assets/images/products/' . rawurlencode($filename) : null;
                    }
                    unset($item);
                }
            }
            if (!$order) http_response_code(404);
        } catch (\Throwable $exception) {
            $order = null;
            $orderDetails = [];
            $error = $this->error($exception);
        }
        $this->render('detail', compact('order', 'orderDetails', 'error'));
    }

    // Phase 55: POST + CSRF only. The customer cancels their own pending order; then back to that order's page.
    public function cancel(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            exit('Chỉ chấp nhận POST.');
        }
        $input = $_POST['order_id'] ?? null;
        $id = is_string($input) && preg_match('/\A[1-9][0-9]{0,9}\z/', $input)
            ? filter_var($input, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]) : false;
        $target = $id ? '/pages/order-detail.php?id=' . $id : '/pages/my-orders.php';
        if (!CartCsrf::valid($_POST['csrf_token'] ?? null)) {
            $_SESSION['order_flash'] = ['type' => 'danger', 'message' => 'Phiên gửi biểu mẫu không hợp lệ. Vui lòng tải lại trang và thử lại.'];
        } elseif (!$id) {
            $_SESSION['order_flash'] = ['type' => 'danger', 'message' => 'Mã đơn hàng không hợp lệ.'];
        } else {
            try {
                (new OrderCancelService(Authenticate::connection()))->cancelByCustomer($id, $this->userId);
                $_SESSION['order_flash'] = ['type' => 'success', 'message' => 'Đã hủy đơn hàng ' . OrderCode::format($id) . '.'];
            } catch (\DomainException $error) {
                $_SESSION['order_flash'] = ['type' => 'danger', 'message' => $error->getMessage()];
                // A missing / someone else's order: back to the list (its page would only say "not found").
                if ($error->getMessage() === 'Không tìm thấy đơn hàng.') $target = '/pages/my-orders.php';
            } catch (\Throwable $error) {
                error_log('MotoParts order cancel: ' . get_class($error) . ' code=' . (int) $error->getCode());
                $_SESSION['order_flash'] = ['type' => 'danger', 'message' => 'Không thể hủy đơn hàng lúc này. Vui lòng thử lại sau.'];
            }
        }
        header('Location: ' . Authenticate::BASE_URL . $target, true, 303);
        exit;
    }
}
