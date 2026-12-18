/* module6.js - behaviour for the shared BD "Edit Post Type" screen (tabs, accordion, protect dropdown,
 * icon picker, select2-like form picker, CodeMirror code editors, keyword filter, save).
 * No data is hardcoded here: icon list comes from window.M6_ICONS (PHP), options from the rendered DOM,
 * save goes to window.M6_SAVE_URL (existing save-post-type.php).  See module6/README.md. */
(function () {
    'use strict';
    var root = document.querySelector('.m6');
    if (!root) { return; }
    var form = document.getElementById('myform');
    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var editors = {}; // textarea name -> CodeMirror

    /* ---------- toast ---------- */
    function toast(msg, ok) {
        var t = document.createElement('div');
        t.className = 'm6-toast ' + (ok === false ? 'err' : 'ok');
        t.textContent = msg;
        document.body.appendChild(t);
        setTimeout(function () { t.style.opacity = '0'; t.style.transition = 'opacity .3s'; setTimeout(function () { t.remove(); }, 350); }, 2800);
    }

    /* ---------- tabs ---------- */
    var tabLinks = root.querySelectorAll('ul.main-tabs li a');
    function showTab(hash) {
        var id = 'tab-' + hash.replace('#', '');
        var pane = document.getElementById(id);
        if (!pane) { return; }
        tabLinks.forEach(function (a) { a.parentNode.classList.toggle('active', a.getAttribute('href') === hash); });
        root.querySelectorAll('.profile-tabs > div').forEach(function (d) { d.classList.toggle('active', d === pane); });
        root.querySelectorAll('.additional_section_content').forEach(function (c) { c.style.display = ''; });
        if (hash === '#detail') { initEditor('comments_code'); }
        refreshEditors();
    }
    tabLinks.forEach(function (a) {
        a.addEventListener('click', function (e) { e.preventDefault(); showTab(a.getAttribute('href')); });
    });

    /* ---------- additional settings accordion (BD toggles every section at once) ---------- */
    root.querySelectorAll('.additional_section h3').forEach(function (h) {
        h.addEventListener('click', function () {
            root.querySelectorAll('.additional_section_content').forEach(function (c) { c.classList.toggle('show'); });
            root.querySelectorAll('.additional_section').forEach(function (s) { s.classList.toggle('m6-open'); });
        });
    });

    /* ---------- Protect This Post Type? ---------- */
    var cbs = root.querySelectorAll('.membership_restriction_checkbox');
    var aoInput = root.querySelector('input[name="always_on"][type="text"]');
    var aoText = document.getElementById('m6MembersOnlyText');
    function updateAlwaysOn() {
        var enc = '', any = false, n = 0;
        cbs.forEach(function (c) { if (c.checked) { any = true; n++; enc += '1'; } else { enc += '2'; } });
        if (aoInput) { aoInput.value = any ? enc : '1'; }
        if (aoText) { aoText.textContent = n === 0 ? 'Select Members Only Restrictions' : (n === 1 ? '1 Restriction Selected' : n + ' Restrictions Selected'); }
    }
    cbs.forEach(function (c) { c.addEventListener('change', updateAlwaysOn); });
    if (aoText) {
        var initN = 0; cbs.forEach(function (c) { if (c.checked) { initN++; } });
        aoText.textContent = initN === 0 ? 'Select Members Only Restrictions' : (initN === 1 ? '1 Restriction Selected' : initN + ' Restrictions Selected');
    }

    /* ---------- permalink live preview ---------- */
    var perm = form.querySelector('input[name="data_filename"]');
    var permLbl = root.querySelector('.display_permalink');
    if (perm && permLbl) { perm.addEventListener('input', function () { permLbl.textContent = '/' + perm.value.replace(/^\/+/, ''); }); }

    /* ---------- price slider toggle ---------- */
    var ps = form.querySelector('select[name="enable_price_slider"]');
    function togglePriceSlider() {
        root.querySelectorAll('.control-group.price-slider').forEach(function (g) { g.style.display = (ps && ps.value === '1') ? '' : 'none'; });
    }
    if (ps) { ps.addEventListener('change', togglePriceSlider); /* live BD shows the min/max rows on load regardless of the saved value; it only toggles on change */ }

    /* ---------- icon picker ---------- */
    (function () {
        var wrap = root.querySelector('.iconpicker-container');
        if (!wrap) { return; }
        var input = wrap.querySelector('.icp'), pop = wrap.querySelector('.iconpicker-popover'), items = wrap.querySelector('.iconpicker-items');
        var glyph = wrap.querySelector('.input-group-addon i'), hidden = form.querySelector('input[name="icon"]'), search = wrap.querySelector('.iconpicker-search');
        var built = false;
        function build() {
            if (built) { return; }
            built = true;
            var frag = document.createDocumentFragment();
            (window.M6_ICONS || []).forEach(function (raw) {
                var cls = String(raw).replace(/^\./, '').replace(/^fa-/, '');
                var a = document.createElement('a'); a.href = '#'; a.setAttribute('role', 'button'); a.className = 'iconpicker-item'; a.title = '.fa-' + cls; a.dataset.cls = 'fa-' + cls;
                a.innerHTML = '<i class="fa fa-' + cls + '"></i>';
                frag.appendChild(a);
            });
            items.appendChild(frag);
        }
        function setIcon(cls) {
            input.value = cls; glyph.className = 'fa ' + cls;
            hidden.value = '<i class="fa ' + cls + ' fa-fw"></i>';
            items.querySelectorAll('.bg-primary').forEach(function (n) { n.classList.remove('bg-primary'); });
        }
        input.addEventListener('focus', function () { build(); pop.classList.add('open'); });
        input.addEventListener('input', function () { glyph.className = 'fa ' + input.value; hidden.value = '<i class="fa ' + input.value + ' fa-fw"></i>'; });
        items.addEventListener('click', function (e) {
            var a = e.target.closest('.iconpicker-item'); if (!a) { return; }
            e.preventDefault(); setIcon(a.dataset.cls); a.classList.add('bg-primary'); pop.classList.remove('open');
        });
        search.addEventListener('input', function () {
            var q = search.value.toLowerCase();
            items.querySelectorAll('.iconpicker-item').forEach(function (a) { a.style.display = a.title.toLowerCase().indexOf(q) > -1 ? '' : 'none'; });
        });
        document.addEventListener('click', function (e) { if (!wrap.contains(e.target)) { pop.classList.remove('open'); } });
    })();

    /* ---------- select2-like "Select Form to Use" ---------- */
    (function () {
        var box = document.getElementById('m6FormSelect');
        if (!box) { return; }
        var sel = form.querySelector('select[name="form_fields_name"]');
        var choice = box.querySelector('.select2-choice'), chosen = box.querySelector('.select2-chosen'), results = box.querySelector('.select2-results'), search = box.querySelector('.select2-input');
        function render(q) {
            results.innerHTML = '';
            Array.prototype.forEach.call(sel.querySelectorAll('optgroup'), function (g) {
                var li = document.createElement('li'); li.className = 'select2-result select2-result-with-children';
                var lb = document.createElement('div'); lb.className = 'select2-result-label'; lb.textContent = g.label; li.appendChild(lb);
                var ul = document.createElement('ul'); ul.className = 'select2-result-sub'; var n = 0;
                Array.prototype.forEach.call(g.children, function (o) {
                    if (q && o.textContent.toLowerCase().indexOf(q) < 0) { return; }
                    var c = document.createElement('li'); c.className = 'select2-result select2-result-selectable';
                    var d = document.createElement('div'); d.className = 'select2-result-label'; d.textContent = o.textContent; d.dataset.v = o.value; c.appendChild(d); ul.appendChild(c); n++;
                });
                if (n) { li.appendChild(ul); results.appendChild(li); }
            });
        }
        choice.addEventListener('click', function (e) { e.preventDefault(); box.classList.toggle('m6-open'); if (box.classList.contains('m6-open')) { render(''); search.value = ''; search.focus(); } });
        search.addEventListener('input', function () { render(search.value.toLowerCase()); });
        results.addEventListener('click', function (e) {
            var d = e.target.closest('.select2-result-selectable .select2-result-label'); if (!d) { return; }
            sel.value = d.dataset.v; chosen.textContent = d.textContent; box.classList.remove('m6-open');
            var link = root.querySelector('a.form_link'); if (link) { link.href = 'formManager.php?form_search=' + encodeURIComponent(d.dataset.v); }
        });
        document.addEventListener('click', function (e) { if (!box.contains(e.target)) { box.classList.remove('m6-open'); } });
    })();

    /* ---------- code editors ---------- */
    function initEditor(name) {
        if (editors[name] || typeof CodeMirror === 'undefined') { return editors[name]; }
        var ta = form.querySelector('textarea[name="' + name + '"]'); if (!ta) { return null; }
        var cm = CodeMirror.fromTextArea(ta, { mode: 'application/x-httpd-php', theme: 'default', lineNumbers: true, lineWrapping: true, indentUnit: 4 });
        cm.setSize(null, 400);
        var wrap = cm.getWrapperElement();
        var head = document.createElement('div');
        head.className = 'bd:code-head bd:code-head-overlay';
        head.innerHTML = '<button class="bd:btn" type="button" title="Find and replace" data-a="find"><i class="bi bi-search"></i></button><span class="bd:code-label"></span>' +
            '<div class="bd:code-actions"><button class="bd:btn" type="button" title="Undo" data-a="undo"><i class="bi bi-arrow-90deg-left"></i></button>' +
            '<button class="bd:btn" type="button" title="Redo" data-a="redo"><i class="bi bi-arrow-90deg-right"></i></button>' +
            '<button class="bd:btn" type="button" title="Dark code" data-a="theme"><i class="bi bi-moon"></i></button>' +
            '<button class="bd:btn" type="button" title="Copy code" data-a="copy"><i class="bi bi-clipboard"></i></button>' +
            '<button class="bd:btn" type="button" title="Full Screen" data-a="full"><i class="bi bi-arrows-fullscreen"></i></button></div>';
        wrap.appendChild(head);
        wrap.parentNode.classList.add('m6-code');
        head.addEventListener('click', function (e) {
            var b = e.target.closest('button'); if (!b) { return; }
            var a = b.dataset.a;
            if (a === 'undo') { cm.undo(); } else if (a === 'redo') { cm.redo(); }
            else if (a === 'copy') { navigator.clipboard && navigator.clipboard.writeText(cm.getValue()); toast('Code copied'); }
            else if (a === 'theme') { var d = cm.getOption('theme') === 'material-darker'; cm.setOption('theme', d ? 'default' : 'material-darker'); }
            else if (a === 'full') { var f = wrap.parentNode; f.classList.toggle('m6-full'); if (f.classList.contains('m6-full')) { f.style.cssText = 'position:fixed;inset:0;z-index:99999;background:#fff'; cm.setSize('100%', '100%'); } else { f.style.cssText = ''; cm.setSize(null, 400); } cm.refresh(); }
            else if (a === 'find') { toast('Use Ctrl+F inside the editor', true); cm.focus(); }
        });
        cm.on('change', function () { cm.save(); });
        editors[name] = cm;
        return cm;
    }
    function refreshEditors() { setTimeout(function () { Object.keys(editors).forEach(function (k) { editors[k].refresh(); }); }, 30); }
    root.querySelectorAll('[data-m6-code-open]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var key = btn.getAttribute('data-m6-code-open');
            var holder = btn.closest('.control-group'); if (holder) { holder.style.display = 'none'; }
            var bar = root.querySelector('[data-m6-codebar="' + key + '"]'); if (bar) { bar.style.display = 'inline-block'; }
            root.querySelectorAll('[data-m6-code-group="' + key + '"]').forEach(function (g) {
                g.style.display = 'block';
                var ta = g.querySelector('textarea'); if (ta) { initEditor(ta.name); }
            });
            refreshEditors();
        });
    });
    root.querySelectorAll('[data-m6-restore]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var key = btn.getAttribute('data-m6-restore');
            var sel = btn.parentNode.querySelector('select');
            if (!sel || sel.value === '0') { return; }
            if (!window.confirm('Are you sure?\n\nRestoring the Default Code will replace all of the code above with the most recent default code, and any customizations to the code will be lost. Once this change has been saved, it cannot be reverted.')) { return; }
            fetch('fetch-post-type.php?data_id=' + encodeURIComponent(sel.value) + '&_nocache=' + Date.now(), { credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (j) {
                    var s = (j && (j.settings || j.data)) || {};
                    var map = { profile: ['profile_header', 'profile_results_layout', 'profile_footer'], search_results: ['category_header', 'search_results_div', 'category_footer'], detail: ['search_results_layout'] }[key] || [];
                    var applied = 0;
                    map.forEach(function (n) { if (s[n] !== undefined && editors[n]) { editors[n].setValue(String(s[n])); applied++; } });
                    toast(applied ? 'Default code restored (not saved yet)' : 'No default code available for this selection', applied > 0);
                }).catch(function () { toast('Could not load default code', false); });
        });
    });
    root.querySelectorAll('[data-m6-load-revision]').forEach(function (btn) { btn.addEventListener('click', function () { toast('No revisions available', false); }); });

    /* ---------- keyword filter (Search by Keyword) ---------- */
    var kw = root.querySelector('.content_search');
    if (kw) {
        kw.addEventListener('input', function () {
            var q = kw.value.trim().toLowerCase();
            root.classList.toggle('filtering', q.length > 0);
            root.querySelectorAll('.control-group, .additional_section').forEach(function (n) { n.classList.remove('searching'); });
            if (!q) { return; }
            root.querySelectorAll('.profile-tabs .control-group').forEach(function (n) {
                if (n.textContent.toLowerCase().indexOf(q) > -1) { n.classList.add('searching'); var s = n.closest('.additional_section'); if (s) { s.classList.add('searching'); } }
            });
        });
    }

    /* ---------- save (existing save-post-type.php) ---------- */
    function save() {
        updateAlwaysOn();
        Object.keys(editors).forEach(function (k) { editors[k].save(); });
        var fd = new FormData(form);
        fd.append('csrf_token', csrf);
        fd.set('protect_search_results', ['0', '11', '12'].indexOf(String(aoInput ? aoInput.value : '')) > -1 ? '1' : '0');
        var m = form.querySelector('select[name="enable_map"]'); if (m) { fd.set('display_map_location', m.value === '1' ? 'Yes' : 'No'); }
        var sm = form.querySelector('select[name="enable_search_results_map"]'); if (sm) { fd.set('display_google_map_option', sm.value === '1' ? 'Yes' : 'No'); }
        var pr = form.querySelector('select[name="search_priority_flag"]'); if (pr) { fd.set('category_ignore_search_priority', pr.value === '1' ? '0' : '1'); }
        // switches post two checkboxes with the same name; keep the effective value only
        ['data_active', 'allow_post_links'].forEach(function (n) {
            var boxes = form.querySelectorAll('input[name="' + n + '"]'); if (!boxes.length) { return; }
            var on = false; boxes.forEach(function (b) { if (b.value === '1' && b.checked) { on = true; } });
            fd.set(n, on ? '1' : '0');
        });
        document.querySelectorAll('.m6-save').forEach(function (b) { b.disabled = true; });
        fetch(window.M6_SAVE_URL, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-Token': csrf } })
            .then(function (r) { return r.json(); })
            .then(function (j) { toast(j && j.status === 'success' ? (j.message || 'Changes saved') : ((j && j.message) || 'Save failed'), j && j.status === 'success'); })
            .catch(function () { toast('Save failed', false); })
            .then(function () { document.querySelectorAll('.m6-save').forEach(function (b) { b.disabled = false; }); });
    }
    document.querySelectorAll('.m6-save').forEach(function (b) { b.addEventListener('click', save); });

    /* ---------- BD -> Localhost Sync for This Post Type ---------- */
    function syncThisPostType(e) {
        var btn = e.currentTarget;
        var dataId = btn.getAttribute('data-data-id') || (form ? (form.querySelector('[name="data_id"]') || {}).value : '');
        if (!dataId) { return; }
        var oldHtml = btn.innerHTML;
        document.querySelectorAll('.m6-sync-bd').forEach(function (b) {
            b.disabled = true;
            b.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Syncing...';
        });
        toast('Syncing settings from Brilliant Directories API...', true);
        fetch('fetch-post-type.php?data_id=' + encodeURIComponent(dataId) + '&action=sync_single', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'X-CSRF-Token': csrf }
        })
        .then(function (r) { return r.json(); })
        .then(function (j) {
            if (j && j.status === 'success') {
                toast(j.message || 'Successfully synced from Brilliant Directories! Reloading...', true);
                setTimeout(function () {
                    window.location.reload();
                }, 1000);
            } else {
                toast((j && j.message) || 'BD Sync failed', false);
                document.querySelectorAll('.m6-sync-bd').forEach(function (b) {
                    b.disabled = false;
                    b.innerHTML = oldHtml;
                });
            }
        })
        .catch(function (err) {
            toast('Network error during BD Sync', false);
            document.querySelectorAll('.m6-sync-bd').forEach(function (b) {
                b.disabled = false;
                b.innerHTML = oldHtml;
            });
        });
    }
    document.querySelectorAll('.m6-sync-bd').forEach(function (b) { b.addEventListener('click', syncThisPostType); });

})();

/* Module 6 shared admin shell (postTypes + viewPosts) */
(function () {
    'use strict';
    if (!document.body.classList.contains('m6-page')) { return; }
    var side = document.getElementById('mainSidebar');
    var backdrop = document.getElementById('sidebarBackdrop');
    var mob = document.getElementById('mobileNavToggleBtn');
    var col = document.getElementById('btnToggleSidebar');
    var main = document.querySelector('main.main-content');
    var topBack = document.getElementById('m6MobileTopBack');

    function closeDrawer() {
        if (side) { side.classList.remove('mobile-open'); }
        if (backdrop) { backdrop.classList.remove('active'); }
        document.body.classList.remove('m6-drawer-open');
    }

    function openDrawer() {
        if (side) { side.classList.add('mobile-open'); }
        if (backdrop) { backdrop.classList.add('active'); }
        document.body.classList.add('m6-drawer-open');
    }

    function syncMobileBack() {
        if (!topBack) { return; }
        var contentBack = document.querySelector('.m6 .back-button');
        var href = contentBack && contentBack.getAttribute('href');
        if (href && href !== '#' && href.indexOf('javascript') !== 0) {
            topBack.href = href;
            topBack.removeAttribute('hidden');
            topBack.setAttribute('aria-hidden', 'false');
        } else {
            topBack.setAttribute('hidden', '');
            topBack.setAttribute('aria-hidden', 'true');
        }
    }

    if (mob && side) {
        mob.addEventListener('click', function () {
            if (side.classList.contains('mobile-open')) { closeDrawer(); } else { openDrawer(); }
        });
    }
    if (backdrop) { backdrop.addEventListener('click', closeDrawer); }
    if (col && side) {
        col.addEventListener('click', function () {
            side.classList.toggle('collapsed');
            if (main) { main.classList.toggle('collapsed-sidebar'); }
        });
    }
    var tog = document.getElementById('myContentToggle');
    var sub = document.getElementById('myContentSubmenu');
    if (tog && sub) {
        tog.addEventListener('click', function (e) {
            e.preventDefault();
            var hide = getComputedStyle(sub).display !== 'none';
            sub.style.display = hide ? 'none' : '';
            var item = tog.closest('.nav-item');
            if (item) { item.classList.toggle('active', !hide); }
            var ic = tog.querySelector('.bi-chevron-down, .bi-chevron-right');
            if (ic) {
                ic.classList.toggle('bi-chevron-down', !hide);
                ic.classList.toggle('bi-chevron-right', hide);
            }
        });
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { closeDrawer(); }
    });
    window.addEventListener('resize', function () {
        if (window.innerWidth > 768) { closeDrawer(); syncMobileBack(); }
    });
    syncMobileBack();
})();



