<?php
namespace MotoParts\App\Models;

if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }

// Customer <-> store chat. Every query is prepared; conversation ownership is always
// derived from the authenticated user ID passed in by the Controller.
final class Chat
{
    public const CUSTOMER_PER_MINUTE = 10;
    public const ADMIN_PER_MINUTE = 30;
    public const INITIAL_LIMIT = 50;
    public const POLL_LIMIT = 100;
    public const PER_PAGE = 20;

    public function __construct(private \mysqli $db) {}

    private function query(string $sql, string $types = '', array $values = []): \mysqli_stmt
    {
        $stmt = $this->db->prepare($sql);
        if ($types !== '') $stmt->bind_param($types, ...$values);
        $stmt->execute();
        return $stmt;
    }

    private function rows(string $sql, string $types = '', array $values = []): array
    {
        $result = $this->query($sql, $types, $values)->get_result();
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    private function value(string $sql, string $types = '', array $values = []): int
    {
        $row = $this->query($sql, $types, $values)->get_result()->fetch_row();
        return $row ? (int) $row[0] : 0;
    }

    // Admin sidebar badge; a missing migration must never break Admin pages.
    public static function safeAdminUnread(\mysqli $db): ?int
    {
        try { return (new self($db))->adminUnreadConversations(); }
        catch (\Throwable $e) { return null; }
    }

    private function messages(int $conversationId, int $afterId): array
    {
        if ($afterId === 0) {
            return $this->rows('SELECT id, sender_role, body, created_at FROM (
                SELECT id, sender_role, body, created_at FROM chat_messages WHERE conversation_id=? ORDER BY id DESC LIMIT ' . self::INITIAL_LIMIT . '
            ) latest ORDER BY id', 'i', [$conversationId]);
        }
        return $this->rows('SELECT id, sender_role, body, created_at FROM chat_messages
            WHERE conversation_id=? AND id>? ORDER BY id LIMIT ' . self::POLL_LIMIT, 'ii', [$conversationId, $afterId]);
    }

    private function conversationOf(int $userId): ?int
    {
        $row = $this->query('SELECT id FROM chat_conversations WHERE user_id=?', 'i', [$userId])->get_result()->fetch_row();
        return $row ? (int) $row[0] : null;
    }

    public function customerMessages(int $userId, int $afterId): array
    {
        $id = $this->conversationOf($userId);
        return ['messages' => $id ? $this->messages($id, $afterId) : [], 'unread' => $this->customerUnread($userId)];
    }

    public function customerUnread(int $userId): int
    {
        return $this->value("SELECT COUNT(*) FROM chat_conversations c
            JOIN chat_messages m ON m.conversation_id=c.id AND m.sender_role='admin' AND m.id>c.customer_last_read_id
            WHERE c.user_id=?", 'i', [$userId]);
    }

    public function sendCustomer(int $userId, string $body): array
    {
        $this->db->begin_transaction();
        try {
            if (!$this->query("SELECT id FROM users WHERE id=? AND role='customer' FOR UPDATE", 'i', [$userId])->get_result()->fetch_row()) {
                throw new \DomainException('Tài khoản không hợp lệ.', 403);
            }
            // One conversation per customer (UNIQUE user_id); the row lock serializes sends.
            $this->query('INSERT INTO chat_conversations(user_id) VALUES(?) ON DUPLICATE KEY UPDATE id=id', 'i', [$userId]);
            $conversationId = (int) $this->query('SELECT id FROM chat_conversations WHERE user_id=? FOR UPDATE', 'i', [$userId])->get_result()->fetch_row()[0];
            $recent = $this->value("SELECT COUNT(*) FROM chat_messages WHERE conversation_id=? AND sender_role='customer'
                AND created_at > NOW() - INTERVAL 60 SECOND", 'i', [$conversationId]);
            if ($recent >= self::CUSTOMER_PER_MINUTE) throw new \DomainException('Bạn gửi quá nhanh. Vui lòng đợi một chút rồi gửi lại.', 429);
            $message = $this->insert($conversationId, 'customer', $userId, $body);
            $this->db->commit();
            return $message;
        } catch (\Throwable $e) { $this->db->rollback(); throw $e; }
    }

    public function sendAdmin(int $adminId, int $conversationId, string $body): array
    {
        $this->db->begin_transaction();
        try {
            // Locking the Admin row serializes this account's sends across conversations.
            if (!$this->query("SELECT id FROM users WHERE id=? AND role='admin' FOR UPDATE", 'i', [$adminId])->get_result()->fetch_row()) {
                throw new \DomainException('Tài khoản không hợp lệ.', 403);
            }
            if (!$this->query('SELECT id FROM chat_conversations WHERE id=? FOR UPDATE', 'i', [$conversationId])->get_result()->fetch_row()) {
                throw new \DomainException('Cuộc trò chuyện không tồn tại.', 404);
            }
            $recent = $this->value("SELECT COUNT(*) FROM chat_messages WHERE sender_id=? AND sender_role='admin'
                AND created_at > NOW() - INTERVAL 60 SECOND", 'i', [$adminId]);
            if ($recent >= self::ADMIN_PER_MINUTE) throw new \DomainException('Bạn gửi quá nhanh. Vui lòng đợi một chút rồi gửi lại.', 429);
            $message = $this->insert($conversationId, 'admin', $adminId, $body);
            // Replying means the store has read everything before this reply.
            $this->query('UPDATE chat_conversations SET admin_last_read_id=GREATEST(admin_last_read_id, ?) WHERE id=?', 'ii', [(int) $message['id'], $conversationId]);
            $this->db->commit();
            return $message;
        } catch (\Throwable $e) { $this->db->rollback(); throw $e; }
    }

    private function insert(int $conversationId, string $role, int $senderId, string $body): array
    {
        $this->query('INSERT INTO chat_messages(conversation_id,sender_role,sender_id,body) VALUES(?,?,?,?)', 'isis', [$conversationId, $role, $senderId, $body]);
        $id = (int) $this->db->insert_id;
        $this->query('UPDATE chat_conversations SET last_message_at=NOW() WHERE id=?', 'i', [$conversationId]);
        return $this->query('SELECT id, sender_role, body, created_at FROM chat_messages WHERE id=?', 'i', [$id])->get_result()->fetch_assoc();
    }

    // Marks read only up to a message the client has actually displayed (never beyond MAX(id)).
    public function markCustomerRead(int $userId, int $upTo): int
    {
        $this->query('UPDATE chat_conversations c SET c.customer_last_read_id = GREATEST(c.customer_last_read_id,
            LEAST(?, (SELECT COALESCE(MAX(m.id),0) FROM chat_messages m WHERE m.conversation_id=c.id))) WHERE c.user_id=?', 'ii', [$upTo, $userId]);
        return $this->customerUnread($userId);
    }

    public function markAdminRead(int $conversationId, int $upTo): bool
    {
        if (!$this->conversation($conversationId)) return false;
        $this->query('UPDATE chat_conversations c SET c.admin_last_read_id = GREATEST(c.admin_last_read_id,
            LEAST(?, (SELECT COALESCE(MAX(m.id),0) FROM chat_messages m WHERE m.conversation_id=c.id))) WHERE c.id=?', 'ii', [$upTo, $conversationId]);
        return true;
    }

    public function adminUnreadConversations(): int
    {
        return $this->value("SELECT COUNT(*) FROM chat_conversations c WHERE EXISTS (
            SELECT 1 FROM chat_messages m WHERE m.conversation_id=c.id AND m.sender_role='customer' AND m.id>c.admin_last_read_id)");
    }

    public function adminList(string $keyword, int $page): array
    {
        $where = '';
        $types = '';
        $values = [];
        if ($keyword !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword) . '%';
            $where = "WHERE u.fullname LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!'";
            $types = 'ss';
            $values = [$like, $like];
        }
        $total = $this->value('SELECT COUNT(*) FROM chat_conversations c JOIN users u ON u.id=c.user_id ' . $where, $types, $values);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, $page), $pages);
        $rows = $this->rows("SELECT c.id, u.fullname, u.email, c.last_message_at,
                (SELECT m.body FROM chat_messages m WHERE m.conversation_id=c.id ORDER BY m.id DESC LIMIT 1) AS last_body,
                (SELECT m.sender_role FROM chat_messages m WHERE m.conversation_id=c.id ORDER BY m.id DESC LIMIT 1) AS last_role,
                (SELECT COUNT(*) FROM chat_messages m WHERE m.conversation_id=c.id AND m.sender_role='customer' AND m.id>c.admin_last_read_id) AS unread
            FROM chat_conversations c JOIN users u ON u.id=c.user_id $where
            ORDER BY c.last_message_at DESC, c.id DESC LIMIT ? OFFSET ?",
            $types . 'ii', array_merge($values, [self::PER_PAGE, ($page - 1) * self::PER_PAGE]));
        return compact('rows', 'total', 'page', 'pages');
    }

    public function conversation(int $id): ?array
    {
        return $this->query('SELECT c.id, c.user_id, u.fullname, u.email, u.phone FROM chat_conversations c
            JOIN users u ON u.id=c.user_id WHERE c.id=?', 'i', [$id])->get_result()->fetch_assoc() ?: null;
    }

    public function adminMessages(int $conversationId, int $afterId): array
    {
        return $this->messages($conversationId, $afterId);
    }
}
