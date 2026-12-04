/**
 * Halaman Hak Akses & Role (/hak-akses)
 * Mengelola tab Role vs User, filter modul/pencarian, toggle hak akses, dan modal role custom.
 */
(function () {
    'use strict';

    var config = window.MARS_ROLE_ACCESS_CONFIG || {};
    var settingsRoleActionPermissions = config.roleActionPermissions || {};
    var settingsUsersPermData = config.usersPermData || {};
    var activeRolePermTab = config.activeRoleKey || 'admin';
    var activeGroupFilter = 'all';

    function openCreateRoleModal() {
        var modal = document.getElementById('createRoleModal');
        if (modal) modal.classList.remove('hidden');
        var input = document.getElementById('role_name');
        if (input) setTimeout(function () { input.focus(); }, 50);
    }

    function closeCreateRoleModal() {
        var modal = document.getElementById('createRoleModal');
        if (modal) modal.classList.add('hidden');
    }

    function confirmDeleteCustomRole(roleKey, roleLabel) {
        if (typeof window.showConfirm === 'function') {
            window.showConfirm('Hapus role "' + roleLabel + '"?', function () {
                var form = document.getElementById('deleteCustomRoleForm');
                if (!form) return;
                form.action = '/hak-akses/roles/' + encodeURIComponent(roleKey);
                form.submit();
            });
        }
    }

    function switchPermTab(tab) {
        var roleBtn = document.getElementById('permTabBtnRole');
        var userBtn = document.getElementById('permTabBtnUser');
        var rolePanel = document.getElementById('permPanelRole');
        var userPanel = document.getElementById('permPanelUser');
        if (!roleBtn || !userBtn || !rolePanel || !userPanel) return;

        if (tab === 'user') {
            userPanel.classList.remove('hidden');
            rolePanel.classList.add('hidden');
            userBtn.className = 'px-3.5 py-1.5 text-xs sm:text-sm font-medium rounded-md transition-colors cursor-pointer bg-white text-gray-900 shadow-sm';
            roleBtn.className = 'px-3.5 py-1.5 text-xs sm:text-sm font-medium rounded-md transition-colors cursor-pointer text-gray-600 hover:text-gray-900';
        } else {
            rolePanel.classList.remove('hidden');
            userPanel.classList.add('hidden');
            roleBtn.className = 'px-3.5 py-1.5 text-xs sm:text-sm font-medium rounded-md transition-colors cursor-pointer bg-white text-gray-900 shadow-sm';
            userBtn.className = 'px-3.5 py-1.5 text-xs sm:text-sm font-medium rounded-md transition-colors cursor-pointer text-gray-600 hover:text-gray-900';
        }
    }

    function selectRolePermTab(roleKey) {
        activeRolePermTab = roleKey;
        var activeInput = document.getElementById('activeRoleHiddenInput');
        if (activeInput) activeInput.value = roleKey;

        document.querySelectorAll('[data-role-tab]').forEach(function (btn) {
            var isTarget = btn.getAttribute('data-role-tab') === roleKey;
            btn.className = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium border transition-colors cursor-pointer ' +
                (isTarget ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50');
            var badge = btn.querySelector('span:last-child');
            if (badge) {
                badge.className = 'px-1.5 py-0.2 rounded-full text-[10px] ' +
                    (isTarget ? 'bg-blue-700 text-blue-100' : 'bg-gray-100 text-gray-500');
            }
        });
        document.querySelectorAll('[data-role-panel]').forEach(function (panel) {
            if (panel.getAttribute('data-role-panel') === roleKey) {
                panel.classList.remove('hidden');
            } else {
                panel.classList.add('hidden');
            }
        });
    }

    function applyPermFilters() {
        var searchEl = document.getElementById('permMenuSearch');
        var q = searchEl ? searchEl.value.trim().toLowerCase() : '';

        document.querySelectorAll('[data-perm-group-section]').forEach(function (sec) {
            var gName = sec.getAttribute('data-perm-group-section');
            var groupMatch = (activeGroupFilter === 'all' || activeGroupFilter === gName);
            if (!groupMatch) {
                sec.classList.add('hidden');
                return;
            }
            var visibleCount = 0;
            sec.querySelectorAll('[data-perm-row]').forEach(function (row) {
                var label = row.getAttribute('data-menu-label') || '';
                var rowMatch = !q || label.indexOf(q) !== -1;
                if (rowMatch) {
                    row.classList.remove('hidden');
                    visibleCount++;
                } else {
                    row.classList.add('hidden');
                }
            });
            if (visibleCount > 0) {
                sec.classList.remove('hidden');
            } else {
                sec.classList.add('hidden');
            }
        });
    }

    function filterPermGroup(groupName) {
        activeGroupFilter = groupName;
        document.querySelectorAll('[data-group-filter]').forEach(function (btn) {
            var isActive = btn.getAttribute('data-group-filter') === groupName;
            btn.className = 'px-2.5 py-1 rounded-md text-xs font-medium cursor-pointer ' +
                (isActive ? 'bg-gray-800 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200');
        });
        applyPermFilters();
    }

    function filterPermMenuSearch() {
        applyPermFilters();
    }

    function stylePermButtonPill(checkbox) {
        if (!checkbox) return;
        var label = checkbox.closest('[data-perm-btn-label]');
        if (!label) return;
        if (checkbox.checked) {
            label.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md border text-xs font-medium cursor-pointer select-none transition-colors bg-blue-50 border-blue-300 text-blue-700';
        } else {
            label.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md border text-xs font-medium cursor-pointer select-none transition-colors bg-white border-gray-200 text-gray-500 hover:bg-gray-50';
        }
    }

    function syncPermRow(row) {
        if (!row) return;
        var toggle = row.querySelector('[data-perm-toggle]');
        var titleEl = row.querySelector('[data-perm-title]');
        var offBadge = row.querySelector('[data-perm-off-badge]');
        var buttonsBox = row.querySelector('[data-perm-buttons-box]');

        if (!toggle) return;

        if (toggle.checked) {
            if (titleEl) titleEl.className = 'text-sm font-medium text-gray-900';
            if (offBadge) offBadge.classList.add('hidden');
            if (buttonsBox) buttonsBox.classList.remove('hidden');
        } else {
            if (titleEl) titleEl.className = 'text-sm font-medium text-gray-400';
            if (offBadge) offBadge.classList.remove('hidden');
            if (buttonsBox) {
                buttonsBox.classList.add('hidden');
                buttonsBox.querySelectorAll('[data-perm-action]').forEach(function (cb) {
                    cb.checked = false;
                    stylePermButtonPill(cb);
                });
            }
        }
    }

    function setRowButtons(row, checkAll) {
        if (!row) return;
        var toggle = row.querySelector('[data-perm-toggle]');
        if (toggle && !toggle.checked) {
            toggle.checked = true;
            syncPermRow(row);
        }
        row.querySelectorAll('[data-perm-action]').forEach(function (cb) {
            cb.checked = !!checkAll;
            stylePermButtonPill(cb);
        });
    }

    function setPermRowActions(row, actionsList) {
        if (!row) return;
        var list = Array.isArray(actionsList) ? actionsList : [];
        var toggle = row.querySelector('[data-perm-toggle]');
        if (!toggle) return;

        toggle.checked = list.indexOf('view') !== -1;
        row.querySelectorAll('[data-perm-action]').forEach(function (cb) {
            var act = cb.getAttribute('data-perm-action');
            cb.checked = toggle.checked && list.indexOf(act) !== -1;
            stylePermButtonPill(cb);
        });
        syncPermRow(row);
    }

    function bulkSetActiveRolePerm(mode) {
        var panel = document.querySelector('[data-role-panel="' + activeRolePermTab + '"]');
        if (!panel) return;
        panel.querySelectorAll('[data-perm-row]').forEach(function (row) {
            if (row.classList.contains('hidden')) return;
            var toggle = row.querySelector('[data-perm-toggle]');
            if (!toggle) return;
            if (mode === 'none') {
                toggle.checked = false;
                syncPermRow(row);
            } else if (mode === 'view') {
                toggle.checked = true;
                syncPermRow(row);
                setRowButtons(row, false);
            } else {
                toggle.checked = true;
                syncPermRow(row);
                setRowButtons(row, true);
            }
        });
    }

    function toggleUserPermCustomBox() {
        var radioCustom = document.getElementById('userPermModeCustom');
        var box = document.getElementById('userPermCustomBox');
        var notice = document.getElementById('userPermDefaultNotice');
        if (!box || !notice) return;

        if (radioCustom && radioCustom.checked) {
            box.classList.remove('hidden');
            notice.classList.add('hidden');
        } else {
            box.classList.add('hidden');
            notice.classList.remove('hidden');
        }
    }

    function loadUserPermEditor(userId) {
        var userInfo = settingsUsersPermData[userId];
        if (!userInfo) return;

        var form = document.getElementById('userPermForm');
        if (form) {
            form.action = '/hak-akses/user-permissions/' + userId;
        }

        var radioDefault = document.getElementById('userPermModeDefault');
        var radioCustom = document.getElementById('userPermModeCustom');
        if (userInfo.custom) {
            if (radioCustom) radioCustom.checked = true;
        } else {
            if (radioDefault) radioDefault.checked = true;
        }

        var roleDefaults = settingsRoleActionPermissions[userInfo.role] || {};
        var sourcePerms = userInfo.custom ? (userInfo.actions || {}) : roleDefaults;

        document.querySelectorAll('[data-user-perm-row]').forEach(function (row) {
            var modKey = row.getAttribute('data-user-perm-row');
            setPermRowActions(row, sourcePerms[modKey] || roleDefaults[modKey] || []);
        });

        toggleUserPermCustomBox();
    }

    function copyRoleDefaultToUserEditor() {
        var select = document.getElementById('permUserSelect');
        if (!select) return;
        var userInfo = settingsUsersPermData[select.value];
        if (!userInfo) return;
        var roleDefaults = settingsRoleActionPermissions[userInfo.role] || {};

        document.querySelectorAll('[data-user-perm-row]').forEach(function (row) {
            var modKey = row.getAttribute('data-user-perm-row');
            setPermRowActions(row, roleDefaults[modKey] || []);
        });
    }

    function bulkSetUserEditorPerm(mode) {
        document.querySelectorAll('[data-user-perm-row]').forEach(function (row) {
            var toggle = row.querySelector('[data-perm-toggle]');
            if (!toggle) return;
            if (mode === 'none') {
                toggle.checked = false;
                syncPermRow(row);
            } else if (mode === 'view') {
                toggle.checked = true;
                syncPermRow(row);
                setRowButtons(row, false);
            } else {
                toggle.checked = true;
                syncPermRow(row);
                setRowButtons(row, true);
            }
        });
    }

    window.openCreateRoleModal = openCreateRoleModal;
    window.closeCreateRoleModal = closeCreateRoleModal;
    window.confirmDeleteCustomRole = confirmDeleteCustomRole;
    window.switchPermTab = switchPermTab;
    window.selectRolePermTab = selectRolePermTab;
    window.filterPermGroup = filterPermGroup;
    window.filterPermMenuSearch = filterPermMenuSearch;
    window.applyPermFilters = applyPermFilters;
    window.stylePermButtonPill = stylePermButtonPill;
    window.syncPermRow = syncPermRow;
    window.setRowButtons = setRowButtons;
    window.setPermRowActions = setPermRowActions;
    window.bulkSetActiveRolePerm = bulkSetActiveRolePerm;
    window.loadUserPermEditor = loadUserPermEditor;
    window.toggleUserPermCustomBox = toggleUserPermCustomBox;
    window.copyRoleDefaultToUserEditor = copyRoleDefaultToUserEditor;
    window.bulkSetUserEditorPerm = bulkSetUserEditorPerm;

    document.addEventListener('DOMContentLoaded', function () {
        var userSelect = document.getElementById('permUserSelect');
        if (userSelect && userSelect.value) {
            loadUserPermEditor(userSelect.value);
        }
    });
})();
