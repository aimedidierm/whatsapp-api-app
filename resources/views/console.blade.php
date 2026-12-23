<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>WhatsApp API console</title>
    <style>
        :root {
            --bg: #f4f5f7; --panel: #fff; --text: #1d2329; --muted: #65707c; --border: #dde1e6;
            --accent: #128c4a; --accent-text: #fff; --danger: #c0392b; --warn: #9a6700;
            --in: #ffffff; --out: #dcf5e3; --chip: #eef0f3;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #111417; --panel: #1a1e22; --text: #e6e9ec; --muted: #9aa4ae; --border: #2c3237;
                --accent: #25a560; --accent-text: #08120c; --danger: #ef6b5b; --warn: #e3b341;
                --in: #22272c; --out: #1c3a28; --chip: #262b30;
            }
        }
        * { box-sizing: border-box; }
        body { margin: 0; font: 14px/1.45 system-ui, -apple-system, "Segoe UI", sans-serif; background: var(--bg); color: var(--text); }
        header { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; padding: 14px 24px; background: var(--panel); border-bottom: 1px solid var(--border); }
        header h1 { font-size: 17px; margin: 0 auto 0 0; }
        main { display: grid; grid-template-columns: 380px 1fr; gap: 20px; padding: 20px 24px; max-width: 1400px; margin: 0 auto; }
        @media (max-width: 900px) { main { grid-template-columns: 1fr; } }
        section { background: var(--panel); border: 1px solid var(--border); border-radius: 10px; padding: 16px; margin-bottom: 20px; }
        h2 { font-size: 14px; margin: 0 0 12px; }
        label { display: block; font-size: 12px; color: var(--muted); margin: 10px 0 4px; }
        input, textarea, select { width: 100%; padding: 8px 10px; font: inherit; color: inherit; background: var(--bg); border: 1px solid var(--border); border-radius: 6px; }
        textarea { min-height: 72px; resize: vertical; }
        textarea.code { font-family: ui-monospace, Menlo, monospace; font-size: 12px; }
        button { font: inherit; font-weight: 600; padding: 8px 14px; border-radius: 6px; border: 1px solid var(--accent); background: var(--accent); color: var(--accent-text); cursor: pointer; }
        button.secondary { background: transparent; color: var(--text); border-color: var(--border); font-weight: 500; }
        button:disabled { opacity: .5; cursor: wait; }
        .row { display: flex; gap: 8px; align-items: center; }
        .row > * { flex: 1; }
        .row > button, .row > .shrink { flex: 0 0 auto; }
        .actions { margin-top: 14px; display: flex; gap: 8px; }
        .muted { color: var(--muted); font-size: 12px; }
        .checks { list-style: none; padding: 0; margin: 0; }
        .checks li { display: flex; justify-content: space-between; padding: 4px 0; font-family: ui-monospace, Menlo, monospace; font-size: 12px; }
        .ok { color: var(--accent); } .missing { color: var(--danger); }
        code.url { display: block; word-break: break-all; padding: 8px; margin-top: 6px; background: var(--bg); border-radius: 6px; font-size: 12px; }
        .banner { padding: 8px 12px; border-radius: 6px; background: var(--chip); color: var(--warn); font-size: 12px; font-weight: 600; }
        .tabs { display: flex; gap: 4px; margin-bottom: 4px; }
        .tabs button { flex: 1; }
        .result { margin-top: 10px; font-size: 12px; min-height: 1em; }
        .result.error { color: var(--danger); } .result.success { color: var(--accent); }
        .toolbar { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; margin-bottom: 12px; }
        .toolbar input, .toolbar select { width: auto; }
        .toolbar .grow { flex: 1; min-width: 160px; }
        .messages { display: flex; flex-direction: column; gap: 8px; }
        .msg { max-width: 75%; padding: 8px 12px; border-radius: 10px; border: 1px solid var(--border); cursor: pointer; }
        .msg.inbound { align-self: flex-start; background: var(--in); }
        .msg.outbound { align-self: flex-end; background: var(--out); }
        .msg.selected { outline: 2px solid var(--accent); }
        .msg .meta { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; font-size: 11px; color: var(--muted); margin-bottom: 4px; }
        .msg .body { white-space: pre-wrap; word-break: break-word; }
        .msg .error { color: var(--danger); font-size: 12px; margin-top: 4px; }
        .badge { padding: 1px 7px; border-radius: 99px; background: var(--chip); font-weight: 600; font-size: 11px; }
        .badge.failed { color: var(--danger); } .badge.read, .badge.delivered { color: var(--accent); }
        .msg .simulate { margin-top: 6px; display: flex; gap: 4px; }
        .msg .simulate button { padding: 2px 8px; font-size: 11px; }
        .empty { text-align: center; color: var(--muted); padding: 40px 0; }
        pre.detail { margin: 0; max-height: 360px; overflow: auto; font-size: 12px; background: var(--bg); padding: 10px; border-radius: 6px; }
    </style>
</head>
<body>
<header>
    <h1>WhatsApp API console</h1>
    @if ($isFake)
        <span class="banner">WHATSAPP_FAKE is on: messages are not really sent</span>
    @endif
    <div class="row" style="min-width: 320px">
        <input id="api-key" type="password" placeholder="API key (API_KEY in .env)" autocomplete="off">
        <button id="save-key" class="secondary">Use key</button>
    </div>
</header>

<main>
    <div>
        <section>
            <h2>Send a message</h2>
            <div class="tabs">
                <button type="button" class="secondary" data-type="text">Text</button>
                <button type="button" class="secondary" data-type="template">Template</button>
            </div>
            <form id="send-form">
                <label for="send-to">To (international format)</label>
                <input id="send-to" name="to" placeholder="250788123456" required>
                <div data-for="text">
                    <label for="send-body">Message</label>
                    <textarea id="send-body" name="body" maxlength="4096"></textarea>
                    <p class="muted">Only delivered if this person messaged you in the last 24 hours.</p>
                </div>
                <div data-for="template" hidden>
                    <div class="row">
                        <div><label for="tpl-name">Template name</label><input id="tpl-name" value="hello_world"></div>
                        <div><label for="tpl-lang">Language</label><input id="tpl-lang" value="en_US"></div>
                    </div>
                    <label for="tpl-components">Components (JSON, optional)</label>
                    <textarea id="tpl-components" class="code" placeholder='[{"type":"body","parameters":[{"type":"text","text":"Didier"}]}]'></textarea>
                </div>
                <div class="actions"><button type="submit">Send</button></div>
                <div class="result" id="send-result"></div>
            </form>
        </section>

        @if ($canSimulate)
            <section>
                <h2>Simulate an incoming message</h2>
                <p class="muted">Runs a fake webhook through the same code Meta's calls use. Not available in production.</p>
                <form id="incoming-form">
                    <div class="row">
                        <div><label for="in-from">From</label><input id="in-from" placeholder="250788123456" required></div>
                        <div><label for="in-name">Contact name</label><input id="in-name" placeholder="Optional"></div>
                    </div>
                    <label for="in-body">Message</label>
                    <textarea id="in-body" required></textarea>
                    <div class="actions"><button type="submit">Receive</button></div>
                    <div class="result" id="incoming-result"></div>
                </form>
            </section>
        @endif

        <section>
            <h2>Setup</h2>
            <ul class="checks">
                @foreach ($checks as $name => $isSet)
                    <li><span>{{ $name }}</span><span class="{{ $isSet ? 'ok' : 'missing' }}">{{ $isSet ? 'set' : 'missing' }}</span></li>
                @endforeach
            </ul>
            <label>Webhook callback URL (for Meta's webhook settings)</label>
            <code class="url">{{ $webhookUrl }}</code>
            <p class="muted">Meta needs a public HTTPS URL. Locally, expose the app with a tunnel such as ngrok and set APP_URL to it. Subscribe the webhook to the <b>messages</b> field.</p>
        </section>
    </div>

    <div>
        <section>
            <div class="toolbar">
                <h2 style="margin: 0 8px 0 0">Messages</h2>
                <input id="filter-phone" class="grow" placeholder="Filter by phone number">
                <select id="filter-direction">
                    <option value="">All</option>
                    <option value="inbound">Incoming</option>
                    <option value="outbound">Outgoing</option>
                </select>
                <label class="muted row shrink" style="margin: 0"><input id="auto-refresh" type="checkbox" checked style="width: auto"> Auto-refresh</label>
                <button id="refresh" class="secondary">Refresh</button>
            </div>
            <div class="result" id="list-result"></div>
            <div class="messages" id="messages"><div class="empty">Enter the API key to load messages.</div></div>
        </section>

        <section>
            <h2>Selected message (API response)</h2>
            <pre class="detail" id="detail">Click a message to see its full data.</pre>
        </section>
    </div>
</main>

<script>
    const canSimulate = @json($canSimulate);
    const keyInput = document.getElementById('api-key');
    const messagesEl = document.getElementById('messages');
    let selectedId = null;
    let messageType = 'text';
    let lastMessages = [];

    keyInput.value = sessionStorage.getItem('apiKey') ?? '';

    function apiKey() {
        return sessionStorage.getItem('apiKey') ?? '';
    }

    async function api(method, path, body) {
        const response = await fetch('/api/v1' + path, {
            method,
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-API-Key': apiKey() },
            body: body ? JSON.stringify(body) : undefined,
        });
        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
            const errors = data.errors ? Object.values(data.errors).flat().join(' ') : '';
            throw new Error(errors || data.message || `Request failed (${response.status})`);
        }

        return data;
    }

    function showResult(id, text, kind) {
        const el = document.getElementById(id);
        el.textContent = text;
        el.className = 'result ' + (kind ?? '');
    }

    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined && text !== null) node.textContent = text;
        return node;
    }

    function formatTime(value) {
        return value ? new Date(value).toLocaleString() : '';
    }

    function renderMessages(messages) {
        lastMessages = messages;
        messagesEl.replaceChildren();

        if (messages.length === 0) {
            messagesEl.append(el('div', 'empty', 'No messages yet.'));
            return;
        }

        for (const message of [...messages].reverse()) {
            const item = el('div', `msg ${message.direction}` + (message.id === selectedId ? ' selected' : ''));
            const meta = el('div', 'meta');
            const who = message.direction === 'inbound'
                ? `From ${message.contact_name ? message.contact_name + ' · ' : ''}+${message.from}`
                : `To +${message.to}`;
            meta.append(el('span', null, who), el('span', `badge ${message.status}`, message.status), el('span', null, message.type), el('span', null, formatTime(message.sent_at ?? message.created_at)));
            item.append(meta);

            const text = message.type === 'template'
                ? `Template: ${message.template?.name} (${message.template?.language ?? 'en_US'})`
                : message.body;
            item.append(el('div', 'body', text));

            if (message.error) {
                item.append(el('div', 'error', message.error));
            }

            if (canSimulate && message.direction === 'outbound' && message.whatsapp_message_id && message.status !== 'read' && message.status !== 'failed') {
                const simulate = el('div', 'simulate');
                simulate.append(el('span', 'muted', 'Simulate:'));
                for (const status of ['delivered', 'read', 'failed']) {
                    const button = el('button', 'secondary', status);
                    button.addEventListener('click', (event) => {
                        event.stopPropagation();
                        simulateStatus(message.id, status, button);
                    });
                    simulate.append(button);
                }
                item.append(simulate);
            }

            item.addEventListener('click', () => {
                selectedId = message.id;
                document.getElementById('detail').textContent = JSON.stringify(message, null, 2);
                renderMessages(lastMessages);
            });

            messagesEl.append(item);
        }

        const selected = messages.find((message) => message.id === selectedId);
        if (selected) {
            document.getElementById('detail').textContent = JSON.stringify(selected, null, 2);
        }
    }

    async function loadMessages() {
        if (!apiKey()) {
            return;
        }

        const params = new URLSearchParams({ per_page: '50' });
        const phone = document.getElementById('filter-phone').value.replace(/[\s\-().+]/g, '');
        const direction = document.getElementById('filter-direction').value;
        if (phone) params.set('phone', phone);
        if (direction) params.set('direction', direction);

        try {
            const result = await api('GET', '/messages?' + params);
            renderMessages(result.data);
            showResult('list-result', '');
        } catch (error) {
            showResult('list-result', error.message, 'error');
        }
    }

    async function simulateStatus(id, status, button) {
        button.disabled = true;
        try {
            await api('POST', `/simulate/messages/${id}/status`, { status });
            await loadMessages();
        } catch (error) {
            showResult('list-result', error.message, 'error');
            button.disabled = false;
        }
    }

    async function submitWith(form, resultId, request) {
        const button = form.querySelector('button[type=submit]');
        button.disabled = true;
        showResult(resultId, 'Working…');
        try {
            const message = await request();
            showResult(resultId, message, 'success');
            await loadMessages();
            setTimeout(loadMessages, 1500);
        } catch (error) {
            showResult(resultId, error.message, 'error');
        } finally {
            button.disabled = false;
        }
    }

    function setMessageType(type) {
        messageType = type;
        document.querySelectorAll('.tabs button').forEach((button) => {
            button.className = button.dataset.type === type ? '' : 'secondary';
        });
        document.querySelectorAll('[data-for]').forEach((section) => {
            section.hidden = section.dataset.for !== type;
        });
    }

    document.querySelectorAll('.tabs button').forEach((button) => {
        button.addEventListener('click', () => setMessageType(button.dataset.type));
    });
    setMessageType('text');

    document.getElementById('save-key').addEventListener('click', () => {
        sessionStorage.setItem('apiKey', keyInput.value.trim());
        loadMessages();
    });
    keyInput.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') document.getElementById('save-key').click();
    });

    document.getElementById('send-form').addEventListener('submit', (event) => {
        event.preventDefault();
        submitWith(event.target, 'send-result', async () => {
            const payload = { to: document.getElementById('send-to').value, type: messageType };

            if (messageType === 'text') {
                payload.body = document.getElementById('send-body').value;
            } else {
                payload.template = {
                    name: document.getElementById('tpl-name').value,
                    language: document.getElementById('tpl-lang').value || 'en_US',
                };
                const components = document.getElementById('tpl-components').value.trim();
                if (components) {
                    try {
                        payload.template.components = JSON.parse(components);
                    } catch {
                        throw new Error('Components must be valid JSON.');
                    }
                }
            }

            const result = await api('POST', '/messages', payload);
            selectedId = result.data.id;
            return `Queued (id ${result.data.id}). The queue worker sends it.`;
        });
    });

    document.getElementById('incoming-form')?.addEventListener('submit', (event) => {
        event.preventDefault();
        submitWith(event.target, 'incoming-result', async () => {
            const result = await api('POST', '/simulate/incoming', {
                from: document.getElementById('in-from').value.replace(/[\s\-().+]/g, ''),
                contact_name: document.getElementById('in-name').value || null,
                body: document.getElementById('in-body').value,
            });
            selectedId = result.data.id;
            document.getElementById('in-body').value = '';
            return 'Received.';
        });
    });

    document.getElementById('refresh').addEventListener('click', loadMessages);
    document.getElementById('filter-direction').addEventListener('change', loadMessages);
    document.getElementById('filter-phone').addEventListener('change', loadMessages);

    setInterval(() => {
        if (document.getElementById('auto-refresh').checked && !document.hidden) {
            loadMessages();
        }
    }, 5000);

    loadMessages();
</script>
</body>
</html>
