(function () {
    'use strict';

    var dataEl = document.getElementById('temuanGeraiModalData');
    if (!dataEl) {
        return;
    }

    var pageData = JSON.parse(dataEl.textContent || '{}');
    var tgType = pageData.tgType;
    var tgReportId = pageData.tgReportId;
    var tgLoaded = false;
    var tgTimers = {};

    function tgCsrf() {
        return window.MARS ? window.MARS.csrfToken() : '';
    }

    function tgFetch(url, options) {
        options = options || {};
        options.headers = Object.assign({ 'X-CSRF-TOKEN': tgCsrf(), 'Accept': 'application/json' }, options.headers || {});
        return fetch(url, options);
    }

    function tgSendKeterangan(id, value) {
        var statusEl = document.querySelector('#tgBlocks [data-block-id="' + id + '"] .tg-status');
        if (statusEl) {
            statusEl.textContent = 'Menyimpan...';
            statusEl.className = 'tg-status text-[10px] text-amber-600';
        }
        var fd = new URLSearchParams();
        fd.append('keterangan', value);
        fd.append('_token', tgCsrf());
        tgFetch('/temuan-gerai/block/' + id, { method: 'PATCH', body: fd, keepalive: true })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data && data.deleted) {
                    var div = document.querySelector('#tgBlocks [data-block-id="' + id + '"]');
                    if (div) div.remove();
                    return;
                }
                if (statusEl) {
                    statusEl.textContent = 'Tersimpan';
                    statusEl.className = 'tg-status text-[10px] text-green-600';
                    setTimeout(function () {
                        if (statusEl.textContent === 'Tersimpan') statusEl.textContent = '';
                    }, 1500);
                }
            })
            .catch(function () {
                if (statusEl) {
                    statusEl.textContent = 'Gagal simpan';
                    statusEl.className = 'tg-status text-[10px] text-red-600';
                }
            });
    }

    function tgSaveKeterangan(id, value, immediate) {
        if (immediate) {
            if (tgTimers[id]) { clearTimeout(tgTimers[id]); delete tgTimers[id]; }
            tgSendKeterangan(id, value);
            return;
        }
        if (tgTimers[id]) clearTimeout(tgTimers[id]);
        tgTimers[id] = setTimeout(function () {
            delete tgTimers[id];
            tgSendKeterangan(id, value);
        }, 500);
    }

    function tgFlushKeterangan() {
        document.querySelectorAll('#tgBlocks [data-block-id]').forEach(function (div) {
            var id = div.dataset.blockId;
            if (tgTimers[id]) { clearTimeout(tgTimers[id]); delete tgTimers[id]; }
            var ta = div.querySelector('textarea');
            if (ta) tgSendKeterangan(id, ta.value);
        });
    }

    function tgFlushKeteranganBeacon() {
        if (!navigator.sendBeacon) { tgFlushKeterangan(); return; }
        document.querySelectorAll('#tgBlocks [data-block-id]').forEach(function (div) {
            var ta = div.querySelector('textarea');
            if (!ta) return;
            var id = div.dataset.blockId;
            if (tgTimers[id]) { clearTimeout(tgTimers[id]); delete tgTimers[id]; }
            var fd = new FormData();
            fd.append('keterangan', ta.value);
            fd.append('_token', tgCsrf());
            fd.append('_method', 'PATCH');
            navigator.sendBeacon('/temuan-gerai/block/' + id, fd);
        });
    }

    function tgOpenLightbox(tile) {
        var img = tile.querySelector('img');
        if (!img) return;
        var overlay = document.createElement('div');
        overlay.className = 'fixed inset-0 z-50 bg-black/90 flex items-center justify-center';
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.setAttribute('aria-label', 'Preview foto temuan gerai');
        overlay.onclick = function () { overlay.remove(); };
        var photo = document.createElement('img');
        photo.src = img.src;
        photo.alt = 'Foto temuan gerai';
        photo.className = 'max-w-[92vw] max-h-[88vh] object-contain rounded-lg shadow-2xl bg-gray-900';
        photo.onclick = function (e) { e.stopPropagation(); };
        var close = document.createElement('button');
        close.type = 'button';
        close.innerHTML = '&times;';
        close.setAttribute('aria-label', 'Tutup preview foto');
        close.className = 'absolute top-4 right-4 w-10 h-10 flex items-center justify-center text-white text-2xl leading-none rounded-full bg-white/15 cursor-pointer';
        close.onclick = function (e) { e.stopPropagation(); overlay.remove(); };
        overlay.append(photo, close);
        document.body.appendChild(overlay);
    }

    function tgDeletePhoto(tile) {
        var id = tile.dataset.photoId;
        showConfirm('Hapus foto ini?', function () {
            tgFetch('/temuan-gerai/photo/' + id, { method: 'DELETE' }).then(function () { tile.remove(); });
        });
    }

    function tgPhotoTile(id, url) {
        var tile = document.createElement('div');
        tile.className = 'relative rounded-xl overflow-hidden bg-white shrink-0 w-20 h-20 border border-gray-200 group';
        tile.dataset.photoId = id;
        var img = document.createElement('img');
        img.src = url;
        img.alt = 'Foto temuan gerai';
        img.className = 'w-full h-full object-cover cursor-zoom-in';
        img.loading = 'lazy';
        img.onclick = function () { tgOpenLightbox(tile); };
        var x = document.createElement('button');
        x.type = 'button';
        x.setAttribute('aria-label', 'Hapus foto');
        x.className = 'absolute top-1 right-1 w-[18px] h-[18px] rounded-full bg-black/50 text-white text-[11px] leading-none opacity-0 group-hover:opacity-100 flex items-center justify-center cursor-pointer transition-opacity';
        x.innerHTML = '&times;';
        x.onclick = function () { tgDeletePhoto(tile); };
        tile.append(img, x);
        return tile;
    }

    function tgCompress(file) {
        return new Promise(function (resolve) {
            var reader = new FileReader();
            reader.onload = function (e) {
                var img = new Image();
                img.onload = function () {
                    var maxDim = 800, w = img.width, h = img.height;
                    if (w > maxDim || h > maxDim) {
                        if (w > h) { h = h * maxDim / w; w = maxDim; }
                        else { w = w * maxDim / h; h = maxDim; }
                    }
                    var canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    canvas.getContext('2d').drawImage(img, 0, 0, w, h);
                    canvas.toBlob(function (blob) {
                        resolve(blob ? new File([blob], 'foto.jpg', { type: 'image/jpeg' }) : file);
                    }, 'image/jpeg', 0.6);
                };
                img.src = e.target.result;
            };
            reader.readAsDataURL(file);
        });
    }

    function tgEnsureBlock(blockId) {
        if (blockId && document.querySelector('#tgBlocks [data-block-id="' + blockId + '"]')) {
            return Promise.resolve(blockId);
        }
        return tgFetch('/temuan-gerai/' + tgType + '/' + tgReportId + '/block', { method: 'POST' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                tgRenderBlock({ id: data.id, keterangan: '', photos: [] });
                return data.id;
            });
    }

    function tgUploadPhoto(label, input, blockId) {
        var file = input.files[0];
        if (!file) return;
        label.classList.add('opacity-50');
        var originalContainer = label.parentNode;
        tgCompress(file).then(function (compressed) {
            return tgEnsureBlock(blockId).then(function (id) {
                var fd = new FormData();
                fd.append('foto', compressed);
                fd.append('block_id', id);
                return tgFetch('/temuan-gerai/' + tgType + '/' + tgReportId + '/photo', { method: 'POST', body: fd })
                    .then(function (r) { return r.json(); });
            });
        }).then(function (data) {
            input.value = '';
            if (!data || !data.id) throw new Error('upload failed');
            var blockDiv = document.querySelector('#tgBlocks [data-block-id="' + data.block_id + '"]');
            var photos = (blockDiv && blockDiv.querySelector('.tg-photos')) || originalContainer;
            var tile = tgPhotoTile(data.id, data.url);
            if (photos && photos.contains(label)) photos.insertBefore(tile, label);
            else if (photos) photos.appendChild(tile);
            if (label.parentNode) label.classList.remove('opacity-50');
        }).catch(function () {
            input.value = '';
            if (label.parentNode) label.classList.remove('opacity-50');
            showAlert('Gagal mengunggah foto.');
        });
    }

    function tgAddPhotoTile(blockId) {
        var label = document.createElement('label');
        label.className = 'w-20 h-20 rounded-xl bg-white border-2 border-dashed border-blue-300 flex items-center justify-center cursor-pointer hover:bg-blue-50 shrink-0 transition-colors';
        label.setAttribute('aria-label', 'Tambah foto');
        label.innerHTML = '<svg class="w-6 h-6 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>';
        var input = document.createElement('input');
        input.type = 'file';
        input.accept = 'image/*';
        input.className = 'hidden';
        input.onchange = function () { tgUploadPhoto(label, input, blockId); };
        label.appendChild(input);
        return label;
    }

    function tgDeleteBlock(div) {
        var id = div.dataset.blockId;
        showConfirm('Hapus blok ini beserta semua fotonya?', function () {
            if (tgTimers[id]) { clearTimeout(tgTimers[id]); delete tgTimers[id]; }
            tgFetch('/temuan-gerai/block/' + id, { method: 'DELETE' }).then(function () { div.remove(); });
        });
    }

    function tgRenderBlock(block) {
        var container = document.getElementById('tgBlocks');
        var div = document.createElement('div');
        div.className = 'bg-gray-50 rounded-xl p-4 border border-gray-100';
        div.dataset.blockId = block.id;

        var taId = 'tgKet-' + block.id;
        var header = document.createElement('div');
        header.className = 'flex items-center justify-between mb-2';
        var label = document.createElement('label');
        label.htmlFor = taId;
        label.className = 'text-[11px] font-semibold text-gray-500 uppercase tracking-wide';
        label.textContent = 'Keterangan';
        var right = document.createElement('div');
        right.className = 'flex items-center gap-2';
        var status = document.createElement('span');
        status.className = 'tg-status text-[10px] text-green-600';
        var del = document.createElement('button');
        del.type = 'button';
        del.className = 'text-[10px] font-medium text-red-500 hover:text-red-700 cursor-pointer px-1.5 py-0.5 rounded hover:bg-red-50 transition-colors';
        del.textContent = 'Hapus';
        del.onclick = function () { tgDeleteBlock(div); };
        right.append(status, del);
        header.append(label, right);

        var ta = document.createElement('textarea');
        ta.id = taId;
        ta.rows = 1;
        ta.className = 'w-full px-3 py-2.5 border border-gray-200 rounded-lg text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-none overflow-hidden placeholder:text-gray-400';
        ta.placeholder = 'Tulis keterangan kondisi temuan gerai...';
        ta.value = block.keterangan || '';
        ta.oninput = function () {
            ta.style.height = 'auto';
            ta.style.height = ta.scrollHeight + 'px';
            tgSaveKeterangan(block.id, ta.value);
        };
        ta.onblur = function () { tgSaveKeterangan(block.id, ta.value, true); };

        var photos = document.createElement('div');
        photos.className = 'flex flex-wrap gap-2 mt-3 tg-photos';
        (block.photos || []).forEach(function (p) { photos.appendChild(tgPhotoTile(p.id, p.url)); });
        photos.appendChild(tgAddPhotoTile(block.id));

        div.append(header, ta, photos);
        container.appendChild(div);
        ta.style.height = 'auto';
        ta.style.height = ta.scrollHeight + 'px';
    }

    window.tgAddBlock = function () {
        tgFetch('/temuan-gerai/' + tgType + '/' + tgReportId + '/block', { method: 'POST' })
            .then(function (r) { return r.json(); })
            .then(function (data) { tgRenderBlock({ id: data.id, keterangan: '', photos: [] }); });
    };

    function tgLoad() {
        tgFetch('/temuan-gerai/' + tgType + '/' + tgReportId)
            .then(function (r) { return r.json(); })
            .then(function (data) {
                tgLoaded = true;
                var container = document.getElementById('tgBlocks');
                container.innerHTML = '';
                if (!data.blocks || data.blocks.length === 0) {
                    window.tgAddBlock();
                    return;
                }
                data.blocks.forEach(tgRenderBlock);
            });
    }

    window.openTemuanGeraiModal = function () {
        document.getElementById('tgModal').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        if (!tgLoaded) tgLoad();
    };

    window.closeTemuanGeraiModal = function () {
        tgFlushKeterangan();
        document.getElementById('tgModal').classList.add('hidden');
        document.body.style.overflow = '';
    };

    window.addEventListener('beforeunload', tgFlushKeteranganBeacon);
})();
