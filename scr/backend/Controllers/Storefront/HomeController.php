<?php
namespace MotoParts\App\Controllers\Storefront;

use MotoParts\App\Core\View;
use MotoParts\App\Models\StorefrontProduct;

if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

final class HomeController
{
    // "Sản phẩm mới" on the home page (phase 38).
    private const NEW_PRODUCTS = 8;

    public function index(): void
    {
        ini_set('display_errors', '0');
        if (session_status() === PHP_SESSION_NONE) session_start();
        $user = $_SESSION['user'] ?? null;
        [$products, $productsError] = $this->newProducts();
        // Read-only favorite state: the home page keeps the session exactly as it is.
        $favoriteState = FavoriteController::sessionContext(array_map('intval', array_column($products, 'id')));
        // Phase 53: a card heart comes back to the home page, not to the product page.
        $favoriteState['return'] = ['source' => 'home'];
        View::storefront('storefront/home/index', compact('user', 'products', 'productsError', 'favoriteState'));
    }

    // One prepared query. A database error only replaces the section with a message: the rest of the
    // home page still renders (status 200).
    private function newProducts(): array
    {
        try {
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            $conn = null;
            require dirname(__DIR__, 3) . '/backend/config/database.php';
            if (!$conn instanceof \mysqli) throw new \RuntimeException('Database unavailable.');
            try {
                $products = [];
                foreach ((new StorefrontProduct($conn))->newest(self::NEW_PRODUCTS) as $product) {
                    // The home page is at the site root: image paths without "../".
                    $product['image_url'] = 'assets/images/products/' . rawurlencode(basename((string) ($product['image'] ?? '')));
                    $products[] = $product;
                }
                return [$products, ''];
            } finally { $conn->close(); }
        } catch (\Throwable $exception) {
            error_log('MotoParts home products: ' . get_class($exception) . ' code=' . (int) $exception->getCode());
            return [[], 'Không thể tải sản phẩm mới. Vui lòng thử lại sau.'];
        }
    }
}
