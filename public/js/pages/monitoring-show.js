(function () {
    'use strict';

    var fabToggle = document.getElementById('fabToggle');
    var fabActions = document.getElementById('fabActions');
    var fabIcon = document.getElementById('fabIcon');

    window.closeFab = function () {
        if (!fabActions || !fabIcon) return;
        fabActions.classList.remove('opacity-100', 'scale-100', 'pointer-events-auto');
        fabActions.classList.add('opacity-0', 'scale-0', 'pointer-events-none');
        fabIcon.classList.remove('rotate-45');
    };

    window.openFab = function () {
        if (!fabActions || !fabIcon) return;
        fabActions.classList.remove('opacity-0', 'scale-0', 'pointer-events-none');
        fabActions.classList.add('opacity-100', 'scale-100', 'pointer-events-auto');
        fabIcon.classList.add('rotate-45');
    };

    if (fabToggle && fabActions) {
        fabToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            if (fabActions.classList.contains('opacity-100')) {
                window.closeFab();
            } else {
                window.openFab();
            }
        });

        document.addEventListener('click', function (e) {
            if (fabActions.classList.contains('opacity-100') && !e.target.closest('#fabMenu')) {
                window.closeFab();
            }
        });
    }

    var dataEl = document.getElementById('monitoringShowData');
    if (!dataEl) {
        return;
    }

    var pageData = JSON.parse(dataEl.textContent || '{}');
    var waBotStatusTimer = null;
    var waDeliveryTimer = null;
    var fpCheckin = null;
    var fpSubmit = null;

    document.addEventListener('DOMContentLoaded', function () {
        if (typeof flatpickr === 'undefined') return;
        var fpConfig = {
            enableTime: true,
            enableSeconds: true,
            time_24hr: true,
            allowInput: true,
            altInput: true,
            altFormat: 'd-m-Y H:i:S',
            dateFormat: 'Y-m-d H:i:s',
            altInputClass: 'w-full px-3 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent',
            disableMobile: true,
            onReady: function (selectedDates, dateStr, instance) {
                if ('ontouchstart' in window || navigator.maxTouchPoints > 0) {
                    instance.altInput.readOnly = true;
                    instance.altInput.classList.add('cursor-pointer');
                }
            }
        };
        if (document.getElementById('infoCheckin')) fpCheckin = flatpickr('#infoCheckin', fpConfig);
        if (document.getElementById('infoSubmit')) fpSubmit = flatpickr('#infoSubmit', fpConfig);
    });

    window.openInfoEdit = function (type) {
        if (fpCheckin) fpCheckin.setDate(pageData.checkinVal || '', false);
        if (fpSubmit) fpSubmit.setDate(pageData.submitVal || '', false);
        document.getElementById('infoFieldCheckin').classList.toggle('hidden', type !== 'checkin');
        document.getElementById('infoFieldSubmit').classList.toggle('hidden', type !== 'submit');
        if (fpCheckin) fpCheckin.altInput.required = type === 'checkin';
        if (fpSubmit) fpSubmit.altInput.required = type === 'submit';
        window.MARS.openModal('infoEditModal');
    };

    window.closeInfoEdit = function () {
        window.MARS.closeModal('infoEditModal');
    };

    window.showPdfModal = function () {
        window.MARS.openModal('pdfModal');
    };

    window.closePdfModal = function () {
        window.MARS.closeModal('pdfModal');
    };

    window.downloadPdf = function (revisi) {
        window.closePdfModal();
        window.open(pageData.pdfUrl + (revisi ? '?revisi=1' : ''), '_blank');
    };

    function setWaStatus(message, color) {
        if (!pageData.waBotEnabled) return;
        var el = document.getElementById('waBotStatus');
        if (!el) return;
        el.textContent = message;
        el.className = 'text-xs ' + (color || 'text-gray-600');
    }

    function waToast(msg, ok) {
        try {
            Swal.fire({ toast: true, position: 'top', icon: ok === false ? 'error' : 'success', title: msg, showConfirmButton: false, timer: 3000, timerProgressBar: true });
        } catch (e) { showAlert(msg); }
    }

    function waJson(response) {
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

    function loadWaBotStatus() {
        if (!pageData.waBotEnabled) return;
        clearTimeout(waBotStatusTimer);
        fetch(pageData.waBotStatusUrl, { headers: { 'Accept': 'application/json' } })
            .then(waJson)
            .then(function (data) {
                if (data.ready || data.state === 'standby') {
                    setWaStatus('Bot WhatsApp siap' + (data.account ? ' (' + data.account + ')' : '') + '.', 'text-green-700');
                    document.getElementById('waSendButton').disabled = false;
                    return;
                }
                document.getElementById('waSendButton').disabled = true;
                setWaStatus(data.message || 'Bot belum siap. Hubungkan akun melalui menu Pengaturan.', 'text-amber-700');
                waBotStatusTimer = setTimeout(loadWaBotStatus, 3000);
            })
            .catch(function () {
                document.getElementById('waSendButton').disabled = true;
                setWaStatus('Service bot WhatsApp tidak dapat dihubungi.', 'text-red-600');
                waBotStatusTimer = setTimeout(loadWaBotStatus, 5000);
            });
    }

    window.showWaModal = function () {
        window.MARS.openModal('waModal');
        document.getElementById('waSearch').value = '';
        document.getElementById('waNumber').value = '';
        document.getElementById('waDropdown').classList.add('hidden');
        document.getElementById('waError').classList.add('hidden');
        if (pageData.waBotEnabled) {
            document.getElementById('waRevision').value = '0';
            document.getElementById('waMessage').value = 'Laporan ' + pageData.waTypeLabel + ' Gerai ' + pageData.geraiName + ' Tanggal ' + pageData.tgl;
            document.getElementById('waSendButton').disabled = true;
            loadWaBotStatus();
        }
        setTimeout(function () { document.getElementById('waSearch').focus(); }, 100);
    };

    window.closeWaModal = function () {
        window.MARS.closeModal('waModal');
        clearTimeout(waBotStatusTimer);
        clearTimeout(waDeliveryTimer);
    };

    function selectWaGerai(el) {
        document.getElementById('waSearch').value = el.textContent;
        document.getElementById('waNumber').value = el.dataset.number;
        document.getElementById('waDropdown').classList.add('hidden');
    }

    function filterWaGerai(q) {
        var dropdown = document.getElementById('waDropdown');
        q = q.toLowerCase().trim();
        if (!q) { dropdown.classList.add('hidden'); return; }

        var matches = (pageData.allContacts || []).filter(function (g) {
            return g.nama.toLowerCase().includes(q) || g.kode.toLowerCase().includes(q) || g.franchisee.toLowerCase().includes(q);
        });

        if (matches.length === 0) { dropdown.classList.add('hidden'); return; }

        dropdown.replaceChildren();
        matches.forEach(function (g) {
            var display = g.tipe + ': ';
            if (g.kode) display += g.kode + ' - ';
            display += g.nama;
            if (g.franchisee) display += ' (' + g.franchisee + ')';
            var option = document.createElement('div');
            option.className = 'px-3 py-2 hover:bg-gray-50 cursor-pointer text-sm';
            option.dataset.number = g.no_telepon;
            option.textContent = display;
            option.addEventListener('click', function () { selectWaGerai(option); });
            dropdown.appendChild(option);
        });
        dropdown.classList.remove('hidden');
    }

    var waSearchEl = document.getElementById('waSearch');
    if (waSearchEl) {
        waSearchEl.addEventListener('input', function () {
            filterWaGerai(this.value);
        });
    }

    function pollWaDelivery(statusUrl) {
        clearTimeout(waDeliveryTimer);
        fetch(statusUrl, { headers: { 'Accept': 'application/json' } })
            .then(waJson)
            .then(function (data) {
                var labels = {
                    queued: 'Menunggu worker...',
                    generating_pdf: 'Membuat PDF laporan...',
                    sending_pdf: 'Mengirim PDF, kemudian pesan...',
                    completed: 'PDF dan pesan berhasil dikirim.'
                };
                setWaStatus(labels[data.stage] || 'Memproses pengiriman...', data.status === 'sent' ? 'text-green-700' : 'text-blue-700');
                if (data.status === 'sent') {
                    document.getElementById('waSendButton').disabled = false;
                    window.closeWaModal();
                    waToast('Pesan terkirim.');
                    return;
                }
                if (data.status === 'failed') {
                    document.getElementById('waSendButton').disabled = false;
                    setWaStatus(data.error || 'Pengiriman gagal.', 'text-red-600');
                    return;
                }
                waDeliveryTimer = setTimeout(function () { pollWaDelivery(statusUrl); }, 1500);
            })
            .catch(function () {
                waDeliveryTimer = setTimeout(function () { pollWaDelivery(statusUrl); }, 3000);
            });
    }

    function queueReportWhatsApp(number) {
        var button = document.getElementById('waSendButton');
        var message = document.getElementById('waMessage').value.trim();
        if (!message) {
            setWaStatus('Pesan tidak boleh kosong.', 'text-red-600');
            return;
        }
        button.disabled = true;
        setWaStatus('Memasukkan pengiriman ke antrean...', 'text-blue-700');

        fetch(pageData.waQueueUrl, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': window.MARS.csrfToken()
            },
            body: JSON.stringify({
                phone: number,
                message: message,
                revision: document.getElementById('waRevision').value === '1'
            })
        }).then(function (response) {
            return waJson(response).then(function (data) {
                if (!response.ok) throw new Error(data.message || 'Gagal membuat antrean WhatsApp.');
                return data;
            });
        }).then(function (data) {
            pollWaDelivery(data.status_url);
        }).catch(function (error) {
            button.disabled = false;
            setWaStatus(error.message, 'text-red-600');
        });
    }

    window.sendWa = function () {
        var number = document.getElementById('waNumber').value.trim().replace(/[^0-9]/g, '');
        if (number.length < 8) {
            document.getElementById('waError').classList.remove('hidden');
            return;
        }
        if (number.startsWith('0')) number = '62' + number.slice(1);
        else if (!number.startsWith('62')) number = '62' + number;
        document.getElementById('waError').classList.add('hidden');
        var text = 'Laporan ' + pageData.prefixTitle + ' Gerai ' + pageData.geraiName + ' Tanggal ' + pageData.tgl;
        if (pageData.waBotEnabled) {
            queueReportWhatsApp(number);
            return;
        }
        window.closeWaModal();
        window.open('https://wa.me/' + number + '?text=' + encodeURIComponent(text), '_blank');
    };
})();
