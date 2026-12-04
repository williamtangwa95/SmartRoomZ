(function () {
    function buildSearchableSelect(select) {
        if (!select || select.dataset.searchableInit === '1') {
            return;
        }
        select.dataset.searchableInit = '1';

        var wrapper = document.createElement('div');
        wrapper.className = 'shl-select-wrap';
        select.parentNode.insertBefore(wrapper, select);
        wrapper.appendChild(select);
        select.classList.add('shl-select-native');
        select.tabIndex = -1;

        var trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'shl-select-trigger form-control';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');

        var labelSpan = document.createElement('span');
        labelSpan.className = 'shl-select-label';
        var caretSpan = document.createElement('span');
        caretSpan.className = 'shl-select-caret la la-angle-down';
        trigger.appendChild(labelSpan);
        trigger.appendChild(caretSpan);

        var dropdown = document.createElement('div');
        dropdown.className = 'shl-select-dropdown';

        var searchWrap = document.createElement('div');
        searchWrap.className = 'shl-select-search-wrap';
        var searchInput = document.createElement('input');
        searchInput.type = 'text';
        searchInput.className = 'form-control form-control-sm shl-select-search';
        searchInput.placeholder = select.dataset.searchPlaceholder || 'Type to search...';
        searchInput.autocomplete = 'off';
        searchWrap.appendChild(searchInput);

        var list = document.createElement('ul');
        list.className = 'shl-select-list';
        list.setAttribute('role', 'listbox');

        dropdown.appendChild(searchWrap);
        dropdown.appendChild(list);

        wrapper.appendChild(trigger);
        wrapper.appendChild(dropdown);

        var activeIndex = -1;

        function getVisibleItems() {
            return Array.prototype.slice.call(list.querySelectorAll('li.shl-select-option:not(.d-none)'));
        }

        function syncLabel() {
            var opt = select.options[select.selectedIndex];
            if (opt && opt.value !== '') {
                labelSpan.textContent = opt.textContent.trim();
                labelSpan.classList.remove('is-placeholder');
            } else if (opt) {
                labelSpan.textContent = opt.textContent.trim();
                labelSpan.classList.add('is-placeholder');
            } else {
                labelSpan.textContent = 'Select...';
                labelSpan.classList.add('is-placeholder');
            }
        }

        function rebuildOptions() {
            list.innerHTML = '';
            activeIndex = -1;
            var currentVal = select.value;
            var count = 0;

            Array.prototype.forEach.call(select.options, function (opt) {
                if (opt.value === '') return;
                count++;
                var li = document.createElement('li');
                li.className = 'shl-select-option';
                li.setAttribute('role', 'option');
                li.dataset.value = opt.value;
                li.textContent = opt.textContent.trim();
                if (opt.value === currentVal) {
                    li.classList.add('is-selected');
                }
                li.addEventListener('mousedown', function (e) {
                    e.preventDefault();
                    chooseValue(opt.value);
                });
                list.appendChild(li);
            });

            var emptyLi = document.createElement('li');
            emptyLi.className = 'shl-select-empty' + (count > 0 ? ' d-none' : '');
            emptyLi.textContent = count > 0 ? 'No matching options' : 'No options available';
            list.appendChild(emptyLi);

            syncLabel();
        }

        function chooseValue(val) {
            select.value = val;
            syncLabel();
            Array.prototype.forEach.call(list.querySelectorAll('li.shl-select-option'), function (item) {
                item.classList.toggle('is-selected', item.dataset.value === val);
            });
            closeDropdown();
            select.dispatchEvent(new Event('change', { bubbles: true }));
            if (window.jQuery) {
                window.jQuery(select).trigger('change');
            }
            trigger.focus();
        }

        function filterList() {
            var term = searchInput.value.toLowerCase().trim();
            var visible = 0;
            activeIndex = -1;
            Array.prototype.forEach.call(list.querySelectorAll('li.shl-select-option'), function (item) {
                var match = item.textContent.toLowerCase().indexOf(term) !== -1;
                item.classList.toggle('d-none', !match);
                item.classList.remove('is-highlighted');
                if (match) visible++;
            });
            var emptyEl = list.querySelector('.shl-select-empty');
            if (emptyEl) {
                emptyEl.classList.toggle('d-none', visible > 0);
            }
        }

        function openDropdown() {
            // Close other open dropdowns first
            document.querySelectorAll('.shl-select-wrap.is-open').forEach(function (other) {
                if (other !== wrapper) {
                    other.classList.remove('is-open');
                    var otherBtn = other.querySelector('.shl-select-trigger');
                    if (otherBtn) otherBtn.setAttribute('aria-expanded', 'false');
                }
            });
            wrapper.classList.add('is-open');
            trigger.setAttribute('aria-expanded', 'true');
            searchInput.value = '';
            filterList();
            setTimeout(function () {
                searchInput.focus();
            }, 10);
        }

        function closeDropdown() {
            wrapper.classList.remove('is-open');
            trigger.setAttribute('aria-expanded', 'false');
            activeIndex = -1;
        }

        function highlightIndex(idx) {
            var items = getVisibleItems();
            if (!items.length) return;
            if (idx < 0) idx = items.length - 1;
            if (idx >= items.length) idx = 0;
            activeIndex = idx;
            items.forEach(function (it, i) {
                it.classList.toggle('is-highlighted', i === activeIndex);
            });
            items[activeIndex].scrollIntoView({ block: 'nearest' });
        }

        trigger.addEventListener('click', function () {
            if (wrapper.classList.contains('is-open')) {
                closeDropdown();
            } else {
                openDropdown();
            }
        });

        trigger.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                openDropdown();
            }
        });

        searchInput.addEventListener('input', filterList);
        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                highlightIndex(activeIndex + 1);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                highlightIndex(activeIndex - 1);
            } else if (e.key === 'Enter') {
                e.preventDefault();
                var items = getVisibleItems();
                if (activeIndex >= 0 && items[activeIndex]) {
                    chooseValue(items[activeIndex].dataset.value);
                } else if (items.length === 1) {
                    chooseValue(items[0].dataset.value);
                }
            } else if (e.key === 'Escape') {
                e.preventDefault();
                closeDropdown();
                trigger.focus();
            }
        });

        document.addEventListener('click', function (e) {
            if (!wrapper.contains(e.target)) {
                closeDropdown();
            }
        });

        select._refreshSearchable = rebuildOptions;
        rebuildOptions();
    }

    function initAllSearchableSelects(root) {
        (root || document).querySelectorAll('select[data-searchable="true"]').forEach(buildSearchableSelect);
    }

    window.refreshSearchableSelect = function (selectEl) {
        if (!selectEl) return;
        if (typeof selectEl._refreshSearchable === 'function') {
            selectEl._refreshSearchable();
        } else {
            buildSearchableSelect(selectEl);
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initAllSearchableSelects(document);
        });
    } else {
        initAllSearchableSelects(document);
    }
})();
