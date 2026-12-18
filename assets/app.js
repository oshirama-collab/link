(function () {
    'use strict';

    document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.getElementById(button.getAttribute('data-toggle-password'));
            if (!input) {
                return;
            }

            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.textContent = show ? 'Sembunyikan' : 'Lihat';
        });
    });

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });

    // Bulk selection functionality
    var bulkForm = document.getElementById('bulk-form');
    if (bulkForm) {
        var selectAll = document.getElementById('select-all');
        var rowCheckboxes = bulkForm.querySelectorAll('.row-checkbox');
        var bulkToolbar = document.getElementById('bulk-toolbar');
        var selectedCount = document.getElementById('selected-count');
        var bulkClear = document.getElementById('bulk-clear');

        function updateToolbar() {
            var checked = bulkForm.querySelectorAll('.row-checkbox:checked');
            var count = checked.length;
            selectedCount.textContent = count;
            if (count > 0) {
                bulkToolbar.hidden = false;
                selectAll.checked = count === rowCheckboxes.length;
                selectAll.indeterminate = count > 0 && count < rowCheckboxes.length;
            } else {
                bulkToolbar.hidden = true;
                selectAll.checked = false;
                selectAll.indeterminate = false;
            }
        }

        if (selectAll) {
            selectAll.addEventListener('change', function () {
                rowCheckboxes.forEach(function (cb) {
                    cb.checked = selectAll.checked;
                });
                updateToolbar();
            });
        }

        rowCheckboxes.forEach(function (cb) {
            cb.addEventListener('change', updateToolbar);
        });

        if (bulkClear) {
            bulkClear.addEventListener('click', function () {
                rowCheckboxes.forEach(function (cb) {
                    cb.checked = false;
                });
                selectAll.checked = false;
                selectAll.indeterminate = false;
                updateToolbar();
            });
        }
    }

    function normalizeText(value) {
        return (value || '').toString().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/\s+/g, ' ').trim();
    }

    var searchBar = document.querySelector('[data-search]');
    if (searchBar) {
        var searchInput = searchBar.querySelector('[data-search-input]');
        var searchClear = searchBar.querySelector('[data-search-clear]');
        var searchCount = searchBar.querySelector('[data-search-count]');
        var searchEmpty = document.querySelector('[data-search-empty]');
        var searchEntries = Array.prototype.map.call(document.querySelectorAll('[data-search-item]'), function (item) {
            return {
                el: item,
                text: normalizeText(item.getAttribute('data-search') || item.textContent)
            };
        });
        var searchTotal = searchEntries.length;

        function applySearch() {
            var query = normalizeText(searchInput.value);
            var tokens = query ? query.split(' ') : [];
            var shown = 0;

            searchEntries.forEach(function (entry) {
                var matches = tokens.every(function (token) {
                    return entry.text.indexOf(token) !== -1;
                });

                entry.el.hidden = !matches;
                if (matches) {
                    shown++;
                }
            });

            if (tokens.length) {
                searchClear.hidden = false;
                searchCount.hidden = false;
                searchCount.textContent = shown + ' dari ' + searchTotal + ' hasil';
                searchEmpty.hidden = shown !== 0;
            } else {
                searchClear.hidden = true;
                searchCount.hidden = true;
                searchCount.textContent = '';
                searchEmpty.hidden = true;
            }
        }

        searchInput.addEventListener('input', applySearch);
        searchInput.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && searchInput.value) {
                searchInput.value = '';
                applySearch();
            }
        });
        searchClear.addEventListener('click', function () {
            searchInput.value = '';
            applySearch();
            searchInput.focus();
        });
        applySearch();
    }
})();
