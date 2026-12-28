// Storefront chat widget. Messages are rendered with textContent only; no HTML parsing APIs.
(function () {
    'use strict';
    var root = document.getElementById('chat-widget');
    if (!root || root.getAttribute('data-chat-state') !== 'customer' || !window.fetch) return;

    var OPEN_DELAY = 4000, CLOSED_DELAY = 15000, MAX_DELAY = 60000;
    var messagesUrl = root.getAttribute('data-messages-url');
    var actionUrl = root.getAttribute('data-action-url');
    var launcher = document.getElementById('chat-launcher');
    var panel = document.getElementById('chat-panel');
    var closeButton = document.getElementById('chat-close');
    var list = document.getElementById('chat-messages');
    var statusLine = document.getElementById('chat-status');
    var badge = document.getElementById('chat-badge');
    var form = document.getElementById('chat-form');
    var textarea = document.getElementById('chat-body');
    var sendButton = document.getElementById('chat-send');
    var token = form.querySelector('input[name="csrf_token"]').value;

    var lastId = 0, readSent = 0, unread = 0, timer = null, failures = 0, stopped = false, busy = false, loaded = false;
    var seen = {};

    function isOpen() { return !panel.hidden; }
    function setStatus(text) { statusLine.textContent = text || ''; }
    function setBadge(count) {
        unread = Math.max(0, count | 0);
        badge.textContent = unread > 99 ? '99+' : String(unread);
        badge.hidden = unread === 0;
    }

    function render(message) {
        if (!message || seen[message.id]) return;
        seen[message.id] = true;
        var item = document.createElement('li');
        item.className = 'chat-message' + (message.mine ? ' mine' : '');
        var bubble = document.createElement('span');
        bubble.className = 'chat-bubble';
        bubble.textContent = message.body;
        var meta = document.createElement('small');
        meta.className = 'chat-meta';
        meta.textContent = message.name + ' · ' + message.time;
        item.appendChild(bubble);
        item.appendChild(meta);
        list.appendChild(item);
        if (message.id > lastId) lastId = message.id;
    }

    function scrollToEnd() { list.scrollTop = list.scrollHeight; }

    function emptyHint() {
        if (!list.children.length) setStatus('Hãy gửi câu hỏi, cửa hàng sẽ trả lời sớm nhất có thể.');
    }

    // Non-JSON (e.g. login page after session expiry) is treated as an auth failure.
    function request(url, options) {
        options = options || {};
        options.credentials = 'same-origin';
        options.headers = { 'Accept': 'application/json' };
        return fetch(url, options).then(function (response) {
            var type = response.headers.get('Content-Type') || '';
            if (type.indexOf('application/json') === -1) return { status: 401, data: {} };
            return response.json().then(function (data) { return { status: response.status, data: data || {} }; },
                function () { return { status: response.status, data: {} }; });
        });
    }

    function stop(text) {
        stopped = true;
        clearTimeout(timer);
        setStatus(text);
        textarea.disabled = true;
        sendButton.disabled = true;
    }

    function handleError(result) {
        if (result.status === 401) { stop('Phiên đăng nhập đã hết. Vui lòng đăng nhập lại để nhắn tin.'); return true; }
        if (result.status === 403 && !result.data.error) { stop('Bạn không có quyền sử dụng chức năng nhắn tin.'); return true; }
        if (result.status === 403) { stop(result.data.error); return true; }
        return false;
    }

    function schedule(delay) {
        clearTimeout(timer);
        if (stopped || document.hidden) return;
        timer = setTimeout(poll, delay);
    }

    function nextDelay() {
        var base = isOpen() ? OPEN_DELAY : CLOSED_DELAY;
        return failures ? Math.min(MAX_DELAY, base * Math.pow(2, failures)) : base;
    }

    function poll() {
        if (stopped || busy) { schedule(nextDelay()); return; }
        busy = true;
        request(messagesUrl + '?after_id=' + encodeURIComponent(lastId)).then(function (result) {
            busy = false;
            if (handleError(result)) return;
            if (result.status !== 200) {
                failures++;
                setStatus(result.data.error || 'Không thể tải tin nhắn. Đang thử lại…');
                schedule(nextDelay());
                return;
            }
            failures = 0;
            var atEnd = list.scrollTop + list.clientHeight >= list.scrollHeight - 40;
            var before = lastId;
            (result.data.messages || []).forEach(render);
            loaded = true;
            setStatus('');
            emptyHint();
            if (lastId !== before && (atEnd || before === 0)) scrollToEnd();
            setBadge(result.data.unread);
            if (isOpen()) markRead();
            schedule(nextDelay());
        }, function () {
            busy = false;
            failures++;
            setStatus('Mất kết nối. Đang thử lại…');
            schedule(nextDelay());
        });
    }

    function post(fields) {
        var body = new URLSearchParams();
        body.append('csrf_token', token);
        Object.keys(fields).forEach(function (key) { body.append(key, fields[key]); });
        return request(actionUrl, { method: 'POST', body: body });
    }

    function markRead() {
        if (stopped || lastId <= readSent || unread === 0) { if (isOpen()) setBadge(0); return; }
        var upTo = lastId;
        post({ operation: 'read', up_to: String(upTo) }).then(function (result) {
            if (handleError(result)) return;
            if (result.status === 200) { readSent = upTo; setBadge(result.data.unread); }
        }, function () {});
    }

    function open() {
        panel.hidden = false;
        launcher.setAttribute('aria-expanded', 'true');
        if (!loaded) setStatus('Đang tải tin nhắn…');
        scrollToEnd();
        textarea.focus();
        markRead();
        poll();
    }

    function close() {
        panel.hidden = true;
        launcher.setAttribute('aria-expanded', 'false');
        launcher.focus();
        schedule(nextDelay());
    }

    launcher.addEventListener('click', function () { if (isOpen()) close(); else open(); });
    closeButton.addEventListener('click', close);
    panel.addEventListener('keydown', function (event) { if (event.key === 'Escape') close(); });
    textarea.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) { event.preventDefault(); form.requestSubmit ? form.requestSubmit() : form.dispatchEvent(new Event('submit', { cancelable: true })); }
    });

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        if (stopped || sendButton.disabled) return;
        var text = textarea.value.trim();
        if (!text) { setStatus('Vui lòng nhập nội dung tin nhắn.'); return; }
        if (Array.from(text).length > 1000) { setStatus('Tin nhắn tối đa 1000 ký tự.'); return; }
        sendButton.disabled = true;
        post({ operation: 'send', body: textarea.value }).then(function (result) {
            sendButton.disabled = false;
            if (handleError(result)) return;
            if (result.status === 201 && result.data.message) {
                textarea.value = '';
                setStatus('');
                render(result.data.message);
                scrollToEnd();
                textarea.focus();
            } else {
                setStatus(result.data.error || 'Không thể gửi tin nhắn. Vui lòng thử lại.');
            }
        }, function () {
            sendButton.disabled = false;
            setStatus('Mất kết nối. Tin nhắn chưa được gửi.');
        });
    });

    // Pause polling while the tab is hidden; resume immediately when visible again.
    document.addEventListener('visibilitychange', function () {
        if (document.hidden) clearTimeout(timer);
        else if (!stopped) poll();
    });

    poll();
})();
