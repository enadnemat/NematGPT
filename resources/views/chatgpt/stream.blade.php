const feed = $('#feed'), messages = $('#feed .wrap');
const status = $('#status'), alertBox = $('#chat-error');
const send = form.querySelector('button[type=submit]');
let incomplete = [];

function message(role, label, text) {
    const article = $('#new-message').content.firstElementChild.cloneNode(true);
    article.className = role;
    article.querySelector('b').textContent = label;
    article.querySelector('div').textContent = text;
    messages.append(article);
    return article;
}

function showSavedChat({chat, url, manageUrl, exportUrl}) {
    if (!form.elements.chat_id.value) {
        history.pushState(null, '', url);
        form.elements.chat_id.value = chat.id;
        document.title = chat.title + ' · NematGPT 2.0';
        $('header strong').textContent = chat.title;
        all('#options form').forEach(action => action.action = manageUrl);
        $('#options a').href = exportUrl;
        $('#options').hidden = false;
    }
    const archive = $('#options [name=archived]');
    archive.value = '1';
    archive.textContent = 'Archive';

    const thread = $('.thread.active') || $('#new-thread').content.firstElementChild.cloneNode(true);
    thread.href = url;
    thread.querySelector('span').textContent = chat.title;
    const recent = $('#recent');
    const first = thread.dataset.pinned === '1'
        ? recent.firstElementChild
        : recent.querySelector('[data-pinned="0"], small');
    recent.insertBefore(thread, first);
    filterThreads();

    if (provider?.isConnected) {
        provider.remove();
        picker.remove();
        model.remove();
        $('#current-model').textContent = chat.provider + ' · ' + chat.model;
        $('#current-model').hidden = false;
        $('#hint').textContent = '';
    }
}

// Decode across arbitrary network boundaries, including inside a multibyte character.
async function readReply(response, onEvent) {
    if (!response.ok) {
        const body = await response.json().catch(() => ({}));
        const validation = Object.values(body.errors || {}).flat()[0];
        const errors = {
            401: 'Sign in again to continue.',
            403: 'Chat access is paused.',
            404: 'This conversation is no longer available.',
            419: 'Your session expired. Refresh the page and sign in again.',
            429: 'Too many messages. Wait a minute before trying again.'
        };
        throw new Error(validation || errors[response.status] || 'Could not send this message. Please try again.');
    }
    if (!response.headers.get('Content-Type')?.includes('application/x-ndjson')) {
        throw new Error('Unexpected response. Refresh the page to check the conversation.');
    }

    const reader = response.body.getReader(), decoder = new TextDecoder();
    let pending = '';
    try {
        while (true) {
            const {value, done} = await reader.read();
            if (done) throw new Error('Connection lost. Check the conversation before retrying.');
            pending += decoder.decode(value, {stream: true});
            const lines = pending.split('\n');
            pending = lines.pop();
            for (const line of lines) {
                if (!line) continue;
                const event = JSON.parse(line);
                if (event.type === 'error') throw new Error(event.message);
                if (event.type === 'done') return event;
                onEvent(event);
            }
        }
    } finally {
        reader.releaseLock();
    }
}

function busy(active) {
    box.readOnly = active;
    send.disabled = active;
    all('#composer select, #composer input:not([type=hidden]), #filename button').forEach(el => el.disabled = active);
    status.textContent = active ? 'Waiting for a reply…' : '';
}

form.onsubmit = async event => {
    if (box.readOnly || (!box.value.trim() && !file.files.length)) return event.preventDefault();
    if (!window.fetch || !window.ReadableStream || !window.TextDecoder) return;

    event.preventDefault();
    const data = new FormData(form);
    data.set('stream', '1');
    busy(true);
    alertBox.textContent = '';
    incomplete.forEach(article => article.remove());
    incomplete = [];
    const intro = $('.intro');
    if (intro) intro.hidden = true;

    const question = message('user', 'You', box.value || file.files[0].name);
    const reply = message('assistant pending', 'NematGPT', '');
    const text = reply.querySelector('div').appendChild(document.createTextNode(''));
    feed.scrollTop = feed.scrollHeight;
    let saved;
    try {
        const response = await fetch(form.action, {
            method: 'POST', body: data, headers: {'Accept': 'application/json'}
        });
        saved = await readReply(response, part => {
            const follow = feed.scrollHeight - feed.clientHeight - feed.scrollTop < 64;
            if (part.type === 'start') question.querySelector('div').textContent = part.prompt;
            if (part.type === 'delta') {
                if (!text.length) status.textContent = 'Replying…';
                text.appendData(part.text);
            }
            if (follow) feed.scrollTop = feed.scrollHeight;
        });
        reply.classList.remove('pending');
        intro?.remove();
        showSavedChat(saved);
        box.value = file.value = '';
        file.onchange();
        box.oninput();
    } catch (error) {
        // The server already committed the turn. Recover the saved page instead of inviting a retry.
        if (saved) return location.replace(saved.url);
        alertBox.textContent = error.message;
        if (text.length) {
            reply.className = 'assistant interrupted';
            reply.querySelector('b').textContent = 'Incomplete reply · not saved';
            incomplete = [question, reply];
        } else {
            question.remove();
            reply.remove();
            if (intro) intro.hidden = false;
        }
    } finally {
        busy(false);
        box.focus({preventScroll: true});
    }
};

window.addEventListener('popstate', () => location.reload());
window.addEventListener('pageshow', event => {
    if (event.persisted && box.readOnly) location.reload();
});
