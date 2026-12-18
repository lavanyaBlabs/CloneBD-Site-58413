/* module6/manage.js - UI behaviour for the Manage Posts screen (viewPosts.php).
 * Vanilla JS, no data: rows/options are rendered by PHP presets (module6/manage/presets.php).
 * Frontend-only: modals open/close, bulk select, picker/popover behaviour. */
(function () {
    'use strict';
    var root = document.getElementById('load-html');
    if (!root) { return; }
    var overlay = document.getElementById('m6a-overlay');
    var openModal = null;
    /* neutral broken-image glyph (live shows the browser's broken-image icon for a missing file) */
    var BROKEN_IMG = 'data:image/svg+xml;utf8,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16"><path d="M1.5 1.5h9l4 4v9h-13z" fill="#f4f4f4" stroke="#9a9a9a"/><path d="M3 12l3-4 2 2 2-3 3 5z" fill="#5cb85c"/><circle cx="5" cy="5" r="1.3" fill="#4a90d9"/></svg>');

    function $(sel, ctx) { return (ctx || document).querySelector(sel); }
    function $$(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }

    function show(id) {
        closeModal();
        var m = document.getElementById(id);
        if (!m) { return null; }
        m.classList.add('open');
        overlay.classList.add('open');
        openModal = m;
        return m;
    }
    function closeModal() {
        if (openModal) { openModal.classList.remove('open'); openModal = null; }
        overlay.classList.remove('open');
        $$('.m6a-s2.open').forEach(function (s) { s.classList.remove('open'); });
    }

    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeModal(); } });
    overlay.addEventListener('click', closeModal);
    $$('.m6a-modal .cancel').forEach(function (b) { b.addEventListener('click', closeModal); });
    $$('.m6a-modal .confirm').forEach(function (b) { b.addEventListener('click', closeModal); });

    /* member picker (select2 look-alike) */
    $$('.m6a-s2').forEach(function (s2) {
        var choice = $('.m6a-s2-choice', s2);
        var input = $('input', s2);
        choice.addEventListener('click', function () {
            s2.classList.toggle('open');
            if (s2.classList.contains('open')) { input.focus(); }
        });
        $('.m6a-s2-results', s2).addEventListener('click', function (e) {
            var li = e.target.closest('li');
            if (!li || li.classList.contains('none')) { return; }
            $('.m6a-s2-chosen', s2).textContent = li.textContent;
            s2.classList.add('chosen');
            s2.classList.remove('open');
        });
    });

    /* publish new post */
    var pub = $('.publish_new_post', root);
    if (pub) { pub.addEventListener('click', function (e) { e.preventDefault(); show('m6a-publish'); }); }

    /* row actions */
    root.addEventListener('click', function (e) {
        var a = e.target.closest('a');
        if (!a) { return; }
        if (a.classList.contains('moveOwnership')) { e.preventDefault(); show('m6a-assign'); }
        else if (a.classList.contains('changeFilename')) {
            e.preventDefault();
            var m = show('m6a-url');
            var inp = $('input.post_filename', m);
            inp.value = a.getAttribute('post-filename') || '';
            $('.dc_filename', m).textContent = '/' + (a.getAttribute('data-category-url') || '') + '/';
            $('select.url_type', m).value = 'default';
            inp.disabled = true; inp.classList.add('not-allowed');
        } else if (a.classList.contains('editImage')) {
            e.preventDefault();
            var im = show('m6a-image');
            var src = a.getAttribute('data-img') || '';
            $('.active-image img', im).src = src || BROKEN_IMG;
            var base = src.split('/').pop() || '';
            var dot = base.lastIndexOf('.');
            $('input[name=filename]', im).value = '/pictures/post/' + (dot > 0 ? base.slice(0, dot) : base);
            $('.img-ext', im).textContent = dot > 0 ? base.slice(dot) : '';
        } else if (a.classList.contains('deleterow')) { e.preventDefault(); show('m6a-delete'); }
        else if (a.classList.contains('perform-bulk')) {
            e.preventDefault();
            var act = $('#bulk-action-type').value;
            if (act === 'movem') { show('m6a-assign'); }
            else if (act === 'deletem') { show('m6a-delete'); }
        } else if (a.getAttribute('href') === '#') { e.preventDefault(); }
    });

    /* custom url toggle */
    var urlType = $('#m6a-url select.url_type');
    if (urlType) {
        urlType.addEventListener('change', function () {
            var inp = $('#m6a-url input.post_filename');
            var custom = urlType.value === 'custom';
            inp.disabled = !custom;
            inp.classList.toggle('not-allowed', !custom);
        });
    }

    /* publish modal: enable "Login to create post" only when both choices made (UI state) */
    var pubType = $('#m6a-publish select.data_id');
    var pubBtn = $('#m6a-publish .confirm');
    if (pubBtn) { pubBtn.setAttribute('disabled', 'disabled'); pubBtn.style.opacity = '1'; }

    /* toggle-all checkbox + select-all banners */
    var toggleAll = $('.toggle-all', root);
    var checks = $$('.check-bulk', root);
    var selAll = $('.select-all', root);
    var deselAll = $('.deselect-all', root);
    function syncChecks() {
        var n = checks.filter(function (c) { return c.checked; }).length;
        if (toggleAll) { toggleAll.checked = checks.length > 0 && n === checks.length; }
        if (selAll) { selAll.style.display = n > 0 && n === checks.length ? 'inline-block' : 'none'; }
        if (deselAll) { deselAll.style.display = 'none'; }
    }
    if (toggleAll) {
        toggleAll.addEventListener('change', function () {
            checks.forEach(function (c) { c.checked = toggleAll.checked; });
            syncChecks();
        });
    }
    checks.forEach(function (c) { c.addEventListener('change', syncChecks); });
    if (selAll) {
        selAll.addEventListener('click', function () { selAll.style.display = 'none'; deselAll.style.display = 'inline-block'; });
    }
    if (deselAll) {
        deselAll.addEventListener('click', function () {
            checks.forEach(function (c) { c.checked = false; });
            toggleAll.checked = false;
            deselAll.style.display = 'none';
        });
    }

    /* featured post: enable end date when checked (UI only) */
    $$('.featured-post input[type=checkbox]', root).forEach(function (cb) {
        cb.addEventListener('change', function () {
            var box = cb.closest('.featured-post');
            var clear = $('.delete_image', box);
            if (clear) { clear.style.display = cb.checked ? 'inline' : 'none'; }
        });
    });
    $$('.featured-post .delete_image', root).forEach(function (c) {
        c.addEventListener('click', function () {
            var box = c.closest('.featured-post');
            $('.sticky_post_picker', box).value = '';
            c.style.display = 'none';
        });
    });

    /* search box filters visible rows by text (client-side convenience) */
    var search = $('#irow_filter input', root);
    if (search) {
        search.addEventListener('input', function () {
            var q = search.value.toLowerCase();
            $$('#irow > tbody > tr[role=row]', root).forEach(function (tr) {
                tr.style.display = !q || tr.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
            });
        });
    }

    /* hover popover on the featured-post help icon (bootstrap popover look) */
    var pop = null;
    $$('.menuSelectHelp', root).forEach(function (ic) {
        ic.addEventListener('mouseenter', function () {
            pop = document.createElement('div');
            pop.className = 'm6a-popover';
            pop.innerHTML = '<div class="popover-content">' + ic.getAttribute('data-content') + '</div>';
            document.body.appendChild(pop);
            var r = ic.getBoundingClientRect();
            pop.style.left = (window.scrollX + r.left + r.width / 2 - pop.offsetWidth / 2) + 'px';
            pop.style.top = (window.scrollY + r.top - pop.offsetHeight - 10) + 'px';
        });
        ic.addEventListener('mouseleave', function () { if (pop) { pop.remove(); pop = null; } });
    });

    /* post-type picker: update the label immediately; navigation is a normal link */
    /* keep the type dropdown closed after click (hover menu) */
    $$('.features_posts_count li a', root).forEach(function (a) {
        a.addEventListener('click', function () { a.blur(); });
    });
})();

/* shell sidebar toggles (keep in sync with module6.js) */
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



/* DataTables-style responsive column widths (live recomputes the inline th widths from the wrapper width) */
(function () {
    var wrap = document.getElementById('irow_wrapper');
    if (!wrap) { return; }
    var ths = Array.prototype.slice.call(wrap.querySelectorAll('table > thead > tr > th'));
    if (ths.length < 4) { return; }
    var base = ths.map(function (t) { return parseFloat(t.style.width) || 0; });
    var rest = base.slice(1).reduce(function (a, b) { return a + b; }, 0);
    function fit() {
        var W = wrap.getBoundingClientRect().width;
        var k = (W - 5 - base[0]) / rest;
        ths.forEach(function (t, i) { if (i > 0 && base[i]) { t.style.width = Math.round(base[i] * k) + 'px'; } });
    }
    fit();
})();
