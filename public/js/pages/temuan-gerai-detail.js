(function () {
    'use strict';

    var dataEl = document.getElementById('temuanGeraiDetailData');
    if (!dataEl) {
        return;
    }

    var pageData = JSON.parse(dataEl.textContent || '{}');
    var tgPhotoGroups = pageData.photoGroups || [];
    var tgBlock = 0;
    var tgPhoto = 0;
    var tgCsrf = window.MARS ? window.MARS.csrfToken() : '';
    var tgOrigKet = {};

    var EDIT_BTN_IDLE = 'tg-edit-btn px-2.5 py-1 text-xs font-medium rounded-md cursor-pointer btn-amber';
    var EDIT_BTN_ACTIVE = 'tg-edit-btn px-2.5 py-1 text-xs font-medium rounded-md cursor-pointer bg-blue-600 text-white border border-blue-600 hover:bg-blue-700';
    var DEL_BTN_IDLE = 'tg-del-btn w-7 h-7 flex items-center justify-center rounded-md btn-red cursor-pointer text-xs';
    var DEL_BTN_CANCEL = 'tg-del-btn px-2.5 py-1 text-xs font-medium rounded-md cursor-pointer btn-gray-light';

    function renderLightbox() {
        var group = tgPhotoGroups[tgBlock];
        if (!group || !group.length) return;
        if (tgPhoto >= group.length) tgPhoto = group.length - 1;
        if (tgPhoto < 0) tgPhoto = 0;
        document.getElementById('tgLightboxImg').src = group[tgPhoto];
        document.getElementById('tgLightboxCount').textContent = (tgPhoto + 1) + ' / ' + group.length;
        document.getElementById('tgPrev').style.visibility = tgPhoto > 0 ? 'visible' : 'hidden';
        document.getElementById('tgNext').style.visibility = tgPhoto < group.length - 1 ? 'visible' : 'hidden';
    }

    window.openLightbox = function (blockIdx, photoIdx) {
        tgBlock = blockIdx;
        tgPhoto = photoIdx;
        renderLightbox();
        document.getElementById('tgLightbox').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    };

    window.closeLightbox = function () {
        document.getElementById('tgLightbox').classList.add('hidden');
        document.body.style.overflow = '';
    };

    window.prevPhoto = function () {
        var g = tgPhotoGroups[tgBlock];
        if (!g || tgPhoto <= 0) return;
        tgPhoto--;
        renderLightbox();
    };

    window.nextPhoto = function () {
        var g = tgPhotoGroups[tgBlock];
        if (!g || tgPhoto >= g.length - 1) return;
        tgPhoto++;
        renderLightbox();
    };

    window.saveKet = function (blockId, val) {
        fetch('/temuan-gerai/block/' + blockId, {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': tgCsrf, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ keterangan: val })
        });
    };

    window.hapusFoto = function (photoId) {
        showConfirm('Hapus foto ini?', function () {
            fetch('/temuan-gerai/photo/' + photoId, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': tgCsrf, 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function (r) { return r.json(); }).then(function () { location.reload(); });
        });
    };

    window.hapusBlock = function (blockId) {
        showConfirm('Hapus blok ini beserta semua fotonya?', function () {
            fetch('/temuan-gerai/block/' + blockId, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': tgCsrf, 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function (r) { return r.json(); }).then(function () { location.reload(); });
        });
    };

    function exitEditState(card, editBtn, delBtn, blockId) {
        card.querySelectorAll('.tg-photo-del').forEach(function (d) {
            d.classList.add('hidden');
            d.classList.remove('flex');
        });
        editBtn.textContent = 'Edit';
        editBtn.className = EDIT_BTN_IDLE;
        delBtn.innerHTML = '&#10005;';
        delBtn.setAttribute('aria-label', 'Hapus blok');
        delBtn.className = DEL_BTN_IDLE;
        delBtn.onclick = function () { window.hapusBlock(parseInt(blockId, 10)); };
        card.dataset.editing = '0';
    }

    function cancelEditBlock(card, editBtn, delBtn) {
        var blockId = card.id.replace('block-', '');
        var textEl = card.querySelector('.tg-ket-text');
        var inputEl = card.querySelector('.tg-ket-input');

        inputEl.value = tgOrigKet[blockId] || '';
        textEl.classList.remove('hidden');
        inputEl.classList.add('hidden');
        exitEditState(card, editBtn, delBtn, blockId);
    }

    window.toggleEditBlock = function (btn) {
        var card = btn.closest('[id^="block-"]');
        var editing = card.dataset.editing === '1';
        var blockId = card.id.replace('block-', '');

        var textEl = card.querySelector('.tg-ket-text');
        var inputEl = card.querySelector('.tg-ket-input');
        var delBtn = card.querySelector('.tg-del-btn');

        if (!editing) {
            tgOrigKet[blockId] = inputEl.value;
            card.dataset.editing = '1';
            textEl.classList.add('hidden');
            inputEl.classList.remove('hidden');
            inputEl.focus();
            card.querySelectorAll('.tg-photo-del').forEach(function (d) {
                d.classList.remove('hidden');
                d.classList.add('flex');
            });
            btn.textContent = 'Selesai';
            btn.className = EDIT_BTN_ACTIVE;
            delBtn.textContent = 'Batal';
            delBtn.setAttribute('aria-label', 'Batal edit');
            delBtn.className = DEL_BTN_CANCEL;
            delBtn.onclick = function () { cancelEditBlock(card, btn, delBtn); };
        } else {
            window.saveKet(blockId, inputEl.value);
            textEl.textContent = inputEl.value || '';
            textEl.classList.remove('hidden');
            inputEl.classList.add('hidden');
            exitEditState(card, btn, delBtn, blockId);
        }
    };

    document.addEventListener('keydown', function (e) {
        var lb = document.getElementById('tgLightbox');
        if (!lb || lb.classList.contains('hidden')) return;
        if (e.key === 'Escape') window.closeLightbox();
        if (e.key === 'ArrowLeft') window.prevPhoto();
        if (e.key === 'ArrowRight') window.nextPhoto();
    });
})();
