@php
    $chatEnabled = config('support-chat.enabled', true);
    $showChat = $chatEnabled && (! auth()->check() || ! auth()->user()->isAdmin());
@endphp

@if($showChat)
    <div
        x-data="supportChat({
            storeUrl: '{{ route('support.chat.store') }}',
            resetUrl: '{{ route('support.chat.reset') }}',
            initialSuggestions: @js(auth()->check()
                ? ['Where is my latest order?', 'Show me fantasy books', 'How do I cancel an order?']
                : ['Show me mystery books', 'How does checkout work?', 'How do I create an account?']),
        })"
        class="fixed bottom-5 right-5 z-50"
    >
        <button
            x-show="!open"
            @click="open = true"
            class="btn btn-primary btn-circle w-16 h-16 shadow-xl"
            type="button"
            aria-label="Open support chat"
        >
            <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5l-1.5 3V6a2 2 0 012-2h13a2 2 0 012 2v8a2 2 0 01-2 2H9z" />
            </svg>
        </button>

        <div
            x-show="open"
            x-transition
            class="w-[22rem] max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border border-base-300 bg-base-100 shadow-2xl"
        >
            <div class="flex items-center justify-between bg-secondary px-4 py-3 text-secondary-content">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-[0.2em]">Support</p>
                    <p class="text-xs text-secondary-content/80">Pageturner Assistant</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" class="btn btn-xs btn-ghost text-secondary-content" @click="resetChat()">Reset</button>
                    <button type="button" class="btn btn-xs btn-ghost text-secondary-content" @click="open = false">Close</button>
                </div>
            </div>

            <div class="h-[26rem] bg-gradient-to-b from-base-200 to-base-100 p-3">
                <div class="h-full overflow-y-auto pr-1 space-y-3" x-ref="messages">
                    <template x-for="entry in entries" :key="entry.id">
                        <div :class="entry.role === 'user' ? 'flex justify-end' : 'flex justify-start'">
                            <div :class="entry.role === 'user' ? 'bg-primary text-primary-content' : 'bg-white text-base-content border border-base-300'"
                                class="max-w-[85%] rounded-2xl px-3 py-2 text-sm leading-relaxed shadow-sm">
                                <p x-text="entry.content"></p>
                            </div>
                        </div>
                    </template>

                    <div x-show="loading" class="flex justify-start">
                        <div class="rounded-2xl border border-base-300 bg-white px-3 py-2 text-sm text-base-content/70 shadow-sm">
                            Thinking...
                        </div>
                    </div>
                </div>
            </div>

            <div class="border-t border-base-300 px-3 py-3">
                <div class="mb-3 flex flex-wrap gap-2">
                    <template x-for="suggestion in suggestions" :key="suggestion">
                        <button type="button" class="btn btn-xs btn-outline" @click="useSuggestion(suggestion)" x-text="suggestion"></button>
                    </template>
                </div>

                <form @submit.prevent="sendMessage()" class="flex items-end gap-2">
                    <textarea
                        x-model="draft"
                        rows="2"
                        maxlength="1000"
                        placeholder="Ask about orders, books, checkout, or reviews..."
                        class="textarea textarea-bordered min-h-[3.25rem] flex-1 resize-none"
                    ></textarea>
                    <button type="submit" class="btn btn-primary" :disabled="loading || !draft.trim()">Send</button>
                </form>

                <p x-show="error" class="mt-2 text-xs text-error" x-text="error"></p>
            </div>
        </div>
    </div>
@endif
