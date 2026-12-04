/**
 * Halaman Harga Air Baku (/harga-air-baku)
 * Mengelola filter tabel, FAB menu, dan modal tambah/edit supplier air baku.
 */
(function () {
    'use strict';

    var supplierData = window.MARS_HARGA_AIR_BAKU_DATA || [];

    function filterHargaAirBaku(q) {
        q = (q || '').toLowerCase();
        document.querySelectorAll('#hargaAirBakuTableBody tr').forEach(function (row) {
            if (row.classList.contains('empty-row')) return;
            row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    }

    var fabToggle = document.getElementById('fabToggle');
    var fabActions = document.getElementById('fabActions');
    var fabIcon = document.getElementById('fabIcon');

    function closeFab() {
        if (!fabActions || !fabIcon) return;
        fabActions.classList.remove('opacity-100', 'scale-100', 'pointer-events-auto');
        fabActions.classList.add('opacity-0', 'scale-0', 'pointer-events-none');
        fabIcon.classList.remove('rotate-45');
    }

    function openFab() {
        if (!fabActions || !fabIcon) return;
        fabActions.classList.remove('opacity-0', 'scale-0', 'pointer-events-none');
        fabActions.classList.add('opacity-100', 'scale-100', 'pointer-events-auto');
        fabIcon.classList.add('rotate-45');
    }

    if (fabToggle && fabActions) {
        fabToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            var isOpen = fabActions.classList.contains('opacity-100');
            if (isOpen) { closeFab(); } else { openFab(); }
        });

        document.addEventListener('click', function (e) {
            if (fabActions.classList.contains('opacity-100') && !e.target.closest('#fabMenu')) {
                closeFab();
            }
        });
    }

    function openCreateModal() {
        closeFab();
        document.getElementById('create_kota').value = '';
        document.getElementById('create_nama_supplier').value = '';
        document.getElementById('create_harga_air_baku').value = '';
        document.getElementById('create_kapasitas_tangki').value = '';
        document.getElementById('create_pemilik').value = '';
        document.getElementById('create_no_telepon').value = '';
        document.getElementById('createModal').classList.remove('hidden');
    }

    function closeCreateModal() {
        document.getElementById('createModal').classList.add('hidden');
    }

    function openEditModal(id) {
        closeFab();
        var s = supplierData.find(function (x) { return x.id === id; });
        if (!s) return;
        document.getElementById('editForm').action = '/harga-air-baku/' + id;
        document.getElementById('edit_kota').value = s.kota;
        document.getElementById('edit_nama_supplier').value = s.nama_supplier;
        document.getElementById('edit_harga_air_baku').value = s.harga_air_baku;
        document.getElementById('edit_kapasitas_tangki').value = s.kapasitas_tangki;
        document.getElementById('edit_pemilik').value = s.pemilik;
        document.getElementById('edit_no_telepon').value = s.no_telepon;
        document.getElementById('editModal').classList.remove('hidden');
    }

    function closeEditModal() {
        document.getElementById('editModal').classList.add('hidden');
    }

    ['createForm', 'editForm'].forEach(function (formId) {
        var form = document.getElementById(formId);
        if (!form) return;
        form.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && e.target.tagName !== 'TEXTAREA') {
                e.preventDefault();
            }
        });
    });

    window.filterHargaAirBaku = filterHargaAirBaku;
    window.openCreateModal = openCreateModal;
    window.closeCreateModal = closeCreateModal;
    window.openEditModal = openEditModal;
    window.closeEditModal = closeEditModal;
})();
