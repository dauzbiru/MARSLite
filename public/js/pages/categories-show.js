(function () {
    var dataEl = document.getElementById('categoryShowData');
    var pageData = {};
    if (dataEl) {
        try {
            pageData = JSON.parse(dataEl.textContent || '{}');
        } catch (_) {
            pageData = {};
        }
    }

    var categoryId = pageData.categoryId;
    var itemData = pageData.items || [];
    var editOpsiItemId = null;
    var editOpsiSortable = null;
    var esc = function (s) {
        return window.MARS.escapeHtml(s);
    };

    var sortableEl = document.getElementById('sortable-items');
    if (sortableEl && typeof Sortable !== 'undefined') {
        new Sortable(sortableEl, {
            handle: '.drag-handle',
            animation: 200,
            easing: 'cubic-bezier(0.25, 0.46, 0.45, 0.94)',
            ghostClass: 'opacity-50',
            dragClass: 'shadow-lg',
            onEnd: function () {
                var items = [];
                document.querySelectorAll('#sortable-items [data-item-id]').forEach(function (el) {
                    items.push(el.dataset.itemId);
                });

                var formData = new FormData();
                formData.append('_method', 'PUT');
                items.forEach(function (id) {
                    formData.append('items[]', id);
                });

                fetch('/categories/' + categoryId + '/items/reorder', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': window.MARS.csrfToken() },
                    body: formData
                }).then(function () {
                    document.querySelectorAll('#sortable-items [data-item-id]').forEach(function (el, i) {
                        el.querySelector('.item-number').textContent = (i + 1) + '.';
                    });
                });
            }
        });
    }

    window.deleteItem = function (id, name) {
        showConfirm('Hapus item ' + name + '?', function () {
            var form = document.getElementById('deleteForm');
            form.action = '/items/' + id;
            form.submit();
        });
    };

    window.openModal = function () {
        window.MARS.openModal('itemModal');
    };

    window.closeModal = function () {
        window.MARS.closeModal('itemModal');
    };

    window.openBobotModal = function () {
        window.MARS.openModal('bobotModal');
    };

    window.closeBobotModal = function () {
        window.MARS.closeModal('bobotModal');
    };

    function opsiActionsMarkup() {
        return '<button type="button" onclick="editInlineOpsi(this)" class="text-blue-600 hover:text-blue-800 cursor-pointer p-0.5">' +
            '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>' +
            '</button>' +
            '<button type="button" onclick="editDeleteOpsi(this)" class="text-red-500 hover:text-red-700 cursor-pointer p-0.5">' +
            '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>' +
            '</button>';
    }

    function renderEditOpsi(criteria) {
        var container = document.getElementById('editOpsiList');
        if (!container) return;
        container.innerHTML = '';
        if (!criteria || criteria.length === 0) {
            container.innerHTML = '<p class="text-xs text-gray-400 italic">Belum ada opsi.</p>';
            return;
        }
        criteria.forEach(function (c, i) {
            var row = document.createElement('div');
            row.className = 'flex items-center justify-between gap-2 py-1';
            row.dataset.cid = c.id;
            row.innerHTML =
                '<div class="flex items-center gap-2 flex-1 min-w-0">' +
                    '<span class="drag-handle cursor-grab text-gray-300 hover:text-gray-500 shrink-0">' +
                        '<svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 6h2v2H8V6zm6 0h2v2h-2V6zM8 11h2v2H8v-2zm6 0h2v2h-2v-2zm-6 5h2v2H8v-2zm6 0h2v2h-2v-2z"/></svg>' +
                    '</span>' +
                    '<span class="text-xs text-gray-400 w-4 shrink-0">' + (i + 1) + '.</span>' +
                    '<span class="text-sm text-gray-700 truncate">' + esc(c.description) + '</span>' +
                '</div>' +
                '<div class="flex gap-1 shrink-0">' + opsiActionsMarkup() + '</div>';
            container.appendChild(row);
        });
        if (editOpsiSortable) editOpsiSortable.destroy();
        if (typeof Sortable !== 'undefined') {
            editOpsiSortable = new Sortable(container, {
                handle: '.drag-handle',
                animation: 150,
                onEnd: function () {
                    var ids = [];
                    container.querySelectorAll('[data-cid]').forEach(function (el) {
                        ids.push(el.dataset.cid);
                    });
                    ids.forEach(function (id, idx) {
                        var row = container.querySelector('[data-cid="' + id + '"]');
                        if (row) row.querySelector('.w-4').textContent = (idx + 1) + '.';
                    });
                    var formData = new FormData();
                    formData.append('_method', 'PUT');
                    ids.forEach(function (id) {
                        formData.append('items[]', id);
                    });
                    fetch('/items/' + editOpsiItemId + '/criteria/reorder', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': window.MARS.csrfToken() },
                        body: formData
                    });
                }
            });
        }
    }

    window.openEditItemModal = function (id) {
        var i = itemData.find(function (x) { return x.id === id; });
        if (!i) return;
        editOpsiItemId = id;
        document.getElementById('editItemForm').action = '/items/' + id;
        document.getElementById('edit_item_name').value = i.name;
        document.getElementById('edit_item_bobot').value = i.bobot;
        renderEditOpsi(i.criteria);
        window.MARS.openModal('editItemModal');
    };

    window.closeEditItemModal = function () {
        window.MARS.closeModal('editItemModal');
        window.editCancelOpsi();
    };

    window.editInlineOpsi = function (btn) {
        var row = btn.closest('[data-cid]');
        var span = row.querySelector('.truncate');
        var currentVal = span.textContent;
        span.textContent = '';
        var inp = document.createElement('input');
        inp.type = 'text';
        inp.value = currentVal;
        inp.className = 'w-full px-2 py-1 border border-gray-300 rounded text-sm focus:outline-none focus:ring-2 focus:ring-blue-500';
        span.appendChild(inp);
        inp.focus();
        var actionsDiv = row.querySelector('.flex.gap-1');
        actionsDiv.innerHTML =
            '<button type="button" onclick="editSaveInlineOpsi(this)" class="cursor-pointer text-xs font-medium px-2 py-0.5 rounded bg-blue-600 text-white hover:bg-blue-700">Simpan</button>' +
            '<button type="button" onclick="editCancelInlineOpsi(this)" class="text-gray-500 hover:text-gray-700 cursor-pointer text-xs font-medium px-1">Batal</button>';
    };

    window.editSaveInlineOpsi = function (btn) {
        var row = btn.closest('[data-cid]');
        var cid = row.dataset.cid;
        var input = row.querySelector('input');
        var val = input.value.trim();
        if (!val) return;

        var formData = new FormData();
        formData.append('_method', 'PUT');
        formData.append('description', val);

        fetch('/items/' + editOpsiItemId + '/criteria/' + cid, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': window.MARS.csrfToken(), 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        }).then(function (r) { return r.json(); }).then(function (resp) {
            if (resp.success) {
                row.querySelector('.truncate').textContent = val;
                row.querySelector('.flex.gap-1').innerHTML = opsiActionsMarkup();
                var item = itemData.find(function (x) { return x.id === editOpsiItemId; });
                if (item) {
                    var c = item.criteria.find(function (x) { return x.id == cid; });
                    if (c) c.description = val;
                }
            }
        });
    };

    window.editCancelInlineOpsi = function (btn) {
        var row = btn.closest('[data-cid]');
        var cid = row.dataset.cid;
        var item = itemData.find(function (x) { return x.id === editOpsiItemId; });
        var c = item ? item.criteria.find(function (x) { return x.id == cid; }) : null;
        var original = c ? c.description : '';
        row.querySelector('.truncate').textContent = original;
        row.querySelector('.flex.gap-1').innerHTML = opsiActionsMarkup();
    };

    window.editDeleteOpsi = function (btn) {
        var row = btn.closest('[data-cid]');
        var cid = row.dataset.cid;
        showConfirm('Hapus opsi ini?', function () {
            var formData = new FormData();
            formData.append('_method', 'DELETE');

            fetch('/items/' + editOpsiItemId + '/criteria/' + cid, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': window.MARS.csrfToken(), 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            }).then(function (r) { return r.json(); }).then(function (resp) {
                if (resp.success) {
                    row.remove();
                    var item = itemData.find(function (x) { return x.id === editOpsiItemId; });
                    if (item) {
                        item.criteria = item.criteria.filter(function (x) { return x.id != cid; });
                    }
                    var container = document.getElementById('editOpsiList');
                    if (container && !container.children.length) {
                        container.innerHTML = '<p class="text-xs text-gray-400 italic">Belum ada opsi.</p>';
                    }
                }
            });
        });
    };

    window.editAddOpsi = function () {
        document.getElementById('editInlineAdd').classList.remove('hidden');
        document.getElementById('edit_opsi_input').focus();
    };

    window.editCancelOpsi = function () {
        var inline = document.getElementById('editInlineAdd');
        var input = document.getElementById('edit_opsi_input');
        if (inline) inline.classList.add('hidden');
        if (input) input.value = '';
    };

    window.editSaveOpsi = function () {
        var input = document.getElementById('edit_opsi_input');
        var val = input.value.trim();
        if (!val) return;

        var formData = new FormData();
        formData.append('description', val);

        fetch('/items/' + editOpsiItemId + '/criteria', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': window.MARS.csrfToken(), 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        }).then(function (r) { return r.json(); }).then(function (resp) {
            if (resp.success && resp.criterion) {
                var item = itemData.find(function (x) { return x.id === editOpsiItemId; });
                if (item) {
                    item.criteria.push({ id: resp.criterion.id, description: resp.criterion.description });
                }
                renderEditOpsi(item ? item.criteria : []);
                input.value = '';
                window.editCancelOpsi();
            }
        });
    };
})();
