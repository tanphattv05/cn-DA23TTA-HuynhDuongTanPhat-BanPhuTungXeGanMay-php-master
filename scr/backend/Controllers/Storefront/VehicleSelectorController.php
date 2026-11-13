<?php
namespace MotoParts\App\Controllers\Storefront;

use MotoParts\App\Models\StorefrontProduct;

if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

final class VehicleSelectorController
{
    public function index(): void
    {
        ini_set('display_errors', '0');
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            header('Allow: GET'); http_response_code(405);
            echo json_encode(['error'=>'Chỉ chấp nhận GET.']); return;
        }
        try {
            $ids = [];
            foreach (['vehicle_brand', 'vehicle_model', 'vehicle_year'] as $key) {
                $value = $_GET[$key] ?? '';
                if ($value === '') { $ids[] = 0; continue; }
                if (!is_string($value) || !preg_match('/^[1-9][0-9]{0,9}$/D', $value) || (int)$value > 2147483647) {
                    throw new \DomainException('Mã xe không hợp lệ.');
                }
                $ids[] = (int)$value;
            }
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            require dirname(__DIR__, 2) . '/config/database.php';
            echo json_encode((new StorefrontProduct($conn))->vehicleChoices(...$ids), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } catch (\DomainException $e) {
            http_response_code(400); echo json_encode(['error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            http_response_code(503); echo json_encode(['error'=>'Không thể tải danh sách xe. Vui lòng thử lại sau.'], JSON_UNESCAPED_UNICODE);
        }
    }
}
