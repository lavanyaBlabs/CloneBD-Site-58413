/* postTypesEdit.js - Interactive UI & Two-Way Sync Logic for Edit Post Type */
'use strict';

const initialFormValues = {};

document.addEventListener('DOMContentLoaded', function () {
    initTabs();
    initMembersOnlyDropdown();
    initPermalinkPreview();
    initSidebarIconPicker();
    initFormSelectSearch();
    initPhotoFormSelectSearch();
    initAdditionalAccordion();
    initPriceSliderToggle();
    initKeywordSearchFilter();
    initShellControls();
    initTabs2And3Helpers();
    initKeyboardShortcuts();
    captureInitialValues();
    enforceZeroHorizontalScroll();

    setTimeout(enforceZeroHorizontalScroll, 60);
    window.addEventListener('scroll', enforceZeroHorizontalScroll, { passive: true });
    window.addEventListener('resize', enforceZeroHorizontalScroll, { passive: true });
});

function enforceZeroHorizontalScroll() {
    if (window.scrollX !== 0 || document.documentElement.scrollLeft !== 0 || document.body.scrollLeft !== 0) {
        window.scrollTo(0, window.scrollY);
        document.documentElement.scrollLeft = 0;
        document.body.scrollLeft = 0;
    }
}

function captureInitialValues() {
    const form = document.getElementById('postTypeForm');
    if (!form) return;
    const elements = form.querySelectorAll('input, select, textarea');
    elements.forEach(function (el) {
        if (el.name) {
            initialFormValues[el.name] = el.type === 'radio' ? (el.checked ? el.value : (initialFormValues[el.name] || '')) : el.value;
        }
    });
}

/* ==========================================================================
   TAB NAVIGATION (Supports ?tab= & #hash)
   ========================================================================== */
function initTabs() {
    const tabButtons = document.querySelectorAll('.bd-tab-btn, .tab-btn');
    tabButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetId = btn.getAttribute('data-target');
            if (!targetId) return;

            tabButtons.forEach(function (b) { b.classList.remove('active'); });
            document.querySelectorAll('.tab-panel').forEach(function (p) { p.classList.remove('active'); });

            btn.classList.add('active');
            const targetPanel = document.getElementById(targetId);
            if (targetPanel) {
                targetPanel.classList.add('active');
            }
            if (history.replaceState) {
                history.replaceState(null, '', '#' + targetId);
            }
            enforceZeroHorizontalScroll();
        });
    });

    const initialHash = window.location.hash ? window.location.hash.replace('#', '') : '';
    const urlQuery = new URLSearchParams(window.location.search);
    const initialTab = urlQuery.get('tab') || initialHash;
    if (initialTab) {
        const activeBtn = document.querySelector('.tab-btn[data-target="' + initialTab + '"]') ||
                          document.querySelector('.tab-btn[data-target="tab-' + initialTab + '"]');
        if (activeBtn) {
            activeBtn.click();
        }
    }
}

/* ==========================================================================
   PROTECT THIS POST TYPE? (Multi-Flag always_on Dropdown)
   ========================================================================== */
function syncCheckboxesFromAlwaysOn(alwaysOnStr) {
    const checkboxes = document.querySelectorAll('.membership_restriction_checkbox[attr-field-name="always_on"]');
    const val = String(alwaysOnStr || '1').trim();
    if (!checkboxes.length) return;

    if (val.length <= 1) {
        if (val === '0') {
            checkboxes.forEach(function (cb) { cb.checked = true; });
        } else if (val === '2') {
            checkboxes.forEach(function (cb) {
                cb.checked = (cb.getAttribute('attr-permission-restriction') !== 'search_results');
            });
        } else {
            checkboxes.forEach(function (cb) { cb.checked = false; });
        }
    } else {
        for (let i = 0; i < val.length; i++) {
            const cb = document.querySelector('.membership_restriction_checkbox[attr-always-on-value="' + i + '"]');
            if (cb) {
                cb.checked = (val.charAt(i) === '1');
            }
        }
    }
    updateMembersOnlyTriggerLabel();
}

function updateMembersOnlyTriggerLabel() {
    const triggerText = document.getElementById('membersOnlyTriggerText');
    if (!triggerText) return;
    const checkedCount = document.querySelectorAll('.membership_restriction_checkbox[attr-field-name="always_on"]:checked').length;
    if (checkedCount === 0) {
        triggerText.textContent = 'Select Members Only Restrictions';
    } else if (checkedCount === 1) {
        triggerText.textContent = '1 Restriction Selected';
    } else {
        triggerText.textContent = checkedCount + ' Restrictions Selected';
    }
}

function updateAlwaysOnFromCheckboxes() {
    const checkboxes = document.querySelectorAll('.membership_restriction_checkbox[attr-field-name="always_on"]');
    const hiddenInput = document.getElementById('always_on_val');
    if (!hiddenInput || !checkboxes.length) return;

    if (checkboxes.length === 1) {
        hiddenInput.value = checkboxes[0].checked ? '0' : '1';
    } else {
        let anyChecked = false;
        let encoded = '';
        checkboxes.forEach(function (cb) {
            if (cb.checked) {
                anyChecked = true;
                encoded += '1';
            } else {
                encoded += '2';
            }
        });
        hiddenInput.value = anyChecked ? encoded : '1';
    }
    updateMembersOnlyTriggerLabel();
}

function initMembersOnlyDropdown() {
    const container = document.getElementById('membersOnlyContainer');
    const trigger = document.getElementById('membersOnlyTrigger');
    const hiddenInput = document.getElementById('always_on_val');
    const checkboxes = document.querySelectorAll('.membership_restriction_checkbox[attr-field-name="always_on"]');

    if (hiddenInput) {
        syncCheckboxesFromAlwaysOn(hiddenInput.value);
    }

    if (trigger && container) {
        trigger.addEventListener('click', function (e) {
            e.stopPropagation();
            closeAllFloatingMenus(container);
            container.classList.toggle('open');
        });
    }

    checkboxes.forEach(function (cb) {
        cb.addEventListener('change', function () {
            updateAlwaysOnFromCheckboxes();
        });
    });

    document.addEventListener('click', function (e) {
        if (container && !container.contains(e.target)) {
            container.classList.remove('open');
        }
    });
}

/* ==========================================================================
   URL PERMALINK LIVE PREVIEW
   ========================================================================== */
function initPermalinkPreview() {
    const slugInput = document.getElementById('data_filename');
    const linkEl = document.getElementById('permalinkPreviewLink');
    const spanEl = document.getElementById('permalinkPreviewText');
    if (!slugInput || !linkEl || !spanEl) return;

    const baseUrl = (linkEl.getAttribute('data-base-url') || '').replace(/\/+$/, '');
    const syncSlug = function () {
        const cleanSlug = String(slugInput.value || '').replace(/^\/+/, '').trim();
        spanEl.textContent = cleanSlug ? '/' + cleanSlug : '/';
        if (baseUrl) {
            linkEl.setAttribute('href', baseUrl + '/' + cleanSlug);
        }
    };

    slugInput.addEventListener('input', syncSlug);
    syncSlug();
}

/* ==========================================================================
   POST SIDEBAR ICON PICKER + USE HTML IMAGE TOGGLE
   ========================================================================== */
function extractFaClassFromIconHtml(htmlVal) {
    const match = String(htmlVal || '').match(/\bfa-([a-z0-9-]+)\b/i);
    if (match && match[1] && match[1].toLowerCase() !== 'fw' && match[1].toLowerCase() !== 'lg') {
        return 'fa-' + match[1].toLowerCase();
    }
    return '';
}

function initSidebarIconPicker() {
    const useHtmlCheckbox = document.getElementById('useHtmlIconCheckbox');
    const pickerGroup = document.getElementById('iconPickerGroup');
    const pickerInput = document.getElementById('iconPickerText');
    const previewGlyph = document.getElementById('iconPreviewGlyph');
    const toggleBtn = document.getElementById('iconPickerToggleBtn');
    const actualInput = document.getElementById('iconActualInput');
    const popover = document.getElementById('iconPickerPopover');
    const searchInput = document.getElementById('iconPickerSearch');

    if (!pickerInput || !actualInput || !useHtmlCheckbox) return;

    let savedFaClass = extractFaClassFromIconHtml(actualInput.value) || 'fa-calendar';
    let savedHtmlValue = '';

    const applyPickerIcon = function (iconCls, updateActual) {
        const cleanCls = iconCls.indexOf('fa-') === 0 ? iconCls : 'fa-' + iconCls.replace(/^fa\s+/i, '');
        pickerInput.value = cleanCls;
        savedFaClass = cleanCls;
        if (previewGlyph) {
            previewGlyph.className = 'fa ' + cleanCls;
        }
        if (updateActual) {
            actualInput.value = '<i class="fa ' + cleanCls + ' fa-fw"></i>';
        }
        if (popover) {
            popover.querySelectorAll('.iconpicker-item.bg-primary').forEach(function (el) {
                el.classList.remove('bg-primary');
            });
            const activeItem = popover.querySelector('.iconpicker-item[data-icon="' + cleanCls + '"]');
            if (activeItem) {
                activeItem.classList.add('bg-primary');
            }
        }
    };

    // Detect if existing saved value is custom HTML (not an FA icon tag)
    const rawInitial = String(actualInput.value || '').trim();
    const isInitiallyHtml = rawInitial !== '' && rawInitial.indexOf('<img') !== -1;
    if (isInitiallyHtml) {
        useHtmlCheckbox.checked = true;
        savedHtmlValue = rawInitial;
        if (pickerGroup) pickerGroup.style.display = 'none';
        actualInput.style.display = 'block';
    } else {
        useHtmlCheckbox.checked = false;
        applyPickerIcon(savedFaClass, rawInitial === '');
    }

    useHtmlCheckbox.addEventListener('change', function () {
        if (useHtmlCheckbox.checked) {
            savedFaClass = pickerInput.value.trim() || savedFaClass || 'fa-calendar';
            if (pickerGroup) pickerGroup.style.display = 'none';
            if (popover) popover.classList.remove('open');
            actualInput.style.display = 'block';
            actualInput.setAttribute('placeholder', '<img src="image-filename">');
            actualInput.value = savedHtmlValue || '';
        } else {
            savedHtmlValue = actualInput.value;
            actualInput.style.display = 'none';
            if (pickerGroup) pickerGroup.style.display = 'flex';
            applyPickerIcon(savedFaClass || 'fa-calendar', true);
        }
    });

    const togglePopover = function (e) {
        e.stopPropagation();
        if (!popover) return;
        const willOpen = !popover.classList.contains('open');
        closeAllFloatingMenus(popover);
        if (willOpen) {
            popover.classList.add('open');
            if (searchInput) {
                searchInput.value = '';
                filterIconPopover('');
                setTimeout(function () { searchInput.focus(); }, 20);
            }
        }
    };

    if (toggleBtn) toggleBtn.addEventListener('click', togglePopover);
    pickerInput.addEventListener('click', togglePopover);
    pickerInput.addEventListener('input', function () {
        if (!useHtmlCheckbox.checked) {
            const val = pickerInput.value.trim();
            if (val) {
                const cleanCls = val.indexOf('fa-') === 0 ? val : 'fa-' + val;
                if (previewGlyph) previewGlyph.className = 'fa ' + cleanCls;
                savedFaClass = cleanCls;
                actualInput.value = '<i class="fa ' + cleanCls + ' fa-fw"></i>';
            }
        }
    });

    const filterIconPopover = function (kw) {
        if (!popover) return;
        const q = String(kw || '').toLowerCase().trim();
        popover.querySelectorAll('.iconpicker-item').forEach(function (item) {
            const iconName = (item.getAttribute('data-icon') || '').toLowerCase();
            item.style.display = (!q || iconName.indexOf(q) !== -1) ? 'flex' : 'none';
        });
    };

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            filterIconPopover(searchInput.value);
        });
        searchInput.addEventListener('click', function (e) { e.stopPropagation(); });
    }

    if (popover) {
        popover.addEventListener('click', function (e) {
            const item = e.target.closest('.iconpicker-item');
            if (!item) {
                e.stopPropagation();
                return;
            }
            e.preventDefault();
            e.stopPropagation();
            const picked = item.getAttribute('data-icon');
            if (picked) {
                applyPickerIcon(picked, true);
                popover.classList.remove('open');
            }
        });
    }

    document.addEventListener('click', function (e) {
        if (popover && !popover.contains(e.target) && e.target !== toggleBtn && e.target !== pickerInput) {
            popover.classList.remove('open');
        }
    });
}

/* ==========================================================================
   SELECT FORM TO USE (Dynamic Mirror of Native <select> + Search + Edit Link)
   ========================================================================== */
function initFormSelectSearch() {
    const wrapper = document.getElementById('formSelectWrapper');
    const nativeSelect = document.getElementById('formFieldsSelect');
    const choiceBtn = document.getElementById('formSelectChoiceBtn');
    const choiceLabel = document.getElementById('formSelectChoiceLabel');
    const dropPanel = document.getElementById('formSelectDrop');
    const searchInput = document.getElementById('formSelectSearchInput');
    const resultsList = document.getElementById('formSelectResults');
    const editFormLink = document.getElementById('editFormLink');

    if (!wrapper || !nativeSelect || !choiceBtn || !choiceLabel || !resultsList) return;

    const updateEditLink = function (slug) {
        if (editFormLink && slug) {
            editFormLink.setAttribute('href', 'formBuilder.php?form_name=' + encodeURIComponent(slug) + '&action=edit');
        }
    };

    const renderOptions = function (filterText) {
        const kw = String(filterText || '').toLowerCase().trim();
        resultsList.innerHTML = '';
        let totalMatches = 0;

        const children = Array.from(nativeSelect.children);
        children.forEach(function (node) {
            if (node.tagName === 'OPTGROUP') {
                const matchingOpts = Array.from(node.children).filter(function (opt) {
                    return !kw || opt.textContent.toLowerCase().indexOf(kw) !== -1 || opt.value.toLowerCase().indexOf(kw) !== -1;
                });
                if (matchingOpts.length > 0) {
                    const grpEl = document.createElement('li');
                    grpEl.className = 'bd-select2-group-label';
                    grpEl.textContent = node.getAttribute('label') || '';
                    resultsList.appendChild(grpEl);

                    matchingOpts.forEach(function (opt) {
                        totalMatches++;
                        const li = document.createElement('li');
                        li.className = 'bd-select2-option' + (opt.value === nativeSelect.value ? ' is-highlighted' : '');
                        li.textContent = opt.textContent;
                        li.setAttribute('data-value', opt.value);
                        li.addEventListener('click', function (e) {
                            e.stopPropagation();
                            nativeSelect.value = opt.value;
                            choiceLabel.textContent = opt.textContent;
                            updateEditLink(opt.value);
                            wrapper.classList.remove('open');
                            nativeSelect.dispatchEvent(new Event('change'));
                        });
                        resultsList.appendChild(li);
                    });
                }
            }
        });

        if (totalMatches === 0) {
            const emptyLi = document.createElement('li');
            emptyLi.className = 'bd-select2-empty';
            emptyLi.textContent = 'No matching feature forms found';
            resultsList.appendChild(emptyLi);
        }
    };

    const selectedOption = nativeSelect.options[nativeSelect.selectedIndex];
    if (selectedOption) {
        choiceLabel.textContent = selectedOption.textContent;
        updateEditLink(selectedOption.value);
    }

    choiceBtn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const isOpen = wrapper.classList.contains('open');
        closeAllFloatingMenus(wrapper);
        if (!isOpen) {
            wrapper.classList.add('open');
            if (searchInput) {
                searchInput.value = '';
                renderOptions('');
                setTimeout(function () { searchInput.focus(); }, 20);
            } else {
                renderOptions('');
            }
        } else {
            wrapper.classList.remove('open');
        }
    });

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            renderOptions(searchInput.value);
        });
        searchInput.addEventListener('click', function (e) { e.stopPropagation(); });
    }

    if (dropPanel) {
        dropPanel.addEventListener('click', function (e) { e.stopPropagation(); });
    }

    nativeSelect.addEventListener('change', function () {
        const opt = nativeSelect.options[nativeSelect.selectedIndex];
        if (opt) {
            choiceLabel.textContent = opt.textContent;
            updateEditLink(opt.value);
        }
    });

    document.addEventListener('click', function (e) {
        if (!wrapper.contains(e.target)) {
            wrapper.classList.remove('open');
        }
    });
}

/* ==========================================================================
   PER-PHOTO CUSTOM FIELDS FORM (Dynamic Mirror of Native <select> + Search + Edit Link)
   ========================================================================== */
function initPhotoFormSelectSearch() {
    const wrapper = document.getElementById('photoFormSelectWrapper');
    const nativeSelect = document.getElementById('photoFormSelect');
    const choiceBtn = document.getElementById('photoFormSelectChoiceBtn');
    const choiceLabel = document.getElementById('photoFormSelectChoiceLabel');
    const dropPanel = document.getElementById('photoFormSelectDrop');
    const searchInput = document.getElementById('photoFormSelectSearchInput');
    const resultsList = document.getElementById('photoFormSelectResults');
    const editFormLink = document.getElementById('editPhotoFormLink');

    if (!wrapper || !nativeSelect || !choiceBtn || !choiceLabel || !resultsList) return;

    const updateEditLink = function (slug) {
        if (!editFormLink) return;
        if (slug && slug.trim() !== '') {
            editFormLink.setAttribute('href', 'formBuilder.php?form_name=' + encodeURIComponent(slug) + '&action=edit');
            editFormLink.style.opacity = '1';
            editFormLink.style.cursor = 'pointer';
            editFormLink.removeAttribute('title');
        } else {
            editFormLink.setAttribute('href', 'javascript:void(0);');
            editFormLink.style.opacity = '0.5';
            editFormLink.style.cursor = 'not-allowed';
            editFormLink.setAttribute('title', 'No form selected');
        }
    };

    if (editFormLink) {
        editFormLink.addEventListener('click', function(e) {
            if (!nativeSelect.value || nativeSelect.value.trim() === '') {
                e.preventDefault();
                alert('Please select a form first to edit.');
            }
        });
    }

    const renderOptions = function (filterText) {
        const kw = String(filterText || '').toLowerCase().trim();
        resultsList.innerHTML = '';
        let totalMatches = 0;

        const children = Array.from(nativeSelect.children);
        children.forEach(function (node) {
            if (node.tagName === 'OPTION') {
                if (!kw || node.textContent.toLowerCase().indexOf(kw) !== -1 || node.value.toLowerCase().indexOf(kw) !== -1) {
                    totalMatches++;
                    const li = document.createElement('li');
                    li.className = 'bd-select2-option' + (node.value === nativeSelect.value ? ' is-highlighted' : '');
                    li.textContent = node.textContent;
                    li.setAttribute('data-value', node.value);
                    li.addEventListener('click', function (e) {
                        e.stopPropagation();
                        nativeSelect.value = node.value;
                        choiceLabel.textContent = node.textContent;
                        updateEditLink(node.value);
                        wrapper.classList.remove('open');
                        nativeSelect.dispatchEvent(new Event('change'));
                    });
                    resultsList.appendChild(li);
                }
            } else if (node.tagName === 'OPTGROUP') {
                const matchingOpts = Array.from(node.children).filter(function (opt) {
                    return !kw || opt.textContent.toLowerCase().indexOf(kw) !== -1 || opt.value.toLowerCase().indexOf(kw) !== -1;
                });
                if (matchingOpts.length > 0) {
                    const grpEl = document.createElement('li');
                    grpEl.className = 'bd-select2-group-label';
                    grpEl.textContent = node.getAttribute('label') || '';
                    resultsList.appendChild(grpEl);

                    matchingOpts.forEach(function (opt) {
                        totalMatches++;
                        const li = document.createElement('li');
                        li.className = 'bd-select2-option' + (opt.value === nativeSelect.value ? ' is-highlighted' : '');
                        li.textContent = opt.textContent;
                        li.setAttribute('data-value', opt.value);
                        li.addEventListener('click', function (e) {
                            e.stopPropagation();
                            nativeSelect.value = opt.value;
                            choiceLabel.textContent = opt.textContent;
                            updateEditLink(opt.value);
                            wrapper.classList.remove('open');
                            nativeSelect.dispatchEvent(new Event('change'));
                        });
                        resultsList.appendChild(li);
                    });
                }
            }
        });

        if (totalMatches === 0) {
            const emptyLi = document.createElement('li');
            emptyLi.className = 'bd-select2-empty';
            emptyLi.textContent = 'No matching forms found';
            resultsList.appendChild(emptyLi);
        }
    };

    const selectedOption = nativeSelect.options[nativeSelect.selectedIndex];
    if (selectedOption) {
        choiceLabel.textContent = selectedOption.textContent;
        updateEditLink(selectedOption.value);
    }

    choiceBtn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const isOpen = wrapper.classList.contains('open');
        closeAllFloatingMenus(wrapper);
        if (!isOpen) {
            wrapper.classList.add('open');
            if (searchInput) {
                searchInput.value = '';
                renderOptions('');
                setTimeout(function () { searchInput.focus(); }, 20);
            } else {
                renderOptions('');
            }
        } else {
            wrapper.classList.remove('open');
        }
    });

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            renderOptions(searchInput.value);
        });
        searchInput.addEventListener('click', function (e) { e.stopPropagation(); });
    }

    if (dropPanel) {
        dropPanel.addEventListener('click', function (e) { e.stopPropagation(); });
    }

    nativeSelect.addEventListener('change', function () {
        const opt = nativeSelect.options[nativeSelect.selectedIndex];
        if (opt) {
            choiceLabel.textContent = opt.textContent;
            updateEditLink(opt.value);
        }
    });

    document.addEventListener('click', function (e) {
        if (!wrapper.contains(e.target)) {
            wrapper.classList.remove('open');
        }
    });
}

function closeAllFloatingMenus(exceptEl) {
    const mo = document.getElementById('membersOnlyContainer');
    const ip = document.getElementById('iconPickerPopover');
    const fs = document.getElementById('formSelectWrapper');
    const pf = document.getElementById('photoFormSelectWrapper');
    if (mo && mo !== exceptEl) mo.classList.remove('open');
    if (ip && ip !== exceptEl) ip.classList.remove('open');
    if (fs && fs !== exceptEl) fs.classList.remove('open');
    if (pf && pf !== exceptEl) pf.classList.remove('open');
}

/* ==========================================================================
   ADDITIONAL SETTINGS ACCORDION & PRICE SLIDER TOGGLE
   ========================================================================== */
function bindAdditionalAccordion(headerId, contentId) {
    const header = document.getElementById(headerId);
    const content = document.getElementById(contentId);
    if (!header || !content) return;

    const section = header.closest('.additional_section');
    header.addEventListener('click', function (e) {
        e.preventDefault();
        const isShown = content.classList.contains('show');
        if (isShown) {
            content.classList.remove('show');
            if (section) section.classList.add('is-collapsed');
        } else {
            content.classList.add('show');
            if (section) section.classList.remove('is-collapsed');
        }
    });
}

function initAdditionalAccordion() {
    bindAdditionalAccordion('accHeaderGeneral', 'accContentGeneral');
    bindAdditionalAccordion('accHeaderSearch', 'accContentSearch');
}

function setupLegacyAccordion(headerId, contentId) {
    const header = document.getElementById(headerId);
    const content = document.getElementById(contentId);
    if (!header || !content) return;

    header.addEventListener('click', function (e) {
        e.preventDefault();
        const isCollapsed = header.classList.contains('collapsed') || content.classList.contains('collapsed') || content.style.display === 'none';
        if (isCollapsed) {
            header.classList.remove('collapsed');
            content.classList.remove('collapsed');
            if (window.jQuery) {
                $(content).stop(true, true).slideDown(220);
            } else {
                content.style.display = 'block';
            }
        } else {
            header.classList.add('collapsed');
            if (window.jQuery) {
                $(content).stop(true, true).slideUp(220, function () {
                    content.classList.add('collapsed');
                });
            } else {
                content.classList.add('collapsed');
                content.style.display = 'none';
            }
        }
    });
}

function initPriceSliderToggle() {
    const selectEl = document.getElementById('enable_price_slider');
    const rowEl = document.getElementById('priceSliderRangeRow');
    if (!selectEl || !rowEl) return;

    const syncVisibility = function () {
        if (String(selectEl.value) === '1') {
            rowEl.classList.remove('is-hidden');
        } else {
            rowEl.classList.add('is-hidden');
        }
    };

    selectEl.addEventListener('change', syncVisibility);
    syncVisibility();
}

/* ==========================================================================
   KEYWORD SEARCH FILTER (#irow_filter)
   ========================================================================== */
function initKeywordSearchFilter() {
    const filterInput = document.getElementById('irow_filter');
    if (!filterInput) return;

    filterInput.addEventListener('input', function () {
        filterFormFields(filterInput.value);
    });
}

function filterFormFields(keyword) {
    const kw = String(keyword || '').toLowerCase().trim();

    // General Settings, Profile Page Design, Search Results Design, Detail Page Design (.bd-field-group)
    const fieldGroups = document.querySelectorAll('#tab-general .bd-field-group, #tab-profile .bd-field-group, #tab-search .bd-field-group, #tab-detail .bd-field-group');
    let anyGenAdditionalMatch = false;
    let anySearchAdditionalMatch = false;
    fieldGroups.forEach(function (g) {
        if (g.id === 'priceSliderRangeRow') return;
        const text = (g.textContent || '').toLowerCase();
        const inputVals = Array.from(g.querySelectorAll('input, textarea, select')).map(function (el) {
            return String(el.value || '').toLowerCase();
        }).join(' ');
        const matched = !kw || text.indexOf(kw) !== -1 || inputVals.indexOf(kw) !== -1;
        g.style.opacity = matched ? '1' : '0.3';
        if (kw && matched) {
            if (g.closest('#accContentGeneral')) anyGenAdditionalMatch = true;
            if (g.closest('#accContentSearch')) anySearchAdditionalMatch = true;
        }
    });

    if (kw && anyGenAdditionalMatch) {
        const contentGen = document.getElementById('accContentGeneral');
        const sectionGen = contentGen ? contentGen.closest('.additional_section') : null;
        if (contentGen && !contentGen.classList.contains('show')) {
            contentGen.classList.add('show');
            if (sectionGen) sectionGen.classList.remove('is-collapsed');
        }
    }
    if (kw && anySearchAdditionalMatch) {
        const contentSearch = document.getElementById('accContentSearch');
        const sectionSearch = contentSearch ? contentSearch.closest('.additional_section') : null;
        if (contentSearch && !contentSearch.classList.contains('show')) {
            contentSearch.classList.add('show');
            if (sectionSearch) sectionSearch.classList.remove('is-collapsed');
        }
    }

    // Legacy fallback (.form-group)
    document.querySelectorAll('.form-group').forEach(function (g) {
        const text = (g.textContent || '').toLowerCase();
        g.style.opacity = (!kw || text.indexOf(kw) !== -1) ? '1' : '0.35';
    });
}

/* ==========================================================================
   SHELL SIDEBAR / MOBILE DRAWER / KEYBOARD SHORTCUT
   ========================================================================== */
function initShellControls() {
    const btnToggleSidebar = document.getElementById('btnToggleSidebar');
    const mainSidebar = document.getElementById('mainSidebar');
    const mainContent = document.querySelector('.main-content');
    const mobileNavToggleBtn = document.getElementById('mobileNavToggleBtn');
    const sidebarBackdrop = document.getElementById('sidebarBackdrop');

    if (btnToggleSidebar && mainSidebar) {
        btnToggleSidebar.addEventListener('click', function (e) {
            e.preventDefault();
            mainSidebar.classList.toggle('collapsed');
            if (mainContent) mainContent.classList.toggle('collapsed-sidebar');
        });
    }

    if (mobileNavToggleBtn && mainSidebar && sidebarBackdrop) {
        mobileNavToggleBtn.addEventListener('click', function () {
            mainSidebar.classList.toggle('mobile-open');
            sidebarBackdrop.classList.toggle('active');
        });
        sidebarBackdrop.addEventListener('click', function () {
            mainSidebar.classList.remove('mobile-open');
            sidebarBackdrop.classList.remove('active');
        });
    }

    document.querySelectorAll('.sidebar-menu a').forEach(function (link) {
        link.addEventListener('click', function () {
            if (window.innerWidth <= 991 && link.getAttribute('href') !== 'javascript:void(0)') {
                if (mainSidebar) mainSidebar.classList.remove('mobile-open');
                if (sidebarBackdrop) sidebarBackdrop.classList.remove('active');
            }
        });
    });

    if (window.jQuery) {
        $('.submenu').on('click', '.submenu-item a', function (e) {
            if ($(this).attr('href') === 'javascript:void(0)') {
                e.preventDefault();
                $('.submenu-item').removeClass('selected');
                $(this).closest('.submenu-item').addClass('selected');
            }
        });

        $('#myContentToggle').on('click', function (e) {
            e.preventDefault();
            const $parent = $(this).closest('.nav-item');
            const $icon = $(this).find('.bi-chevron-down, .bi-chevron-right');
            $('#myContentSubmenu').slideToggle(200, function () {
                if ($(this).is(':visible')) {
                    $parent.addClass('active');
                    $icon.removeClass('bi-chevron-right').addClass('bi-chevron-down');
                } else {
                    $parent.removeClass('active');
                    $icon.removeClass('bi-chevron-down').addClass('bi-chevron-right');
                }
            });
        });
    }
}

function initKeyboardShortcuts() {
    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
            e.preventDefault();
            saveAllChanges();
        }
    });

    window.addEventListener('click', function (e) {
        const modal = document.getElementById('successModalOverlay');
        if (modal && e.target === modal) {
            closeSuccessModal();
        }
    });
}

/* ==========================================================================
   TABS 2 & 3 HELPERS (Code Editors, Find/Undo/Redo/Dark/Fullscreen, Restore/Revision)
   ========================================================================== */
const cmHistoryStore = {};

function initTabs2And3Helpers() {
    [
        'profile_header_code', 'profile_loop_code', 'profile_footer_code',
        'search_header_code', 'search_loop_code', 'search_footer_code',
        'detail_single_page_code', 'detail_additional_code'
    ].forEach(function (id) {
        setupCodeLineCounter(id);
        initCmHistory(id);
    });

    document.querySelectorAll('.bd-cm-find-bar').forEach(function (bar) {
        const wrapper = bar.closest('.bd-cm-wrapper');
        const input = bar.querySelector('.bd-cm-find-input');
        const prevBtn = bar.querySelector('.bd-cm-find-nav[data-dir="prev"]');
        const nextBtn = bar.querySelector('.bd-cm-find-nav[data-dir="next"]');
        const closeBtn = bar.querySelector('.bd-cm-find-close');
        let findIndex = -1;

        const runFind = function (dir) {
            if (!wrapper || !input) return;
            const ta = wrapper.querySelector('.bd-cm-textarea');
            const countEl = bar.querySelector('.bd-cm-find-count');
            if (!ta) return;

            const q = input.value;
            if (!q) {
                if (countEl) countEl.textContent = '';
                findIndex = -1;
                return;
            }
            const haystack = ta.value.toLowerCase();
            const needle = q.toLowerCase();
            const matches = [];
            let pos = 0;
            while ((pos = haystack.indexOf(needle, pos)) !== -1) {
                matches.push(pos);
                pos += Math.max(needle.length, 1);
            }

            if (matches.length === 0) {
                if (countEl) countEl.textContent = '0/0';
                findIndex = -1;
                return;
            }
            if (dir === 'prev') {
                findIndex = (findIndex - 1 + matches.length) % matches.length;
            } else if (dir === 'next') {
                findIndex = (findIndex + 1) % matches.length;
            } else {
                findIndex = 0;
            }
            const start = matches[findIndex];
            if (dir === 'prev' || dir === 'next') {
                ta.focus();
            }
            ta.setSelectionRange(start, start + q.length);
            if (countEl) countEl.textContent = (findIndex + 1) + '/' + matches.length;
        };

        if (input) {
            input.addEventListener('input', function () { runFind('reset'); });
            input.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    runFind(e.shiftKey ? 'prev' : 'next');
                }
            });
        }
        if (prevBtn) prevBtn.addEventListener('click', function () { runFind('prev'); });
        if (nextBtn) nextBtn.addEventListener('click', function () { runFind('next'); });
        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                bar.style.display = 'none';
                const btn = wrapper ? wrapper.querySelector('.bd-cm-search-btn') : null;
                if (btn) btn.classList.remove('is-active');
            });
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.bd-cm-wrapper.is-fullscreen').forEach(function (w) {
                w.classList.remove('is-fullscreen');
                const btn = w.querySelector('[onclick*="toggleCmFullscreen"]');
                if (btn) btn.classList.remove('is-active');
            });
        }
    });
}

function initCmHistory(textareaId) {
    const ta = document.getElementById(textareaId);
    if (!ta) return;
    cmHistoryStore[textareaId] = {
        stack: [ta.value],
        idx: 0,
        suppress: false
    };
    ta.addEventListener('input', function () {
        const st = cmHistoryStore[textareaId];
        if (!st || st.suppress) return;
        if (st.stack[st.idx] === ta.value) return;
        st.stack = st.stack.slice(0, st.idx + 1);
        st.stack.push(ta.value);
        if (st.stack.length > 50) {
            st.stack.shift();
        }
        st.idx = st.stack.length - 1;
    });
}

function resetCmHistory(textareaId) {
    const ta = document.getElementById(textareaId);
    if (!ta) return;
    cmHistoryStore[textareaId] = {
        stack: [ta.value],
        idx: 0,
        suppress: false
    };
}

function openCodeEditorSection(holderId, editorsId, hiddenInputId, textareaIds) {
    const holder = document.getElementById(holderId);
    const panel = document.getElementById(editorsId);
    if (!panel) return;
    if (holder) {
        holder.style.display = 'none';
    }
    const hiddenEl = hiddenInputId ? document.getElementById(hiddenInputId) : null;
    if (hiddenEl) {
        hiddenEl.value = '0';
    }
    panel.style.display = 'block';
    textareaIds.forEach(function (id) {
        const ta = document.getElementById(id);
        if (ta) ta.dispatchEvent(new Event('input'));
    });
}

function toggleProfileCodeSection() {
    openCodeEditorSection(
        'button-profile-page-holder',
        'profileCodeEditors',
        'profile_restore_code',
        ['profile_header_code', 'profile_loop_code', 'profile_footer_code']
    );
}

function toggleSearchCodeSection() {
    openCodeEditorSection(
        'button-search-results-holder',
        'searchCodeEditors',
        'search_code_hidden',
        ['search_header_code', 'search_loop_code', 'search_footer_code']
    );
}

function toggleDetailCodeSection() {
    openCodeEditorSection(
        'button-detail-page-holder',
        'detailCodeEditors',
        'detail_page_code_hidden',
        ['detail_single_page_code']
    );
}

function toggleCodeSection(sectionId) {
    if (sectionId === 'profileCodeEditors') {
        toggleProfileCodeSection();
        return;
    }
    if (sectionId === 'searchCodeEditors') {
        toggleSearchCodeSection();
        return;
    }
    if (sectionId === 'detailCodeEditors') {
        toggleDetailCodeSection();
        return;
    }
    const el = document.getElementById(sectionId);
    if (!el) return;
    if (window.jQuery) {
        $(el).stop(true, true).slideToggle(220);
    } else {
        el.style.display = (el.style.display === 'none' || el.style.display === '') ? 'block' : 'none';
    }
}

function toggleCmFind(btn) {
    const wrapper = btn.closest('.bd-cm-wrapper');
    if (!wrapper) return;
    const bar = wrapper.querySelector('.bd-cm-find-bar');
    if (!bar) return;
    const isHidden = (bar.style.display === 'none' || bar.style.display === '');
    bar.style.display = isHidden ? 'flex' : 'none';
    btn.classList.toggle('is-active', isHidden);
    if (isHidden) {
        const inp = bar.querySelector('.bd-cm-find-input');
        if (inp) inp.focus();
    }
}

function cmUndo(btn) {
    const wrapper = btn.closest('.bd-cm-wrapper');
    if (!wrapper) return;
    const ta = wrapper.querySelector('.bd-cm-textarea');
    if (!ta) return;
    const st = cmHistoryStore[ta.id];
    if (st && st.idx > 0) {
        st.idx -= 1;
        st.suppress = true;
        ta.value = st.stack[st.idx];
        ta.dispatchEvent(new Event('input'));
        st.suppress = false;
    }
}

function cmRedo(btn) {
    const wrapper = btn.closest('.bd-cm-wrapper');
    if (!wrapper) return;
    const ta = wrapper.querySelector('.bd-cm-textarea');
    if (!ta) return;
    const st = cmHistoryStore[ta.id];
    if (st && st.idx < st.stack.length - 1) {
        st.idx += 1;
        st.suppress = true;
        ta.value = st.stack[st.idx];
        ta.dispatchEvent(new Event('input'));
        st.suppress = false;
    }
}

function toggleCmDark(btn) {
    const wrapper = btn.closest('.bd-cm-wrapper');
    if (!wrapper) return;
    const isDark = wrapper.classList.toggle('is-dark');
    btn.classList.toggle('is-active', isDark);
}

function toggleCmFullscreen(btn) {
    const wrapper = btn.closest('.bd-cm-wrapper');
    if (!wrapper) return;
    const isFs = wrapper.classList.toggle('is-fullscreen');
    btn.classList.toggle('is-active', isFs);
}

function toggleDarkMode(btn) {
    const bdWrapper = btn.closest('.bd-cm-wrapper');
    if (bdWrapper) {
        toggleCmDark(btn);
        return;
    }
    const card = btn.closest('.code-editor-card');
    if (!card) return;
    const container = card.querySelector('.code-area-container');
    const textarea = card.querySelector('.code-textarea');
    if (container && textarea) {
        container.classList.toggle('dark-theme');
        textarea.classList.toggle('dark-mode');
    }
}

function copyCode(textareaId) {
    const textarea = document.getElementById(textareaId);
    if (!textarea) return;
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(textarea.value).then(function () {
            showBdToast('Code copied to clipboard!');
        }).catch(function () {
            textarea.select();
            document.execCommand('copy');
            showBdToast('Code copied to clipboard!');
        });
    } else {
        textarea.select();
        document.execCommand('copy');
        showBdToast('Code copied to clipboard!');
    }
}

function setupCodeLineCounter(textareaId) {
    const textarea = document.getElementById(textareaId);
    if (!textarea) return;

    const container = textarea.closest('.bd-cm-body') || textarea.closest('.code-area-container');
    if (!container) return;
    const lineCounter = container.querySelector('.bd-cm-gutter, .code-line-numbers');
    if (!lineCounter) return;

    const updateLines = function () {
        const lines = textarea.value.split('\n').length;
        let numStr = '';
        for (let i = 1; i <= Math.max(lines, 1); i++) {
            numStr += i + '\n';
        }
        lineCounter.textContent = numStr.trim();
    };

    textarea.addEventListener('input', updateLines);
    textarea.addEventListener('scroll', function () {
        lineCounter.scrollTop = textarea.scrollTop;
    });
    updateLines();
}

function getCodeSectionMap(type) {
    if (type === 'search') {
        return {
            revSelectId: 'search_revision_select',
            tplSelectId: 'search_template_select',
            headerId: 'search_header_code',
            loopId: 'search_loop_code',
            footerId: 'search_footer_code',
            headerKey: 'category_header',
            loopKey: 'search_results_div',
            footerKey: 'category_footer',
            label: 'Search Results'
        };
    }
    if (type === 'detail') {
        return {
            revSelectId: 'detail_revision_select',
            tplSelectId: 'detail_template_select',
            singleId: 'detail_single_page_code',
            singleKey: 'search_results_layout',
            label: 'Detail Page'
        };
    }
    return {
        revSelectId: 'profile_revision_select',
        tplSelectId: 'profile_template_select',
        headerId: 'profile_header_code',
        loopId: 'profile_loop_code',
        footerId: 'profile_footer_code',
        headerKey: 'profile_header',
        loopKey: 'profile_results_layout',
        footerKey: 'profile_footer',
        label: 'Profile Page'
    };
}

function applyCodeFields(cfg, dataObj) {
    const mapping = cfg.singleId
        ? [[cfg.singleId, cfg.singleKey]]
        : [
            [cfg.headerId, cfg.headerKey],
            [cfg.loopId, cfg.loopKey],
            [cfg.footerId, cfg.footerKey]
        ];
    mapping.forEach(function (pair) {
        const el = document.getElementById(pair[0]);
        if (el) {
            el.value = (dataObj && dataObj[pair[1]] !== undefined) ? String(dataObj[pair[1]]) : '';
            el.dispatchEvent(new Event('input'));
        }
    });
}

async function loadRevision(type) {
    const cfg = getCodeSectionMap(type);
    const sel = document.getElementById(cfg.revSelectId);
    if (!sel || !sel.value) {
        showBdToast('Please select a saved revision first.');
        return;
    }

    const dataIdInput = document.querySelector('#postTypeForm input[name="data_id"]');
    const dataId = dataIdInput ? dataIdInput.value : '';
    try {
        const resp = await fetch('fetch-post-type.php?revision_data_id=' + encodeURIComponent(dataId) + '&revision_id=' + encodeURIComponent(sel.value), {
            headers: { 'Accept': 'application/json' }
        });
        const res = await resp.json();
        if (resp.ok && res.status === 'success' && res.revision) {
            applyCodeFields(cfg, res.revision);
            showBdToast('Loaded ' + cfg.label + ' revision: ' + (res.revision.label || sel.options[sel.selectedIndex].text));
        } else {
            alert(res.message || 'Could not load revision snapshot.');
        }
    } catch (err) {
        console.error('Revision load error:', err);
        alert('Communication error while loading revision.');
    }
}

async function restoreDefaultCode(type) {
    const cfg = getCodeSectionMap(type);
    const tplSelect = document.getElementById(cfg.tplSelectId);
    const tplId = tplSelect ? tplSelect.value : '';
    const tplLabel = tplSelect && tplSelect.selectedIndex >= 0 ? tplSelect.options[tplSelect.selectedIndex].text : 'selected post type';
    if (!tplId || tplId === '0') {
        showBdToast('Please choose a Post Type template first.');
        return;
    }

    if (!confirm('Load saved ' + cfg.label + ' code from "' + tplLabel + '" into the editors below? (Click Save Changes to persist)')) {
        return;
    }

    try {
        const resp = await fetch('fetch-post-type.php?template_data_id=' + encodeURIComponent(tplId), {
            headers: { 'Accept': 'application/json' }
        });
        const res = await resp.json();
        if (resp.ok && res.status === 'success' && res.template) {
            applyCodeFields(cfg, res.template);
            showBdToast('Loaded ' + cfg.label + ' code from "' + (res.template.data_name || tplLabel) + '".');
        } else {
            alert(res.message || 'Could not load post type code template.');
        }
    } catch (err) {
        console.error('Template restore error:', err);
        alert('Communication error while loading template code.');
    }
}

async function refreshRevisionDropdowns(dataId) {
    if (!dataId) return;
    const selects = [
        document.getElementById('profile_revision_select'),
        document.getElementById('search_revision_select'),
        document.getElementById('detail_revision_select')
    ].filter(Boolean);
    if (!selects.length) return;

    try {
        const resp = await fetch('fetch-post-type.php?revision_data_id=' + encodeURIComponent(dataId), {
            headers: { 'Accept': 'application/json' }
        });
        const res = await resp.json();
        if (resp.ok && res.status === 'success' && Array.isArray(res.revisions)) {
            selects.forEach(function (sel) {
                const prevVal = sel.value;
                sel.innerHTML = '<option value="">Select Revision</option>';
                res.revisions.forEach(function (rev) {
                    const opt = document.createElement('option');
                    opt.value = rev.revision_id || '';
                    opt.textContent = rev.label || rev.revision_id || '';
                    if (opt.value === prevVal) opt.selected = true;
                    sel.appendChild(opt);
                });
            });
        }
    } catch (e) {
        // Ignore non-critical revision dropdown refresh errors
    }
}

/* ==========================================================================
   SAVE CHANGES & LIVE BD SYNC (Local MySQL + Live BD API)
   ========================================================================== */
async function saveAllChanges() {
    const form = document.getElementById('postTypeForm');
    if (!form) return;

    const saveButtons = document.querySelectorAll('.header-save-btn, .bottom-save-btn, .bottom-save-btn-bd');
    saveButtons.forEach(function (btn) {
        btn.disabled = true;
        btn.dataset.origHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> <span>Saving...</span>';
    });

    // Ensure always_on hidden value matches current checkboxes before serializing
    updateAlwaysOnFromCheckboxes();

    const formData = new FormData(form);
    const csrfToken = (document.querySelector('meta[name="csrf-token"]') || {}).getAttribute
        ? document.querySelector('meta[name="csrf-token"]').getAttribute('content') || ''
        : '';
    formData.append('csrf_token', csrfToken);

    const hiddenAo = document.getElementById('always_on_val');
    if (hiddenAo) {
        formData.set('always_on', hiddenAo.value);
        formData.set('protect_search_results', ['0', '11', '12'].includes(String(hiddenAo.value)) ? '1' : '0');
        formData.set('protect_detail_pages', ['0', '11', '21', '2'].includes(String(hiddenAo.value)) ? '1' : '0');
    }

    const mapSelect = document.getElementById('display_map_location');
    if (mapSelect) {
        const isMapYes = (mapSelect.value === 'Yes' || mapSelect.value === '1');
        formData.set('display_map_location', isMapYes ? 'Yes' : 'No');
        formData.set('enable_map', isMapYes ? '1' : '0');
        formData.set('distance_search', isMapYes ? '1' : '0');
    }

    const searchMapSelect = document.getElementById('display_google_map_option');
    if (searchMapSelect) {
        const isSearchMapYes = (searchMapSelect.value === '1' || searchMapSelect.value === 'Yes');
        formData.set('enable_search_results_map', isSearchMapYes ? '1' : '0');
        formData.set('display_google_map_option', isSearchMapYes ? 'Yes' : 'No');
    }

    const profileTabTitleEl = document.getElementById('profile_tab_title');
    if (profileTabTitleEl) {
        formData.set('profile_tab', profileTabTitleEl.value);
    }

    const profileTabOrderEl = document.getElementById('profile_tab_order');
    if (profileTabOrderEl) {
        formData.set('profile_display_order', profileTabOrderEl.value);
    }

    const profilePerPageEl = document.getElementById('profile_per_page');
    if (profilePerPageEl) {
        formData.set('profile_per_page', profilePerPageEl.value);
    }

    const profileHeaderEl = document.getElementById('profile_header_code');
    if (profileHeaderEl) {
        formData.set('profile_header', profileHeaderEl.value);
        formData.set('profile_header_code', profileHeaderEl.value);
    }

    const profileLoopEl = document.getElementById('profile_loop_code');
    if (profileLoopEl) {
        formData.set('profile_results_layout', profileLoopEl.value);
        formData.set('profile_loop_code', profileLoopEl.value);
    }

    const profileFooterEl = document.getElementById('profile_footer_code');
    if (profileFooterEl) {
        formData.set('profile_footer', profileFooterEl.value);
        formData.set('profile_footer_code', profileFooterEl.value);
    }

    const allowPostLinksEl = document.getElementById('allow_post_links');
    if (allowPostLinksEl) {
        formData.set('allow_post_links', allowPostLinksEl.checked ? '1' : '0');
    }

    const paginationOptEl = document.getElementById('pagination_display_options');
    if (paginationOptEl) {
        formData.set('enableLazyLoad', paginationOptEl.value);
        formData.set('enable_lazy_load', paginationOptEl.value);
    }

    try {
        const response = await fetch('save-post-type.php', {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-Token': csrfToken,
                'Accept': 'application/json'
            }
        });

        const result = await response.json();

        if (response.ok && result.status === 'success') {
            captureInitialValues();
            refreshRevisionDropdowns(formData.get('data_id'));

            const syncContainer = document.getElementById('tableSyncContainer');
            if (syncContainer) {
                const bdSynced = Boolean(
                    result.databases_synced && (
                        (result.databases_synced.brilliant_directories_api && result.databases_synced.brilliant_directories_api.synced) ||
                        (result.databases_synced.brilliant_directories && result.databases_synced.brilliant_directories.synced)
                    )
                );
                syncContainer.innerHTML =
                    '<div class="table-sync-badge">' +
                        '<span class="table-name"><i class="fa-solid fa-database" style="color:#00796b;"></i> Local DB (launc58413_directory)</span>' +
                        '<span class="sync-status"><i class="fa-solid fa-circle-check"></i> Database Synced</span>' +
                    '</div>' +
                    '<div class="table-sync-badge" style="background: #eff6ff; border-color: #bfdbfe;">' +
                        '<span class="table-name" style="color: #1e40af;"><i class="fa-solid fa-cloud" style="color:#2563eb;"></i> Brilliant Directories (Live Cloud)</span>' +
                        '<span class="sync-status" style="color: ' + (bdSynced ? '#2563eb' : '#d97706') + ';"><i class="fa-solid ' + (bdSynced ? 'fa-circle-check' : 'fa-circle-exclamation') + '"></i> ' + (bdSynced ? 'BD API Synced' : 'Saved Locally') + '</span>' +
                    '</div>';
            }

            const dataList = document.getElementById('dataFieldsList');
            if (dataList) {
                dataList.innerHTML = '';
                const updated = result.updated_data || {};
                const displayKeys = [
                    'post_type_name',
                    'data_filename',
                    'form_fields_name',
                    'members_only_access',
                    'profile_tab',
                    'profile_display_order',
                    'profile_per_page',
                    'h1',
                    'per_page',
                    'category_order_by',
                    'search_priority_flag',
                    'search_results_start_view',
                    'show_expire_post',
                    'allow_post_links',
                    'profile_sidebar',
                    'post_approval',
                    'enable_recurring_events_addon',
                    'enable_price_slider',
                    'slider_min',
                    'slider_max',
                    'photo_gallery_videos',
                    'photo_form_name',
                    'display_map_location',
                    'enable_global_search',
                    'trigger_webhook_frequency',
                    'enableLazyLoad'
                ];
                const isSubAccount = String(formData.get('data_id')) === '72';
                displayKeys.forEach(function (key) {
                    if (key === 'enable_price_slider' && !document.getElementById('enable_price_slider')) {
                        return;
                    }
                    if (isSubAccount && !['post_type_name', 'form_fields_name', 'profile_tab', 'profile_display_order', 'profile_per_page', 'profile_sidebar'].includes(key)) {
                        return;
                    }
                    if (updated[key] !== undefined && updated[key] !== '') {
                        let valDisplay = escapeHtml(updated[key]);
                        if (key === 'enableLazyLoad') {
                            if (String(updated[key]) === '0') valDisplay = 'Standard Pagination';
                            else if (String(updated[key]) === '1') valDisplay = 'Insta-Load Search Results';
                            else if (String(updated[key]) === '2') valDisplay = 'Hide Pagination';
                        }
                        const item = document.createElement('div');
                        item.className = 'data-item';
                        item.innerHTML =
                            '<span class="data-key">' + formatFieldKey(key) + ':</span> ' +
                            '<span class="data-val" style="color: #059669; font-weight: 600;">' + valDisplay + '</span>';
                        dataList.appendChild(item);
                    }
                });
            }

            const modal = document.getElementById('successModalOverlay');
            if (modal) modal.classList.add('active');
        } else {
            alert('Error saving changes: ' + (result.message || 'Server error occurred.'));
        }
    } catch (err) {
        console.error('AJAX save error:', err);
        alert('Communication error while saving changes. Please check server connection.');
    } finally {
        saveButtons.forEach(function (btn) {
            btn.disabled = false;
            btn.innerHTML = btn.dataset.origHtml || 'Save Changes';
        });
    }
}

async function syncFromBdApi(dataId) {
    const btns = document.querySelectorAll('#btnSyncBdSubheader, #btnSyncBdHeader, #btnSyncThisPostType, .btn-sync-bd-pt');
    const origHtmlList = [];
    btns.forEach(function (btn) {
        origHtmlList.push(btn.innerHTML);
        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> <span>Syncing BD...</span>';
    });

    try {
        const response = await fetch('fetch-post-type.php?data_id=' + encodeURIComponent(dataId) + '&action=sync_single&_nocache=' + Date.now(), {
            headers: { 'Accept': 'application/json' }
        });
        const result = await response.json();

        if (response.ok && result.status === 'success' && result.settings) {
            const s = result.settings;

            const nameEl = document.getElementById('post_type_name');
            if (nameEl && s.data_name !== undefined) nameEl.value = s.data_name;

            const aoHidden = document.getElementById('always_on_val');
            if (aoHidden && s.always_on !== undefined) {
                aoHidden.value = String(s.always_on);
                syncCheckboxesFromAlwaysOn(String(s.always_on));
            }

            const slugEl = document.getElementById('data_filename');
            if (slugEl && s.data_filename !== undefined) {
                slugEl.value = s.data_filename;
                slugEl.dispatchEvent(new Event('input'));
            }

            const iconActual = document.getElementById('iconActualInput');
            const iconPickerText = document.getElementById('iconPickerText');
            const iconPreview = document.getElementById('iconPreviewGlyph');
            if (iconActual && s.icon !== undefined) {
                iconActual.value = s.icon;
                const faCls = extractFaClassFromIconHtml(s.icon);
                if (faCls && iconPickerText) {
                    iconPickerText.value = faCls;
                    if (iconPreview) iconPreview.className = 'fa ' + faCls;
                }
            }

            const formSel = document.getElementById('formFieldsSelect');
            if (formSel && (s.form_fields_name || s.form_name)) {
                formSel.value = s.form_fields_name || s.form_name;
                formSel.dispatchEvent(new Event('change'));
            }

            const photoFormSel = document.getElementById('photoFormSelect');
            if (photoFormSel && s.photo_form_name !== undefined) {
                photoFormSel.value = s.photo_form_name;
                photoFormSel.dispatchEvent(new Event('change'));
            }

            const catEl = document.getElementById('feature_categories');
            if (catEl && s.feature_categories !== undefined) {
                catEl.value = s.feature_categories;
            }

            const postAppEl = document.getElementById('post_approval');
            if (postAppEl && s.post_approval !== undefined) {
                postAppEl.value = s.post_approval;
            }

            if (s.enable_recurring_events_addon !== undefined) {
                const radVal = String(s.enable_recurring_events_addon) === '0' ? '0' : '1';
                const radEl = document.querySelector('input[name="enable_recurring_events_addon"][value="' + radVal + '"]');
                if (radEl) radEl.checked = true;
            }

            const psEl = document.getElementById('enable_price_slider');
            if (psEl && s.enable_price_slider !== undefined) {
                psEl.value = String(s.enable_price_slider) === '1' ? '1' : '0';
                psEl.dispatchEvent(new Event('change'));
            }
            const sMin = document.getElementById('slider_min');
            if (sMin && s.slider_min !== undefined) sMin.value = s.slider_min;
            const sMax = document.getElementById('slider_max');
            if (sMax && s.slider_max !== undefined) sMax.value = s.slider_max;
            const pgvEl = document.getElementById('myform-element-9') || document.querySelector('select[name="photo_gallery_videos"]');
            if (pgvEl && s.photo_gallery_videos !== undefined) {
                pgvEl.value = String(s.photo_gallery_videos) === '1' ? '1' : '0';
            }

            const mapEl = document.getElementById('display_map_location');
            if (mapEl) {
                mapEl.value = (String(s.enable_map) === '1' || String(s.display_map_location).toLowerCase() === 'yes') ? '1' : '0';
            }

            const gSearchEl = document.getElementById('enable_global_search');
            if (gSearchEl) {
                gSearchEl.value = (String(s.enable_global_search_results_post_setting) === '1' || String(s.enable_global_search).toLowerCase() === 'yes') ? '1' : '0';
            }

            const wbEl = document.getElementById('trigger_webhook_frequency');
            if (wbEl) {
                wbEl.value = (String(s.webhook_run_status) === '1' || String(s.trigger_webhook_frequency).toLowerCase() === 'every save (default)') ? '1' : '0';
            }

            // Tab 2 & 3 fields sync
            const tabTitleEl = document.getElementById('profile_tab_title');
            if (tabTitleEl && s.profile_tab !== undefined) tabTitleEl.value = s.profile_tab;
            const tabOrderEl = document.getElementById('profile_tab_order');
            if (tabOrderEl && s.profile_display_order !== undefined) {
                const ordMatch = String(s.profile_display_order).match(/-?\d+/);
                if (ordMatch) tabOrderEl.value = ordMatch[0];
            }
            const profPerPageEl = document.getElementById('profile_per_page');
            if (profPerPageEl && s.profile_per_page !== undefined) profPerPageEl.value = s.profile_per_page;
            const profRestoreEl = document.getElementById('profile_restore_code');
            if (profRestoreEl && s.profile_restore_code !== undefined) profRestoreEl.value = s.profile_restore_code;
            const pHeaderEl = document.getElementById('profile_header_code');
            if (pHeaderEl && s.profile_header !== undefined) {
                pHeaderEl.value = s.profile_header;
                resetCmHistory('profile_header_code');
            }
            const pLoopEl = document.getElementById('profile_loop_code');
            if (pLoopEl && (s.profile_results_layout !== undefined || s.profile_loop_code !== undefined)) {
                pLoopEl.value = s.profile_results_layout || s.profile_loop_code || '';
                resetCmHistory('profile_loop_code');
            }
            const pFooterEl = document.getElementById('profile_footer_code');
            if (pFooterEl && s.profile_footer !== undefined) {
                pFooterEl.value = s.profile_footer;
                resetCmHistory('profile_footer_code');
            }

            const h1El = document.getElementById('h1');
            if (h1El && s.h1 !== undefined) h1El.value = s.h1;
            const h2El = document.getElementById('h2');
            if (h2El && s.h2 !== undefined) h2El.value = s.h2;
            const perPageEl = document.getElementById('search_results_per_page');
            if (perPageEl && s.per_page !== undefined) perPageEl.value = s.per_page;
            const catTabEl = document.getElementById('category_tab');
            if (catTabEl && s.category_tab !== undefined) catTabEl.value = s.category_tab;
            const dispOrdEl = document.getElementById('display_order');
            if (dispOrdEl && s.display_order !== undefined) dispOrdEl.value = s.display_order;
            const srHiddenEl = document.getElementById('search_code_hidden');
            if (srHiddenEl && s.search_code_hidden !== undefined) srHiddenEl.value = s.search_code_hidden;

            const kwSel = document.getElementById('post_keyword_search_options');
            if (kwSel && s.keyword_search_filter !== undefined) kwSel.value = s.keyword_search_filter;
            const lazySel = document.getElementById('pagination_display_options');
            const lazyVal = s.enableLazyLoad !== undefined ? s.enableLazyLoad : s.enable_lazy_load;
            if (lazySel && lazyVal !== undefined) lazySel.value = String(lazyVal);
            const ordSel = document.getElementById('order_results_by');
            if (ordSel && s.category_order_by !== undefined) ordSel.value = s.category_order_by;
            const cacheSel = document.getElementById('enable_search_cache');
            if (cacheSel && s.post_type_cache_system !== undefined) cacheSel.value = String(s.post_type_cache_system);
            const prioSel = document.getElementById('respect_membership_priority');
            if (prioSel) {
                if (s.search_priority_flag !== undefined) prioSel.value = String(s.search_priority_flag);
                else if (s.category_ignore_search_priority !== undefined) prioSel.value = String(s.category_ignore_search_priority);
            }
            const sbSel = document.getElementById('sidebar_to_use');
            if (sbSel && s.category_sidebar !== undefined) sbSel.value = s.category_sidebar;
            const modSel = document.getElementById('sidebar_search_module');
            if (modSel && s.sidebar_search_module !== undefined) modSel.value = s.sidebar_search_module;
            const sbPosSel = document.getElementById('sidebar_mobile_position');
            if (sbPosSel && s.sidebar_position_mobile !== undefined) sbPosSel.value = String(s.sidebar_position_mobile).toLowerCase();
            const photoSliderSel = document.getElementById('search_results_photo_slider');
            if (photoSliderSel && s.search_results_photo_slider !== undefined) {
                photoSliderSel.value = (String(s.search_results_photo_slider) === '1' || String(s.search_results_photo_slider).toLowerCase() === 'yes') ? '1' : '0';
            }
            const srMapSel = document.getElementById('display_google_map_option');
            if (srMapSel && s.enable_search_results_map !== undefined) {
                srMapSel.value = (String(s.enable_search_results_map) === '1' || String(s.enable_search_results_map).toLowerCase() === 'yes') ? '1' : '0';
            }
            const startViewSel = document.getElementById('search_results_start_view');
            if (startViewSel && s.search_results_start_view !== undefined) startViewSel.value = String(s.search_results_start_view);
            const expireSel = document.getElementById('show_expire_post');
            if (expireSel && s.show_expire_post !== undefined) expireSel.value = String(s.show_expire_post);

            const sHeaderEl = document.getElementById('search_header_code');
            if (sHeaderEl && s.category_header !== undefined) {
                sHeaderEl.value = s.category_header;
                resetCmHistory('search_header_code');
            }
            const sLoopEl = document.getElementById('search_loop_code');
            if (sLoopEl && (s.search_results_div !== undefined || s.search_results !== undefined)) {
                sLoopEl.value = s.search_results_div || s.search_results || '';
                resetCmHistory('search_loop_code');
            }
            const sFooterEl = document.getElementById('search_footer_code');
            if (sFooterEl && s.category_footer !== undefined) {
                sFooterEl.value = s.category_footer;
                resetCmHistory('search_footer_code');
            }

            // Tab 4 Detail Page Design sync
            const dHiddenEl = document.getElementById('detail_page_code_hidden');
            if (dHiddenEl && s.detail_page_code_hidden !== undefined) dHiddenEl.value = s.detail_page_code_hidden;
            const dTplCodeEl = document.getElementById('detail_single_page_code');
            if (dTplCodeEl && s.search_results_layout !== undefined) {
                dTplCodeEl.value = s.search_results_layout;
                resetCmHistory('detail_single_page_code');
            }
            const dLinksEl = document.getElementById('allow_post_links');
            if (dLinksEl && s.allow_post_links !== undefined) {
                dLinksEl.checked = (String(s.allow_post_links) === '1');
            }
            const dSidebarEl = document.getElementById('detail_sidebar_to_use');
            if (dSidebarEl && s.profile_sidebar !== undefined) {
                dSidebarEl.value = s.profile_sidebar;
            }
            const dAddCodeEl = document.getElementById('detail_additional_code');
            if (dAddCodeEl && s.comments_code !== undefined) {
                dAddCodeEl.value = s.comments_code;
                resetCmHistory('detail_additional_code');
            }

            ['profile_header_code', 'profile_loop_code', 'profile_footer_code', 'search_header_code', 'search_loop_code', 'search_footer_code', 'detail_single_page_code', 'detail_additional_code'].forEach(function (id) {
                const el = document.getElementById(id);
                if (el) el.dispatchEvent(new Event('input'));
            });

            captureInitialValues();
            showBdToast('Latest settings for "' + (result.data_name || ('Post Type #' + dataId)) + '" successfully fetched from Brilliant Directories API & synced to local database!');
            setTimeout(function () {
                window.location.reload();
            }, 1200);
        } else {
            alert('Error: ' + (result.message || 'Could not fetch settings from Brilliant Directories API.'));
        }
    } catch (err) {
        console.error('Sync error:', err);
        alert('Communication error while fetching from Brilliant Directories API.');
    } finally {
        btns.forEach(function (btn, idx) {
            btn.disabled = false;
            btn.innerHTML = origHtmlList[idx];
        });
    }
}

function formatFieldKey(key) {
    if (key === 'enableLazyLoad' || key === 'enable_lazy_load') return 'Pagination Display Options';
    if (key === 'photo_gallery_videos') return 'Enable Photo Gallery Videos';
    if (key === 'photo_form_name') return 'Per-Photo Custom Fields Form';
    if (key === 'slider_min') return 'Price Slider Minimum Value';
    if (key === 'slider_max') return 'Price Slider Maximum Value';
    return String(key).replace(/_/g, ' ').replace(/\b\w/g, function (l) { return l.toUpperCase(); });
}

function escapeHtml(text) {
    if (text === null || text === undefined) return '';
    return String(text)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function closeSuccessModal() {
    const modal = document.getElementById('successModalOverlay');
    if (modal) modal.classList.remove('active');
}

function showBdToast(msg) {
    let toast = document.getElementById('bdSyncToast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'bdSyncToast';
        toast.style.cssText = 'position:fixed; top:54px; right:24px; z-index:999999; background:#047857; color:#fff; padding:12px 20px; border-radius:6px; box-shadow:0 6px 20px rgba(0,0,0,0.25); font-weight:600; font-size:13px; display:flex; align-items:center; gap:10px; transition:opacity 0.3s;';
        document.body.appendChild(toast);
    }
    toast.innerHTML = '<i class="fa-solid fa-circle-check" style="font-size:16px; color:#6ee7b7;"></i> <span>' + escapeHtml(msg) + '</span>';
    toast.style.opacity = '1';
    toast.style.display = 'flex';
    setTimeout(function () {
        toast.style.opacity = '0';
        setTimeout(function () { toast.style.display = 'none'; }, 300);
    }, 4000);
}

