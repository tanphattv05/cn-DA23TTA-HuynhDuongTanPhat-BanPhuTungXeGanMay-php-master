<?php
namespace MotoParts\App\Controllers\Admin;

use MotoParts\App\Core\View;
use MotoParts\App\Models\Category;

if (!defined('MOTOPARTS_MVC_ENTRY')) {
    http_response_code(403);
    exit;
}

final class CategoryController
{
    private \mysqli $connection;
    private Category $categories;
    // Phase 54: list state carried by the edit / add links and the form, then used by the redirect.
    private const RETURN_RULES = ['q' => 'text:100', 'page' => 'page'];

    public function __construct()
    {
        // Existing the Admin middleware runs before every action, including POST.
        // Globals preserve the legacy database/layout contract during migration.
        global $conn, $baseUrl;
        require_once dirname(__DIR__, 3) . '/backend/Support/Admin/category-input.php';
        require_once dirname(__DIR__, 3) . '/backend/Support/Admin/return-state.php';
        $this->connection = $conn;
        $this->categories = new Category($conn);
    }

    public function index(): void
    {
        $q = mb_substr(product_text($_GET, 'q'), 0, 100, 'UTF-8');
        $page = filter_var(product_text($_GET, 'page'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
        $rows = [];
        $total = 0;
        $pages = 1;
        $error = $_SESSION['category_error'] ?? '';
        $success = $_SESSION['category_success'] ?? '';
        unset($_SESSION['category_error'], $_SESSION['category_success']);
        try {
            $total = $this->categories->count($q);
            $pages = max(1, (int) ceil($total / 10));
            $page = min($page, $pages);
            $rows = $this->categories->paginate($q, 10, ($page - 1) * 10);
        } catch (\Throwable $e) {
            http_response_code(503);
            $error = 'Không thể tải danh sách danh mục. Vui lòng thử lại sau.';
        }
        $pageTitle = 'Quản lý danh mục';
        $csrfToken = $_SESSION['csrf_token'];
        $returnState = admin_return_state(['q' => $q, 'page' => (string) $page], self::RETURN_RULES);
        View::admin('admin/categories/index', compact('q', 'page', 'rows', 'total', 'pages', 'error', 'success', 'pageTitle', 'returnState', 'csrfToken'));
    }

    public function form(): void
    {
        $id = category_id($_GET);
        $data = ['name' => '', 'description' => ''];
        $errors = [];
        $unavailable = $id === false || (array_key_exists('id', $_GET) && $id === null);
        if ($unavailable) {
            http_response_code(404);
            $errors[] = 'Mã danh mục không hợp lệ.';
        } else {
            try {
                if ($id !== null) {
                    $category = $this->categories->find($id);
                    if (!$category) {
                        http_response_code(404);
                        $unavailable = true;
                        $errors[] = 'Danh mục không tồn tại.';
                    } else {
                        $data = $category;
                    }
                }
            } catch (\Throwable $e) {
                http_response_code(503);
                $unavailable = true;
                $errors[] = 'Không thể tải danh mục. Vui lòng thử lại sau.';
            }
        }
        $flash = $_SESSION['category_form'] ?? null;
        if ($flash && $flash['id'] === $id) {
            unset($_SESSION['category_form']);
            if (!$unavailable) {
                $data = $flash['data'];
                $errors = $flash['errors'];
            }
        }
        $pageTitle = $id ? 'Sửa danh mục' : 'Thêm danh mục';
        $csrfToken = $_SESSION['csrf_token'];
        $returnState = admin_return_state($_GET['return'] ?? null, self::RETURN_RULES);
        View::admin('admin/categories/form', compact('id', 'data', 'errors', 'unavailable', 'pageTitle', 'csrfToken', 'returnState'));
    }

    public function save(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            exit('Chỉ chấp nhận POST.');
        }
        $id = category_id($_POST);
        $returnState = admin_return_state($_POST['return'] ?? null, self::RETURN_RULES);
        if ($id === false || !array_key_exists('id', $_POST)) {
            $_SESSION['category_error'] = 'Mã danh mục không hợp lệ. Không có dữ liệu nào được lưu.';
            product_redirect($this->listPath($returnState));
        }
        [$data, $errors] = category_validate($_POST);
        if (!isset($_POST['csrf_token']) || !is_string($_POST['csrf_token'])
            || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            $errors[] = 'Phiên gửi biểu mẫu không hợp lệ. Vui lòng thử lại.';
        }
        $transaction = false;
        $missing = false;
        try {
            if (!$errors) {
                $this->connection->begin_transaction();
                $transaction = true;
                if ($id !== null && !$this->categories->find($id, true)) {
                    $missing = true;
                }
                if (!$missing) {
                    if ($this->categories->nameExists($data['name'], $id)) {
                        $errors[] = 'Tên danh mục đã tồn tại. Vui lòng chọn tên khác.';
                    } else {
                        if ($id === null) {
                            $this->categories->create($data['name'], $data['description']);
                        } else {
                            $this->categories->update($id, $data['name'], $data['description']);
                        }
                        $this->connection->commit();
                        $transaction = false;
                        unset($_SESSION['category_form']);
                        $_SESSION['category_success'] = $id === null ? 'Đã thêm danh mục.' : 'Đã cập nhật danh mục.';
                        product_redirect($this->listPath($returnState));
                    }
                }
            }
        } catch (\Throwable $e) {
            $errors[] = 'Không thể lưu danh mục. Vui lòng thử lại sau.';
        }
        if ($transaction) {
            try { $this->connection->rollback(); } catch (\Throwable $e) {}
        }
        if ($missing) {
            $_SESSION['category_error'] = 'Danh mục không tồn tại. Không có dữ liệu nào được lưu.';
            product_redirect($this->listPath($returnState));
        }
        $_SESSION['category_form'] = ['id' => $id, 'data' => $data, 'errors' => $errors];
        product_redirect(admin_form_url('category-form.php', $id, $returnState));
    }

    // Phase 59: "Ẩn" / "Hiện" on the list (POST + CSRF). Admin never deletes categories; a hidden one
    // disappears from the shop together with all its products. Back to the same list page with a one-time message.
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
            if (!$id) throw new \DomainException('Mã danh mục không hợp lệ.');
            $name = $this->categories->setHidden($id, $operation === 'hide');
            if ($name === null) throw new \DomainException('Danh mục không tồn tại.');
            $_SESSION['category_success'] = ($operation === 'hide' ? 'Đã ẩn danh mục "' : 'Đã hiện lại danh mục "') . $name . '".';
        } catch (\DomainException $e) {
            $_SESSION['category_error'] = $e->getMessage();
        } catch (\Throwable $e) {
            $_SESSION['category_error'] = 'Không thể lưu thay đổi. Vui lòng thử lại sau.';
        }
        product_redirect($this->listPath($returnState));
    }

    // Phase 54: back to the list page being viewed; a page left empty falls back to the last page with rows.
    private function listPath(array $state): string
    {
        if (isset($state['page'])) {
            try {
                $pages = max(1, (int) ceil($this->categories->count($state['q'] ?? '') / 10));
                if ($state['page'] > $pages) $state['page'] = $pages;
                if ($state['page'] === 1) unset($state['page']);
            } catch (\Throwable $e) {}
        }
        return admin_return_path('categories.php', $state);
    }
}
