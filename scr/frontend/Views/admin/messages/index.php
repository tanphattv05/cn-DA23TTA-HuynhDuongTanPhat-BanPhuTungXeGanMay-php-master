<?php
if (!defined('MOTOPARTS_MVC_ENTRY')) { http_response_code(403); exit; }
$chatTime = static function ($value): string {
    $time = strtotime((string) $value);
    return $time ? date('H:i d/m/Y', $time) : '';
};
$chatQuery = static fn(array $extra = []): string => http_build_query(array_filter(['q' => $q, 'page' => $listing['page'] > 1 ? $listing['page'] : null] + $extra, static fn($v) => $v !== null && $v !== ''));
$chatCss = dirname(__DIR__, 4) . '/assets/css/admin-chat.css';
$chatJs = dirname(__DIR__, 4) . '/assets/js/admin-chat.js';
?>
<link rel="stylesheet" href="<?= product_escape($baseUrl) ?>/assets/css/admin-chat.css?v=<?= product_escape(is_file($chatCss) ? hash_file('sha256', $chatCss) : 'missing') ?>">
<div class="py-3 admin-chat">
    <?php if ($flash): ?><div class="alert alert-info" role="status"><?= product_escape($flash) ?></div><?php endif; ?>
    <?php if ($unavailable): ?>
    <div class="alert alert-warning" role="alert" id="admin-chat-unavailable"><?= product_escape($unavailable) ?></div>
    <?php else: ?>
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header">
                    <form method="get" class="d-flex gap-2" role="search">
                        <label for="chat-q" class="visually-hidden">Tìm theo tên hoặc email khách</label>
                        <input class="form-control" id="chat-q" name="q" maxlength="100" placeholder="Tên hoặc email khách" value="<?= product_escape($q) ?>">
                        <button class="btn btn-dark" type="submit">Tìm</button>
                    </form>
                    <p class="small text-body-secondary mb-0 mt-2"><?= (int) $listing['total'] ?> cuộc trò chuyện — Trang <?= (int) $listing['page'] ?>/<?= (int) $listing['pages'] ?></p>
                </div>
                <div class="list-group list-group-flush admin-chat-list" id="admin-chat-list">
                    <?php foreach ($listing['rows'] as $row): $active = $conversation && (int) $conversation['id'] === (int) $row['id']; ?>
                    <a class="list-group-item list-group-item-action<?= $active ? ' active' : '' ?>" <?= $active ? 'aria-current="true"' : '' ?>
                       href="messages.php?<?= product_escape($chatQuery(['id' => (int) $row['id']])) ?>" data-conversation="<?= (int) $row['id'] ?>">
                        <div class="d-flex justify-content-between gap-2">
                            <strong class="text-truncate"><?= product_escape($row['fullname']) ?></strong>
                            <?php if ((int) $row['unread'] > 0): ?><span class="badge text-bg-danger admin-chat-unread" aria-label="Tin chưa đọc"><?= (int) $row['unread'] ?></span><?php endif; ?>
                        </div>
                        <div class="small text-truncate"><?= product_escape($row['email']) ?></div>
                        <div class="small text-truncate admin-chat-preview"><?= $row['last_role'] === 'admin' ? 'Cửa hàng: ' : '' ?><?= product_escape(mb_strimwidth((string) $row['last_body'], 0, 80, '…', 'UTF-8')) ?></div>
                        <div class="small admin-chat-time"><?= product_escape($chatTime($row['last_message_at'])) ?></div>
                    </a>
                    <?php endforeach; ?>
                    <?php if (!$listing['rows']): ?><p class="p-3 mb-0" id="admin-chat-empty"><?= $q !== '' ? 'Không tìm thấy cuộc trò chuyện phù hợp.' : 'Chưa có khách hàng nào nhắn tin.' ?></p><?php endif; ?>
                </div>
                <?php if ($listing['pages'] > 1): ?>
                <div class="card-footer"><?php $path = 'messages.php'; $query = array_filter(['q' => $q]); $page = (int) $listing['page']; $pages = (int) $listing['pages']; require dirname(__DIR__, 3) . '/includes/admin/pagination.php'; ?></div>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-lg-8">
            <?php if ($error): ?>
            <div class="alert alert-danger" role="alert"><?= product_escape($error) ?></div>
            <?php elseif (!$conversation): ?>
            <div class="card h-100"><div class="card-body d-flex align-items-center justify-content-center text-body-secondary" id="admin-chat-placeholder">Chọn một cuộc trò chuyện ở danh sách bên trái để xem và trả lời.</div></div>
            <?php else: $lastId = $messages ? (int) end($messages)['id'] : 0; ?>
            <div class="card admin-chat-thread" id="admin-chat-thread"
                 data-conversation="<?= (int) $conversation['id'] ?>" data-last-id="<?= $lastId ?>"
                 data-poll-url="chat-messages.php" data-save-url="save-message.php">
                <div class="card-header d-flex flex-wrap justify-content-between gap-2">
                    <div>
                        <h2 class="h5 mb-0" id="admin-chat-customer"><?= product_escape($conversation['fullname']) ?></h2>
                        <span class="small"><?= product_escape($conversation['email']) ?><?= $conversation['phone'] ? ' · ' . product_escape($conversation['phone']) : '' ?></span>
                    </div>
                    <a class="btn btn-sm btn-outline-primary align-self-center" href="customer-detail.php?id=<?= (int) $conversation['user_id'] ?>">Hồ sơ khách hàng</a>
                </div>
                <p class="small mb-0 px-3 pt-2 admin-chat-status" id="admin-chat-status" role="status" aria-live="polite"></p>
                <ol class="admin-chat-messages" id="admin-chat-messages" aria-label="Nội dung trò chuyện">
                    <?php foreach ($messages as $message): ?>
                    <li class="admin-chat-message<?= $message['mine'] ? ' mine' : '' ?>" data-id="<?= (int) $message['id'] ?>">
                        <span class="admin-chat-bubble"><?= product_escape($message['body']) ?></span>
                        <small class="admin-chat-meta"><?= product_escape($message['name'] . ' · ' . $message['time']) ?></small>
                    </li>
                    <?php endforeach; ?>
                </ol>
                <div class="card-footer">
                    <form method="post" action="save-message.php" id="admin-chat-form" class="d-flex gap-2 align-items-end">
                        <input type="hidden" name="csrf_token" value="<?= product_escape($csrfToken) ?>">
                        <input type="hidden" name="conversation_id" value="<?= (int) $conversation['id'] ?>">
                        <input type="hidden" name="operation" value="send">
                        <label for="admin-chat-body" class="visually-hidden">Nội dung trả lời</label>
                        <textarea class="form-control" id="admin-chat-body" name="body" rows="2" maxlength="<?= (int) $maxLength ?>" required placeholder="Nhập trả lời… (Enter để gửi, Shift+Enter xuống dòng)"></textarea>
                        <button class="btn btn-primary" type="submit" id="admin-chat-send">Gửi</button>
                    </form>
                    <form method="post" action="save-message.php" class="mt-2" id="admin-chat-read-form">
                        <input type="hidden" name="csrf_token" value="<?= product_escape($csrfToken) ?>">
                        <input type="hidden" name="conversation_id" value="<?= (int) $conversation['id'] ?>">
                        <input type="hidden" name="operation" value="read">
                        <input type="hidden" name="up_to" value="<?= $lastId ?>">
                        <noscript><button class="btn btn-sm btn-outline-secondary" type="submit">Đánh dấu đã đọc</button></noscript>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>
<script src="<?= product_escape($baseUrl) ?>/assets/js/admin-chat.js?v=<?= product_escape(is_file($chatJs) ? hash_file('sha256', $chatJs) : 'missing') ?>" defer></script>
