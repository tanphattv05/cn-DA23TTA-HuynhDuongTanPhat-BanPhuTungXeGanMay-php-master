<?php
namespace MotoParts\App\Models;

if (!defined('MOTOPARTS_MVC_ENTRY')) {
    http_response_code(403);
    exit;
}

final class StorefrontProduct
{
    private \mysqli $connection;

    public function __construct(\mysqli $connection)
    {
        $this->connection = $connection;
    }

    private const FROM = ' FROM products p INNER JOIN categories c ON c.id = p.category_id';
    private const SORTS = [
        'newest' => 'p.created_at DESC, p.id DESC',
        'price_asc' => 'p.price ASC, p.id DESC',
        'price_desc' => 'p.price DESC, p.id DESC',
        'name_asc' => 'p.name ASC, p.id DESC',
    ];

    // One predicate builder for both queries. Values arrive normalized by Controller.
    private function conditions(array $filters): array
    {
        $parts = []; $types = ''; $values = [];
        if (($filters['vehicle_year'] ?? '') !== '') {
            $parts[] = 'EXISTS (SELECT 1 FROM product_vehicle_compatibility pvc WHERE pvc.product_id=p.id AND pvc.vehicle_year_id=?)';
            $types .= 'i'; $values[] = (int)$filters['vehicle_year'];
        }
        if ($filters['q'] !== '') {
            // Explicit ! escape also makes literal backslashes independent of SQL mode.
            $term = '%' . strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $parts[] = "(p.name LIKE ? ESCAPE '!' OR p.brand LIKE ? ESCAPE '!')";
            $types .= 'ss'; array_push($values, $term, $term);
        }
        if ($filters['category'] !== '') {
            $parts[] = 'p.category_id = ?'; $types .= 'i'; $values[] = (int) $filters['category'];
        }
        foreach (['min_price' => '>=', 'max_price' => '<='] as $key => $operator) {
            if ($filters[$key] !== '') {
                $parts[] = 'p.price ' . $operator . ' ?'; $types .= 's'; $values[] = $filters[$key];
            }
        }
        if ($filters['stock'] === 'in_stock') $parts[] = 'p.stock > 0';
        if ($filters['stock'] === 'out_of_stock') $parts[] = 'p.stock <= 0';
        return [$parts ? ' WHERE ' . implode(' AND ', $parts) : '', $types, $values];
    }

    private function rows(string $sql, string $types = '', array $values = []): array
    {
        $statement = $this->connection->prepare($sql);
        try {
            if ($types !== '') $statement->bind_param($types, ...$values);
            $statement->execute();
            return $statement->get_result()->fetch_all(MYSQLI_ASSOC);
        } finally { $statement->close(); }
    }

    public function categories(): array
    {
        return $this->rows('SELECT id, name FROM categories ORDER BY name ASC, id ASC');
    }

    public function vehicleChoices(int $brand, int $model, int $year): array
    {
        $brands = $this->rows('SELECT id,name FROM vehicle_brands ORDER BY name,id');
        $models = $years = [];
        if ($brand && !in_array($brand, array_column($brands, 'id'))) throw new \DomainException('Hãng xe không tồn tại.');
        if ($brand) $models = $this->rows('SELECT id,name FROM vehicle_models WHERE brand_id=? ORDER BY name,id', 'i', [$brand]);
        if ($model && !in_array($model, array_column($models, 'id'))) throw new \DomainException('Dòng xe không thuộc hãng đã chọn.');
        if ($model) $years = $this->rows('SELECT id,year AS name FROM vehicle_years WHERE model_id=? ORDER BY year,id', 'i', [$model]);
        if ($year && !in_array($year, array_column($years, 'id'))) throw new \DomainException('Đời xe không thuộc dòng đã chọn.');
        return compact('brands', 'models', 'years', 'brand', 'model', 'year');
    }

    public function compatibleVehicles(int $productId): array
    {
        return $this->rows(
            'SELECT b.id AS brand_id, b.name AS brand_name, m.id AS model_id, m.name AS model_name, y.id AS year_id, y.year
             FROM product_vehicle_compatibility pvc
             INNER JOIN vehicle_years y ON y.id = pvc.vehicle_year_id
             INNER JOIN vehicle_models m ON m.id = y.model_id
             INNER JOIN vehicle_brands b ON b.id = m.brand_id
             WHERE pvc.product_id = ?
             ORDER BY b.name, b.id, m.name, m.id, y.year, y.id', 'i', [$productId]);
    }

    public function priceBounds(): array
    {
        return $this->rows('SELECT MIN(p.price) AS minimum, MAX(p.price) AS maximum' . self::FROM)[0];
    }

    public function count(array $filters): int
    {
        [$where, $types, $values] = $this->conditions($filters);
        return (int) $this->rows('SELECT COUNT(*) AS total' . self::FROM . $where, $types, $values)[0]['total'];
    }

    public function page(array $filters, int $offset): array
    {
        [$where, $types, $values] = $this->conditions($filters);
        $sort = self::SORTS[$filters['sort']] ?? self::SORTS['newest'];
        $types .= 'ii'; array_push($values, 12, max(0, $offset));
        return $this->rows('SELECT p.id, p.name, p.price, p.image, p.brand, p.stock, c.name AS category_name'
            . self::FROM . $where . ' ORDER BY ' . $sort . ' LIMIT ? OFFSET ?', $types, $values);
    }

    public function find(int $id): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT p.id, p.name, p.price, p.image, p.brand, p.stock, p.description,
                    c.name AS category_name
             FROM products p INNER JOIN categories c ON c.id = p.category_id
             WHERE p.id = ?'
        );
        try {
            $statement->bind_param('i', $id);
            $statement->execute();
            return $statement->get_result()->fetch_assoc();
        } finally { $statement->close(); }
    }
}
