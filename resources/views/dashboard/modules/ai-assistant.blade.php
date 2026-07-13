<section class="grid min-h-[42rem] overflow-hidden rounded-lg border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900 lg:grid-cols-[19rem_1fr]">
    <aside class="border-b border-zinc-200 bg-zinc-50 p-5 dark:border-zinc-700 dark:bg-zinc-950/50 lg:border-b-0 lg:border-r">
        <div class="flex items-center gap-3">
            <span class="flex size-10 items-center justify-center rounded-lg bg-teal-600 font-bold text-white">AI</span>
            <div>
                <h2 class="font-semibold text-zinc-950 dark:text-white">Safety Assistant</h2>
                <p class="text-xs text-zinc-500 dark:text-zinc-400">Earthquake preparedness only</p>
            </div>
        </div>

        <div class="mt-6">
            <label for="ai-assistant-location" class="text-sm font-semibold text-zinc-950 dark:text-white">Your location</label>
            <p class="mt-1 text-xs leading-5 text-zinc-500 dark:text-zinc-400">City or province is enough. An exact address is not needed.</p>
            <input id="ai-assistant-location" type="text" maxlength="180" placeholder="e.g. Quezon City" class="mt-3 w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white" />
            <button id="ai-assistant-use-location" type="button" class="mt-2 w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800">
                Use current location
            </button>
            <p id="ai-assistant-location-status" class="mt-2 min-h-5 text-xs text-zinc-500 dark:text-zinc-400" aria-live="polite"></p>
        </div>

        <div class="mt-6 border-t border-zinc-200 pt-5 dark:border-zinc-700">
            <p class="text-xs font-semibold uppercase text-zinc-500 dark:text-zinc-400">Suggested questions</p>
            <div class="mt-3 grid gap-2">
                @foreach ([
                    'Ano ang dapat ilagay sa earthquake go bag?',
                    'Ano ang gagawin habang lumilindol?',
                    'Paano gumawa ng family emergency plan?',
                    'Ano ang gagawin pagkatapos ng malakas na lindol?',
                ] as $suggestion)
                    <button type="button" data-ai-suggestion="{{ $suggestion }}" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 text-left text-sm text-zinc-700 transition hover:border-teal-400 hover:bg-teal-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:border-teal-500 dark:hover:bg-teal-500/10">
                        {{ $suggestion }}
                    </button>
                @endforeach
            </div>
        </div>
    </aside>

    <div class="flex min-h-[42rem] min-w-0 flex-col">
        <div class="flex items-center justify-between gap-4 border-b border-zinc-200 px-5 py-4 dark:border-zinc-700">
            <div>
                <h3 class="font-semibold text-zinc-950 dark:text-white">Preparedness chat</h3>
                <p class="text-xs text-zinc-500 dark:text-zinc-400">For emergencies, follow official advisories and call 911.</p>
            </div>
            <button id="ai-assistant-clear" type="button" class="rounded-lg border border-zinc-200 px-3 py-2 text-sm font-semibold text-zinc-600 transition hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800">
                Clear chat
            </button>
        </div>

        <div id="ai-assistant-messages" class="flex-1 space-y-4 overflow-y-auto p-5" aria-live="polite">
            <div class="flex gap-3">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-teal-600 text-xs font-bold text-white">AI</span>
                <div class="max-w-2xl rounded-lg bg-zinc-100 px-4 py-3 text-sm leading-6 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                    Kumusta. Matutulungan kitang maghanda bago, habang, at pagkatapos ng lindol. Ilagay ang city o province mo para mas angkop ang safety recommendations.
                </div>
            </div>
        </div>

        <form id="ai-assistant-form" class="border-t border-zinc-200 p-4 dark:border-zinc-700">
            <div class="flex items-end gap-3">
                <label for="ai-assistant-message" class="sr-only">Message</label>
                <textarea id="ai-assistant-message" rows="2" maxlength="1500" required placeholder="Ask about earthquake preparedness..." class="max-h-36 min-h-[3.25rem] flex-1 resize-y rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm leading-6 text-zinc-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"></textarea>
                <button id="ai-assistant-send" type="submit" class="h-[3.25rem] rounded-lg bg-teal-600 px-5 text-sm font-semibold text-white transition hover:bg-teal-700 disabled:cursor-not-allowed disabled:opacity-60">
                    Send
                </button>
            </div>
            <p id="ai-assistant-error" class="mt-2 hidden text-sm text-red-600 dark:text-red-300" role="alert"></p>
        </form>
    </div>
</section>

<script>
    (() => {
        const form = document.getElementById('ai-assistant-form');
        if (!form) return;

        const messages = document.getElementById('ai-assistant-messages');
        const messageInput = document.getElementById('ai-assistant-message');
        const locationInput = document.getElementById('ai-assistant-location');
        const locationStatus = document.getElementById('ai-assistant-location-status');
        const errorBox = document.getElementById('ai-assistant-error');
        const sendButton = document.getElementById('ai-assistant-send');
        const endpoint = @json(route('monitoring.ai-assistant.chat'));
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        let history = [];

        const addMessage = (role, content, pending = false) => {
            const row = document.createElement('div');
            row.className = role === 'user' ? 'flex justify-end' : 'flex gap-3';

            if (role === 'assistant') {
                const avatar = document.createElement('span');
                avatar.className = 'flex size-8 shrink-0 items-center justify-center rounded-lg bg-teal-600 text-xs font-bold text-white';
                avatar.textContent = 'AI';
                row.appendChild(avatar);
            }

            const bubble = document.createElement('div');
            bubble.className = role === 'user'
                ? 'max-w-2xl whitespace-pre-wrap rounded-lg bg-zinc-950 px-4 py-3 text-sm leading-6 text-white dark:bg-teal-600'
                : 'max-w-2xl whitespace-pre-wrap rounded-lg bg-zinc-100 px-4 py-3 text-sm leading-6 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200';
            bubble.textContent = content;
            if (pending) bubble.dataset.pending = 'true';
            row.appendChild(bubble);
            messages.appendChild(row);
            messages.scrollTop = messages.scrollHeight;
            return row;
        };

        const setLoading = (loading) => {
            sendButton.disabled = loading;
            messageInput.disabled = loading;
            sendButton.textContent = loading ? 'Thinking...' : 'Send';
        };

        const sendMessage = async (message) => {
            errorBox.classList.add('hidden');
            const requestHistory = history.slice(-8);
            addMessage('user', message);
            history.push({ role: 'user', content: message });
            const pendingRow = addMessage('assistant', 'Naghahanda ng safety recommendation...', true);
            setLoading(true);

            try {
                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        message,
                        location: locationInput.value.trim() || null,
                        history: requestHistory,
                    }),
                });
                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.message || 'Hindi makakonekta sa AI assistant.');
                }

                pendingRow.remove();
                addMessage('assistant', data.reply);
                history.push({ role: 'assistant', content: data.reply });
            } catch (error) {
                pendingRow.remove();
                history.pop();
                errorBox.textContent = error.message;
                errorBox.classList.remove('hidden');
            } finally {
                setLoading(false);
                messageInput.focus();
            }
        };

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            const message = messageInput.value.trim();
            if (!message || sendButton.disabled) return;
            messageInput.value = '';
            sendMessage(message);
        });

        messageInput.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && !event.shiftKey) {
                event.preventDefault();
                form.requestSubmit();
            }
        });

        document.querySelectorAll('[data-ai-suggestion]').forEach((button) => {
            button.addEventListener('click', () => {
                messageInput.value = button.dataset.aiSuggestion;
                messageInput.focus();
            });
        });

        document.getElementById('ai-assistant-clear')?.addEventListener('click', () => {
            history = [];
            messages.replaceChildren();
            addMessage('assistant', 'Cleared na ang conversation. Ano ang gusto mong malaman tungkol sa earthquake preparedness?');
            errorBox.classList.add('hidden');
        });

        document.getElementById('ai-assistant-use-location')?.addEventListener('click', () => {
            if (!navigator.geolocation) {
                locationStatus.textContent = 'Hindi supported ng browser ang location access.';
                return;
            }

            locationStatus.textContent = 'Kinukuha ang location...';
            navigator.geolocation.getCurrentPosition((position) => {
                const latitude = position.coords.latitude.toFixed(4);
                const longitude = position.coords.longitude.toFixed(4);
                locationInput.value = `${latitude}, ${longitude}`;
                locationStatus.textContent = 'Current coordinates added. Maaari mo ring palitan ng city/province.';
            }, () => {
                locationStatus.textContent = 'Hindi nakuha ang location. Ilagay na lang ang city o province.';
            }, { enableHighAccuracy: false, timeout: 10000, maximumAge: 300000 });
        });
    })();
</script>
