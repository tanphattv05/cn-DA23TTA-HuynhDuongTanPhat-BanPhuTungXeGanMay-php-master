<?php
if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }
require_once __DIR__ . '/product-bootstrap.php';

function order_status_labels(): array
{
    return \MotoParts\App\Core\OrderStatus::labels();
}

function order_transitions(): array
{
    // Phase 55: one table for Admin and storefront.
    return \MotoParts\App\Core\OrderStatus::transitions();
}

function order_status_classes(): array
{
    return \MotoParts\App\Core\OrderStatus::classes();
}
