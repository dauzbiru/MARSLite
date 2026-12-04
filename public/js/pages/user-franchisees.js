(() => {
    const dataEl = document.getElementById('userFranchiseesData');
    const franchiseeData = dataEl ? JSON.parse(dataEl.textContent || '[]') : [];

    window.openEditPasswordModal = function (id, name, password) {
        document.getElementById('editPasswordGerai').textContent = name;
        document.getElementById('editPasswordInput').value = password || '';
        document.getElementById('editPasswordForm').action = `/user-franchisees/${id}/edit-password`;
        document.getElementById('editPasswordModal').classList.remove('hidden');
        window.MARS?.syncModalScrollLock?.();
    };

    window.closeEditPasswordModal = function () {
        document.getElementById('editPasswordModal').classList.add('hidden');
        window.MARS?.syncModalScrollLock?.();
    };

    window.filterFranchisee = function (q) {
        const query = (q || '').toLowerCase();
        document.querySelectorAll('#franchiseeTableBody tr').forEach((row) => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(query) ? '' : 'none';
        });
        const list = document.getElementById('franchiseeSuggest');
        if (!list) return;
        list.innerHTML = '';
        if (!query) {
            list.classList.add('hidden');
            return;
        }
        const matches = franchiseeData.filter((f) => (
            f.name.toLowerCase().includes(query)
            || (f.codes || []).some((c) => c.toLowerCase().includes(query))
        )).slice(0, 8);
        if (matches.length === 0) {
            list.classList.add('hidden');
            return;
        }
        matches.forEach((f) => {
            const li = document.createElement('li');
            li.className = 'px-3 py-2 cursor-pointer hover:bg-blue-50 text-sm';
            const liName = document.createElement('span');
            liName.className = 'font-medium text-gray-800';
            liName.textContent = f.name;
            const liCodes = document.createElement('span');
            liCodes.className = 'text-gray-500';
            liCodes.textContent = ` - ${(f.codes || []).slice(0, 3).join(', ')}`;
            li.appendChild(liName);
            li.appendChild(liCodes);
            li.addEventListener('mousedown', (e) => {
                e.preventDefault();
                const input = document.getElementById('searchFranchisee');
                if (input) input.value = f.name;
                list.classList.add('hidden');
                window.filterFranchisee(f.name);
            });
            list.appendChild(li);
        });
        const btn = document.getElementById('searchFranchisee')?.parentElement?.querySelector('button');
        if (btn && typeof positionSuggest === 'function') {
            positionSuggest(btn, 'franchiseeSuggest');
        }
        list.classList.remove('hidden');
    };

    document.getElementById('searchFranchisee')?.addEventListener('blur', () => {
        setTimeout(() => document.getElementById('franchiseeSuggest')?.classList.add('hidden'), 200);
    });
})();
