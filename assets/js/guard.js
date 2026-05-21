/**
 * guard.js — Data-Hub
 * Include as FIRST <script> in every protected page:
 *   catalog.html, profile.html, cart.html, tickets.html, admin/dashboard.html
 */

// Determine path prefix (pages inside /admin/ need ../api/)
const _isSubDir = window.location.pathname.includes('/admin/');
const _apiBase = _isSubDir ? '../api/' : 'api/';
const _loginPage = _isSubDir ? '../login.html' : 'login.html';

async function _checkSession() {
    try {
        const fd = new FormData();
        fd.append('action', 'check_session');
        const res = await fetch(_apiBase + 'auth.php', {
            method: 'POST',
            body: fd,
            cache: 'no-store'
        });
        const data = await res.json();
        if (!data.success) {
            window.location.replace(_loginPage);
        }
    } catch (e) {
        window.location.replace(_loginPage);
    }
}

// 1. Runs on normal page load
_checkSession();

// 2. Runs when browser restores page from back/forward cache
window.addEventListener('pageshow', function (event) {
    if (event.persisted) {
        _checkSession();
    }
});