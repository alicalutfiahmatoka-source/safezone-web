(function () {
    const API_BASE = 'https://www.emsifa.com/api-wilayah-indonesia/api';
    const provinceSelect = document.querySelector('#province_id');
    const regencySelect = document.querySelector('#regency_id');
    const districtSelect = document.querySelector('#district_id');
    const villageSelect = document.querySelector('#village_id');

    if (!provinceSelect || !regencySelect || !districtSelect || !villageSelect) {
        return;
    }

    function setName(select, hiddenId) {
        const hidden = document.querySelector(hiddenId);
        if (!hidden) return;
        const selected = select.options[select.selectedIndex];
        hidden.value = selected ? (selected.dataset.name || selected.textContent.trim()) : '';
    }

    function setOptions(select, items, placeholder) {
        select.innerHTML = '';
        const defaultOption = document.createElement('option');
        defaultOption.value = '';
        defaultOption.textContent = placeholder;
        select.appendChild(defaultOption);
        items.forEach(function (item) {
            const option = document.createElement('option');
            option.value = item.id;
            option.textContent = item.name;
            option.dataset.name = item.name;
            select.appendChild(option);
        });
    }

    async function getJson(url) {
        const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
        if (!response.ok) throw new Error('Wilayah tidak dapat dimuat');
        return response.json();
    }

    provinceSelect.addEventListener('change', async function () {
        setName(provinceSelect, '#province_name');
        setOptions(regencySelect, [], 'Memuat kabupaten / kota…');
        regencySelect.disabled = !provinceSelect.value;
        setOptions(districtSelect, [], 'Pilih kabupaten / kota terlebih dahulu');
        districtSelect.disabled = true;
        setOptions(villageSelect, [], 'Pilih kecamatan terlebih dahulu');
        villageSelect.disabled = true;

        if (!provinceSelect.value) return;
        try {
            const regencies = await getJson(API_BASE + '/regencies/' + encodeURIComponent(provinceSelect.value) + '.json');
            setOptions(regencySelect, regencies, 'Pilih kabupaten / kota');
            regencySelect.disabled = false;
        } catch (error) {
            setOptions(regencySelect, [], 'Kabupaten / kota gagal dimuat');
        }
    });

    regencySelect.addEventListener('change', async function () {
        setName(regencySelect, '#regency_name');
        setOptions(districtSelect, [], 'Memuat kecamatan…');
        districtSelect.disabled = !regencySelect.value;
        setOptions(villageSelect, [], 'Pilih kecamatan terlebih dahulu');
        villageSelect.disabled = true;

        if (!regencySelect.value) return;
        try {
            const districts = await getJson(API_BASE + '/districts/' + encodeURIComponent(regencySelect.value) + '.json');
            setOptions(districtSelect, districts, 'Pilih kecamatan');
            districtSelect.disabled = false;
        } catch (error) {
            setOptions(districtSelect, [], 'Kecamatan gagal dimuat');
        }
    });

    districtSelect.addEventListener('change', async function () {
        setName(districtSelect, '#district_name');
        setOptions(villageSelect, [], 'Memuat kelurahan / desa…');
        villageSelect.disabled = !districtSelect.value;

        if (!districtSelect.value) return;
        try {
            const villages = await getJson(API_BASE + '/villages/' + encodeURIComponent(districtSelect.value) + '.json');
            setOptions(villageSelect, villages, 'Pilih kelurahan / desa');
            villageSelect.disabled = false;
        } catch (error) {
            setOptions(villageSelect, [], 'Kelurahan / desa gagal dimuat');
        }
    });

    villageSelect.addEventListener('change', function () {
        setName(villageSelect, '#village_name');
    });

    getJson(API_BASE + '/provinces.json')
        .then(function (provinces) {
            setOptions(provinceSelect, provinces, 'Pilih provinsi');
            provinceSelect.disabled = false;
        })
        .catch(function () {
            setOptions(provinceSelect, [], 'Provinsi gagal dimuat');
        });
})();
