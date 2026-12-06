(function () {
    'use strict';

    function openPluginLinksInNewTabs() {
        var row = document.querySelector('tr[data-plugin=\"nibwoz-admin-control/nibwoz-admin-control.php\"]');
        if (!row) return;
        row.querySelectorAll('a[href]').forEach(function (link) {
            try {
                var url = new URL(link.href, window.location.href);
                if ((url.protocol !== 'https:' && url.protocol !== 'http:') || url.origin === window.location.origin) return;
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
            } catch (error) {
                // Ignore malformed or relative non-URL links in the plugin row.
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', openPluginLinksInNewTabs);
    } else {
        openPluginLinksInNewTabs();
    }
}());
