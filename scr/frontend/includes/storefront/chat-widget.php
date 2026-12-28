<?php
if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }
// Display only: the session role decides which widget to show; every chat endpoint
// re-checks authentication and role on the server.
// Same rule as the navbar: an exact session role, otherwise no widget for a signed-in user.
$chatRole = is_array($_SESSION['user'] ?? null) ? (string) ($_SESSION['user']['role'] ?? '') : 'guest';
$chatEscape = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<?php if ($chatRole === 'guest'): ?>
<div id="chat-widget" class="chat-widget" data-chat-state="guest">
    <a id="chat-launcher" class="chat-launcher chat-launcher-guest" href="<?= $chatEscape($baseUrl) ?>/pages/login.php">
        <i class="bi bi-chat-dots" aria-hidden="true"></i><span class="chat-launcher-text">Đăng nhập để nhắn tin với cửa hàng</span>
    </a>
</div>
<?php elseif ($chatRole === 'customer'):
    $chatToken = isset($authCsrfToken) ? $authCsrfToken : \MotoParts\App\Core\AuthCsrf::token();
    $chatJsFile = dirname(__DIR__, 3) . '/assets/js/chat-widget.js';
    $chatJsVersion = is_file($chatJsFile) ? hash_file('sha256', $chatJsFile) : 'missing';
?>
<div id="chat-widget" class="chat-widget" data-chat-state="customer"
     data-messages-url="<?= $chatEscape($baseUrl) ?>/pages/chat.php"
     data-action-url="<?= $chatEscape($baseUrl) ?>/actions/chat.php">
    <button type="button" id="chat-launcher" class="chat-launcher" aria-expanded="false" aria-controls="chat-panel">
        <i class="bi bi-chat-dots" aria-hidden="true"></i><span class="chat-launcher-text">Nhắn tin với cửa hàng</span>
        <span id="chat-badge" class="chat-badge" hidden aria-label="Tin nhắn chưa đọc">0</span>
    </button>
    <section id="chat-panel" class="chat-panel" aria-labelledby="chat-title" hidden>
        <header class="chat-panel-header">
            <h2 id="chat-title" class="chat-title"><i class="bi bi-shop" aria-hidden="true"></i> Nhắn tin với cửa hàng</h2>
            <button type="button" id="chat-close" class="btn-close btn-close-white" aria-label="Đóng khung nhắn tin"></button>
        </header>
        <p id="chat-status" class="chat-status" role="status" aria-live="polite">Đang tải tin nhắn…</p>
        <ol id="chat-messages" class="chat-messages" aria-label="Nội dung trò chuyện"></ol>
        <form id="chat-form" class="chat-form" method="post" action="<?= $chatEscape($baseUrl) ?>/actions/chat.php">
            <input type="hidden" name="csrf_token" value="<?= $chatEscape($chatToken) ?>">
            <input type="hidden" name="operation" value="send">
            <label for="chat-body" class="visually-hidden">Nội dung tin nhắn</label>
            <textarea id="chat-body" name="body" rows="2" maxlength="1000" required placeholder="Nhập tin nhắn… (Enter để gửi, Shift+Enter xuống dòng)"></textarea>
            <button type="submit" id="chat-send" class="btn btn-danger" aria-label="Gửi tin nhắn"><i class="bi bi-send" aria-hidden="true"></i></button>
        </form>
        <noscript><p class="chat-status">Cần bật JavaScript để nhắn tin với cửa hàng.</p></noscript>
    </section>
</div>
<script src="<?= $chatEscape($baseUrl) ?>/assets/js/chat-widget.js?v=<?= $chatEscape($chatJsVersion) ?>" defer></script>
<?php endif; ?>
