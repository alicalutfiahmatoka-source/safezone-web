(function () {
    const menuToggle = document.querySelector('.menu-toggle');
    const navigation = document.querySelector('#primary-nav');

    if (menuToggle && navigation) {
        menuToggle.addEventListener('click', function () {
            const isExpanded = menuToggle.getAttribute('aria-expanded') === 'true';
            menuToggle.setAttribute('aria-expanded', String(!isExpanded));
            navigation.classList.toggle('is-open', !isExpanded);
        });

        navigation.querySelectorAll('a, button').forEach(function (link) {
            link.addEventListener('click', function () {
                menuToggle.setAttribute('aria-expanded', 'false');
                navigation.classList.remove('is-open');
            });
        });
    }

    const mapElement = document.querySelector('#report-map');
    if (!mapElement || typeof L === 'undefined') {
        return;
    }

    const map = L.map(mapElement, {
        scrollWheelZoom: false
    }).setView([-2.5, 118], 4);

    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 19,
        attribution: 'Tiles &copy; Esri'
    }).addTo(map);
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 19,
        attribution: ''
    }).addTo(map);

    const reports = Array.isArray(window.SAFEZONE_REPORTS) ? window.SAFEZONE_REPORTS : [];
    const labels = window.SAFEZONE_STATUS_LABELS || {};
    const markerLayer = L.layerGroup().addTo(map);
    const searchInput = document.querySelector('#map-search');
    const categorySelect = document.querySelector('#map-category');
    const statusSelect = document.querySelector('#map-status');
    const resetButton = document.querySelector('#map-filter-reset');
    const filterForm = document.querySelector('#public-map-filter');
    const resultCount = document.querySelector('#public-map-result-count');
    const resultList = document.querySelector('#public-map-results');

    function normalize(value) {
        return String(value || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase();
    }

    function getCoordinates(report) {
        if (report.latitude === null || report.longitude === null ||
            String(report.latitude).trim() === '' || String(report.longitude).trim() === '') {
            return null;
        }

        const latitude = Number(report.latitude);
        const longitude = Number(report.longitude);
        if (!Number.isFinite(latitude) || !Number.isFinite(longitude) ||
            latitude < -90 || latitude > 90 || longitude < -180 || longitude > 180) {
            return null;
        }

        return [latitude, longitude];
    }

    function renderSearchResults(matchingReports) {
        if (!resultList) {
            return;
        }

        resultList.textContent = '';
        const heading = document.createElement('div');
        heading.className = 'map-results-heading';
        const title = document.createElement('h3');
        title.textContent = 'Hasil laporan';
        const total = document.createElement('span');
        total.textContent = matchingReports.length + ' ditemukan';
        heading.append(title, total);
        resultList.appendChild(heading);

        if (!matchingReports.length) {
            const emptyMessage = document.createElement('p');
            emptyMessage.className = 'map-results-empty';
            emptyMessage.textContent = reports.length
                ? 'Tidak ada laporan yang cocok. Coba kata kunci atau filter lain.'
                : 'Belum ada laporan yang dipublikasikan.';
            resultList.appendChild(emptyMessage);
            return;
        }

        const list = document.createElement('div');
        list.className = 'map-results-list';
        matchingReports.forEach(function (report) {
            const status = String(report.status || '');
            const card = document.createElement('article');
            card.className = 'map-result-card';

            const content = document.createElement('div');
            content.className = 'map-result-content';
            const meta = document.createElement('div');
            meta.className = 'map-result-meta';

            const category = document.createElement('span');
            category.className = 'map-result-category';
            category.textContent = String(report.category_name || 'Laporan');
            const statusLabel = document.createElement('span');
            statusLabel.className = 'map-result-status status-' + status;
            statusLabel.textContent = String(labels[status] || 'Status diperbarui');
            meta.append(category, statusLabel);

            const reportTitle = document.createElement('h4');
            reportTitle.textContent = String(report.title || 'Laporan tanpa judul');
            const location = document.createElement('p');
            location.className = 'map-result-location';
            location.textContent = String(
                report.administrative_label || report.location_label || 'Lokasi pada peta'
            );
            content.append(meta, reportTitle, location);

            const link = document.createElement('a');
            link.className = 'map-result-link';
            link.href = 'pages/detail-laporan.php?id=' + encodeURIComponent(String(report.id || ''));
            link.textContent = 'Lihat detail';
            const actions = document.createElement('div');
            actions.className = 'map-result-actions';
            actions.appendChild(link);
            const coordinates = getCoordinates(report);
            if (coordinates) {
                const googleMapsLink = document.createElement('a');
                googleMapsLink.className = 'map-result-google-link';
                googleMapsLink.href = 'https://www.google.com/maps/search/?api=1&query=' +
                    encodeURIComponent(coordinates[0] + ',' + coordinates[1]);
                googleMapsLink.target = '_blank';
                googleMapsLink.rel = 'noopener noreferrer';
                googleMapsLink.textContent = 'Google Maps ↗';
                actions.appendChild(googleMapsLink);
            }
            card.append(content, actions);
            list.appendChild(card);
        });
        resultList.appendChild(list);
    }

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, function (character) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[character];
        });
    }

    function applyMapFilters() {
        const searchTerms = normalize(searchInput ? searchInput.value : '')
            .trim()
            .split(/\s+/)
            .filter(Boolean);
        const categoryValue = normalize(categorySelect ? categorySelect.value : '');
        const statusValue = statusSelect ? statusSelect.value : '';
        const bounds = [];

        markerLayer.clearLayers();

        const matchingReports = reports.filter(function (report) {
            const categoryName = String(report.category_name || '');
            const status = String(report.status || '');
            const searchableText = normalize([
                report.title,
                report.location_label,
                report.administrative_label,
                categoryName,
                labels[status],
                status
            ].join(' '));

            return (!categoryValue || normalize(categoryName) === categoryValue) &&
                (!statusValue || status === statusValue) &&
                searchTerms.every(function (term) {
                    return searchableText.includes(term);
                });
        });

        matchingReports.forEach(function (report) {
            const coordinates = getCoordinates(report);
            if (!coordinates) {
                return;
            }
            const latitude = coordinates[0];
            const longitude = coordinates[1];

            const categoryName = String(report.category_name || '');
            const status = String(report.status || '');

            const markerIcon = L.divIcon({
                className: 'safezone-zone-marker zone-' + status,
                html: '<span class="zone-core"></span><span class="zone-pulse"></span>',
                iconSize: [38, 38],
                iconAnchor: [19, 19],
                popupAnchor: [0, -18]
            });
            const marker = L.marker([latitude, longitude], { icon: markerIcon }).addTo(markerLayer);
            const popup = '<h3 class="popup-title">' + escapeHtml(report.title) + '</h3>' +
                '<p class="popup-meta">' + escapeHtml(categoryName) + ' · ' +
                escapeHtml(labels[status] || 'Terverifikasi') + '<br>' +
                escapeHtml(report.administrative_label || report.location_label || 'Lokasi laporan') + '</p>' +
                '<div class="popup-actions"><a class="popup-link" href="pages/detail-laporan.php?id=' +
                encodeURIComponent(String(report.id || '')) + '">Baca detail &amp; komentar ↗</a>' +
                '<a class="popup-google-maps-link" href="https://www.google.com/maps/search/?api=1&amp;query=' +
                encodeURIComponent(latitude + ',' + longitude) +
                '" target="_blank" rel="noopener noreferrer">Buka di Google Maps ↗</a></div>';

            marker.bindPopup(popup);
            bounds.push([latitude, longitude]);
        });

        if (resultCount) {
            resultCount.textContent = matchingReports.length + ' laporan ditemukan';
        }
        renderSearchResults(matchingReports);
        if (bounds.length === 1) {
            map.setView(bounds[0], 13);
        } else if (bounds.length > 1) {
            map.fitBounds(bounds, { padding: [35, 35], maxZoom: 13 });
        } else {
            map.setView([-2.5, 118], 4);
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', applyMapFilters);
    }
    if (filterForm) {
        filterForm.addEventListener('submit', function (event) {
            event.preventDefault();
            applyMapFilters();
        });
    }
    if (categorySelect) {
        categorySelect.addEventListener('change', applyMapFilters);
    }
    if (statusSelect) {
        statusSelect.addEventListener('change', applyMapFilters);
    }
    if (resetButton) {
        resetButton.addEventListener('click', function () {
            if (searchInput) searchInput.value = '';
            if (categorySelect) categorySelect.value = '';
            if (statusSelect) statusSelect.value = '';
            applyMapFilters();
        });
    }

    applyMapFilters();
})();
