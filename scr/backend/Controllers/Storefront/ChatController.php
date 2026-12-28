<?php
namespace MotoParts\App\Controllers\Storefront;

use MotoParts\App\Core\AuthCsrf;
use MotoParts\App\Middleware\Authenticate;
use MotoParts\App\Models\Chat;
use MotoParts\App\Services\ChatService;

if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

// JSON endpoints for the storefront chat widget. The conversation is always the
// authenticated customer's own; no conversation or user ID is accepted from requests.
final class ChatController
{
    private const UNAVAILABLE = 'Chức năng nhắn tin chưa khả dụng. Vui lòng thử lại sau.';

    private function json(int $status, array $data): void
    {
        http_response_code($status);
        if ($status === 429) header('Retry-After: 60');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    private function customer(string $method): array
    {
        ini_set('display_errors', '0');
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== $method) {
            header('Allow: ' . $method);
            $this->json(405, ['error' => 'Phương thức không được hỗ trợ.']);
        }
        try { $user = Authenticate::current(); }
        catch (\Throwable $e) { $this->failure($e, 'auth'); }
        if (!$user) $this->json(401, ['error' => 'Vui lòng đăng nhập để nhắn tin với cửa hàng.', 'login' => true]);
        if ($user['role'] !== 'customer') $this->json(403, ['error' => 'Chỉ khách hàng được sử dụng chức năng nhắn tin.']);
        return $user;
    }

    private function failure(\Throwable $e, string $where): void
    {
        error_log('MotoParts chat ' . $where . ': ' . get_class($e) . ' code=' . (int) $e->getCode());
        $this->json(503, ['error' => self::UNAVAILABLE, 'unavailable' => true]);
    }

    private function model(): Chat
    {
        return new Chat(Authenticate::connection());
    }

    public function messages(): void
    {
        $user = $this->customer('GET');
        // Polling must not hold the PHP session lock.
        session_write_close();
        $afterId = ChatService::messageId($_GET['after_id'] ?? null);
        if ($afterId === null) $this->json(400, ['error' => 'Mã tin nhắn không hợp lệ.']);
        try { $data = $this->model()->customerMessages((int) $user['id'], $afterId); }
        catch (\Throwable $e) { $this->failure($e, 'read'); }
        $this->json(200, ['messages' => ChatService::presentAll($data['messages'], 'customer'), 'unread' => $data['unread']]);
    }

    public function action(): void
    {
        $user = $this->customer('POST');
        if (!AuthCsrf::valid($_POST['csrf_token'] ?? null)) $this->json(403, ['error' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.']);
        session_write_close();
        $operation = $_POST['operation'] ?? null;
        try {
            if ($operation === 'send') {
                $message = $this->model()->sendCustomer((int) $user['id'], ChatService::body($_POST['body'] ?? null));
                $this->json(201, ['message' => ChatService::present($message, 'customer')]);
            }
            if ($operation === 'read') {
                $upTo = ChatService::messageId($_POST['up_to'] ?? null);
                if ($upTo === null) throw new \DomainException('Mã tin nhắn không hợp lệ.', 400);
                $this->json(200, ['unread' => $this->model()->markCustomerRead((int) $user['id'], $upTo)]);
            }
            throw new \DomainException('Thao tác không hợp lệ.', 400);
        } catch (\DomainException $e) {
            $code = in_array($e->getCode(), [400, 403, 404, 422, 429], true) ? $e->getCode() : 400;
            $this->json($code, ['error' => $e->getMessage()]);
        } catch (\Throwable $e) { $this->failure($e, 'write'); }
    }
}
