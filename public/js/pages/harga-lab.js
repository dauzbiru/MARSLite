/**
 * Halaman Harga Uji Lab (/harga-lab)
 * Mengelola filter tabel, FAB menu, dan modal tambah/edit laboratorium.
 */
(function () {
    'use strict';

    var labData = window.MARS_HARGA_LAB_DATA || [];

    function filterHargaLab(q) {
        q = (q || '').toLowerCase();
        document.querySelectorAll('#hargaLabTableBody tr').forEach(function (row) {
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

    function autoResize(el) {
        if (!el) return;
        el.style.height = 'auto';
        el.style.height = el.scrollHeight + 'px';
    }

    function openCreateModal() {
        closeFab();
        document.getElementById('create_kota').value = '';
        document.getElementById('create_laboratorium').value = '';
        document.getElementById('create_mikrobiologi').value = '';
        document.getElementById('create_fisika_kimia').value = '';
        document.getElementById('create_lengkap').value = '';
        document.getElementById('create_catatan').value = '';
        document.getElementById('create_alamat').value = '';
        document.getElementById('createModal').classList.remove('hidden');
    }

    function closeCreateModal() {
        document.getElementById('createModal').classList.add('hidden');
    }

    function openEditModal(id) {
        closeFab();
        var l = labData.find(function (x) { return x.id === id; });
        if (!l) return;
        document.getElementById('editForm').action = '/harga-lab/' + id;
        document.getElementById('edit_kota').value = l.kota;
        document.getElementById('edit_laboratorium').value = l.laboratorium;
        document.getElementById('edit_mikrobiologi').value = l.mikrobiologi;
        document.getElementById('edit_fisika_kimia').value = l.fisika_kimia;
        document.getElementById('edit_lengkap').value = l.lengkap;
        document.getElementById('edit_catatan').value = l.catatan;
        document.getElementById('edit_alamat').value = l.alamat;
        document.getElementById('editModal').classList.remove('hidden');
        autoResize(document.getElementById('edit_catatan'));
        autoResize(document.getElementById('edit_alamat'));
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

    window.filterHargaLab = filterHargaLab;
    window.openCreateModal = openCreateModal;
    window.closeCreateModal = closeCreateModal;
    window.openEditModal = openEditModal;
    window.closeEditModal = closeEditModal;
    window.autoResize = autoResize;
})();
