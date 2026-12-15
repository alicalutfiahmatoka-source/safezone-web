(function () {
    document.querySelectorAll('.admin-map-details').forEach(function (details) {
        const mapElement = details.querySelector('.admin-report-map');
        const fallback = details.querySelector('.admin-map-fallback');
        const latitude = Number(mapElement.dataset.latitude);
        const longitude = Number(mapElement.dataset.longitude);
        const status = mapElement.dataset.status || 'pending_verification';
        let map = null;

        details.addEventListener('toggle', function () {
            if (!details.open) {
                return;
            }

            if (typeof L === 'undefined') {
                fallback.hidden = false;
                return;
            }

            if (!map) {
                map = L.map(mapElement, { scrollWheelZoom: false }).setView([latitude, longitude], 15);
                const tiles = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                    maxZoom: 19,
                    attribution: 'Tiles &copy; Esri'
                }).addTo(map);
                L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', {
                    maxZoom: 19,
                    attribution: ''
                }).addTo(map);

                tiles.on('tileerror', function () {
                    fallback.hidden = false;
                    fallback.textContent = 'Tile peta gagal dimuat. Koordinat latitude/longitude tetap tersedia di atas.';
                });
                const markerIcon = L.divIcon({
                    className: 'safezone-zone-marker zone-' + status,
                    html: '<span class="zone-core"></span><span class="zone-pulse"></span>',
                    iconSize: [38, 38],
                    iconAnchor: [19, 19]
                });
                L.marker([latitude, longitude], { icon: markerIcon }).addTo(map);
            }

            window.setTimeout(function () {
                map.invalidateSize();
            }, 0);
        });
    });
})();
