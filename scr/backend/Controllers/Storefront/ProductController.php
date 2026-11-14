<?php
namespace MotoParts\App\Controllers\Storefront;

use MotoParts\App\Core\View;
use MotoParts\App\Core\CartCsrf;
use MotoParts\App\Models\StorefrontProduct;

if (!defined('MOTOPARTS_MVC_ENTRY')) {
    http_response_code(403);
    exit;
}

final class ProductController
{
    public function __construct()
    {
        ini_set('display_errors', '0');
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    }

    private function model(): StorefrontProduct
    {
        // Public catalog: use the existing connection, never the Admin auth bootstrap.
        require dirname(__DIR__, 3) . '/backend/config/database.php';
        return new StorefrontProduct($conn);
    }

    private function presentation(array $product): array
    {
        $product['image_url'] = '../assets/images/products/' . rawurlencode(basename((string) ($product['image'] ?? '')));
        return $product;
    }

    private function unavailable(\Throwable $exception): string
    {
        // Log a diagnostic class/code only: exception messages can contain SQL or credentials.
        error_log('MotoParts storefront products: ' . get_class($exception) . ' code=' . (int) $exception->getCode());
        http_response_code(503);
        return 'Không thể tải sản phẩm. Vui lòng thử lại sau.';
    }

    public function index(): void
    {
        $products = [];
        $error = '';
        [$filters, $validationErrors, $page] = $this->catalogInput($_GET);
        $categories = []; $total = 0; $totalPages = 1; $pagination = [];
        $priceBounds = ['minimum'=>null, 'maximum'=>null];
        $vehicleFilter = null;
        $resetUrl = 'products.php';
        try {
            $model = $this->model();
            $categories = $model->categories();
            $priceBounds = $model->priceBounds();
            if (!$validationErrors && ($filters['vehicle_brand'] !== '' || $filters['vehicle_model'] !== '' || $filters['vehicle_year'] !== '')) {
                try {
                    $choices = $model->vehicleChoices((int)$filters['vehicle_brand'], (int)$filters['vehicle_model'], (int)$filters['vehicle_year']);
                    if ($filters['vehicle_brand'] === '' || $filters['vehicle_model'] === '' || $filters['vehicle_year'] === '') {
                        $validationErrors['vehicle'] = 'Vui lòng chọn đủ hãng xe, dòng xe và đời xe.';
                    } else {
                        $vehicleFilter = $this->vehicleFilter($filters, $choices);
                        // "Xóa bộ lọc" clears catalog filters but keeps the selected vehicle.
                        $resetUrl = $this->catalogUrl(array_intersect_key($filters, array_flip(self::VEHICLE_KEYS)));
                    }
                } catch (\DomainException $e) { $validationErrors['vehicle'] = $e->getMessage(); }
            }
            if ($filters['category'] !== '' && !in_array($filters['category'], array_map('strval', array_column($categories, 'id')), true)) {
                $validationErrors['category'] = 'Danh mục không hợp lệ hoặc không còn tồn tại.';
            }
            if (!$validationErrors) {
                $total = $model->count($filters);
                $totalPages = max(1, (int) ceil($total / 12));
                $page = min($page, $totalPages);
                foreach ($model->page($filters, ($page - 1) * 12) as $product) {
                    $products[] = $this->presentation($product);
                }
                $pagination = $this->catalogPagination($filters, $page, $totalPages);
            } else {
                $page = 1;
            }
        } catch (\Throwable $exception) {
            $error = $this->unavailable($exception);
        }
        $favoriteState = FavoriteController::context(array_map('intval', array_column($products, 'id')));
        View::storefront('storefront/products/index', compact('products', 'error', 'filters', 'validationErrors', 'categories', 'total', 'totalPages', 'page', 'pagination', 'favoriteState', 'priceBounds', 'vehicleFilter', 'resetUrl'));
    }

    private const VEHICLE_KEYS = ['vehicle_brand', 'vehicle_model', 'vehicle_year'];

    // Build a catalog URL from normalized filters: omit empty values and defaults.
    private function catalogUrl(array $filters, array $extra = []): string
    {
        $query = array_filter($filters, static fn($value) => $value !== '');
        if (($query['stock'] ?? '') === 'all') unset($query['stock']);
        if (($query['sort'] ?? '') === 'newest') unset($query['sort']);
        $query += $extra;
        return 'products.php' . ($query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
    }

    // Labels come from the validated selector lists, so no extra query is needed.
    private function vehicleFilter(array $filters, array $choices): array
    {
        $name = static function (array $rows, int $id): string {
            foreach ($rows as $row) if ((int)$row['id'] === $id) return (string)$row['name'];
            return '';
        };
        return [
            'brand' => $name($choices['brands'], (int)$filters['vehicle_brand']),
            'model' => $name($choices['models'], (int)$filters['vehicle_model']),
            'year' => $name($choices['years'], (int)$filters['vehicle_year']),
            'clear_url' => $this->catalogUrl(array_diff_key($filters, array_flip(self::VEHICLE_KEYS))),
        ];
    }

    private function catalogInput(array $query): array
    {
        $defaults = ['q'=>'', 'category'=>'', 'min_price'=>'', 'max_price'=>'', 'stock'=>'all', 'sort'=>'newest'];
        $defaults += ['vehicle_brand'=>'', 'vehicle_model'=>'', 'vehicle_year'=>''];
        $filters = $defaults; $errors = [];
        foreach ($defaults as $key => $default) {
            if (!isset($query[$key])) continue;
            if (!is_string($query[$key]) || !mb_check_encoding($query[$key], 'UTF-8')) {
                if (!in_array($key, ['stock','sort'], true)) $errors[$key] = 'Bộ lọc không hợp lệ. Vui lòng nhập lại.';
                continue;
            }
            $value = trim($query[$key]);
            $maxLength = $key === 'q' ? 100 : 32;
            if (mb_strlen($value, 'UTF-8') > $maxLength) {
                if (!in_array($key, ['stock','sort'], true)) $errors[$key] = $key === 'q' ? 'Từ khóa tối đa 100 ký tự.' : 'Giá trị bộ lọc quá dài.';
                $value = mb_substr($value, 0, $maxLength, 'UTF-8');
            }
            $filters[$key] = $value;
        }
        if ($filters['category'] !== '' && (!preg_match('/\A[1-9][0-9]{0,9}\z/', $filters['category']) || (int)$filters['category'] > 2147483647)) {
            $errors['category'] = 'Danh mục không hợp lệ.';
        }
        foreach (['vehicle_brand','vehicle_model','vehicle_year'] as $key) {
            if ($filters[$key] !== '' && (!preg_match('/\A[1-9][0-9]{0,9}\z/', $filters[$key]) || (int)$filters[$key] > 2147483647)) $errors[$key] = 'Mã xe không hợp lệ.';
        }
        foreach (['min_price','max_price'] as $key) {
            if ($filters[$key] !== '' && !preg_match('/\A[0-9]{1,10}\z/', $filters[$key])) {
                $errors[$key] = 'Giá phải là số nguyên từ 0 đến 9.999.999.999, không dùng số mũ.';
            }
        }
        if (!isset($errors['min_price']) && !isset($errors['max_price'])
            && $filters['min_price'] !== '' && $filters['max_price'] !== '' && (int)$filters['min_price'] > (int)$filters['max_price']) {
            $errors['price_range'] = 'Giá tối thiểu không được lớn hơn giá tối đa.';
        }
        if (!in_array($filters['stock'], ['all','in_stock','out_of_stock'], true)) $filters['stock'] = 'all';
        if (!in_array($filters['sort'], ['newest','price_asc','price_desc','name_asc'], true)) $filters['sort'] = 'newest';
        $pageInput = $query['page'] ?? '';
        $page = is_string($pageInput) && preg_match('/\A[1-9][0-9]*\z/', $pageInput)
            ? filter_var($pageInput, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) : false;
        return [$filters, $errors, $page ?: 1];
    }

    private function catalogPagination(array $filters, int $page, int $totalPages): array
    {
        if ($totalPages <= 1) return [];
        $url = fn(int $number): string => $this->catalogUrl($filters, ['page'=>$number]);
        $links = [];
        if ($page > 1) $links[] = ['label'=>'Trước','url'=>$url($page-1),'current'=>false];
        $numbers = array_unique(array_merge([1], range(max(1,$page-2),min($totalPages,$page+2)), [$totalPages]));
        sort($numbers); $previous = 0;
        foreach ($numbers as $number) {
            if ($previous && $number > $previous+1) $links[] = ['label'=>'…','url'=>null,'current'=>false];
            $links[] = ['label'=>(string)$number,'url'=>$url($number),'current'=>$number===$page];
            $previous = $number;
        }
        if ($page < $totalPages) $links[] = ['label'=>'Sau','url'=>$url($page+1),'current'=>false];
        return $links;
    }

    public function detail(): void
    {
        $input = $_GET['id'] ?? null;
        $id = is_string($input) && preg_match('/\A[1-9][0-9]{0,9}\z/', $input)
            ? filter_var($input, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]])
            : false;
        $product = null;
        $error = '';
        $canAddToCart = false;
        $compatibleVehicles = null;
        if (!$id) {
            http_response_code(404);
        } else {
            try {
                $model = $this->model();
                $product = $model->find($id);
                if (!$product) {
                    http_response_code(404);
                } else {
                    $product = $this->presentation($product);
                    $canAddToCart = (int) $product['stock'] > 0;
                    $compatibleVehicles = $this->compatibleVehicles($model, (int) $product['id']);
                }
            } catch (\Throwable $exception) {
                $error = $this->unavailable($exception);
            }
        }
        $csrfToken = CartCsrf::token();
        $favoriteState = FavoriteController::context($product ? [(int)$product['id']] : []);
        $favoriteFlash = $_SESSION['favorite_flash'] ?? '';
        unset($_SESSION['favorite_flash']);
        $reviewState = $product ? ReviewController::context((int)$product['id'], $_GET['review_page'] ?? null) : null;
        View::storefront('storefront/products/detail', compact('product', 'error', 'canAddToCart', 'csrfToken', 'favoriteState', 'favoriteFlash', 'reviewState', 'compatibleVehicles'));
    }

    // Group rows as brand → model → years. Returns null when the vehicle tables are
    // unavailable so the product page still renders before migration 23.
    private function compatibleVehicles(StorefrontProduct $model, int $productId): ?array
    {
        try {
            $rows = $model->compatibleVehicles($productId);
        } catch (\Throwable $exception) {
            error_log('MotoParts compatible vehicles: ' . get_class($exception) . ' code=' . (int) $exception->getCode());
            return null;
        }
        $groups = [];
        foreach ($rows as $row) {
            $key = $row['brand_id'] . '-' . $row['model_id'];
            $groups[$key] ??= ['brand' => $row['brand_name'], 'model' => $row['model_name'], 'years' => []];
            $groups[$key]['years'][] = [
                'year' => (int) $row['year'],
                'url' => $this->catalogUrl(['vehicle_brand' => (string) $row['brand_id'], 'vehicle_model' => (string) $row['model_id'], 'vehicle_year' => (string) $row['year_id']]),
            ];
        }
        return array_values($groups);
    }
}
