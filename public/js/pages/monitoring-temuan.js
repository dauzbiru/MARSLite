(function () {
    'use strict';

    var dataEl = document.getElementById('monitoringTemuanData');
    if (!dataEl) {
        return;
    }

    var pageData = JSON.parse(dataEl.textContent || '{}');
    var penjelasanItems2 = pageData.penjelasanItems2 || [];
    var penjelasanItems3 = pageData.penjelasanItems3 || [];
    var saveUrl = '/' + pageData.prefix + '/' + pageData.reportId + '/temuan';
    var csrfToken = window.MARS ? window.MARS.csrfToken() : document.querySelector('meta[name="csrf-token"]').content;

    window.autoGrow = function (el) {
        var focused = document.activeElement === el;
        el.style.height = '';
        el.style.height = el.scrollHeight + 'px';
        if (focused) {
            el.scrollIntoView({ block: 'nearest' });
        }
    };

    window.compressImage = function (input) {
        var file = input.files[0];
        if (!file) return;
        var wrapper = input.closest('.p-4');
        var label = input.closest('label').querySelector('span');
        var previewContainer = wrapper.querySelector('.preview-container');
        var previewImg = wrapper.querySelector('.preview-img');
        label.textContent = 'Memproses...';
        var reader = new FileReader();
        reader.onload = function (e) {
            var img = new Image();
            img.onload = function () {
                previewImg.src = e.target.result;
                previewContainer.classList.remove('hidden');
                var maxDim = 800;
                var w = img.width, h = img.height;
                if (w > maxDim || h > maxDim) {
                    if (w > h) { h = h * maxDim / w; w = maxDim; }
                    else { w = w * maxDim / h; h = maxDim; }
                }
                var canvas = document.createElement('canvas');
                canvas.width = w;
                canvas.height = h;
                var ctx = canvas.getContext('2d');
                ctx.drawImage(img, 0, 0, w, h);
                canvas.toBlob(function (blob) {
                    var compressed = new File([blob], file.name, { type: 'image/jpeg' });
                    var dt = new DataTransfer();
                    dt.items.add(compressed);
                    input.files = dt.files;
                    label.textContent = 'Terpilih';
                }, 'image/jpeg', 0.6);
            };
            img.src = e.target.result;
        };
        reader.readAsDataURL(file);
    };

    window.toggleDropdown = function (btn) {
        var body = btn.nextElementSibling;
        var chevron = btn.querySelector('.dropdown-chevron');
        if (body.classList.contains('hidden')) {
            body.classList.remove('hidden');
            chevron.style.transform = 'rotate(0deg)';
            body.querySelectorAll('textarea').forEach(function (ta) {
                ta.style.height = 'auto';
                ta.style.height = ta.scrollHeight + 'px';
            });
        } else {
            body.classList.add('hidden');
            chevron.style.transform = 'rotate(-90deg)';
        }
    };

    function getSuggestList(input) {
        var wrapper = input.closest('.relative');
        return wrapper ? wrapper.querySelector('.suggest-list') : null;
    }

    function getItemsForInput(input) {
        if (input.closest('[data-formulir="3"]')) {
            return penjelasanItems3;
        }
        return penjelasanItems2;
    }

    function renderSuggestList(input, items) {
        var list = getSuggestList(input);
        if (!list) return;
        list.innerHTML = '';
        if (items.length === 0) {
            list.classList.add('hidden');
            return;
        }
        items.forEach(function (item, idx) {
            var li = document.createElement('li');
            li.className = 'px-3 py-2.5 cursor-pointer hover:bg-blue-50' + (idx < items.length - 1 ? ' border-b border-gray-100' : '');
            var divKondisi = document.createElement('div');
            divKondisi.textContent = item.kondisi;
            divKondisi.className = 'text-sm font-semibold text-gray-800';
            var divPenjelasan = document.createElement('div');
            divPenjelasan.textContent = item.penjelasan;
            divPenjelasan.className = 'text-xs text-gray-500 mt-0.5 break-words';
            li.appendChild(divKondisi);
            li.appendChild(divPenjelasan);
            li.addEventListener('mousedown', function (e) {
                e.preventDefault();
                input.value = item.penjelasan;
                input.dispatchEvent(new Event('input'));
                list.classList.add('hidden');
            });
            list.appendChild(li);
        });
        list.classList.remove('hidden');
    }

    document.querySelectorAll('.relative textarea').forEach(function (input) {
        input.addEventListener('focus', function () {
            var items = getItemsForInput(this);
            var val = this.value.toLowerCase();
            var filtered = items.filter(function (item) {
                return item.kondisi.toLowerCase().indexOf(val) !== -1 || item.penjelasan.toLowerCase().indexOf(val) !== -1;
            });
            renderSuggestList(this, filtered);
        });
        input.addEventListener('input', function () {
            var items = getItemsForInput(this);
            var val = this.value.toLowerCase();
            var filtered = items.filter(function (item) {
                return item.kondisi.toLowerCase().indexOf(val) !== -1 || item.penjelasan.toLowerCase().indexOf(val) !== -1;
            });
            renderSuggestList(this, filtered);
        });
        input.addEventListener('blur', function () {
            var list = getSuggestList(this);
            if (list) {
                setTimeout(function () {
                    list.classList.add('hidden');
                }, 200);
            }
        });
    });

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.relative')) {
            document.querySelectorAll('.suggest-list').forEach(function (list) {
                list.classList.add('hidden');
            });
        }
    });

    document.querySelectorAll('textarea').forEach(function (ta) {
        ta.style.height = '';
        if (ta.scrollHeight > ta.offsetHeight) {
            ta.style.height = ta.scrollHeight + 'px';
        }
    });

    function tokenize(text) {
        var tokens = [];
        var regex = /(\s+)(\S*)/g;
        var lastIndex = 0;
        var match;
        while ((match = regex.exec(text)) !== null) {
            if (match.index > lastIndex) {
                var word = text.substring(lastIndex, match.index);
                tokens.push({ raw: word, clean: word.toLowerCase() });
            }
            tokens.push({ raw: match[1], clean: match[1] });
            if (match[2]) {
                tokens.push({ raw: match[2], clean: match[2].toLowerCase() });
            }
            lastIndex = regex.lastIndex;
        }
        if (lastIndex < text.length) {
            var rem = text.substring(lastIndex);
            tokens.push({ raw: rem, clean: rem.toLowerCase() });
        }
        return tokens.length ? tokens : [{ raw: text, clean: text.toLowerCase() }];
    }

    function markFixed(corrected, original) {
        var esc = window.MARS.escapeHtml;
        if (!corrected || !original) return esc(corrected || original || '');

        var corrWords = tokenize(corrected);
        var origWords = tokenize(original);

        var result = [];
        var i = 0, j = 0;
        while (i < corrWords.length || j < origWords.length) {
            if (i < corrWords.length && j < origWords.length && corrWords[i].clean === origWords[j].clean) {
                result.push(esc(corrWords[i].raw));
                i++; j++;
            } else {
                var found = false;
                for (var k = 1; k <= 3 && (i + k) < corrWords.length && (j + k) < origWords.length; k++) {
                    if (corrWords[i + k].clean === origWords[j + k].clean) {
                        found = true;
                        for (var m = 0; m < k; m++) {
                            if (i + m < corrWords.length) {
                                result.push('<span class="text-green-600 font-medium bg-green-50 rounded px-0.5">' + esc(corrWords[i + m].raw) + '</span>');
                            }
                        }
                        i += k; j += k;
                        break;
                    }
                }
                if (!found) {
                    if (i < corrWords.length) {
                        if (j < origWords.length && corrWords[i].clean !== origWords[j].clean) {
                            result.push('<span class="text-green-600 font-medium bg-green-50 rounded px-0.5">' + esc(corrWords[i].raw) + '</span>');
                        } else {
                            result.push(esc(corrWords[i].raw));
                        }
                        i++;
                    }
                    if (j < origWords.length) j++;
                }
            }
        }
        return result.join('');
    }

    window.closeTypoModal = function () {
        var m = document.getElementById('typoModal');
        if (m) m.remove();
    };

    window.applyTypoFix = function () {
        var ta = document.getElementById('peringatanAwal');
        ta.value = window._typoCorrected || '';
        window.autoGrow(ta);
        ta.dispatchEvent(new Event('input', { bubbles: true }));
        window.closeTypoModal();
    };

    function showTypoModal(original, corrected, unmatched, model) {
        var existing = document.getElementById('typoModal');
        if (existing) existing.remove();

        var markedText = markFixed(corrected, original);

        var modal = document.createElement('div');
        modal.id = 'typoModal';
        modal.className = 'fixed inset-0 z-50 flex items-center justify-center';
        modal.setAttribute('role', 'dialog');
        modal.setAttribute('aria-modal', 'true');
        modal.setAttribute('aria-label', 'Preview Peringatan Awal');
        window._typoCorrected = corrected;
        var unmatchedNotice = unmatched.length
            ? '<div class="mb-3 px-3 py-2 bg-amber-50 border border-amber-200 rounded-lg text-xs text-amber-700">Belum ditemukan standar yang meyakinkan untuk nomor: ' + window.MARS.escapeHtml(unmatched.join(', ')) + '. Lengkapi jawabannya langsung di textbox setelah diterapkan.</div>'
            : '';
        var modelBadge = model
            ? '<span class="text-[10px] font-medium px-2 py-0.5 rounded-full bg-gray-100 text-gray-600 border border-gray-200">' + window.MARS.escapeHtml(model) + '</span>'
            : '';
        modal.innerHTML =
            '<div class="fixed inset-0 bg-black/50" onclick="closeTypoModal()"></div>' +
            '<div class="relative bg-white rounded-xl shadow-xl max-w-lg w-full mx-4 p-6">' +
                '<div class="flex items-center justify-between gap-2 mb-1">' +
                    '<h3 class="text-base font-semibold text-gray-800">Preview Peringatan Awal</h3>' +
                    modelBadge +
                '</div>' +
                '<p class="text-xs text-gray-500 mb-4">Periksa hasil pencocokan. Setelah diterapkan, koreksi lanjutan dapat dilakukan langsung di textbox.</p>' +
                unmatchedNotice +
                '<div class="px-3 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-700 whitespace-pre-wrap max-h-60 overflow-y-auto">' + markedText + '</div>' +
                '<div class="mars-modal-actions flex justify-end gap-3 mt-4">' +
                    '<button type="button" onclick="closeTypoModal()" class="px-4 py-2 bg-white border border-gray-300 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-50 cursor-pointer">Tutup</button>' +
                    '<button type="button" onclick="applyTypoFix()" class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 cursor-pointer">Terapkan</button>' +
                '</div>' +
            '</div>';
        document.body.appendChild(modal);
    }

    var typoInFlight = false;
    window.cekTypo = function () {
        if (typoInFlight) return;
        var ta = document.getElementById('peringatanAwal');
        var text = ta.value.trim();
        if (!text) { showAlert('Isi Peringatan Awal terlebih dahulu.'); return; }

        typoInFlight = true;
        var spinner = document.getElementById('typoSpinner');
        var btn = document.getElementById('btnCekTypo');
        spinner.classList.remove('hidden');
        btn.classList.add('opacity-50', 'pointer-events-none');

        var controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
        var timeoutId = controller ? setTimeout(function () { controller.abort(); }, 60000) : null;

        fetch('/ai/complete-findings', {
            method: 'POST',
            credentials: 'same-origin',
            signal: controller ? controller.signal : undefined,
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ text: text })
        })
        .then(function (r) {
            if (timeoutId) clearTimeout(timeoutId);
            var contentType = r.headers.get('content-type') || '';
            if (r.redirected || (r.ok && contentType.indexOf('json') === -1)) {
                throw new Error('Sesi login berakhir. Refresh halaman, pastikan masih login, lalu coba lagi.');
            }
            return r.text().then(function (bodyText) {
                var data = null;
                try { data = bodyText ? JSON.parse(bodyText) : null; } catch (e) { data = null; }
                if (!r.ok || !data) {
                    var fallback = (bodyText || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().substring(0, 200);
                    var serverMsg = (data && (data.error || data.message)) || fallback;
                    throw new Error('HTTP ' + r.status + (serverMsg ? ': ' + serverMsg : ''));
                }
                return data;
            });
        })
        .then(function (data) {
            typoInFlight = false;
            spinner.classList.add('hidden');
            btn.classList.remove('opacity-50', 'pointer-events-none');

            if (data.error) {
                showAlert('Error: ' + data.error);
                return;
            }

            if (!data.changed && (!data.unmatched || data.unmatched.length === 0)) {
                showAlert('Temuan dan jawaban sudah sesuai master.');
                return;
            }

            showTypoModal(data.original, data.corrected, data.unmatched || [], data.model || '');
        })
        .catch(function (err) {
            if (timeoutId) clearTimeout(timeoutId);
            typoInFlight = false;
            spinner.classList.add('hidden');
            btn.classList.remove('opacity-50', 'pointer-events-none');
            var msg = err && err.name === 'AbortError'
                ? 'Waktu tunggu habis (25 detik). Silakan coba lagi.'
                : (err ? err.message : 'Koneksi gagal');
            showAlert('Gagal menghubungi server: ' + msg);
        });
    };

    var autoSaveTimer = null;
    var temuanForm = document.querySelector('form[enctype]');
    var statusEl = document.getElementById('autosaveStatus');
    var isDirty = false;
    var autoSaveInFlight = false;
    var autoSavePending = false;
    var editRevision = 0;

    function setStatus(state) {
        if (!statusEl) return;
        statusEl.classList.remove('hidden');
        if (state === 'saving') {
            statusEl.className = 'shrink-0 whitespace-nowrap text-[10px] font-medium px-1.5 py-0.5 rounded border bg-amber-50 border-amber-200 text-amber-700';
            statusEl.textContent = 'Menyimpan...';
        } else if (state === 'saved') {
            statusEl.className = 'shrink-0 whitespace-nowrap text-[10px] font-medium px-1.5 py-0.5 rounded border bg-emerald-50 border-emerald-200 text-emerald-700';
            statusEl.textContent = 'Tersimpan - ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            setTimeout(function () { statusEl.classList.add('hidden'); }, 3000);
        } else if (state === 'error') {
            statusEl.className = 'shrink-0 whitespace-nowrap text-[10px] font-medium px-1.5 py-0.5 rounded border bg-red-50 border-red-200 text-red-600';
            statusEl.textContent = 'Gagal menyimpan - periksa koneksi';
        } else {
            statusEl.classList.add('hidden');
        }
    }

    async function runAutoSave() {
        if (autoSaveInFlight || !temuanForm) {
            if (temuanForm) autoSavePending = true;
            return;
        }

        autoSaveInFlight = true;
        autoSavePending = false;
        var revision = editRevision;
        var fd = new FormData(temuanForm);
        fd.delete('ttd_petugas');
        fd.delete('ttd_pimpinan');
        fd.append('_token', csrfToken);

        try {
            var response = await fetch(saveUrl, {
                method: 'POST',
                body: fd,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!response.ok) throw new Error('HTTP ' + response.status);
            await response.json();
            if (editRevision === revision) {
                isDirty = false;
                setStatus('saved');
            } else {
                autoSavePending = true;
            }
        } catch (error) {
            console.error('Auto-save gagal:', error);
            setStatus('error');
        } finally {
            autoSaveInFlight = false;
            if (autoSavePending) {
                setTimeout(runAutoSave, 0);
            }
        }
    }

    if (temuanForm) {
        temuanForm.querySelectorAll('textarea, input[type=text]').forEach(function (el) {
            el.addEventListener('input', function () {
                if (this.tagName === 'TEXTAREA') {
                    window.autoGrow(this);
                }
                isDirty = true;
                editRevision++;
                clearTimeout(autoSaveTimer);
                setStatus('saving');
                autoSaveTimer = setTimeout(runAutoSave, 1000);
            });
        });

        window.addEventListener('beforeunload', function (e) {
            if (isDirty) {
                try {
                    var fd = new FormData(temuanForm);
                    fd.delete('ttd_petugas');
                    fd.delete('ttd_pimpinan');
                    fd.append('_token', csrfToken);
                    navigator.sendBeacon(saveUrl, fd);
                } catch (_) {}
                e.preventDefault();
                e.returnValue = '';
            }
        });
    }
})();
