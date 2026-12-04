(function () {
    'use strict';

    var dataEl = document.getElementById('monitoringCheckinData');
    if (!dataEl) {
        return;
    }

    var pageData = JSON.parse(dataEl.textContent || '{}');
    var TOMTOM_KEY = pageData.tomtomKey || '';
    var existingPeriods = pageData.existingPeriods || [];

    var mapApi = {
        create: function () {
            if (!TOMTOM_KEY) throw new Error('TomTom API key belum diatur.');
            var m = tt.map({ key: TOMTOM_KEY, container: 'map', center: [118, -2.5], zoom: 5 });
            tt.setProductInfo('MARS', '1.0');
            setTimeout(function () { m.resize(); }, 200);
            return m;
        },
        createMarker: function (map, lat, lng) {
            return new tt.Marker({ draggable: true }).setLngLat([lng, lat]).addTo(map);
        },
        removeMarker: function (marker) { if (marker) marker.remove(); },
        getPosition: function (marker) {
            var p = marker.getLngLat();
            return { lat: p.lat, lng: p.lng };
        },
        moveTo: function (map, lat, lng, zoom) {
            map.flyTo({ center: [lng, lat], zoom: zoom });
        },
        onClick: function (map, cb) {
            map.on('click', function (e) { cb(e.lngLat.lat, e.lngLat.lng); });
        },
        reverseGeocode: function (lat, lng) {
            return new Promise(function (resolve, reject) {
                tt.services.reverseGeocode({ key: TOMTOM_KEY, position: { lat: lat, lng: lng } })
                    .then(function (res) {
                        var a = res.addresses[0].address;
                        var addr = (a.freeformAddress + ', ' + a.country) || (lat.toFixed(6) + ', ' + lng.toFixed(6));
                        resolve(addr);
                    })
                    .catch(function () { reject(); });
            });
        }
    };

    function initMARSMap() {
        var input = document.getElementById('location');
        var status = document.getElementById('locationStatus');
        var latField = document.getElementById('latitudeField');
        var lngField = document.getElementById('longitudeField');
        var timedOut = false;
        var lastPos = '';
        var map = null;
        var marker = null;

        try {
            map = mapApi.create();
        } catch (e) {
            status.textContent = e.message || 'Peta TomTom tidak dapat dimuat. Isi lokasi manual.';
            input.readOnly = false;
            input.classList.remove('bg-gray-50');
            input.placeholder = 'Masukkan lokasi manual';
            return;
        }

        function geoCode(lat, lng) {
            status.textContent = 'Mengonversi ke alamat...';
            mapApi.reverseGeocode(lat, lng)
                .then(function (addr) {
                    input.value = addr;
                    status.textContent = 'Lokasi terdeteksi otomatis.';
                    input.readOnly = false;
                    input.classList.remove('bg-gray-50');
                })
                .catch(function () {
                    input.value = lat.toFixed(6) + ', ' + lng.toFixed(6);
                    status.textContent = 'Lokasi (koordinat) terdeteksi.';
                    input.readOnly = false;
                    input.classList.remove('bg-gray-50');
                });
        }

        function setMarker(lat, lng, geocode) {
            mapApi.removeMarker(marker);
            marker = mapApi.createMarker(map, lat, lng);
            mapApi.moveTo(map, lat, lng, 15);
            lastPos = lng.toFixed(6) + ',' + lat.toFixed(6);
            latField.value = lat.toFixed(6);
            lngField.value = lng.toFixed(6);
            if (geocode !== false) geoCode(lat, lng);
        }

        setInterval(function () {
            if (!marker) return;
            var p = mapApi.getPosition(marker);
            var key = p.lng.toFixed(6) + ',' + p.lat.toFixed(6);
            if (key !== lastPos) {
                lastPos = key;
                input.value = p.lat.toFixed(6) + ', ' + p.lng.toFixed(6);
                latField.value = p.lat.toFixed(6);
                lngField.value = p.lng.toFixed(6);
                status.textContent = 'Mendapatkan alamat...';
                geoCode(p.lat, p.lng);
            }
        }, 800);

        mapApi.onClick(map, function (lat, lng) { setMarker(lat, lng); });

        if (!navigator.geolocation) {
            status.textContent = 'Geolocation tidak didukung. Isi manual.';
            input.readOnly = false;
            input.classList.remove('bg-gray-50');
            input.placeholder = 'Masukkan lokasi manual';
            return;
        }

        function detectLocation() {
            timedOut = false;
            input.readOnly = true;
            input.classList.add('bg-gray-50');
            input.placeholder = 'Mendeteksi lokasi...';
            status.textContent = 'Mendapatkan lokasi...';

            setTimeout(function () {
                if (input.readOnly) {
                    timedOut = true;
                    input.readOnly = false;
                    input.classList.remove('bg-gray-50');
                    input.placeholder = 'Masukkan lokasi manual';
                    status.textContent = 'Deteksi lokasi lambat, isi manual atau tunggu...';
                }
            }, 25000);

            function tryGetLocation(highAccuracy) {
                navigator.geolocation.getCurrentPosition(
                    function (pos) {
                        if (timedOut) return;
                        setMarker(pos.coords.latitude, pos.coords.longitude);
                    },
                    function (err) {
                        if (err.code === err.PERMISSION_DENIED) {
                            status.textContent = 'Izin lokasi ditolak. Isi manual.';
                            input.readOnly = false;
                            input.classList.remove('bg-gray-50');
                            input.placeholder = 'Masukkan lokasi manual';
                            return;
                        }
                        if (highAccuracy) {
                            status.textContent = 'Deteksi akurat gagal, coba deteksi standar...';
                            tryGetLocation(false);
                            return;
                        }
                        status.textContent = 'Lokasi tidak tersedia. Isi manual.';
                        input.readOnly = false;
                        input.classList.remove('bg-gray-50');
                        input.placeholder = 'Masukkan lokasi manual';
                    },
                    { enableHighAccuracy: highAccuracy, timeout: highAccuracy ? 8000 : 15000 }
                );
            }

            tryGetLocation(true);
        }

        detectLocation();
        document.getElementById('refreshLocation').addEventListener('click', detectLocation);

        var mapContainer = document.getElementById('map');
        var origToggleSidebar = window.toggleSidebar;
        if (typeof origToggleSidebar === 'function') {
            window.toggleSidebar = function () {
                origToggleSidebar();
                var sidebar = document.getElementById('sidebar');
                if (sidebar && sidebar.classList.contains('-translate-x-full')) {
                    mapContainer.style.pointerEvents = 'auto';
                } else {
                    mapContainer.style.pointerEvents = 'none';
                }
            };
        }
    }

    var pairingField = document.getElementById('pairingField');
    localStorage.removeItem('pairingOn');
    var checkinFormEl = document.getElementById('checkinForm');

    if (checkinFormEl) {
        checkinFormEl.addEventListener('submit', function (e) {
            e.preventDefault();

            var sel = document.getElementById('periode_label');
            if (sel && existingPeriods.indexOf(sel.value) !== -1 && pairingField.value !== '1') {
                showAlert('Laporan atau nilai untuk gerai ini sudah ada di periode ' + sel.value + '. Silahkan pilih periode lain.');
                return;
            }

            var btn = checkinFormEl.querySelector('button[type="submit"]');
            btn.disabled = true;
            btn.classList.add('opacity-60');

            fetch(checkinFormEl.action, {
                method: 'POST',
                body: new FormData(checkinFormEl),
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            }).then(function (r) {
                if (r.status === 422) {
                    return r.json().then(function (data) {
                        btn.disabled = false;
                        btn.classList.remove('opacity-60');
                        var msgs = [];
                        if (data.warning) {
                            msgs.push(data.warning);
                        } else if (data.errors) {
                            Object.values(data.errors).forEach(function (arr) { msgs = msgs.concat(arr); });
                        }
                        showAlert(msgs.join('\n'));
                    });
                }
                window.location.href = r.url;
            }).catch(function () {
                btn.disabled = false;
                btn.classList.remove('opacity-60');
                showAlert('Terjadi kesalahan jaringan. Coba lagi.');
            });
        });

        var tz = -new Date().getTimezoneOffset();
        var tzField = document.getElementById('tzOffsetField');
        if (tzField) tzField.value = tz;

        var m = /^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2}):(\d{2})$/.exec(checkinFormEl.dataset.serverWib || '');
        if (m) {
            var utcMs = Date.UTC(+m[1], +m[2] - 1, +m[3], +m[4] - 7, +m[5], +m[6]);
            var local = new Date(utcMs + tz * 60000);
            var p = function (n) { return (n < 10 ? '0' : '') + n; };

            var tanggalInput = document.getElementById('tanggalInput');
            var jamInput = document.getElementById('jamInput');
            if (tanggalInput) tanggalInput.value = local.getUTCFullYear() + '-' + p(local.getUTCMonth() + 1) + '-' + p(local.getUTCDate());
            if (jamInput) jamInput.value = p(local.getUTCHours()) + ':' + p(local.getUTCMinutes()) + ':' + p(local.getUTCSeconds());
        }
    }

    window.addEventListener('pageshow', function (e) {
        if (e.persisted) {
            window.location.reload();
        }
    });

    initMARSMap();
})();
