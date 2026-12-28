<?php
namespace MotoParts\App\Models;

use MotoParts\App\Core\RecordCode;

if (!defined('MOTOPARTS_MVC_ENTRY')) {
    http_response_code(403);
    exit;
}

final class Product
{
    public const LOW_STOCK_LIMIT = 5;

    public static function stockBadge($stock): array
    {
        if ($stock === null || (int) $stock < 0) return ['Chưa xác định', 'bg-secondary'];
        if ((int) $stock === 0) return ['Hết hàng', 'bg-danger'];
        if ((int) $stock <= self::LOW_STOCK_LIMIT) return ['Sắp hết', 'bg-warning text-dark'];
        return ['Còn hàng', 'bg-success'];
    }

    private \mysqli $connection;

    public function __construct(\mysqli $connection)
    {
        $this->connection = $connection;
    }

    private function query(string $sql, string $types = '', array $values = []): \mysqli_stmt
    {
        $statement = $this->connection->prepare($sql);
        if ($types !== '') $statement->bind_param($types, ...$values);
        $statement->execute();
        return $statement;
    }

    private function filters(string $keyword, int $categoryId): array
    {
        $where = ' WHERE 1=1';
        $types = '';
        $values = [];
        $code = RecordCode::parse(RecordCode::PRODUCT, $keyword);
        if ($code !== null) {
            // Phase 61: an SP code (SP000012, sp12, SP 12) finds exactly that product.
            $where .= ' AND p.id = ?';
            $types = 'i';
            $values = [$code];
        } elseif ($keyword !== '') {
            $where .= " AND (p.name LIKE ? ESCAPE '!' OR p.brand LIKE ? ESCAPE '!')";
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword) . '%';
            $types = 'ss';
            $values = [$like, $like];
        }
        if ($categoryId) {
            $where .= ' AND p.category_id = ?';
            $types .= 'i';
            $values[] = $categoryId;
        }
        return [$where, $types, $values];
    }

    public function count(string $keyword, int $categoryId): int
    {
        [$where, $types, $values] = $this->filters($keyword, $categoryId);
        return (int) $this->query('SELECT COUNT(*) AS total FROM san_pham p' . $where, $types, $values)->get_result()->fetch_assoc()['total'];
    }

    public function paginate(string $keyword, int $categoryId, int $limit, int $offset): array
    {
        [$where, $types, $values] = $this->filters($keyword, $categoryId);
        return $this->query(
            // Phase 59: category_hidden marks products whose category is hidden (not shown in the shop).
            'SELECT p.*, c.name AS category_name, c.is_hidden AS category_hidden FROM san_pham p LEFT JOIN danh_muc c ON c.id=p.category_id'
            . $where . ' ORDER BY p.id DESC LIMIT ? OFFSET ?',
            $types . 'ii', array_merge($values, [$limit, $offset])
        )->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function find(int $id, bool $lock = false): ?array
    {
        return $this->query('SELECT * FROM san_pham WHERE id = ?' . ($lock ? ' FOR UPDATE' : ''), 'i', [$id])->get_result()->fetch_assoc();
    }

    private function values(array $data, string $image): array
    {
        return [(int) $data['category_id'], $data['name'], $data['price'], $image,
            $data['brand'], (int) $data['stock'], $data['description']];
    }

    public function create(array $data, string $image): void
    {
        $this->query(
            'INSERT INTO san_pham (category_id,name,price,image,brand,stock,description) VALUES (?,?,?,?,?,?,?)',
            'issssis', $this->values($data, $image)
        );
    }

    public function update(int $id, array $data, string $image): void
    {
        $this->query(
            'UPDATE san_pham SET category_id=?, name=?, price=?, image=?, brand=?, stock=?, description=? WHERE id=?',
            'issssisi', array_merge($this->values($data, $image), [$id])
        );
    }

    // Phase 56: number of products whose image column is this file name (old image clean-up after a replace).
    public function imageUsage(string $image): int
    {
        return (int) $this->query('SELECT COUNT(*) FROM san_pham WHERE image = ?', 's', [$image])->get_result()->fetch_row()[0];
    }

    // Phase 59: Admin hides / shows instead of deleting. Returns the name; null when the row is missing.
    public function setHidden(int $id, bool $hidden): ?string
    {
        $this->connection->begin_transaction();
        try {
            $row = $this->query('SELECT name FROM san_pham WHERE id = ? FOR UPDATE', 'i', [$id])->get_result()->fetch_assoc();
            if ($row) $this->query('UPDATE san_pham SET is_hidden = ? WHERE id = ?', 'ii', [$hidden ? 1 : 0, $id]);
            $this->connection->commit();
            return $row ? (string) $row['name'] : null;
        } catch (\Throwable $e) {
            $this->connection->rollback();
            throw $e;
        }
    }
}
