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

    // Data for the navbar "Sản phẩm" menu: [categories, vehicle tree]. The catalog passes its
    // (vehicle-enriched) categories; other pages load them here. Any DB error: [[], []], so the
    // menu keeps only "Tất cả sản phẩm".
    public static function navbarMenu(?array $categories = null): array
    {
        try {
            $conn = null;
            require dirname(__DIR__) . '/config/database.php';
            if (!$conn instanceof \mysqli) return [[], []];
            try {
                $model = new self($conn);
                return [$categories ?? $model->categories(), $model->vehicleMenu()];
            } finally { $conn->close(); }
        } catch (\Throwable $exception) {
            error_log('MotoParts navbar menu: ' . get_class($exception) . ' code=' . (int) $exception->getCode());
            return [[], []];
        }
    }

    // Brand → model → categories with compatible products (counts include out-of-stock products).
    public function vehicleMenu(): array
    {
        $brands = [];
        foreach ($this->rows('SELECT b.id AS brand_id, b.name AS brand_name, m.id AS model_id, m.name AS model_name'
            . ' FROM vehicle_brands b LEFT JOIN vehicle_models m ON m.brand_id = b.id'
            . ' ORDER BY b.name, b.id, m.name, m.id') as $row) {
            $brand = (int)$row['brand_id'];
            $brands[$brand] ??= ['id'=>$brand, 'name'=>(string)$row['brand_name'], 'count'=>0, 'models'=>[]];
            if ($row['model_id'] !== null) {
                $brands[$brand]['models'][(int)$row['model_id']] = ['id'=>(int)$row['model_id'], 'name'=>(string)$row['model_name'], 'count'=>0, 'categories'=>[]];
            }
        }
        foreach ($this->rows('SELECT m.brand_id, COUNT(DISTINCT pvc.product_id) AS count FROM product_vehicle_compatibility pvc'
            . ' INNER JOIN vehicle_models m ON m.id = pvc.vehicle_model_id GROUP BY m.brand_id') as $row) {
            if (isset($brands[(int)$row['brand_id']])) $brands[(int)$row['brand_id']]['count'] = (int)$row['count'];
        }
        foreach ($this->rows('SELECT m.brand_id, pvc.vehicle_model_id AS model_id, c.id, c.name, COUNT(*) AS count'
            . ' FROM product_vehicle_compatibility pvc INNER JOIN vehicle_models m ON m.id = pvc.vehicle_model_id'
            . ' INNER JOIN products p ON p.id = pvc.product_id INNER JOIN categories c ON c.id = p.category_id'
            . ' GROUP BY m.brand_id, pvc.vehicle_model_id, c.id, c.name ORDER BY c.name, c.id') as $row) {
            [$brand, $model] = [(int)$row['brand_id'], (int)$row['model_id']];
            if (!isset($brands[$brand]['models'][$model])) continue;
            $brands[$brand]['models'][$model]['categories'][] = ['id'=>(int)$row['id'], 'name'=>(string)$row['name'], 'count'=>(int)$row['count']];
            // One link per (product, model), so the sum is the number of products for the model.
            $brands[$brand]['models'][$model]['count'] += (int)$row['count'];
        }
        foreach ($brands as &$brand) $brand['models'] = array_values($brand['models']);
        unset($brand);
        return array_values($brands);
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
        $vehicle = $this->vehiclePredicate((int)($filters['vehicle_brand'] ?? 0), (int)($filters['vehicle_model'] ?? 0));
        if ($vehicle) {
            $parts[] = $vehicle[0]; $types .= 'i'; $values[] = $vehicle[1];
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

    // Brand only: any model of the brand. Brand + model: that model (validated by Controller).
    private function vehiclePredicate(int $brand, int $model): ?array
    {
        if ($model) return ['EXISTS (SELECT 1 FROM product_vehicle_compatibility pvc WHERE pvc.product_id=p.id AND pvc.vehicle_model_id=?)', $model];
        if ($brand) return ['EXISTS (SELECT 1 FROM product_vehicle_compatibility pvc INNER JOIN vehicle_models vm ON vm.id=pvc.vehicle_model_id'
            . ' WHERE pvc.product_id=p.id AND vm.brand_id=?)', $brand];
        return null;
    }

    public function vehicleChoices(int $brand, int $model): array
    {
        $brands = $this->rows('SELECT id,name FROM vehicle_brands ORDER BY name,id');
        $models = [];
        if ($model && !$brand) throw new \DomainException('Vui lòng chọn hãng xe trước khi chọn dòng xe.');
        if ($brand && !in_array($brand, array_column($brands, 'id'))) throw new \DomainException('Hãng xe không tồn tại.');
        if ($brand) $models = $this->rows('SELECT id,name FROM vehicle_models WHERE brand_id=? ORDER BY name,id', 'i', [$brand]);
        if ($model && !in_array($model, array_column($models, 'id'))) throw new \DomainException('Dòng xe không thuộc hãng đã chọn.');
        return compact('brands', 'models', 'brand', 'model');
    }

    // Categories with at least one product compatible with the brand/model, with product counts.
    public function vehicleCategoryCounts(int $brand, int $model): array
    {
        $vehicle = $this->vehiclePredicate($brand, $model);
        if (!$vehicle) return [];
        return $this->rows('SELECT c.id, c.name, COUNT(*) AS count FROM products p INNER JOIN categories c ON c.id = p.category_id'
            . ' WHERE ' . $vehicle[0] . ' GROUP BY c.id, c.name ORDER BY c.name ASC, c.id ASC', 'i', [$vehicle[1]]);
    }

    public function compatibleVehicles(int $productId): array
    {
        return $this->rows(
            'SELECT b.id AS brand_id, b.name AS brand_name, m.id AS model_id, m.name AS model_name
             FROM product_vehicle_compatibility pvc
             INNER JOIN vehicle_models m ON m.id = pvc.vehicle_model_id
             INNER JOIN vehicle_brands b ON b.id = m.brand_id
             WHERE pvc.product_id = ?
             ORDER BY b.name, b.id, m.name, m.id', 'i', [$productId]);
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
