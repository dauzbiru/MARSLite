(function () {
    const root = document.querySelector('[data-criteria-embed]');
    if (!root) return;

    const itemId = root.dataset.itemId;
    const dataEl = document.getElementById('criteriaData');
    const criteriaData = dataEl ? JSON.parse(dataEl.textContent || '[]') : [];
    const sortableEl = document.getElementById('sortable-criteria');

    if (sortableEl && typeof Sortable !== 'undefined') {
        new Sortable(sortableEl, {
            handle: '.drag-handle',
            animation: 200,
            easing: 'cubic-bezier(0.25, 0.46, 0.45, 0.94)',
            ghostClass: 'opacity-50',
            dragClass: 'shadow-lg',
            onEnd: function () {
                const formData = new FormData();
                formData.append('_method', 'PUT');
                document.querySelectorAll('#sortable-criteria [data-criterion-id]').forEach(function (el) {
                    formData.append('items[]', el.dataset.criterionId);
                });

                fetch('/items/' + itemId + '/criteria/reorder', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': window.MARS.csrfToken() },
                    body: formData
                }).then(function () {
                    document.querySelectorAll('#sortable-criteria [data-criterion-id]').forEach(function (el, i) {
                        el.querySelector('.criterion-number').textContent = (i + 1) + '.';
                    });
                });
            }
        });
    }

    window.deleteCriterion = function (id) {
        showConfirm('Hapus opsi ini?', function () {
            const form = document.getElementById('deleteCriterionForm');
            form.action = '/items/' + itemId + '/criteria/' + id;
            form.submit();
        });
    };

    window.showInlineAdd = function () {
        document.getElementById('inlineAddWrapper').classList.remove('hidden');
        document.getElementById('inlineAddInput').focus();
    };

    window.cancelInlineOpsi = function () {
        document.getElementById('inlineAddWrapper').classList.add('hidden');
        document.getElementById('inlineAddInput').value = '';
    };

    window.saveInlineOpsi = function () {
        const input = document.getElementById('inlineAddInput');
        const desc = input.value.trim();
        if (!desc) return;

        const formData = new FormData();
        formData.append('description', desc);

        fetch('/items/' + itemId + '/criteria', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': window.MARS.csrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: formData
        })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.success && data.criterion) {
                    const id = data.criterion.id;
                    const description = data.criterion.description;
                    let list = document.getElementById('sortable-criteria');
                    const empty = document.getElementById('empty-state');
                    if (empty) empty.classList.add('hidden');

                    const num = (list ? list.children.length : 0) + 1;
                    const div = document.createElement('div');
                    div.className = 'bg-white rounded-lg shadow-sm border border-gray-200 p-3';
                    div.dataset.criterionId = id;
                    div.innerHTML = '<div class="flex items-center justify-between gap-2">' +
                        '<div class="flex items-center gap-3 flex-1 min-w-0">' +
                            '<span class="drag-handle cursor-grab text-gray-300 hover:text-gray-500 shrink-0">' +
                                '<svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M8 6h2v2H8V6zm6 0h2v2h-2V6zM8 11h2v2H8v-2zm6 0h2v2h-2v-2zm-6 5h2v2H8v-2zm6 0h2v2h-2v-2z"/></svg>' +
                            '</span>' +
                            '<span class="criterion-number text-xs text-gray-400 w-5 shrink-0">' + num + '.</span>' +
                            '<span class="text-sm text-gray-700 truncate">' + window.MARS.escapeHtml(description) + '</span>' +
                        '</div>' +
                        '<div class="flex gap-1 shrink-0">' +
                            '<button type="button" onclick="openEditModal(' + id + ')" class="mars-icon-action cursor-pointer btn-amber" aria-label="Edit opsi">' +
                                '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>' +
                            '</button>' +
                            '<button type="button" onclick="deleteCriterion(' + id + ')" class="mars-icon-action cursor-pointer btn-red" aria-label="Hapus opsi">' +
                                '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>' +
                            '</button>' +
                        '</div>' +
                    '</div>';

                    if (!list) {
                        const container = document.createElement('div');
                        container.id = 'sortable-criteria';
                        container.className = 'space-y-2';
                        const wrapper = document.getElementById('inlineAddWrapper');
                        wrapper.parentNode.insertBefore(container, wrapper);
                        list = container;
                    }
                    list.appendChild(div);

                    criteriaData.push({ id: id, description: description });
                    window.cancelInlineOpsi();
                }
            })
            .catch(function () { showAlert('Gagal menyimpan opsi.'); });
    };

    let editItemId = 0;
    window.openEditModal = function (id) {
        const c = criteriaData.find(function (x) { return x.id === id; });
        if (!c) return;
        editItemId = id;
        document.getElementById('edit_description').value = c.description;
        window.MARS.openModal('editModal');
    };

    window.closeEditModal = function () {
        window.MARS.closeModal('editModal');
    };

    window.saveEditOpsi = function () {
        const desc = document.getElementById('edit_description').value.trim();
        if (!desc) return;
        const btn = document.getElementById('editSaveBtn');
        btn.disabled = true;

        const formData = new FormData();
        formData.append('_method', 'PUT');
        formData.append('description', desc);

        fetch('/items/' + itemId + '/criteria/' + editItemId, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': window.MARS.csrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: formData
        })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.success && data.criterion) {
                    const row = document.querySelector('[data-criterion-id="' + data.criterion.id + '"]');
                    if (row) row.querySelector('.truncate').textContent = data.criterion.description;
                    const c = criteriaData.find(function (x) { return x.id === data.criterion.id; });
                    if (c) c.description = data.criterion.description;
                    window.closeEditModal();
                }
                btn.disabled = false;
            })
            .catch(function () { btn.disabled = false; showAlert('Gagal menyimpan.'); });
    };
})();
