(function () {
    var dataEl = document.getElementById('whatsappAccountData');
    var pageData = {};
    if (dataEl) {
        try {
            pageData = JSON.parse(dataEl.textContent || '{}');
        } catch (_) {
            pageData = {};
        }
    }

    var waAccountTimer = null;
    var waAccountStatusUrl = pageData.statusUrl || '';
    var waCancelQrUrl = pageData.cancelQrUrl || '';
    var waQrPending = Boolean(pageData.qrPending);
    var waAccountBusy = false;
    var waFormSubmitting = false;

    document.addEventListener('submit', function () {
        waFormSubmitting = true;
    });

    function waAccountJson(response) {
        var contentType = response.headers.get('content-type') || '';
        if (!contentType.includes('application/json')) {
            return response.text().then(function () {
                throw new Error(response.redirected || response.status === 401 || response.status === 419
                    ? 'Sesi login berakhir. Muat ulang halaman dan login kembali.'
                    : 'Server mengembalikan respons tidak valid (HTTP ' + response.status + ').');
            });
        }
        return response.json();
    }

    window.loadWaAccountStatus = function (manual) {
        if (waAccountBusy) return;
        waAccountBusy = true;
        var btn = document.getElementById('waAccountRefresh');
        var oldLabel = btn ? btn.textContent : '';
        if (btn && manual) {
            btn.disabled = true;
            btn.textContent = 'Memeriksa...';
        }
        clearTimeout(waAccountTimer);
        fetch(waAccountStatusUrl, { headers: { 'Accept': 'application/json' } })
            .then(waAccountJson)
            .then(function (data) {
                var status = document.getElementById('waAccountStatus');
                var dot = document.getElementById('waAccountDot');
                var number = document.getElementById('waAccountNumber');
                var qr = document.getElementById('waAccountQr');
                var createQrForm = document.getElementById('waCreateQrForm');

                waQrPending = data.state === 'starting' || data.state === 'qr';
                if (createQrForm) createQrForm.classList.toggle('hidden', data.state !== 'never_linked');

                if (data.ready || data.state === 'standby') {
                    waQrPending = false;
                    status.textContent = 'Terhubung dan siap mengirim';
                    status.className = 'text-sm font-medium text-green-700';
                    dot.className = 'w-2.5 h-2.5 rounded-full bg-green-500';
                    qr.classList.add('hidden');
                    number.textContent = data.account ? 'Nomor pengirim: +' + data.account : '';
                    number.classList.toggle('hidden', !data.account);
                    waAccountTimer = setTimeout(function () { window.loadWaAccountStatus(false); }, 10000);
                    return;
                }

                number.classList.add('hidden');
                if (data.qr) {
                    status.textContent = 'Menunggu pemindaian QR';
                    status.className = 'text-sm font-medium text-amber-700';
                    dot.className = 'w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse';
                    document.getElementById('waAccountQrImage').src = data.qr;
                    qr.classList.remove('hidden');
                } else if (data.state === 'starting') {
                    status.textContent = 'Menyiapkan kode QR, mohon tunggu beberapa detik...';
                    status.className = 'text-sm font-medium text-amber-700';
                    dot.className = 'w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse';
                    qr.classList.add('hidden');
                } else if (data.state === 'authenticated') {
                    status.textContent = 'Perangkat tertaut, sedang menyinkronkan...';
                    status.className = 'text-sm font-medium text-amber-700';
                    dot.className = 'w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse';
                    qr.classList.add('hidden');
                } else {
                    status.textContent = data.message || 'Sesi belum ditautkan';
                    status.className = 'text-sm font-medium text-red-600';
                    dot.className = 'w-2.5 h-2.5 rounded-full bg-red-500';
                    qr.classList.add('hidden');
                }
                var fast = waQrPending || data.state === 'authenticated';
                waAccountTimer = setTimeout(function () { window.loadWaAccountStatus(false); }, fast ? 1500 : 8000);
            })
            .catch(function (error) {
                document.getElementById('waAccountStatus').textContent = error.message || 'Service bot WhatsApp tidak dapat dihubungi';
                document.getElementById('waAccountStatus').className = 'text-sm font-medium text-red-600';
                document.getElementById('waAccountDot').className = 'w-2.5 h-2.5 rounded-full bg-red-500';
                document.getElementById('waAccountQr').classList.add('hidden');
                waAccountTimer = setTimeout(function () { window.loadWaAccountStatus(false); }, 5000);
            })
            .finally(function () {
                waAccountBusy = false;
                if (btn && manual) {
                    btn.disabled = false;
                    btn.textContent = oldLabel || 'Cek Ulang';
                }
            });
    };

    document.addEventListener('DOMContentLoaded', function () {
        window.loadWaAccountStatus(false);
    });

    window.addEventListener('pagehide', function () {
        if (!waQrPending || waFormSubmitting) return;
        fetch(waCancelQrUrl, {
            method: 'POST',
            credentials: 'same-origin',
            keepalive: true,
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': window.MARS.csrfToken()
            }
        }).catch(function () {});
    });
})();
