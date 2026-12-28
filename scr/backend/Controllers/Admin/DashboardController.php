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
        $bestSelling = []; $bestSellingError = '';
        $error = '';
        [$reportFilters, $reportError] = self::revenueFilters($_GET);
        $report = ['totals'=>['order_count'=>0, 'revenue'=>'0.00'], 'rows'=>[]];
        try {
            $stats = $this->dashboard->statistics();
            $latestOrders = $this->dashboard->latestOrders();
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
        // Phase 48: orders per status in the same date range (order date), for the doughnut chart.
        $statusCounts = []; $statusCountsError = '';
        if ($reportError === '' && $error === '') {
            try { $statusCounts = $this->dashboard->statusCounts($reportFilters['from'], $reportFilters['to']); }
            catch (\Throwable $e) { $statusCountsError = 'Không thể tải số đơn theo trạng thái. Vui lòng thử lại sau.'; }
        }
        $charts = self::chartData($reportFilters['period'], $report['rows'], $bestSelling, $statusCounts, $statusLabels, $statusClasses);
        $pageTitle = 'Tổng quan';
        View::admin('admin/dashboard/index', compact('stats', 'latestOrders','error', 'statusLabels', 'statusClasses', 'pageTitle', 'reportFilters', 'reportError', 'report', 'bestSelling', 'bestSellingError', 'statusCounts', 'statusCountsError', 'charts'));
    }

    // Phase 48: the data of the three charts, ready for json_encode in the View. Same numbers as the tables.
    // Period labels use the table format (dd/mm/yyyy, mm/yyyy or yyyy); status colours are the Bootstrap colour of
    // each status badge (bg-warning → "warning"), so the chart matches the orders page.
    public static function chartData(string $period, array $revenueRows, array $bestSelling, array $statusCounts, array $statusLabels, array $statusClasses): array
    {
        $revenue = ['labels'=>[], 'revenue'=>[], 'orders'=>[]];
        foreach ($revenueRows as $row) {
            $revenue['labels'][] = \MotoParts\App\Core\DateFormat::period($period, (string) $row['period']);
            $revenue['revenue'][] = round((float) $row['revenue'], 2);
            $revenue['orders'][] = (int) $row['order_count'];
        }
        $best = ['names'=>[], 'sold'=>[], 'revenue'=>[]];
        foreach ($bestSelling as $product) {
            $best['names'][] = (string) ($product['name'] ?? ('Sản phẩm ' . \MotoParts\App\Core\RecordCode::product((int) $product['product_id'])));
            $best['sold'][] = (int) $product['sold'];
            $best['revenue'][] = round((float) $product['revenue'], 2);
        }
        $status = ['keys'=>[], 'labels'=>[], 'counts'=>[], 'colors'=>[], 'total'=>0];
        foreach ($statusCounts as $key => $count) {
            $status['keys'][] = (string) $key;
            $status['labels'][] = $statusLabels[$key] ?? (string) $key;
            $status['counts'][] = (int) $count;
            $status['colors'][] = preg_match('/\bbg-([a-z]+)\b/', $statusClasses[$key] ?? '', $match) ? $match[1] : 'secondary';
            $status['total'] += (int) $count;
        }
        return ['revenue'=>$revenue, 'best'=>$best, 'status'=>$status];
    }

    public static function revenueFilters(array $input): array
    {
        // Defaults: this month up to today (Vietnam time). Dates are returned as Y-m-d for the queries; the
        // view shows them as dd/mm/yyyy. Accepted input: dd/mm/yyyy, or yyyy-mm-dd from old links.
        $filters = ['from'=>\MotoParts\App\Core\DateFormat::today(true), 'to'=>\MotoParts\App\Core\DateFormat::today(), 'period'=>'day'];
        $error = '';
        foreach ($filters as $key=>$default) {
            if (!array_key_exists($key, $input)) continue;
            if (!is_string($input[$key]) || strlen($input[$key]) > 10) { $error = 'Bộ lọc doanh thu không hợp lệ.'; continue; }
            $filters[$key] = trim($input[$key]);
        }
        foreach (['from'=>'Từ ngày','to'=>'Đến ngày'] as $key=>$label) {
            $day = \MotoParts\App\Core\DateFormat::parseInput($filters[$key]);
            if ($day === null) $error = $label . ' không hợp lệ, nhập theo dạng dd/mm/yyyy.';
            else $filters[$key] = $day;
        }
        if (!in_array($filters['period'], ['day','month','year'], true)) $error = 'Kỳ báo cáo không hợp lệ.';
        if ($error === '' && $filters['from'] > $filters['to']) $error = 'Từ ngày không được lớn hơn đến ngày.';
        return [$filters, $error];
    }
}
