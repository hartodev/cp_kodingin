@extends('admin.layouts.app')

@section('title', 'Pratinjau HP')
@section('page_title', 'Pratinjau HP')

@section('content')
<div class="data-section">
    <form method="GET" action="{{ route('admin.mobile-preview') }}" class="mp-toolbar">
        <label>Aplikasi
            <select name="app" class="form-control" onchange="this.form.submit()">
                @forelse ($apps as $a)
                    <option value="{{ $a->key }}" @selected($app && $app->id === $a->id)>{{ $a->name }} ({{ $a->key }})</option>
                @empty
                    <option value="">Belum ada aplikasi</option>
                @endforelse
            </select>
        </label>
        <label>Sumber
            <select name="source" class="form-control" onchange="this.form.submit()">
                <option value="published" @selected($source === 'published')>Publikasi aktif (yang dilihat pengguna)</option>
                <option value="frozen" @selected($source === 'frozen')>Versi beku terbaru (belum dipublikasikan)</option>
            </select>
        </label>
        <label class="mp-check"><input type="checkbox" id="mpDark"> Mode gelap</label>
        <label class="mp-check"><input type="checkbox" id="mpInspect" checked> Klik komponen untuk melihat detail</label>
        @if ($app)
            <a class="btn-secondary" href="{{ route('admin.applications.edit', $app) }}"><i class="fas fa-pen"></i> Kelola aplikasi</a>
        @endif
    </form>
    @if ($meta)
        <p class="rv-muted" style="margin:.5rem 0 0">Publikasi v{{ $meta['version'] }} &middot; @wib($meta['published_at'], 'd M Y H:i') WIB{{ $meta['note'] ? ' - ' . $meta['note'] : '' }}</p>
    @endif
</div>

@foreach ($errors_ as $e)
    <div class="mp-alert is-fail"><strong>{{ $e['section'] }}:</strong> {{ $e['message'] }}</div>
@endforeach
@foreach ($warnings as $w)
    <div class="mp-alert is-warn"><strong>{{ $w['section'] }}:</strong> {{ $w['message'] }}</div>
@endforeach

@if ($snapshot)
<div class="mp-wrap">
    <div class="mp-phone-col">
        <div class="mp-phone" id="mpPhone">
            <div class="mp-status"><span id="mpClock">09:41</span><span><i class="fas fa-signal"></i> <i class="fas fa-wifi"></i> <i class="fas fa-battery-three-quarters"></i></span></div>
            <div class="mp-appbar" id="mpAppbar">
                <button type="button" class="mp-back" id="mpBack" title="Kembali"><i class="fas fa-arrow-left"></i></button>
                <img id="mpLogo" alt="" hidden>
                <span id="mpTitle"></span>
            </div>
            <div class="mp-screen" id="mpScreen"></div>
            <nav class="mp-bottom" id="mpBottom"></nav>
            <div class="mp-toast" id="mpToast" hidden></div>
        </div>
        <p class="rv-muted mp-note">Tampilan ini perkiraan dari snapshot yang sama dengan yang dibaca Flutter. Data yang perlu login diisi contoh.</p>
    </div>

    <div class="mp-side">
        <div class="data-section">
            <div class="section-header"><div class="section-title">Halaman</div></div>
            <div id="mpPages" class="mp-pages"></div>
            <p class="rv-muted" style="font-size:.8rem;margin-top:.5rem">
                <span class="mp-tag t-template">template</span> dari Template &middot;
                <span class="mp-tag t-layout">layout</span> dari Layout (menimpa template)
            </p>
        </div>
        <div class="data-section">
            <div class="section-header"><div class="section-title">Komponen dipilih</div></div>
            <div id="mpInfo" class="rv-muted">Klik salah satu bagian di layar HP.</div>
        </div>
        <div class="data-section">
            <div class="section-header"><div class="section-title">Ringkasan snapshot</div></div>
            <table class="mp-kv">
                <tr><td>Aplikasi</td><td>{{ $snapshot['application']['name'] ?? '-' }} v{{ $snapshot['application']['version'] ?? '-' }}</td></tr>
                <tr><td>Tema</td><td>{{ $snapshot['theme']['name'] ?? '-' }} v{{ $snapshot['theme']['version'] ?? '-' }} ({{ $snapshot['theme']['default_mode'] ?? 'system' }})</td></tr>
                <tr><td>Template</td><td>{{ $snapshot['template']['name'] ?? '-' }} v{{ $snapshot['template']['version'] ?? '-' }}</td></tr>
                <tr><td>Navigasi</td><td>{{ collect($snapshot['navigation'] ?? [])->map(fn ($n) => $n['role'] . ': ' . $n['key'])->implode(', ') ?: '-' }}</td></tr>
                <tr><td>Komponen</td><td>{{ collect($snapshot['components'] ?? [])->pluck('key')->implode(', ') }}</td></tr>
                <tr><td>Data source</td><td>{{ collect($snapshot['data_sources'] ?? [])->map(fn ($d) => $d['key'] . ($d['requires_auth'] ? ' (login)' : ''))->implode(', ') ?: '-' }}</td></tr>
            </table>
            @if ($app)
                <p style="margin-top:.6rem;font-size:.8rem">API untuk Flutter: <code>/api/v1/app/{{ $app->key }}/mobile/config</code></p>
            @endif
        </div>
    </div>
</div>

<style>
.mp-toolbar { display:flex; flex-wrap:wrap; gap:.75rem 1rem; align-items:flex-end; }
.mp-toolbar label { display:flex; flex-direction:column; gap:.25rem; font-size:.8rem; }
.mp-toolbar .mp-check { flex-direction:row; align-items:center; gap:.4rem; }
.mp-alert { padding:.6rem .9rem; border-radius:8px; margin-bottom:.6rem; font-size:.85rem; }
.mp-alert.is-fail { background:rgba(239,68,68,.12); color:#B91C1C; }
.mp-alert.is-warn { background:rgba(245,158,11,.12); color:#92400E; }
.mp-wrap { display:flex; gap:1.5rem; align-items:flex-start; flex-wrap:wrap; }
.mp-phone-col { flex:0 0 auto; }
.mp-side { flex:1 1 320px; min-width:280px; }
.mp-note { max-width:390px; font-size:.75rem; text-align:center; }
.mp-phone { --c-primary:#1F3864; --c-secondary:#2E75B6; --c-bg:#F8F9FA; --c-surface:#fff; --c-text:#212529; --c-muted:#6C757D; --c-button:#1F3864; --c-border:#DEE2E6; --c-appbar:#1F3864; --c-nav:#fff; --r-md:8px; --r-lg:16px;
    width:390px; height:800px; border:12px solid #111; border-radius:44px; background:var(--c-bg); color:var(--c-text); position:relative; overflow:hidden; display:flex; flex-direction:column; box-shadow:0 20px 50px rgba(0,0,0,.25); font-size:14px; }
.mp-status { height:30px; display:flex; justify-content:space-between; align-items:center; padding:0 22px; font-size:12px; font-weight:600; background:var(--c-appbar); color:#fff; }
.mp-appbar { height:52px; display:flex; align-items:center; gap:.6rem; padding:0 14px; background:var(--c-appbar); color:#fff; font-weight:600; font-size:17px; }
.mp-appbar img { height:28px; width:auto; }
.mp-back { background:none; border:0; color:#fff; font-size:16px; cursor:pointer; padding:4px; }
.mp-screen { flex:1; overflow-y:auto; }
.mp-bottom { display:flex; border-top:1px solid var(--c-border); background:var(--c-nav); }
.mp-bottom button { flex:1; background:none; border:0; padding:8px 2px 10px; color:var(--c-muted); font-size:11px; display:flex; flex-direction:column; align-items:center; gap:3px; cursor:pointer; }
.mp-bottom button i { font-size:18px; }
.mp-bottom button.on { color:var(--c-primary); font-weight:600; }
.mp-toast { position:absolute; left:20px; right:20px; bottom:80px; background:rgba(0,0,0,.82); color:#fff; padding:10px 14px; border-radius:10px; font-size:12px; text-align:center; }
.mp-node { position:relative; }
.mp-inspect .mp-node:hover { outline:1px dashed rgba(59,130,246,.7); outline-offset:1px; cursor:pointer; }
.mp-node.mp-sel { outline:2px solid #3B82F6 !important; outline-offset:1px; }
.mp-col { display:flex; flex-direction:column; }
.mp-row { display:flex; flex-direction:row; align-items:center; }
.mp-grid { display:grid; }
.mp-h { font-size:22px; font-weight:700; } .mp-sh { font-size:17px; font-weight:600; } .mp-cap { font-size:12px; color:var(--c-muted); }
.mp-welcome { border-radius:var(--r-lg); padding:18px; color:#fff; background:var(--c-primary); display:flex; align-items:center; gap:12px; }
.mp-welcome.grad { background:linear-gradient(135deg,var(--c-primary),var(--c-secondary)); }
.mp-avatar { width:44px; height:44px; border-radius:50%; background:rgba(255,255,255,.3); display:flex; align-items:center; justify-content:center; font-weight:700; flex:0 0 auto; }
.mp-search { display:flex; align-items:center; gap:8px; background:var(--c-surface); border:1px solid var(--c-border); border-radius:999px; padding:10px 14px; color:var(--c-muted); }
.mp-banner { border-radius:var(--r-lg); overflow:hidden; position:relative; background:var(--c-border); }
.mp-banner img { width:100%; height:100%; display:block; }
.mp-banner .mp-cap-over { position:absolute; left:0; right:0; bottom:0; padding:10px 12px; background:linear-gradient(transparent,rgba(0,0,0,.6)); color:#fff; font-weight:600; }
.mp-dots { position:absolute; top:8px; right:10px; display:flex; gap:4px; } .mp-dots span { width:6px; height:6px; border-radius:50%; background:rgba(255,255,255,.5); } .mp-dots span.on { background:#fff; }
.mp-card { background:var(--c-surface); border:1px solid var(--c-border); border-radius:var(--r-md); padding:12px; }
.mp-quick { display:grid; gap:10px; text-align:center; }
.mp-quick div { cursor:pointer; font-size:11px; }
.mp-quick i { width:46px; height:46px; border-radius:14px; display:flex; align-items:center; justify-content:center; margin:0 auto 4px; background:color-mix(in srgb, var(--c-primary) 14%, transparent); color:var(--c-primary); font-size:18px; }
.mp-stat .v { font-size:22px; font-weight:700; } .mp-stat .t { font-size:12px; color:var(--c-muted); display:flex; justify-content:space-between; }
.mp-list .it { display:flex; gap:10px; padding:9px 0; border-bottom:1px solid var(--c-border); } .mp-list .it:last-child { border-bottom:0; }
.mp-list .ic { width:34px; height:34px; border-radius:50%; background:color-mix(in srgb, var(--c-primary) 14%, transparent); color:var(--c-primary); display:flex; align-items:center; justify-content:center; flex:0 0 auto; }
.mp-list .tt { font-weight:600; } .mp-list .st { font-size:12px; color:var(--c-muted); display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
.mp-table { width:100%; border-collapse:collapse; font-size:12px; } .mp-table th { text-align:left; color:var(--c-muted); font-weight:600; border-bottom:1px solid var(--c-border); padding:6px 4px; } .mp-table td { padding:7px 4px; border-bottom:1px solid var(--c-border); }
.mp-btn { border-radius:var(--r-md); padding:11px 16px; font-weight:600; cursor:pointer; border:1px solid var(--c-button); background:var(--c-button); color:#fff; display:inline-flex; gap:6px; align-items:center; justify-content:center; font-size:14px; }
.mp-btn.outlined { background:transparent; color:var(--c-button); } .mp-btn.text { background:transparent; border-color:transparent; color:var(--c-button); } .mp-btn.full { width:100%; }
.mp-field { display:flex; flex-direction:column; gap:4px; margin-bottom:10px; font-size:12px; }
.mp-field input, .mp-field textarea { border:1px solid var(--c-border); border-radius:var(--r-md); padding:9px 10px; background:var(--c-surface); color:var(--c-text); font:inherit; }
.mp-unknown { border:1px dashed var(--c-muted); border-radius:8px; padding:10px; font-size:12px; color:var(--c-muted); text-align:center; }
.mp-bar { display:flex; align-items:flex-end; gap:6px; } .mp-bar div { flex:1; background:var(--c-primary); border-radius:4px 4px 0 0; min-height:2px; }
.mp-pages { display:flex; flex-wrap:wrap; gap:.4rem; } .mp-pages button { border:1px solid #ddd; background:#fff; border-radius:999px; padding:.3rem .75rem; cursor:pointer; font-size:.8rem; } .mp-pages button.on { border-color:#3B82F6; color:#3B82F6; font-weight:600; }
.mp-tag { font-size:.68rem; padding:1px 6px; border-radius:6px; } .t-template { background:#E0E7FF; color:#3730A3; } .t-layout { background:#DCFCE7; color:#166534; }
.mp-kv { width:100%; font-size:.82rem; } .mp-kv td { padding:4px 6px; vertical-align:top; } .mp-kv td:first-child { color:#888; width:110px; }
.mp-json { background:#0f172a; color:#e2e8f0; padding:10px; border-radius:8px; font-size:.75rem; max-height:320px; overflow:auto; white-space:pre-wrap; }
@media (max-width: 480px) { .mp-phone { width:100%; } }
</style>

<script>
(function () {
    var SNAP = @json($snapshot);
    var ASSETS = @json((object) $assetUrls);
    var VIEWER = @json($viewer);
    var ICONS = { home:'fa-home', dashboard:'fa-th-large', search:'fa-search', user:'fa-user', users:'fa-users', settings:'fa-cog', book:'fa-book', bell:'fa-bell', cart:'fa-shopping-cart', heart:'fa-heart', chart:'fa-chart-bar', list:'fa-list', grid:'fa-th', calendar:'fa-calendar-alt', file:'fa-file-alt', mail:'fa-envelope', info:'fa-info-circle', help:'fa-question-circle', star:'fa-star', menu:'fa-bars', logout:'fa-sign-out-alt', bookmark:'fa-bookmark', message:'fa-comment', video:'fa-video', award:'fa-award' };
    var SAMPLE_AUTH = { enrolled_courses: 3, unread_notifications: 2, total_orders: 4, pending_orders: 1 };

    var phone = document.getElementById('mpPhone');
    var screen = document.getElementById('mpScreen');
    var info = document.getElementById('mpInfo');
    var pages = {}; (SNAP.pages || []).forEach(function (p) { pages[p.key] = p; });
    var sources = {}; (SNAP.data_sources || []).forEach(function (d) { sources[d.key] = d; });
    var cache = {}; var history = []; var current = null; var timers = [];
    var primaryNav = (SNAP.navigation || []).filter(function (n) { return n.role === 'primary'; })[0] || null;

    function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text !== undefined && text !== null) e.textContent = String(text); return e; }
    function icon(key) { return el('i', 'fas ' + (ICONS[key] || 'fa-circle')); }
    function px(v) { return (typeof v === 'number' ? v : 0) + 'px'; }
    function box(v) { return v && typeof v === 'object' ? [v.top, v.right, v.bottom, v.left].map(px).join(' ') : null; }
    function toast(msg) { var t = document.getElementById('mpToast'); t.textContent = msg; t.hidden = false; clearTimeout(t._h); t._h = setTimeout(function () { t.hidden = true; }, 2200); }
    function title(key) {
        var found = null;
        if (primaryNav) (primaryNav.items || []).forEach(function (i) { if (i.target && i.target.value === key) found = i.label; });
        if (found) return found;
        if (key === 'home') return SNAP.application.name || 'Beranda';
        return key.charAt(0).toUpperCase() + key.slice(1).replace(/[-_]/g, ' ');
    }

    // ---------------------------------------------------------- tema
    function applyTheme() {
        var dark = document.getElementById('mpDark').checked;
        var t = (SNAP.theme && SNAP.theme.tokens) || {};
        var c = ((dark ? t.dark : t.light) || {}).colors || {};
        var map = { primary:'--c-primary', secondary:'--c-secondary', background:'--c-bg', surface:'--c-surface', text_primary:'--c-text', text_secondary:'--c-muted', button:'--c-button', border:'--c-border', app_bar:'--c-appbar', navigation:'--c-nav' };
        Object.keys(map).forEach(function (k) { if (c[k]) phone.style.setProperty(map[k], c[k]); });
        if (t.radius) { phone.style.setProperty('--r-md', px(t.radius.md)); phone.style.setProperty('--r-lg', px(t.radius.lg)); }
        if (t.typography) { phone.style.fontFamily = (t.typography.font_family || 'Roboto') + ', system-ui, sans-serif'; phone.style.fontSize = px(t.typography.body_size || 14); }
    }

    // ---------------------------------------------------------- data source
    function load(key) {
        var ds = sources[key];
        if (!ds) return Promise.resolve({ items: [], note: 'data source "' + key + '" tidak ada' });
        if (ds.requires_auth) {
            return Promise.resolve({ items: [SAMPLE_AUTH], sample: true, note: 'perlu login: angka contoh' });
        }
        if (ds.method !== 'GET') return Promise.resolve({ items: [] });
        if (!cache[key]) {
            cache[key] = fetch(ds.endpoint + '?limit=20', { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (j) { var d = (j && j.data) || {}; return { items: Array.isArray(d.items) ? d.items : (Array.isArray(d) ? d : [d]) }; })
                .catch(function () { return { items: [], note: 'gagal memuat ' + ds.endpoint }; });
        }
        return cache[key];
    }
    function field(item, name) { var v = item ? item[name] : null; if (v && typeof v === 'object') v = v.name || v.title || JSON.stringify(v); return v === null || v === undefined ? '' : v; }

    // ---------------------------------------------------------- komponen
    var R = {};
    R.column = function (n, p) { var d = el('div', 'mp-col'); d.style.gap = px(p.gap); kids(n, d); return d; };
    R.row = function (n, p) { var d = el('div', 'mp-row'); d.style.gap = px(p.gap); if (p.wrap) d.style.flexWrap = 'wrap'; kids(n, d); return d; };
    R.container = function (n) { var d = el('div'); kids(n, d); return d; };
    R.grid = function (n, p) { var d = el('div', 'mp-grid'); d.style.gap = px(p.gap); d.style.gridTemplateColumns = 'repeat(' + (p.columns || 2) + ', minmax(0,1fr))'; kids(n, d); return d; };
    R.spacer = function (n, p) { var d = el('div'); d.style.height = px(p.height || 16); return d; };
    R.text = function (n, p) {
        var cls = { heading: 'mp-h', subheading: 'mp-sh', caption: 'mp-cap' }[p.style] || '';
        var d = el('div', cls, p.content); d.style.textAlign = p.align || 'left';
        if (p.color) d.style.color = p.color; if (p.bold) d.style.fontWeight = '700';
        return d;
    };
    R.welcome_header = function (n, p) {
        var d = el('div', 'mp-welcome' + (p.background_style === 'gradient' ? ' grad' : ''));
        if (p.show_avatar) d.appendChild(el('div', 'mp-avatar', (VIEWER.name || '?').charAt(0).toUpperCase()));
        var t = el('div'); var h = new Date().getHours();
        if (p.greeting_mode === 'time_based') t.appendChild(el('div', null, h < 11 ? 'Selamat pagi' : h < 15 ? 'Selamat siang' : h < 19 ? 'Selamat sore' : 'Selamat malam')).style.fontSize = '12px';
        t.appendChild(el('div', 'mp-sh', p.title || '')); if (p.subtitle) t.appendChild(el('div', null, p.subtitle)).style.opacity = '.85';
        d.appendChild(t); return d;
    };
    R.search_bar = function (n, p) {
        var d = el('div', 'mp-search'); d.appendChild(icon('search')); d.appendChild(el('span', null, p.placeholder || 'Cari...'));
        if (p.target_page_key) d.onclick = function () { go(p.target_page_key); };
        return d;
    };
    R.image_banner = function (n, p) {
        var d = el('div', 'mp-banner'); d.style.height = px(p.height || 160);
        var show = function (items) {
            d.innerHTML = '';
            if (!items.length) { var e = el('div', 'mp-unknown', 'Banner kosong (belum ada gambar)'); e.style.height = '100%'; e.style.border = '0'; d.appendChild(e); return; }
            var i = 0; var img = el('img'); img.style.objectFit = p.fit || 'cover'; var cap = el('div', 'mp-cap-over'); var dots = el('div', 'mp-dots');
            items.forEach(function () { dots.appendChild(el('span')); });
            var paint = function () { var it = items[i]; img.src = it.url || ''; cap.textContent = it.title || ''; cap.hidden = !it.title; Array.prototype.forEach.call(dots.children, function (s, k) { s.className = k === i ? 'on' : ''; }); };
            d.appendChild(img); d.appendChild(cap); if (items.length > 1) d.appendChild(dots); paint();
            if (p.autoplay && items.length > 1) timers.push(setInterval(function () { i = (i + 1) % items.length; paint(); }, (p.interval_seconds || 5) * 1000));
        };
        if (p.link_page_key) d.onclick = function () { go(p.link_page_key); };
        var fromAssets = (p.asset_ids || []).map(function (id) { return { url: ASSETS[id] }; }).filter(function (x) { return x.url; });
        if (p.data_source) load(p.data_source).then(function (r) { show(fromAssets.concat(r.items.map(function (b) { return { url: b.image_url, title: b.title }; }).filter(function (x) { return x.url; }))); });
        else show(fromAssets);
        return d;
    };
    R.image = function (n, p) { var i = el('img'); i.src = ASSETS[p.asset_id] || ''; i.alt = p.alt_text || ''; i.style.width = '100%'; i.style.objectFit = p.fit || 'cover'; if (p.height) i.style.height = px(p.height); i.style.borderRadius = px(p.radius || 0); return i; };
    R.quick_menu = function (n, p) {
        var w = el('div'); if (p.title) w.appendChild(el('div', 'mp-sh', p.title)).style.marginBottom = '8px';
        var g = el('div', 'mp-quick'); g.style.gridTemplateColumns = 'repeat(' + (p.columns || 4) + ', 1fr)';
        (p.items || []).forEach(function (it) { var c = el('div'); c.appendChild(icon(it.icon)); c.appendChild(el('span', null, it.label)); c.onclick = function (e) { e.stopPropagation(); go(it.page_key); }; g.appendChild(c); });
        w.appendChild(g); return w;
    };
    R.stat_card = function (n, p) {
        var d = el('div', 'mp-card mp-stat'); var top = el('div', 't'); top.appendChild(el('span', null, p.title)); if (p.icon) top.appendChild(icon(p.icon));
        var v = el('div', 'v', '-'); d.appendChild(top); d.appendChild(v);
        if (p.accent_color) v.style.color = p.accent_color;
        if (p.data_source) load(p.data_source).then(function (r) { var x = field(r.items[0], p.value_field || 'value'); v.textContent = (x === '' ? '-' : x) + (p.unit ? ' ' + p.unit : ''); if (r.sample) d.title = r.note; });
        return d;
    };
    R.activity_list = function (n, p) {
        var d = el('div', 'mp-card mp-list'); if (p.title) d.appendChild(el('div', 'mp-sh', p.title));
        var body = el('div', 'mp-cap', 'Memuat...'); d.appendChild(body);
        load(p.data_source).then(function (r) {
            body.className = ''; body.textContent = '';
            var items = r.items.slice(0, p.max_items || 5);
            if (!items.length) { body.appendChild(el('div', 'mp-cap', p.empty_text || 'Kosong')); return; }
            items.forEach(function (it) {
                var row = el('div', 'it'); if (p.show_icon !== false) row.appendChild(el('div', 'ic')).appendChild(icon('list'));
                var t = el('div'); t.appendChild(el('div', 'tt', field(it, p.title_field)));
                var sub = [p.subtitle_field ? field(it, p.subtitle_field) : '', p.time_field ? String(field(it, p.time_field)).slice(0, 10) : ''].filter(Boolean).join(' - ');
                if (sub) t.appendChild(el('div', 'st', sub)); row.appendChild(t); body.appendChild(row);
            });
        });
        return d;
    };
    R.data_table = function (n, p) {
        var d = el('div', 'mp-card'); if (p.title) d.appendChild(el('div', 'mp-sh', p.title));
        if (p.show_search) { var s = el('div', 'mp-search'); s.style.margin = '6px 0 8px'; s.appendChild(icon('search')); s.appendChild(el('span', null, 'Cari...')); d.appendChild(s); }
        var tb = el('table', 'mp-table'); var tr = el('tr'); (p.columns || []).forEach(function (c) { var th = el('th', null, c.label); th.style.textAlign = c.align || 'left'; tr.appendChild(th); });
        tb.appendChild(tr); d.appendChild(tb);
        load(p.data_source).then(function (r) {
            r.items.slice(0, p.page_size || 10).forEach(function (it) { var row = el('tr'); (p.columns || []).forEach(function (c) { var td = el('td', null, field(it, c.field)); td.style.textAlign = c.align || 'left'; row.appendChild(td); }); tb.appendChild(row); });
            if (!r.items.length) { var row = el('tr'); var td = el('td', 'mp-cap', 'Belum ada data'); td.colSpan = (p.columns || []).length || 1; row.appendChild(td); tb.appendChild(row); }
        });
        return d;
    };
    R.chart_widget = function (n, p) {
        var d = el('div', 'mp-card'); if (p.title) d.appendChild(el('div', 'mp-sh', p.title));
        var bar = el('div', 'mp-bar'); bar.style.height = px(p.height || 200); d.appendChild(bar);
        load(p.data_source).then(function (r) {
            var vals = r.items.map(function (it) { return Number(field(it, p.value_field)) || 0; }); var max = Math.max.apply(null, vals.concat([1]));
            vals.forEach(function (v, k) { var b = el('div'); b.style.height = (v / max * 100) + '%'; b.title = field(r.items[k], p.label_field) + ': ' + v; bar.appendChild(b); });
            if (!vals.length) bar.appendChild(el('span', 'mp-cap', 'Belum ada data'));
        });
        return d;
    };
    R.button = function (n, p) {
        var b = el('button', 'mp-btn ' + (p.variant || 'filled') + (p.full_width ? ' full' : '')); b.type = 'button';
        if (p.icon) b.appendChild(icon(p.icon)); b.appendChild(el('span', null, p.label));
        b.onclick = function (e) { e.stopPropagation(); if (p.action_type === 'page') go(p.page_key); else toast('Membuka tautan: ' + (p.url || '-')); };
        return b;
    };
    R.form_block = function (n, p) {
        var f = el('div', 'mp-card'); if (p.title) f.appendChild(el('div', 'mp-sh', p.title));
        (p.fields || []).forEach(function (x) {
            var w = el('label', 'mp-field'); w.appendChild(el('span', null, x.label + (x.required ? ' *' : '')));
            var i = el(x.input_type === 'textarea' ? 'textarea' : 'input'); if (x.input_type !== 'textarea') i.type = x.input_type === 'number' ? 'number' : (x.input_type === 'email' ? 'email' : (x.input_type === 'checkbox' ? 'checkbox' : 'text'));
            if (x.placeholder) i.placeholder = x.placeholder; w.appendChild(i); f.appendChild(w);
        });
        var b = el('button', 'mp-btn full', p.submit_label || 'Kirim'); b.type = 'button'; b.onclick = function (e) { e.stopPropagation(); toast('Pratinjau: form tidak dikirim. Di aplikasi, data dikirim ke "' + p.submit_data_source + '".'); };
        f.appendChild(b); return f;
    };
    R.profile_card = function (n, p) {
        var d = el('div', 'mp-card'); d.style.display = 'flex'; d.style.gap = '12px'; d.style.alignItems = 'center';
        if (p.show_avatar !== false) { var a = el('div', 'mp-avatar', (VIEWER.name || '?').charAt(0).toUpperCase()); a.style.background = 'var(--c-primary)'; a.style.color = '#fff'; d.appendChild(a); }
        var t = el('div'); t.style.flex = '1'; t.appendChild(el('div', 'mp-sh', VIEWER.name)); if (p.show_email !== false) t.appendChild(el('div', 'mp-cap', VIEWER.email)); d.appendChild(t);
        if (p.show_edit_button) { var e = el('button', 'mp-btn outlined', 'Edit'); e.type = 'button'; e.onclick = function (ev) { ev.stopPropagation(); go(p.edit_page_key || 'profile'); }; d.appendChild(e); }
        return d;
    };
    R.app_footer = function (n, p) { var d = el('div', 'mp-cap', p.text || ''); d.style.textAlign = 'center'; (p.links || []).forEach(function (l) { d.appendChild(document.createTextNode(' ')); d.appendChild(el('u', null, l.label)); }); return d; };
    R.bottom_navigation = function () { return null; }; // digambar oleh bingkai HP
    R.sidebar_menu = function () { return null; };

    function kids(n, parent) { (n.children || []).forEach(function (c) { var x = render(c); if (x) parent.appendChild(x); }); }

    function render(n) {
        if (n.visible === false) return null;
        var p = n.props || {};
        var fn = R[n.type];
        var d = fn ? fn(n, p) : el('div', 'mp-unknown', 'Komponen "' + n.type + '" belum digambar di pratinjau');
        if (!d) return null;
        d.classList.add('mp-node');
        var s = n.style || {};
        if (s.padding) d.style.padding = box(s.padding);
        if (s.margin) d.style.margin = box(s.margin);
        if (typeof s.background === 'string') d.style.background = s.background;
        if (typeof s.background_color === 'string') d.style.background = s.background_color;
        if (typeof s.radius === 'number') d.style.borderRadius = px(s.radius);
        d.addEventListener('click', function (e) {
            if (!document.getElementById('mpInspect').checked) return;
            e.stopPropagation();
            Array.prototype.forEach.call(screen.querySelectorAll('.mp-sel'), function (x) { x.classList.remove('mp-sel'); });
            d.classList.add('mp-sel');
            info.className = ''; info.textContent = '';
            info.appendChild(el('div', null, 'Komponen: ' + n.type + '   (id: ' + n.id + ')')).style.fontWeight = '600';
            var hint = p.data_source ? 'Data diambil dari data source "' + p.data_source + '"' + (sources[p.data_source] ? ' -> ' + sources[p.data_source].endpoint : '') : (p.submit_data_source ? 'Form dikirim ke data source "' + p.submit_data_source + '"' : 'Isi statis dari properti di bawah.');
            info.appendChild(el('div', 'rv-muted', hint)).style.margin = '4px 0 8px';
            var copy = JSON.parse(JSON.stringify(n)); if (copy.children) copy.children = '[' + copy.children.length + ' komponen di dalamnya]';
            info.appendChild(el('pre', 'mp-json', JSON.stringify(copy, null, 2)));
        });
        return d;
    }

    // ---------------------------------------------------------- navigasi
    // mode: 'nav' = dari menu bawah (riwayat direset), 'back' = tombol kembali, kosong = pindah biasa
    function go(key, mode) {
        if (!pages[key]) { toast('Halaman "' + key + '" tidak ada di snapshot'); return; }
        if (mode === 'nav') history = [];
        else if (mode !== 'back' && current && current !== key) history.push(current);
        current = key;
        timers.forEach(clearInterval); timers = [];
        screen.innerHTML = ''; screen.scrollTop = 0;
        var node = render(pages[key].root); if (node) screen.appendChild(node);
        document.getElementById('mpTitle').textContent = title(key);
        document.getElementById('mpBack').hidden = history.length === 0;
        Array.prototype.forEach.call(document.querySelectorAll('#mpBottom button'), function (b) { b.classList.toggle('on', b.dataset.page === key); });
        Array.prototype.forEach.call(document.querySelectorAll('#mpPages button'), function (b) { b.classList.toggle('on', b.dataset.page === key); });
        info.className = 'rv-muted'; info.textContent = 'Klik salah satu bagian di layar HP.';
    }
    document.getElementById('mpBack').onclick = function () { var prev = history.pop(); if (prev) go(prev, 'back'); };

    var bottom = document.getElementById('mpBottom');
    if (primaryNav && primaryNav.key === 'bottom_nav') {
        (primaryNav.items || []).filter(function (i) { return i.visible !== false; }).forEach(function (it) {
            var b = el('button'); b.type = 'button'; b.appendChild(icon(it.icon)); b.appendChild(el('span', null, it.label));
            if (it.target && it.target.type === 'page') { b.dataset.page = it.target.value; b.onclick = function () { go(it.target.value, 'nav'); }; }
            else b.onclick = function () { toast('Membuka tautan: ' + ((it.target && it.target.value) || '-')); };
            bottom.appendChild(b);
        });
    } else {
        bottom.hidden = true;
    }

    var list = document.getElementById('mpPages');
    (SNAP.pages || []).forEach(function (pg) {
        var b = el('button'); b.type = 'button'; b.dataset.page = pg.key; b.appendChild(document.createTextNode(pg.key + ' '));
        b.appendChild(el('span', 'mp-tag ' + (pg.source === 'layout' ? 't-layout' : 't-template'), pg.source + (pg.version ? ' v' + pg.version : '')));
        b.onclick = function () { go(pg.key, 'nav'); }; list.appendChild(b);
    });

    var logo = (SNAP.branding || []).filter(function (b) { return b.slot === 'logo'; })[0];
    if (logo && ASSETS[logo.asset_id]) { var img = document.getElementById('mpLogo'); img.src = ASSETS[logo.asset_id]; img.hidden = false; }

    phone.classList.toggle('mp-inspect', true);
    document.getElementById('mpInspect').onchange = function () { phone.classList.toggle('mp-inspect', this.checked); };
    var darkBox = document.getElementById('mpDark');
    darkBox.checked = SNAP.theme && SNAP.theme.default_mode === 'dark';
    darkBox.onchange = applyTheme;
    var tick = function () { var d = new Date(); document.getElementById('mpClock').textContent = String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0'); };
    tick(); setInterval(tick, 30000);

    applyTheme();
    go(pages.home ? 'home' : (SNAP.pages[0] && SNAP.pages[0].key), 'nav');
})();
</script>
@elseif (! $app)
    <div class="data-section"><p>Belum ada aplikasi. Jalankan <code>php artisan db:seed --class=RinovaMobileDemoSeeder</code> untuk membuat contoh.</p></div>
@endif
@endsection