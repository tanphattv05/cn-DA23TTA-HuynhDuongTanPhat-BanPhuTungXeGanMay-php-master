<?php
namespace MotoParts\App\Controllers\Storefront;

use MotoParts\App\Core\CartCsrf;
use MotoParts\App\Core\View;
use MotoParts\App\Middleware\Authenticate;
use MotoParts\App\Models\Favorite;
use MotoParts\App\Services\CartService;

if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

final class FavoriteController
{
    private static function model(): Favorite { return new Favorite(Authenticate::connection()); }

    private static function customer(): array
    {
        $user = Authenticate::requireUser();
        if ($user['role'] !== 'customer') Authenticate::error(403, 'Chỉ khách hàng được sử dụng sản phẩm yêu thích.');
        return $user;
    }

    private static function failure(\Throwable $error): string
    {
        error_log('MotoParts favorites: '.get_class($error).' code='.(int)$error->getCode());
        return 'Tính năng yêu thích chưa sẵn sàng. Vui lòng thử lại sau.';
    }

    // One batched query for the displayed products; unavailable favorites never break catalog.
    public static function context(array $productIds): array
    {
        $state = ['role'=>'guest', 'ids'=>[], 'token'=>'', 'error'=>''];
        try {
            $user = Authenticate::current();
            if (!$user) return $state;
            $state['role'] = $user['role'];
            if ($user['role'] === 'customer') {
                $state['ids'] = self::model()->savedIds((int)$user['id'], $productIds);
                $state['token'] = CartCsrf::token();
            }
        } catch (\Throwable $error) { $state['error'] = self::failure($error); }
        return $state;
    }

    // Home page (phase 38): the same state, read from the session as it is. The home page has never changed the
    // session, so it does not refresh the signed-in user here; toggling a favorite still checks the account.
    public static function sessionContext(array $productIds): array
    {
        $state = ['role'=>'guest', 'ids'=>[], 'token'=>'', 'error'=>''];
        $user = $_SESSION['user'] ?? null;
        $id = is_array($user) ? filter_var($user['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
        if (!$id || !in_array($user['role'] ?? null, ['customer', 'admin'], true)) return $state;
        $state['role'] = $user['role'];
        if ($state['role'] !== 'customer') return $state;
        try {
            $state['ids'] = $productIds ? self::model()->savedIds((int) $id, $productIds) : [];
            $state['token'] = CartCsrf::token();
        } catch (\Throwable $error) { $state['error'] = self::failure($error); }
        return $state;
    }

    public function index(): void
    {
        $user = self::customer();
        $products = []; $error = '';
        $flash = $_SESSION['favorite_flash'] ?? '';
        unset($_SESSION['favorite_flash']);
        $csrfToken = CartCsrf::token();
        $favoriteState = ['role'=>'customer', 'ids'=>[], 'token'=>$csrfToken, 'error'=>''];
        try {
            $products = self::model()->products((int)$user['id']);
            foreach ($products as &$product) {
                $product['image_url'] = '../assets/images/products/'.rawurlencode(basename((string)$product['image']));
            }
            unset($product);
            $favoriteState['ids'] = array_map('intval', array_column($products, 'id'));
        } catch (\Throwable $exception) {
            http_response_code(503); $error = self::failure($exception);
        }
        View::storefront('storefront/favorites/index', compact('products','error','flash','favoriteState'));
    }

    public function toggle(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Allow: POST'); Authenticate::error(405, 'Vui lòng gửi biểu mẫu để thay đổi yêu thích.');
        }
        $user = self::customer();
        if (!CartCsrf::valid($_POST['csrf_token'] ?? null)) Authenticate::error(403, 'Phiên gửi biểu mẫu không hợp lệ.');
        $id = CartService::integer($_POST['product_id'] ?? null);
        $operation = $_POST['operation'] ?? null;
        if ($id === null || !in_array($operation, ['add','remove'], true)) {
            Authenticate::error(400, 'Sản phẩm hoặc thao tác không hợp lệ.');
        }
        try {
            $model = self::model();
            if (!$model->exists($id)) Authenticate::error(404, 'Sản phẩm không còn tồn tại.');
            $model->set((int)$user['id'], $id, $operation === 'add');
            $_SESSION['favorite_flash'] = $operation === 'add' ? 'Đã lưu sản phẩm yêu thích.' : 'Đã bỏ sản phẩm yêu thích.';
            $saved = true;
        } catch (\Throwable $exception) {
            $_SESSION['favorite_flash'] = self::failure($exception);
            $saved = false;
        }
        // Only code-owned destinations. Ignore any posted URL or user_id.
        // Phase 53: a heart on a card (catalog / home) only toggles the favorite: back to the same list at the same
        // card, no flash (the heart shows the new state). If saving failed, the product page shows the message.
        $source = $_POST['source'] ?? '';
        $card = '#san-pham-'.$id;
        if (in_array($source, ['catalog', 'home'], true) && $saved) unset($_SESSION['favorite_flash']);
        $target = match (true) {
            $source === 'catalog' && $saved => '/pages/products.php'.self::catalogQuery($_POST['return_query'] ?? null).$card,
            $source === 'home' && $saved => '/index.php'.$card,
            in_array($source, ['product', 'catalog', 'home'], true) => '/pages/product-detail.php?id='.$id,
            default => '/pages/favorites.php',
        };
        header('Location: '.Authenticate::BASE_URL.$target, true, 303);
        exit;
    }

    // The catalog filters and page a card heart returns to (phase 53). Only these keys, string values re-encoded:
    // the path stays pages/products.php whatever is posted.
    private const CATALOG_KEYS = ['q', 'category', 'min_price', 'max_price', 'stock', 'sort', 'vehicle_brand', 'vehicle_model', 'page'];

    private static function catalogQuery(mixed $raw): string
    {
        if (!is_string($raw) || strlen($raw) > 1000) return '';
        parse_str($raw, $input);
        $query = [];
        foreach (self::CATALOG_KEYS as $key) {
            $value = $input[$key] ?? null;
            if (is_string($value) && $value !== '' && mb_check_encoding($value, 'UTF-8') && mb_strlen($value, 'UTF-8') <= 100) $query[$key] = $value;
        }
        return $query ? '?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '';
    }
}
