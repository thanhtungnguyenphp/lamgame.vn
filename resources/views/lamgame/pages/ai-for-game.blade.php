@extends('layouts.master')

@section('page_title', __('lamgame.aichat.page_title'))

@push('meta')
{{-- T-017: app screen, not SEO content. The landing page /ai-tools stays indexable. --}}
<meta name="robots" content="noindex, follow">
@endpush

@push('styles')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/github-dark.min.css">
<style>
/* Dialogs live outside .afg, so the variables are shared with them. */
.afg,.afg-modal{--afg-bg:#070B14;--afg-panel:#0d1322;--afg-surface:#111827;--afg-border:rgba(255,255,255,.08);--afg-text:#F5F7FA;--afg-muted:#94a3b8;--afg-accent:#7C5CFF;--afg-accent-2:#6a4ce0}
.afg{display:grid;grid-template-columns:260px 1fr;height:calc(100vh - 70px);min-height:480px;background:var(--afg-bg);color:var(--afg-text)}
.afg *{box-sizing:border-box}
.afg-side{background:var(--afg-panel);border-right:1px solid var(--afg-border);display:flex;flex-direction:column;min-height:0}
.afg-side__top{padding:12px}
.afg-new{width:100%;padding:10px 12px;border:1px solid var(--afg-border);border-radius:10px;background:transparent;color:var(--afg-text);font-size:.9rem;cursor:pointer;text-align:left}
.afg-new:hover{border-color:var(--afg-accent)}
.afg-hist{flex:1;overflow-y:auto;padding:0 8px 12px}
.afg-hist__group{font-size:.72rem;text-transform:uppercase;letter-spacing:.04em;color:var(--afg-muted);padding:12px 8px 4px}
.afg-hist__item{display:flex;align-items:center;gap:4px;border-radius:8px}
.afg-hist__item:hover,.afg-hist__item.active{background:var(--afg-surface)}
.afg-hist__link{flex:1;min-width:0;padding:8px;color:var(--afg-text);font-size:.85rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;cursor:pointer;background:none;border:0;text-align:left}
.afg-hist__del{opacity:0;border:0;background:none;color:var(--afg-muted);cursor:pointer;padding:6px 8px;font-size:.8rem}
.afg-hist__item:hover .afg-hist__del,.afg-hist__item.active .afg-hist__del{opacity:1}
.afg-hist__del:hover{color:#f87171}
.afg-hist__empty{color:var(--afg-muted);font-size:.85rem;padding:12px 8px}
.afg-hist__empty a{color:var(--afg-accent)}
.afg-main{display:flex;flex-direction:column;min-width:0;min-height:0}
.afg-bar{display:none;align-items:center;gap:8px;padding:8px 12px;border-bottom:1px solid var(--afg-border)}
.afg-bar button{background:none;border:0;color:var(--afg-text);font-size:1.3rem;cursor:pointer;padding:4px 8px}
.afg-bar strong{font-size:.95rem}
.afg-msgs{flex:1;overflow-y:auto;padding:24px 16px;display:flex;flex-direction:column;gap:16px}
.afg-msgs>*{width:100%;max-width:820px;margin-left:auto;margin-right:auto}
.afg-msg{padding:12px 16px;border-radius:14px;font-size:.95rem;line-height:1.65;word-wrap:break-word;overflow-wrap:anywhere}
.afg-msg.user{background:var(--afg-accent);color:#fff;max-width:min(85%,700px);margin-right:max(0px,calc((100% - 820px)/2));align-self:flex-end;white-space:pre-wrap}
.afg-msg.bot{background:var(--afg-surface);border:1px solid var(--afg-border)}
.afg-msg.bot pre{background:#0b1020;padding:12px;border-radius:8px;overflow-x:auto;margin:8px 0;position:relative}
.afg-msg.bot pre code{font-size:.85rem}
.afg-msg.bot code{font-size:.88em}
.afg-msg.bot p{margin:6px 0}
.afg-msg.bot ul,.afg-msg.bot ol{padding-left:22px;margin:6px 0}
.afg-msg.bot a{color:#a78bfa}
.afg-msg.bot table{border-collapse:collapse;margin:8px 0;display:block;overflow-x:auto}
.afg-msg.bot th,.afg-msg.bot td{border:1px solid var(--afg-border);padding:4px 8px}
.afg-msg.err{background:rgba(248,113,113,.08);border-color:rgba(248,113,113,.3)}
.afg-copy{position:absolute;top:6px;right:6px;padding:3px 8px;background:#334155;color:#e2e8f0;border:0;border-radius:4px;font-size:.7rem;cursor:pointer}
.afg-welcome{text-align:center;margin:auto;padding:24px 8px}
.afg-welcome h1{font-size:1.6rem;margin:0 0 8px}
.afg-welcome p{color:var(--afg-muted);margin:0 auto 20px;max-width:560px}
.afg-sugs{display:flex;flex-direction:column;gap:8px;max-width:520px;margin:0 auto}
.afg-sug{padding:10px 14px;border:1px solid var(--afg-border);border-radius:10px;background:var(--afg-panel);color:var(--afg-text);font-size:.9rem;cursor:pointer;text-align:left}
.afg-sug:hover{border-color:var(--afg-accent)}
.afg-flash{color:#86efac;font-size:.9rem;margin-bottom:12px}
.afg-typing{display:none;align-items:center;gap:3px;color:var(--afg-muted);font-size:.85rem}
.afg-typing.show{display:flex}
.afg-typing span{display:inline-block;width:7px;height:7px;background:var(--afg-muted);border-radius:50%;animation:afg-b .6s infinite alternate}
.afg-typing span:nth-child(2){animation-delay:.2s}
.afg-typing span:nth-child(3){animation-delay:.4s}
.afg-typing small{margin-left:8px;font-size:inherit}
@keyframes afg-b{to{opacity:.3;transform:translateY(-3px)}}
.afg-compose{padding:8px 16px 16px}
.afg-compose__inner{max-width:820px;margin:0 auto;background:var(--afg-surface);border:1px solid var(--afg-border);border-radius:14px;padding:8px}
.afg-compose__inner:focus-within{border-color:var(--afg-accent)}
.afg-row{display:flex;align-items:flex-end;gap:8px}
.afg-input{flex:1;min-height:44px;max-height:200px;padding:10px 8px;border:0;background:transparent;color:var(--afg-text);font-size:.95rem;resize:none;outline:none;font-family:inherit;line-height:1.5}
.afg-input::placeholder{color:#64748b}
.afg-send{width:40px;height:40px;flex:none;border:0;border-radius:10px;background:var(--afg-accent);color:#fff;font-size:1.1rem;cursor:pointer}
.afg-send:hover{background:var(--afg-accent-2)}
.afg-send:disabled{background:#334155;cursor:not-allowed}
.afg-tools{display:flex;flex-wrap:wrap;align-items:center;gap:6px;padding:0 4px 6px}
.afg-chip,.afg-select{height:28px;padding:0 10px;border:1px solid var(--afg-border);border-radius:14px;background:var(--afg-panel);color:var(--afg-text);font-size:.8rem;cursor:pointer;display:inline-flex;align-items:center;gap:6px;max-width:220px}
.afg-select{appearance:auto}
.afg-chip:hover,.afg-select:hover{border-color:var(--afg-accent)}
.afg-chip--asset{cursor:default;border-color:rgba(124,92,255,.5)}
.afg-chip--asset span{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.afg-chip--asset button{border:0;background:none;color:var(--afg-muted);cursor:pointer;padding:0;font-size:.9rem}
.afg-quota{margin-left:auto;font-size:.75rem;color:var(--afg-muted)}
.afg-modal *{box-sizing:border-box}
.afg-modal{margin:auto;border:1px solid var(--afg-border);border-radius:14px;background:var(--afg-panel);color:var(--afg-text);padding:0;width:min(560px,94vw);max-height:80vh}
.afg-modal::backdrop{background:rgba(0,0,0,.6)}
.afg-modal__head{display:flex;justify-content:space-between;align-items:center;padding:14px 16px;border-bottom:1px solid var(--afg-border)}
.afg-modal__head h2{font-size:1rem;margin:0}
.afg-modal__head button{background:none;border:0;color:var(--afg-muted);font-size:1.2rem;cursor:pointer}
.afg-tabs{display:flex;gap:4px;padding:8px 16px 0}
.afg-tab{padding:8px 12px;border:0;background:none;color:var(--afg-muted);cursor:pointer;border-bottom:2px solid transparent;font-size:.85rem}
.afg-tab.active{color:var(--afg-text);border-bottom-color:var(--afg-accent)}
.afg-list{list-style:none;margin:0;padding:8px 16px 16px;max-height:50vh;overflow-y:auto}
.afg-list li{padding:10px;border:1px solid var(--afg-border);border-radius:10px;margin-top:8px;cursor:pointer}
.afg-list li:hover{border-color:var(--afg-accent)}
.afg-list li.picked{border-color:var(--afg-accent);background:rgba(124,92,255,.1)}
.afg-list strong{display:block;font-size:.9rem}
.afg-list small{color:var(--afg-muted);font-size:.78rem}
.afg-list .afg-empty{cursor:default;border-style:dashed;color:var(--afg-muted)}
.afg-modal__note{padding:0 16px 14px;color:var(--afg-muted);font-size:.78rem}
.afg-backdrop{display:none}
.afg-paywall strong{display:block;font-size:1rem;margin-bottom:4px}
.afg-paywall p{color:var(--afg-muted);margin:4px 0 12px}
.afg-paywall__plans{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:10px}
.afg-paywall__plan{display:flex;flex-direction:column;gap:4px;padding:14px;border:1px solid var(--afg-border);border-radius:12px;background:var(--afg-panel);color:var(--afg-text);text-decoration:none}
.afg-paywall__plan:hover{border-color:var(--afg-accent)}
.afg-msg.bot a.afg-paywall__plan{color:var(--afg-text)}
.afg-msg.bot a.afg-paywall__plan .afg-paywall__cta{color:#fff}
.afg-paywall__price{font-size:1.15rem;font-weight:700}
.afg-paywall__plan small{color:var(--afg-muted);font-size:.75rem;min-height:1em}
.afg-paywall__cta{margin-top:6px;padding:8px 10px;border-radius:8px;background:var(--afg-accent);color:#fff;text-align:center;font-weight:600;font-size:.88rem}
.afg-paywall__foot{font-size:.8rem;margin:12px 0 0 !important}
.afg-paywall__foot a{color:#a78bfa}
.afg-guide-link{margin-top:16px;background:none;border:0;color:#a78bfa;cursor:pointer;font-size:.85rem}
.afg-guide-link:hover{text-decoration:underline}
.afg-guide{margin:0;padding:12px 16px 16px 36px;line-height:1.6;font-size:.9rem}
.afg-guide li{margin-bottom:6px}
.afg-search{display:block;width:calc(100% - 32px);margin:12px 16px 0;padding:8px 12px;border:1px solid var(--afg-border);border-radius:8px;background:var(--afg-surface);color:var(--afg-text);font-size:.9rem;outline:none}
.afg-search:focus{border-color:var(--afg-accent)}
.afg-tabs--scroll{overflow-x:auto;white-space:nowrap;scrollbar-width:thin}
.afg-tabs--scroll .afg-tab{flex:none}
.afg-list .afg-prompt-desc{display:block;margin-top:2px}
@media(max-width:768px){
 .afg{grid-template-columns:1fr;height:calc(100vh - 60px)}
 .afg-side{position:fixed;top:0;left:0;bottom:0;width:280px;z-index:400;transform:translateX(-100%);transition:transform .2s}
 .afg.side-open .afg-side{transform:none}
 .afg.side-open .afg-backdrop{display:block;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:399}
 .afg-bar{display:flex}
 .afg-msgs{padding:16px 10px}
 .afg-compose{padding:6px 8px 10px}
 .afg-msg.user{max-width:92%}
}
</style>
@endpush

@section('content')
<div class="afg" id="afg">
    <aside class="afg-side" aria-label="{{ __('lamgame.aichat.menu') }}">
        <div class="afg-side__top">
            <button type="button" class="afg-new" id="afg-new">＋ {{ __('lamgame.aichat.new_chat') }}</button>
        </div>
        <nav class="afg-hist" id="afg-hist">
            @guest('customer')
                <p class="afg-hist__empty"><a href="{{ route('lamgame.ai-chat', ['login' => 1]) }}">{{ __('lamgame.aichat.login') }}</a> · {{ __('lamgame.aichat.login_history') }}</p>
            @endguest
        </nav>
    </aside>
    <div class="afg-backdrop" id="afg-backdrop"></div>

    <main class="afg-main">
        <div class="afg-bar">
            <button type="button" id="afg-menu" aria-label="{{ __('lamgame.aichat.menu') }}" title="{{ __('lamgame.aichat.menu') }}">🕘</button>
            <strong>AI For Game</strong>
        </div>

        <div class="afg-msgs" id="afg-msgs">
            <section class="afg-welcome" id="afg-welcome">
                @foreach (['success', 'info'] as $flash)
                    @if (session($flash))<p class="afg-flash">{{ session($flash) }}</p>@endif
                @endforeach
                <h1>🎮 {{ __('lamgame.aichat.welcome') }}</h1>
                <p>{{ __('lamgame.aichat.welcome_sub') }}</p>
                <div class="afg-sugs">
                    {{-- T-018: featured prompts from the library --}}
                    @foreach ($featured as $prompt)
                        <button type="button" class="afg-sug" data-prompt-id="{{ $prompt['id'] }}">{{ $prompt['title'] }}</button>
                    @endforeach
                </div>
                <button type="button" class="afg-guide-link" id="afg-guide-btn">{{ __('lamgame.aichat.guide_link') }}</button>
            </section>
            <div class="afg-typing" id="afg-typing" role="status" aria-live="polite"><span></span><span></span><span></span><small id="afg-typing-note"></small></div>
        </div>

        <div class="afg-compose">
            <div class="afg-compose__inner">
                <div class="afg-tools">
                    <select class="afg-select" id="afg-engine" aria-label="Engine">
                        <option value="">⚙ {{ __('lamgame.aichat.engine_none') }}</option>
                        @foreach ($engines as $slug => $engine)
                            <option value="{{ $slug }}">{{ $engine['name'] }}</option>
                        @endforeach
                    </select>
                    <button type="button" class="afg-chip" id="afg-prompts-btn">✨ {{ __('lamgame.aichat.prompts') }}</button>
                    <button type="button" class="afg-chip" id="afg-assets-btn">📎 {{ __('lamgame.aichat.assets') }}</button>
                    <span id="afg-attached" style="display:contents"></span>
                    <span class="afg-quota" id="afg-quota"></span>
                </div>
                <div class="afg-row">
                    <textarea class="afg-input" id="afg-input" rows="1" placeholder="{{ __('lamgame.aichat.input_ph') }}" aria-label="{{ __('lamgame.aichat.input_ph') }}"></textarea>
                    <button type="button" class="afg-send" id="afg-send" aria-label="Send">➤</button>
                </div>
            </div>
        </div>
    </main>
</div>

<dialog class="afg-modal" id="afg-modal">
    <div class="afg-modal__head">
        <h2>{{ __('lamgame.aichat.assets_title') }}</h2>
        <button type="button" id="afg-modal-close" aria-label="{{ __('lamgame.aichat.close') }}">✕</button>
    </div>
    <div class="afg-tabs" role="tablist">
        <button type="button" class="afg-tab active" data-tab="products">{{ __('lamgame.aichat.tab_products') }}</button>
        <button type="button" class="afg-tab" data-tab="results">{{ __('lamgame.aichat.tab_results') }}</button>
    </div>
    <ul class="afg-list" id="afg-asset-list"></ul>
    <p class="afg-modal__note">{{ __('lamgame.aichat.assets_note') }}</p>
</dialog>

{{-- T-018: prompt library --}}
<dialog class="afg-modal" id="afg-prompts">
    <div class="afg-modal__head">
        <h2>✨ {{ __('lamgame.aichat.prompts_title') }}</h2>
        <button type="button" data-close aria-label="{{ __('lamgame.aichat.close') }}">✕</button>
    </div>
    <input type="search" class="afg-search" id="afg-prompt-search" placeholder="{{ __('lamgame.aichat.search_ph') }}" aria-label="{{ __('lamgame.aichat.search_ph') }}">
    <div class="afg-tabs afg-tabs--scroll" id="afg-prompt-tabs" role="tablist">
        <button type="button" class="afg-tab active" data-cat="">{{ __('lamgame.aichat.all') }}</button>
        @foreach ($prompts['categories'] as $cat)
            <button type="button" class="afg-tab" data-cat="{{ $cat['slug'] }}">{{ $cat['icon'] }} {{ $cat['name'] }}</button>
        @endforeach
    </div>
    <ul class="afg-list" id="afg-prompt-list"></ul>
    <p class="afg-modal__note">{{ __('lamgame.aichat.prompts_note') }}</p>
</dialog>

<dialog class="afg-modal" id="afg-guide">
    <div class="afg-modal__head">
        <h2>{{ __('lamgame.aichat.guide_title') }}</h2>
        <button type="button" data-close aria-label="{{ __('lamgame.aichat.close') }}">✕</button>
    </div>
    <ol class="afg-guide">
        @foreach (__('lamgame.aichat.guide_items') as $tip)
            <li>{{ $tip }}</li>
        @endforeach
    </ol>
</dialog>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/marked/12.0.0/marked.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/dompurify/3.1.6/purify.min.js"></script>
<script>
(() => {
const T = @json(__('lamgame.aichat'));
const API = {
    message: @json(url('/api/v1/ai-chat/message')),
    sessions: @json(url('/api/v1/ai-chat/sessions')),
    assets: @json(url('/api/v1/ai-chat/assets')),
    dashboard: @json(url('/api/v1/ai-tools/dashboard')),
};
const AUTH_TOKEN = @json($token);
const IS_GUEST = AUTH_TOKEN === '';
const LOGIN_URL = @json(route('lamgame.ai-chat', ['login' => 1]));
const MAX_ASSETS = @json((int) config('ai-tools.context.max_assets', 3));
const ENGINES = @json(array_keys($engines));
const ENGINE_NAMES = @json(array_map(fn ($e) => $e['name'], $engines));
const PROMPTS = @json($prompts['prompts']);
const UPGRADE_PLANS = @json($upgradePlans);
const PRICING_URL = @json(route('lamgame.ai-tools') . '#pricing');

const $ = (id) => document.getElementById(id);
const root = $('afg'), msgsEl = $('afg-msgs'), inputEl = $('afg-input'), sendBtn = $('afg-send');
const typingEl = $('afg-typing'), typingNote = $('afg-typing-note'), welcomeEl = $('afg-welcome');
const histEl = $('afg-hist'), engineEl = $('afg-engine'), attachedEl = $('afg-attached');
const modal = $('afg-modal'), assetList = $('afg-asset-list');

let sessionId = null, isLoading = false, typingTimer = null;
// On phones, focusing opens the keyboard and scrolls the page; only auto-focus on larger screens.
const canAutoFocus = window.matchMedia('(min-width: 769px)').matches;
const focusInput = () => { if (canAutoFocus) inputEl.focus({preventScroll: true}); };
let attached = [];          // [{id, title}]
let templateId = null;      // T-018: library prompt the current question started from
let promptCat = '';
let assetsData = null, assetTab = 'products';
const tr = (key, vars = {}) => Object.entries(vars).reduce((s, [k, v]) => s.replace(':' + k, v), T[key] || key);

// ---------- API ----------
function api(url, opts = {}) {
    return fetch(url, {
        ...opts,
        headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'Authorization': 'Bearer ' + AUTH_TOKEN, ...(opts.headers || {})},
    });
}

// ---------- Rendering ----------
function renderMarkdown(text) {
    const html = marked.parse(String(text || '').replace(/!\[([^\]]*)\]\(\/assets\//g, '![$1](/ohha-ai/assets/'));
    return window.DOMPurify ? DOMPurify.sanitize(html) : html;
}

function addMessage(text, role, isError = false) {
    welcomeEl.style.display = 'none';
    const div = document.createElement('div');
    div.className = 'afg-msg ' + role + (isError ? ' err' : '');
    if (role === 'bot') {
        div.innerHTML = renderMarkdown(text);
        div.querySelectorAll('pre code').forEach(b => { try { hljs.highlightElement(b); } catch (e) {} });
        div.querySelectorAll('pre').forEach(pre => {
            const btn = document.createElement('button');
            btn.className = 'afg-copy';
            btn.type = 'button';
            btn.textContent = 'Copy';
            btn.onclick = () => {
                navigator.clipboard.writeText(pre.querySelector('code')?.textContent ?? pre.textContent);
                btn.textContent = '✓';
                setTimeout(() => btn.textContent = 'Copy', 2000);
            };
            pre.appendChild(btn);
        });
    } else {
        div.textContent = text;
    }
    msgsEl.insertBefore(div, typingEl);
    scrollBottom();
}

function clearMessages() {
    msgsEl.querySelectorAll('.afg-msg').forEach(el => el.remove());
    welcomeEl.style.display = '';
}

function scrollBottom() {
    setTimeout(() => msgsEl.scrollTop = msgsEl.scrollHeight, 30);
}

// ---------- Thinking indicator (T-016) ----------
function startTyping() {
    const t0 = Date.now();
    const render = () => {
        const s = Math.floor((Date.now() - t0) / 1000);
        typingNote.textContent = tr(s < 15 ? 'thinking' : 'thinking_slow', {s});
    };
    render();
    typingEl.classList.add('show');
    typingTimer = setInterval(render, 1000);
    scrollBottom();
}

function stopTyping() {
    clearInterval(typingTimer);
    typingTimer = null;
    typingEl.classList.remove('show');
}

function setLoading(on) {
    isLoading = on;
    sendBtn.disabled = on;
    inputEl.disabled = on;
}

window.addEventListener('beforeunload', (e) => {
    if (isLoading) { e.preventDefault(); e.returnValue = ''; }
});

// ---------- Session URL ----------
function setSession(id) {
    sessionId = id;
    const url = new URL(location.href);
    url.searchParams.delete('login');
    if (id) url.searchParams.set('c', id); else url.searchParams.delete('c');
    history.replaceState(null, '', url);
    histEl.querySelectorAll('.afg-hist__item').forEach(el => el.classList.toggle('active', el.dataset.id === id));
}

// ---------- Send ----------
async function sendMessage() {
    const msg = inputEl.value.trim();
    if (!msg || isLoading) return;

    if (IS_GUEST) {
        sessionStorage.setItem('afg_pending', msg);
        location.href = LOGIN_URL;
        return;
    }

    addMessage(msg, 'user');
    const sentTemplateId = templateId;
    templateId = null;
    inputEl.value = '';
    autoSize();
    setLoading(true);
    startTyping();

    const startedAt = performance.now();
    window.trackRevenueEvent?.('ai_tool_run', {tool_type: 'chat'});

    // T-015: give up after 100 s (Cloudflare closes requests at 100 s) with a clear message.
    const controller = new AbortController();
    const abortTimer = setTimeout(() => controller.abort(), 100000);
    const isNew = !sessionId;

    try {
        const r = await api(API.message, {
            method: 'POST',
            signal: controller.signal,
            body: JSON.stringify({
                message: msg,
                session_id: sessionId,
                persona: 'game',
                context: {engine: engineEl.value || null, assets: attached.map(a => a.id)},
                prompt_template_id: sentTemplateId,
            }),
        });
        const d = await r.json().catch(() => ({}));

        if (d.session_id) setSession(d.session_id);

        if (r.ok) {
            addMessage(d.response, 'bot');
            window.trackRevenueEvent?.('ai_tool_success', {tool_type: 'chat', duration_ms: Math.round(performance.now() - startedAt)});
            loadQuota();
        } else {
            window.trackRevenueEvent?.(r.status === 403 ? 'ai_quota_blocked' : 'ai_tool_error', {tool_type: 'chat', error_code: d.error || ('http_' + r.status)});
            const firstError = d.errors ? Object.values(d.errors)[0]?.[0] : null;
            if (r.status === 403 && d.error === 'quota_exceeded') {
                showPaywall(d.quota || {});
            } else {
                addMessage('⚠️ ' + (firstError || d.detail || d.message || T.err_retry), 'bot', true);
            }
        }
        if (isNew && d.session_id) loadSessions();
    } catch (e) {
        const timedOut = e && e.name === 'AbortError';
        window.trackRevenueEvent?.('ai_tool_error', {tool_type: 'chat', error_code: timedOut ? 'timeout' : 'network'});
        addMessage(timedOut ? T.err_timeout : T.err_conn, 'bot', true);
    }

    clearTimeout(abortTimer);
    stopTyping();
    setLoading(false);
    focusInput();
}

// ---------- History ----------
function groupLabel(iso) {
    const days = (Date.now() - new Date(iso).getTime()) / 86400000;
    const d = new Date(iso), now = new Date();
    if (d.toDateString() === now.toDateString()) return T.today;
    return days <= 7 ? T.week : T.older;
}

async function loadSessions() {
    if (IS_GUEST) return;
    try {
        const r = await api(API.sessions);
        if (!r.ok) return;
        const d = await r.json();
        histEl.innerHTML = '';
        if (!d.data || !d.data.length) {
            histEl.innerHTML = '<p class="afg-hist__empty"></p>';
            histEl.firstChild.textContent = T.no_history;
            return;
        }
        let lastGroup = null;
        d.data.forEach(s => {
            const g = groupLabel(s.last_message_at);
            if (g !== lastGroup) {
                const h = document.createElement('div');
                h.className = 'afg-hist__group';
                h.textContent = g;
                histEl.appendChild(h);
                lastGroup = g;
            }
            const item = document.createElement('div');
            item.className = 'afg-hist__item' + (s.session_id === sessionId ? ' active' : '');
            item.dataset.id = s.session_id;
            const link = document.createElement('button');
            link.type = 'button';
            link.className = 'afg-hist__link';
            link.textContent = s.title || '…';
            link.title = s.title || '';
            link.onclick = () => { openSession(s.session_id); root.classList.remove('side-open'); };
            const del = document.createElement('button');
            del.type = 'button';
            del.className = 'afg-hist__del';
            del.textContent = '✕';
            del.title = T.delete_chat;
            del.onclick = () => deleteSession(s.session_id);
            item.append(link, del);
            histEl.appendChild(item);
        });
    } catch (e) {}
}

async function openSession(id) {
    if (isLoading) return;
    try {
        const r = await api(API.sessions + '/' + encodeURIComponent(id));
        if (!r.ok) throw new Error('http_' + r.status);
        const d = await r.json();
        clearMessages();
        d.messages.forEach(m => {
            addMessage(m.prompt, 'user');
            if (m.status === 'completed') addMessage(m.response, 'bot');
            else addMessage('⚠️ ' + T.err_retry, 'bot', true);
        });
        const ctx = d.context || {};
        if (ctx.engine && ENGINES.includes(ctx.engine)) { engineEl.value = ctx.engine; }
        setSession(id);
    } catch (e) {
        setSession(null);
        addMessage('⚠️ ' + T.load_failed, 'bot', true);
    }
}

async function deleteSession(id) {
    if (!confirm(T.delete_confirm)) return;
    const r = await api(API.sessions + '/' + encodeURIComponent(id), {method: 'DELETE'}).catch(() => null);
    if (r && (r.ok || r.status === 404)) {
        if (id === sessionId) newChat();
        loadSessions();
    }
}

function newChat() {
    if (isLoading) return;
    clearMessages();
    setSession(null);
    attached = [];
    templateId = null;
    renderAttached();
    root.classList.remove('side-open');
    focusInput();
}

// ---------- Engine ----------
engineEl.value = ENGINES.includes(localStorage.getItem('afg_engine')) ? localStorage.getItem('afg_engine') : '';
engineEl.addEventListener('change', () => localStorage.setItem('afg_engine', engineEl.value));

// ---------- Assets ----------
function renderAttached() {
    attachedEl.innerHTML = '';
    attached.forEach(a => {
        const chip = document.createElement('span');
        chip.className = 'afg-chip afg-chip--asset';
        const label = document.createElement('span');
        label.textContent = a.title;
        label.title = a.title;
        const x = document.createElement('button');
        x.type = 'button';
        x.textContent = '×';
        x.setAttribute('aria-label', T.delete_chat);
        x.onclick = () => { attached = attached.filter(b => b.id !== a.id); renderAttached(); };
        chip.append(label, x);
        attachedEl.appendChild(chip);
    });
}

function renderAssetList() {
    assetList.innerHTML = '';
    const items = (assetsData && assetsData[assetTab]) || [];
    if (!items.length) {
        const li = document.createElement('li');
        li.className = 'afg-empty';
        li.textContent = assetTab === 'products' ? T.no_products : T.no_results;
        assetList.appendChild(li);
        return;
    }
    items.forEach(it => {
        const li = document.createElement('li');
        li.className = attached.some(a => a.id === it.id) ? 'picked' : '';
        const title = document.createElement('strong');
        title.textContent = it.title;
        const meta = document.createElement('small');
        meta.textContent = assetTab === 'products'
            ? [it.engine, it.genre, it.summary].filter(Boolean).join(' · ')
            : [it.tool_type, it.created_at ? new Date(it.created_at).toLocaleDateString() : ''].filter(Boolean).join(' · ');
        li.append(title, meta);
        li.onclick = () => {
            if (attached.some(a => a.id === it.id)) {
                attached = attached.filter(a => a.id !== it.id);
            } else if (attached.length >= MAX_ASSETS) {
                alert(T.assets_max);
                return;
            } else {
                attached.push({id: it.id, title: it.title});
            }
            renderAttached();
            renderAssetList();
        };
        assetList.appendChild(li);
    });
}

async function openAssets() {
    if (IS_GUEST) { location.href = LOGIN_URL; return; }
    modal.showModal();
    if (!assetsData) {
        assetList.innerHTML = '<li class="afg-empty">…</li>';
        try {
            const r = await api(API.assets);
            assetsData = r.ok ? await r.json() : {products: [], results: []};
        } catch (e) {
            assetsData = {products: [], results: []};
        }
    }
    renderAssetList();
}

$('afg-assets-btn').onclick = openAssets;
$('afg-modal-close').onclick = () => modal.close();
modal.addEventListener('click', (e) => { if (e.target === modal) modal.close(); });
document.querySelectorAll('.afg-tab').forEach(tab => tab.onclick = () => {
    document.querySelectorAll('.afg-tab').forEach(t => t.classList.toggle('active', t === tab));
    assetTab = tab.dataset.tab;
    renderAssetList();
});

// ---------- Quota ----------
async function loadQuota() {
    if (IS_GUEST) return;
    try {
        const r = await api(API.dashboard);
        if (!r.ok) return;
        const q = (await r.json()).quota?.ai_chat; // T-020
        if (q) $('afg-quota').textContent = tr('quota', {used: q.used, limit: q.limit === -1 ? '∞' : q.limit});
    } catch (e) {}
}

// ---------- Input ----------
function autoSize() {
    inputEl.style.height = 'auto';
    inputEl.style.height = Math.min(inputEl.scrollHeight, 200) + 'px';
}
inputEl.addEventListener('input', autoSize);
inputEl.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); sendMessage(); }
});
sendBtn.onclick = sendMessage;
$('afg-new').onclick = newChat;
$('afg-menu').onclick = () => root.classList.add('side-open');
$('afg-backdrop').onclick = () => root.classList.remove('side-open');
// ---------- Paywall (T-108) ----------
function showPaywall(quota) {
    welcomeEl.style.display = 'none';
    msgsEl.querySelectorAll('.afg-paywall').forEach(el => el.remove());
    const current = UPGRADE_PLANS.find(p => p.slug === quota.plan);
    const plans = UPGRADE_PLANS.filter(p => !current || p.price > current.price);
    const box = document.createElement('div');
    box.className = 'afg-msg bot afg-paywall';
    const h = document.createElement('strong');
    h.textContent = tr('pw_title', {used: quota.limit ?? quota.used ?? ''});
    const sub = document.createElement('p');
    sub.textContent = T.pw_sub;
    box.append(h, sub);
    const grid = document.createElement('div');
    grid.className = 'afg-paywall__plans';
    plans.forEach(p => {
        const card = document.createElement('a');
        card.className = 'afg-paywall__plan';
        card.href = p.url;
        card.addEventListener('click', () => window.trackRevenueEvent?.('subscribe_click', {plan: p.slug, source: 'ai_quota_paywall'}));
        const name = document.createElement('b'); name.textContent = p.name;
        const price = document.createElement('span'); price.className = 'afg-paywall__price'; price.textContent = p.price_label;
        const usd = document.createElement('small'); usd.textContent = p.charged_label || '';
        const chat = document.createElement('span'); chat.textContent = p.chat === -1 ? T.pw_unlimited : tr('pw_chat', {n: p.chat});
        const cta = document.createElement('span'); cta.className = 'afg-paywall__cta'; cta.textContent = tr('pw_cta', {name: p.name});
        card.append(name, price, usd, chat, cta);
        grid.appendChild(card);
    });
    box.appendChild(grid);
    const foot = document.createElement('p');
    foot.className = 'afg-paywall__foot';
    const cmp = document.createElement('a'); cmp.href = PRICING_URL; cmp.textContent = T.pw_compare;
    foot.append(T.pw_paypal + ' ', cmp);
    box.appendChild(foot);
    msgsEl.insertBefore(box, typingEl);
    scrollBottom();
    window.trackRevenueEvent?.('paywall_view', {source: 'ai_quota', plan: quota.plan || ''});
}

// ---------- Prompt library (T-018) ----------
function applyPrompt(p) {
    const engineName = ENGINE_NAMES[engineEl.value] || T.engine_placeholder;
    inputEl.value = String(p.body || '').split('{engine}').join(engineName);
    templateId = p.id;
    autoSize();
    inputEl.focus({preventScroll: true});
    // Select the first [placeholder] so the user can type over it.
    const start = inputEl.value.indexOf('[');
    const end = start >= 0 ? inputEl.value.indexOf(']', start) : -1;
    if (start >= 0 && end > start) inputEl.setSelectionRange(start, end + 1);
}

function renderPrompts() {
    const list = $('afg-prompt-list');
    const q = $('afg-prompt-search').value.trim().toLowerCase();
    const engine = engineEl.value;
    const items = PROMPTS.filter(p =>
        (!promptCat || p.category === promptCat)
        && (!engine || !p.engines || p.engines.includes(engine))
        && (!q || (p.title + ' ' + (p.description || '') + ' ' + p.body).toLowerCase().includes(q)));
    list.innerHTML = '';
    if (!items.length) {
        const li = document.createElement('li');
        li.className = 'afg-empty';
        li.textContent = T.no_prompts;
        list.appendChild(li);
        return;
    }
    items.forEach(p => {
        const li = document.createElement('li');
        const title = document.createElement('strong');
        title.textContent = p.title;
        li.appendChild(title);
        if (p.description) {
            const d = document.createElement('small');
            d.className = 'afg-prompt-desc';
            d.textContent = p.description;
            li.appendChild(d);
        }
        li.onclick = () => { $('afg-prompts').close(); applyPrompt(p); };
        list.appendChild(li);
    });
}

$('afg-prompts-btn').onclick = () => { renderPrompts(); $('afg-prompts').showModal(); };
$('afg-prompt-search').addEventListener('input', renderPrompts);
document.querySelectorAll('#afg-prompt-tabs .afg-tab').forEach(tab => tab.onclick = () => {
    document.querySelectorAll('#afg-prompt-tabs .afg-tab').forEach(t => t.classList.toggle('active', t === tab));
    promptCat = tab.dataset.cat;
    renderPrompts();
});
$('afg-guide-btn').onclick = () => $('afg-guide').showModal();
document.querySelectorAll('#afg-prompts, #afg-guide').forEach(d => {
    d.querySelector('[data-close]').onclick = () => d.close();
    d.addEventListener('click', (e) => { if (e.target === d) d.close(); });
});
document.querySelectorAll('[data-prompt-id]').forEach(b => b.onclick = () => {
    const p = PROMPTS.find(x => String(x.id) === b.dataset.promptId);
    if (p) applyPrompt(p);
});
inputEl.addEventListener('input', () => { if (!inputEl.value.trim()) templateId = null; });

// ---------- Boot ----------
window.trackRevenueEvent?.('view_ai_dashboard', {}, 'ai-dashboard-view');
const pending = sessionStorage.getItem('afg_pending');
if (pending && !IS_GUEST) {
    sessionStorage.removeItem('afg_pending');
    inputEl.value = pending;
    autoSize();
}
const bootUrl = new URL(location.href);
if (bootUrl.searchParams.has('login')) { bootUrl.searchParams.delete('login'); history.replaceState(null, '', bootUrl); }
const startId = bootUrl.searchParams.get('c');
if (startId && !IS_GUEST && /^[A-Za-z0-9-]{1,36}$/.test(startId)) openSession(startId);
loadSessions();
loadQuota();
focusInput();
})();
</script>
@endpush
