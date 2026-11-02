<?php
namespace MotoParts\App\Controllers\Admin;

use MotoParts\App\Core\View;
use MotoParts\App\Models\Dashboard;

if (!defined('MOTOPARTS_MVC_ENTRY')) {
    http_response_code(403);
    exit;
}

final class DashboardController
{
    private Dashboard $dashboard;

    public function __construct()
    {
        // Existing helper checks the Admin middleware before business queries or HTML.
        global $conn, $baseUrl;
        require_once dirname(__DIR__, 3) . '/backend/Support/Admin/order-status.php';
        $this->dashboard = new Dashboard($conn);
    }

    public function index(): void
    {
        $stats = [];
        $latestOrders = [];
        $restockProducts = [];
        $bestSelling = []; $bestSellingError = '';
        $error = '';
        [$reportFilters, $reportError] = self::revenueFilters($_GET);
        $report = ['totals'=>['order_count'=>0, 'revenue'=>'0.00'], 'rows'=>[]];
        try {
            $stats = $this->dashboard->statistics();
            $latestOrders = $this->dashboard->latestOrders();
            $restockProducts = $this->dashboard->restockProducts();
        } catch (\Throwable $e) {
            http_response_code(503);
            $error = 'Không thể tải tổng quan. Vui lòng thử lại sau.';
        }
        if ($reportError === '' && $error === '') {
            try { $report = $this->dashboard->revenueReport($reportFilters['from'], $reportFilters['to'], $reportFilters['period']); }
            catch (\Throwable $e) { $reportError = 'Không thể tải báo cáo doanh thu. Vui lòng thử lại sau.'; }
        }
        $statusLabels = order_status_labels();
        if ($reportError === '' && $error === '') {
            try { $bestSelling = $this->dashboard->bestSelling($reportFilters['from'], $reportFilters['to']); }
            catch (\Throwable $e) { $bestSellingError = 'Không thể tải sản phẩm bán chạy. Vui lòng thử lại sau.'; }
        }
        $statusClasses = order_status_classes();
        $pageTitle = 'Tổng quan';
        View::admin('admin/dashboard/index', compact('stats', 'latestOrders', 'restockProducts', 'error', 'statusLabels', 'statusClasses', 'pageTitle', 'reportFilters', 'reportError', 'report', 'bestSelling', 'bestSellingError'));
    }

    public static function revenueFilters(array $input): array
    {
        $filters = ['from'=>date('Y-m-01'), 'to'=>date('Y-m-d'), 'period'=>'day'];
        $error = '';
        foreach ($filters as $key=>$default) {
            if (!array_key_exists($key, $input)) continue;
            if (!is_string($input[$key]) || strlen($input[$key]) > 10) { $error = 'Bộ lọc doanh thu không hợp lệ.'; continue; }
            $filters[$key] = trim($input[$key]);
        }
        foreach (['from','to'] as $key) {
            $value = $filters[$key];
            if (!preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $value)
                || !checkdate((int)substr($value,5,2), (int)substr($value,8,2), (int)substr($value,0,4))) $error = 'Vui lòng nhập khoảng ngày hợp lệ.';
        }
        if (!in_array($filters['period'], ['day','month','year'], true)) $error = 'Kỳ báo cáo không hợp lệ.';
        if ($error === '' && $filters['from'] > $filters['to']) $error = 'Từ ngày không được lớn hơn đến ngày.';
        return [$filters, $error];
    }
}
