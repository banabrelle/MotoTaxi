/* Espace conducteur : disponibilité, envoi de la position GPS, demandes reçues, course en cours */
(function () {
    const cfg = window.MOTOTAXI;
    const $ = (id) => document.getElementById(id);
    const map = createMap('map', cfg.center, cfg.zoom);
    const me = L.circleMarker([0, 0], { radius: 9, color: '#1d4ed8', fillColor: '#3b82f6', fillOpacity: .9 });
    const pickupMarker = L.circleMarker([0, 0], { radius: 8, color: '#15803d', fillColor: '#22c55e', fillOpacity: .9 });
    const destMarker = L.circleMarker([0, 0], { radius: 8, color: '#b91c1c', fillColor: '#ef4444', fillOpacity: .9 });

    let availability = 'offline';
    let watchId = null;
    let sendTimer = null;
    let lastPos = null;         // dernière position connue {lat, lng}
    let manual = false;         // mode test : la position vient d'un clic sur la carte
    let lastNotice = null;

    // ------------------------------------------------------------- Position GPS (EF07)
    function startTracking() {
        if (sendTimer) { return; }
        if (!manual && navigator.geolocation) {
            watchId = navigator.geolocation.watchPosition(
                (p) => { lastPos = { lat: p.coords.latitude, lng: p.coords.longitude }; me.setLatLng([lastPos.lat, lastPos.lng]).addTo(map); },
                () => { $('gps-state').textContent = 'GPS indisponible : activez la position ou utilisez le mode manuel.'; },
                { enableHighAccuracy: true, maximumAge: 5000, timeout: 15000 }
            );
        }
        sendTimer = setInterval(sendPosition, 5000);
        sendPosition();
    }

    function stopTracking() {
        if (watchId !== null) { navigator.geolocation.clearWatch(watchId); watchId = null; }
        if (sendTimer) { clearInterval(sendTimer); sendTimer = null; }
    }

    async function sendPosition() {
        if (!lastPos) { $('gps-state').textContent = 'En attente de la position…'; return; }
        try {
            await api('POST', cfg.urls.location, lastPos);
            $('gps-state').textContent = 'Dernière position envoyée à ' + new Date().toLocaleTimeString('fr-FR');
        } catch (e) { $('gps-state').textContent = e.message; }
    }

    $('manual').addEventListener('change', (ev) => {
        manual = ev.target.checked;
        stopTracking();
        if (availability !== 'offline') { startTracking(); }
    });

    map.on('click', (e) => {
        if (!manual) { return; }
        lastPos = { lat: e.latlng.lat, lng: e.latlng.lng };
        me.setLatLng(e.latlng).addTo(map);
        if (availability !== 'offline') { sendPosition(); }
    });

    // ------------------------------------------------------------ Disponibilité (EF06)
    $('btn-availability').addEventListener('click', async () => {
        const target = availability === 'offline' ? 'available' : 'offline';
        try {
            const data = await api('PATCH', cfg.urls.availability, { status: target });
            availability = data.status;
            availability === 'offline' ? stopTracking() : startTracking();
            renderAvailability();
            toast(availability === 'offline' ? 'Vous êtes hors ligne.' : 'Vous êtes disponible.', 'success');
        } catch (e) { toast(e.message, 'danger'); }
    });

    function renderAvailability() {
        const labels = { offline: 'Hors ligne', available: 'Disponible', reserved: 'Demande en cours', busy: 'En course' };
        $('status-label').textContent = labels[availability] || availability;
        $('status-dot').className = 'status-dot ' + availability;
        const btn = $('btn-availability');
        btn.textContent = availability === 'offline' ? 'Me mettre disponible' : 'Me mettre hors ligne';
        btn.className = 'btn ' + (availability === 'offline' ? 'btn-warning' : 'btn-outline-secondary');
        btn.disabled = availability === 'reserved' || availability === 'busy' || !cfg.validated;
    }

    // --------------------------------------------- Interrogation du serveur toutes les 4 s
    async function poll() {
        try {
            const d = await api('GET', cfg.urls.active);
            const wasOffline = availability === 'offline';
            availability = d.availability;
            if (wasOffline && availability !== 'offline') { startTracking(); }
            if (!wasOffline && availability === 'offline') { stopTracking(); }

            cfg.validated = d.validated;
            renderAvailability();
            $('today-total').textContent = money(d.today.total, cfg.currency);
            $('today-count').textContent = d.today.count;
            $('rating').textContent = d.rating.count ? d.rating.average + ' / 5 (' + d.rating.count + ')' : 'Pas encore noté';

            renderPending(d.pending);
            renderTrip(d.trip);

            if (d.notice && d.notice.id !== lastNotice) { lastNotice = d.notice.id; toast(d.notice.message, 'warning'); }
        } catch (e) { /* prochain tour */ }
    }

    function renderPending(p) {
        const box = $('pending');
        if (!p) { box.className = 'd-none'; box.innerHTML = ''; return; }

        // On ne reconstruit pas l'affichage si la même demande est déjà affichée (évite le clignotement)
        if (box.dataset.id !== p.id) {
            box.dataset.id = p.id;
            box.className = 'card border-warning mb-3';
            box.innerHTML =
                '<div class="card-header bg-warning-subtle">Nouvelle demande de course</div><div class="card-body">' +
                '<div class="fw-semibold">' + esc(p.client_name) + '</div>' +
                '<div class="small">De : ' + esc(p.pickup.label) + '</div>' +
                '<div class="small">Vers : ' + esc(p.destination.label) + '</div>' +
                '<div class="small mb-2">Prix estimé : ' + money(p.estimated_price, cfg.currency) + ' · ' + (p.payment_method === 'cash' ? 'Espèces' : 'Mobile Money') +
                ' · expire dans <strong id="p-countdown">' + Math.ceil(p.seconds_left) + '</strong> s</div>' +
                '<button class="btn btn-success me-2" id="btn-accept">Accepter</button>' +
                '<button class="btn btn-outline-danger" id="btn-reject">Refuser</button></div>';
            box.querySelector('#btn-accept').addEventListener('click', () => answer('accept', p.id));
            box.querySelector('#btn-reject').addEventListener('click', () => answer('reject', p.id));
            pickupMarker.setLatLng([p.pickup.lat, p.pickup.lng]).addTo(map);
            destMarker.setLatLng([p.destination.lat, p.destination.lng]).addTo(map);
            map.fitBounds([[p.pickup.lat, p.pickup.lng], [p.destination.lat, p.destination.lng]], { padding: [40, 40] });
        } else {
            const c = $('p-countdown');
            if (c) { c.textContent = Math.ceil(p.seconds_left); }
        }
    }

    async function answer(action, id) {
        try {
            const d = await api('PATCH', `${cfg.urls.reservations}/${id}/${action}`);
            toast(d.message, 'success');
        } catch (e) { toast(e.message, 'danger'); }
        $('pending').dataset.id = '';
        poll();
    }

    function renderTrip(t) {
        const box = $('trip');
        if (!t) {
            box.className = 'd-none'; box.innerHTML = ''; box.dataset.key = '';
            pickupMarker.remove(); destMarker.remove();
            return;
        }

        const key = t.id + ':' + t.status;
        if (box.dataset.key === key) { return; }   // rien n'a changé
        box.dataset.key = key;

        pickupMarker.setLatLng([t.pickup.lat, t.pickup.lng]).addTo(map);
        destMarker.setLatLng([t.destination.lat, t.destination.lng]).addTo(map);

        let actions = '';
        if (t.status === 'accepted') {
            actions = '<button class="btn btn-primary" id="btn-start">Démarrer la course</button>';
        } else if (t.status === 'in_progress') {
            actions =
                '<div class="row g-2 align-items-end">' +
                '<div class="col-sm-5"><label class="form-label small mb-1">Prix final (' + esc(cfg.currency) + ')</label>' +
                '<input type="number" min="0" step="50" class="form-control" id="final-price" value="' + (t.estimated_price ?? 0) + '"></div>' +
                '<div class="col-sm-4"><div class="form-check"><input class="form-check-input" type="checkbox" id="paid">' +
                '<label class="form-check-label" for="paid">Paiement reçu</label></div></div>' +
                '<div class="col-sm-3"><button class="btn btn-success w-100" id="btn-complete">Terminer</button></div></div>';
        }

        box.className = 'card border-primary mb-3';
        box.innerHTML =
            '<div class="card-header">' + (t.status === 'accepted' ? 'Course acceptée : allez chercher le client' : 'Course en cours') + '</div>' +
            '<div class="card-body">' +
            '<div class="fw-semibold">' + esc(t.client.name) + ' · <a href="tel:' + esc(t.client.phone) + '">' + esc(t.client.phone) + '</a></div>' +
            '<div class="small">De : ' + esc(t.pickup.label) + '</div>' +
            '<div class="small">Vers : ' + esc(t.destination.label) + '</div>' +
            '<div class="small mb-3">Prix estimé : ' + money(t.estimated_price, cfg.currency) + ' · ' + (t.payment_method === 'cash' ? 'Espèces' : 'Mobile Money') + '</div>' +
            actions + '</div>';

        const start = box.querySelector('#btn-start');
        if (start) { start.addEventListener('click', () => tripAction('start', t.id)); }
        const complete = box.querySelector('#btn-complete');
        if (complete) {
            complete.addEventListener('click', () => tripAction('complete', t.id, {
                final_price: parseInt($('final-price').value, 10),
                paid: $('paid').checked,
            }));
        }
    }

    async function tripAction(action, id, body) {
        try {
            const d = await api('PATCH', `${cfg.urls.trips}/${id}/${action}`, body);
            toast(d.message, 'success');
        } catch (e) { toast(e.message, 'danger'); }
        $('trip').dataset.key = '';
        poll();
    }

    setInterval(() => {
        const c = $('p-countdown');
        if (c) { c.textContent = Math.max(0, parseInt(c.textContent, 10) - 1); }
    }, 1000);

    renderAvailability();
    setInterval(poll, 4000);
    poll();
})();
