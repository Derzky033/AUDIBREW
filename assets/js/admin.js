(function () {
    document.querySelectorAll('input[data-search-table]').forEach(function (input) {
        var table = document.getElementById(input.getAttribute('data-search-table'));
        if (!table) {
            return;
        }

        input.addEventListener('input', function () {
            var term = input.value.trim().toLowerCase();

            table.querySelectorAll('tr').forEach(function (row, index) {
                if (index === 0) {
                    return;
                }
                row.style.display = !term || row.textContent.toLowerCase().indexOf(term) !== -1 ? '' : 'none';
            });
        });
    });
})();