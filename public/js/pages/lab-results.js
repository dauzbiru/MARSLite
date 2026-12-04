(function () {
    'use strict';

    var dataEl = document.getElementById('labResultsData');
    if (!dataEl) {
        return;
    }

    var pageData = JSON.parse(dataEl.textContent || '{}');
    var labResults = pageData.labResults || {};
    var csrfToken = window.MARS ? window.MARS.csrfToken() : '';
    var labWaTemplate = pageData.waTemplate || '';
    var labWaTemplateDefault = pageData.waTemplateDefault || '';
    var currentLabWaResultId = null;

    window.openLabExportModal = function () {
        if (!pageData.canExportLab) return;
        if (pageData.isLegalOrSuperadmin) window.closeLabAddMenu();
        window.MARS.openModal('labExportModal');
    };

    window.closeLabExportModal = function () {
        window.MARS.closeModal('labExportModal');
    };

    var searchInput = document.getElementById('labResultSearch');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            var query = this.value.toLowerCase().trim();
            document.querySelectorAll('.lab-result-row').forEach(function (row) {
                row.classList.toggle('hidden', query && !row.dataset.search.includes(query));
            });
        });
    }

    window.closePhotoPreview = function () {
        window.MARS.closeModal('photoPreviewModal');
        document.getElementById('photoPreviewImage').src = '';
    };

    document.addEventListener('click', function (e) {
        var photoButton = e.target.closest('.lab-photo-button');
        if (photoButton) {
            document.getElementById('photoPreviewImage').src = photoButton.dataset.photoUrl;
            document.getElementById('photoPreviewName').textContent = photoButton.dataset.photoName || '';
            window.MARS.openModal('photoPreviewModal');
            return;
        }
        if (pageData.isLegalOrSuperadmin && !e.target.closest('#labAddMenuContainer')) {
            window.closeLabAddMenu();
        }
    });

    window.toggleLabAddMenu = function (event) {
        event.stopPropagation();
        var menu = document.getElementById('labAddMenu');
        if (menu) menu.classList.toggle('hidden');
    };

    window.closeLabAddMenu = function () {
        var menu = document.getElementById('labAddMenu');
        if (menu) menu.classList.add('hidden');
    };

    window.openLabImportModal = function () {
        window.closeLabAddMenu();
        window.MARS.openModal('labImportModal');
    };

    window.closeLabImportModal = function () {
        window.MARS.closeModal('labImportModal');
    };

    window.updateFranchisee = function () {
        var select = document.getElementById('initialGerai');
        if (!select) return;
        document.getElementById('initialFranchisee').value = select.selectedOptions[0]?.dataset.franchisee || '';
    };

    window.openInitialModal = function (id) {
        if (!pageData.isLegalOrSuperadmin) return;
        window.closeLabAddMenu();
        var form = document.getElementById('initialForm');
        var data = id ? labResults[id] : null;
        var geraiSelect = document.getElementById('initialGerai');
        geraiSelect.querySelectorAll('.historical-gerai').forEach(function (option) { option.remove(); });
        if (data && !geraiSelect.querySelector('option[value="' + data.gerai_id + '"]')) {
            var historical = document.createElement('option');
            historical.value = data.gerai_id;
            historical.dataset.franchisee = data.franchisee;
            historical.textContent = data.kode_gerai + ' - ' + data.franchisee + ' [Arsip]';
            historical.className = 'historical-gerai';
            geraiSelect.appendChild(historical);
        }
        form.action = data ? '/hasil-uji-lab/' + id + '/initial' : pageData.storeUrl;
        document.getElementById('initialMethod').value = data ? 'PUT' : 'POST';
        document.getElementById('initialResultId').value = data?.id || '';
        document.getElementById('initialModalTitle').textContent = data ? 'Edit Data Awal Hasil Uji Lab' : 'Tambah Data Hasil Uji Lab';
        document.getElementById('initialGerai').value = data?.gerai_id || '';
        document.getElementById('initialEColi').value = data?.e_coli || '';
        document.getElementById('initialColiform').value = data?.coliform || '';
        document.getElementById('initialTanggal').value = data?.tanggal_informasi || '';
        document.getElementById('initialPeriode').value = data?.periode_tms || '';
        window.updateFranchisee();
        window.MARS.openModal('initialModal');
    };

    window.closeInitialModal = function () {
        window.MARS.closeModal('initialModal');
    };

    function buildLabWaMessage(data) {
        return labWaTemplate
            .replace(/\{kode_gerai\}/g, data.kode_gerai || '')
            .replace(/\{nama_gerai\}/g, data.nama_gerai || '')
            .replace(/\{franchisee\}/g, data.franchisee || '')
            .replace(/\{e_coli\}/g, data.e_coli || '')
            .replace(/\{coliform\}/g, data.coliform || '')
            .replace(/\{tanggal_informasi\}/g, data.tanggal_informasi_label || '')
            .replace(/\{periode_tms\}/g, data.periode_tms || '')
            .replace(/\{follow_up\}/g, data.follow_up_label || '')
            .replace(/\{hasil\}/g, data.hasil || '')
            .replace(/\{petugas\}/g, data.wa_sender || '');
    }

    window.openLabWaModal = function (id) {
        var data = labResults[id];
        currentLabWaResultId = id;
        document.getElementById('labWaLabel').textContent = data.kode_gerai + ' - ' + data.franchisee;
        document.getElementById('labWaMessage').value = buildLabWaMessage(data);
        document.getElementById('labWaNumber').value = data.wa_phone || '';
        document.getElementById('labWaError').classList.add('hidden');
        window.MARS.openModal('labWaModal');
        window.cancelLabWaTemplateEdit();
    };

    window.closeLabWaModal = function () {
        window.MARS.closeModal('labWaModal');
    };

    window.sendLabWa = function () {
        var number = document.getElementById('labWaNumber').value.replace(/\D+/g, '');
        if (number.charAt(0) === '0') number = '62' + number.substring(1);
        else if (number.charAt(0) === '8') number = '62' + number;
        if (!/^628\d{7,12}$/.test(number)) {
            document.getElementById('labWaError').classList.remove('hidden');
            return;
        }
        document.getElementById('labWaError').classList.add('hidden');
        var message = document.getElementById('labWaMessage').value;
        window.closeLabWaModal();
        window.open('https://wa.me/' + number + '?text=' + encodeURIComponent(message), '_blank', 'noopener');
    };

    window.editLabWaTemplate = function () {
        document.getElementById('labWaTemplate').value = labWaTemplate;
        document.getElementById('labWaPreviewPanel').classList.add('hidden');
        document.getElementById('labWaEditorPanel').classList.remove('hidden');
    };

    window.cancelLabWaTemplateEdit = function () {
        document.getElementById('labWaEditorPanel').classList.add('hidden');
        document.getElementById('labWaPreviewPanel').classList.remove('hidden');
    };

    window.insertLabWaPlaceholder = function (placeholder) {
        var textarea = document.getElementById('labWaTemplate');
        var position = textarea.selectionStart;
        textarea.value = textarea.value.slice(0, position) + placeholder + textarea.value.slice(position);
        textarea.focus();
        textarea.selectionStart = textarea.selectionEnd = position + placeholder.length;
    };

    function persistLabWaTemplate(value, done) {
        fetch(pageData.waSaveUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({ value: value })
        }).then(function (response) {
            done(response.ok);
        }).catch(function () {
            done(false);
        });
    }

    function refreshLabWaPreview() {
        if (currentLabWaResultId && labResults[currentLabWaResultId]) {
            document.getElementById('labWaMessage').value = buildLabWaMessage(labResults[currentLabWaResultId]);
        }
    }

    window.saveLabWaTemplate = function () {
        var value = document.getElementById('labWaTemplate').value;
        persistLabWaTemplate(value, function (ok) {
            if (ok) {
                labWaTemplate = value.trim() || labWaTemplateDefault;
                refreshLabWaPreview();
                window.cancelLabWaTemplateEdit();
            }
            Swal.fire({ toast: true, position: 'top', icon: ok ? 'success' : 'error', title: ok ? 'Template pribadi tersimpan.' : 'Template gagal disimpan.', showConfirmButton: false, timer: 2500 });
        });
    };

    window.resetLabWaTemplate = function () {
        persistLabWaTemplate('', function (ok) {
            if (ok) {
                labWaTemplate = labWaTemplateDefault;
                document.getElementById('labWaTemplate').value = labWaTemplateDefault;
                refreshLabWaPreview();
                window.cancelLabWaTemplateEdit();
            }
            Swal.fire({ toast: true, position: 'top', icon: ok ? 'success' : 'error', title: ok ? 'Template pribadi dikembalikan ke bawaan.' : 'Template gagal direset.', showConfirmButton: false, timer: 2500 });
        });
    };

    window.syncDetailResult = function () {
        var followUp = document.getElementById('detailFollowUp');
        var result = document.getElementById('detailHasil');
        if (!followUp || !result) return;
        if (!followUp.value) {
            result.value = pageData.hasilTidakStandar;
            result.disabled = true;
        } else {
            result.disabled = false;
        }
    };

    function renderDetailPhotos(data) {
        var list = document.getElementById('detailPhotoList');
        list.innerHTML = '';
        data.photos.forEach(function (photo) {
            var wrapper = document.createElement('div');
            wrapper.className = 'relative';
            var imageButton = document.createElement('button');
            imageButton.type = 'button';
            imageButton.className = 'lab-photo-button rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500';
            imageButton.dataset.photoUrl = photo.url;
            imageButton.dataset.photoName = photo.name;
            var image = document.createElement('img');
            image.src = photo.url;
            image.alt = 'Dokumentasi';
            image.className = 'w-16 h-16 object-cover rounded-lg border border-gray-200';
            imageButton.appendChild(image);
            wrapper.appendChild(imageButton);

            var form = document.createElement('form');
            form.method = 'POST';
            form.action = '/hasil-uji-lab/' + data.id + '/dokumen/' + photo.id;
            form.dataset.confirm = 'Hapus foto dokumentasi ini?';
            var method = document.createElement('input');
            method.type = 'hidden';
            method.name = '_method';
            method.value = 'DELETE';
            var token = document.createElement('input');
            token.type = 'hidden';
            token.name = '_token';
            token.value = csrfToken;
            var remove = document.createElement('button');
            remove.type = 'submit';
            remove.className = 'absolute -top-2 -right-2 w-6 h-6 rounded-full bg-red-600 text-white text-xs shadow cursor-pointer';
            remove.textContent = '×';
            remove.setAttribute('aria-label', 'Hapus foto dokumentasi');
            form.appendChild(method);
            form.appendChild(token);
            form.appendChild(remove);
            wrapper.appendChild(form);
            list.appendChild(wrapper);
        });
    }

    window.openDetailModal = function (id) {
        if (!pageData.isAdminLab) return;
        var data = labResults[id];
        document.getElementById('detailForm').action = '/hasil-uji-lab/' + id + '/follow-up';
        document.getElementById('detailResultId').value = id;
        document.getElementById('detailModalTitle').textContent = data.follow_up_complete ? 'Detail Hasil Uji Lab' : 'Follow Up Hasil Uji Lab';
        document.getElementById('detailLabel').textContent = data.kode_gerai + ' - ' + data.franchisee;
        document.getElementById('detailKodeGerai').textContent = data.kode_gerai;
        document.getElementById('detailFranchisee').textContent = data.franchisee;
        document.getElementById('detailEColi').textContent = data.e_coli;
        document.getElementById('detailColiform').textContent = data.coliform;
        document.getElementById('detailTanggal').textContent = data.tanggal_informasi || '-';
        document.getElementById('detailPeriode').textContent = data.periode_tms || '-';
        document.getElementById('detailFollowUp').value = data.follow_up || '';
        document.getElementById('detailPetugas').value = data.petugas || pageData.authUserName;
        document.getElementById('detailHasil').value = data.hasil || '';
        renderDetailPhotos(data);
        window.syncDetailResult();
        document.getElementById('detailSubmit').textContent = data.follow_up_complete ? 'Simpan Perubahan' : 'Simpan Follow Up';
        window.MARS.openModal('detailModal');
    };

    window.closeDetailModal = function () {
        window.MARS.closeModal('detailModal');
    };

    if (pageData.firstError) {
        try {
            Swal.fire({ icon: 'error', title: 'Data belum tersimpan', text: pageData.firstError, confirmButtonColor: '#3B82F6' });
        } catch (e) {}

        var oldData = pageData.old || {};
        if (oldData.form_context === 'initial' && pageData.isLegalOrSuperadmin) {
            window.openInitialModal(oldData.lab_result_id || null);
            document.getElementById('initialGerai').value = oldData.gerai_id || '';
            document.getElementById('initialEColi').value = oldData.e_coli || '';
            document.getElementById('initialColiform').value = oldData.coliform || '';
            document.getElementById('initialTanggal').value = oldData.tanggal_informasi || '';
            window.updateFranchisee();
        } else if (oldData.form_context === 'import' && pageData.isLegalOrSuperadmin) {
            window.openLabImportModal();
        } else if (oldData.form_context === 'export' && pageData.canExportLab) {
            window.openLabExportModal();
        } else if (oldData.form_context === 'detail' && pageData.isAdminLab && oldData.lab_result_id) {
            window.openDetailModal(oldData.lab_result_id);
            document.getElementById('detailFollowUp').value = oldData.follow_up || '';
            document.getElementById('detailHasil').value = oldData.hasil || '';
            window.syncDetailResult();
        }
    }
})();
