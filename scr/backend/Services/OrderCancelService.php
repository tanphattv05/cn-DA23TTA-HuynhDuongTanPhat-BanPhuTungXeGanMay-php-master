<?php
namespace MotoParts\App\Services;

use MotoParts\App\Core\OrderCode;
use MotoParts\App\Core\OrderStatus;
use MotoParts\App\Models\Order;

if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

// Phase 55: a customer cancels their own pending order. One transaction: lock the order, check owner and status,
// then the shared Order::cancelLocked() (lock products, add stock back, set "cancelled").
final class OrderCancelService
{
    private \mysqli $connection;

    public function __construct(\mysqli $connection) { $this->connection = $connection; }

    // Throws \DomainException with a message for the customer; nothing is changed in that case.
    public function cancelByCustomer(int $orderId, int $userId): void
    {
        $orders = new Order($this->connection);
        $this->connection->begin_transaction();
        try {
            $order = $orders->lock($orderId);
            // Someone else's order is reported like a missing one (no hint that it exists).
            if (!$order || (int) $order['user_id'] !== $userId) throw new \DomainException('Không tìm thấy đơn hàng.');
            if ($order['status'] === 'cancelled') throw new \DomainException('Đơn hàng ' . OrderCode::format($orderId) . ' đã được hủy trước đó.');
            if (!OrderStatus::customerCanCancel((string) $order['status'])) {
                throw new \DomainException('Đơn đã được xác nhận, không thể hủy.');
            }
            $orders->cancelLocked($orderId);
            $this->connection->commit();
        } catch (\Throwable $error) {
            try { $this->connection->rollback(); } catch (\Throwable $ignored) {}
            throw $error;
        }
    }
}
