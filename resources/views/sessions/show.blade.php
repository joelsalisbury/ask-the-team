@extends('layouts.app')

@section('title', basename($session->repo_path ?? 'Session') . ' — Ask The Team')

@php
    $isRunning = $session->status === 'running';
    $modeColors = ['ask'=>'primary','edit'=>'warning','explain'=>'info'];
    $modeColor  = $modeColors[$session->current_mode ?? ''] ?? 'secondary';
    $statusColors = ['shell_ready'=>'#3fb950','running'=>'#d29922','completed'=>'#58a6ff','failed'=>'#f85149'];
    $statusDot = $statusColors[$session->status] ?? '#8b949e';
@endphp

@push('head')
<meta name="csrf-token" content="{{ csrf_token() }}">
<style>
/* ── Reset & base ───────────────────────────────────────────────── */
*, *::before, *::after { box-sizing: border-box; }

html, body {
    height: 100%;
    overflow: hidden;
    background: #010409;
    color: #e6edf3;
    -webkit-tap-highlight-color: transparent;
}

/* Fix navbar so it never scrolls away on mobile */
.navbar {
    position: fixed !important;
    top: 0; left: 0; right: 0;
    z-index: 1040;
    height: 56px;
}

/* ── Shell: pin between navbar and viewport bottom ──────────────── */
.console-shell {
    position: fixed;
    top: 56px; left: 0; right: 0; bottom: 0;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

/* ── Status bar ─────────────────────────────────────────────────── */
.status-bar {
    flex: 0 0 auto;
    background: #0d1117;
    border-bottom: 1px solid #21262d;
    padding: 0 0.85rem;
    height: 36px;
    display: flex;
    align-items: center;
    gap: 0.6rem;
    font-size: 0.72rem;
    color: #8b949e;
    white-space: nowrap;
    overflow: hidden;
}

.status-bar .repo-name {
    font-weight: 700;
    font-size: 0.8rem;
    color: #e6edf3;
    letter-spacing: -0.3px;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 40vw;
    flex-shrink: 0;
}

.status-bar .mode-badge {
    font-size: 0.65rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    padding: 0.18em 0.55em;
    border-radius: 3px;
    flex-shrink: 0;
}

.status-bar .model-label {
    color: #8b949e;
    font-size: 0.68rem;
    overflow: hidden;
    text-overflow: ellipsis;
    min-width: 0;
}

.status-bar .status-dot {
    width: 7px; height: 7px;
    border-radius: 50%;
    flex-shrink: 0;
    margin-left: auto;
    transition: box-shadow 0.3s;
}

/* ── Terminal iframe ────────────────────────────────────────────── */
#ttyd-frame {
    flex: 1 1 auto;
    border: none;
    min-height: 0;
    width: 100%;
    display: block;
    background: #010409;
}

/* ── Bottom command dock ────────────────────────────────────────── */
.cmd-dock {
    flex: 0 0 auto;
    background: #0d1117;
    border-top: 1px solid #21262d;
    padding: 0.45rem 0.6rem;
    padding-bottom: calc(0.45rem + env(safe-area-inset-bottom, 0px));
    display: flex;
    align-items: stretch;
    gap: 0.35rem;
}

.dock-btn {
    flex: 1 1 0;
    border: 1px solid #30363d;
    background: #161b22;
    color: #c9d1d9;
    border-radius: 6px;
    font-size: 0.78rem;
    font-family: inherit;
    font-weight: 600;
    padding: 0.55rem 0.2rem;
    min-height: 44px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.2rem;
    cursor: pointer;
    transition: background 0.1s, opacity 0.1s;
    white-space: nowrap;
    user-select: none;
    -webkit-user-select: none;
}
.dock-btn:active { background: #21262d; }
.dock-btn:disabled { opacity: 0.32; cursor: not-allowed; }

.dock-btn.btn-up, .dock-btn.btn-down {
    background: #0d2340;
    border-color: #388bfd;
    color: #79c0ff;
    font-size: 1.1rem;
    flex: 1.1 1 0;
}
.dock-btn.btn-up:active,
.dock-btn.btn-down:active { background: #122c50; }

.dock-btn.btn-copilot {
    background: #0d2b11;
    border-color: #3fb950;
    color: #56d364;
    font-size: 0.8rem;
    flex: 1.4 1 0;
}
.dock-btn.btn-copilot:active { background: #12341a; }

.dock-btn.btn-esc {
    border-color: #6e3b3b;
    color: #f85149;
}

.dock-btn.btn-more {
    flex: 0 0 44px;
    font-size: 1.1rem;
    letter-spacing: 0.05em;
}

/* ── Offcanvas bottom sheet ─────────────────────────────────────── */
.offcanvas.offcanvas-bottom {
    background: #0d1117;
    border-top: 1px solid #21262d;
    border-radius: 14px 14px 0 0;
    max-height: 82svh;
}

.offcanvas-header {
    border-bottom: 1px solid #21262d;
    padding: 0.9rem 1.1rem 0.75rem;
}

.offcanvas-title {
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: #6e7681;
}

.btn-close-white { filter: invert(1) grayscale(1) brightness(0.7); }

.offcanvas-body {
    overflow-y: auto;
    padding: 0.75rem 1rem 1.5rem;
    -webkit-overflow-scrolling: touch;
}

.drawer-label {
    font-size: 0.62rem;
    font-weight: 700;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: #484f58;
    margin: 1rem 0 0.5rem;
}
.drawer-label:first-child { margin-top: 0; }

.drawer-row {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
}

.drawer-btn {
    border: 1px solid #30363d;
    background: #161b22;
    color: #c9d1d9;
    border-radius: 6px;
    font-size: 0.8rem;
    font-weight: 600;
    font-family: inherit;
    padding: 0.5rem 0.9rem;
    min-height: 40px;
    cursor: pointer;
    transition: background 0.1s;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.3rem;
    user-select: none;
    text-decoration: none;
}
.drawer-btn:active, .drawer-btn:hover { background: #21262d; color: #e6edf3; }
.drawer-btn.danger  { border-color: #6e3b3b; color: #f85149; }
.drawer-btn.mono    { font-family: ui-monospace, 'Cascadia Code', monospace; font-size: 0.76rem; }

.arrow-cluster {
    display: grid;
    grid-template-columns: repeat(3, 44px);
    grid-template-rows: repeat(2, 40px);
    gap: 4px;
}
.arrow-cluster .drawer-btn {
    padding: 0;
    width: 44px;
    min-height: 40px;
    font-size: 1rem;
}

/* ── Prompt input bar ───────────────────────────────────────────── */
.prompt-bar {
    flex: 0 0 auto;
    background: #0d1117;
    border-top: 1px solid #21262d;
    padding: 0.35rem 0.6rem;
    display: flex;
    align-items: flex-end;
    gap: 0.4rem;
}

.prompt-bar textarea {
    flex: 1 1 auto;
    background: #161b22;
    border: 1px solid #30363d;
    border-radius: 8px;
    color: #e6edf3;
    font-size: 0.9rem;
    font-family: ui-monospace, 'Cascadia Code', monospace;
    padding: 0.5rem 0.75rem;
    min-height: 42px;
    max-height: 40vh;
    line-height: 1.4;
    resize: none;
    overflow: hidden;
    outline: none;
    -webkit-appearance: none;
    appearance: none;
}
.prompt-bar textarea:focus {
    border-color: #58a6ff;
    background: #1c2330;
}
.prompt-bar textarea::placeholder { color: #484f58; }

.prompt-bar .send-btn {
    flex: 0 0 auto;
    background: #1a3a52;
    border: 1px solid #388bfd;
    color: #79c0ff;
    border-radius: 8px;
    font-size: 1.1rem;
    min-height: 42px;
    min-width: 42px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background 0.1s;
    padding: 0 0.6rem;
}
.prompt-bar .send-btn:active { background: #1f4c6b; }
</style>
@endpush

@section('content')@endsection

@section('console')

{{-- ── Console shell ─────────────────────────────────────────────── --}}
<div class="console-shell">

    {{-- Status bar --}}
    <div class="status-bar">
        <span class="repo-name">{{ basename($session->repo_path ?? '—') }}</span>

        <span class="mode-badge bg-{{ $modeColor }}{{ $modeColor === 'warning' ? ' text-dark' : '' }}"
              id="mode-badge">{{ $session->current_mode ?: 'shell' }}</span>

        @if ($session->current_model)
            <span class="model-label" id="model-label"
                  title="{{ $session->current_model }}">{{ $session->current_model }}</span>
        @endif

        <span class="status-dot"
              id="status-dot"
              title="{{ $session->status }}"
              style="background:{{ $statusDot }};{{ $isRunning ? 'box-shadow:0 0 0 2px #0d1117,0 0 6px '.$statusDot.';' : '' }}">
        </span>
    </div>

    {{-- Terminal --}}
    <iframe id="ttyd-frame"
            src="{{ $ttydUrl }}"
            allow="clipboard-read; clipboard-write"
            title="Terminal — {{ $session->tmux_session }}">
    </iframe>

    {{-- Prompt input bar --}}
    <div class="prompt-bar" id="prompt-bar">
        <textarea id="prompt-input"
                  rows="1"
                  placeholder="Type a prompt and send…"
                  autocomplete="off"
                  autocorrect="off"
                  autocapitalize="off"
                  spellcheck="false"
                  enterkeyhint="send"></textarea>
        <button type="button" class="send-btn" id="prompt-send" title="Send">⏫</button>
    </div>

    {{-- Bottom command dock --}}
    <div class="cmd-dock">

        <button type="button"
                id="btn-copilot"
                class="dock-btn btn-copilot"
                {{ $isRunning ? 'disabled' : '' }}
                title="Start gh copilot in the terminal"
                data-bs-toggle="tooltip" data-bs-placement="top"
                hx-post="{{ route('sessions.start-copilot', $session) }}"
                hx-swap="none"
                hx-on::after-request="
                    document.getElementById('btn-copilot').disabled = true;
                    document.getElementById('status-dot').style.background = '#d29922';
                ">
            ▶ <span>Copilot</span>
        </button>

        <button type="button"
                class="dock-btn btn-up"
                title="Send Up arrow (scroll history / select option)"
                data-bs-toggle="tooltip" data-bs-placement="top"
                hx-post="{{ route('sessions.keypress', $session) }}"
                hx-vals='{"key":"Up"}'
                hx-swap="none">↑</button>

        <button type="button"
                class="dock-btn btn-down"
                title="Send Down arrow"
                data-bs-toggle="tooltip" data-bs-placement="top"
                hx-post="{{ route('sessions.keypress', $session) }}"
                hx-vals='{"key":"Down"}'
                hx-swap="none">↓</button>

        <button type="button"
                class="dock-btn"
                title="Send Enter / confirm"
                data-bs-toggle="tooltip" data-bs-placement="top"
                hx-post="{{ route('sessions.keypress', $session) }}"
                hx-vals='{"key":"Enter"}'
                hx-swap="none">⏎</button>

        <button type="button"
                class="dock-btn"
                title="Open /model picker"
                data-bs-toggle="tooltip" data-bs-placement="top"
                style="font-size:0.68rem;"
                hx-post="{{ route('sessions.models', $session) }}"
                hx-swap="none">model</button>

        <button type="button"
                class="dock-btn"
                title="Cycle mode (ask → edit → explain)"
                data-bs-toggle="tooltip" data-bs-placement="top"
                style="font-size:0.68rem;"
                hx-post="{{ route('sessions.cycle-mode', $session) }}"
                hx-swap="none"
                hx-on::after-request="
                    var d=JSON.parse(event.detail.xhr.responseText);
                    if(d&&d.mode){var b=document.getElementById('mode-badge'); if(b) b.textContent=d.mode;}
                ">mode</button>

        <button type="button"
                class="dock-btn btn-esc"
                title="Send Escape"
                data-bs-toggle="tooltip" data-bs-placement="top"
                hx-post="{{ route('sessions.keypress', $session) }}"
                hx-vals='{"key":"Escape"}'
                hx-swap="none">⎋</button>

        <button type="button"
                class="dock-btn btn-more"
                title="More controls"
                data-bs-toggle="offcanvas"
                data-bs-placement="top"
                data-bs-target="#more-drawer"
                aria-controls="more-drawer">···</button>
    </div>
</div>

{{-- ── More drawer ──────────────────────────────────────────────── --}}
<div class="offcanvas offcanvas-bottom" id="more-drawer"
     tabindex="-1" aria-labelledby="more-drawer-label">

    <div class="offcanvas-header">
        <span class="offcanvas-title" id="more-drawer-label">Controls</span>
        <button type="button" class="btn-close btn-close-white"
                data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>

    <div class="offcanvas-body">

        <div class="drawer-label">Navigate</div>
        <div class="drawer-row align-items-start">
            <div class="arrow-cluster">
                <div></div>
                <button type="button" class="drawer-btn" hx-post="{{ route('sessions.keypress', $session) }}"
                        hx-vals='{"key":"Up"}' hx-swap="none">↑</button>
                <div></div>
                <button type="button" class="drawer-btn" hx-post="{{ route('sessions.keypress', $session) }}"
                        hx-vals='{"key":"Left"}' hx-swap="none">←</button>
                <button type="button" class="drawer-btn" hx-post="{{ route('sessions.keypress', $session) }}"
                        hx-vals='{"key":"Down"}' hx-swap="none">↓</button>
                <button type="button" class="drawer-btn" hx-post="{{ route('sessions.keypress', $session) }}"
                        hx-vals='{"key":"Right"}' hx-swap="none">→</button>
            </div>
            <div class="d-flex flex-column gap-1 ms-2">
                <button type="button" class="drawer-btn" hx-post="{{ route('sessions.keypress', $session) }}"
                        hx-vals='{"key":"PgUp"}' hx-swap="none">PgUp</button>
                <button type="button" class="drawer-btn" hx-post="{{ route('sessions.keypress', $session) }}"
                        hx-vals='{"key":"PgDn"}' hx-swap="none">PgDn</button>
            </div>
            <div class="d-flex flex-column gap-1 ms-1">
                <button type="button" class="drawer-btn" hx-post="{{ route('sessions.keypress', $session) }}"
                        hx-vals='{"key":"Home"}' hx-swap="none">Home</button>
                <button type="button" class="drawer-btn" hx-post="{{ route('sessions.keypress', $session) }}"
                        hx-vals='{"key":"End"}' hx-swap="none">End</button>
            </div>
        </div>

        <div class="drawer-label">Edit</div>
        <div class="drawer-row">
            <button type="button" class="drawer-btn" hx-post="{{ route('sessions.keypress', $session) }}"
                    hx-vals='{"key":"BTab"}' hx-swap="none">⇤ Shift+Tab</button>
            <button type="button" class="drawer-btn" hx-post="{{ route('sessions.keypress', $session) }}"
                    hx-vals='{"key":"BSpace"}' hx-swap="none">⌫ Del</button>
        </div>

        <div class="drawer-label">Copilot</div>
        <div class="drawer-row">
            <button type="button" class="drawer-btn mono" data-bs-dismiss="offcanvas"
                    hx-post="{{ route('sessions.command', $session) }}"
                    hx-vals='{"input":"/model"}' hx-swap="none">/model</button>
            <button type="button" class="drawer-btn mono" data-bs-dismiss="offcanvas"
                    hx-post="{{ route('sessions.command', $session) }}"
                    hx-vals='{"input":"/help"}' hx-swap="none">/help</button>
            <button type="button" class="drawer-btn mono" data-bs-dismiss="offcanvas"
                    hx-post="{{ route('sessions.command', $session) }}"
                    hx-vals='{"input":"/clear"}' hx-swap="none">/clear</button>
            <button type="button" class="drawer-btn" data-bs-dismiss="offcanvas"
                    hx-post="{{ route('sessions.models', $session) }}"
                    hx-swap="none">Models</button>
            <button type="button" class="drawer-btn" data-bs-dismiss="offcanvas"
                    hx-post="{{ route('sessions.cycle-mode', $session) }}"
                    hx-swap="none"
                    hx-on::after-request="var d=JSON.parse(event.detail.xhr.responseText);if(d&&d.mode){var b=document.getElementById('mode-badge');if(b)b.textContent=d.mode;}">Cycle Mode</button>
        </div>

        <div class="drawer-label">Session</div>
        <div class="drawer-row">
            <form method="POST" action="{{ route('sessions.restart', $session) }}"
                  onsubmit="return confirm('Restart tmux + ttyd?')">
                @csrf
                <button type="submit" class="drawer-btn danger">↺ Restart</button>
            </form>
            <a href="{{ route('home') }}" class="drawer-btn">← Projects</a>
        </div>

    </div>
</div>

<script>
document.addEventListener('htmx:configRequest', function (e) {
    e.detail.headers['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').content;
});

// ── Copilot button state polling ────────────────────────────────
// Poll the ping endpoint while the button is disabled. As soon as
// the tmux pane returns to a shell prompt, re-enable the button.
(function () {
    var pingUrl  = '{{ route('sessions.ping', $session) }}';
    var btn      = document.getElementById('btn-copilot');
    var dot      = document.getElementById('status-dot');
    var interval = null;

    var dotColors = {
        shell_ready: '#3fb950',
        running:     '#d29922',
        completed:   '#58a6ff',
        failed:      '#f85149'
    };

    function updateDot(status) {
        if (!dot) return;
        var c = dotColors[status] || '#8b949e';
        dot.style.background  = c;
        dot.style.boxShadow   = status === 'running'
            ? '0 0 0 2px #0d1117, 0 0 6px ' + c
            : 'none';
        dot.title = status;
    }

    function poll() {
        fetch(pingUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                updateDot(d.status);
                if (!d.running) {
                    // Copilot exited — re-enable button and stop polling
                    btn.disabled = false;
                    clearInterval(interval);
                    interval = null;
                }
            })
            .catch(function () {}); // silently ignore network errors
    }

    function startPolling() {
        if (interval) return;
        interval = setInterval(poll, 3000);
    }

    // Start polling immediately if the session is already running on load
    if (btn && btn.disabled) { startPolling(); }

    // Also start polling whenever the Copilot button is clicked
    if (btn) {
        btn.addEventListener('click', function () {
            // Small delay so the HTMX request fires first and sets status=running
            setTimeout(startPolling, 800);
        });
    }
})();

// Keep mobile control taps from re-focusing the prompt input or terminal iframe.
(function () {
    var controlSelector = '.cmd-dock button, .offcanvas button, .offcanvas a';
    var ttydFrame = document.getElementById('ttyd-frame');
    var restoreTimer = null;

    function findControlTarget(target) {
        return target instanceof Element ? target.closest(controlSelector) : null;
    }

    function blurInteractiveTargets() {
        var promptInput = document.getElementById('prompt-input');
        if (promptInput && document.activeElement === promptInput) {
            promptInput.blur();
        }
        if (document.activeElement instanceof HTMLElement) {
            document.activeElement.blur();
        }
        if (ttydFrame instanceof HTMLElement) {
            ttydFrame.blur();
            ttydFrame.style.pointerEvents = 'none';
        }
    }

    function restoreTerminalPointerEvents() {
        if (restoreTimer) {
            clearTimeout(restoreTimer);
        }
        restoreTimer = window.setTimeout(function () {
            if (ttydFrame instanceof HTMLElement) {
                ttydFrame.style.pointerEvents = '';
            }
        }, 400);
    }

    function handlePointerStart(e) {
        if (!findControlTarget(e.target)) return;
        blurInteractiveTargets();
        restoreTerminalPointerEvents();
        if (e.type === 'mousedown') {
            e.preventDefault();
        }
    }

    document.addEventListener('mousedown', handlePointerStart, true);
    document.addEventListener('pointerdown', handlePointerStart, true);
    document.addEventListener('click', function (e) {
        if (!findControlTarget(e.target)) return;
        blurInteractiveTargets();
        restoreTerminalPointerEvents();
    }, true);
    document.addEventListener('focusin', function (e) {
        var control = findControlTarget(e.target);
        if (control instanceof HTMLElement) {
            control.blur();
        }
    }, true);
})();

// ── Prompt input bar ────────────────────────────────────────────
(function () {
    var input   = document.getElementById('prompt-input');
    var sendBtn = document.getElementById('prompt-send');
    var cmdUrl  = '{{ route('sessions.command', $session) }}';
    var keypressUrl = '{{ route('sessions.keypress', $session) }}';
    var csrf    = document.querySelector('meta[name="csrf-token"]').content;

    function autoResize() {
        input.style.height = 'auto';
        input.style.height = input.scrollHeight + 'px';
    }

    function sendPrompt() {
        var text = input.value.trim();
        if (!text) return;
        input.value = '';
        autoResize();
        fetch(cmdUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ input: text }),
        }).then(function() {
            // After sending the text, also send an Enter keypress
            return fetch(keypressUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ key: 'Enter' }),
            });
        }).catch(function () {});
    }

    sendBtn.addEventListener('click', sendPrompt);
    input.addEventListener('input', autoResize);
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendPrompt(); }
    });
    autoResize();
})();

// Init Bootstrap tooltips on the dock (hover on desktop, ignored on touch).
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
        new bootstrap.Tooltip(el, { trigger: 'hover', delay: { show: 400, hide: 0 } });
    });
});
</script>
@endsection
