(function () {
    'use strict';

    // Configuration: Infer tracker URL relative to this script
    // Assuming structure: /analytics/analytics.js -> /analytics/tracker.php
    var scriptName = 'analytics.js';
    var scriptEl = document.querySelector('script[src*="' + scriptName + '"]');
    var trackerUrl = 'tracker.php'; // Default relative path

    if (scriptEl) {
        var src = scriptEl.src;
        trackerUrl = src.replace(scriptName, 'tracker.php');
    }

    function trackPageView() {
        var data = {
            url: window.location.href,
            ref: document.referrer,
            title: document.title,
            w: window.screen.width,
            type: 'pageview'
        };

        // Add custom meta tags if present (e.g. <meta name="analytics-category" content="...">)
        var metas = document.querySelectorAll('meta[name^="analytics-"]');
        metas.forEach(function (meta) {
            var key = meta.getAttribute('name').replace('analytics-', 'meta_');
            data[key] = meta.getAttribute('content');
        });

        if (navigator.sendBeacon) {
            var blob = new Blob([JSON.stringify(data)], { type: 'application/json' });
            navigator.sendBeacon(trackerUrl, blob);
        } else {
            // Fallback
            var params = [];
            for (var key in data) {
                if (data.hasOwnProperty(key)) {
                    params.push(key + '=' + encodeURIComponent(data[key]));
                }
            }
            new Image().src = trackerUrl + '?' + params.join('&');
        }
    }

    // Track on load
    if (document.readyState === 'complete') {
        trackPageView();
    } else {
        window.addEventListener('load', trackPageView);
    }

    // Optional: Expose global function for custom events
    window.trackEvent = function (eventName, metaData) {
        var data = metaData || {};
        data.type = eventName;
        data.url = window.location.href; // Context

        if (navigator.sendBeacon) {
            var blob = new Blob([JSON.stringify(data)], { type: 'application/json' });
            navigator.sendBeacon(trackerUrl, blob);
        } else {
            var params = [];
            for (var key in data) params.push(key + '=' + encodeURIComponent(data[key]));
            new Image().src = trackerUrl + '?' + params.join('&');
        }
    };
})();
