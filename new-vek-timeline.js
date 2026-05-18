(function () {
    var DAY = 86400;

    function clamp(value, min, max) {
        return Math.min(Math.max(value, min), max);
    }

    function formatDate(timestamp) {
        var date = new Date(timestamp * 1000);
        var months = [
            'января',
            'февраля',
            'марта',
            'апреля',
            'мая',
            'июня',
            'июля',
            'августа',
            'сентября',
            'октября',
            'ноября',
            'декабря'
        ];

        return date.getDate() + ' ' + months[date.getMonth()] + ' ' + date.getFullYear();
    }

    function initTimeline(root) {
        var min = Number(root.getAttribute('data-min')) || 0;
        var max = Number(root.getAttribute('data-max')) || min;
        var fromInput = root.querySelector('[data-nvt-from]');
        var toInput = root.querySelector('[data-nvt-to]');
        var fromLabel = root.querySelector('[data-nvt-from-label]');
        var toLabel = root.querySelector('[data-nvt-to-label]');
        var progress = root.querySelector('[data-nvt-progress]');
        var countNode = root.querySelector('[data-nvt-count]');
        var emptyNode = root.querySelector('[data-nvt-empty]');
        var resetButton = root.querySelector('[data-nvt-reset]');
        var items = Array.prototype.slice.call(root.querySelectorAll('[data-nvt-item]'));

        function getValues(changedInput) {
            var from = Number(fromInput.value);
            var to = Number(toInput.value);

            if (from > to) {
                if (changedInput === fromInput) {
                    to = from;
                    toInput.value = String(to);
                } else {
                    from = to;
                    fromInput.value = String(from);
                }
            }

            from = clamp(from, min, max);
            to = clamp(to, min, max);

            return { from: from, to: to };
        }

        function updateProgress(from, to) {
            var total = Math.max(max - min, DAY);
            var left = ((from - min) / total) * 100;
            var right = 100 - ((to - min) / total) * 100;

            progress.style.left = left + '%';
            progress.style.right = right + '%';
        }

        function apply(changedInput) {
            var values = getValues(changedInput);
            var visibleCount = 0;

            if (fromLabel) {
                fromLabel.textContent = formatDate(values.from);
            }

            if (toLabel) {
                toLabel.textContent = formatDate(values.to);
            }

            updateProgress(values.from, values.to);

            items.forEach(function (item) {
                var timestamp = Number(item.getAttribute('data-date')) || 0;
                var isVisible = timestamp >= values.from && timestamp <= values.to;

                item.hidden = !isVisible;
                item.style.display = isVisible ? '' : 'none';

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

        if (!fromInput || !toInput || !progress) {
            return;
        }

        fromInput.addEventListener('input', function () {
            apply(fromInput);
        });

        toInput.addEventListener('input', function () {
            apply(toInput);
        });

        if (resetButton) {
            resetButton.addEventListener('click', function () {
                fromInput.value = String(min);
                toInput.value = String(max);
                apply();
            });
        }

        apply();
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-nvt-timeline]').forEach(initTimeline);
    });
})();
