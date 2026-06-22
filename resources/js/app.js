/**
 * ChitChat main client script.
 * Handles: message send/edit/delete/forward/react, typing indicators,
 * draft autosave, read receipts, search, modals, and live Echo updates.
 * No bundler required — vanilla JS, progressively enhances the
 * server-rendered Blade views.
 */
(function () {
    const cfg = window.ChitChat || {};
    const csrfToken = cfg.csrfToken;

    function jsonHeaders(extra = {}) {
        return {
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
            Accept: 'application/json',
            ...extra,
        };
    }

    async function postJSON(url, body, method = 'POST') {
        const isForm = body instanceof FormData;
        const res = await fetch(url, {
            method,
            headers: isForm ? jsonHeaders() : jsonHeaders({ 'Content-Type': 'application/json' }),
            body: isForm ? body : JSON.stringify(body || {}),
        });
        if (!res.ok) {
            const text = await res.text().catch(() => '');
            throw new Error(`Request failed (${res.status}): ${text}`);
        }
        return res.json().catch(() => ({}));
    }

    document.addEventListener('DOMContentLoaded', () => {
        initModals();
        initGlobalSearch();
        initComposer();
        initBubbleActions();
        initEchoListeners();
        scrollMessagesToBottom();
        markVisibleMessagesSeen();
    });

    // ------------------------------------------------------------------
    // Modals
    // ------------------------------------------------------------------
    function initModals() {
        document.querySelectorAll('.js-open-new-group').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.getElementById('js-new-chat-modal')?.classList.remove('hidden');
            });
        });

        document.querySelectorAll('.js-group-info, .js-user-menu').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.getElementById('js-group-info-modal')?.classList.remove('hidden');
            });
        });

        document.querySelectorAll('.js-close-modal').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.target.closest('.modal-overlay')?.classList.add('hidden');
            });
        });

        document.querySelectorAll('.modal-overlay').forEach((overlay) => {
            overlay.addEventListener('click', (e) => {
                if (e.target === overlay) overlay.classList.add('hidden');
            });
        });
    }

    // ------------------------------------------------------------------
    // Global sidebar search (users + chats)
    // ------------------------------------------------------------------
    function initGlobalSearch() {
        const input = document.getElementById('js-global-search');
        const resultsBox = document.getElementById('js-search-results');
        if (!input || !resultsBox) return;

        let debounce;
        input.addEventListener('input', () => {
            clearTimeout(debounce);
            const q = input.value.trim();
            if (!q) {
                resultsBox.classList.add('hidden');
                resultsBox.innerHTML = '';
                return;
            }
            debounce = setTimeout(async () => {
                try {
                    const data = await (await fetch(`/search?q=${encodeURIComponent(q)}`)).json();
                    renderSearchResults(data, resultsBox);
                } catch (e) { console.error(e); }
            }, 250);
        });

        document.addEventListener('click', (e) => {
            if (!resultsBox.contains(e.target) && e.target !== input) {
                resultsBox.classList.add('hidden');
            }
        });
    }

    function renderSearchResults(data, box) {
        box.innerHTML = '';
        const users = data.users || [];
        const chats = data.chats || [];

        if (!users.length && !chats.length) {
            box.innerHTML = '<div class="text-faint text-sm" style="padding:12px;">No results.</div>';
            box.classList.remove('hidden');
            return;
        }

        chats.forEach((c) => {
            const row = document.createElement('a');
            row.href = `/chats/${c.id}`;
            row.className = 'user-row';
            row.innerHTML = `<div class="avatar-fallback">${escapeHtml(c.display_name.charAt(0).toUpperCase())}</div><div><div class="name">${escapeHtml(c.display_name)}</div><div class="username">${c.type === 'group' ? 'Group' : 'Chat'}</div></div>`;
            box.appendChild(row);
        });

        users.forEach((u) => {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `/users/${u.id}/start-chat`;
            form.innerHTML = `
                <input type="hidden" name="_token" value="${csrfToken}">
                <button type="submit" class="user-row" style="width:100%; border:none; background:none; text-align:left;">
                    <div class="avatar-fallback">${escapeHtml(u.display_name.charAt(0).toUpperCase())}</div>
                    <div><div class="name">${escapeHtml(u.display_name)}</div><div class="username">@${escapeHtml(u.username)}</div></div>
                </button>`;
            box.appendChild(form);
        });

        box.classList.remove('hidden');
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    }

    // ------------------------------------------------------------------
    // Composer: send message, typing indicator, draft autosave, attachments
    // ------------------------------------------------------------------
    let replyToId = null;
    let typingTimeout = null;
    let isTyping = false;

    function initComposer() {
        const form = document.getElementById('js-composer-form');
        const textarea = document.getElementById('js-message-input');
        const attachBtn = document.getElementById('js-attach-btn');
        const imageInput = document.getElementById('js-image-input');
        const imagePreview = document.getElementById('js-image-preview');
        const chatId = getActiveChatId();

        if (!form || !chatId) return;

        autoGrow(textarea);
        textarea.addEventListener('input', () => {
            autoGrow(textarea);
            handleTyping(chatId);
            scheduleDraftSave(chatId, textarea.value);
        });

        attachBtn?.addEventListener('click', () => imageInput.click());
        imageInput?.addEventListener('change', () => {
            imagePreview.innerHTML = '';
            Array.from(imageInput.files).forEach((file) => {
                const chip = document.createElement('span');
                chip.className = 'reaction-chip';
                chip.textContent = file.name;
                imagePreview.appendChild(chip);
            });
        });

        document.getElementById('js-cancel-reply')?.addEventListener('click', () => {
            replyToId = null;
            document.getElementById('js-reply-context').classList.add('hidden');
        });

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const content = textarea.value.trim();
            if (!content && imageInput.files.length === 0) return;

            const fd = new FormData();
            if (content) fd.append('message_content', content);
            if (replyToId) fd.append('reply_to_message_id', replyToId);
            Array.from(imageInput.files).forEach((f) => fd.append('images[]', f));

            try {
                const data = await postJSON(`/chats/${chatId}/messages`, fd);
                appendMessageToPane(data.message, true);
                textarea.value = '';
                autoGrow(textarea);
                imageInput.value = '';
                imagePreview.innerHTML = '';
                replyToId = null;
                document.getElementById('js-reply-context')?.classList.add('hidden');
                stopTyping(chatId);
                clearDraftIndicatorInSidebar(chatId);
                scrollMessagesToBottom();
            } catch (err) {
                console.error(err);
                alert('Could not send message. Please try again.');
            }
        });
    }

    function autoGrow(textarea) {
        if (!textarea) return;
        textarea.style.height = 'auto';
        textarea.style.height = Math.min(textarea.scrollHeight, 120) + 'px';
    }

    function handleTyping(chatId) {
        if (!isTyping) {
            isTyping = true;
            postJSON(`/chats/${chatId}/typing/start`, {}).catch(() => {});
        }
        clearTimeout(typingTimeout);
        typingTimeout = setTimeout(() => stopTyping(chatId), 2500);
    }

    function stopTyping(chatId) {
        if (isTyping) {
            isTyping = false;
            postJSON(`/chats/${chatId}/typing/stop`, {}).catch(() => {});
        }
    }

    let draftTimeout = null;
    function scheduleDraftSave(chatId, content) {
        clearTimeout(draftTimeout);
        draftTimeout = setTimeout(() => {
            postJSON(`/chats/${chatId}/draft`, { draft_content: content }, 'PUT').catch(() => {});
        }, 600);
    }

    function clearDraftIndicatorInSidebar(chatId) {
        const card = document.querySelector(`.chat-card[data-chat-id="${chatId}"] .preview`);
        if (card) card.classList.remove('draft');
    }

    function getActiveChatId() {
        const pane = document.getElementById('js-conversation');
        const id = pane?.dataset.activeChatId;
        return id && id !== '' ? id : null;
    }

    // ------------------------------------------------------------------
    // Message bubble actions: react, reply, forward, edit, delete
    // ------------------------------------------------------------------
    function initBubbleActions() {
        document.getElementById('js-messages-pane')?.addEventListener('click', async (e) => {
            const row = e.target.closest('.bubble-row');
            if (!row) return;
            const messageId = row.dataset.messageId;

            if (e.target.closest('.js-react-btn')) {
                const type = prompt('React with: love, like, laugh, wow, sad, angry');
                if (type && ['love', 'like', 'laugh', 'wow', 'sad', 'angry'].includes(type)) {
                    await postJSON(`/messages/${messageId}/reactions`, { reaction_type: type }).catch(console.error);
                }
            }

            if (e.target.closest('.js-reply-btn')) {
                replyToId = messageId;
                const content = row.querySelector('.content')?.textContent || '(image)';
                const senderName = row.querySelector('.sender-name')?.textContent || 'Message';
                document.getElementById('js-reply-sender').textContent = senderName;
                document.getElementById('js-reply-snippet').textContent = content.slice(0, 80);
                document.getElementById('js-reply-context').classList.remove('hidden');
                document.getElementById('js-message-input')?.focus();
            }

            if (e.target.closest('.js-forward-btn')) {
                const targetChatId = prompt('Enter the chat ID to forward this message to:');
                if (targetChatId) {
                    await postJSON(`/messages/${messageId}/forward`, { chat_ids: [parseInt(targetChatId, 10)] }).catch(console.error);
                    alert('Message forwarded.');
                }
            }

            if (e.target.closest('.js-edit-btn')) {
                const contentEl = row.querySelector('.content');
                const current = contentEl?.textContent || '';
                const updated = prompt('Edit message:', current);
                if (updated !== null && updated.trim() !== '') {
                    await postJSON(`/messages/${messageId}`, { message_content: updated.trim() }, 'PUT').catch(console.error);
                    if (contentEl) contentEl.textContent = updated.trim();
                }
            }

            if (e.target.closest('.js-delete-btn')) {
                const scope = confirm('Delete for everyone? Cancel = delete just for you.') ? 'everyone' : 'me';
                await postJSON(`/messages/${messageId}`, { scope }, 'DELETE').catch(console.error);
                row.remove();
            }
        });
    }

    // ------------------------------------------------------------------
    // Rendering helpers
    // ------------------------------------------------------------------
    function appendMessageToPane(message, isOwn) {
        const pane = document.getElementById('js-messages-pane');
        if (!pane || !message) return;

        const row = document.createElement('div');
        row.className = `bubble-row ${isOwn ? 'out' : 'in'}`;
        row.dataset.messageId = message.id;

        let imagesHtml = '';
        if (message.images && message.images.length) {
            imagesHtml = `<div class="images-grid">${message.images.map((i) => `<img src="${i.url}" alt="">`).join('')}</div>`;
        }

        row.innerHTML = `
            <div class="bubble ${isOwn ? 'out' : 'in'}">
                ${!isOwn ? `<div class="sender-name">${escapeHtml(message.sender_name)}</div>` : ''}
                ${imagesHtml}
                ${message.message_content ? `<div class="content">${escapeHtml(message.message_content)}</div>` : ''}
                <div class="meta-line"><span>${new Date(message.created_at).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' })}</span></div>
            </div>`;

        pane.appendChild(row);
    }

    function scrollMessagesToBottom() {
        const pane = document.getElementById('js-messages-pane');
        if (pane) pane.scrollTop = pane.scrollHeight;
    }

    function markVisibleMessagesSeen() {
        const chatId = getActiveChatId();
        if (!chatId) return;
        postJSON(`/chats/${chatId}/messages/seen`, {}).catch(() => {});
    }

    // ------------------------------------------------------------------
    // Echo / Reverb live event listeners
    // ------------------------------------------------------------------
    function initEchoListeners() {
        const chatId = getActiveChatId();
        const userId = cfg.userId;

        document.addEventListener('chitchat:connected', () => bindChannels(chatId, userId));
        // In case the connection already fired before this script loaded.
        if (window.Echo) bindChannels(chatId, userId);
    }

    let bound = false;
    function bindChannels(chatId, userId) {
        if (!window.Echo || bound) return;
        bound = true;

        if (userId) {
            window.Echo.private(`user.${userId}`)
                .listen('draft.updated', (e) => {
                    const card = document.querySelector(`.chat-card[data-chat-id="${e.chat_id}"] .preview`);
                    if (card && e.draft_content) {
                        card.textContent = e.draft_content;
                        card.classList.add('draft');
                    } else if (card) {
                        card.classList.remove('draft');
                    }
                })
                .listen('chat.pinned', () => window.location.reload())
                .listen('chat.deleted', (e) => {
                    if (String(e.chat_id) === String(chatId)) window.location.href = '/chats';
                    document.querySelector(`.chat-card[data-chat-id="${e.chat_id}"]`)?.remove();
                });
        }

        if (!chatId) return;

        const channel = window.Echo.private(`chat.${chatId}`);

        channel.listen('message.sent', (e) => {
            appendMessageToPane(e, false);
            scrollMessagesToBottom();
            postJSON(`/chats/${chatId}/messages/seen`, {}).catch(() => {});
        });

        channel.listen('message.edited', (e) => {
            const row = document.querySelector(`.bubble-row[data-message-id="${e.id}"] .content`);
            if (row) row.textContent = e.message_content;
        });

        channel.listen('message.deleted', (e) => {
            document.querySelector(`.bubble-row[data-message-id="${e.id}"]`)?.remove();
        });

        channel.listen('message.reacted', (e) => {
            // Lightweight refresh of the reactions row would go here;
            // for simplicity we just note it happened via a console log
            // since a full re-render needs the bubble's reaction markup.
            console.debug('Reaction updated on message', e.message_id, e.reaction_counts);
        });

        channel.listen('user.typing', (e) => {
            const indicator = document.getElementById('js-typing-indicator');
            if (indicator) {
                indicator.textContent = `${e.username} is typing…`;
                indicator.classList.remove('hidden');
            }
        });

        channel.listen('user.stopped-typing', () => {
            document.getElementById('js-typing-indicator')?.classList.add('hidden');
        });

        channel.listen('group.member-added', () => window.location.reload());
        channel.listen('group.member-removed', () => window.location.reload());
        channel.listen('group.admin-promoted', () => window.location.reload());
        channel.listen('group.admin-demoted', () => window.location.reload());
        channel.listen('group.deleted', () => { window.location.href = '/chats'; });
    }

    // ------------------------------------------------------------------
    // Presence channel: online/offline dot on the conversation header
    // ------------------------------------------------------------------
    document.addEventListener('chitchat:connected', () => {
        if (!window.Echo) return;
        const presence = window.Echo.channel('presence.online-status');
        presence.listen('user.online', (e) => {
            const el = document.getElementById('js-online-status');
            if (el && String(el.dataset.userId) === String(e.user_id)) el.textContent = 'Online';
        });
        presence.listen('user.offline', (e) => {
            const el = document.getElementById('js-online-status');
            if (el && String(el.dataset.userId) === String(e.user_id)) el.textContent = 'Offline';
        });
    });

    // ------------------------------------------------------------------
    // Pin chat button
    // ------------------------------------------------------------------
    document.addEventListener('click', (e) => {
        const pinBtn = e.target.closest('.js-pin-chat');
        if (!pinBtn) return;
        const chatId = getActiveChatId();
        if (!chatId) return;
        postJSON(`/chats/${chatId}/pin`, {}).then(() => window.location.reload()).catch(console.error);
    });
})();
