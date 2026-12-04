/**
 * Halaman Manajemen User (/user)
 * Mengelola modal tambah/edit user, matriks hak akses per-user, dan pencarian user.
 */
(function () {
    'use strict';

    var config = window.MARS_USER_INDEX_CONFIG || {};
    var userData = config.userData || [];
    var userRoleActionDefaults = config.roleActionDefaults || {};
    var userResolvedActionsById = config.resolvedActionsById || {};

    function syncModalPermRow(row) {
        if (!row) return;
        var toggle = row.querySelector('[data-perm-toggle]');
        var btnsBox = row.querySelector('[data-modal-perm-buttons]');
        if (!toggle) return;

        if (toggle.checked) {
            if (btnsBox) btnsBox.classList.remove('hidden');
        } else {
            if (btnsBox) {
                btnsBox.classList.add('hidden');
                btnsBox.querySelectorAll('[data-perm-action]').forEach(function (cb) {
                    cb.checked = false;
                });
            }
        }
    }

    function setModalPermRow(row, actionsList) {
        if (!row) return;
        var list = Array.isArray(actionsList) ? actionsList : [];
        var toggle = row.querySelector('[data-perm-toggle]');
        if (!toggle) return;

        toggle.checked = list.indexOf('view') !== -1;
        row.querySelectorAll('[data-perm-action]').forEach(function (cb) {
            var act = cb.getAttribute('data-perm-action');
            cb.checked = toggle.checked && list.indexOf(act) !== -1;
        });
        syncModalPermRow(row);
    }

    function onUserModalPermModeChange(prefix) {
        var radioCustom = document.getElementById(prefix + 'PermModeCustom');
        var panel = document.getElementById(prefix + 'PermCustomPanel');
        if (!panel) return;
        if (radioCustom && radioCustom.checked) {
            panel.classList.remove('hidden');
        } else {
            panel.classList.add('hidden');
        }
    }

    function populateModalPerms(prefix, role, customActionsMap) {
        var wrapper = document.getElementById(prefix + 'PermWrapper');
        if (!wrapper) return;

        var superNotice = document.getElementById(prefix + 'SuperadminNotice');
        var nonSuperControls = document.getElementById(prefix + 'NonSuperadminControls');
        if (role === 'superadmin') {
            if (superNotice) superNotice.classList.remove('hidden');
            if (nonSuperControls) nonSuperControls.classList.add('hidden');
            return;
        }

        if (superNotice) superNotice.classList.add('hidden');
        if (nonSuperControls) nonSuperControls.classList.remove('hidden');

        var hasCustom = customActionsMap && typeof customActionsMap === 'object' && Object.keys(customActionsMap).length > 0;
        var defaults = userRoleActionDefaults[role] || {};
        var source = hasCustom ? customActionsMap : defaults;

        wrapper.querySelectorAll('[data-modal-perm-row]').forEach(function (row) {
            var modKey = row.getAttribute('data-modal-perm-row');
            setModalPermRow(row, source[modKey] || defaults[modKey] || []);
        });

        onUserModalPermModeChange(prefix);
    }

    function onUserModalRoleChange(prefix, role) {
        populateModalPerms(prefix, role, null);
    }

    function openCreateModal() {
        var roleSelect = document.getElementById('create_role');
        var radioDefault = document.getElementById('createPermModeDefault');
        if (radioDefault) radioDefault.checked = true;
        populateModalPerms('create', roleSelect ? roleSelect.value : 'admin', null);
        var modal = document.getElementById('createModal');
        if (modal) modal.classList.remove('hidden');
    }

    function closeCreateModal() {
        var modal = document.getElementById('createModal');
        if (modal) modal.classList.add('hidden');
    }

    function openEditModal(id, name, username, role, permissions) {
        var form = document.getElementById('editForm');
        if (form) form.action = '/user/' + id;
        var nameInput = document.getElementById('editName');
        if (nameInput) nameInput.value = name;
        var userInput = document.getElementById('editUsername');
        if (userInput) userInput.value = username;
        var roleSelect = document.getElementById('editRoleSelect');
        if (roleSelect) roleSelect.value = role;

        var hasCustom = permissions && typeof permissions === 'object' && Object.keys(permissions).length > 0;
        var radioDefault = document.getElementById('editPermModeDefault');
        var radioCustom = document.getElementById('editPermModeCustom');
        if (hasCustom) {
            if (radioCustom) radioCustom.checked = true;
        } else {
            if (radioDefault) radioDefault.checked = true;
        }
        var resolvedActions = userResolvedActionsById[id] || null;
        populateModalPerms('edit', role, hasCustom ? resolvedActions : null);
        var modal = document.getElementById('editModal');
        if (modal) modal.classList.remove('hidden');
    }

    function closeEditModal() {
        var modal = document.getElementById('editModal');
        if (modal) modal.classList.add('hidden');
    }

    function filterUser(q) {
        q = (q || '').toLowerCase();
        document.querySelectorAll('#userTableBody tr').forEach(function (row) {
            var text = row.textContent.toLowerCase();
            row.style.display = text.includes(q) ? '' : 'none';
        });
        var list = document.getElementById('userSuggest');
        if (!list) return;
        list.innerHTML = '';
        if (!q) {
            list.classList.add('hidden');
            return;
        }
        var matches = userData.filter(function (u) {
            return u.name.toLowerCase().includes(q) || u.username.toLowerCase().includes(q);
        }).slice(0, 8);
        if (matches.length === 0) {
            list.classList.add('hidden');
            return;
        }
        matches.forEach(function (u) {
            var li = document.createElement('li');
            li.className = 'px-3 py-2 cursor-pointer hover:bg-blue-50 text-sm';
            var liName = document.createElement('span');
            liName.className = 'font-medium text-gray-800';
            liName.textContent = u.name;
            var liUser = document.createElement('span');
            liUser.className = 'text-gray-500';
            liUser.textContent = ' - ' + u.username;
            li.appendChild(liName);
            li.appendChild(liUser);
            li.addEventListener('mousedown', function (e) {
                e.preventDefault();
                var searchInput = document.getElementById('searchUser');
                if (searchInput) searchInput.value = u.name;
                list.classList.add('hidden');
                filterUser(u.name);
            });
            list.appendChild(li);
        });
        var searchInput = document.getElementById('searchUser');
        var btn = searchInput && searchInput.parentElement ? searchInput.parentElement.querySelector('button') : null;
        if (btn && typeof window.positionSuggest === 'function') {
            window.positionSuggest(btn, 'userSuggest');
        }
        list.classList.remove('hidden');
    }

    window.syncModalPermRow = syncModalPermRow;
    window.setModalPermRow = setModalPermRow;
    window.populateModalPerms = populateModalPerms;
    window.onUserModalRoleChange = onUserModalRoleChange;
    window.onUserModalPermModeChange = onUserModalPermModeChange;
    window.openCreateModal = openCreateModal;
    window.closeCreateModal = closeCreateModal;
    window.openEditModal = openEditModal;
    window.closeEditModal = closeEditModal;
    window.filterUser = filterUser;

    var searchUserInput = document.getElementById('searchUser');
    if (searchUserInput) {
        searchUserInput.addEventListener('blur', function () {
            setTimeout(function () {
                var list = document.getElementById('userSuggest');
                if (list) list.classList.add('hidden');
            }, 200);
        });
    }
})();
