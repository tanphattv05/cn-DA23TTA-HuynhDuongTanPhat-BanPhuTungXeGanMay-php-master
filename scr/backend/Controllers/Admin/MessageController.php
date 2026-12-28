<?php
namespace MotoParts\App\Controllers\Admin;

use MotoParts\App\Core\View;
use MotoParts\App\Models\Chat;
use MotoParts\App\Services\ChatService;

if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

// Admin inbox. Admin role and the Admin CSRF token are enforced by product-bootstrap;
// replies are only accepted for conversations that already exist.
final class MessageController
{
    private const UNAVAILABLE = 'Chức năng nhắn tin chưa khả dụng. Vui lòng thử lại sau.';
    private Chat $model;
    private int $adminId;

    public function __construct()
    {
        global $conn, $baseUrl;
        require_once dirname(__DIR__, 2) . '/Support/Admin/product-bootstrap.php';
        $this->model = new Chat($conn);
        $this->adminId = (int) $_SESSION['user']['id'];
    }

    private function id($value): ?int
    {
        if (!is_string($value) || !preg_match('/\A[1-9][0-9]{0,9}\z/', $value)) return null;
        return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]) ?: null;
    }

    private function json(int $status, array $data): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        if ($status === 429) header('Retry-After: 60');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    private function log(\Throwable $e, string $where): void
    {
        error_log('MotoParts admin chat ' . $where . ': ' . get_class($e) . ' code=' . (int) $e->getCode());
    }

    public function index(): void
    {
        $pageTitle = 'Tin nhắn khách hàng';
        $q = mb_substr(product_text($_GET, 'q'), 0, 100, 'UTF-8');
        $page = $this->id($_GET['page'] ?? null) ?? 1;
        $flash = $_SESSION['chat_admin_flash'] ?? '';
        unset($_SESSION['chat_admin_flash']);
        $listing = ['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 1];
        $conversation = null; $messages = []; $error = ''; $unavailable = '';
        try {
            $listing = $this->model->adminList($q, $page);
            if (isset($_GET['id'])) {
                $id = $this->id($_GET['id']);
                $conversation = $id ? $this->model->conversation($id) : null;
                if (!$conversation) { http_response_code(404); $error = 'Không tìm thấy cuộc trò chuyện.'; }
                else $messages = ChatService::presentAll($this->model->adminMessages((int) $conversation['id'], 0), 'admin', (string) $conversation['fullname']);
            }
        } catch (\Throwable $e) {
            $this->log($e, 'index');
            http_response_code(503); $unavailable = self::UNAVAILABLE; $conversation = null; $messages = [];
        }
        $csrfToken = $_SESSION['csrf_token'];
        $maxLength = ChatService::MAX_LENGTH;
        View::admin('admin/messages/index', compact('pageTitle', 'q', 'listing', 'conversation', 'messages', 'error', 'unavailable', 'flash', 'csrfToken', 'maxLength'));
    }

    public function poll(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') { header('Allow: GET'); $this->json(405, ['error' => 'Chỉ chấp nhận GET.']); }
        session_write_close();
        $id = $this->id($_GET['id'] ?? null);
        $afterId = ChatService::messageId($_GET['after_id'] ?? null);
        if (!$id || $afterId === null) $this->json(400, ['error' => 'Tham số không hợp lệ.']);
        try {
            $conversation = $this->model->conversation($id);
            if (!$conversation) $this->json(404, ['error' => 'Không tìm thấy cuộc trò chuyện.']);
            $messages = ChatService::presentAll($this->model->adminMessages($id, $afterId), 'admin', (string) $conversation['fullname']);
            $unread = $this->model->adminUnreadConversations();
        } catch (\Throwable $e) { $this->log($e, 'poll'); $this->json(503, ['error' => self::UNAVAILABLE, 'unavailable' => true]); }
        $this->json(200, ['messages' => $messages, 'unread_conversations' => $unread]);
    }

    public function save(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); header('Allow: POST'); exit('Chỉ chấp nhận POST.'); }
        $wantsJson = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
        $id = $this->id($_POST['conversation_id'] ?? null);
        $back = $id ? 'messages.php?id=' . $id : 'messages.php';
        try {
            $token = $_POST['csrf_token'] ?? null;
            if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) throw new \DomainException('Phiên gửi biểu mẫu không hợp lệ. Vui lòng tải lại trang.', 403);
            if (!$id) throw new \DomainException('Cuộc trò chuyện không hợp lệ.', 400);
            $operation = $_POST['operation'] ?? null;
            if ($operation === 'send') {
                $conversation = $this->model->conversation($id);
                if (!$conversation) throw new \DomainException('Cuộc trò chuyện không tồn tại.', 404);
                $message = $this->model->sendAdmin($this->adminId, $id, ChatService::body($_POST['body'] ?? null));
                if ($wantsJson) $this->json(201, ['message' => ChatService::present($message, 'admin'), 'unread_conversations' => $this->model->adminUnreadConversations()]);
                $_SESSION['chat_admin_flash'] = 'Đã gửi trả lời.';
            } elseif ($operation === 'read') {
                $upTo = ChatService::messageId($_POST['up_to'] ?? null);
                if ($upTo === null) throw new \DomainException('Mã tin nhắn không hợp lệ.', 400);
                if (!$this->model->markAdminRead($id, $upTo)) throw new \DomainException('Cuộc trò chuyện không tồn tại.', 404);
                if ($wantsJson) $this->json(200, ['unread_conversations' => $this->model->adminUnreadConversations()]);
            } else throw new \DomainException('Thao tác không hợp lệ.', 400);
        } catch (\DomainException $e) {
            $code = in_array($e->getCode(), [400, 403, 404, 422, 429], true) ? $e->getCode() : 400;
            if ($wantsJson) $this->json($code, ['error' => $e->getMessage()]);
            $_SESSION['chat_admin_flash'] = $e->getMessage();
        } catch (\Throwable $e) {
            $this->log($e, 'save');
            if ($wantsJson) $this->json(503, ['error' => self::UNAVAILABLE, 'unavailable' => true]);
            $_SESSION['chat_admin_flash'] = self::UNAVAILABLE;
        }
        product_redirect($back);
    }
}
