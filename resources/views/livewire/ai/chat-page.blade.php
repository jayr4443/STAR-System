<!-- {{--
    STAR AI — Chat (full page)
    ──────────────────────────
    ChatGPT-style layout: sidebar with saved conversations (DB-backed) +
    main thread. General-purpose assistant — no booking/product/customer
    lookups (see AIService::generalChat()). For that, use the floating
    STAR AI widget on the booking/picklist/maintenance screens instead.

    NOTE: This view assumes it renders inside your app's normal Livewire
    layout (navbar etc., same as your other Livewire pages e.g. bookings.index).
    It fills the viewport height below that layout — if your navbar has a
    fixed height, adjust the `--nav-h` CSS variable below to match.

        <div class="nav-group-label">AI</div>
        <a href="{{ route('ai.chat') }}" class="nav-link {{ request()->routeIs('ai.chat') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
            AI Chat
        </a>
}}
<div
    x-data="starChatPage()"
    x-init="init()"
    style="--nav-h:0px; height:calc(100vh - var(--nav-h)); height:calc(100dvh - var(--nav-h)); display:flex; background:#fff; overflow:hidden;"
>

<style>
.star-chat-root, .star-chat-root * { box-sizing:border-box; }
@keyframes star-chat-fadein { from{opacity:0;transform:translateY(6px);} to{opacity:1;transform:translateY(0);} }
@keyframes star-chat-dot { 0%,100%{transform:translateY(0);opacity:.4;} 50%{transform:translateY(-4px);opacity:1;} }
@keyframes star-chat-spin { to{transform:rotate(360deg);} }

.star-conv-item {
    display:flex; align-items:center; gap:9px;
    padding:9px 10px; border-radius:9px; cursor:pointer;
    font-size:12.5px; color:#cbd5e1; transition:background .12s;
    position:relative; white-space:nowrap; overflow:hidden;
}
.star-conv-item:hover { background:rgba(255,255,255,.08); }
.star-conv-item.active { background:rgba(255,255,255,.14); color:#fff; }
.star-conv-title { flex:1; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.star-conv-del {
    opacity:0; flex-shrink:0; width:22px; height:22px; border-radius:6px;
    display:flex; align-items:center; justify-content:center;
    background:transparent; border:none; color:#94a3b8; cursor:pointer; transition:all .12s;
}
.star-conv-item:hover .star-conv-del { opacity:1; }
.star-conv-del:hover { background:rgba(239,68,68,.18); color:#fca5a5; }

.star-chat-msg { animation:star-chat-fadein .2s ease; }
.star-chat-md :first-child { margin-top:0 !important; }
.star-chat-md :last-child { margin-bottom:0 !important; }
.star-chat-md p { margin:0 0 10px; line-height:1.65; }
.star-chat-md ul, .star-chat-md ol { margin:0 0 10px; padding-left:22px; line-height:1.65; }
.star-chat-md li { margin-bottom:3px; }
.star-chat-md h1, .star-chat-md h2, .star-chat-md h3 { margin:16px 0 8px; font-weight:700; color:#0f172a; }
.star-chat-md h1 { font-size:18px; } .star-chat-md h2 { font-size:16px; } .star-chat-md h3 { font-size:14px; }
.star-chat-md strong { font-weight:700; color:#0f172a; }
.star-chat-md code { background:#f1f5f9; border-radius:4px; padding:1px 5px; font-size:.9em; font-family:'SF Mono',Consolas,monospace; }
.star-chat-md pre { background:#0f172a; color:#e2e8f0; border-radius:10px; padding:13px 15px; overflow-x:auto; margin:0 0 10px; }
.star-chat-md pre code { background:none; padding:0; color:inherit; }
.star-chat-md a { color:#2563EB; text-decoration:underline; }
.star-chat-md blockquote { border-left:3px solid #cbd5e1; margin:0 0 10px; padding:2px 0 2px 12px; color:#475569; }

.star-chat-suggest {
    text-align:left; background:#fff; border:1px solid #e8ecf0; border-radius:12px;
    padding:13px 15px; font-size:12.5px; color:#334155; cursor:pointer;
    transition:all .15s; font-family:inherit;
}
.star-chat-suggest:hover { border-color:#93c5fd; background:#eff6ff; color:#1d4ed8; transform:translateY(-1px); }

.star-chat-scroll::-webkit-scrollbar { width:6px; }
.star-chat-scroll::-webkit-scrollbar-track { background:transparent; }
.star-chat-scroll::-webkit-scrollbar-thumb { background:#e2e8f0; border-radius:6px; }
.star-chat-textarea { border:none; background:transparent; resize:none; outline:none; font-family:inherit; color:#0f172a; }

@media (max-width: 820px) {
    .star-chat-sidebar { position:fixed !important; left:0; top:0; bottom:0; z-index:50; transform:translateX(-100%); transition:transform .2s; box-shadow:0 0 40px rgba(0,0,0,.25); }
    .star-chat-sidebar.mobile-open { transform:translateX(0); }
    .star-chat-main { width:100% !important; }
}
</style>

{{-- Mobile overlay --}}
<div x-show="sidebarOpen" @click="sidebarOpen=false" x-cloak style="position:fixed;inset:0;background:rgba(15,23,42,.4);z-index:40;display:none;" x-bind:style="sidebarOpen ? 'display:block' : 'display:none'" class="star-chat-root"></div>

{{-- ── Sidebar ─────────────────────────────────────────────────────── --}}
<div
    class="star-chat-sidebar"
    :class="sidebarOpen ? 'mobile-open' : ''"
    style="width:270px;flex-shrink:0;background:linear-gradient(180deg,#0f2352 0%,#1B3A6B 100%);display:flex;flex-direction:column;height:100%;"
>
    <div style="padding:16px 14px 10px;">
        <div style="display:flex;align-items:center;gap:9px;margin-bottom:16px;">
            <div style="width:32px;height:32px;background:rgba(255,255,255,.13);border-radius:9px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                    <path d="M9 3L10.5 7.5L15 9L10.5 10.5L9 15L7.5 10.5L3 9L7.5 7.5L9 3Z" fill="white"/>
                    <path d="M18 12L19 14.5L21.5 15.5L19 16.5L18 19L17 16.5L14.5 15.5L17 14.5L18 12Z" fill="rgba(255,255,255,0.6)"/>
                </svg>
            </div>
            <span style="color:#fff;font-size:14px;font-weight:700;">STAR AI Chat</span>
        </div>

        <button
            wire:click="newConversation"
            @click="sidebarOpen=false"
            style="width:100%;display:flex;align-items:center;gap:8px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.18);border-radius:10px;padding:10px 12px;color:#fff;font-size:12.5px;font-weight:600;cursor:pointer;transition:background .15s;"
            onmouseenter="this.style.background='rgba(255,255,255,.18)'"
            onmouseleave="this.style.background='rgba(255,255,255,.1)'"
        >
            <svg width="14" height="14" fill="none" stroke="white" stroke-width="2.3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/></svg>
            New chat
        </button>
    </div>

    <div style="padding:4px 14px 6px;">
        <span style="font-size:9.5px;color:rgba(255,255,255,.4);font-weight:700;letter-spacing:.07em;text-transform:uppercase;">Recent</span>
    </div>

    <div class="star-chat-scroll" style="flex:1;overflow-y:auto;padding:0 10px 12px;display:flex;flex-direction:column;gap:2px;">
        @forelse($this->conversations as $conv)
            <div
                class="star-conv-item {{ $conversationId === $conv->id ? 'active' : '' }}"
                wire:click="selectConversation({{ $conv->id }})"
                @click="sidebarOpen=false"
                wire:key="conv-{{ $conv->id }}"
            >
                <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="flex-shrink:0;opacity:.7;"><path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/></svg>
                <span class="star-conv-title">{{ $conv->title ?: 'New conversation' }}</span>
                <button
                    type="button"
                    class="star-conv-del"
                    wire:click.stop="deleteConversation({{ $conv->id }})"
                    onclick="return confirm('Delete this conversation? This can\'t be undone.')"
                    title="Delete"
                >
                    <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3m-8 0h10"/></svg>
                </button>
            </div>
        @empty
            <div style="padding:14px 6px;color:rgba(255,255,255,.35);font-size:11.5px;line-height:1.6;">No conversations yet — start one below.</div>
        @endforelse
    </div>

    <div style="padding:12px 16px;border-top:1px solid rgba(255,255,255,.1);">
        <span style="font-size:10px;color:rgba(255,255,255,.4);">{{ auth()->user()?->name }}</span>
    </div>
</div>

{{-- ── Main chat area ──────────────────────────────────────────────── --}}
<div class="star-chat-main" style="flex:1;display:flex;flex-direction:column;height:100%;min-width:0;background:#fafbfd;">

    {{-- Mobile top bar --}}
    <div style="display:none;padding:10px 14px;border-bottom:1px solid #eff0f2;align-items:center;gap:10px;" class="star-chat-mobilebar">
        <button @click="sidebarOpen=true" style="background:none;border:none;cursor:pointer;padding:4px;">
            <svg width="20" height="20" fill="none" stroke="#334155" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <span style="font-size:13px;font-weight:700;color:#0f172a;">STAR AI Chat</span>
    </div>
    <style>@media (max-width:820px){ .star-chat-mobilebar{ display:flex !important; } }</style>

    {{-- Messages --}}
    <div id="star-chat-messages" class="star-chat-scroll" style="flex:1;overflow-y:auto;padding:28px 20px 10px;">
        <div style="max-width:720px;margin:0 auto;display:flex;flex-direction:column;gap:22px;">

            @if(empty($messages))
                <div style="text-align:center;padding:60px 16px 20px;">
                    <div style="width:64px;height:64px;background:linear-gradient(135deg,#EFF6FF,#DBEAFE);border-radius:18px;display:flex;align-items:center;justify-content:center;margin:0 auto 18px;border:1px solid #BFDBFE;">
                        <svg width="30" height="30" viewBox="0 0 24 24" fill="none">
                            <path d="M9 3L10.5 7.5L15 9L10.5 10.5L9 15L7.5 10.5L3 9L7.5 7.5L9 3Z" fill="#2563EB"/>
                            <path d="M18 12L19 14.5L21.5 15.5L19 16.5L18 19L17 16.5L14.5 15.5L17 14.5L18 12Z" fill="#93C5FD"/>
                        </svg>
                    </div>
                    <div style="font-size:20px;font-weight:700;color:#0f172a;margin-bottom:6px;">How can I help, {{ explode(' ', auth()->user()?->name ?? 'there')[0] }}?</div>
                    <div style="font-size:12.5px;color:#94a3b8;max-width:380px;margin:0 auto;line-height:1.6;">
                        General-purpose assistant — for booking, product, or customer lookups, use the STAR AI widget on those pages instead.
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;max-width:560px;margin:8px auto 0;width:100%;">
                    <button class="star-chat-suggest" wire:click="$set('input', 'Help me draft a professional email')" onclick="this.closest('[x-data]').__x.$data.focusInput()">✉️ Draft a professional email</button>
                    <button class="star-chat-suggest" wire:click="$set('input', 'Explain this concept simply: ')" onclick="this.closest('[x-data]').__x.$data.focusInput()">💡 Explain a concept simply</button>
                    <button class="star-chat-suggest" wire:click="$set('input', 'Help me brainstorm ideas for ')" onclick="this.closest('[x-data]').__x.$data.focusInput()">🧠 Brainstorm ideas</button>
                    <button class="star-chat-suggest" wire:click="$set('input', 'Summarize the following: ')" onclick="this.closest('[x-data]').__x.$data.focusInput()">📝 Summarize something</button>
                </div>
            @endif

            @foreach($messages as $msg)
                @if($msg['role'] === 'user')
                    <div class="star-chat-msg" style="display:flex;justify-content:flex-end;">
                        <div style="max-width:78%;background:linear-gradient(135deg,#1B3A6B,#2563EB);color:#fff;border-radius:16px 16px 4px 16px;padding:11px 15px;font-size:13.5px;line-height:1.6;white-space:pre-wrap;word-break:break-word;box-shadow:0 2px 10px rgba(37,99,235,.2);">{{ $msg['content'] }}</div>
                    </div>
                @else
                    <div class="star-chat-msg" style="display:flex;gap:11px;align-items:flex-start;">
                        <div style="width:26px;height:26px;border-radius:8px;background:linear-gradient(135deg,#1B3A6B,#2563EB);display:flex;align-items:center;justify-content:center;flex-shrink:0;margin-top:2px;">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none">
                                <path d="M9 3L10.5 7.5L15 9L10.5 10.5L9 15L7.5 10.5L3 9L7.5 7.5L9 3Z" fill="white"/>
                            </svg>
                        </div>
                        <div class="star-chat-md" style="flex:1;min-width:0;font-size:13.5px;color:#1e293b;padding-top:2px;" x-data="{ raw: @js($msg['content']) }" x-html="renderMD(raw)"></div>
                    </div>
                @endif
            @endforeach

            @if($loading)
                <div style="display:flex;gap:11px;align-items:flex-start;">
                    <div style="width:26px;height:26px;border-radius:8px;background:linear-gradient(135deg,#1B3A6B,#2563EB);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none"><path d="M9 3L10.5 7.5L15 9L10.5 10.5L9 15L7.5 10.5L3 9L7.5 7.5L9 3Z" fill="white"/></svg>
                    </div>
                    <div style="display:flex;gap:5px;align-items:center;padding-top:8px;">
                        <span style="width:6px;height:6px;border-radius:50%;background:#93c5fd;display:inline-block;animation:star-chat-dot .9s ease-in-out infinite;"></span>
                        <span style="width:6px;height:6px;border-radius:50%;background:#60a5fa;display:inline-block;animation:star-chat-dot .9s ease-in-out .2s infinite;"></span>
                        <span style="width:6px;height:6px;border-radius:50%;background:#3b82f6;display:inline-block;animation:star-chat-dot .9s ease-in-out .4s infinite;"></span>
                    </div>
                </div>
            @endif

            @if($error)
                <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:12px;padding:12px 15px;font-size:12.5px;color:#b91c1c;display:flex;gap:8px;align-items:flex-start;max-width:600px;">
                    <span style="font-size:15px;flex-shrink:0;">⚠️</span>
                    <span style="line-height:1.5;">{{ $error }}</span>
                </div>
            @endif

        </div>
    </div>

    {{-- Input bar --}}
    <div style="border-top:1px solid #eff0f2;background:#fff;padding:14px 20px 18px;">
        <div style="max-width:720px;margin:0 auto;">
            <div
                style="display:flex;gap:10px;align-items:flex-end;background:#f8fafc;border:1.5px solid #e4e8ed;border-radius:16px;padding:11px 11px 11px 16px;transition:all .15s;"
                onfocusin="this.style.borderColor='#2563EB';this.style.boxShadow='0 0 0 3px rgba(37,99,235,.09)';this.style.background='#fff'"
                onfocusout="this.style.borderColor='#e4e8ed';this.style.boxShadow='none';this.style.background='#f8fafc'"
            >
                <textarea
                    x-ref="chatInput"
                    wire:model.defer="input"
                    @keydown.enter.prevent="if(!$event.shiftKey) send()"
                    @input="autoGrow($el)"
                    placeholder="Message STAR AI… (Enter to send, Shift+Enter for new line)"
                    rows="1"
                    class="star-chat-textarea"
                    style="flex:1;font-size:13.5px;line-height:1.55;max-height:160px;overflow-y:auto;padding:4px 0;"
                ></textarea>
                <button
                    @click="send()"
                    :disabled="loading"
                    :style="`width:36px;height:36px;border-radius:11px;background:${loading ? '#cbd5e1' : '#2563EB'};border:none;cursor:${loading?'not-allowed':'pointer'};display:flex;align-items:center;justify-content:center;flex-shrink:0;transition:all .15s;`"
                    onmouseenter="if(!this.disabled){this.style.background='#1d4ed8';}"
                    onmouseleave="if(!this.disabled){this.style.background='#2563EB';}"
                >
                    <svg x-show="!loading" width="15" height="15" fill="none" stroke="white" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M12 5l7 7-7 7"/></svg>
                    <svg x-show="loading" width="15" height="15" viewBox="0 0 24 24" fill="none" style="animation:star-chat-spin .8s linear infinite;"><circle cx="12" cy="12" r="10" stroke="white" stroke-width="3" stroke-dasharray="32" stroke-dashoffset="12" stroke-linecap="round"/></svg>
                </button>
            </div>
            <div style="text-align:center;margin-top:8px;">
                <span style="font-size:9.5px;color:#c8cdd5;">STAR AI can make mistakes. Verify important information.</span>
            </div>
        </div>
    </div>
</div>

</div>{{-- end root --}}

{{-- Markdown rendering (marked.js + DOMPurify) — loaded once --}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/marked/9.1.6/marked.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/dompurify/3.0.6/purify.min.js"></script>
<script>
    if (window.marked) {
        marked.setOptions({ breaks: true, gfm: true });
    }
    window.renderMD = function (text) {
        if (!text) return '';
        try {
            const html = window.marked ? marked.parse(text) : text.replace(/\n/g, '<br>');
            return window.DOMPurify ? DOMPurify.sanitize(html) : html;
        } catch (e) {
            return text;
        }
    };

    function starChatPage() {
        return {
            sidebarOpen: false,
            loading: @entangle('loading'),

            init() {
                this.$nextTick(() => this.scrollBottom());
                window.addEventListener('chat-scroll-bottom', () => this.$nextTick(() => this.scrollBottom()));
                this.focusInput();
            },

            send() {
                if (this.loading) return;
                @this.call('sendMessage');
                this.$nextTick(() => {
                    this.scrollBottom();
                    const ta = this.$refs.chatInput;
                    if (ta) { ta.style.height = 'auto'; }
                });
            },

            scrollBottom() {
                const el = document.getElementById('star-chat-messages');
                if (el) el.scrollTop = el.scrollHeight;
            },

            autoGrow(el) {
                el.style.height = 'auto';
                el.style.height = Math.min(el.scrollHeight, 160) + 'px';
            },

            focusInput() {
                this.$nextTick(() => {
                    if (this.$refs.chatInput) this.$refs.chatInput.focus();
                });
            },
        };
    }
</script> -->
