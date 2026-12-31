@php
    $tz = 'Asia/Dhaka';
    $initials = fn ($name) => mb_strtoupper(collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('')) ?: '?';
@endphp
<x-filament-panels::page>
    <style>
        .lc { --lc-accent: #4f46e5; --lc-accent2: #7c3aed; --lc-line: rgba(148,163,184,.25); display: flex; flex-direction: column; gap: 1rem; }
        .lc-card { background: #fff; border: 1px solid var(--lc-line); border-radius: 1rem; box-shadow: 0 1px 2px rgba(15,23,42,.04); }
        .dark .lc-card { background: rgba(255,255,255,.03); border-color: rgba(255,255,255,.1); }
        .lc-top { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem; padding: .9rem 1rem; }
        .lc-switch { display: inline-flex; align-items: center; gap: .65rem; border: 0; cursor: pointer; padding: .5rem .9rem .5rem .55rem; border-radius: 999px; font-weight: 700; font-size: .85rem; transition: all .15s; }
        .lc-switch.on { background: #dcfce7; color: #166534; }
        .lc-switch.off { background: #f1f5f9; color: #475569; }
        .dark .lc-switch.on { background: rgba(34,197,94,.15); color: #86efac; }
        .dark .lc-switch.off { background: rgba(255,255,255,.06); color: #cbd5e1; }
        .lc-knob { width: 2.4rem; height: 1.35rem; border-radius: 999px; position: relative; transition: background .15s; }
        .on .lc-knob { background: #16a34a; } .off .lc-knob { background: #94a3b8; }
        .lc-knob::after { content: ""; position: absolute; top: .18rem; width: 1rem; height: 1rem; border-radius: 999px; background: #fff; transition: left .15s; box-shadow: 0 1px 2px rgba(0,0,0,.2); }
        .on .lc-knob::after { left: 1.22rem; } .off .lc-knob::after { left: .18rem; }
        .lc-stat { display: inline-flex; align-items: baseline; gap: .35rem; padding: .45rem .8rem; border-radius: .75rem; background: rgba(148,163,184,.1); font-size: .8rem; color: #64748b; }
        .lc-stat b { font-size: 1.05rem; color: #0f172a; } .dark .lc-stat b { color: #f8fafc; }
        .lc-stat.hot { background: #fee2e2; color: #b91c1c; } .lc-stat.hot b { color: #b91c1c; }
        .lc-btn { border: 0; cursor: pointer; border-radius: .7rem; padding: .55rem .95rem; font-size: .82rem; font-weight: 700; display: inline-flex; align-items: center; gap: .4rem; transition: transform .1s, opacity .15s; }
        .lc-btn:active { transform: scale(.97); } .lc-btn:disabled { opacity: .45; cursor: not-allowed; }
        .lc-btn.primary { background: linear-gradient(135deg, var(--lc-accent), var(--lc-accent2)); color: #fff; box-shadow: 0 6px 16px -6px rgba(79,70,229,.6); }
        .lc-btn.green { background: #16a34a; color: #fff; }
        .lc-btn.ghost { background: rgba(148,163,184,.14); color: #334155; } .dark .lc-btn.ghost { color: #e2e8f0; }
        .lc-btn.danger { background: #fee2e2; color: #b91c1c; } .dark .lc-btn.danger { background: rgba(239,68,68,.15); color: #fca5a5; }

        .lc-grid { display: grid; grid-template-columns: 1fr; gap: 1rem; }
        @media (min-width: 1024px) { .lc-grid { grid-template-columns: 330px 1fr; } }
        .lc-side { display: flex; flex-direction: column; max-height: 72vh; overflow: hidden; }
        .lc-search { padding: .8rem; border-bottom: 1px solid var(--lc-line); }
        .lc-input { width: 100%; border: 1px solid var(--lc-line); border-radius: .7rem; padding: .55rem .75rem; font-size: .85rem; background: transparent; outline: none; }
        .lc-input:focus { border-color: var(--lc-accent); box-shadow: 0 0 0 3px rgba(79,70,229,.15); }
        .lc-list { overflow-y: auto; flex: 1; padding: .35rem; }
        .lc-group { padding: .7rem .6rem .3rem; font-size: .68rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #94a3b8; display: flex; justify-content: space-between; }
        .lc-item { width: 100%; text-align: left; display: flex; gap: .65rem; align-items: center; padding: .6rem; border-radius: .8rem; border: 0; background: transparent; cursor: pointer; transition: background .12s; }
        .lc-item:hover { background: rgba(148,163,184,.1); }
        .lc-item.sel { background: rgba(79,70,229,.1); box-shadow: inset 3px 0 0 var(--lc-accent); }
        .lc-av { flex: none; width: 2.4rem; height: 2.4rem; border-radius: 999px; display: grid; place-items: center; font-size: .8rem; font-weight: 800; color: #fff; background: linear-gradient(135deg, #6366f1, #a855f7); position: relative; }
        .lc-av.big { width: 2.9rem; height: 2.9rem; font-size: .95rem; }
        .lc-dot { position: absolute; right: -1px; bottom: -1px; width: .7rem; height: .7rem; border-radius: 999px; border: 2px solid #fff; }
        .dark .lc-dot { border-color: #18181b; }
        .lc-dot.waiting { background: #f59e0b; } .lc-dot.active { background: #22c55e; } .lc-dot.closed { background: #94a3b8; }
        .lc-meta { min-width: 0; flex: 1; }
        .lc-name { font-size: .85rem; font-weight: 700; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; } .dark .lc-name { color: #f1f5f9; }
        .lc-prev { font-size: .75rem; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .lc-badge { flex: none; min-width: 1.3rem; height: 1.3rem; padding: 0 .35rem; border-radius: 999px; background: #ef4444; color: #fff; font-size: .7rem; font-weight: 800; display: grid; place-items: center; }
        .lc-q { flex: none; font-size: .7rem; font-weight: 800; padding: .15rem .45rem; border-radius: .45rem; background: #fef3c7; color: #92400e; }
        .lc-empty { padding: 1rem .6rem; font-size: .78rem; color: #94a3b8; }

        .lc-main { display: flex; flex-direction: column; height: 72vh; min-height: 440px; overflow: hidden; }
        .lc-head { display: flex; align-items: center; gap: .8rem; padding: .85rem 1rem; border-bottom: 1px solid var(--lc-line); background: linear-gradient(180deg, rgba(79,70,229,.06), transparent); }
        .lc-head .lc-meta .lc-name { font-size: 1rem; }
        .lc-chip { font-size: .7rem; font-weight: 800; padding: .2rem .55rem; border-radius: 999px; }
        .lc-chip.waiting { background: #fef3c7; color: #92400e; } .lc-chip.active { background: #dcfce7; color: #166534; } .lc-chip.closed { background: #e2e8f0; color: #475569; }
        .lc-msgs { flex: 1; overflow-y: auto; padding: 1.1rem 1rem; display: flex; flex-direction: column; gap: .35rem; background: radial-gradient(circle at 1px 1px, rgba(148,163,184,.18) 1px, transparent 0) 0 0 / 18px 18px; }
        .lc-day { align-self: center; font-size: .68rem; font-weight: 700; color: #64748b; background: rgba(148,163,184,.15); padding: .2rem .6rem; border-radius: 999px; margin: .6rem 0 .3rem; }
        .lc-row { display: flex; } .lc-row.me { justify-content: flex-end; }
        .lc-bubble { max-width: min(75%, 520px); padding: .55rem .8rem .4rem; border-radius: 1.1rem; font-size: .9rem; line-height: 1.45; word-wrap: break-word; white-space: normal; box-shadow: 0 1px 1.5px rgba(15,23,42,.08); }
        .lc-row.them .lc-bubble { background: #fff; color: #0f172a; border: 1px solid var(--lc-line); border-bottom-left-radius: .35rem; }
        .dark .lc-row.them .lc-bubble { background: #27272a; color: #f4f4f5; border-color: rgba(255,255,255,.08); }
        .lc-row.me .lc-bubble { background: linear-gradient(135deg, var(--lc-accent), var(--lc-accent2)); color: #fff; border-bottom-right-radius: .35rem; }
        .lc-time { display: flex; justify-content: flex-end; gap: .25rem; font-size: .65rem; margin-top: .15rem; opacity: .7; }
        .lc-tick.read { color: #a5f3fc; opacity: 1; }
        .lc-note { align-self: center; text-align: center; font-size: .78rem; color: #64748b; background: rgba(148,163,184,.12); padding: .5rem .8rem; border-radius: .7rem; margin: .5rem 0; max-width: 90%; }
        .lc-compose { border-top: 1px solid var(--lc-line); padding: .7rem; display: flex; gap: .55rem; align-items: flex-end; }
        .lc-compose textarea { flex: 1; resize: none; max-height: 9rem; min-height: 2.75rem; border: 1px solid var(--lc-line); border-radius: 1rem; padding: .65rem .9rem; font-size: .9rem; background: transparent; outline: none; }
        .lc-compose textarea:focus { border-color: var(--lc-accent); box-shadow: 0 0 0 3px rgba(79,70,229,.15); }
        .lc-send { width: 2.75rem; height: 2.75rem; border-radius: 999px; border: 0; cursor: pointer; display: grid; place-items: center; color: #fff; background: linear-gradient(135deg, var(--lc-accent), var(--lc-accent2)); box-shadow: 0 6px 16px -6px rgba(79,70,229,.7); }
        .lc-send:disabled { opacity: .4; cursor: not-allowed; }
        .lc-blank { flex: 1; display: grid; place-items: center; text-align: center; color: #94a3b8; padding: 2rem; font-size: .9rem; }
        .lc-blank svg { width: 3.5rem; height: 3.5rem; margin: 0 auto .75rem; color: #c7d2fe; }
    </style>

    <div class="lc" wire:poll.3s="tick"
         x-data="{ ping() { try { const C = window.AudioContext || window.webkitAudioContext; const c = new C(); [0, .18].forEach((d, i) => { const o = c.createOscillator(), g = c.createGain(); o.type = 'sine'; o.frequency.value = i ? 1175 : 880; o.connect(g); g.connect(c.destination); g.gain.setValueAtTime(.0001, c.currentTime + d); g.gain.exponentialRampToValueAtTime(.2, c.currentTime + d + .02); g.gain.exponentialRampToValueAtTime(.0001, c.currentTime + d + .3); o.start(c.currentTime + d); o.stop(c.currentTime + d + .32) }) } catch (e) {} } }"
         x-on:support-chat-ping.window="ping()">

        {{-- Top bar: online switch, queue figures, accept next --}}
        <div class="lc-card lc-top">
            <button type="button" wire:click="toggleOnline" class="lc-switch {{ $online ? 'on' : 'off' }}">
                <span class="lc-knob"></span>
                {{ $online ? 'Online: Pro students can start chats' : 'Offline: new chats are closed' }}
            </button>
            <span class="lc-stat {{ $waiting->isNotEmpty() ? 'hot' : '' }}"><b>{{ $waiting->count() }}</b> waiting</span>
            <span class="lc-stat"><b>{{ $active->count() }}</b> active</span>
            <span style="flex:1"></span>
            <button type="button" class="lc-btn primary" wire:click="acceptNext" @disabled($waiting->isEmpty())>
                Accept next in queue →
            </button>
        </div>

        <div class="lc-grid">
            {{-- Conversations --}}
            <div class="lc-card lc-side">
                <div class="lc-search">
                    <input type="search" class="lc-input" placeholder="Message a Pro student: name or email…" wire:model.live.debounce.400ms="userSearch">
                    @if ($searchResults->isNotEmpty())
                        <div style="margin-top:.4rem">
                            @foreach ($searchResults as $result)
                                <button type="button" class="lc-item" wire:click="startWith({{ $result->id }})" wire:key="s-{{ $result->id }}">
                                    <span class="lc-av">{{ $initials($result->name) }}</span>
                                    <span class="lc-meta"><span class="lc-name" style="display:block">{{ $result->name }}</span><span class="lc-prev" style="display:block">{{ $result->email }}</span></span>
                                    <span class="lc-q" style="background:#e0e7ff;color:#3730a3">Message</span>
                                </button>
                            @endforeach
                        </div>
                    @elseif (mb_strlen(trim($userSearch)) >= 2)
                        <p class="lc-empty" style="padding:.5rem .2rem 0">No Pro student found.</p>
                    @endif
                </div>
                <div class="lc-list">
                    @foreach ([['Waiting in queue', $waiting, 'waiting'], ['Active', $active, 'active'], ['Recently closed', $closed, 'closed']] as [$label, $list, $kind])
                        <div class="lc-group"><span>{{ $label }}</span><span>{{ $list->count() }}</span></div>
                        @forelse ($list as $i => $item)
                            <button type="button" class="lc-item {{ $chat?->id === $item->id ? 'sel' : '' }}" wire:click="select({{ $item->id }})" wire:key="c-{{ $item->id }}">
                                <span class="lc-av">{{ $initials($item->user?->name) }}<span class="lc-dot {{ $kind }}"></span></span>
                                <span class="lc-meta">
                                    <span class="lc-name" style="display:block">{{ $item->user?->name ?? 'Deleted user' }}</span>
                                    <span class="lc-prev" style="display:block">{{ \Illuminate\Support\Str::limit((string) $item->last_body, 42) ?: 'No message yet' }}</span>
                                </span>
                                @if ($kind === 'waiting')
                                    <span class="lc-q">#{{ $i + 1 }}</span>
                                @endif
                                @if ($item->unread_count > 0)
                                    <span class="lc-badge">{{ $item->unread_count }}</span>
                                @endif
                            </button>
                        @empty
                            <p class="lc-empty">{{ $kind === 'waiting' ? 'Nobody is waiting.' : ($kind === 'active' ? 'No active chat.' : 'No closed chat yet.') }}</p>
                        @endforelse
                    @endforeach
                </div>
            </div>

            {{-- Conversation --}}
            <div class="lc-card lc-main">
                @if ($chat === null)
                    <div class="lc-blank">
                        <div>
                            <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 0 1-.825-.242m9.345-8.334a2.126 2.126 0 0 0-.476-.095 48.64 48.64 0 0 0-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0 0 11.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155"/></svg>
                            Pick a conversation on the left,<br>or search a Pro student to message them.
                        </div>
                    </div>
                @else
                    @php($student = $chat->user)
                    <div class="lc-head">
                        <span class="lc-av big">{{ $initials($student?->name) }}<span class="lc-dot {{ $chat->status }}"></span></span>
                        <div class="lc-meta">
                            <div class="lc-name">{{ $student?->name ?? 'Deleted user' }}</div>
                            <div class="lc-prev">{{ $student?->email }} @if ($student?->pro_until) · Pro until {{ $student->pro_until->timezone($tz)->format('j M Y') }} @endif</div>
                        </div>
                        <span class="lc-chip {{ $chat->status }}">{{ $chat->status === 'waiting' ? 'In queue #'.$queuePosition : ucfirst($chat->status) }}</span>
                        @if ($chat->status === 'waiting')
                            <button type="button" class="lc-btn green" wire:click="accept">Accept</button>
                        @endif
                        @if ($chat->isOpen())
                            <button type="button" class="lc-btn danger" wire:click="close" wire:confirm="Close this chat? The student sees it as finished.">Close chat</button>
                        @endif
                    </div>

                    <div class="lc-msgs" x-data x-init="$el.scrollTop = $el.scrollHeight; new MutationObserver(() => $el.scrollTop = $el.scrollHeight).observe($el, { childList: true, subtree: true })">
                        @if ($chat->started_by_admin)
                            <div class="lc-note">You started this chat.</div>
                        @endif
                        @php($lastDay = null)
                        @foreach ($messages as $message)
                            @php($at = $message->created_at->timezone($tz))
                            @if ($lastDay !== $at->toDateString())
                                @php($lastDay = $at->toDateString())
                                <div class="lc-day">{{ $at->isToday() ? 'Today' : ($at->isYesterday() ? 'Yesterday' : $at->format('j M Y')) }}</div>
                            @endif
                            <div class="lc-row {{ $message->from_admin ? 'me' : 'them' }}" wire:key="m-{{ $message->id }}">
                                <div class="lc-bubble">
                                    {!! nl2br(e($message->body)) !!}
                                    <span class="lc-time">{{ $at->format('g:i A') }}
                                        @if ($message->from_admin)
                                            <span class="lc-tick {{ $message->read_at ? 'read' : '' }}">{{ $message->read_at ? '✓✓' : '✓' }}</span>
                                        @endif
                                    </span>
                                </div>
                            </div>
                        @endforeach
                        @if ($messages->isEmpty())
                            <div class="lc-note">No messages yet. Write the first one below.</div>
                        @endif
                        @if ($chat->status === 'waiting')
                            <div class="lc-note">This student is waiting (#{{ $queuePosition }} in the queue). Accept, or simply reply: replying accepts the chat.</div>
                        @elseif ($chat->status === 'closed')
                            <div class="lc-note">Chat closed {{ $chat->closed_at?->timezone($tz)->format('j M, g:i A') }}. Writing again opens a new chat with this student.</div>
                        @endif
                    </div>

                    <div class="lc-compose" wire:ignore wire:key="compose-{{ $chat->id }}"
                         x-data="{ text: '', sending: false, async go() { const t = this.text.trim(); if (! t || this.sending) return; this.sending = true; try { await $wire.send(t); this.text = ''; $nextTick(() => this.$refs.box.style.height = '') } finally { this.sending = false; this.$refs.box.focus() } } }">
                        <textarea x-ref="box" x-model="text" rows="1" placeholder="Write a reply… (Enter to send, Shift+Enter for a new line)"
                                  x-on:input="$el.style.height = ''; $el.style.height = Math.min($el.scrollHeight, 144) + 'px'"
                                  x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); go() }"></textarea>
                        <button type="button" class="lc-send" x-on:click="go()" x-bind:disabled="sending || ! text.trim()" aria-label="Send">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M3.478 2.404a.75.75 0 0 0-.926.941l2.432 7.905H13.5a.75.75 0 0 1 0 1.5H4.984l-2.432 7.905a.75.75 0 0 0 .926.94 60.519 60.519 0 0 0 18.445-8.986.75.75 0 0 0 0-1.218A60.517 60.517 0 0 0 3.478 2.404Z"/></svg>
                        </button>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>
