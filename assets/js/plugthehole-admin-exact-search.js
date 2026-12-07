(function () {
    'use strict';

    var data = window.PlugTheHoleAdminExactSearchData || {};

    function getDeactivationLink() {
        if (!data.pluginBasename) {
            return null;
        }

        return document.querySelector('tr[data-plugin="' + data.pluginBasename.replace(/"/g, '\\"') + '"] .deactivate a');
    }

    function bindDeactivationPrompt() {
        var link = getDeactivationLink();
        if (!link || !data.cleanupNonce || !data.cleanupMessage) {
            return;
        }

        link.addEventListener('click', function (event) {
            var url = new URL(link.href, window.location.origin);
            var cleanup = window.confirm(data.cleanupMessage) ? '1' : '0';

            url.searchParams.set('plugthehole_admin_exact_search_cleanup', cleanup);
            url.searchParams.set('plugthehole_admin_exact_search_cleanup_nonce', data.cleanupNonce);

            event.preventDefault();
            window.location.href = url.toString();
        });
    }

    function highlightExactRows() {
        var term = (data.searchTerm || '').trim();
        if (!data.highlightExact || !term) {
            return;
        }

        document.querySelectorAll('#the-list tr').forEach(function (row) {
            var titleLink = row.querySelector('.row-title');
            if (!titleLink) {
                return;
            }

            if (titleLink.textContent.trim().toLocaleLowerCase() === term.toLocaleLowerCase()) {
                row.classList.add('plugthehole-admin-exact-search-exact-match');
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        bindDeactivationPrompt();
        highlightExactRows();
    });
}());
