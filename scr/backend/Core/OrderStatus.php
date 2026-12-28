<?php
namespace MotoParts\App\Core;

if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

// Status metadata shared by Admin and storefront. Phase 55: the transition rules live here too, so the
// storefront (customer cancel) and Admin use the same table.
final class OrderStatus
{
    public static function labels(): array
    {
        return [
            'pending' => 'Chờ xác nhận',
            'confirmed' => 'Đã xác nhận',
            'shipping' => 'Đang giao hàng',
            'completed' => 'Đã hoàn thành',
            'cancelled' => 'Đã hủy'
        ];
    }

    // Allowed next statuses. Admin may move along any arrow; a customer may only cancel (see customerCanCancel).
    public static function transitions(): array
    {
        return [
            'pending' => ['confirmed', 'cancelled'],
            'confirmed' => ['shipping', 'cancelled'],
            'shipping' => ['completed'],
            'completed' => [],
            'cancelled' => []
        ];
    }

    // Phase 55: a customer cancels only a pending order (and only while the rules allow pending -> cancelled).
    public static function customerCanCancel(string $status): bool
    {
        return $status === 'pending' && in_array('cancelled', self::transitions()['pending'], true);
    }

    public static function classes(): array
    {
        return [
            'pending' => 'bg-warning text-dark',
            'confirmed' => 'bg-primary',
            'shipping' => 'bg-info text-dark',
            'completed' => 'bg-success',
            'cancelled' => 'bg-danger'
        ];
    }
}
