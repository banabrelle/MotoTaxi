/* Espace client : carte, recherche Q1, réservation, suivi de la demande / course */
(function () {
    const cfg = window.MOTOTAXI;
    const map = createMap('map', cfg.center, cfg.zoom);

    let pickup = null;          // {lat, lng}
    let destination = null;
    let mode = 'pickup';        // ce que le prochain clic sur la carte définit
    let busy = false;           // une demande/course est en cours -> on bloque la réservation
    let idemKey = null;
    let lastNoticeId = null;

    const pickupMarker = L.circleMarker([0, 0], { radius: 9, color: '#15803d', fillColor: '#22c55e', fillOpacity: .9 });
    const destMarker = L.circleMarker([0, 0], { radius: 9, color: '#b91c1c', fillColor: '#ef4444', fillOpacity: .9 });
    const driversLayer = L.layerGroup().addTo(map);

    const $ = (id) => document.getElementById(id);

    function setMode(m) {
        mode = m;
        $('mode-pickup').classList.toggle('active', m === 'pickup');
        $('mode-destination').classList.toggle('active', m === 'destination');
    }

    function setPickup(lat, lng) {
        pickup = { lat, lng };
        pickupMarker.setLatLng([lat, lng]).addTo(map);
        updatePrice();
        searchDrivers();
    }

    function setDestination(lat, lng) {
        destination = { lat, lng };
        destMarker.setLatLng([lat, lng]).addTo(map);
        updatePrice();
    }

    function updatePrice() {
        const el = $('price');
        if (pickup && destination) {
            el.textContent = money(estimatePrice(cfg.pricing, pickup, destination), cfg.currency) + ' (estimation)';
        } else {
            el.textContent = 'Choisissez le départ et la destination sur la carte.';
        }
    }

    map.on('click', (e) => {
        if (busy) { return; }
        if (mode === 'pickup') { setPickup(e.latlng.lat, e.latlng.lng); setMode('destination'); }
        else { setDestination(e.latlng.lat, e.latlng.lng); }
    });

    $('mode-pickup').addEventListener('click', () => setMode('pickup'));
    $('mode-destination').addEventListener('click', () => setMode('destination'));

    $('btn-locate').addEventListener('click', () => {
        if (!navigator.geolocation) { toast('La géolocalisation n\'est pas disponible sur cet appareil.', 'warning'); return; }
        navigator.geolocation.getCurrentPosition(
            (p) => { setPickup(p.coords.latitude, p.coords.longitude); map.setView([p.coords.latitude, p.coords.longitude], 15); setMode('destination'); },
            () => toast('Position impossible à obtenir. Cliquez sur la carte pour choisir votre départ.', 'warning'),
            { enableHighAccuracy: true, timeout: 10000 }
        );
    });

    // ---------------------------------------------------------------- Recherche (Q1)
    async function searchDrivers() {
        if (!pickup || busy) { return; }
        const radius = $('radius').value;
        try {
            const data = await api('GET', `${cfg.urls.nearby}?lat=${pickup.lat}&lng=${pickup.lng}&radius=${radius}`);
            renderDrivers(data.drivers);
        } catch (e) {
            $('drivers').innerHTML = '<div class="alert alert-warning mb-0">' + esc(e.message) + '</div>';
        }
    }

    function renderDrivers(drivers) {
        driversLayer.clearLayers();
        const box = $('drivers');
        if (!drivers.length) {
            box.innerHTML = '<p class="text-muted mb-0">Aucun conducteur disponible dans ce rayon pour le moment.</p>';
            return;
        }
        box.innerHTML = '';
        drivers.forEach((d) => {
            L.circleMarker([d.lat, d.lng], { radius: 8, color: '#1d4ed8', fillColor: '#3b82f6', fillOpacity: .9 })
                .bindTooltip(d.name + ' · ' + d.distance_km + ' km').addTo(driversLayer);

            const stars = d.ratings_count ? '<i class="bi bi-star-fill star"></i> ' + d.rating_average + ' (' + d.ratings_count + ')' : '<span class="text-muted">Pas encore noté</span>';
            const item = document.createElement('div');
            item.className = 'card driver-item mb-2';
            item.innerHTML =
                '<div class="card-body py-2 d-flex justify-content-between align-items-center gap-2">' +
                '<div><div class="fw-semibold">' + esc(d.name) + '</div>' +
                '<div class="small text-muted">' + esc(d.motorcycle) + (d.registration ? ' · ' + esc(d.registration) : '') + '</div>' +
                '<div class="small">' + stars + ' · ' + d.distance_km + ' km</div></div>' +
                '<button class="btn btn-warning btn-sm" data-driver="' + esc(d.driver_id) + '">Réserver</button></div>';
            item.querySelector('button').addEventListener('click', () => reserve(d.driver_id));
            box.appendChild(item);
        });
    }

    $('btn-search').addEventListener('click', searchDrivers);
    $('radius').addEventListener('change', searchDrivers);

    // ------------------------------------------------------------------ Réservation
    async function reserve(driverId) {
        if (!pickup || !destination) { toast('Choisissez d\'abord le départ et la destination sur la carte.', 'warning'); return; }

        const pickupLabel = $('pickup-label').value.trim() || 'Point de départ (carte)';
        const destLabel = $('destination-label').value.trim() || 'Destination (carte)';
        idemKey = idemKey || uuid();

        try {
            await api('POST', cfg.urls.reserve, {
                driver_id: driverId,
                idempotency_key: idemKey,
                payment_method: $('payment').value,
                pickup: { label: pickupLabel, lat: pickup.lat, lng: pickup.lng },
                destination: { label: destLabel, lat: destination.lat, lng: destination.lng },
            });
            idemKey = null;
            toast('Demande envoyée au conducteur.', 'success');
            poll();
        } catch (e) {
            if (e.status && e.status < 500) { idemKey = null; }   // erreur définitive : nouvelle clé au prochain essai
            toast(e.message, 'danger');
            searchDrivers();
        }
    }

    // ----------------------------------------------------- Suivi (interrogation toutes les 4 s)
    async function poll() {
        try {
            const data = await api('GET', cfg.urls.active);
            render(data);
        } catch (e) { /* on réessaiera au prochain tour */ }
    }

    function setBusy(value) {
        busy = value;
        $('search-card').classList.toggle('d-none', value);
    }

    function panel(html, cls = 'info') {
        const el = $('active-panel');
        el.className = 'alert alert-' + cls + ' mb-3';
        el.innerHTML = html;
        return el;
    }

    function render(data) {
        const el = $('active-panel');
        const s = data.state;

        if (s === 'none') { el.className = 'd-none'; el.innerHTML = ''; setBusy(false); return; }

        if (s === 'rejected' || s === 'expired') {
            setBusy(false);
            if (lastNoticeId !== data.reservation_id) {
                lastNoticeId = data.reservation_id;
                toast(s === 'rejected' ? 'Le conducteur a refusé votre demande. Choisissez-en un autre.' : 'Votre demande a expiré sans réponse. Essayez un autre conducteur.', 'warning');
            }
            el.className = 'd-none';
            searchDrivers();
            return;
        }

        setBusy(true);

        if (s === 'pending') {
            const r = data.reservation;
            const e = panel(
                '<div class="fw-semibold"><span class="spinner-border spinner-border-sm me-2"></span>En attente de la réponse de ' + esc(r.driver.name) + '</div>' +
                '<div class="small mb-2">Prix estimé : ' + money(r.estimated_price, cfg.currency) + ' · expire dans <span id="countdown">' + Math.ceil(r.seconds_left) + '</span> s</div>' +
                '<button class="btn btn-outline-danger btn-sm" id="btn-cancel">Annuler la demande</button>', 'warning');
            e.querySelector('#btn-cancel').addEventListener('click', () => cancel('reservations', r.id));
            return;
        }

        const t = data.trip;
        if (s === 'accepted') {
            const e = panel(
                '<div class="fw-semibold"><i class="bi bi-check-circle me-1"></i>Course acceptée : ' + esc(t.driver.name) + ' arrive</div>' +
                '<div class="small">' + esc(t.driver.motorcycle) + ' · ' + esc(t.driver.registration || '') + '</div>' +
                '<div class="small mb-2">Téléphone : <a href="tel:' + esc(t.driver.phone) + '">' + esc(t.driver.phone) + '</a> · Prix estimé : ' + money(t.estimated_price, cfg.currency) + '</div>' +
                '<button class="btn btn-outline-danger btn-sm" id="btn-cancel">Annuler la course</button>', 'success');
            e.querySelector('#btn-cancel').addEventListener('click', () => cancel('trips', t.id));
            return;
        }

        if (s === 'in_progress') {
            panel('<div class="fw-semibold"><i class="bi bi-bicycle me-1"></i>Course en cours avec ' + esc(t.driver.name) + '</div>' +
                '<div class="small">Départ : ' + esc(t.pickup.label) + ' → ' + esc(t.destination.label) + '</div>' +
                '<div class="small">Une course démarrée ne peut plus être annulée.</div>', 'primary');
            return;
        }

        if (s === 'completed') {
            panel('<div class="fw-semibold"><i class="bi bi-flag me-1"></i>Course terminée : ' + money(t.final_price, cfg.currency) + '</div>' +
                '<a class="btn btn-warning btn-sm mt-2" href="' + cfg.urls.trips + '/' + esc(t.id) + '">Noter la course</a>', 'success');
        }
    }

    async function cancel(kind, id) {
        if (!confirm('Confirmer l\'annulation ?')) { return; }
        try {
            const data = await api('PATCH', `${cfg.urls.trips.replace('/trips', '')}/${kind}/${id}/cancel`);
            toast(data.message, 'success');
            poll();
        } catch (e) { toast(e.message, 'danger'); poll(); }
    }

    // Compte à rebours local entre deux interrogations
    setInterval(() => {
        const c = document.getElementById('countdown');
        if (c) { c.textContent = Math.max(0, parseInt(c.textContent, 10) - 1); }
    }, 1000);

    setInterval(poll, 4000);
    setInterval(() => { if (!busy) { searchDrivers(); } }, 10000);
    poll();
    updatePrice();
})();
