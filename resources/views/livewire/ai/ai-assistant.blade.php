<div>
{{--
    STAR AI Assistant v3
    ────────────────────
    • Chat history persisted in localStorage — survives page navigation
    • Messages restored on mount via Alpine → Livewire restoreMessages()
    • Modern glass-morphism panel, smooth animations, fast rendering
    • No heavy CSS frameworks — all inline for zero-flash load
--}}

{{-- ── Floating trigger button ──────────────────────────────────────── --}}
<div
    id="star-ai-root"
    x-data="starAI()"
    x-init="init()"
    @keydown.escape.window="showClearModal ? cancelClear() : closePanel()"
>

{{-- Pulse ring (hidden when open) --}}
<div
    x-show="!open"
    x-transition:enter="transition ease-out duration-300"
    style="position:fixed;bottom:24px;right:24px;z-index:8997;width:54px;height:54px;border-radius:50%;border:2px solid rgba(37,99,235,.35);pointer-events:none;"
    :style="'position:fixed;bottom:24px;right:24px;z-index:8997;width:54px;height:54px;border-radius:50%;border:2px solid rgba(37,99,235,.35);pointer-events:none;animation:star-pulse 2.8s ease-out infinite;'">
</div>

{{-- Trigger button --}}
<button
    @click.stop="open ? closePanel() : openPanel()"
    title="STAR AI Assistant"
    :style="`
        position:fixed;bottom:24px;right:24px;z-index:9000;
        width:54px;height:54px;border-radius:50%;
        background:linear-gradient(145deg,#1B3A6B 0%,#2563EB 100%);
        border:none;cursor:pointer;
        box-shadow:0 4px 20px rgba(37,99,235,.5),0 0 0 3px rgba(37,99,235,.12);
        display:flex;align-items:center;justify-content:center;
        transition:transform .25s cubic-bezier(.34,1.56,.64,1),box-shadow .2s;
        transform:${open ? 'scale(0.92)' : 'scale(1)'};
    `"
    @mouseenter="$el.style.transform='scale(1.1)';$el.style.boxShadow='0 8px 32px rgba(37,99,235,.6),0 0 0 4px rgba(37,99,235,.18)'"
    @mouseleave="$el.style.transform=open?'scale(0.92)':'scale(1)';$el.style.boxShadow='0 4px 20px rgba(37,99,235,.5),0 0 0 3px rgba(37,99,235,.12)'"
>
    {{-- X icon when open --}}
    <svg x-show="open" width="18" height="18" fill="none" stroke="white" stroke-width="2.5" viewBox="0 0 24 24" style="flex-shrink:0;">
        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
    </svg>
    {{-- Sparkle icon when closed --}}
    <svg x-show="!open" width="22" height="22" viewBox="0 0 24 24" fill="none" style="flex-shrink:0;">
        <path d="M9 3L10.5 7.5L15 9L10.5 10.5L9 15L7.5 10.5L3 9L7.5 7.5L9 3Z" fill="white"/>
        <path d="M18 12L19 14.5L21.5 15.5L19 16.5L18 19L17 16.5L14.5 15.5L17 14.5L18 12Z" fill="rgba(255,255,255,0.65)"/>
    </svg>

    {{-- Unread badge --}}
    <span
        x-show="unreadCount > 0 && !open"
        x-text="unreadCount"
        style="position:absolute;top:-2px;right:-2px;background:#ef4444;color:white;font-size:9px;font-weight:700;min-width:17px;height:17px;border-radius:999px;display:flex;align-items:center;justify-content:center;border:2px solid white;padding:0 3px;line-height:1;">
    </span>
</button>

{{-- ── Chat panel ──────────────────────────────────────────────────── --}}
<div
    id="star-ai-panel"
    x-show="open"
    @click.outside="if(open && !showClearModal) closePanel()"
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0 translate-y-2 scale-95"
    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0 scale-95"
    style="
        position:fixed;
        right:24px;
        bottom:90px;
        z-index:8999;
        width:min(420px, calc(100vw - 32px));
        max-height:calc(100vh - 110px);
        max-height:calc(100dvh - 110px);
        background:#fff;
        border-radius:20px;
        box-shadow:0 24px 64px rgba(15,23,42,.18),0 0 0 1px rgba(15,23,42,.06);
        display:flex;
        flex-direction:column;
        overflow:hidden;
    "
>

<style>
@keyframes star-pulse {
    0%   { transform:scale(1);   opacity:.7; }
    70%  { transform:scale(1.7); opacity:0;  }
    100% { transform:scale(1.7); opacity:0;  }
}
@keyframes star-dot {
    0%,100% { transform:translateY(0);   opacity:.4; }
    50%      { transform:translateY(-4px); opacity:1;  }
}
@keyframes star-spin { to { transform:rotate(360deg); } }
@keyframes star-fadein {
    from { opacity:0; transform:translateY(6px); }
    to   { opacity:1; transform:translateY(0);   }
}
.star-msg-user {
    background:linear-gradient(135deg,#1B3A6B,#2563EB);
    color:#fff;
    border-radius:18px 18px 4px 18px;
    box-shadow:0 2px 10px rgba(37,99,235,.22);
    animation:star-fadein .2s ease;
}
.star-msg-bot {
    background:#f8fafc;
    color:#1e293b;
    border-radius:18px 18px 18px 4px;
    border:1px solid #e8ecf0;
    animation:star-fadein .2s ease;
}
.star-quick-btn {
    text-align:left;
    background:#fff;
    border:1px solid #e8ecf0;
    border-radius:11px;
    padding:9px 13px;
    font-size:11.5px;
    color:#334155;
    cursor:pointer;
    transition:all .15s;
    display:flex;
    align-items:center;
    gap:9px;
    font-family:inherit;
    width:100%;
}
.star-quick-btn:hover {
    background:#eff6ff;
    border-color:#93c5fd;
    color:#1d4ed8;
    transform:translateX(2px);
}
.star-action-card {
    background:#fff;
    border:1px solid #e8ecf0;
    border-radius:11px;
    padding:10px 13px;
    margin-top:8px;
    display:flex;
    align-items:center;
    gap:10px;
    transition:box-shadow .15s;
}
.star-action-card:hover { box-shadow:0 2px 8px rgba(0,0,0,.07); }
.star-action-btn {
    display:inline-flex;
    align-items:center;
    gap:4px;
    padding:5px 11px;
    border-radius:7px;
    font-size:11px;
    font-weight:600;
    border:none;
    cursor:pointer;
    transition:all .15s;
    text-decoration:none;
    white-space:nowrap;
}
.star-btn-primary { background:#2563EB;color:#fff; }
.star-btn-primary:hover { background:#1d4ed8;transform:translateY(-1px); }
.star-btn-success { background:#16a34a;color:#fff; }
.star-btn-success:hover { background:#15803d;transform:translateY(-1px); }
.star-btn-outline { background:#f8fafc;color:#374151;border:1px solid #dde1e7; }
.star-btn-outline:hover { background:#f1f5f9; }
.star-insight-chip {
    display:inline-flex;align-items:center;gap:4px;
    border-radius:7px;padding:4px 9px;font-size:10.5px;font-weight:600;
}
.star-chip-info { background:#eff6ff;border:1px solid #bfdbfe;color:#1e40af; }
.star-chip-good { background:#f0fdf4;border:1px solid #bbf7d0;color:#15803d; }
.star-chip-warn { background:#fefce8;border:1px solid #fde68a;color:#92400e; }
#star-ai-messages::-webkit-scrollbar { width:4px; }
#star-ai-messages::-webkit-scrollbar-track { background:transparent; }
#star-ai-messages::-webkit-scrollbar-thumb { background:#e2e8f0;border-radius:4px; }
.star-ai-textarea { border:none;background:transparent;resize:none;outline:none;font-family:inherit;color:#0f172a; }

/* True responsive layout: the panel SHRINKS when the chat is short,
   and only the message list scrolls when the chat is long. */
#star-ai-panel { box-sizing:border-box; height:auto !important; }
#star-ai-panel * { box-sizing:border-box; }
#star-ai-messages {
    flex:0 1 auto !important;
    height:auto !important;
    min-height:0 !important;
    max-height:min(430px, calc(100vh - 255px)) !important;
    max-height:min(430px, calc(100dvh - 255px)) !important;
    overflow-y:auto !important;
    -webkit-overflow-scrolling:touch;
    overscroll-behavior:contain;
}
.star-ai-header {
    min-height:64px;
}
.star-ai-inputbar {
    flex:0 0 auto !important;
}
.star-msg-user,
.star-msg-bot {
    overflow-wrap:anywhere;
}
@media (max-width: 640px) {
    #star-ai-panel {
        left:12px !important;
        right:12px !important;
        bottom:76px !important;
        width:auto !important;
        height:auto !important;
        max-height:calc(100vh - 96px) !important;
        max-height:calc(100dvh - 96px) !important;
        border-radius:18px !important;
    }
    .star-ai-header {
        min-height:64px !important;
        padding:12px 14px !important;
        gap:9px !important;
    }
    #star-ai-messages {
        padding:12px !important;
        gap:9px !important;
        max-height:calc(100vh - 235px) !important;
        max-height:calc(100dvh - 235px) !important;
    }
    .star-msg-user,
    .star-msg-bot {
        max-width:92% !important;
        font-size:12px !important;
        line-height:1.55 !important;
    }
    .star-action-card {
        flex-wrap:wrap !important;
        align-items:flex-start !important;
    }
    .star-action-card > div:last-child {
        width:100% !important;
        justify-content:flex-end !important;
    }
}
@media (max-width: 420px) {
    #star-ai-panel {
        left:0 !important;
        right:0 !important;
        bottom:68px !important;
        width:100vw !important;
        height:auto !important;
        max-height:calc(100vh - 68px) !important;
        max-height:calc(100dvh - 68px) !important;
        border-radius:18px 18px 0 0 !important;
    }
    .star-ai-header > span {
        display:none !important;
    }
    .star-ai-header button {
        padding:5px 8px !important;
    }
    .star-ai-inputbar {
        padding:10px !important;
    }
    #star-input-wrap textarea {
        font-size:16px !important; /* prevents iOS zoom */
    }
}

</style>

{{-- Header --}}
<div class="star-ai-header" style="background:linear-gradient(135deg,#0f2352 0%,#1B3A6B 45%,#2563EB 100%);padding:14px 16px;display:flex;align-items:center;gap:11px;flex-shrink:0;position:relative;overflow:hidden;">
    {{-- Decorative blobs --}}
    <div style="position:absolute;top:-20px;right:-20px;width:80px;height:80px;background:rgba(255,255,255,.05);border-radius:50%;pointer-events:none;"></div>
    <div style="position:absolute;bottom:-30px;left:30%;width:100px;height:100px;background:rgba(255,255,255,.04);border-radius:50%;pointer-events:none;"></div>

    <div style="width:38px;height:38px;background:rgba(255,255,255,.13);backdrop-filter:blur(8px);border-radius:11px;display:flex;align-items:center;justify-content:center;flex-shrink:0;border:1px solid rgba(255,255,255,.18);">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
            <path d="M9 3L10.5 7.5L15 9L10.5 10.5L9 15L7.5 10.5L3 9L7.5 7.5L9 3Z" fill="white"/>
            <path d="M18 12L19 14.5L21.5 15.5L19 16.5L18 19L17 16.5L14.5 15.5L17 14.5L18 12Z" fill="rgba(255,255,255,0.6)"/>
        </svg>
    </div>

    <div style="flex:1;min-width:0;">
        <div style="color:white;font-size:14px;font-weight:700;letter-spacing:-.01em;line-height:1.1;">STAR AI</div>
        <div style="display:flex;align-items:center;gap:5px;margin-top:3px;">
            <span style="width:6px;height:6px;background:#4ade80;border-radius:50%;box-shadow:0 0 6px #4ade80;flex-shrink:0;"></span>
            <span style="color:rgba(255,255,255,.65);font-size:10px;letter-spacing:.02em;">Powered by AI · Always here</span>
        </div>
    </div>

    {{-- Message count badge --}}
    <span
        x-show="localMessages.length > 0"
        x-text="localMessages.length + ' msg' + (localMessages.length !== 1 ? 's' : '')"
        style="background:rgba(255,255,255,.12);color:rgba(255,255,255,.7);font-size:9.5px;font-weight:600;padding:3px 8px;border-radius:999px;border:1px solid rgba(255,255,255,.15);">
    </span>

    {{-- Clear button --}}
    <button
        @click="clearAll()"
        x-show="localMessages.length > 0"
        style="background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.18);border-radius:7px;padding:5px 10px;color:rgba(255,255,255,.8);font-size:10.5px;font-weight:500;cursor:pointer;transition:all .15s;white-space:nowrap;"
        @mouseenter="$el.style.background='rgba(255,255,255,.18)'"
        @mouseleave="$el.style.background='rgba(255,255,255,.1)'"
    >Clear</button>

    {{-- Close / minimize button --}}
    <button
        type="button"
        title="Minimize STAR AI"
        @click.stop="closePanel()"
        style="width:32px;height:32px;border:none;border-radius:10px;background:rgba(255,255,255,.16);color:#fff;font-size:20px;font-weight:800;line-height:1;display:flex;align-items:center;justify-content:center;cursor:pointer;box-shadow:inset 0 0 0 1px rgba(255,255,255,.14);transition:all .15s;flex-shrink:0;"
        @mouseenter="$el.style.background='rgba(255,255,255,.24)'"
        @mouseleave="$el.style.background='rgba(255,255,255,.16)'"
    >×</button>
</div>

{{-- Messages area — renders from localMessages (JS), not from PHP $messages --}}
<div
    id="star-ai-messages"
    style="flex:0 1 auto;min-height:0;max-height:min(430px, calc(100vh - 255px));max-height:min(430px, calc(100dvh - 255px));overflow-y:auto;-webkit-overflow-scrolling:touch;overscroll-behavior:contain;padding:16px 14px;display:flex;flex-direction:column;gap:10px;background:#fafbfd;"
>

    {{-- Empty / Welcome state --}}
    <template x-if="localMessages.length === 0">
        <div>
            <div style="text-align:center;padding:18px 8px 14px;">
                <div style="width:56px;height:56px;background:linear-gradient(135deg,#EFF6FF,#DBEAFE);border-radius:16px;display:flex;align-items:center;justify-content:center;margin:0 auto 12px;border:1px solid #BFDBFE;">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none">
                        <path d="M9 3L10.5 7.5L15 9L10.5 10.5L9 15L7.5 10.5L3 9L7.5 7.5L9 3Z" fill="#2563EB"/>
                        <path d="M18 12L19 14.5L21.5 15.5L19 16.5L18 19L17 16.5L14.5 15.5L17 14.5L18 12Z" fill="#93C5FD"/>
                    </svg>
                </div>
                <div style="font-size:15px;font-weight:700;color:#0f172a;margin-bottom:5px;">Hi {{ auth()->user()?->name ?? 'there' }}! 👋</div>
                <div style="font-size:11.5px;color:#64748b;line-height:1.65;max-width:290px;margin:0 auto;">
                    I can open bookings, print Sales Orders &amp; DRs, look up products, prices, customers &amp; discounts, flag master-data that needs attention, and answer questions — and I <strong>remember our chat</strong> as you move between pages.
                </div>
            </div>

            <div style="display:flex;align-items:center;gap:8px;margin:2px 0 10px;">
                <div style="flex:1;height:1px;background:#eff0f2;"></div>
                <span style="font-size:9.5px;color:#b0b8c4;font-weight:600;letter-spacing:.06em;text-transform:uppercase;">Quick actions</span>
                <div style="flex:1;height:1px;background:#eff0f2;"></div>
            </div>

            <div style="display:flex;flex-direction:column;gap:5px;">
                <template x-for="item in quickItems" :key="item.text">
                    <button class="star-quick-btn" @click="sendQuick(item.text)">
                        <span style="font-size:15px;flex-shrink:0;" x-text="item.icon"></span>
                        <span x-text="item.text"></span>
                    </button>
                </template>
            </div>
        </div>
    </template>

    {{-- Rendered messages from JS localMessages array --}}
    <template x-for="(msg, idx) in localMessages" :key="idx">
        <div :style="`display:flex;flex-direction:column;gap:3px;align-items:${msg.role==='user'?'flex-end':'flex-start'};`">

            {{-- Role label --}}
            <span style="font-size:9.5px;font-weight:600;color:#b0b8c4;letter-spacing:.05em;padding:0 5px;text-transform:uppercase;"
                  x-text="msg.role==='user' ? 'You' : 'STAR AI'">
            </span>

            {{-- User bubble --}}
            <template x-if="msg.role==='user'">
                <div class="star-msg-user" style="max-width:86%;padding:10px 14px;font-size:12.5px;line-height:1.6;white-space:pre-wrap;word-break:break-word;"
                     x-text="msg.content">
                </div>
            </template>

            {{-- Assistant bubble — plain --}}
            <template x-if="msg.role==='assistant' && !msg.actions && !msg.insights">
                <div class="star-msg-bot" style="max-width:94%;padding:11px 14px;font-size:12.5px;line-height:1.65;white-space:pre-wrap;word-break:break-word;"
                     x-html="formatContent(msg.content)">
                </div>
            </template>

            {{-- Assistant bubble — with action cards --}}
            <template x-if="msg.role==='assistant' && msg.actions">
                <div class="star-msg-bot" style="max-width:94%;padding:11px 14px;font-size:12.5px;line-height:1.65;">
                    <div style="white-space:pre-wrap;word-break:break-word;margin-bottom:4px;" x-html="formatContent(msg.content)"></div>
                    <template x-for="(action, ai) in msg.actions" :key="ai">
                        <div class="star-action-card">
                            <span x-text="action.icon || '📄'" style="font-size:18px;flex-shrink:0;"></span>
                            <div style="flex:1;min-width:0;">
                                <div style="font-size:11.5px;font-weight:600;color:#0f172a;margin-bottom:1px;" x-text="action.label"></div>
                                <div x-show="action.meta" style="font-size:10px;color:#64748b;" x-text="action.meta"></div>
                            </div>
                            <div style="display:flex;gap:5px;flex-shrink:0;">
                                <a x-show="action.view_url" :href="action.view_url" class="star-action-btn star-btn-outline">Open</a>
                                <a x-show="action.print_url" :href="action.print_url" target="_blank" class="star-action-btn star-btn-primary">Print SO</a>
                                <a x-show="action.dr_url" :href="action.dr_url" target="_blank" class="star-action-btn star-btn-success">Print DR</a>
                                <a x-show="action.download_url" :href="action.download_url" target="_blank" class="star-action-btn star-btn-success">Download Excel</a>
                            </div>
                        </div>
                    </template>
                </div>
            </template>

            {{-- Assistant bubble — with insight chips --}}
            <template x-if="msg.role==='assistant' && msg.insights">
                <div class="star-msg-bot" style="max-width:94%;padding:11px 14px;font-size:12.5px;line-height:1.65;">
                    <div style="white-space:pre-wrap;word-break:break-word;margin-bottom:10px;" x-html="formatContent(msg.content)"></div>
                    <div style="display:flex;flex-wrap:wrap;gap:5px;margin-bottom:9px;">
                        <template x-for="(chip, ci) in msg.insights" :key="ci">
                            <span :class="`star-insight-chip star-chip-${chip.type||'info'}`">
                                <span x-text="chip.icon"></span>
                                <span x-text="chip.label"></span>
                            </span>
                        </template>
                    </div>
                    <template x-if="msg.insight_link">
                        <a :href="msg.insight_link.url" class="star-action-btn star-btn-primary" style="font-size:11px;" x-text="msg.insight_link.label"></a>
                    </template>
                </div>
            </template>
        </div>
    </template>

    {{-- Typing indicator --}}
    <div x-show="isLoading" style="display:flex;flex-direction:column;gap:3px;align-items:flex-start;">
        <span style="font-size:9.5px;font-weight:600;color:#b0b8c4;letter-spacing:.05em;padding:0 5px;text-transform:uppercase;">STAR AI</span>
        <div class="star-msg-bot" style="padding:13px 17px;">
            <div style="display:flex;gap:5px;align-items:center;">
                <span style="width:7px;height:7px;border-radius:50%;background:#93c5fd;display:inline-block;animation:star-dot .9s ease-in-out infinite;"></span>
                <span style="width:7px;height:7px;border-radius:50%;background:#60a5fa;display:inline-block;animation:star-dot .9s ease-in-out .2s infinite;"></span>
                <span style="width:7px;height:7px;border-radius:50%;background:#3b82f6;display:inline-block;animation:star-dot .9s ease-in-out .4s infinite;"></span>
            </div>
        </div>
    </div>

    {{-- Error message --}}
    <div x-show="errorMsg" style="background:#fef2f2;border:1px solid #fecaca;border-radius:11px;padding:10px 13px;font-size:11.5px;color:#b91c1c;display:flex;gap:8px;align-items:flex-start;">
        <span style="font-size:15px;flex-shrink:0;">⚠️</span>
        <span x-text="errorMsg" style="line-height:1.5;"></span>
    </div>
</div>

{{-- Input bar --}}
<div class="star-ai-inputbar" style="border-top:1px solid #eff0f2;padding:12px;flex-shrink:0;background:#fff;">
    <div
        id="star-input-wrap"
        style="display:flex;gap:8px;align-items:flex-end;background:#f8fafc;border:1.5px solid #e4e8ed;border-radius:13px;padding:9px 9px 9px 13px;transition:all .15s;"
        onfocusin="this.style.borderColor='#2563EB';this.style.boxShadow='0 0 0 3px rgba(37,99,235,.09)';this.style.background='#fff'"
        onfocusout="this.style.borderColor='#e4e8ed';this.style.boxShadow='none';this.style.background='#f8fafc'"
    >
        <textarea
            x-model="inputText"
            @keydown.enter.prevent="if(!$event.shiftKey) sendMessage()"
            @input="autoGrow($el)"
            placeholder="Ask anything… (Enter to send, Shift+Enter for new line)"
            rows="1"
            class="star-ai-textarea"
            style="flex:1;font-size:12.5px;line-height:1.5;max-height:90px;overflow-y:auto;padding:2px 0;"
        ></textarea>
        <button
            @click="sendMessage()"
            :disabled="isLoading"
            :style="`
                width:33px;height:33px;border-radius:9px;
                background:${isLoading ? '#cbd5e1' : '#2563EB'};
                border:none;cursor:${isLoading ? 'not-allowed' : 'pointer'};
                display:flex;align-items:center;justify-content:center;
                flex-shrink:0;transition:all .15s;
            `"
            @mouseenter="if(!isLoading) $el.style.background='#1d4ed8';if(!isLoading) $el.style.transform='scale(1.05)'"
            @mouseleave="if(!isLoading) $el.style.background='#2563EB';$el.style.transform='scale(1)'"
        >
            <svg x-show="!isLoading" width="14" height="14" fill="none" stroke="white" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M12 5l7 7-7 7"/>
            </svg>
            <svg x-show="isLoading" width="14" height="14" viewBox="0 0 24 24" fill="none" style="animation:star-spin .8s linear infinite;">
                <circle cx="12" cy="12" r="10" stroke="white" stroke-width="3" stroke-dasharray="32" stroke-dashoffset="12" stroke-linecap="round"/>
            </svg>
        </button>
    </div>
    <div style="text-align:center;margin-top:7px;">
        <span style="font-size:9px;color:#c8cdd5;letter-spacing:.03em;">STAR AI · Co Ban Kiat Hardware · Chat persists across pages</span>
    </div>
</div>

</div>{{-- end panel --}}

{{-- Modern clear-chat confirmation modal — teleported to <body> so it is always centered --}}
<template x-teleport="body">
    <div
        x-show="showClearModal"
        x-transition.opacity.duration.160ms
        x-cloak
        @click.self="cancelClear()"
        @keydown.escape.window="cancelClear()"
        style="position:fixed;inset:0;z-index:999999;background:rgba(15,23,42,.58);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);display:flex;align-items:center;justify-content:center;padding:18px;margin:0;"
    >
        <div
            x-show="showClearModal"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95 translate-y-2"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-in duration-120"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            style="width:min(420px,100%);max-width:420px;background:#fff;border-radius:22px;box-shadow:0 28px 90px rgba(15,23,42,.32),0 0 0 1px rgba(15,23,42,.06);overflow:hidden;position:relative;margin:auto;"
        >
            <div style="padding:28px 24px 20px;text-align:center;">
                <div style="width:64px;height:64px;margin:0 auto 16px;border-radius:50%;background:linear-gradient(135deg,#FEF2F2,#FFF7ED);border:2px solid #FECACA;display:flex;align-items:center;justify-content:center;box-shadow:0 8px 24px rgba(220,38,38,.12);">
                    <svg width="32" height="32" fill="none" stroke="#DC2626" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3m-8 0h10"/>
                    </svg>
                </div>

                <h3 style="font-size:19px;font-weight:800;color:#0f172a;letter-spacing:-.02em;margin:0 0 6px;">Clear chat history?</h3>
                <p style="font-size:13px;color:#64748b;line-height:1.6;margin:0 auto;max-width:300px;">
                    This will permanently delete <strong x-text="localMessages.length"></strong> saved message<span x-show="localMessages.length !== 1">s</span> from this conversation.
                </p>
                <p style="font-size:11.5px;color:#94a3b8;line-height:1.5;margin:8px auto 0;max-width:300px;font-style:italic;">
                    This action cannot be undone
                </p>
            </div>

            <div style="padding:14px 20px 20px;background:#fafbfd;border-top:1px solid #eef2f7;display:flex;gap:12px;justify-content:center;">
                <button
                    type="button"
                    @click="cancelClear()"
                    style="flex:1;padding:12px 16px;border-radius:12px;border:1.5px solid #e2e8f0;background:#fff;color:#475569;font-size:13px;font-weight:700;cursor:pointer;font-family:inherit;transition:all .15s;max-width:160px;"
                    @mouseenter="$el.style.background='#f1f5f9';$el.style.borderColor='#cbd5e1'"
                    @mouseleave="$el.style.background='#fff';$el.style.borderColor='#e2e8f0'"
                >Cancel</button>
                <button
                    type="button"
                    @click="confirmClear()"
                    style="flex:1;padding:12px 16px;border-radius:12px;border:none;background:linear-gradient(135deg,#DC2626,#B91C1C);color:#fff;font-size:13px;font-weight:800;cursor:pointer;font-family:inherit;box-shadow:0 8px 24px rgba(220,38,38,.24);transition:all .15s;max-width:160px;"
                    @mouseenter="$el.style.transform='translateY(-2px)';$el.style.boxShadow='0 12px 28px rgba(220,38,38,.35)'"
                    @mouseleave="$el.style.transform='translateY(0)';$el.style.boxShadow='0 8px 24px rgba(220,38,38,.24)'"
                >Clear All</button>
            </div>
        </div>
    </div>
</template>

</div>{{-- end x-data root --}}

{{-- ── Alpine component ─────────────────────────────────────────────── --}}
<script>
function starAI() {
    const STORAGE_KEY = 'star_ai_messages_v3';
    const MAX_STORED  = 60; // keep last 60 messages in localStorage

    return {
        open:          false,
        isLoading:     false,
        inputText:     '',
        errorMsg:      '',
        unreadCount:   0,
        localMessages: [],
        showClearModal: false,

        quickItems: [
            { icon: '📋', text: 'How many open picklists are there today?' },
            { icon: '💰', text: 'Show me revenue insights for this month'  },
            { icon: '📦', text: 'Generate a booking summary report'         },
            { icon: '📊', text: 'Download booking Excel report for this month' },
            { icon: '🔧', text: 'Show master data maintenance overview'    },
            { icon: '🔍', text: 'Find booking SO20260622000002'                },
            { icon: '🏷️', text: 'What is the difference between GT-20 and NM-70?' },
        ],

        init() {
            // ── Restore messages from localStorage on every page load ──
            this.loadFromStorage();

            // ── Livewire event listeners ──
            window.addEventListener('ai-save-messages', e => {
                // Livewire sends back updated messages after AI responds
                if (e.detail && e.detail.messages) {
                    this.localMessages = e.detail.messages;
                    this.saveToStorage();
                    this.$nextTick(() => this.scrollBottom());
                }
            });

            window.addEventListener('ai-clear-storage', () => {
                localStorage.removeItem(STORAGE_KEY);
                this.localMessages = [];
                this.unreadCount   = 0;
            });

            window.addEventListener('ai-scroll-bottom', () => {
                this.$nextTick(() => this.scrollBottom());
            });
        },

        loadFromStorage() {
            try {
                const raw = localStorage.getItem(STORAGE_KEY);
                if (raw) {
                    const parsed = JSON.parse(raw);
                    if (Array.isArray(parsed) && parsed.length > 0) {
                        this.localMessages = parsed;
                    }
                }
            } catch(e) {
                console.warn('STAR AI: Failed to restore chat history', e);
                localStorage.removeItem(STORAGE_KEY);
            }
        },

        saveToStorage() {
            try {
                // Keep only the last MAX_STORED messages to avoid bloating storage
                const toSave = this.localMessages.slice(-MAX_STORED);
                localStorage.setItem(STORAGE_KEY, JSON.stringify(toSave));
            } catch(e) {
                console.warn('STAR AI: Failed to save chat history', e);
            }
        },

        openPanel() {
            this.open = true;
            this.unreadCount = 0;
            this.errorMsg = '';
            this.$nextTick(() => {
                this.scrollBottom();
                const ta = this.$el.querySelector('textarea');
                if (ta) ta.focus();
            });
        },

        closePanel() {
            this.open = false;
            this.errorMsg = '';
        },

        togglePanel(force = null) {
            if (force === true) return this.openPanel();
            if (force === false) return this.closePanel();
            return this.open ? this.closePanel() : this.openPanel();
        },

        clearAll() {
            this.showClearModal = true;
        },

        cancelClear() {
            this.showClearModal = false;
        },

        confirmClear() {
            this.showClearModal = false;
            @this.call('clearChat');
            // ai-clear-storage event will reset localMessages
        },

        sendQuick(text) {
            this.inputText = text;
            this.sendMessage();
        },

        sendMessage() {
            const text = this.inputText.trim();
            if (!text || this.isLoading) return;

            // Send history only when the assistant is actually used. Previously
            // every page load made a background Livewire request just to restore
            // chat history, competing with the user's first interaction.
            const contextMessages = this.localMessages.slice(-12);

            this.errorMsg  = '';
            this.inputText = '';
            this.isLoading = true;

            // Optimistically add user message to local UI immediately (no flash)
            this.localMessages.push({ role: 'user', content: text });
            this.saveToStorage();
            this.$nextTick(() => this.scrollBottom());

            // Reset textarea height
            const ta = this.$el.querySelector('textarea');
            if (ta) { ta.style.height = 'auto'; }

            // Send the prompt and context in one request instead of a separate
            // property update followed by the action request.
            @this.call('sendMessage', text, contextMessages).then(() => {
                this.isLoading = false;
                // If the panel is closed, increment unread badge
                if (!this.open) this.unreadCount++;
            }).catch(() => {
                this.isLoading = false;
                this.errorMsg  = 'Connection error. Please try again.';
                // Remove the optimistic user message
                this.localMessages.pop();
                this.saveToStorage();
            });
        },

        scrollBottom() {
            const el = document.getElementById('star-ai-messages');
            if (el) el.scrollTop = el.scrollHeight;
        },

        autoGrow(el) {
            el.style.height = 'auto';
            el.style.height = Math.min(el.scrollHeight, 90) + 'px';
        },

        // Render **bold** markdown and newlines
        formatContent(text) {
            if (!text) return '';
            return text
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
                .replace(/\n/g, '<br>');
        },
    };
}
</script>

</div>
