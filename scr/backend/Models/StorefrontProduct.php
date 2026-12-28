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

    // Data for the navbar "Sản phẩm" menu: the vehicle tree (see vehicleMenu). Any DB error: [],
    // so the menu keeps only "Tất cả sản phẩm".
    public static function navbarMenu(): array
    {
        try {
            $conn = null;
            require dirname(__DIR__) . '/config/database.php';
            if (!$conn instanceof \mysqli) return [];
            try {
                return (new self($conn))->vehicleMenu();
            } finally { $conn->close(); }
        } catch (\Throwable $exception) {
            error_log('MotoParts navbar menu: ' . get_class($exception) . ' code=' . (int) $exception->getCode());
            return [];
        }
    }

    // Brand → models, each with its number of compatible products (0: shown dimmed in the menu), in
    // one query whatever the number of models. Counts include out-of-stock products.
    public function vehicleMenu(): array
    {
        $brands = [];
        foreach ($this->rows('SELECT b.id AS brand_id, b.name AS brand_name, m.id AS model_id, m.name AS model_name, COUNT(DISTINCT p.id) AS count'
            // Phase 47: hidden models (is_hidden = 1) are left out of the menu. Phase 59: hidden brands too.
            . ' FROM hang_xe b LEFT JOIN dong_xe m ON m.brand_id = b.id AND m.is_hidden = 0'
            // Phase 59: counts only products the shop shows (product and its category not hidden).
            . ' LEFT JOIN xe_tuong_thich pvc ON pvc.vehicle_model_id = m.id'
            . ' LEFT JOIN (san_pham p INNER JOIN danh_muc pc ON pc.id = p.category_id AND pc.is_hidden = 0) ON p.id = pvc.product_id AND p.is_hidden = 0'
            . ' WHERE b.is_hidden = 0'
            . ' GROUP BY b.id, b.name, m.id, m.name ORDER BY b.name, b.id, m.name, m.id') as $row) {
            $brand = (int)$row['brand_id'];
            $brands[$brand] ??= ['id'=>$brand, 'name'=>(string)$row['brand_name'], 'models'=>[]];
            if ($row['model_id'] !== null) {
                $brands[$brand]['models'][] = ['id'=>(int)$row['model_id'], 'name'=>(string)$row['model_name'], 'count'=>(int)$row['count']];
            }
        }
        return array_values($brands);
    }

    // Part types for the catalog chips: those with at least one product fitting the vehicle (brand:
    // any of its models; brand + model: that model), or with any product when no vehicle is chosen.
    public function categoriesWithProducts(int $brand, int $model): array
    {
        $vehicle = $this->vehiclePredicate($brand, $model);
        return $this->rows('SELECT c.id, c.name FROM danh_muc c WHERE c.is_hidden = 0 AND EXISTS (SELECT 1 FROM san_pham p WHERE p.category_id = c.id AND p.is_hidden = 0'
            . ($vehicle ? ' AND ' . $vehicle[0] : '') . ') ORDER BY c.name ASC, c.id ASC', $vehicle ? 'i' : '', $vehicle ? [$vehicle[1]] : []);
    }

    // Phase 59: the shop never shows a hidden product or a product of a hidden category.
    private const FROM = ' FROM san_pham p INNER JOIN danh_muc c ON c.id = p.category_id AND c.is_hidden = 0 AND p.is_hidden = 0';
    private const SORTS = [
        'newest' => 'p.created_at DESC, p.id DESC',
        'price_asc' => 'p.price ASC, p.id DESC',
        'price_desc' => 'p.price DESC, p.id DESC',
        'name_asc' => 'p.name ASC, p.id DESC',
    ];

    // Approximate keyword search (phase 33). The columns are utf8mb4_general_ci, which already ignores
    // case and Vietnamese accents (nhot = Nhớt) but not đ/Đ, so both sides map đ to d.
    private const SEARCH_COLUMNS = ['p.name', 'p.brand', 'c.name'];
    // Step used by count() for the current filters: page() repeats it, so both queries agree.
    private ?string $prefixSearchFor = null;

    private static function searchColumn(string $column): string
    {
        return "REPLACE(LOWER(" . $column . "), 'đ', 'd')";
    }

    private static function like(string $value, string $before = '%', string $after = '%'): string
    {
        return $before . strtr($value, ['!' => '!!', '%' => '!%', '_' => '!_']) . $after;
    }

    // Keyword → lower case, single spaces, đ → d; words of 2+ characters; prefixes for step 2.
    private static function searchTerms(string $keyword): array
    {
        $text = strtr(mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $keyword)), 'UTF-8'), ['đ' => 'd']);
        $words = $text === '' ? [] : explode(' ', $text);
        // Step 2 joins runs of very short pieces first ("bu ri" → "buri"), then keeps 2 characters per word.
        $tokens = []; $run = '';
        foreach ($words as $word) {
            if (mb_strlen($word, 'UTF-8') <= 2) { $run .= $word; continue; }
            if ($run !== '') { $tokens[] = $run; $run = ''; }
            $tokens[] = $word;
        }
        if ($run !== '') $tokens[] = $run;
        $long = static fn(array $items): array => array_values(array_filter($items, static fn($item) => mb_strlen($item, 'UTF-8') >= 2));
        return [
            'joined' => str_replace(' ', '', $text),
            'words' => array_values(array_unique($long($words))),
            'prefixes' => array_values(array_unique(array_map(static fn($token) => mb_substr($token, 0, 2, 'UTF-8'), $long($tokens)))),
        ];
    }

    // Step 1: (a) the phrase as before, or (b) without spaces, or (c) every word somewhere in name/brand/
    // category. Step 2 (only when step 1 finds nothing): every prefix starts a word of name/brand/category.
    // Fuzzy parts need a keyword of 2+ characters; a 1-character keyword keeps the old literal match only.
    private function searchCondition(string $keyword, bool $prefix): array
    {
        $terms = self::searchTerms($keyword);
        $fuzzy = mb_strlen($terms['joined'], 'UTF-8') >= 2;
        $types = ''; $values = [];
        $anyColumn = function (array $patterns) use (&$types, &$values): string {
            $parts = [];
            foreach (self::SEARCH_COLUMNS as $column) foreach ($patterns as [$expression, $pattern]) {
                $parts[] = sprintf($expression, self::searchColumn($column)) . " LIKE ? ESCAPE '!'";
                $types .= 's'; $values[] = $pattern;
            }
            return '(' . implode(' OR ', $parts) . ')';
        };
        if ($prefix) {
            $all = [];
            foreach ($terms['prefixes'] as $start) $all[] = $anyColumn([['%s', self::like($start, '')], ['%s', self::like($start, '% ')]]);
            return [$all ? '(' . implode(' AND ', $all) . ')' : '0 = 1', $types, $values];
        }
        $term = self::like($keyword);
        $types .= 'ss'; array_push($values, $term, $term);
        $any = ["p.name LIKE ? ESCAPE '!'", "p.brand LIKE ? ESCAPE '!'"];
        if ($fuzzy) {
            $any[] = $anyColumn([["REPLACE(%s, ' ', '')", self::like($terms['joined'])]]);
            $every = [];
            foreach ($terms['words'] as $word) $every[] = $anyColumn([['%s', self::like($word)]]);
            if ($every) $any[] = '(' . implode(' AND ', $every) . ')';
        }
        return ['(' . implode(' OR ', $any) . ')', $types, $values];
    }

    private function canPrefixSearch(array $filters): bool
    {
        return $filters['q'] !== '' && self::searchTerms($filters['q'])['prefixes'] !== [];
    }

    private static function filterKey(array $filters): string
    {
        return json_encode($filters, JSON_THROW_ON_ERROR);
    }

    // One predicate builder for both queries. Values arrive normalized by Controller.
    private function conditions(array $filters, bool $prefixSearch = false): array
    {
        $parts = []; $types = ''; $values = [];
        $vehicle = $this->vehiclePredicate((int)($filters['vehicle_brand'] ?? 0), (int)($filters['vehicle_model'] ?? 0));
        if ($vehicle) {
            $parts[] = $vehicle[0]; $types .= 'i'; $values[] = $vehicle[1];
        }
        if ($filters['q'] !== '') {
            // Explicit ! escape also makes literal backslashes independent of SQL mode.
            [$search, $searchTypes, $searchValues] = $this->searchCondition($filters['q'], $prefixSearch);
            $parts[] = $search; $types .= $searchTypes; array_push($values, ...$searchValues);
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
        // Phase 59: a hidden category is treated like a missing one ("Danh mục không hợp lệ…").
        return $this->rows('SELECT id, name FROM danh_muc WHERE is_hidden = 0 ORDER BY name ASC, id ASC');
    }

    // Brand only: any visible model of the brand. Brand + model: that model (validated by Controller as visible).
    private function vehiclePredicate(int $brand, int $model): ?array
    {
        if ($model) return ['EXISTS (SELECT 1 FROM xe_tuong_thich pvc WHERE pvc.product_id=p.id AND pvc.vehicle_model_id=?)', $model];
        if ($brand) return ['EXISTS (SELECT 1 FROM xe_tuong_thich pvc INNER JOIN dong_xe vm ON vm.id=pvc.vehicle_model_id'
            . ' WHERE pvc.product_id=p.id AND vm.brand_id=? AND vm.is_hidden=0)', $brand];
        return null;
    }

    public function vehicleChoices(int $brand, int $model): array
    {
        // Phase 59: a hidden brand is treated like a missing one ("Hãng xe không tồn tại."), so its models are unreachable too.
        $brands = $this->rows('SELECT id,name FROM hang_xe WHERE is_hidden=0 ORDER BY name,id');
        $models = [];
        if ($model && !$brand) throw new \DomainException('Vui lòng chọn hãng xe trước khi chọn dòng xe.');
        if ($brand && !in_array($brand, array_column($brands, 'id'))) throw new \DomainException('Hãng xe không tồn tại.');
        // Phase 47: a hidden model is treated like a missing one ("Dòng xe không thuộc hãng đã chọn.").
        if ($brand) $models = $this->rows('SELECT id,name FROM dong_xe WHERE brand_id=? AND is_hidden=0 ORDER BY name,id', 'i', [$brand]);
        if ($model && !in_array($model, array_column($models, 'id'))) throw new \DomainException('Dòng xe không thuộc hãng đã chọn.');
        return compact('brands', 'models', 'brand', 'model');
    }

    public function priceBounds(): array
    {
        return $this->rows('SELECT MIN(p.price) AS minimum, MAX(p.price) AS maximum' . self::FROM)[0];
    }

    // Step 1 count; when it finds nothing for a keyword, the step 2 (prefix) count, remembered for page().
    public function count(array $filters): int
    {
        $this->prefixSearchFor = null;
        $total = $this->countWhere($filters, false);
        if ($total === 0 && $this->canPrefixSearch($filters)) {
            $this->prefixSearchFor = self::filterKey($filters);
            $total = $this->countWhere($filters, true);
        }
        return $total;
    }

    private function countWhere(array $filters, bool $prefixSearch): int
    {
        [$where, $types, $values] = $this->conditions($filters, $prefixSearch);
        return (int) $this->rows('SELECT COUNT(*) AS total' . self::FROM . $where, $types, $values)[0]['total'];
    }

    public function page(array $filters, int $offset): array
    {
        [$where, $types, $values] = $this->conditions($filters, $this->prefixSearchFor === self::filterKey($filters));
        $sort = self::SORTS[$filters['sort']] ?? self::SORTS['newest'];
        $types .= 'ii'; array_push($values, 12, max(0, $offset));
        return $this->rows('SELECT p.id, p.name, p.price, p.image, p.brand, p.stock, c.name AS category_name'
            . self::FROM . $where . ' ORDER BY ' . $sort . ' LIMIT ? OFFSET ?', $types, $values);
    }

    // Home page "Sản phẩm mới" (phase 38): the newest products, same columns and order as the catalog default.
    public function newest(int $limit): array
    {
        return $this->rows('SELECT p.id, p.name, p.price, p.image, p.brand, p.stock, c.name AS category_name'
            . self::FROM . ' ORDER BY ' . self::SORTS['newest'] . ' LIMIT ?', 'i', [max(1, min(24, $limit))]);
    }

    public function find(int $id): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT p.id, p.name, p.price, p.image, p.brand, p.stock, p.description,
                    c.name AS category_name
             FROM san_pham p INNER JOIN danh_muc c ON c.id = p.category_id
             WHERE p.id = ? AND p.is_hidden = 0 AND c.is_hidden = 0'
        );
        try {
            $statement->bind_param('i', $id);
            $statement->execute();
            return $statement->get_result()->fetch_assoc();
        } finally { $statement->close(); }
    }
}
