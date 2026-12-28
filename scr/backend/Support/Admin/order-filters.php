<?php
if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }
require_once __DIR__ . '/order-status.php';
require_once __DIR__ . '/customer-view.php';

function order_list_filters(array $input): array
{
    $filters = [];
    $errors = [];
    foreach (['q' => 100, 'status' => 20, 'from' => 10, 'to' => 10] as $key => $limit) {
        $value = product_text($input, $key);
        if ((isset($input[$key]) && !is_string($input[$key]))
            || !mb_check_encoding($value, 'UTF-8') || mb_strlen($value, 'UTF-8') > $limit) {
            $errors[] = $key === 'q' ? 'Từ khóa phải là văn bản hợp lệ, tối đa 100 ký tự.' : 'Bộ lọc không hợp lệ.';
        }
        // Bound redisplayed values as well as SQL input.
        $filters[$key] = mb_substr($value, 0, $limit, 'UTF-8');
    }
    if ($filters['status'] !== '' && !array_key_exists($filters['status'], order_status_labels())) {
        $errors[] = 'Trạng thái lọc không hợp lệ.';
    }
    // Dates: dd/mm/yyyy, or yyyy-mm-dd from old links. Valid dates are kept as dd/mm/yyyy — the one form used
    // by the date box, the URL and the pagination links (it is what the box shows and submits).
    $days = [];
    foreach (['from' => 'Từ ngày', 'to' => 'Đến ngày'] as $key => $label) {
        if ($filters[$key] === '') continue;
        $days[$key] = \MotoParts\App\Core\DateFormat::parseInput($filters[$key]);
        if ($days[$key] === null) {
            $errors[] = $label . ' không hợp lệ, nhập theo dạng dd/mm/yyyy.';
        } else {
            $filters[$key] = \MotoParts\App\Core\DateFormat::input($days[$key]);
        }
    }
    if (!$errors && isset($days['from'], $days['to']) && $days['from'] > $days['to']) {
        $errors[] = 'Từ ngày không được lớn hơn đến ngày.';
    }
    return [$filters, array_unique($errors)];
}

function order_list_return_path($context): string
{
    if (!is_array($context)) {
        return 'orders.php';
    }
    [$filters, $errors] = order_list_filters($context);
    if ($errors) {
        return 'orders.php';
    }
    // Whitelist fields and construct a fixed local path; never accept a URL.
    return 'orders.php?' . http_build_query(array_merge($filters, ['page' => customer_page($context)]));
}
