@extends('layouts.app')

@section('title', 'WhatsApp Inbox')

@section('content')
<div class="container-fluid py-3">
    <x-page-header eyebrow="Integrations" title="WhatsApp Inbox"
        description="View incoming messages and reply through the WhatsApp Cloud API."
        :back-url="route('reports.integrations.whatsapp')" back-label="WhatsApp setup">
        <x-slot:actions>
            <span class="small text-body-secondary" id="whatsapp-inbox-status" role="status">Live updates every 5 seconds</span>
        </x-slot:actions>
    </x-page-header>

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="whatsapp-inbox-shell" id="whatsapp-inbox"
        data-poll-url="{{ route('reports.integrations.whatsapp.inbox.poll') }}"
        data-suggestions-url="{{ route('customer-messages.suggestions') }}"
        data-inbox-url="{{ route('reports.integrations.whatsapp.inbox') }}"
        data-selected-wa-id="{{ $selectedWaId }}"
        data-compose-mode="{{ $composeMode ? 'true' : 'false' }}">
        <aside class="whatsapp-sidebar">
            <div class="whatsapp-sidebar-heading">
                <h2 class="h5 mb-0">Chats</h2>
                <a class="btn btn-sm btn-light" href="{{ route('reports.integrations.whatsapp.inbox', ['compose' => 1]) }}" aria-label="Start a new chat" title="New chat">
                    <span class="bi bi-pencil-square" aria-hidden="true"></span>
                </a>
            </div>
            <div class="whatsapp-search-wrap">
                <label class="visually-hidden" for="whatsapp-conversation-search">Search chats</label>
                <input class="form-control form-control-sm" id="whatsapp-conversation-search" type="search" placeholder="Search chats">
            </div>
            <nav class="whatsapp-conversation-list" id="whatsapp-conversation-list" aria-label="WhatsApp conversations">
                @forelse ($conversations as $conversation)
                    <a class="whatsapp-conversation {{ $selectedWaId === $conversation['wa_id'] ? 'active' : '' }}"
                        href="{{ route('reports.integrations.whatsapp.inbox', ['contact' => $conversation['wa_id']]) }}"
                        data-wa-id="{{ $conversation['wa_id'] }}"
                        data-search="{{ strtolower(($conversation['contact_name'] ?: $conversation['wa_id']).' '.$conversation['wa_id']) }}">
                        <span class="whatsapp-contact-avatar" aria-hidden="true">
                            {{ mb_strtoupper(mb_substr($conversation['contact_name'] ?: $conversation['wa_id'], 0, 1)) }}
                        </span>
                        <span class="whatsapp-conversation-copy">
                            <span class="whatsapp-conversation-title">
                                <span class="text-truncate">{{ $conversation['contact_name'] ?: $conversation['wa_id'] }}</span>
                                <time datetime="{{ $conversation['last_received_at']->toIso8601String() }}">{{ $conversation['last_received_at']->format('M j') }}</time>
                            </span>
                            <span class="whatsapp-conversation-preview">
                                @if ($conversation['last_direction'] === 'outbound') You: @endif{{ $conversation['last_message'] }}
                            </span>
                        </span>
                    </a>
                @empty
                    <div class="whatsapp-no-chats" id="whatsapp-no-chats">Your conversations will appear here.</div>
                @endforelse
            </nav>
        </aside>

        <section class="whatsapp-chat" aria-label="Selected conversation">
            @if ($selectedConversation)
                <header class="whatsapp-chat-header" id="whatsapp-chat-header">
                    <span class="whatsapp-contact-avatar" id="whatsapp-chat-avatar" aria-hidden="true">
                        {{ mb_strtoupper(mb_substr($selectedConversation['contact_name'] ?: $selectedConversation['wa_id'], 0, 1)) }}
                    </span>
                    <div class="min-w-0">
                        <div class="fw-semibold text-truncate" id="whatsapp-chat-name">{{ $selectedConversation['contact_name'] ?: $selectedConversation['wa_id'] }}</div>
                        <div class="small text-body-secondary" id="whatsapp-chat-number">{{ $selectedConversation['wa_id'] }}</div>
                    </div>
                    <span class="ms-auto small text-body-secondary">WhatsApp Cloud API</span>
                </header>
            @else
                <header class="whatsapp-chat-header" id="whatsapp-chat-header">
                    <span class="whatsapp-contact-avatar" id="whatsapp-chat-avatar" aria-hidden="true"><span class="bi bi-whatsapp"></span></span>
                    <div class="min-w-0">
                        <div class="fw-semibold" id="whatsapp-chat-name">New chat</div>
                        <div class="small text-body-secondary" id="whatsapp-chat-number">Enter a recipient number below</div>
                    </div>
                    <span class="ms-auto small text-body-secondary">WhatsApp Cloud API</span>
                </header>
            @endif

            <div class="whatsapp-thread" id="whatsapp-chat-messages">
                @forelse ($messages as $message)
                    <div class="whatsapp-message-row {{ $message->direction === 'outbound' ? 'outbound' : 'inbound' }}"
                        data-message-id="{{ $message->id }}" data-wa-id="{{ $message->wa_id }}">
                        <div class="whatsapp-bubble">
                            <div class="whatsapp-message-body">{{ $message->message_body ?: '['.ucfirst($message->message_type).' message]' }}</div>
                            <div class="whatsapp-message-meta">
                                <time datetime="{{ $message->received_at->toIso8601String() }}">{{ $message->received_at->format('H:i') }}</time>
                                @if ($message->direction === 'outbound')
                                    <span data-message-status="{{ $message->status ?: 'sent' }}">{{ ucfirst($message->status ?: 'sent') }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="whatsapp-thread-empty" id="whatsapp-thread-empty">
                        @if ($selectedConversation)
                            No messages in this conversation yet.
                        @else
                            Select a chat or start a new one.
                        @endif
                    </div>
                @endforelse
            </div>

            <form method="POST" action="{{ route('reports.integrations.whatsapp.inbox.send') }}" id="whatsapp-send-form" class="whatsapp-composer">
                @csrf
                <div class="whatsapp-new-recipient {{ $composeMode ? '' : 'd-none' }}" id="whatsapp-recipient-field">
                    <label class="visually-hidden" for="whatsapp-send-to">Recipient number</label>
                    <input class="form-control" id="whatsapp-send-to" name="to" type="tel" inputmode="tel"
                        autocomplete="tel" placeholder="Recipient number, e.g. 60123456789" maxlength="16" required
                        pattern="\+?[0-9]{5,15}" value="{{ $recipientValue }}">
                </div>
                @if (! $composeMode)
                    <input id="whatsapp-send-to" name="to" type="hidden" value="{{ $recipientValue }}">
                @endif
                <div class="whatsapp-compose-row">
                    <button class="btn btn-light whatsapp-suggest-open" id="whatsapp-suggest-open" type="button" aria-label="Choose a suggested reply" title="Suggested replies">
                        <span class="bi bi-lightbulb" aria-hidden="true"></span>
                    </button>
                    <label class="visually-hidden" for="whatsapp-send-body">Type a message</label>
                    <textarea class="form-control" id="whatsapp-send-body" name="body" rows="1" maxlength="4096"
                        placeholder="Type a message" required>{{ old('body') }}</textarea>
                    <button class="btn btn-success whatsapp-send-button" type="submit" aria-label="Send message" title="Send message">
                        <span class="bi bi-send-fill" aria-hidden="true"></span>
                    </button>
                </div>
                <div class="small mt-2" id="whatsapp-send-feedback" role="status" aria-live="polite" hidden></div>
                <div class="whatsapp-compose-note">Free-form messages are allowed within 24 hours of the customer's last message. Outside that window, Meta requires an approved template.</div>
            </form>
        </section>
    </div>
</div>

<div class="modal fade" id="whatsapp-copywriting-modal" tabindex="-1" aria-labelledby="whatsapp-copywriting-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title fs-5" id="whatsapp-copywriting-title">Choose a WhatsApp suggestion</h2>
                    <div class="small text-body-secondary" id="whatsapp-copywriting-recipient"></div>
                </div>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-5">
                        <div class="list-group" id="whatsapp-copywriting-list" aria-label="WhatsApp copywriting templates"></div>
                    </div>
                    <div class="col-md-7">
                        <div id="whatsapp-copywriting-status" class="small text-body-secondary" role="status" aria-live="polite">Loading suggestions…</div>
                        <div id="whatsapp-copywriting-preview" class="mt-3" hidden>
                            <div class="small text-body-secondary" id="whatsapp-copywriting-stage"></div>
                            <h3 class="h6 mt-1" id="whatsapp-copywriting-name"></h3>
                            <pre id="whatsapp-copywriting-body" class="whatsapp-copywriting-preview mb-0"></pre>
                        </div>
                    </div>
                </div>
                <p class="small text-body-secondary mt-3 mb-0">Use a suggestion in the inbox composer or open it as a WhatsApp draft. Messages are never sent until you press Send.</p>
            </div>
            <div class="modal-footer justify-content-between">
                <a class="small" href="{{ route('customer-messages.index') }}">Manage Copywriting templates</a>
                <div class="d-flex gap-2">
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-outline-success" id="whatsapp-copywriting-use" type="button" disabled>
                        Use in inbox
                    </button>
                    <button class="btn btn-success" id="whatsapp-copywriting-open" type="button" disabled>
                        <span class="bi bi-whatsapp me-1" aria-hidden="true"></span>Open WhatsApp draft
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    (() => {
        const inbox = document.getElementById('whatsapp-inbox');
        const conversationsList = document.getElementById('whatsapp-conversation-list');
        const thread = document.getElementById('whatsapp-chat-messages');
        const status = document.getElementById('whatsapp-inbox-status');
        const pollUrl = inbox.dataset.pollUrl;
        const inboxUrl = inbox.dataset.inboxUrl;
        const suggestionsUrl = inbox.dataset.suggestionsUrl;
        let activeWaId = inbox.dataset.selectedWaId;
        let composeMode = inbox.dataset.composeMode === 'true';
        const recipientInput = document.getElementById('whatsapp-send-to');
        const messageInput = document.getElementById('whatsapp-send-body');
        const sendForm = document.getElementById('whatsapp-send-form');
        const sendButton = sendForm.querySelector('[type="submit"]');
        const sendFeedback = document.getElementById('whatsapp-send-feedback');
        const searchInput = document.getElementById('whatsapp-conversation-search');
        const suggestionsModal = document.getElementById('whatsapp-copywriting-modal');
        const suggestionsList = document.getElementById('whatsapp-copywriting-list');
        const suggestionsStatus = document.getElementById('whatsapp-copywriting-status');
        const suggestionsPreview = document.getElementById('whatsapp-copywriting-preview');
        const useSuggestion = document.getElementById('whatsapp-copywriting-use');
        const openDraft = document.getElementById('whatsapp-copywriting-open');
        let latestMessages = [];
        let polling = false;
        let suggestions = [];
        let selectedSuggestion = null;
        let activeRecipient = '';
        let activeContactName = '';
        let suggestionsLoaded = false;
        let suggestionsLoading = false;

        const selectSuggestion = (suggestion) => {
            selectedSuggestion = suggestion;
            suggestionsList.querySelectorAll('[data-suggestion-id]').forEach((button) => {
                const isSelected = button.dataset.suggestionId === String(suggestion.id);
                button.classList.toggle('active', isSelected);
                button.setAttribute('aria-pressed', String(isSelected));
            });
            document.getElementById('whatsapp-copywriting-stage').textContent = suggestion.stage;
            document.getElementById('whatsapp-copywriting-name').textContent = suggestion.name;
            document.getElementById('whatsapp-copywriting-body').textContent = suggestion.body;
            suggestionsPreview.hidden = false;
            suggestionsStatus.textContent = 'Review the sample wording and personalize details before opening the draft.';
            useSuggestion.disabled = false;
            openDraft.disabled = false;
        };

        const formatDate = (value, options) => new Intl.DateTimeFormat(undefined, options).format(new Date(value));

        const buildConversations = (messages) => {
            const conversations = new Map();
            messages.forEach((message) => {
                if (!message.wa_id) return;
                let conversation = conversations.get(message.wa_id);
                if (!conversation) {
                    conversation = {
                        wa_id: message.wa_id,
                        contact_name: message.contact_name || '',
                        last_message_body: message.message_body || `[${message.message_type} message]`,
                        last_direction: message.direction,
                        last_status: message.status,
                        last_received_at: message.received_at,
                    };
                    conversations.set(message.wa_id, conversation);
                } else if (!conversation.contact_name && message.contact_name) {
                    conversation.contact_name = message.contact_name;
                }
            });
            return [...conversations.values()];
        };

        const renderConversation = (conversation) => {
            const link = document.createElement('a');
            link.className = `whatsapp-conversation${conversation.wa_id === activeWaId ? ' active' : ''}`;
            const url = new URL(inboxUrl, window.location.origin);
            url.searchParams.set('contact', conversation.wa_id);
            link.href = url.toString();
            link.dataset.waId = conversation.wa_id;
            link.dataset.search = `${conversation.contact_name} ${conversation.wa_id}`.toLowerCase();

            const avatar = document.createElement('span');
            avatar.className = 'whatsapp-contact-avatar';
            avatar.setAttribute('aria-hidden', 'true');
            avatar.textContent = (conversation.contact_name || conversation.wa_id).slice(0, 1).toUpperCase();

            const copy = document.createElement('span');
            copy.className = 'whatsapp-conversation-copy';
            const title = document.createElement('span');
            title.className = 'whatsapp-conversation-title';
            const name = document.createElement('span');
            name.className = 'text-truncate';
            name.textContent = conversation.contact_name || conversation.wa_id;
            const date = document.createElement('time');
            date.dateTime = conversation.last_received_at;
            date.textContent = formatDate(conversation.last_received_at, { month: 'short', day: 'numeric' });
            title.append(name, date);

            const preview = document.createElement('span');
            preview.className = 'whatsapp-conversation-preview';
            preview.textContent = `${conversation.last_direction === 'outbound' ? 'You: ' : ''}${conversation.last_message_body}`;
            copy.append(title, preview);
            link.append(avatar, copy);
            return link;
        };

        const renderMessage = (message) => {
            const row = document.createElement('div');
            row.className = `whatsapp-message-row ${message.direction === 'outbound' ? 'outbound' : 'inbound'}`;
            row.dataset.messageId = message.id;
            row.dataset.waId = message.wa_id;

            const bubble = document.createElement('div');
            bubble.className = 'whatsapp-bubble';
            const body = document.createElement('div');
            body.className = 'whatsapp-message-body';
            body.textContent = message.message_body || `[${message.message_type} message]`;
            const meta = document.createElement('div');
            meta.className = 'whatsapp-message-meta';
            const date = document.createElement('time');
            date.dateTime = message.received_at;
            date.textContent = formatDate(message.received_at, { hour: '2-digit', minute: '2-digit' });
            meta.append(date);
            if (message.direction === 'outbound') {
                const messageStatus = document.createElement('span');
                messageStatus.dataset.messageStatus = message.status || 'sent';
                messageStatus.textContent = message.status || 'sent';
                meta.append(messageStatus);
            }
            bubble.append(body, meta);
            row.append(bubble);
            return row;
        };

        const updateConversations = (messages) => {
            const scrollTop = conversationsList.scrollTop;
            const conversations = buildConversations(messages);
            conversationsList.replaceChildren();
            if (!conversations.length) {
                const empty = document.createElement('div');
                empty.className = 'whatsapp-no-chats';
                empty.textContent = 'Your conversations will appear here.';
                conversationsList.append(empty);
                return;
            }
            conversations.forEach((conversation) => conversationsList.append(renderConversation(conversation)));
            conversationsList.scrollTop = scrollTop;
            filterConversations();
        };

        const updateThread = (messages) => {
            if (!activeWaId || composeMode) return;
            const keepAtBottom = thread.scrollHeight - thread.scrollTop - thread.clientHeight < 60;
            const threadMessages = messages
                .filter((message) => message.wa_id === activeWaId)
                .sort((left, right) => new Date(left.received_at) - new Date(right.received_at));
            const rendered = threadMessages.map(renderMessage);
            if (!rendered.length) {
                const empty = document.createElement('div');
                empty.className = 'whatsapp-thread-empty';
                empty.textContent = 'No messages in this conversation yet.';
                rendered.push(empty);
            }
            thread.replaceChildren(...rendered);
            if (keepAtBottom) thread.scrollTop = thread.scrollHeight;
        };

        const activateConversation = (waId, contactName) => {
            activeWaId = waId;
            composeMode = false;
            inbox.dataset.selectedWaId = waId;
            inbox.dataset.composeMode = 'false';
            recipientInput.value = waId;
            document.getElementById('whatsapp-recipient-field').classList.add('d-none');
            document.getElementById('whatsapp-chat-name').textContent = contactName || waId;
            document.getElementById('whatsapp-chat-number').textContent = waId;
            document.getElementById('whatsapp-chat-avatar').textContent = (contactName || waId).slice(0, 1).toUpperCase();
        };

        const filterConversations = () => {
            const query = searchInput.value.trim().toLowerCase();
            conversationsList.querySelectorAll('.whatsapp-conversation').forEach((conversation) => {
                conversation.hidden = query !== '' && !conversation.dataset.search.includes(query);
            });
        };

        const loadSuggestions = async () => {
            if (suggestionsLoaded || suggestionsLoading) return;
            suggestionsLoading = true;
            suggestionsStatus.textContent = 'Loading suggestions…';
            try {
                const url = new URL(suggestionsUrl, window.location.origin);
                url.searchParams.set('channel', 'whatsapp');
                const response = await fetch(url, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    cache: 'no-store',
                });
                if (!response.ok) throw new Error('Could not load Copywriting suggestions.');
                const payload = await response.json();
                suggestions = payload.templates || [];
                suggestionsList.replaceChildren();
                suggestions.forEach((suggestion) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'list-group-item list-group-item-action';
                    button.dataset.suggestionId = suggestion.id;
                    button.setAttribute('aria-pressed', 'false');
                    const name = document.createElement('span');
                    name.className = 'fw-semibold d-block';
                    name.textContent = suggestion.name;
                    const stage = document.createElement('span');
                    stage.className = 'small text-body-secondary';
                    stage.textContent = suggestion.stage;
                    button.append(name, stage);
                    button.addEventListener('click', () => selectSuggestion(suggestion));
                    suggestionsList.append(button);
                });
                suggestionsLoaded = true;
                suggestionsStatus.textContent = suggestions.length
                    ? 'Choose a template to preview it.'
                    : 'No active WhatsApp templates yet. Add one in Copywriting.';
            } catch {
                suggestionsStatus.textContent = 'Suggestions could not be loaded. Please try again.';
            } finally {
                suggestionsLoading = false;
            }
        };

        document.getElementById('whatsapp-suggest-open').addEventListener('click', () => {
            activeRecipient = recipientInput.value || '';
            activeContactName = document.getElementById('whatsapp-chat-name').textContent || activeRecipient;
            selectedSuggestion = null;
            useSuggestion.disabled = true;
            openDraft.disabled = true;
            suggestionsPreview.hidden = true;
            document.getElementById('whatsapp-copywriting-recipient').textContent = `Draft for ${activeContactName}`;
            bootstrap.Modal.getOrCreateInstance(suggestionsModal).show();
        });

        suggestionsModal.addEventListener('show.bs.modal', () => {
            selectedSuggestion = null;
            useSuggestion.disabled = true;
            openDraft.disabled = true;
            suggestionsPreview.hidden = true;
            suggestionsList.querySelectorAll('[data-suggestion-id]').forEach((button) => {
                button.classList.remove('active');
                button.setAttribute('aria-pressed', 'false');
            });
            loadSuggestions();
        });
        useSuggestion.addEventListener('click', () => {
            if (!selectedSuggestion) return;
            messageInput.value = selectedSuggestion.body;
            bootstrap.Modal.getOrCreateInstance(suggestionsModal).hide();
            messageInput.focus();
        });
        openDraft.addEventListener('click', () => {
            if (!selectedSuggestion) return;
            const recipient = activeRecipient.replace(/\D/g, '');
            if (!/^\d{5,15}$/.test(recipient)) {
                suggestionsStatus.textContent = 'This contact does not have a valid WhatsApp number.';
                return;
            }
            const url = new URL(`https://wa.me/${recipient}`);
            url.searchParams.set('text', selectedSuggestion.body);
            window.open(url.toString(), '_blank', 'noopener,noreferrer');
        });

        const sendButtonContent = sendButton.innerHTML;
        sendForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (sendButton.disabled) return;

            sendButton.disabled = true;
            sendButton.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>';
            sendFeedback.hidden = true;
            status.textContent = 'Sending message…';

            try {
                const response = await fetch(sendForm.action, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    body: new FormData(sendForm),
                });
                const payload = await response.json().catch(() => ({}));
                if (response.redirected) {
                    throw new Error('Your session may have expired. Reload the page and sign in again.');
                }
                if (!response.ok) {
                    const validationMessage = payload.errors?.body?.[0];
                    throw new Error(validationMessage || payload.message || 'WhatsApp could not send this message.');
                }

                const sentMessage = payload.sent;
                if (!sentMessage || typeof sentMessage.wa_id !== 'string') {
                    throw new Error('The server returned an unexpected response. Refresh the inbox and try again.');
                }
                activateConversation(sentMessage.wa_id, sentMessage.contact_name);
                latestMessages = [sentMessage, ...latestMessages.filter((message) => message.id !== sentMessage.id)]
                    .sort((left, right) => new Date(right.received_at) - new Date(left.received_at))
                    .slice(0, 100);
                updateConversations(latestMessages);
                updateThread(latestMessages);
                thread.scrollTop = thread.scrollHeight;
                messageInput.value = '';
                sendFeedback.className = 'small mt-2 text-success';
                sendFeedback.textContent = payload.message || 'Message sent.';
                sendFeedback.hidden = false;
                status.textContent = 'Message sent';
            } catch (error) {
                sendFeedback.className = 'small mt-2 text-danger';
                sendFeedback.textContent = error instanceof Error ? error.message : 'WhatsApp could not send this message.';
                sendFeedback.hidden = false;
                status.textContent = 'Send failed';
            } finally {
                sendButton.disabled = false;
                sendButton.innerHTML = sendButtonContent;
            }
        });

        const refresh = async () => {
            if (polling || document.hidden || !inbox) return;
            polling = true;
            try {
                const response = await fetch(pollUrl, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    cache: 'no-store',
                });
                if (!response.ok) throw new Error('Could not refresh WhatsApp messages.');
                const payload = await response.json();
                latestMessages = payload.messages || [];
                updateConversations(latestMessages);
                updateThread(latestMessages);
                status.textContent = `Updated ${new Date(payload.checked_at).toLocaleTimeString()}`;
            } catch {
                status.textContent = 'Refresh failed; retrying soon';
            } finally {
                polling = false;
            }
        };

        searchInput.addEventListener('input', filterConversations);
        messageInput.addEventListener('input', () => {
            sendFeedback.hidden = true;
        });
        messageInput.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
                event.preventDefault();
                sendForm.requestSubmit();
            }
        });
        if (activeWaId && !composeMode) thread.scrollTop = thread.scrollHeight;
        refresh();
        window.setInterval(refresh, 5000);
    })();
</script>
<style>
    .whatsapp-inbox-shell { display: grid; grid-template-columns: minmax(260px, 340px) minmax(0, 1fr); min-height: min(72vh, 760px); height: min(72vh, 760px); border: 1px solid #d9e1e8; border-radius: .5rem; overflow: hidden; background: #fff; box-shadow: var(--falcon-box-shadow); }
    .whatsapp-sidebar { display: flex; flex-direction: column; min-width: 0; border-right: 1px solid #d9e1e8; background: #fff; }
    .whatsapp-sidebar-heading { display: flex; align-items: center; justify-content: space-between; padding: 1rem; }
    .whatsapp-search-wrap { padding: 0 .75rem .75rem; }
    .whatsapp-conversation-list { flex: 1; min-height: 0; overflow-y: auto; }
    .whatsapp-conversation { display: flex; align-items: center; gap: .75rem; min-height: 76px; padding: .75rem 1rem; color: inherit; text-decoration: none; border-top: 1px solid #eef0f2; }
    .whatsapp-conversation:hover { background: #f5f6f6; color: inherit; }
    .whatsapp-conversation.active { background: #f0f2f5; color: inherit; }
    .whatsapp-contact-avatar { display: inline-flex; flex: 0 0 42px; align-items: center; justify-content: center; width: 42px; height: 42px; border-radius: 50%; background: #dfe5e7; color: #54656f; font-weight: 600; }
    .whatsapp-conversation-copy { display: flex; flex: 1; flex-direction: column; gap: .25rem; min-width: 0; }
    .whatsapp-conversation-title { display: flex; justify-content: space-between; gap: .5rem; font-weight: 600; }
    .whatsapp-conversation-title time, .whatsapp-conversation-preview { color: #667781; font-size: .78rem; }
    .whatsapp-conversation-preview { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .whatsapp-no-chats { padding: 2rem 1rem; color: #667781; text-align: center; }
    .whatsapp-chat { display: flex; flex-direction: column; width: 100%; height: 100%; min-width: 0; min-height: 0; background: #efeae2; }
    .whatsapp-chat-header { display: flex; flex: 0 0 auto; align-items: center; gap: .75rem; min-height: 68px; padding: .75rem 1rem; background: #f0f2f5; border-bottom: 1px solid #d9e1e8; }
    .whatsapp-thread { display: flex; flex: 1; flex-direction: column; gap: .4rem; min-height: 0; padding: 1.25rem clamp(.75rem, 3vw, 2rem); overflow-y: auto; background-color: #efeae2; background-image: radial-gradient(rgba(84, 101, 111, .06) .7px, transparent .7px); background-size: 15px 15px; }
    .whatsapp-message-row { display: flex; width: 100%; }
    .whatsapp-message-row.inbound { justify-content: flex-start; }
    .whatsapp-message-row.outbound { justify-content: flex-end; }
    .whatsapp-bubble { max-width: min(78%, 680px); padding: .5rem .65rem .35rem; border-radius: .5rem; background: #fff; box-shadow: 0 1px 1px rgba(0, 0, 0, .12); }
    .whatsapp-message-row.inbound .whatsapp-bubble { border-top-left-radius: .15rem; }
    .whatsapp-message-row.outbound .whatsapp-bubble { background: #d9fdd3; border-top-right-radius: .15rem; }
    .whatsapp-message-body { color: #111b21; white-space: pre-wrap; overflow-wrap: anywhere; }
    .whatsapp-message-meta { display: flex; justify-content: flex-end; gap: .4rem; margin-top: .2rem; color: #667781; font-size: .68rem; }
    .whatsapp-thread-empty { margin: auto; padding: .5rem .85rem; border-radius: .5rem; background: rgba(255, 255, 255, .8); color: #667781; text-align: center; }
    .whatsapp-composer { flex: 0 0 auto; margin-top: auto; padding: .75rem 1rem .5rem; background: #f0f2f5; border-top: 1px solid #d9e1e8; }
    .whatsapp-new-recipient { margin-bottom: .5rem; }
    .whatsapp-compose-row { display: flex; align-items: flex-end; gap: .5rem; }
    .whatsapp-compose-row textarea { max-height: 130px; min-height: 42px; resize: vertical; border-radius: 1.25rem; }
    .whatsapp-suggest-open, .whatsapp-send-button { display: inline-flex; flex: 0 0 42px; align-items: center; justify-content: center; width: 42px; height: 42px; border-radius: 50%; }
    .whatsapp-compose-note { padding: .4rem 3rem 0; color: #667781; font-size: .7rem; }
    .whatsapp-copywriting-preview { font: inherit; white-space: pre-wrap; overflow-wrap: anywhere; color: inherit; border: 1px solid var(--falcon-border-color, #d8e0e8); border-radius: 4px; padding: 1rem; max-height: 16rem; overflow-y: auto; }
    #whatsapp-copywriting-list .list-group-item.active,
    #whatsapp-copywriting-list .list-group-item.active .text-body-secondary { color: #212529 !important; }
    @media (max-width: 767.98px) {
        .whatsapp-inbox-shell { grid-template-columns: minmax(0, 1fr); height: auto; min-height: 0; }
        .whatsapp-sidebar { max-height: 240px; border-right: 0; border-bottom: 1px solid #d9e1e8; }
        .whatsapp-chat { height: auto; min-height: 540px; }
        .whatsapp-bubble { max-width: 88%; }
        .whatsapp-compose-note { padding-left: 0; }
    }
</style>
@endsection
