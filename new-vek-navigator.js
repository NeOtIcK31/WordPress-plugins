(function () {
    function normalize(value) {
        return String(value || '').toLowerCase().trim();
    }

    function initArchive(root) {
        var selectedMonth = 'all';
        var monthButtons = Array.prototype.slice.call(root.querySelectorAll('[data-nvn-month-button]'));
        var searchInput = root.querySelector('[data-nvn-search]');
        var sortSelect = root.querySelector('[data-nvn-sort]');
        var resetButton = root.querySelector('[data-nvn-reset]');
        var grid = root.querySelector('[data-nvn-grid]');
        var countNode = root.querySelector('[data-nvn-count]');
        var emptyNode = root.querySelector('[data-nvn-empty]');
        var cards = Array.prototype.slice.call(root.querySelectorAll('[data-nvn-card]'));

        function setActiveMonth(value) {
            selectedMonth = value || 'all';
            monthButtons.forEach(function (button) {
                button.classList.toggle('is-active', button.value === selectedMonth);
                button.setAttribute('aria-pressed', button.value === selectedMonth ? 'true' : 'false');
            });
        }

        function applyFilters() {
            var search = normalize(searchInput ? searchInput.value : '');
            var visibleCount = 0;

            cards.forEach(function (card) {
                var cardMonth = card.getAttribute('data-month');
                var searchText = normalize(card.getAttribute('data-search'));
                var monthMatches = selectedMonth === 'all' || selectedMonth === cardMonth;
                var searchMatches = search === '' || searchText.indexOf(search) !== -1;
                var isVisible = monthMatches && searchMatches;

                card.hidden = !isVisible;
                card.style.display = isVisible ? '' : 'none';
                if (isVisible) {
                    visibleCount += 1;
                }
            });

            if (countNode) {
                countNode.textContent = String(visibleCount);
            }

            if (emptyNode) {
                emptyNode.hidden = visibleCount !== 0;
                emptyNode.style.display = visibleCount === 0 ? '' : 'none';
            }
        }

        function applySort() {
            var direction = sortSelect ? sortSelect.value : 'asc';
            var sortedCards = cards.slice().sort(function (a, b) {
                var dateA = a.getAttribute('data-date') || '';
                var dateB = b.getAttribute('data-date') || '';
                return direction === 'desc' ? dateB.localeCompare(dateA) : dateA.localeCompare(dateB);
            });

            sortedCards.forEach(function (card) {
                grid.appendChild(card);
            });

            cards = sortedCards;
            applyFilters();
        }

        monthButtons.forEach(function (button) {
            button.setAttribute('aria-pressed', button.classList.contains('is-active') ? 'true' : 'false');
            button.addEventListener('click', function () {
                if (button.disabled) {
                    return;
                }

                setActiveMonth(button.value);
                applyFilters();
            });
        });

        if (searchInput) {
            searchInput.addEventListener('input', applyFilters);
        }

        if (sortSelect) {
            sortSelect.addEventListener('change', applySort);
        }

        if (resetButton) {
            resetButton.addEventListener('click', function () {
                setActiveMonth('all');
                if (searchInput) {
                    searchInput.value = '';
                }
                if (sortSelect) {
                    sortSelect.value = 'asc';
                }
                applySort();
            });
        }

        setActiveMonth('all');
        applySort();
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-nvn-archive]').forEach(initArchive);
    });
})();
