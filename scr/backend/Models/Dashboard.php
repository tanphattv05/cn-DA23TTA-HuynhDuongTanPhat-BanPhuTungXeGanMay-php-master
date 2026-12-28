<?php
namespace MotoParts\App\Models;

if (!defined('MOTOPARTS_MVC_ENTRY')) {
    http_response_code(403);
    exit;
}

final class Dashboard
{
    private \mysqli $connection;

    public function __construct(\mysqli $connection)
    {
        $this->connection = $connection;
    }

    public function statistics(): array
    {
        return $this->connection->query(
            "SELECT
                (SELECT COUNT(*) FROM san_pham) AS product_count,
                (SELECT COUNT(*) FROM san_pham WHERE stock = 0) AS out_of_stock_count,
                (SELECT COUNT(*) FROM san_pham WHERE stock BETWEEN 1 AND " . Product::LOW_STOCK_LIMIT . ") AS low_stock_count,
                (SELECT COUNT(*) FROM danh_muc) AS category_count,
                (SELECT COUNT(*) FROM nguoi_dung WHERE role = 'customer') AS customer_count,
                (SELECT COUNT(*) FROM don_hang) AS order_count,
                (SELECT COUNT(*) FROM don_hang WHERE status = 'pending') AS pending_count,
                (SELECT COALESCE(SUM(total), 0) FROM don_hang WHERE status = 'completed') AS revenue"
        )->fetch_assoc();
    }

    public function latestOrders(): array
    {
        return $this->connection->query(
            'SELECT id, fullname, total, status, created_at FROM don_hang ORDER BY id DESC LIMIT 10'
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function revenueReport(string $from, string $to, string $period): array
    {
        $formats = ['day'=>'%Y-%m-%d', 'month'=>'%Y-%m', 'year'=>'%Y'];
        if (!isset($formats[$period])) throw new \InvalidArgumentException('Invalid period');
        $start = $from . ' 00:00:00'; $end = $to . ' 23:59:59';
        $where = " FROM don_hang WHERE status='completed' AND created_at >= ? AND created_at <= ?";
        $summary = $this->connection->prepare('SELECT COUNT(*) AS order_count, COALESCE(SUM(total),0) AS revenue' . $where);
        $summary->bind_param('ss', $start, $end);
        $summary->execute();
        $totals = $summary->get_result()->fetch_assoc();
        $summary->close();
        // Only a code-owned format is interpolated; dates are bound parameters.
        $stmt = $this->connection->prepare("SELECT DATE_FORMAT(created_at, '" . $formats[$period] . "') AS period, COUNT(*) AS order_count, SUM(total) AS revenue" . $where . ' GROUP BY period ORDER BY period');
        $stmt->bind_param('ss', $start, $end);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return ['totals'=>$totals, 'rows'=>$rows];
    }

    // Phase 48: orders per status placed in the date range (by order date), every status in label order, 0 when none.
    public function statusCounts(string $from, string $to): array
    {
        $counts = array_fill_keys(array_keys(\MotoParts\App\Core\OrderStatus::labels()), 0);
        $stmt = $this->connection->prepare('SELECT status, COUNT(*) AS order_count FROM don_hang WHERE created_at >= ? AND created_at <= ? GROUP BY status');
        $start = $from . ' 00:00:00'; $end = $to . ' 23:59:59';
        $stmt->bind_param('ss', $start, $end);
        $stmt->execute();
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
            if (array_key_exists($row['status'], $counts)) $counts[$row['status']] = (int) $row['order_count'];
        }
        $stmt->close();
        return $counts;
    }

    public function bestSelling(string $from, string $to): array
    {
        $stmt = $this->connection->prepare(
            "SELECT od.product_id, p.name, SUM(od.quantity) AS sold, SUM(od.quantity * od.price) AS revenue
             FROM chi_tiet_don_hang od INNER JOIN don_hang o ON o.id = od.order_id
             LEFT JOIN san_pham p ON p.id = od.product_id
             WHERE o.status = 'completed' AND o.created_at >= ? AND o.created_at <= ?
             GROUP BY od.product_id, p.name
             ORDER BY sold DESC, revenue DESC, od.product_id ASC LIMIT 10"
        );
        $start = $from . ' 00:00:00'; $end = $to . ' 23:59:59';
        $stmt->bind_param('ss', $start, $end);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }
}
