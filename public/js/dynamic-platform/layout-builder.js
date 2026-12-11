/*
 * Visual Layout Builder - Dynamic Platform
 * Tanpa dependensi dan tanpa build. Semua data dari pengguna dirender lewat textContent / value,
 * tidak pernah lewat innerHTML.
 */
(function () {
    'use strict';

    var cfg = JSON.parse(document.getElementById('lb-config').textContent);
    var L = cfg.limits;
    var SHADOWS = { none: 'none', sm: '0 1px 2px rgba(0,0,0,.2)', md: '0 2px 6px rgba(0,0,0,.2)', lg: '0 4px 12px rgba(0,0,0,.25)' };

    var doc;
    var lock = cfg.lock;
    var selectedId = null;
    var bp = cfg.defaultBp;
    var dirty = false;
    var saving = false;
    var issues = [];
    var undoStack = [];
    var redoStack = [];
    var dragPayload = null;

    function $(id) { return document.getElementById(id); }

    // ───────────────────────── utilitas ─────────────────────────

    function has(o, k) { return Object.prototype.hasOwnProperty.call(o, k); }
    function isObj(v) { return v !== null && typeof v === 'object' && !Array.isArray(v); }
    function kids(node) { return Array.isArray(node.children) ? node.children : []; }
    function clone(v) { return JSON.parse(JSON.stringify(v)); }
    function g(o, k) { return isObj(o) ? o[k] : undefined; }
    function compDef(t) { return (typeof t === 'string' && has(cfg.components, t)) ? cfg.components[t] : null; }
    function isContainer(node) { var d = compDef(node.type); return !!(d && d.is_container); }
    function num(v, min, max) {
        v = parseInt(v, 10);
        if (isNaN(v)) { v = 0; }
        if (min !== undefined && v < min) { v = min; }
        if (max !== undefined && v > max) { v = max; }
        return v;
    }

    function el(tag, attrs, list) {
        var e = document.createElement(tag), later = null;
        Object.keys(attrs || {}).forEach(function (k) {
            var v = attrs[k];
            if (v === null || v === undefined || v === false) { return; }
            if (k === 'class') { e.className = v; }
            else if (k === 'text') { e.textContent = v; }
            else if (k === 'value') { later = v; }
            else if (k === 'checked') { e.checked = true; }
            else if (k === 'selected') { e.selected = true; }
            else if (k.indexOf('on') === 0 && typeof v === 'function') { e.addEventListener(k.slice(2), v); }
            else { e.setAttribute(k, v === true ? '' : v); }
        });
        (list || []).forEach(function (c) {
            if (c === null || c === undefined) { return; }
            e.appendChild(typeof c === 'string' ? document.createTextNode(c) : c);
        });
        if (later !== null) { e.value = later; }
        return e;
    }

    function clear(node) { while (node.firstChild) { node.removeChild(node.firstChild); } }

    function toast(msg, bad) {
        var t = $('lb-toast');
        t.textContent = msg;
        t.className = 'lb-toast show' + (bad ? ' bad' : '');
        clearTimeout(toast._t);
        toast._t = setTimeout(function () { t.className = 'lb-toast'; }, 4000);
    }

    // ───────────────────────── dokumen ─────────────────────────

    function normalizeNode(n) {
        if (!isObj(n)) { return; }
        ['props', 'style', 'responsive'].forEach(function (k) {
            if (Array.isArray(n[k]) && n[k].length === 0) { delete n[k]; }
        });
        kids(n).forEach(normalizeNode);
    }

    function normalizeDoc(d) {
        if (!isObj(d) || !isObj(d.root)) { d = { root: { id: 'page_root', type: 'column', children: [] } }; }
        normalizeNode(d.root);
        return d;
    }

    function prune(node) {
        ['props', 'style', 'responsive'].forEach(function (k) {
            if (isObj(node[k]) && Object.keys(node[k]).length === 0) { delete node[k]; }
        });
        kids(node).forEach(function (c) { if (isObj(c)) { prune(c); } });
    }

    function walk(node, fn, parent, index, depth) {
        depth = depth || 1;
        fn(node, parent || null, index === undefined ? -1 : index, depth);
        kids(node).forEach(function (c, i) { if (isObj(c)) { walk(c, fn, node, i, depth + 1); } });
    }

    function find(id) {
        var res = null;
        walk(doc.root, function (n, p, i, d) {
            if (res === null && n.id === id) { res = { node: n, parent: p, index: i, depth: d }; }
        });
        return res;
    }

    function ids() {
        var m = Object.create(null);
        walk(doc.root, function (n) { if (n.id) { m[n.id] = true; } });
        return m;
    }

    function count() { var c = 0; walk(doc.root, function () { c++; }); return c; }

    function subtreeHeight(node) {
        var h = 0;
        kids(node).forEach(function (k) { if (isObj(k)) { h = Math.max(h, subtreeHeight(k)); } });
        return h + 1;
    }

    function uniqueId(base, used) {
        var b = String(base).replace(/[^a-z0-9_]/g, '_').slice(0, 28), id;
        do { id = b + '_' + Math.random().toString(36).slice(2, 6); } while (used[id]);
        return id;
    }

    function reId(node, used) {
        node.id = uniqueId(node.type || 'node', used);
        used[node.id] = true;
        kids(node).forEach(function (c) { if (isObj(c)) { reId(c, used); } });
    }

    function createNode(type) {
        var def = compDef(type);
        var node = { id: uniqueId(type, ids()), type: type };
        var props = {};
        var d = (def && isObj(def.defaults)) ? def.defaults : {};
        Object.keys(d).forEach(function (k) {
            var v = d[k];
            if (v === '' || (Array.isArray(v) && v.length === 0)) { return; }
            props[k] = clone(v);
        });
        if (Object.keys(props).length) { node.props = props; }
        if (def && def.is_container) { node.children = []; }
        return node;
    }

    function insertAt(parentId, index, node) {
        var p = find(parentId).node;
        if (!Array.isArray(p.children)) { p.children = []; }
        p.children.splice(index, 0, node);
    }

    function moveNode(id, parentId, index) {
        var f = find(id);
        var oldParent = f.parent;
        oldParent.children.splice(f.index, 1);
        if (oldParent.id === parentId && f.index < index) { index -= 1; }
        var np = find(parentId).node;
        if (!Array.isArray(np.children)) { np.children = []; }
        np.children.splice(index, 0, f.node);
    }

    function canDrop(t, p) {
        var pf = find(t.parentId);
        if (!pf) { return 'Target tidak valid.'; }
        if (!isContainer(pf.node)) { return 'Komponen ini bukan container.'; }
        var childCount = kids(pf.node).length;

        if (p.kind === 'new') {
            if (count() + 1 > L.nodes) { return 'Batas ' + L.nodes + ' node per halaman tercapai.'; }
            if (childCount + 1 > L.children) { return 'Maksimal ' + L.children + ' anak per node.'; }
            if (pf.depth + 1 > L.depth) { return 'Batas kedalaman ' + L.depth + ' tingkat tercapai.'; }
            return null;
        }

        var mf = find(p.id);
        if (!mf) { return 'Komponen tidak ditemukan.'; }
        var inside = false;
        walk(mf.node, function (n) { if (n.id === t.parentId) { inside = true; } });
        if (inside) { return 'Tidak dapat dipindahkan ke dalam dirinya sendiri.'; }
        var same = mf.parent && mf.parent.id === t.parentId;
        if (!same && childCount + 1 > L.children) { return 'Maksimal ' + L.children + ' anak per node.'; }
        if (pf.depth + subtreeHeight(mf.node) > L.depth) { return 'Batas kedalaman ' + L.depth + ' tingkat tercapai.'; }
        return null;
    }

    function getProp(node, name) {
        var v = isObj(node.props) ? node.props[name] : undefined;
        return v === null ? undefined : v;
    }

    function setProp(node, name, value) {
        if (!isObj(node.props)) { node.props = {}; }
        if (value === undefined || value === null || value === '') { delete node.props[name]; }
        else { node.props[name] = value; }
        if (Object.keys(node.props).length === 0) { delete node.props; }
    }

    // ───────────────────────── riwayat dan status ─────────────────────────

    function snapshot() { return JSON.stringify(doc); }

    function pushHistory() {
        undoStack.push(snapshot());
        if (undoStack.length > 60) { undoStack.shift(); }
        redoStack = [];
    }

    function restoreSnapshot(s) {
        doc = JSON.parse(s);
        if (selectedId && !find(selectedId)) { selectedId = doc.root.id; }
        setDirty(true);
        renderCanvas(); renderProps(); renderIssues(); updateToolbar();
    }

    function undo() { if (!undoStack.length) { return; } redoStack.push(snapshot()); restoreSnapshot(undoStack.pop()); }
    function redo() { if (!redoStack.length) { return; } undoStack.push(snapshot()); restoreSnapshot(redoStack.pop()); }

    function setDirty(v) {
        dirty = v;
        var s = $('lb-status');
        s.textContent = v ? 'Perubahan belum disimpan' : 'Tersimpan';
        s.className = 'lb-state ' + (v ? 'lb-dirty' : 'lb-clean');
    }

    function afterEdit(rebuildProps) {
        setDirty(true);
        renderCanvas();
        if (rebuildProps) { renderProps(); }
        updateToolbar();
    }

    function structureChanged() {
        setDirty(true);
        renderCanvas(); renderProps(); renderIssues(); updateToolbar();
    }

    // ───────────────────────── gaya efektif (cermin LayoutPreview.php) ─────────────────────────

    function effective(node, b) {
        var style = isObj(node.style) ? Object.assign({}, node.style) : {};
        var visible = node.visible !== false;
        ['tablet', 'desktop'].forEach(function (step) {
            var applies = step === 'tablet' ? (b === 'tablet' || b === 'desktop') : b === 'desktop';
            if (!applies) { return; }
            var o = isObj(node.responsive) ? node.responsive[step] : null;
            if (!isObj(o)) { return; }
            if (isObj(o.style)) { style = Object.assign(style, o.style); }
            if (has(o, 'visible')) { visible = o.visible !== false; }
        });
        return { style: style, visible: visible };
    }

    function colorOf(spec) {
        if (!isObj(spec)) { return null; }
        if (typeof spec.color === 'string' && /^#[0-9a-fA-F]{6}$/.test(spec.color)) { return spec.color; }
        if (typeof spec.token === 'string' && has(cfg.tokenColors, spec.token)) { return cfg.tokenColors[spec.token]; }
        return null;
    }

    function cssOf(st) {
        var c = [];
        var w = st.width;
        if (isObj(w)) {
            var wv = num(w.value, 0, 2000);
            if (w.mode === 'fill') { c.push('width:100%'); }
            else if (w.mode === 'fixed') { c.push('width:' + wv + 'px;max-width:100%'); }
            else if (w.mode === 'percent') { c.push('width:' + Math.min(100, wv) + '%'); }
        }
        var h = st.height;
        if (isObj(h) && h.mode === 'fixed') { c.push('height:' + num(h.value, 0, 2000) + 'px'); }
        ['padding', 'margin'].forEach(function (gr) {
            if (isObj(st[gr])) {
                var s = st[gr];
                c.push(gr + ':' + num(s.top, 0, 200) + 'px ' + num(s.right, 0, 200) + 'px ' + num(s.bottom, 0, 200) + 'px ' + num(s.left, 0, 200) + 'px');
            }
        });
        var al = st.align;
        if (['start', 'center', 'end', 'stretch'].indexOf(al) >= 0) {
            c.push('align-self:' + (al === 'start' ? 'flex-start' : (al === 'end' ? 'flex-end' : al)));
        }
        var bg = colorOf(st.background);
        if (bg) { c.push('background:' + bg); }
        if (isObj(st.border)) { c.push('border:' + num(st.border.width, 0, 8) + 'px solid ' + (colorOf(st.border) || '#dee2e6')); }
        if (st.radius !== undefined) { c.push('border-radius:' + num(st.radius, 0, 64) + 'px'); }
        if (typeof st.shadow === 'string' && has(SHADOWS, st.shadow)) { c.push('box-shadow:' + SHADOWS[st.shadow]); }
        return c.join(';');
    }

    function gridCols(node) {
        var p = isObj(node.props) ? node.props : {};
        var m = num(has(p, 'columns') ? p.columns : 2);
        var t = num(has(p, 'tablet_columns') ? p.tablet_columns : m);
        var d = num(has(p, 'desktop_columns') ? p.desktop_columns : t);
        return Math.max(1, bp === 'desktop' ? d : (bp === 'tablet' ? t : m));
    }

    function childrenCss(node) {
        var p = isObj(node.props) ? node.props : {};
        var gap = Math.max(0, Math.min(48, has(p, 'gap') ? num(p.gap) : 8));
        if (node.type === 'grid') {
            return 'display:grid;grid-template-columns:repeat(' + gridCols(node) + ',minmax(0,1fr));gap:' + gap + 'px';
        }
        var dir = node.type === 'row' ? 'row' : 'column';
        var wrap = (node.type === 'row' && p.wrap === true) ? 'wrap' : 'nowrap';
        return 'display:flex;flex-direction:' + dir + ';flex-wrap:' + wrap + ';gap:' + gap + 'px';
    }

    function summary(node) {
        var keys = ['title', 'content', 'label', 'text', 'placeholder'];
        for (var i = 0; i < keys.length; i++) {
            var v = isObj(node.props) ? node.props[keys[i]] : null;
            if (typeof v === 'string' && v !== '') { return v.length > 40 ? v.slice(0, 40) + '…' : v; }
        }
        return '';
    }

    // ───────────────────────── masalah (hasil validasi server) ─────────────────────────

    function resolvePath(path, d) {
        var seg = String(path).split('.');
        var node = d.root;
        if (seg[0] !== 'root' || !isObj(node)) { return { nodeId: null, rest: String(path) }; }
        var i = 1;
        while (seg[i] === 'children' && seg[i + 1] !== undefined) {
            var nxt = kids(node)[parseInt(seg[i + 1], 10)];
            if (!isObj(nxt)) { return { nodeId: null, rest: String(path) }; }
            node = nxt;
            i += 2;
        }
        return { nodeId: node.id || null, rest: seg.slice(i).join('.') || '(node)' };
    }

    function mapIssues(list, d) {
        return (list || []).map(function (it) {
            var r = resolvePath(it.path, d);
            return { nodeId: r.nodeId, rest: r.rest, message: it.message };
        });
    }

    function hasIssue(id) { return issues.some(function (i) { return i.nodeId === id; }); }

    function renderIssues() {
        var box = $('lb-issues');
        clear(box);
        if (!issues.length) { box.style.display = 'none'; return; }
        box.style.display = '';
        box.appendChild(el('strong', { text: issues.length + ' masalah ditemukan. ' }));
        box.appendChild(el('span', { text: 'Draft tetap dapat disimpan, tetapi baru dapat dibekukan setelah semua masalah diperbaiki.' }));
        var ul = el('ul');
        issues.slice(0, 12).forEach(function (i) {
            var a = el('a', { href: '#', text: (i.nodeId ? '#' + i.nodeId + ' → ' : '') + i.rest + ': ' + i.message });
            a.addEventListener('click', function (e) {
                e.preventDefault();
                if (i.nodeId && find(i.nodeId)) { selectNode(i.nodeId); }
            });
            ul.appendChild(el('li', {}, [a]));
        });
        if (issues.length > 12) { ul.appendChild(el('li', { text: '... dan ' + (issues.length - 12) + ' lainnya.' })); }
        box.appendChild(ul);
    }

    // ───────────────────────── palet komponen ─────────────────────────

    function renderPalette() {
        var box = $('lb-palette');
        clear(box);
        var q = ($('lb-search').value || '').toLowerCase();
        var groups = {};
        Object.keys(cfg.components).forEach(function (key) {
            var d = cfg.components[key];
            if (d.status !== 'active') { return; }
            if (q && key.indexOf(q) < 0 && String(d.name).toLowerCase().indexOf(q) < 0) { return; }
            (groups[d.category] = groups[d.category] || []).push(d);
        });
        var any = false;
        Object.keys(cfg.categories).forEach(function (cat) {
            if (!groups[cat]) { return; }
            any = true;
            box.appendChild(el('div', { class: 'lb-cat', text: cfg.categories[cat] }));
            groups[cat].forEach(function (d) {
                var item = el('div', { class: 'lb-comp', draggable: 'true', title: d.description || '' }, [
                    el('strong', { text: d.name }),
                    el('small', { text: d.key + (d.is_container ? ' · container' : '') })
                ]);
                item.addEventListener('dragstart', function (e) {
                    dragPayload = { kind: 'new', type: d.key };
                    e.dataTransfer.setData('text/plain', 'new');
                    e.dataTransfer.effectAllowed = 'copy';
                });
                item.addEventListener('dragend', endDrag);
                item.addEventListener('click', function () { addComponent(d.key); });
                box.appendChild(item);
            });
        });
        if (!any) { box.appendChild(el('div', { class: 'lb-muted', text: 'Tidak ada komponen.' })); }
    }

    function addComponent(type) {
        var f = selectedId ? find(selectedId) : null;
        var parentId, index;
        if (f && isContainer(f.node)) { parentId = f.node.id; index = kids(f.node).length; }
        else if (f && f.parent) { parentId = f.parent.id; index = f.index + 1; }
        else { parentId = doc.root.id; index = kids(doc.root).length; }

        var payload = { kind: 'new', type: type };
        var reason = canDrop({ parentId: parentId, index: index }, payload);
        if (reason) { toast(reason, true); return; }

        pushHistory();
        var node = createNode(type);
        insertAt(parentId, index, node);
        selectedId = node.id;
        structureChanged();
    }

    // ───────────────────────── kanvas ─────────────────────────

    function renderNode(node, isRoot) {
        var eff = effective(node, bp);
        var def = compDef(node.type);
        var cls = 'cv-node' + (eff.visible ? '' : ' cv-hidden') + (node.id === selectedId ? ' cv-selected' : '') +
            (hasIssue(node.id) ? ' cv-error' : '') + (def ? '' : ' cv-unknown');
        var wrap = el('div', { class: cls, 'data-id': node.id, draggable: isRoot ? null : 'true' });
        wrap.style.cssText = cssOf(eff.style);

        var sum = summary(node);
        wrap.appendChild(el('div', { class: 'cv-head' }, [
            el('strong', { text: def ? def.name : String(node.type) }),
            el('span', { text: '#' + node.id }),
            eff.visible ? null : el('em', { text: '(disembunyikan)' }),
            sum ? el('span', { class: 'cv-sum', text: '"' + sum + '"' }) : null
        ]));

        if (isContainer(node)) {
            var body = el('div', { class: 'cv-body' });
            body.style.cssText = childrenCss(node);
            var list = kids(node).filter(isObj);
            if (list.length === 0) { body.appendChild(el('div', { class: 'cv-empty', text: 'Seret komponen ke sini' })); }
            list.forEach(function (k) { body.appendChild(renderNode(k, false)); });
            wrap.appendChild(body);
        }
        return wrap;
    }

    function renderCanvas() {
        var frame = $('lb-frame');
        clear(frame);
        frame.style.width = cfg.breakpoints[bp].width + 'px';
        frame.appendChild(renderNode(doc.root, true));
    }

    function selectNode(id) {
        selectedId = id;
        renderCanvas();
        renderProps();
    }

    // ───────────────────────── seret dan lepas ─────────────────────────

    function clearDrop() {
        Array.prototype.forEach.call(document.querySelectorAll('.cv-drop-before,.cv-drop-after,.cv-drop-inside,.cv-nodrop'), function (n) {
            n.classList.remove('cv-drop-before', 'cv-drop-after', 'cv-drop-inside', 'cv-nodrop');
        });
    }

    function endDrag() {
        dragPayload = null;
        clearDrop();
        Array.prototype.forEach.call(document.querySelectorAll('.cv-dragging'), function (n) { n.classList.remove('cv-dragging'); });
    }

    function computeTarget(e) {
        var nodeEl = (e.target && e.target.closest) ? e.target.closest('.cv-node') : null;
        if (!nodeEl) { return null; }
        var f = find(nodeEl.getAttribute('data-id'));
        if (!f) { return null; }

        var node = f.node;
        var hr = nodeEl.firstElementChild.getBoundingClientRect();
        var overHead = e.clientY >= hr.top && e.clientY <= hr.bottom;

        if (!f.parent) {
            return { parentId: node.id, index: overHead ? 0 : kids(node).length, mode: 'inside', el: nodeEl };
        }
        if (isContainer(node)) {
            if (!overHead) { return { parentId: node.id, index: kids(node).length, mode: 'inside', el: nodeEl }; }
            if (e.clientY < hr.top + hr.height / 2) { return { parentId: f.parent.id, index: f.index, mode: 'before', el: nodeEl }; }
            return { parentId: node.id, index: 0, mode: 'inside', el: nodeEl };
        }
        var r = nodeEl.getBoundingClientRect();
        var horizontal = f.parent.type === 'row';
        var before = horizontal ? (e.clientX < r.left + r.width / 2) : (e.clientY < r.top + r.height / 2);
        return { parentId: f.parent.id, index: f.index + (before ? 0 : 1), mode: before ? 'before' : 'after', el: nodeEl };
    }

    function performDrop(t, p) {
        pushHistory();
        if (p.kind === 'new') {
            var node = createNode(p.type);
            insertAt(t.parentId, t.index, node);
            selectedId = node.id;
        } else {
            moveNode(p.id, t.parentId, t.index);
            selectedId = p.id;
        }
        structureChanged();
    }

    function bindCanvas() {
        var frame = $('lb-frame');

        frame.addEventListener('click', function (e) {
            var n = e.target.closest('.cv-node');
            if (n) { selectNode(n.getAttribute('data-id')); }
        });

        frame.addEventListener('dragstart', function (e) {
            var n = e.target.closest ? e.target.closest('.cv-node') : null;
            if (!n || n.getAttribute('data-id') === doc.root.id) { e.preventDefault(); return; }
            dragPayload = { kind: 'move', id: n.getAttribute('data-id') };
            e.dataTransfer.setData('text/plain', 'move');
            e.dataTransfer.effectAllowed = 'move';
            n.classList.add('cv-dragging');
        });

        frame.addEventListener('dragover', function (e) {
            if (!dragPayload) { return; }
            clearDrop();
            var t = computeTarget(e);
            if (!t) { return; }
            if (canDrop(t, dragPayload)) { t.el.classList.add('cv-nodrop'); return; }
            e.preventDefault();
            e.dataTransfer.dropEffect = dragPayload.kind === 'new' ? 'copy' : 'move';
            t.el.classList.add('cv-drop-' + t.mode);
        });

        frame.addEventListener('drop', function (e) {
            if (!dragPayload) { return; }
            e.preventDefault();
            var p = dragPayload;
            var t = computeTarget(e);
            endDrag();
            if (!t) { return; }
            var reason = canDrop(t, p);
            if (reason) { toast(reason, true); return; }
            performDrop(t, p);
        });

        frame.addEventListener('dragend', endDrag);
    }

    // ───────────────────────── aksi pada komponen terpilih ─────────────────────────

    function moveBy(dir) {
        var f = find(selectedId);
        if (!f || !f.parent) { return; }
        var ni = f.index + dir;
        if (ni < 0 || ni >= f.parent.children.length) { return; }
        pushHistory();
        f.parent.children.splice(f.index, 1);
        f.parent.children.splice(ni, 0, f.node);
        structureChanged();
    }

    function outdent() {
        var f = find(selectedId);
        if (!f || !f.parent) { return; }
        var pf = find(f.parent.id);
        if (!pf.parent) { toast('Sudah berada di tingkat paling luar.', true); return; }
        var t = { parentId: pf.parent.id, index: pf.index + 1 };
        var p = { kind: 'move', id: f.node.id };
        var reason = canDrop(t, p);
        if (reason) { toast(reason, true); return; }
        pushHistory();
        moveNode(p.id, t.parentId, t.index);
        structureChanged();
    }

    function indent() {
        var f = find(selectedId);
        if (!f || !f.parent) { return; }
        var prev = kids(f.parent)[f.index - 1];
        if (!isObj(prev) || !isContainer(prev)) { toast('Item di atasnya bukan container.', true); return; }
        var t = { parentId: prev.id, index: kids(prev).length };
        var p = { kind: 'move', id: f.node.id };
        var reason = canDrop(t, p);
        if (reason) { toast(reason, true); return; }
        pushHistory();
        moveNode(p.id, t.parentId, t.index);
        structureChanged();
    }

    function duplicateSelected() {
        var f = find(selectedId);
        if (!f || !f.parent) { return; }
        var size = 0;
        walk(f.node, function () { size++; });
        if (count() + size > L.nodes) { toast('Batas ' + L.nodes + ' node per halaman tercapai.', true); return; }
        if (kids(f.parent).length + 1 > L.children) { toast('Maksimal ' + L.children + ' anak per node.', true); return; }
        pushHistory();
        var copy = clone(f.node);
        reId(copy, ids());
        f.parent.children.splice(f.index + 1, 0, copy);
        selectedId = copy.id;
        structureChanged();
    }

    function groupSelected() {
        var f = find(selectedId);
        if (!f || !f.parent) { return; }
        if (!compDef('column')) { toast('Komponen column tidak tersedia.', true); return; }
        var pf = find(f.parent.id);
        if (pf.depth + 1 + subtreeHeight(f.node) > L.depth) { toast('Batas kedalaman ' + L.depth + ' tingkat tercapai.', true); return; }
        if (count() + 1 > L.nodes) { toast('Batas ' + L.nodes + ' node per halaman tercapai.', true); return; }
        pushHistory();
        var wrapper = createNode('column');
        wrapper.children = [f.node];
        f.parent.children.splice(f.index, 1, wrapper);
        selectedId = wrapper.id;
        structureChanged();
    }

    function deleteSelected() {
        var f = find(selectedId);
        if (!f || !f.parent) { return; }
        var size = 0;
        walk(f.node, function () { size++; });
        if (!confirm('Hapus komponen ' + f.node.id + (size > 1 ? ' beserta ' + (size - 1) + ' anaknya' : '') + '?')) { return; }
        pushHistory();
        f.parent.children.splice(f.index, 1);
        selectedId = f.parent.id;
        structureChanged();
    }

    // ───────────────────────── panel properti ─────────────────────────

    function section(title, body) {
        return el('div', { class: 'lb-sec' }, [el('div', { class: 'lb-sec-title', text: title }), body]);
    }

    function row(label, controls, hint) {
        var list = [el('label', { text: label })].concat(controls);
        if (hint) { list.push(el('div', { class: 'lb-hint', text: hint })); }
        return el('div', { class: 'lb-field' }, list);
    }

    function bindText(input, apply) {
        var armed = false;
        input.addEventListener('focus', function () { armed = true; });
        input.addEventListener('input', function () {
            if (armed) { pushHistory(); armed = false; }
            apply(input.value);
            afterEdit(false);
        });
    }

    function wire(ctl, fn) {
        var armed = false;
        var isSel = ctl.tagName === 'SELECT';
        ctl.addEventListener('focus', function () { armed = true; });
        ctl.addEventListener(isSel ? 'change' : 'input', function () {
            if (isSel || armed) { pushHistory(); armed = false; }
            fn(ctl.value);
            afterEdit(false);
        });
    }

    function renderProps() {
        var box = $('lb-props');
        clear(box);
        var f = selectedId ? find(selectedId) : null;
        if (!f) {
            box.appendChild(el('div', { class: 'lb-muted', text: 'Pilih komponen di kanvas untuk mengatur properti, gaya, dan visibilitas.' }));
            return;
        }
        var node = f.node;
        var def = compDef(node.type);

        var mine = issues.filter(function (i) { return i.nodeId === node.id; });
        if (mine.length) {
            var ul = el('ul', { class: 'lb-errs' });
            mine.forEach(function (i) { ul.appendChild(el('li', { text: i.rest + ': ' + i.message })); });
            box.appendChild(ul);
        }

        box.appendChild(sectionGeneral(f, def));
        if (def) { box.appendChild(sectionProps(node, def)); }
        else { box.appendChild(el('div', { class: 'lb-errs', text: 'Komponen tidak dikenal pada platform ini.' })); }
        box.appendChild(sectionStyle(node));
    }

    function act(label, title, fn, disabled) {
        var b = el('button', { type: 'button', class: 'lb-btn', title: title, text: label, disabled: disabled ? true : null });
        b.addEventListener('click', fn);
        return b;
    }

    function sectionGeneral(f, def) {
        var node = f.node;
        var isRoot = !f.parent;

        var idInput = el('input', { type: 'text', value: node.id, maxlength: '40' });
        idInput.addEventListener('change', function () {
            var v = idInput.value.trim();
            if (v === node.id) { return; }
            if (!/^[a-z0-9_]{3,40}$/.test(v)) { toast('ID hanya huruf kecil, angka, _ (3-40 karakter).', true); idInput.value = node.id; return; }
            if (ids()[v]) { toast('ID sudah dipakai.', true); idInput.value = node.id; return; }
            pushHistory();
            issues.forEach(function (i) { if (i.nodeId === node.id) { i.nodeId = v; } });
            node.id = v;
            selectedId = v;
            structureChanged();
        });

        var actions = el('div', { class: 'lb-actions' }, [
            act('↑', 'Naik', function () { moveBy(-1); }, isRoot),
            act('↓', 'Turun', function () { moveBy(1); }, isRoot),
            act('←', 'Keluar satu tingkat', outdent, isRoot),
            act('→', 'Masuk ke komponen di atasnya', indent, isRoot),
            act('Duplikat', 'Duplikat komponen', duplicateSelected, isRoot),
            act('Kelompokkan', 'Bungkus dengan column', groupSelected, isRoot),
            act('Hapus', 'Hapus komponen', deleteSelected, isRoot)
        ]);

        var body = el('div', { class: 'lb-sec-body' }, [
            row('ID', [idInput]),
            row('Tipe', [el('div', { class: 'lb-ro', text: (def ? def.name + ' · ' : '') + node.type })]),
            actions
        ]);
        return section('Umum', body);
    }

    function sectionProps(node, def) {
        var sch = isObj(def.schema) ? def.schema : {};
        var props = isObj(sch.properties) ? sch.properties : {};
        var req = Array.isArray(sch.required) ? sch.required : [];
        var body = el('div', { class: 'lb-sec-body' });

        Object.keys(props).forEach(function (name) {
            body.appendChild(propRow(node, name, props[name], req.indexOf(name) >= 0, def));
        });
        if (!Object.keys(props).length) { body.appendChild(el('div', { class: 'lb-muted', text: 'Komponen ini tidak memiliki properti.' })); }

        (Array.isArray(sch.required_if) ? sch.required_if : []).forEach(function (rule) {
            Object.keys(rule.when || {}).forEach(function (k) {
                body.appendChild(el('div', { class: 'lb-hint', text: rule.field + ' wajib jika ' + k + ' = ' + rule.when[k] }));
            });
        });
        return section('Properti — ' + def.name, body);
    }

    function propRow(node, name, spec, required, def) {
        var t = spec.type, ctl;
        if (t === 'string') {
            if (Array.isArray(spec.enum)) {
                ctl = selectControl(node, name, spec.enum.map(function (v) { return [v, v]; }));
            } else if (spec.format === 'icon') {
                ctl = selectControl(node, name, Object.keys(cfg.icons).map(function (k) { return [k, cfg.icons[k]]; }));
            } else if (spec.format === 'data_source') {
                ctl = dataSourceControl(node, name, spec);
            } else if (spec.format === 'color') {
                ctl = colorProp(node, name);
            } else {
                ctl = textProp(node, name, spec);
            }
        } else if (t === 'integer') {
            ctl = spec.format === 'asset_id' ? assetSelect(node, name) : numberProp(node, name, spec);
        } else if (t === 'boolean') {
            ctl = selectControl(node, name, [['true', 'Ya'], ['false', 'Tidak']], function (v) { return v === 'true'; });
        } else if (t === 'array') {
            ctl = (isObj(spec.items) && spec.items.format === 'asset_id') ? assetMulti(node, name) : jsonProp(node, name, spec);
        } else {
            ctl = jsonProp(node, name, spec);
        }

        var hint = null;
        var dv = isObj(def.defaults) ? def.defaults[name] : undefined;
        if (dv !== undefined && dv !== '' && !(Array.isArray(dv) && dv.length === 0)) {
            hint = 'default: ' + JSON.stringify(dv).slice(0, 60);
        }
        return row(name + (required ? ' *' : ''), [ctl], hint);
    }

    function selectControl(node, name, options, parse) {
        var cur = getProp(node, name);
        var list = [el('option', { value: '', text: '(default)' })];
        options.forEach(function (o) { list.push(el('option', { value: String(o[0]), text: String(o[1]) })); });
        var sel = el('select', {}, list);
        sel.value = cur === undefined ? '' : String(cur);
        sel.addEventListener('change', function () {
            pushHistory();
            setProp(node, name, sel.value === '' ? undefined : (parse ? parse(sel.value) : sel.value));
            afterEdit(false);
        });
        return sel;
    }

    function dataSourceControl(node, name, spec) {
        var method = spec.method || 'GET';
        var list = cfg.dataSources.filter(function (d) { return d.method === method; })
            .map(function (d) { return [d.key, d.key + ' (' + d.name + ')']; });
        var cur = getProp(node, name);
        if (cur !== undefined && !list.some(function (o) { return o[0] === cur; })) { list.push([cur, cur + ' (tidak ditemukan)']); }
        var ctl = selectControl(node, name, list);
        if (!cfg.dataSources.some(function (d) { return d.method === method; })) { ctl.title = 'Belum ada data source ' + method + ' aktif.'; }
        return ctl;
    }

    function assetSelect(node, name) {
        var list = cfg.assets.map(function (a) { return [a.id, a.name + ' (' + a.type + ')']; });
        return selectControl(node, name, list, function (v) { return parseInt(v, 10); });
    }

    function assetMulti(node, name) {
        var cur = getProp(node, name);
        var opts = cfg.assets.map(function (a) {
            var o = el('option', { value: String(a.id), text: a.name + ' (' + a.type + ')' });
            if (Array.isArray(cur) && cur.indexOf(a.id) >= 0) { o.selected = true; }
            return o;
        });
        var sel = el('select', { multiple: 'true', size: '4' }, opts);
        sel.addEventListener('change', function () {
            pushHistory();
            var vals = [];
            Array.prototype.forEach.call(sel.options, function (o) { if (o.selected) { vals.push(parseInt(o.value, 10)); } });
            setProp(node, name, vals.length ? vals : undefined);
            afterEdit(false);
        });
        return sel;
    }

    function colorProp(node, name) {
        var cur = getProp(node, name);
        var inp = el('input', { type: 'color' });
        inp.value = (typeof cur === 'string' && /^#[0-9a-fA-F]{6}$/.test(cur)) ? cur : '#000000';
        var tag = el('span', { class: 'lb-hint', text: cur === undefined ? '(default)' : String(cur) });
        bindText(inp, function (v) { setProp(node, name, v); tag.textContent = v; });
        var x = el('button', { type: 'button', class: 'lb-x', text: '×', title: 'Kosongkan' });
        x.addEventListener('click', function () {
            pushHistory();
            setProp(node, name, undefined);
            tag.textContent = '(default)';
            afterEdit(false);
        });
        return el('div', { class: 'lb-inline' }, [inp, x, tag]);
    }

    function textProp(node, name, spec) {
        var cur = getProp(node, name);
        var multi = (spec.maxLength || 0) > 120;
        var attrs = { maxlength: spec.maxLength ? String(spec.maxLength) : null };
        if (spec.format === 'page_key') { attrs.list = 'lb-pages'; attrs.placeholder = 'page_key'; }
        if (spec.format === 'url') { attrs.placeholder = 'https://'; }
        if (spec.format === 'field') { attrs.placeholder = 'nama_field'; }
        var inp = multi ? el('textarea', Object.assign({ rows: '3' }, attrs)) : el('input', Object.assign({ type: 'text' }, attrs));
        inp.value = cur === undefined ? '' : String(cur);
        bindText(inp, function (v) { setProp(node, name, v.trim() === '' ? undefined : v); });
        return inp;
    }

    function numberProp(node, name, spec) {
        var cur = getProp(node, name);
        var inp = el('input', { type: 'number', step: '1', min: spec.minimum, max: spec.maximum });
        inp.value = cur === undefined ? '' : String(cur);
        bindText(inp, function (v) {
            var n = parseInt(v, 10);
            setProp(node, name, isNaN(n) ? undefined : n);
        });
        return inp;
    }

    function shapeHint(spec) {
        var item = spec.items;
        if (isObj(item) && isObj(item.properties)) {
            var req = Array.isArray(item.required) ? item.required : [];
            return 'Daftar JSON. Setiap item: {' + Object.keys(item.properties).map(function (k) { return k + (req.indexOf(k) >= 0 ? '*' : ''); }).join(', ') + '}';
        }
        return 'Daftar JSON';
    }

    function jsonProp(node, name, spec) {
        var cur = getProp(node, name);
        var ta = el('textarea', { rows: '6', class: 'lb-code' });
        ta.value = cur === undefined ? '' : JSON.stringify(cur, null, 2);
        ta.addEventListener('change', function () {
            var text = ta.value.trim();
            if (text === '') {
                ta.classList.remove('lb-bad');
                pushHistory(); setProp(node, name, undefined); afterEdit(false);
                return;
            }
            try {
                var parsed = JSON.parse(text);
                if (spec.type === 'array' && !Array.isArray(parsed)) { throw new Error('harus berupa daftar [ ... ]'); }
                ta.classList.remove('lb-bad');
                pushHistory(); setProp(node, name, parsed); afterEdit(false);
            } catch (err) {
                ta.classList.add('lb-bad');
                toast('JSON pada ' + name + ' tidak valid: ' + err.message, true);
            }
        });
        return el('div', {}, [ta, el('div', { class: 'lb-hint', text: shapeHint(spec) })]);
    }

    // ───────────────────────── panel gaya ─────────────────────────

    function currentStyle(node) {
        if (bp === 'mobile') { return isObj(node.style) ? node.style : {}; }
        var step = isObj(node.responsive) ? node.responsive[bp] : null;
        return (isObj(step) && isObj(step.style)) ? step.style : {};
    }

    function writeStyle(node, st) {
        var empty = Object.keys(st).length === 0;
        if (bp === 'mobile') {
            if (empty) { delete node.style; } else { node.style = st; }
            return;
        }
        if (!isObj(node.responsive)) { node.responsive = {}; }
        var step = isObj(node.responsive[bp]) ? node.responsive[bp] : {};
        if (empty) { delete step.style; } else { step.style = st; }
        if (Object.keys(step).length) { node.responsive[bp] = step; } else { delete node.responsive[bp]; }
        if (Object.keys(node.responsive).length === 0) { delete node.responsive; }
    }

    function writeVisible(node, v) {
        if (!isObj(node.responsive)) { node.responsive = {}; }
        var step = isObj(node.responsive[bp]) ? node.responsive[bp] : {};
        if (v === '') { delete step.visible; } else { step.visible = (v === 'true'); }
        if (Object.keys(step).length) { node.responsive[bp] = step; } else { delete node.responsive[bp]; }
        if (Object.keys(node.responsive).length === 0) { delete node.responsive; }
    }

    function selOf(options, value) {
        var s = el('select', {}, options.map(function (o) { return el('option', { value: o[0], text: o[1] }); }));
        s.value = value === undefined ? '' : String(value);
        return s;
    }

    function numOf(value, min, max, ph) {
        var i = el('input', { type: 'number', step: '1', min: min, max: max, placeholder: ph || '' });
        i.value = (value === undefined || value === null) ? '' : String(value);
        return i;
    }

    function sectionStyle(node) {
        var cur = currentStyle(node);
        var S = {};
        var body = el('div', { class: 'lb-sec-body' });
        var tokens = Object.keys(cfg.tokens).map(function (k) { return [k, cfg.tokens[k]]; });

        body.appendChild(el('div', {
            class: 'lb-hint', text: bp === 'mobile'
                ? 'Mengedit gaya dasar (Mobile).'
                : 'Mengedit penimpaan ' + cfg.breakpoints[bp].label + '. Kosong = ikut ukuran di bawahnya.'
        }));

        // visibilitas
        if (bp === 'mobile') {
            var cb = el('input', { type: 'checkbox', checked: node.visible !== false });
            cb.addEventListener('change', function () {
                pushHistory();
                if (cb.checked) { delete node.visible; } else { node.visible = false; }
                afterEdit(false);
            });
            body.appendChild(el('label', { class: 'lb-check' }, [cb, ' Tampil']));
        } else {
            var step = isObj(node.responsive) ? node.responsive[bp] : null;
            var vs = selOf([['', '(ikut)'], ['true', 'tampil'], ['false', 'sembunyikan']], (isObj(step) && has(step, 'visible')) ? String(step.visible) : '');
            vs.addEventListener('change', function () { pushHistory(); writeVisible(node, vs.value); afterEdit(false); });
            body.appendChild(row('Visibilitas', [vs]));
        }

        // lebar dan tinggi (resize)
        S.wMode = selOf([['', '(ikut)'], ['auto', 'auto'], ['fill', 'penuh'], ['fixed', 'tetap (px)'], ['percent', 'persen']], g(cur.width, 'mode'));
        S.wVal = numOf(g(cur.width, 'value'), 1, 2000, 'nilai');
        S.hMode = selOf([['', '(ikut)'], ['auto', 'auto'], ['fixed', 'tetap (px)']], g(cur.height, 'mode'));
        S.hVal = numOf(g(cur.height, 'value'), 1, 2000, 'nilai');
        body.appendChild(row('Lebar', [el('div', { class: 'lb-inline' }, [S.wMode, S.wVal])]));
        body.appendChild(row('Tinggi', [el('div', { class: 'lb-inline' }, [S.hMode, S.hVal])]));

        // padding dan margin
        [['Padding', 'padding', 'pad'], ['Margin', 'margin', 'mar']].forEach(function (d) {
            var wrap = el('div', { class: 'lb-four' });
            [['Top', 'atas'], ['Right', 'kanan'], ['Bottom', 'bawah'], ['Left', 'kiri']].forEach(function (s) {
                S[d[2] + s[0]] = numOf(g(cur[d[1]], s[0].toLowerCase()), 0, 200, s[1]);
                wrap.appendChild(S[d[2] + s[0]]);
            });
            body.appendChild(row(d[0] + ' (px)', [wrap]));
        });

        S.align = selOf([['', '(ikut)'], ['start', 'awal'], ['center', 'tengah'], ['end', 'akhir'], ['stretch', 'regang']], cur.align);
        body.appendChild(row('Perataan', [S.align]));

        // background
        var bgg = cur.background;
        var bgKind = isObj(bgg) ? (has(bgg, 'color') ? 'color' : (has(bgg, 'token') ? 'token' : '')) : '';
        S.bgKind = selOf([['', '(tidak ada)'], ['color', 'warna'], ['token', 'token tema']], bgKind);
        S.bgColor = el('input', { type: 'color' });
        S.bgColor.value = (isObj(bgg) && /^#[0-9a-fA-F]{6}$/.test(bgg.color || '')) ? bgg.color : '#ffffff';
        S.bgToken = selOf(tokens, g(bgg, 'token') || 'surface');
        body.appendChild(row('Background', [el('div', { class: 'lb-inline' }, [S.bgKind, S.bgColor, S.bgToken])]));

        // border
        var bd = cur.border;
        var bKind = isObj(bd) ? (has(bd, 'color') ? 'color' : (has(bd, 'token') ? 'token' : '')) : '';
        S.bW = numOf(g(bd, 'width'), 0, 8, 'tebal');
        S.bKind = selOf([['', '(default)'], ['color', 'warna'], ['token', 'token tema']], bKind);
        S.bColor = el('input', { type: 'color' });
        S.bColor.value = (isObj(bd) && /^#[0-9a-fA-F]{6}$/.test(bd.color || '')) ? bd.color : '#dee2e6';
        S.bToken = selOf(tokens, g(bd, 'token') || 'border');
        body.appendChild(row('Border (px)', [el('div', { class: 'lb-inline' }, [S.bW, S.bKind, S.bColor, S.bToken])]));

        S.radius = numOf(cur.radius, 0, 64, 'px');
        S.shadow = selOf([['', '(ikut)'], ['none', 'tanpa'], ['sm', 'kecil'], ['md', 'sedang'], ['lg', 'besar']], cur.shadow);
        body.appendChild(row('Radius (px)', [S.radius]));
        body.appendChild(row('Bayangan', [S.shadow]));

        function sync() {
            var wm = S.wMode.value;
            S.wVal.style.display = (wm === 'fixed' || wm === 'percent') ? '' : 'none';
            S.hVal.style.display = S.hMode.value === 'fixed' ? '' : 'none';
            S.bgColor.style.display = S.bgKind.value === 'color' ? '' : 'none';
            S.bgToken.style.display = S.bgKind.value === 'token' ? '' : 'none';
            S.bColor.style.display = S.bKind.value === 'color' ? '' : 'none';
            S.bToken.style.display = S.bKind.value === 'token' ? '' : 'none';
        }

        function commit() {
            var st = {};
            if (S.wMode.value) {
                st.width = { mode: S.wMode.value };
                if (S.wMode.value === 'fixed' || S.wMode.value === 'percent') {
                    var wv = parseInt(S.wVal.value, 10);
                    if (!isNaN(wv)) { st.width.value = wv; }
                }
            }
            if (S.hMode.value) {
                st.height = { mode: S.hMode.value };
                if (S.hMode.value === 'fixed') {
                    var hv = parseInt(S.hVal.value, 10);
                    if (!isNaN(hv)) { st.height.value = hv; }
                }
            }
            [['padding', 'pad'], ['margin', 'mar']].forEach(function (d) {
                var o = {};
                ['Top', 'Right', 'Bottom', 'Left'].forEach(function (s) {
                    var v = parseInt(S[d[1] + s].value, 10);
                    if (!isNaN(v)) { o[s.toLowerCase()] = v; }
                });
                if (Object.keys(o).length) { st[d[0]] = o; }
            });
            if (S.align.value) { st.align = S.align.value; }
            if (S.bgKind.value === 'color') { st.background = { color: S.bgColor.value }; }
            else if (S.bgKind.value === 'token') { st.background = { token: S.bgToken.value }; }
            var bw = parseInt(S.bW.value, 10);
            if (!isNaN(bw)) {
                st.border = { width: bw };
                if (S.bKind.value === 'color') { st.border.color = S.bColor.value; }
                else if (S.bKind.value === 'token') { st.border.token = S.bToken.value; }
            }
            var rd = parseInt(S.radius.value, 10);
            if (!isNaN(rd)) { st.radius = rd; }
            if (S.shadow.value) { st.shadow = S.shadow.value; }
            writeStyle(node, st);
            sync();
        }

        Object.keys(S).forEach(function (k) { wire(S[k], commit); });
        sync();

        return section('Gaya — ' + cfg.breakpoints[bp].label, body);
    }

    // ───────────────────────── simpan ─────────────────────────

    function save() {
        if (saving) { return; }
        saving = true;
        $('lb-save').disabled = true;

        var payload = clone(doc);
        prune(payload.root);
        var sentString = snapshot();
        var wasDraft = cfg.isDraft;

        fetch(cfg.saveUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': cfg.csrf,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ structure: payload, lock: lock, change_note: $('lb-note').value })
        }).then(function (r) {
            return r.json().catch(function () {
                return { ok: false, message: 'Respons server tidak valid (HTTP ' + r.status + '). Muat ulang halaman lalu coba lagi.' };
            });
        }).then(function (j) {
            saving = false;
            $('lb-save').disabled = false;
            if (!j.ok) { toast(j.message || 'Gagal menyimpan.', true); return; }

            lock = j.lock;
            issues = mapIssues(j.issues, payload);
            if (snapshot() === sentString) { setDirty(false); }
            $('lb-version').textContent = 'DRAFT v' + j.version;
            toast(j.message, issues.length > 0);
            renderCanvas(); renderProps(); renderIssues();

            if (!wasDraft) {
                dirty = false;
                window.location.reload();
            }
        }).catch(function (err) {
            saving = false;
            $('lb-save').disabled = false;
            toast('Gagal menyimpan: ' + err.message, true);
        });
    }

    // ───────────────────────── toolbar dan keyboard ─────────────────────────

    function updateToolbar() {
        $('lb-undo').disabled = undoStack.length === 0;
        $('lb-redo').disabled = redoStack.length === 0;
        Array.prototype.forEach.call(document.querySelectorAll('.lb-bp'), function (b) {
            b.classList.toggle('lb-on', b.getAttribute('data-bp') === bp);
        });
    }

    function typing(e) {
        var t = e.target && e.target.tagName;
        return t === 'INPUT' || t === 'TEXTAREA' || t === 'SELECT';
    }

    function bindUi() {
        bindCanvas();

        $('lb-search').addEventListener('input', renderPalette);
        $('lb-undo').addEventListener('click', undo);
        $('lb-redo').addEventListener('click', redo);
        $('lb-save').addEventListener('click', save);

        $('lb-preview-toggle').addEventListener('click', function () {
            var on = $('lb-stage').classList.toggle('lb-preview');
            $('lb-preview-toggle').textContent = on ? 'Keluar Pratinjau' : 'Mode Pratinjau';
        });

        Array.prototype.forEach.call(document.querySelectorAll('.lb-bp'), function (b) {
            b.addEventListener('click', function () {
                bp = b.getAttribute('data-bp');
                renderCanvas(); renderProps(); updateToolbar();
            });
        });

        var freeze = $('lb-freeze');
        if (freeze) {
            freeze.addEventListener('submit', function (e) {
                if (dirty) { e.preventDefault(); toast('Simpan draft terlebih dahulu sebelum membekukan.', true); }
            });
        }

        window.addEventListener('beforeunload', function (e) {
            if (dirty) { e.preventDefault(); e.returnValue = ''; }
        });

        document.addEventListener('keydown', function (e) {
            var mod = e.ctrlKey || e.metaKey;
            if (mod && e.key.toLowerCase() === 's') { e.preventDefault(); save(); return; }
            if (typing(e)) { return; }
            if (mod && e.key.toLowerCase() === 'z') { e.preventDefault(); if (e.shiftKey) { redo(); } else { undo(); } return; }
            if (mod && e.key.toLowerCase() === 'y') { e.preventDefault(); redo(); return; }
            if (e.key === 'Delete' && selectedId) { e.preventDefault(); deleteSelected(); }
        });
    }

    // ───────────────────────── mulai ─────────────────────────

    doc = normalizeDoc(cfg.structure);
    if (!doc.root.id) { doc.root.id = 'page_root'; }
    issues = mapIssues(cfg.issues, doc);
    selectedId = doc.root.id;

    document.body.appendChild(el('datalist', { id: 'lb-pages' }, (cfg.pageKeys || []).map(function (p) {
        return el('option', { value: String(p) });
    })));

    bindUi();
    renderPalette();
    renderCanvas();
    renderProps();
    renderIssues();
    updateToolbar();
    setDirty(false);
})();
