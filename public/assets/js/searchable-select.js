(function () {
    'use strict';

    if (window.__shlSearchableSelectLoaded) {
        return;
    }
    window.__shlSearchableSelectLoaded = true;

    var instances = new WeakMap();
    var activeWrap = null;

    function isEligibleSelect(el) {
        if (!el || el.tagName !== 'SELECT') return false;
        if (el.multiple) return false;
        if (el.dataset.noSearch === 'true' || el.classList.contains('no-search-select')) return false;
        if (el.classList.contains('swal2-select') || el.closest('.swal2-container, .swal2-popup')) return false;
        if (el.style && el.style.display === 'none') return false;
        if (el.closest('.dataTables_length') || /_length$/.test(el.name || '')) return false;
        return true;
    }

    function positionMenu(wrap, trigger, menu) {
        var rect = trigger.getBoundingClientRect();
        var viewportH = window.innerHeight || document.documentElement.clientHeight;
        var viewportW = window.innerWidth || document.documentElement.clientWidth;

        // Reset to (0,0) first so we measure the actual fixed containing block
        // (Bootstrap modals use CSS transform, which shifts the fixed origin).
        menu.style.width = Math.max(rect.width, 180) + 'px';
        menu.style.bottom = 'auto';
        menu.style.left = '0px';
        menu.style.top = '0px';
        var zeroRect = menu.getBoundingClientRect();

        var menuW = Math.max(rect.width, 180);
        var desiredLeft = Math.max(8, Math.min(rect.left, viewportW - menuW - 8));

        var menuH = menu.offsetHeight || 260;
        var spaceBelow = viewportH - rect.bottom;
        var spaceAbove = rect.top;

        var desiredTop;
        if (spaceBelow < Math.min(menuH + 12, 220) && spaceAbove > spaceBelow) {
            desiredTop = Math.max(8, rect.top - menuH - 4);
        } else {
            desiredTop = rect.bottom + 4;
        }

        menu.style.left = (desiredLeft - zeroRect.left) + 'px';
        menu.style.top = (desiredTop - zeroRect.top) + 'px';
    }

    function closeAll(exceptWrap) {
        if (activeWrap && activeWrap !== exceptWrap) {
            activeWrap.classList.remove('is-open');
            activeWrap = null;
        }
    }

    function enhanceSelect(selectEl) {
        if (!isEligibleSelect(selectEl)) return;
        if (instances.has(selectEl)) {
            instances.get(selectEl).syncOptions();
            return;
        }

        // Preserve any inline width or form classes on wrapper if needed
        var wrap = document.createElement('div');
        wrap.className = 'shl-select-wrap';
        if (selectEl.style.width) {
            wrap.style.width = selectEl.style.width;
        }

        selectEl.parentNode.insertBefore(wrap, selectEl);
        wrap.appendChild(selectEl);
        selectEl.classList.add('shl-select-native');
        selectEl.tabIndex = -1;

        var trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'shl-select-trigger';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');

        var labelSpan = document.createElement('span');
        labelSpan.className = 'shl-select-label';
        trigger.appendChild(labelSpan);

        var caret = document.createElement('i');
        caret.className = 'la la-angle-down shl-select-caret';
        trigger.appendChild(caret);

        var menu = document.createElement('div');
        menu.className = 'shl-select-menu';

        var searchBox = document.createElement('div');
        searchBox.className = 'shl-select-search-box';

        var searchInput = document.createElement('input');
        searchInput.type = 'text';
        searchInput.className = 'shl-select-search-input';
        searchInput.placeholder = selectEl.dataset.searchPlaceholder || 'Search...';
        searchInput.autocomplete = 'off';

        var clearBtn = document.createElement('button');
        clearBtn.type = 'button';
        clearBtn.className = 'shl-select-search-clear';
        clearBtn.innerHTML = '&times;';
        clearBtn.title = 'Clear search';

        searchBox.appendChild(searchInput);
        searchBox.appendChild(clearBtn);

        var optionsList = document.createElement('ul');
        optionsList.className = 'shl-select-options';
        optionsList.setAttribute('role', 'listbox');

        menu.appendChild(searchBox);
        menu.appendChild(optionsList);

        wrap.appendChild(trigger);
        wrap.appendChild(menu);

        var highlightedIndex = -1;

        function updateTriggerLabel() {
            var selectedOption = selectEl.options[selectEl.selectedIndex];
            labelSpan.textContent = selectedOption ? selectedOption.text : 'Select...';
            trigger.disabled = !!selectEl.disabled;
        }

        function renderOptions(filterText) {
            var q = (filterText || '').trim().toLowerCase();
            optionsList.innerHTML = '';
            highlightedIndex = -1;

            var matched = 0;
            var opts = selectEl.options;
            for (var i = 0; i < opts.length; i++) {
                var opt = opts[i];
                var text = opt.text || '';
                if (q && text.toLowerCase().indexOf(q) === -1) {
                    continue;
                }
                matched++;

                var li = document.createElement('li');
                li.className = 'shl-select-option';
                if (opt.value === selectEl.value && opt.selected) {
                    li.classList.add('is-selected');
                }
                if (opt.disabled) {
                    li.classList.add('is-disabled');
                }
                li.dataset.value = opt.value;
                li.dataset.index = String(i);

                var span = document.createElement('span');
                span.textContent = text;
                li.appendChild(span);

                if (opt.value === selectEl.value && opt.selected) {
                    var check = document.createElement('i');
                    check.className = 'la la-check';
                    li.appendChild(check);
                }

                (function (optionIndex, isDisabled) {
                    li.addEventListener('mousedown', function (e) {
                        e.preventDefault();
                        if (isDisabled) return;
                        selectOptionByIndex(optionIndex);
                    });
                })(i, opt.disabled);

                optionsList.appendChild(li);
            }

            if (matched === 0) {
                var empty = document.createElement('li');
                empty.className = 'shl-select-empty';
                empty.textContent = 'No matching item found';
                optionsList.appendChild(empty);
            }
        }

        function selectOptionByIndex(idx) {
            if (idx < 0 || idx >= selectEl.options.length) return;
            var opt = selectEl.options[idx];
            if (opt.disabled) return;

            var changed = selectEl.selectedIndex !== idx;
            selectEl.selectedIndex = idx;
            updateTriggerLabel();
            closeMenu();

            if (changed) {
                selectEl.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        function openMenu() {
            if (selectEl.disabled) return;
            closeAll(wrap);
            searchInput.value = '';
            clearBtn.classList.remove('is-visible');
            renderOptions('');
            wrap.classList.add('is-open');
            trigger.setAttribute('aria-expanded', 'true');
            activeWrap = wrap;
            positionMenu(wrap, trigger, menu);
            setTimeout(function () {
                searchInput.focus();
            }, 10);
        }

        function closeMenu() {
            wrap.classList.remove('is-open');
            trigger.setAttribute('aria-expanded', 'false');
            if (activeWrap === wrap) {
                activeWrap = null;
            }
        }

        trigger.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (wrap.classList.contains('is-open')) {
                closeMenu();
            } else {
                openMenu();
            }
        });

        searchInput.addEventListener('input', function () {
            var val = searchInput.value;
            clearBtn.classList.toggle('is-visible', val.length > 0);
            renderOptions(val);
        });

        clearBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            searchInput.value = '';
            clearBtn.classList.remove('is-visible');
            renderOptions('');
            searchInput.focus();
        });

        searchInput.addEventListener('keydown', function (e) {
            var items = optionsList.querySelectorAll('.shl-select-option:not(.is-disabled)');
            if (e.key === 'Escape') {
                closeMenu();
                trigger.focus();
                return;
            }
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (!items.length) return;
                highlightedIndex = (highlightedIndex + 1) % items.length;
                updateHighlight(items);
                return;
            }
            if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (!items.length) return;
                highlightedIndex = highlightedIndex <= 0 ? items.length - 1 : highlightedIndex - 1;
                updateHighlight(items);
                return;
            }
            if (e.key === 'Enter') {
                e.preventDefault();
                var target = highlightedIndex >= 0 && items[highlightedIndex] ? items[highlightedIndex] : items[0];
                if (target) {
                    selectOptionByIndex(parseInt(target.dataset.index, 10));
                    trigger.focus();
                }
            }
        });

        function updateHighlight(items) {
            for (var i = 0; i < items.length; i++) {
                items[i].classList.toggle('is-highlighted', i === highlightedIndex);
            }
            if (items[highlightedIndex]) {
                items[highlightedIndex].scrollIntoView({ block: 'nearest' });
            }
        }

        // Keep UI in sync when native select value or disabled changes programmatically
        selectEl.addEventListener('change', function () {
            updateTriggerLabel();
        });

        var api = {
            syncOptions: function () {
                updateTriggerLabel();
                if (wrap.classList.contains('is-open')) {
                    renderOptions(searchInput.value);
                    positionMenu(wrap, trigger, menu);
                }
            }
        };

        instances.set(selectEl, api);
        updateTriggerLabel();
    }

    function scanAll(root) {
        var scope = root && root.querySelectorAll ? root : document;
        var selects = scope.querySelectorAll('select');
        for (var i = 0; i < selects.length; i++) {
            enhanceSelect(selects[i]);
        }
    }

    document.addEventListener('click', function (e) {
        if (activeWrap && !activeWrap.contains(e.target)) {
            closeAll(null);
        }
    });

    window.addEventListener('scroll', function () {
        if (activeWrap) {
            var trigger = activeWrap.querySelector('.shl-select-trigger');
            var menu = activeWrap.querySelector('.shl-select-menu');
            if (trigger && menu) positionMenu(activeWrap, trigger, menu);
        }
    }, true);

    window.addEventListener('resize', function () {
        if (activeWrap) {
            var trigger = activeWrap.querySelector('.shl-select-trigger');
            var menu = activeWrap.querySelector('.shl-select-menu');
            if (trigger && menu) positionMenu(activeWrap, trigger, menu);
        }
    });

    window.refreshSearchableSelect = function (el) {
        if (!el) return;
        if (instances.has(el)) {
            instances.get(el).syncOptions();
        } else {
            enhanceSelect(el);
        }
    };

    function init() {
        scanAll(document);

        var observer = new MutationObserver(function (mutations) {
            for (var i = 0; i < mutations.length; i++) {
                var m = mutations[i];
                if (m.target && m.target.tagName === 'SELECT') {
                    enhanceSelect(m.target);
                }
                if (m.type === 'attributes' && m.target && m.target.tagName === 'SELECT') {
                    if (instances.has(m.target)) {
                        instances.get(m.target).syncOptions();
                    }
                }
                if (m.addedNodes && m.addedNodes.length) {
                    for (var j = 0; j < m.addedNodes.length; j++) {
                        var node = m.addedNodes[j];
                        if (node.nodeType !== 1) continue;
                        if (node.tagName === 'SELECT') {
                            enhanceSelect(node);
                        } else if (node.querySelectorAll) {
                            scanAll(node);
                        }
                    }
                }
            }
        });

        observer.observe(document.body, {
            childList: true,
            subtree: true,
            attributes: true,
            attributeFilter: ['disabled']
        });

        // Also hook jQuery .val() change sync when DataTables or scripts initialize later
        if (window.jQuery) {
            window.jQuery(document).on('shown.bs.modal', function (e) {
                scanAll(e.target);
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
