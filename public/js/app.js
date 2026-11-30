/* MotoTaxi : outils JavaScript communs à toutes les pages */

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

/**
 * Appel JSON vers le serveur Laravel (fetch + jeton CSRF).
 * Exemple : const data = await api('PATCH', '/driver/availability', {status: 'available'});
 * En cas d'erreur (409, 422, 503...), lève une Error dont le message vient du serveur.
 */
async function api(method, url, body) {
    const options = {
        method,
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
        },
    };
    if (body !== undefined) {
        options.headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(body);
    }

    const response = await fetch(url, options);
    let data = null;
    try { data = await response.json(); } catch (e) { /* réponse vide */ }

    if (response.status === 401) { window.location.href = '/login'; throw new Error('Session expirée'); }
    if (response.status === 419) { window.location.reload(); throw new Error('Page expirée'); }

    if (!response.ok) {
        let message = data?.message || ('Erreur ' + response.status);
        if (data?.errors) { message = Object.values(data.errors).flat()[0] || message; }
        const error = new Error(message);
        error.status = response.status;
        throw error;
    }
    return data;
}

/** Notification temporaire (type : success | danger | warning | info). */
function toast(message, type = 'info') {
    const container = document.getElementById('toasts');
    if (!container || !window.bootstrap) { return; }
    const el = document.createElement('div');
    el.className = 'toast align-items-center text-bg-' + type + ' border-0';
    el.setAttribute('role', 'alert');
    el.innerHTML = '<div class="d-flex"><div class="toast-body"></div>' +
        '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Fermer"></button></div>';
    el.querySelector('.toast-body').textContent = message;   // textContent : pas d'injection HTML
    container.appendChild(el);
    const t = new bootstrap.Toast(el, { delay: 4500 });
    t.show();
    el.addEventListener('hidden.bs.toast', () => el.remove());
}

/** Échappe le texte avant de l'insérer dans du HTML (protection XSS). */
function esc(value) {
    const div = document.createElement('div');
    div.textContent = value ?? '';
    return div.innerHTML;
}

function money(amount, currency = 'FCFA') {
    if (amount === null || amount === undefined) { return '—'; }
    return new Intl.NumberFormat('fr-FR').format(amount) + ' ' + currency;
}

function distanceKm(lat1, lng1, lat2, lng2) {
    const rad = Math.PI / 180;
    const a = Math.sin((lat2 - lat1) * rad / 2) ** 2 +
        Math.cos(lat1 * rad) * Math.cos(lat2 * rad) * Math.sin((lng2 - lng1) * rad / 2) ** 2;
    return 2 * 6371.0088 * Math.asin(Math.min(1, Math.sqrt(a)));
}

/** Même formule que PriceCalculator.php (affichage seulement : le serveur recalcule le prix). */
function estimatePrice(pricing, from, to) {
    const km = distanceKm(from.lat, from.lng, to.lat, to.lng) * pricing.road_factor;
    const raw = Math.max(pricing.min_fare, km * pricing.per_km);
    return Math.ceil(raw / pricing.round_to) * pricing.round_to;
}

function uuid() {
    return (window.crypto && crypto.randomUUID) ? crypto.randomUUID()
        : 'k' + Date.now().toString(36) + Math.random().toString(36).slice(2, 10);
}

function formatDateTime(iso) {
    if (!iso) { return '—'; }
    return new Date(iso).toLocaleString('fr-FR', { timeZone: 'Africa/Douala', dateStyle: 'short', timeStyle: 'short' });
}

/** Ajoute la carte OpenStreetMap (Leaflet) dans l'élément d'id donné. */
function createMap(elementId, center, zoom) {
    const map = L.map(elementId).setView(center, zoom);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; contributeurs OpenStreetMap',
    }).addTo(map);
    return map;
}
