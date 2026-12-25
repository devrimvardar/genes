(function () {
    var id = document.currentScript.getAttribute('data-ga4');
    // Optional: data-ga4-hosts="example.com,www.example.com" limits measurement to those hosts.
    // Without it, local and private addresses (localhost, 127.0.0.1, 192.168.x.x, *.local, *.test) are never measured.
    var hosts = (document.currentScript.getAttribute('data-ga4-hosts') || '').split(',')
        .map(function (h) { return h.trim().toLowerCase(); }).filter(Boolean);
    var key = 'genes-consent';

    function hostAllowed() {
        var host = location.hostname.toLowerCase();
        if (hosts.length) return hosts.indexOf(host) !== -1;
        return !(host === 'localhost' || /\.(localhost|local|test)$/.test(host) ||
            /^(127\.|10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.)/.test(host) || host === '[::1]');
    }

    // Time zones where analytics needs consent first: EU/EEA, UK, and Switzerland.
    // Every Europe/* zone counts except Europe/Istanbul (Türkiye shows no banner);
    // these are the others.
    var consentZones = [
        'Asia/Nicosia', 'Asia/Famagusta', 'Atlantic/Reykjavik', 'Atlantic/Canary',
        'Atlantic/Madeira', 'Atlantic/Azores', 'Atlantic/Faroe', 'Arctic/Longyearbyen'
    ];

    function read() {
        try { return localStorage.getItem(key); } catch (error) { return null; }
    }

    function save(value) {
        try { localStorage.setItem(key, value); } catch (error) {}
    }

    function timeZone() {
        try { return Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (error) { return ''; }
    }

    // Unknown time zones ask for consent, so the safe answer is the default.
    function needsConsent(zone) {
        if (zone === 'Europe/Istanbul') return false;
        return zone === '' || zone.indexOf('Europe/') === 0 || consentZones.indexOf(zone) !== -1;
    }

    function loadAnalytics() {
        if (!hostAllowed()) return;
        window.dataLayer = window.dataLayer || [];
        window.gtag = function () { window.dataLayer.push(arguments); };
        window.gtag('js', new Date());
        window.gtag('config', id);
        var script = document.createElement('script');
        script.async = true;
        script.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);
        document.head.appendChild(script);
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (navigator.globalPrivacyControl === true) return;
        var choice = read();
        if (choice === 'yes') return loadAnalytics();
        if (choice === 'no') return;
        if (!needsConsent(timeZone())) return loadAnalytics();

        var banner = document.getElementById('consent');
        if (!banner) return;
        banner.hidden = false;
        banner.addEventListener('click', function (event) {
            var value = event.target.getAttribute('data-consent');
            if (!value) return;
            save(value);
            banner.hidden = true;
            if (value === 'yes') loadAnalytics();
        });
    });
})();
