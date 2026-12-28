// Admin conversation view: polling, mark-read and reply. Messages use textContent only.
(function () {
    'use strict';
    var thread = document.getElementById('admin-chat-thread');
    if (!thread || !window.fetch) return;

    var DELAY = 4000, MAX_DELAY = 60000;
    var conversationId = thread.getAttribute('data-conversation');
    var pollUrl = thread.getAttribute('data-poll-url');
    var saveUrl = thread.getAttribute('data-save-url');
    var lastId = parseInt(thread.getAttribute('data-last-id'), 10) || 0;
    var list = document.getElementById('admin-chat-messages');
    var statusLine = document.getElementById('admin-chat-status');
    var form = document.getElementById('admin-chat-form');
    var textarea = document.getElementById('admin-chat-body');
    var sendButton = document.getElementById('admin-chat-send');
    var sidebarBadge = document.getElementById('admin-chat-badge');
    var token = form.querySelector('input[name="csrf_token"]').value;
    var readSent = 0, failures = 0, timer = null, stopped = false, busy = false;
    var seen = {};
    Array.prototype.forEach.call(list.children, function (item) { seen[item.getAttribute('data-id')] = true; });

    function setStatus(text) { statusLine.textContent = text || ''; }
    function setSidebar(count) {
        if (!sidebarBadge || typeof count !== 'number') return;
        sidebarBadge.textContent = String(count);
        sidebarBadge.hidden = count === 0;
    }
    function scrollToEnd() { list.scrollTop = list.scrollHeight; }

    function render(message) {
        if (!message || seen[message.id]) return;
        seen[message.id] = true;
        var item = document.createElement('li');
        item.className = 'admin-chat-message' + (message.mine ? ' mine' : '');
        item.setAttribute('data-id', String(message.id));
        var bubble = document.createElement('span');
        bubble.className = 'admin-chat-bubble';
        bubble.textContent = message.body;
        var meta = document.createElement('small');
        meta.className = 'admin-chat-meta';
        meta.textContent = message.name + ' · ' + message.time;
        item.appendChild(bubble);
        item.appendChild(meta);
        list.appendChild(item);
        if (message.id > lastId) lastId = message.id;
    }

    function request(url, options) {
        options = options || {};
        options.credentials = 'same-origin';
        options.headers = { 'Accept': 'application/json' };
        return fetch(url, options).then(function (response) {
            var type = response.headers.get('Content-Type') || '';
            if (type.indexOf('application/json') === -1) return { status: response.status === 200 ? 401 : response.status, data: {} };
            return response.json().then(function (data) { return { status: response.status, data: data || {} }; },
                function () { return { status: response.status, data: {} }; });
        });
    }

    function stop(text) {
        stopped = true; clearTimeout(timer); setStatus(text);
        textarea.disabled = true; sendButton.disabled = true;
    }

    function denied(result) {
        if (result.status === 401 || (result.status === 403 && !result.data.error)) { stop('Phiên đăng nhập quản trị đã hết. Vui lòng tải lại trang.'); return true; }
        if (result.status === 403) { stop(result.data.error); return true; }
        if (result.status === 404) { stop(result.data.error || 'Cuộc trò chuyện không còn tồn tại.'); return true; }
        return false;
    }

    function schedule() {
        clearTimeout(timer);
        if (stopped || document.hidden) return;
        timer = setTimeout(poll, failures ? Math.min(MAX_DELAY, DELAY * Math.pow(2, failures)) : DELAY);
    }

    function post(fields) {
        var body = new URLSearchParams();
        body.append('csrf_token', token);
        body.append('conversation_id', conversationId);
        Object.keys(fields).forEach(function (key) { body.append(key, fields[key]); });
        return request(saveUrl, { method: 'POST', body: body });
    }

    function markRead() {
        if (stopped || lastId <= readSent) return;
        var upTo = lastId;
        post({ operation: 'read', up_to: String(upTo) }).then(function (result) {
            if (denied(result)) return;
            if (result.status === 200) {
                readSent = upTo;
                setSidebar(result.data.unread_conversations);
                var active = document.querySelector('#admin-chat-list .active .admin-chat-unread');
                if (active) active.remove();
            }
        }, function () {});
    }

    function poll() {
        if (stopped || busy) { schedule(); return; }
        busy = true;
        request(pollUrl + '?id=' + encodeURIComponent(conversationId) + '&after_id=' + encodeURIComponent(lastId)).then(function (result) {
            busy = false;
            if (denied(result)) return;
            if (result.status !== 200) {
                failures++;
                setStatus(result.data.error || 'Không thể tải tin nhắn. Đang thử lại…');
                schedule();
                return;
            }
            failures = 0;
            setStatus('');
            var atEnd = list.scrollTop + list.clientHeight >= list.scrollHeight - 40;
            var before = lastId;
            (result.data.messages || []).forEach(render);
            if (lastId !== before && atEnd) scrollToEnd();
            setSidebar(result.data.unread_conversations);
            markRead();
            schedule();
        }, function () {
            busy = false; failures++;
            setStatus('Mất kết nối. Đang thử lại…');
            schedule();
        });
    }

    textarea.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) { event.preventDefault(); form.requestSubmit ? form.requestSubmit() : form.dispatchEvent(new Event('submit', { cancelable: true })); }
    });

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        if (stopped || sendButton.disabled) return;
        var text = textarea.value.trim();
        if (!text) { setStatus('Vui lòng nhập nội dung trả lời.'); return; }
        if (Array.from(text).length > 1000) { setStatus('Tin nhắn tối đa 1000 ký tự.'); return; }
        sendButton.disabled = true;
        post({ operation: 'send', body: textarea.value }).then(function (result) {
            sendButton.disabled = false;
            if (denied(result)) return;
            if (result.status === 201 && result.data.message) {
                textarea.value = '';
                setStatus('');
                render(result.data.message);
                readSent = Math.max(readSent, result.data.message.id);
                setSidebar(result.data.unread_conversations);
                scrollToEnd();
                textarea.focus();
            } else {
                setStatus(result.data.error || 'Không thể gửi trả lời. Vui lòng thử lại.');
            }
        }, function () {
            sendButton.disabled = false;
            setStatus('Mất kết nối. Trả lời chưa được gửi.');
        });
    });

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) clearTimeout(timer);
        else if (!stopped) poll();
    });

    scrollToEnd();
    markRead();
    schedule();
})();
