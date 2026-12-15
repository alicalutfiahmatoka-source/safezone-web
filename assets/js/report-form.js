(function () {
    const mapElement = document.querySelector('#report-location-map');
    const latitudeInput = document.querySelector('#latitude');
    const longitudeInput = document.querySelector('#longitude');
    const provinceInput = document.querySelector('#province');
    const regencyInput = document.querySelector('#regency');
    const districtInput = document.querySelector('#district');
    const villageInput = document.querySelector('#village');
    const administrativeLabelInput = document.querySelector('#administrative_label');
    const locationRegionValue = document.querySelector('#location-region-value');
    const locationStatus = document.querySelector('#location-status');
    const locationButton = document.querySelector('#use-current-location');
    const locationLabelInput = document.querySelector('#location_label');
    const searchLocationButton = document.querySelector('#search-location');
    const manualLatitudeInput = document.querySelector('#manual-latitude');
    const manualLongitudeInput = document.querySelector('#manual-longitude');
    const coordinateButton = document.querySelector('#apply-coordinates');
    const form = document.querySelector('#report-form');
    const formError = document.querySelector('#form-error');

    if (!mapElement || !latitudeInput || !longitudeInput || typeof L === 'undefined') {
        return;
    }

    const map = L.map(mapElement, { scrollWheelZoom: false }).setView([-2.5, 118], 4);
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 19,
        attribution: 'Tiles &copy; Esri'
    }).addTo(map);
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 19,
        attribution: ''
    }).addTo(map);

    let locationMarker = null;
    let geocodeRequest = null;
    let searchRequest = null;
    let coordinatesEdited = false;

    function clearAdministrativeLocation() {
        provinceInput.value = '';
        regencyInput.value = '';
        districtInput.value = '';
        villageInput.value = '';
        administrativeLabelInput.value = '';
        locationRegionValue.textContent = 'Sedang mencari nama wilayah…';
    }

    function setAdministrativeLocation(address) {
        const province = address.state || address.province
            || (address.country_code === 'id' ? (address.region || address.city || '') : '');
        const regency = address.county || address.city || address.municipality || '';
        const district = address.state_district || address.district || address.city_district || address.subdistrict
            || address.residential || '';
        const village = address.village || address.suburb || address.neighbourhood || address.quarter || '';
        const parts = [district, village, regency, province].filter(function (value, index, values) {
            return value && values.indexOf(value) === index;
        });

        provinceInput.value = province;
        regencyInput.value = regency;
        districtInput.value = district;
        villageInput.value = village;
        administrativeLabelInput.value = parts.join(', ');
        locationRegionValue.textContent = parts.join(', ') || 'Nama wilayah belum tersedia';

        if (!administrativeLabelInput.value) {
            locationStatus.textContent = 'Titik dipilih, tetapi nama wilayah belum tersedia.';
        } else {
            locationStatus.textContent = 'Titik dan nama wilayah berhasil dicocokkan.';
        }

        return Boolean(administrativeLabelInput.value);
    }

    function reverseGeocode(latitude, longitude) {
        if (typeof fetch === 'undefined') {
            clearAdministrativeLocation();
            locationRegionValue.textContent = 'Browser tidak mendukung pencarian nama wilayah.';
            return;
        }
        if (geocodeRequest) {
            geocodeRequest.abort();
        }
        if (searchRequest) {
            searchRequest.abort();
            searchRequest = null;
            if (searchLocationButton) {
                searchLocationButton.disabled = false;
            }
        }
        geocodeRequest = new AbortController();
        clearAdministrativeLocation();

        const url = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&accept-language=id&zoom=18&addressdetails=1&lat='
            + encodeURIComponent(latitude) + '&lon=' + encodeURIComponent(longitude);

        fetch(url, {
            headers: { 'Accept': 'application/json' },
            signal: geocodeRequest.signal
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Geocoding request failed');
                }
                return response.json();
            })
            .then(function (result) {
                if (result && result.address) {
                    setAdministrativeLocation(result.address);
                } else {
                    locationRegionValue.textContent = 'Nama wilayah belum tersedia';
                    locationStatus.textContent = 'Titik dipilih, tetapi nama wilayah belum ditemukan.';
                }
            })
            .catch(function (error) {
                if (error.name !== 'AbortError') {
                    locationRegionValue.textContent = 'Nama wilayah belum tersedia';
                    locationStatus.textContent = 'Pencarian nama wilayah gagal. Coba pilih titik lagi.';
                }
            });
    }

    function setLocation(latitude, longitude, zoom, address) {
        const point = [latitude, longitude];
        latitudeInput.value = latitude.toFixed(7);
        longitudeInput.value = longitude.toFixed(7);
        if (manualLatitudeInput) {
            manualLatitudeInput.value = latitudeInput.value;
        }
        if (manualLongitudeInput) {
            manualLongitudeInput.value = longitudeInput.value;
        }
        coordinatesEdited = false;

        if (locationMarker) {
            locationMarker.setLatLng(point);
        } else {
            const markerIcon = L.divIcon({
                className: 'safezone-satellite-marker safezone-location-picker',
                html: '<span></span>',
                iconSize: [34, 34],
                iconAnchor: [17, 17],
                popupAnchor: [0, -16]
            });
            locationMarker = L.marker(point, { draggable: true, icon: markerIcon }).addTo(map);
            locationMarker.on('dragend', function (event) {
                const markerPoint = event.target.getLatLng();
                setLocation(markerPoint.lat, markerPoint.lng, false);
            });
        }

        if (zoom !== false) {
            map.setView(point, zoom || 13);
        }

        if (address && setAdministrativeLocation(address)) {
            locationStatus.textContent = 'Alamat ditemukan. Periksa posisi pin dan sesuaikan bila perlu.';
        } else {
            locationStatus.textContent = 'Titik dipilih: ' + latitude.toFixed(5) + ', ' + longitude.toFixed(5);
            reverseGeocode(latitude, longitude);
        }
    }

    function searchAddress() {
        if (searchLocationButton && searchLocationButton.disabled) {
            return;
        }

        const query = locationLabelInput ? locationLabelInput.value.trim() : '';
        if (query.length < 3) {
            locationStatus.textContent = 'Masukkan alamat atau penanda lokasi yang lebih lengkap.';
            if (locationLabelInput) {
                locationLabelInput.focus();
            }
            return;
        }
        if (typeof fetch === 'undefined' || typeof AbortController === 'undefined') {
            locationStatus.textContent = 'Pencarian alamat tidak didukung browser ini. Pilih titik pada peta atau gunakan GPS.';
            return;
        }

        if (geocodeRequest) {
            geocodeRequest.abort();
            geocodeRequest = null;
        }
        if (searchRequest) {
            searchRequest.abort();
        }
        searchRequest = new AbortController();
        const request = searchRequest;
        searchLocationButton.disabled = true;
        locationStatus.textContent = 'Sedang mencari alamat…';

        const url = 'https://nominatim.openstreetmap.org/search?format=jsonv2&addressdetails=1&accept-language=id&countrycodes=id&limit=1&q='
            + encodeURIComponent(query);

        fetch(url, {
            headers: { 'Accept': 'application/json' },
            signal: request.signal
        })
            .then(function (response) {
                if (response.status === 429) {
                    throw new Error('Layanan pencarian sedang sibuk. Tunggu sebentar lalu coba lagi.');
                }
                if (!response.ok) {
                    throw new Error('Pencarian alamat gagal. Pilih titik langsung pada peta atau gunakan GPS.');
                }
                return response.json();
            })
            .then(function (results) {
                if (!Array.isArray(results) || results.length === 0) {
                    throw new Error('Alamat tidak ditemukan. Tambahkan nama kelurahan, kecamatan, atau kota.');
                }

                const result = results[0];
                const latitude = Number(result.lat);
                const longitude = Number(result.lon);
                if (!Number.isFinite(latitude) || !Number.isFinite(longitude)
                    || latitude < -90 || latitude > 90 || longitude < -180 || longitude > 180) {
                    throw new Error('Hasil alamat tidak memiliki koordinat yang valid. Coba alamat lain.');
                }

                setLocation(latitude, longitude, 16, result.address || null);
            })
            .catch(function (error) {
                if (error.name !== 'AbortError') {
                    locationStatus.textContent = error.message || 'Pencarian alamat gagal. Coba lagi atau pilih titik di peta.';
                }
            })
            .then(function () {
                if (searchRequest === request) {
                    searchRequest = null;
                    searchLocationButton.disabled = false;
                }
            });
    }

    function applyCoordinates() {
        const latitude = Number(manualLatitudeInput ? manualLatitudeInput.value : '');
        const longitude = Number(manualLongitudeInput ? manualLongitudeInput.value : '');
        if (
            !manualLatitudeInput || !manualLongitudeInput
            || manualLatitudeInput.value.trim() === ''
            || manualLongitudeInput.value.trim() === ''
            || !Number.isFinite(latitude) || !Number.isFinite(longitude)
            || latitude < -90 || latitude > 90
            || longitude < -180 || longitude > 180
        ) {
            locationStatus.textContent = 'Masukkan latitude (-90 hingga 90) dan longitude (-180 hingga 180) yang valid.';
            return;
        }

        setLocation(latitude, longitude, 16);
    }

    map.on('click', function (event) {
        setLocation(event.latlng.lat, event.latlng.lng, 13);
    });

    if (latitudeInput.value && longitudeInput.value) {
        const latitude = Number(latitudeInput.value);
        const longitude = Number(longitudeInput.value);
        if (Number.isFinite(latitude) && Number.isFinite(longitude)) {
            setLocation(latitude, longitude, 13);
        }
    }

    if (locationButton) {
        locationButton.addEventListener('click', function () {
            if (!navigator.geolocation) {
                locationStatus.textContent = 'Browser ini tidak mendukung fitur lokasi.';
                return;
            }

            locationButton.disabled = true;
            locationStatus.textContent = 'Meminta izin lokasi dari browser…';
            navigator.geolocation.getCurrentPosition(
                function (position) {
                    setLocation(position.coords.latitude, position.coords.longitude, 15);
                    locationButton.disabled = false;
                },
                function () {
                    locationStatus.textContent = 'Lokasi tidak tersedia. Izinkan akses lokasi atau pilih titik pada peta.';
                    locationButton.disabled = false;
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
            );
        });
    }

    if (searchLocationButton) {
        searchLocationButton.addEventListener('click', searchAddress);
    }
    if (locationLabelInput) {
        locationLabelInput.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                searchAddress();
            }
        });
    }
    if (coordinateButton) {
        coordinateButton.addEventListener('click', applyCoordinates);
    }
    [manualLatitudeInput, manualLongitudeInput].forEach(function (input) {
        if (!input) {
            return;
        }
        input.addEventListener('input', function () {
            coordinatesEdited = true;
            locationStatus.textContent = 'Koordinat diubah. Tekan “Tandai koordinat” untuk memperbarui pin.';
        });
        input.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                applyCoordinates();
            }
        });
    });

    if (form) {
        form.addEventListener('submit', function (event) {
            if (coordinatesEdited) {
                event.preventDefault();
                locationStatus.textContent = 'Tandai koordinat yang Anda masukkan sebelum mengirim laporan.';
                if (coordinateButton) {
                    coordinateButton.focus();
                }
                return;
            }
            if (!latitudeInput.value || !longitudeInput.value) {
                event.preventDefault();
                formError.hidden = false;
                formError.textContent = 'Tentukan lokasi laporan pada peta atau gunakan GPS terlebih dahulu.';
                formError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }
            if (!administrativeLabelInput.value) {
                event.preventDefault();
                formError.hidden = false;
                formError.textContent = 'Nama wilayah dari titik peta belum berhasil ditentukan. Tunggu pencarian selesai atau pilih titik kembali.';
                formError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }

            formError.hidden = true;
        });
    }
})();
