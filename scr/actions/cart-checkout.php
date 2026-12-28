<?php
define('MOTOPARTS_MVC_ENTRY', true);
require_once __DIR__ . '/../backend/bootstrap.php';
(new \MotoParts\App\Controllers\Storefront\CartController())->checkoutSelected();
