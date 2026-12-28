<?php
namespace MotoParts\App\Controllers\Admin;

use MotoParts\App\Core\View;
use MotoParts\App\Models\Category;
use MotoParts\App\Models\Product;
use MotoParts\App\Models\Vehicle;

if (!defined('MOTOPARTS_MVC_ENTRY')) {
    http_response_code(403);
    exit;
}

final class ProductController
{
    private \mysqli $connection;
    private Product $products;
    private Category $categories;
    // Phase 54: list state carried by the edit / add links and the form, then used by the redirect.
    private const RETURN_RULES = ['q' => 'text:255', 'category' => 'id', 'page' => 'page'];

    public function __construct()
    {
        global $conn, $baseUrl;
        require_once dirname(__DIR__, 3) . '/backend/Support/Admin/product-bootstrap.php';
        require_once dirname(__DIR__, 3) . '/backend/Support/Admin/product-upload.php';
        require_once dirname(__DIR__, 3) . '/backend/Support/Admin/return-state.php';
        $this->connection = $conn;
        $this->products = new Product($conn);
        $this->categories = new Category($conn);
    }

    public function index(): void
    {
        $q = mb_substr(product_text($_GET, 'q'), 0, 255, 'UTF-8');
        $categoryId = filter_var(product_text($_GET, 'category'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]) ?: 0;
        $page = filter_var(product_text($_GET, 'page'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
        $error = '';
        $rows = $categories = [];
        $total = 0;
        $pages = 1;
        try {
            $categories = $this->categories->options();
            $total = $this->products->count($q, $categoryId);
            $pages = max(1, (int) ceil($total / 10));
            $page = min($page, $pages);
            $rows = $this->products->paginate($q, $categoryId, 10, ($page - 1) * 10);
        } catch (\Throwable $e) {
            http_response_code(503);
            $error = 'Không thể tải danh sách sản phẩm. Vui lòng thử lại sau.';
        }
        $success = $_SESSION['product_success'] ?? '';
        unset($_SESSION['product_success']);
        // Phase 59: message from "Ẩn" / "Hiện" (a load error above takes precedence).
        if ($error === '') $error = $_SESSION['product_error'] ?? '';
        unset($_SESSION['product_error']);
        $csrfToken = $_SESSION['csrf_token'];
        $pageTitle = 'Quản lý sản phẩm';
        $returnState = admin_return_state(['q' => $q, 'category' => (string) $categoryId, 'page' => (string) $page], self::RETURN_RULES);
        View::admin('admin/products/index', compact('q', 'categoryId', 'page', 'pages', 'rows', 'categories', 'total', 'error', 'success', 'pageTitle', 'returnState', 'csrfToken'));
    }

    public function form(): void
    {
        $id = null;
        if (isset($_GET['id'])) {
            $id = is_string($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]) : false;
            if (!$id) { http_response_code(404); exit('Sản phẩm không tồn tại.'); }
        }
        $data = array_fill_keys(['name', 'category_id', 'price', 'brand', 'stock', 'description', 'image'], '');
        $data['stock'] = '0';
        $data['compatibility'] = [];
        $data['compatibility_all'] = [];
        try {
            if ($id) {
                $data = $this->products->find($id);
                if (!$data) { http_response_code(404); exit('Sản phẩm không tồn tại.'); }
                // Price box shows "320.000" (read back by Money::parse), so saving unchanged keeps the price.
                $data['price'] = \MotoParts\App\Core\Money::input((string) $data['price']);
            }
            $categories = $this->categories->options();
            $vehicles = new Vehicle($this->connection);
            $vehicleOptions = $vehicles->compatibilityOptions();
            $data['compatibility'] = $id ? $vehicles->compatibility($id) : [];
            $data['compatibility_all'] = [];
        } catch (\Throwable $e) {
            http_response_code(503);
            exit('Không thể tải dữ liệu sản phẩm. Vui lòng thử lại sau.');
        }
        $errors = [];
        $flash = $_SESSION['product_form'] ?? null;
        unset($_SESSION['product_form']);
        if ($flash && $flash['id'] === $id) {
            $data = array_replace($data, $flash['data']);
            $errors = $flash['errors'];
        }
        $pageTitle = $id ? 'Sửa sản phẩm' : 'Thêm sản phẩm';
        $csrfToken = $_SESSION['csrf_token'];
        $returnState = admin_return_state($_GET['return'] ?? null, self::RETURN_RULES);
        View::admin('admin/products/form', compact('id', 'data', 'categories', 'vehicleOptions', 'errors', 'pageTitle', 'csrfToken', 'returnState'));
    }

    public function save(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            exit('Chỉ chấp nhận POST.');
        }
        $idInput = product_text($_POST, 'id');
        $id = filter_var($idInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
        $returnState = admin_return_state($_POST['return'] ?? null, self::RETURN_RULES);
        $destination = admin_form_url('product-form.php', $id ?: null, $returnState);
        [$data, $errors] = product_validate($_POST);
        $data['compatibility'] = [];
        $data['compatibility_all'] = [];
        try {
            [$data['compatibility'], $data['compatibility_all']] = $this->validateCompatibility($_POST['compatibility'] ?? [], $_POST['compatibility_all'] ?? []);
        } catch (\RuntimeException $e) { $errors[] = $e->getMessage(); }
        if ($idInput !== '' && !$id) $errors[] = 'Mã sản phẩm không hợp lệ.';
        if (!isset($_POST['csrf_token']) || !is_string($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            $errors[] = 'Phiên gửi biểu mẫu không hợp lệ hoặc dữ liệu quá lớn. Vui lòng thử lại.';
        }
        $newImage = null;
        $transaction = false;
        try {
            if (!$errors) {
                $this->connection->begin_transaction();
                $transaction = true;
                $current = null;
                if ($id) {
                    $current = $this->products->find($id, true);
                    if (!$current) $errors[] = 'Sản phẩm không còn tồn tại.';
                }
                if (!$this->categories->findShared((int) $data['category_id'])) $errors[] = 'Danh mục không tồn tại.';
                if (!$errors) {
                    $newImage = product_upload($_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
                    $image = $newImage ?? ($current['image'] ?? '');
                    // The database gets the normalized whole-đồng price, not the typed text.
                    $record = array_replace($data, ['price' => (string) $data['price_amount']]);
                    if ($id) {
                        $this->products->update($id, $record, $image);
                    } else {
                        $this->products->create($record, $image);
                    }
                    $productId = $id ?: (int)$this->connection->insert_id;
                    (new Vehicle($this->connection))->replaceCompatibility($productId, $data['compatibility'], $data['compatibility_all']);
                    $this->connection->commit();
                    $transaction = false;
                    if ($newImage !== null && $current) $this->removeReplacedImage((string) ($current['image'] ?? ''), $newImage);
                    $_SESSION['product_success'] = $id ? 'Đã cập nhật sản phẩm.' : 'Đã thêm sản phẩm.';
                    unset($_SESSION['product_form']);
                    product_redirect($this->listPath($returnState));
                }
            }
        } catch (\mysqli_sql_exception $e) {
            $errors[] = 'Không thể lưu sản phẩm. Vui lòng thử lại sau.';
        } catch (\RuntimeException $e) {
            $errors[] = $e->getMessage();
        } catch (\Throwable $e) {
            $errors[] = 'Không thể xử lý sản phẩm. Vui lòng thử lại sau.';
        }
        if ($transaction) {
            try { $this->connection->rollback(); } catch (\Throwable $e) {}
        }
        // Only remove this request's newly uploaded image, never the previous image.
        if ($newImage !== null) @unlink(dirname(__DIR__, 3) . '/assets/images/products/' . $newImage);
        $_SESSION['product_form'] = ['id' => $id ?: null, 'data' => $data, 'errors' => $errors];
        product_redirect($destination);
    }

    // Shape: compatibility[brand][] = model, compatibility_all[] = brand ("Chọn cả hãng").
    // Ownership (model belongs to brand) is checked by the Model under locks.
    private function validateCompatibility($input, $allInput): array
    {
        $validId = static fn($id) => (is_string($id) || is_int($id)) && preg_match('/^[1-9][0-9]*$/D', (string)$id) && (float)$id <= 2147483647;
        $error = 'Danh sách xe tương thích không hợp lệ.';
        if (!is_array($input) || !is_array($allInput)) throw new \RuntimeException($error);
        $count = 0; $selected = []; $all = [];
        foreach ($input as $brand => $models) {
            if (!$validId($brand) || !is_array($models)) throw new \RuntimeException($error);
            foreach ($models as $model) {
                if (!$validId($model) || ++$count > 500) throw new \RuntimeException($error);
                $selected[(string)$brand][] = (string)$model;
            }
        }
        foreach ($allInput as $brand) {
            if (!$validId($brand) || ++$count > 500) throw new \RuntimeException($error);
            $all[] = (string)$brand;
        }
        return [$selected, array_values(array_unique($all))];
    }

    // Phase 56: after a committed edit with a new image, delete the previous file when no product uses it any
    // more. Only a plain file name inside assets/images/products; a failure here never undoes the saved edit.
    private function removeReplacedImage(string $oldImage, string $newImage): void
    {
        $name = basename(str_replace('\\', '/', $oldImage));
        if ($name === '' || $name !== $oldImage || $name === $newImage || $name[0] === '.') return;
        try {
            if ($this->products->imageUsage($name) > 0) return;
        } catch (\Throwable $e) {
            return;
        }
        $directory = realpath(dirname(__DIR__, 3) . '/assets/images/products');
        $path = $directory === false ? false : realpath($directory . DIRECTORY_SEPARATOR . $name);
        if ($path !== false && dirname($path) === $directory && is_file($path)) @unlink($path);
    }

    // Phase 59: "Ẩn" / "Hiện" on the list (POST + CSRF). Admin never deletes products; a hidden one
    // disappears from the shop. Back to the same list page with a one-time message.
    public function visibility(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            exit('Chỉ chấp nhận POST.');
        }
        $returnState = admin_return_state($_POST['return'] ?? null, self::RETURN_RULES);
        $id = filter_var(product_text($_POST, 'id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
        $operation = product_text($_POST, 'operation');
        try {
            if (!isset($_POST['csrf_token']) || !is_string($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
                throw new \DomainException('Phiên gửi biểu mẫu không hợp lệ. Vui lòng thử lại.');
            }
            if (!in_array($operation, ['hide', 'show'], true)) throw new \DomainException('Thao tác không hợp lệ.');
            if (!$id) throw new \DomainException('Mã sản phẩm không hợp lệ.');
            $name = $this->products->setHidden($id, $operation === 'hide');
            if ($name === null) throw new \DomainException('Sản phẩm không tồn tại.');
            $_SESSION['product_success'] = ($operation === 'hide' ? 'Đã ẩn sản phẩm "' : 'Đã hiện lại sản phẩm "') . $name . '".';
        } catch (\DomainException $e) {
            $_SESSION['product_error'] = $e->getMessage();
        } catch (\Throwable $e) {
            $_SESSION['product_error'] = 'Không thể lưu thay đổi. Vui lòng thử lại sau.';
        }
        product_redirect($this->listPath($returnState));
    }

    // Phase 54: back to the list page being viewed; a page left empty falls back to the last page with rows.
    private function listPath(array $state): string
    {
        if (isset($state['page'])) {
            try {
                $pages = max(1, (int) ceil($this->products->count($state['q'] ?? '', $state['category'] ?? 0) / 10));
                if ($state['page'] > $pages) $state['page'] = $pages;
                if ($state['page'] === 1) unset($state['page']);
            } catch (\Throwable $e) {}
        }
        return admin_return_path('products.php', $state);
    }
}
