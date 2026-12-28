<?php
namespace MotoParts\App\Models;

use MotoParts\App\Core\OrderCode;

if (!defined('MOTOPARTS_MVC_ENTRY')) {
    http_response_code(403);
    exit;
}

final class Order
{
    private \mysqli $connection;

    public function __construct(\mysqli $connection)
    {
        $this->connection = $connection;
    }

    private function query(string $sql, string $types = '', array $values = []): \mysqli_stmt
    {
        $statement = $this->connection->prepare($sql);
        if ($types !== '') {
            $statement->bind_param($types, ...$values);
        }
        $statement->execute();
        return $statement;
    }

    // Order ID from digits, or 0 (matches nothing) when it does not fit an INT.
    private static function orderId(string $digits): int
    {
        $digits = ltrim($digits, '0');
        return $digits !== '' && strlen($digits) <= 10 && (float) $digits <= 2147483647 ? (int) $digits : 0;
    }

    // A keyword that is a phone number or part of one: digits with optional spaces, dots, dashes and a
    // leading "+" ("0394 340 411", "0394-340-411", "+84394340411") → its digits; anything else → null.
    private static function phoneDigits(string $q): ?string
    {
        if (!preg_match('/\A\+?[0-9][0-9 .\-]*\z/', $q)) return null;
        return (string) preg_replace('/[^0-9]/', '', $q);
    }

    // Vietnamese international form "84xxxxxxxxx" (from "+84…") → the local form "0xxxxxxxxx".
    private static function localPhone(string $digits): ?string
    {
        return preg_match('/\A84([0-9]{9,10})\z/', $digits, $match) ? '0' . $match[1] : null;
    }

    private function condition(array $filters): array
    {
        $where = [];
        $types = '';
        $values = [];
        $q = trim((string) preg_replace('/\s+/u', ' ', $filters['q']));
        if ($q !== '') {
            $phone = self::phoneDigits($q);
            $code = OrderCode::parse($q);
            if ($code !== null || preg_match('/\A(?:DH ?|#)[0-9]+\z/i', $q)) {
                // An order code ("DH000022", "dh22", "DH 22", the old "#22"): exactly that order ID;
                // a code too large for an INT matches nothing (ID 0).
                $where[] = 'id = ?';
                $types .= 'i';
                $values[] = $code ?? 0;
            } elseif ($phone !== null) {
                // Digits ("22", "0394340411", "0394 340 411", "+84394340411"): the order ID (plain digits only)
                // or a phone containing them; phones are compared without spaces, dots and dashes.
                $patterns = array_values(array_unique(array_filter([$phone, self::localPhone($phone)])));
                $parts = [];
                foreach ($patterns as $digits) {
                    $parts[] = "REPLACE(REPLACE(REPLACE(phone, ' ', ''), '.', ''), '-', '') LIKE ? ESCAPE '!'";
                    $types .= 's';
                    $values[] = '%' . $digits . '%';
                }
                if (preg_match('/\A[0-9]+\z/', $q) && self::orderId($q) > 0) {
                    $parts[] = 'id = ?';
                    $types .= 'i';
                    $values[] = self::orderId($q);
                }
                $where[] = '(' . implode(' OR ', $parts) . ')';
            } else {
                // Other text: recipient name or phone, as before.
                $where[] = "(fullname LIKE ? ESCAPE '!' OR phone LIKE ? ESCAPE '!')";
                $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
                $types .= 'ss';
                array_push($values, $like, $like);
            }
        }
        if ($filters['status'] !== '') {
            $where[] = 'status = ?';
            $types .= 's';
            $values[] = $filters['status'];
        }
        if ($filters['from'] !== '') {
            $where[] = 'created_at >= ?';
            $types .= 's';
            $values[] = \MotoParts\App\Core\DateFormat::parseInput($filters['from']) . ' 00:00:00';
        }
        if ($filters['to'] !== '') {
            // don_hang.created_at is TIMESTAMP with second precision.
            $where[] = 'created_at <= ?';
            $types .= 's';
            $values[] = \MotoParts\App\Core\DateFormat::parseInput($filters['to']) . ' 23:59:59';
        }
        return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $types, $values];
    }

    public function count(array $filters): int
    {
        [$where, $types, $values] = $this->condition($filters);
        return (int) $this->query('SELECT COUNT(*) AS total FROM don_hang' . $where, $types, $values)->get_result()->fetch_assoc()['total'];
    }

    public function paginate(array $filters, int $limit, int $offset): array
    {
        [$where, $types, $values] = $this->condition($filters);
        return $this->query(
            'SELECT id, fullname, phone, total, status, created_at FROM don_hang' . $where . ' ORDER BY id DESC LIMIT ? OFFSET ?',
            $types . 'ii', array_merge($values, [$limit, $offset])
        )->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function find(int $id): ?array
    {
        return $this->query(
            "SELECT o.id, o.user_id, o.fullname, o.phone, o.address, o.note, o.total, o.status, o.created_at,
                    u.id AS customer_id
             FROM don_hang o LEFT JOIN nguoi_dung u ON u.id = o.user_id AND u.role = 'customer'
             WHERE o.id = ?", 'i', [$id]
        )->get_result()->fetch_assoc();
    }

    public function items(int $id): array
    {
        return $this->query(
            'SELECT od.product_id, od.quantity, od.price, od.price * od.quantity AS line_total,
                    p.name, p.image, p.id IS NOT NULL AS product_exists
             FROM chi_tiet_don_hang od LEFT JOIN san_pham p ON p.id = od.product_id
             WHERE od.order_id = ? ORDER BY od.id', 'i', [$id]
        )->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function totals(int $id, string $savedTotal): array
    {
        return $this->query(
            'SELECT COALESCE(SUM(price * quantity), 0) AS detail_total,
                    COALESCE(SUM(price * quantity), 0) <> CAST(? AS DECIMAL(12,2)) AS differs
             FROM chi_tiet_don_hang WHERE order_id = ?', 'si', [$savedTotal, $id]
        )->get_result()->fetch_assoc();
    }

    public function begin(): void
    {
        $this->connection->begin_transaction();
    }

    public function lock(int $id): ?array
    {
        return $this->query('SELECT id, user_id, status FROM don_hang WHERE id = ? FOR UPDATE', 'i', [$id])->get_result()->fetch_assoc();
    }

    public function restoreStock(int $id): void
    {
        $details = $this->query(
            'SELECT product_id, quantity FROM chi_tiet_don_hang WHERE order_id = ? ORDER BY product_id', 'i', [$id]
        )->get_result();
        $restore = $this->connection->prepare('UPDATE san_pham SET stock = stock + ? WHERE id = ?');
        while ($detail = $details->fetch_assoc()) {
            $productId = (int) $detail['product_id'];
            $quantity = (int) $detail['quantity'];
            $restore->bind_param('ii', $quantity, $productId);
            $restore->execute();
            if ($restore->affected_rows !== 1) {
                throw new \RuntimeException('Không thể hoàn trả tồn kho cho sản phẩm.');
            }
        }
    }

    // Phase 55: the one cancel used by Admin and by the customer. The caller has started the transaction, locked
    // the order with lock() and checked the status rule, so a cancelled order is never restocked twice.
    // Product rows are locked (FOR UPDATE, fixed order) before the stock is added back.
    public function cancelLocked(int $id): void
    {
        $this->query(
            'SELECT p.id FROM san_pham p INNER JOIN chi_tiet_don_hang od ON od.product_id = p.id
             WHERE od.order_id = ? ORDER BY p.id FOR UPDATE', 'i', [$id]
        )->get_result()->fetch_all();
        $this->restoreStock($id);
        $this->updateStatus($id, 'cancelled');
    }

    public function updateStatus(int $id, string $status): void
    {
        $this->query('UPDATE don_hang SET status = ? WHERE id = ?', 'si', [$status, $id]);
    }

    public function commit(): void
    {
        $this->connection->commit();
    }

    public function rollback(): void
    {
        $this->connection->rollback();
    }
}
