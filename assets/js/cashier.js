(function () {
    var search = document.getElementById('order-search');
    var cards = document.querySelectorAll('.order-card[data-order]');
    var emptyMessage = document.getElementById('search-empty');

    if (search) {
        search.addEventListener('input', function () {
            var term = search.value.trim().toLowerCase();
            var shown = 0;

            cards.forEach(function (card) {
                var match = card.getAttribute('data-order').toLowerCase().indexOf(term) !== -1;
                card.style.display = match ? '' : 'none';
                if (match) {
                    shown++;
                }
            });

            if (emptyMessage) {
                emptyMessage.hidden = !(cards.length > 0 && shown === 0);
            }
        });
    }

    var input = document.querySelector('input[name="cash"]');
    if (!input) {
        return;
    }

    var form = input.form;
    var total = parseFloat(form.getAttribute('data-total') || '0');
    var box = document.getElementById('change-box');
    var label = document.getElementById('change-label');
    var value = document.getElementById('change-value');
    var confirmButton = form.querySelector('button[value="pay"]');

    var money = function (amount) {
        return '₱' + Math.abs(amount).toLocaleString('en-PH', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    };

    var update = function () {
        var cash = parseFloat(input.value);

        if (input.value === '' || isNaN(cash)) {
            box.className = 'change-box idle';
            label.textContent = 'Change';
            value.textContent = money(0);
            confirmButton.disabled = false;
            return;
        }

        var difference = Math.round((cash - total) * 100) / 100;

        if (difference >= 0) {
            box.className = 'change-box ok';
            label.textContent = 'Change';
            value.textContent = money(difference);
            confirmButton.disabled = false;
        } else {
            box.className = 'change-box short';
            label.textContent = 'Short by';
            value.textContent = money(difference);
            confirmButton.disabled = true;
        }
    };

    input.addEventListener('input', update);
    update();
})();