(() => {
    const dataEl = document.getElementById('komplainShowData');
    if (!dataEl) return;

    const payload = JSON.parse(dataEl.textContent || '{}');
    const waPlaceholders = payload.placeholders || {};
    const waGuide = payload.guide || {};
    let waTemplate = payload.waTemplate || '';
    const komplainId = payload.komplainId;
    const picData = payload.picData || [];

    function renderPlaceholderGuide() {
        const el = document.getElementById('placeholderGuide');
        if (!el) return;
        el.innerHTML = '';
        Object.keys(waGuide).forEach((key) => {
            const tag = document.createElement('button');
            tag.type = 'button';
            tag.className = 'inline-flex items-center gap-1 px-2 py-0.5 bg-white border border-blue-300 rounded-lg text-xs text-blue-700 hover:bg-blue-100 cursor-pointer';
            const placeholder = document.createElement('code');
            placeholder.className = 'font-semibold';
            placeholder.textContent = `[${key}]`;
            const guide = document.createElement('span');
            guide.className = 'text-blue-400 text-[10px]';
            guide.textContent = waGuide[key];
            tag.append(placeholder, guide);
            tag.addEventListener('click', () => {
                const ta = document.getElementById('waTemplateInput');
                const pos = ta.selectionStart;
                const before = ta.value.substring(0, pos);
                const after = ta.value.substring(ta.selectionEnd);
                ta.value = `${before}[${key}]${after}`;
                ta.focus();
                ta.selectionStart = ta.selectionEnd = pos + key.length + 2;
                updatePreview();
            });
            el.appendChild(tag);
        });
    }

    function applyPlaceholders(templateText) {
        let msg = templateText || '';
        Object.keys(waPlaceholders).forEach((key) => {
            msg = msg.split(`[${key}]`).join(waPlaceholders[key]);
        });
        return msg;
    }

    function renderPreview() {
        const preview = document.getElementById('waPreview');
        if (preview) preview.textContent = applyPlaceholders(waTemplate);
    }

    function updatePreview() {
        const input = document.getElementById('waTemplateInput');
        const preview = document.getElementById('waPreview');
        if (input && preview) preview.textContent = applyPlaceholders(input.value);
    }

    function setTemplateMode(preview) {
        const section = document.getElementById('waTemplateSection');
        const previewSec = document.getElementById('waPreviewSection');
        const footer = document.getElementById('waFooter');
        const btn = document.getElementById('btnEditTemplate');
        const showPreview = preview !== false;
        section?.classList.toggle('hidden', showPreview);
        previewSec?.classList.toggle('hidden', !showPreview);
        footer?.classList.toggle('hidden', !showPreview);
        if (btn) {
            btn.textContent = showPreview ? 'Edit Template' : 'Lihat Preview';
        }
    }

    window.toggleTemplateEdit = function () {
        const editing = !document.getElementById('waTemplateSection').classList.contains('hidden');
        setTemplateMode(editing);
        if (!editing) {
            const ta = document.getElementById('waTemplateInput');
            ta.style.height = 'auto';
            ta.style.height = `${ta.scrollHeight}px`;
        }
    };

    const waBtn = document.getElementById('waBtn');
    if (waBtn) {
        waBtn.addEventListener('click', (e) => {
            e.preventDefault();
            document.getElementById('waModal').classList.remove('hidden');
            document.getElementById('waTemplateInput').value = waTemplate;
            setTemplateMode(true);
            renderPlaceholderGuide();
            renderPreview();
            const previewH = document.getElementById('waPreview');
            if (previewH) previewH.style.maxHeight = '300px';
        });
    }

    document.getElementById('waTemplateInput')?.addEventListener('input', updatePreview);

    window.saveTemplate = function (opts) {
        const silent = opts && opts.silent;
        const newTemplate = document.getElementById('waTemplateInput').value;
        waTemplate = newTemplate;
        fetch(`/komplain/${komplainId}/template`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': window.MARS.csrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ wa_template: newTemplate }),
        })
            .then((r) => r.json())
            .then((d) => {
                if (d.success) {
                    if (!silent) {
                        window.toggleTemplateEdit();
                        showAlert('Template berhasil disimpan.');
                    }
                    renderPreview();
                }
            });
    };

    window.sendWa = function () {
        window.saveTemplate({ silent: true });
        const num = document.getElementById('waNumberInput').value.replace(/[^0-9]/g, '');
        if (num.length < 8) return;
        const msg = document.getElementById('waPreview').textContent;
        document.getElementById('waModal').classList.add('hidden');
        const form = document.createElement('form');
        form.method = 'GET';
        form.action = 'https://api.whatsapp.com/send';
        form.target = '_blank';
        const phone = document.createElement('input');
        phone.type = 'hidden';
        phone.name = 'phone';
        phone.value = `62${num.replace(/^0/, '')}`;
        const text = document.createElement('input');
        text.type = 'hidden';
        text.name = 'text';
        text.value = msg;
        form.appendChild(phone);
        form.appendChild(text);
        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
        showAlert('WA berhasil dikirim.');
    };

    function initShowPage() {
        if (typeof flatpickr !== 'undefined') {
            flatpickr('.fp-date', {
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'd M Y',
                locale: 'id',
                disableMobile: true,
            });
        }
        document.querySelectorAll('textarea[oninput]').forEach((el) => {
            el.style.height = 'auto';
            el.style.height = `${el.scrollHeight}px`;
        });

        const picInput = document.getElementById('pic_penanganan');
        const picList = document.getElementById('picSuggest');
        if (!picInput || !picList) return;

        function renderPicSuggest(query) {
            picList.innerHTML = '';
            const val = (query || '').toLowerCase();
            const items = picData.filter((item) => item.name.toLowerCase().includes(val));
            if (items.length === 0) {
                picList.classList.add('hidden');
                return;
            }
            items.forEach((item) => {
                const li = document.createElement('li');
                li.className = 'px-3 py-2 cursor-pointer hover:bg-blue-50 text-sm flex items-center justify-between';
                const name = document.createElement('span');
                name.className = 'font-medium text-gray-800';
                name.textContent = item.name;
                const type = document.createElement('span');
                type.className = 'text-xs text-gray-400';
                type.textContent = item.type;
                li.append(name, type);
                li.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    picInput.value = item.name;
                    picList.classList.add('hidden');
                });
                picList.appendChild(li);
            });
            picList.classList.remove('hidden');
        }

        picInput.addEventListener('focus', function () {
            renderPicSuggest(this.value);
        });
        picInput.addEventListener('input', function () {
            renderPicSuggest(this.value);
        });
        picInput.addEventListener('blur', () => {
            setTimeout(() => picList.classList.add('hidden'), 200);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initShowPage);
    } else {
        initShowPage();
    }

    window.togglePenanganan = function (edit) {
        document.getElementById('penangananView').classList.toggle('hidden', edit);
        document.getElementById('penangananEdit').classList.toggle('hidden', !edit);
        document.getElementById('btnEditPenanganan').classList.toggle('hidden', edit);
        if (waBtn) waBtn.classList.toggle('hidden', edit);
        if (edit) {
            const ta = document.querySelector('#penangananEdit textarea[oninput]');
            if (ta) {
                ta.style.height = 'auto';
                ta.style.height = `${ta.scrollHeight}px`;
            }
        }
    };

    window.toggleInfo = function (edit) {
        document.getElementById('infoView').classList.toggle('hidden', edit);
        document.getElementById('infoEdit').classList.toggle('hidden', !edit);
        document.getElementById('btnEditInfo').classList.toggle('hidden', edit);
        if (edit) {
            const ta = document.querySelector('#infoEdit textarea[oninput]');
            if (ta) {
                ta.style.height = 'auto';
                ta.style.height = `${ta.scrollHeight}px`;
            }
        }
    };
})();
