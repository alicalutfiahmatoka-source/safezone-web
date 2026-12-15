(function () {
    const mapElement = document.querySelector('#report-detail-map');
    if (!mapElement || typeof L === 'undefined') {
        return;
    }

    const latitude = Number(mapElement.dataset.latitude);
    const longitude = Number(mapElement.dataset.longitude);
    const status = mapElement.dataset.status || 'pending_verification';
    if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) {
        return;
    }

    const map = L.map(mapElement, { scrollWheelZoom: false }).setView([latitude, longitude], 15);
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 19,
        attribution: 'Tiles &copy; Esri'
    }).addTo(map);
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 19,
        attribution: ''
    }).addTo(map);

    const markerIcon = L.divIcon({
        className: 'safezone-zone-marker zone-' + status,
        html: '<span class="zone-core"></span><span class="zone-pulse"></span>',
        iconSize: [38, 38],
        iconAnchor: [19, 19]
    });
    L.marker([latitude, longitude], { icon: markerIcon }).addTo(map);
})();
