(() => {
    const root = document.getElementById('event-help');
    if (!root) return;
    const panel = root.querySelector('#event-help-panel');
    const form = root.querySelector('[data-chat-form]');
    const input = form.querySelector('[name="message"]');
    const messages = root.querySelector('[data-chat-messages]');
    const triggers = document.querySelectorAll('[data-event-help-open]');
    const pageContext = root.dataset.contextSlug || null;
    let context = pageContext;
    let busy = false;
    let opener = null;

    const close = () => {
        panel.hidden = true;
        triggers.forEach(button => button.setAttribute('aria-expanded', 'false'));
        opener?.focus();
    };
    triggers.forEach(button => button.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey) return;
        event.preventDefault();
        if (!panel.hidden && button.classList.contains('event-help-launcher')) {
            close();
            return;
        }
        opener = button;
        panel.hidden = false;
        triggers.forEach(trigger => trigger.setAttribute('aria-expanded', 'true'));
        input.focus();
    }));
    root.querySelector('[data-event-help-close]').addEventListener('click', close);
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !panel.hidden) { event.preventDefault(); close(); }
    });
    const scroll = () => { messages.scrollTop = messages.scrollHeight; };
    const bubble = (text, role = 'assistant') => {
        const node = document.createElement('div');
        node.className = 'event-help-bubble ' + role;
        const paragraph = document.createElement('p');
        paragraph.textContent = text;
        node.append(paragraph);
        messages.append(node);
        while (messages.children.length > 40) messages.firstElementChild.remove();
        scroll();
        return node;
    };
    const link = (parent, label, href) => {
        try {
            if (typeof href === 'string' && (href.startsWith('https://wa.me') || href.startsWith('https://api.whatsapp.com'))) {
                const node = document.createElement('a');
                node.href = href;
                node.textContent = '💬 ' + label;
                node.target = '_blank';
                node.rel = 'noopener noreferrer';
                node.className = 'chat-whatsapp-btn';
                parent.append(node);
                return;
            }
            if (typeof href === 'string' && (href.startsWith('https://maps.google.com') || href.startsWith('https://www.google.com/maps'))) {
                const node = document.createElement('a');
                node.href = href;
                node.textContent = '📍 ' + label;
                node.target = '_blank';
                node.rel = 'noopener noreferrer';
                parent.append(node);
                return;
            }
            const url = new URL(href, window.location.origin);
            if (url.origin !== window.location.origin || !['http:', 'https:'].includes(url.protocol)) return;
            const node = document.createElement('a');
            node.href = url.href;
            node.textContent = label;
            parent.append(node);
        } catch (_) { /* Only application-generated links are displayed. */ }
    };
    const render = data => {
        const node = bubble(data.message);
        context = typeof data.context_slug === 'string' ? data.context_slug : null;
        if (data.notice) {
            const notice = document.createElement('small'); notice.textContent = data.notice; node.append(notice);
        }
        (data.events || []).forEach(event => {
            const card = document.createElement('div'); card.className = 'event-help-card';
            const title = document.createElement('h3'); title.textContent = event.title;
            const facts = document.createElement('p');
            facts.textContent = `${event.date_label}\n${event.time}\n${event.location}\n${event.price_label}\nKuota: ${event.available} dari ${event.capacity} tiket tersedia.\n${event.registration_label}`;
            card.append(title, facts);
            link(card, 'Lihat Detail Acara', event.url);
            if (event.reservation_url) link(card, 'Reservasi', event.reservation_url);
            node.append(card);
        });
        (data.choices || []).forEach(choice => {
            const button = document.createElement('button'); button.type = 'button'; button.className = 'event-help-choice';
            button.textContent = `${choice.title} · ${choice.date_label}${choice.status_label ? ' · ' + choice.status_label : ''}${choice.price_label ? ' · ' + choice.price_label : ''}${Number.isInteger(choice.available) ? ' · ' + choice.available + ' tiket tersedia' : ''}`;
            button.addEventListener('click', () => send(data.follow_up || 'Informasi acara', choice.slug));
            node.append(button);
            link(node, 'Lihat Detail: ' + choice.title, choice.url);
        });
        (data.links || []).forEach(item => link(node, item.label, item.url));
        scroll();
    };
    const recentHistory = () => Array.from(messages.children)
        .slice(1)
        .slice(-6)
        .map(node => ({
            role: node.classList.contains('user') ? 'user' : 'assistant',
            text: (node.querySelector('p')?.textContent || '').trim().slice(0, 280),
        }))
        .filter(item => item.text !== '');
    async function send(message, selection = null) {
        if (busy || !message.trim()) return;
        busy = true;
        root.querySelectorAll('button').forEach(button => { if (!button.hasAttribute('data-event-help-close')) button.disabled = true; });
        const history = recentHistory();
        bubble(selection ? 'Pilih jadwal: ' + message : message, 'user');
        const pending = bubble('Sedang menyiapkan jawaban…');
        const controller = new AbortController();
        const timeout = Math.min(30000, Math.max(5000, Number(root.dataset.requestTimeout) || 25000));
        const timer = setTimeout(() => controller.abort(), timeout);
        try {
            const response = await fetch(root.dataset.endpoint, {
                method: 'POST', credentials: 'same-origin', signal: controller.signal,
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value },
                body: JSON.stringify({ message, context_slug: context || pageContext, page_context_slug: pageContext, selected_slug: selection, history })
            });
            const isJson = (response.headers.get('content-type') || '').includes('application/json');
            const data = isJson ? await response.json() : {};
            pending.remove();
            if (!response.ok) {
                const fallbackError = response.status === 419
                    ? 'Sesi halaman kedaluwarsa. Muat ulang halaman lalu coba kembali.'
                    : 'Bantuan belum tersedia. Muat ulang halaman lalu coba kembali.';
                const error = response.status === 429 ? (data.message || fallbackError) : (Object.values(data.errors || {})[0]?.[0] || fallbackError);
                bubble(error);
            } else render(data);
        } catch (_) {
            pending.remove();
            const node = bubble('Bantuan otomatis belum dapat dihubungi. Silakan hubungi Customer Service Grand Senyum atau buka katalog untuk informasi terbaru.');
            link(node, 'Hubungi CS via WhatsApp (0821-3547-7676)', 'https://wa.me/6282135477676?text=Halo%20CS%20Grand%20Senyum%20Hotel,%20saya%20butuh%20bantuan%20informasi%20acara');
            link(node, 'Jelajahi Acara', root.dataset.catalogUrl);
        } finally {
            clearTimeout(timer); busy = false;
            root.querySelectorAll('button').forEach(button => button.disabled = false);
            if (!panel.hidden) input.focus();
            scroll();
        }
    }
    form.addEventListener('submit', event => {
        event.preventDefault();
        if (!form.reportValidity() || busy) return;
        const message = input.value.trim();
        if (!message) { input.focus(); return; }
        input.value = '';
        send(message);
    });
    input.addEventListener('keydown', event => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) { event.preventDefault(); form.requestSubmit(); }
    });
    root.querySelectorAll('[data-chat-question]').forEach(button => button.addEventListener('click', () => send(button.dataset.chatQuestion)));
})();
