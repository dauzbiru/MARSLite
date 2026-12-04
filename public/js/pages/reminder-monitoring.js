(function () {
    var dataEl = document.getElementById('reminderMonitoringData');
    var pageData = {};
    if (dataEl) {
        try {
            pageData = JSON.parse(dataEl.textContent || '{}');
        } catch (_) {
            pageData = {};
        }
    }

    var esc = function (s) {
        return window.MARS.escapeHtml(s);
    };
    var waTemplateDefault = pageData.waTemplateDefault || '';
    var waTemplateServer = pageData.waTemplate || '';
    var latestPeriodLabel = pageData.latestPeriodLabel || '';
    var reminderSuggestData = pageData.suggestData || [];
    var currentReminderId = null;

    function toast(msg, ok) {
        try {
            Swal.fire({ toast: true, position: 'top', icon: ok === false ? 'error' : 'success', title: msg, showConfirmButton: false, timer: 3000, timerProgressBar: true });
        } catch (_) {
            showAlert(msg);
        }
    }

    if (pageData.isSuperAdmin) {
        window.openAutoSettingsModal = function () {
            window.MARS.openModal('autoSettingsModal');
            var statusBox = document.getElementById('autoStatusBox');
            if (statusBox) statusBox.classList.add('hidden');
        };

        window.closeAutoSettingsModal = function () {
            window.MARS.closeModal('autoSettingsModal');
        };

        window.openTestSettingsModal = function () {
            var err = document.getElementById('testSettingsError');
            if (err) err.classList.add('hidden');
            window.MARS.openModal('testSettingsModal');
        };

        window.closeTestSettingsModal = function () {
            window.MARS.closeModal('testSettingsModal');
        };

        window.saveTestSettings = function () {
            var recipients = {};
            document.querySelectorAll('.test-recipient-input').forEach(function (input) {
                recipients[input.dataset.testUserId] = input.value.trim();
            });

            var error = document.getElementById('testSettingsError');
            if (error) error.classList.add('hidden');

            var xhr = new XMLHttpRequest();
            xhr.open('POST', '/reminder-monitoring/test-settings');
            xhr.setRequestHeader('Content-Type', 'application/json');
            xhr.setRequestHeader('X-CSRF-TOKEN', window.MARS.csrfToken());
            xhr.onload = function () {
                if (xhr.status === 200) {
                    try { Swal.fire({ toast: true, position: 'top', icon: 'success', title: 'Pengaturan mode uji tersimpan.', showConfirmButton: false, timer: 1500 }); } catch (_) {}
                    window.setTimeout(function () { window.location.reload(); }, 500);
                    return;
                }

                var message = 'Gagal menyimpan pengaturan mode uji.';
                try {
                    var response = JSON.parse(xhr.responseText);
                    var errors = response.errors || {};
                    var first = Object.keys(errors)[0];
                    if (first && errors[first][0]) message = errors[first][0];
                } catch (_) {}
                if (error) {
                    error.textContent = message;
                    error.classList.remove('hidden');
                }
            };
            xhr.onerror = function () {
                if (error) {
                    error.textContent = 'Gagal menghubungi server.';
                    error.classList.remove('hidden');
                }
            };
            xhr.send(JSON.stringify({
                enabled: document.getElementById('testModeEnabled').checked ? 1 : 0,
                test_recipients: recipients
            }));
        };

        window.saveAutoSettings = function () {
            var payload = {
                enabled: document.getElementById('autoEnabled').checked ? 1 : 0,
                days_before: parseInt(document.getElementById('autoDaysBefore').value, 10) || 0,
                send_hour: parseInt(document.getElementById('autoSendHour').value, 10) || 0,
                send_minute: parseInt(document.getElementById('autoSendMinute').value, 10) || 0
            };
            var xhr = new XMLHttpRequest();
            xhr.open('POST', '/reminder-monitoring/auto-settings');
            xhr.setRequestHeader('Content-Type', 'application/json');
            xhr.setRequestHeader('X-CSRF-TOKEN', window.MARS.csrfToken());
            xhr.onload = function () {
                var ok = xhr.status === 200;
                var badge = document.getElementById('autoStatusBadge');
                if (ok && badge) {
                    var res = JSON.parse(xhr.responseText);
                    if (res.settings && res.settings.enabled) {
                        badge.textContent = 'Aktif';
                        badge.className = 'inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-700';
                    } else {
                        badge.textContent = 'Nonaktif';
                        badge.className = 'inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-500';
                    }
                }
                toast(ok ? 'Pengaturan tersimpan.' : 'Gagal menyimpan pengaturan.', ok);
            };
            xhr.onerror = function () {
                toast('Gagal menyimpan pengaturan.', false);
            };
            xhr.send(JSON.stringify(payload));
        };

        window.loadAutoStatus = function () {
            var box = document.getElementById('autoStatusBox');
            var xhr = new XMLHttpRequest();
            xhr.open('GET', '/reminder-monitoring/auto-status');
            xhr.onload = function () {
                if (xhr.status !== 200 || !box) return;
                var res = JSON.parse(xhr.responseText);
                var html = '<p class="font-medium text-gray-700 mb-1">Jadwal berikutnya: ' + esc(res.settings.summary) + '</p>';
                html += '<p class="text-xs text-gray-500 mb-2">Reminder yang tanggal monitoringnya sudah mencapai H-' + esc(res.days_before) + ' atau lebih dekat akan dikirim (hari ini ' + esc(res.today) + ').</p>';
                if (res.using_test_recipient) {
                    html += '<p class="text-xs text-amber-700 mb-2">Mode uji: pengiriman dialihkan ke nomor uji.</p>';
                }
                if (!res.preview || res.preview.length === 0) {
                    html += '<p class="text-xs text-gray-500">Belum ada reminder yang jatuh tempo saat ini.</p>';
                } else {
                    html += '<table class="w-full text-xs mt-1"><thead><tr class="text-left text-gray-400"><th class="py-1">Franchisee</th><th class="py-1">Petugas</th><th class="py-1">Tujuan</th><th class="py-1">Sisa</th></tr></thead><tbody>';
                    res.preview.forEach(function (row) {
                        html += '<tr class="border-t border-gray-200"><td class="py-1">' + esc(row.franchisee || '-') + '</td><td class="py-1">' + esc(row.sender || 'TANPA AKUN') + '</td><td class="py-1">' + esc(row.recipient || 'TANPA NOMOR') + '</td><td class="py-1">' + esc(row.keterangan || '-') + '</td></tr>';
                    });
                    html += '</tbody></table>';
                }
                box.innerHTML = html;
                box.classList.remove('hidden');
            };
            xhr.send();
        };
    }

    window.openImportModal = function () {
        window.MARS.openModal('importModal');
    };

    window.closeImportModal = function () {
        window.MARS.closeModal('importModal');
    };

    function buildJadwal(kode, tanggal, jadwal) {
        var codes = (kode || '').split('\n');
        var jadwals = (jadwal || '').split('\n');
        var lines = [];
        for (var i = 0; i < Math.max(codes.length, jadwals.length); i++) {
            var c = codes[i] || '';
            var j = jadwals[i] || '';
            lines.push('*Gerai ' + c + (j ? ': ' + j : '') + '*');
        }
        return lines.join('\n');
    }

    function getWaTemplate() {
        return waTemplateServer;
    }

    function buildWaMessage(data) {
        return getWaTemplate()
            .replace(/\{franchisee\}/g, data.franchisee || '')
            .replace(/\{kode_gerai\}/g, data.kode_gerai || '')
            .replace(/\{tanggal\}/g, data.tanggal || '')
            .replace(/\{jadwal\}/g, buildJadwal(data.kode_gerai, data.tanggal, data.jadwal))
            .replace(/\{petugas\}/g, data.petugas || '')
            .replace(/\{periode\}/g, data.periode || '');
    }

    (function refreshWaTemplate() {
        var xhr = new XMLHttpRequest();
        xhr.open('GET', '/reminder-monitoring/wa-template');
        xhr.onload = function () {
            if (xhr.status === 200) {
                try {
                    waTemplateServer = JSON.parse(xhr.responseText).template;
                } catch (_) {}
            }
        };
        xhr.send();
    })();

    function saveTemplateToServer(value, done) {
        var xhr = new XMLHttpRequest();
        xhr.open('POST', '/reminder-monitoring/wa-template');
        xhr.setRequestHeader('Content-Type', 'application/json');
        xhr.setRequestHeader('X-CSRF-TOKEN', window.MARS.csrfToken());
        xhr.onload = function () {
            if (xhr.status === 200) {
                waTemplateServer = value;
                if (done) done(true);
            } else if (done) {
                done(false);
            }
        };
        xhr.onerror = function () {
            if (done) done(false);
        };
        xhr.send(JSON.stringify({ value: value }));
    }

    window.openTemplateModal = function () {
        var ta = document.getElementById('waTemplate');
        if (ta) ta.value = getWaTemplate();
        window.MARS.openModal('templateModal');
        if (ta) {
            ta.style.height = 'auto';
            ta.style.height = ta.scrollHeight + 'px';
        }
    };

    window.closeTemplateModal = function () {
        window.MARS.closeModal('templateModal');
    };

    window.insertTemplatePlaceholder = function (tag) {
        var ta = document.getElementById('waTemplate');
        if (!ta) return;
        var pos = ta.selectionStart;
        var text = ta.value;
        ta.value = text.slice(0, pos) + tag + text.slice(pos);
        ta.focus();
        ta.selectionStart = ta.selectionEnd = pos + tag.length;
        ta.style.height = 'auto';
        ta.style.height = ta.scrollHeight + 'px';
    };

    window.saveTemplate = function () {
        saveTemplateToServer(document.getElementById('waTemplate').value, function (ok) {
            window.closeTemplateModal();
            toast(ok ? 'Template pesan WA tersimpan.' : 'Gagal menyimpan template.', ok);
        });
    };

    window.resetTemplate = function () {
        saveTemplateToServer(waTemplateDefault, function (ok) {
            var ta = document.getElementById('waTemplate');
            if (ta) {
                ta.value = waTemplateDefault;
                ta.style.height = 'auto';
                ta.style.height = ta.scrollHeight + 'px';
            }
            toast(ok ? 'Template dikembalikan ke bawaan.' : 'Gagal menyimpan template.', ok);
        });
    };

    window.autoResizeWaMessage = function (el) {
        el.style.height = 'auto';
        el.style.height = el.scrollHeight + 'px';
    };

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.btn-wa');
        if (!btn) return;

        currentReminderId = btn.dataset.reminderId;
        document.getElementById('waGeraiLabel').textContent = btn.dataset.kode + ' - ' + btn.dataset.franchisee;
        document.getElementById('waMessage').value = buildWaMessage({
            franchisee: btn.dataset.franchisee || '',
            kode_gerai: btn.dataset.kode || '',
            tanggal: btn.dataset.tanggal || '',
            jadwal: btn.dataset.jadwal || '',
            petugas: btn.dataset.petugas || '',
            periode: latestPeriodLabel
        });
        document.getElementById('waNumber').value = btn.dataset.phone || '';
        document.getElementById('waError').classList.add('hidden');
        window.MARS.openModal('waModal');

        var ta = document.getElementById('waMessage');
        ta.style.height = 'auto';
        ta.style.height = ta.scrollHeight + 'px';
    });

    window.closeWaModal = function () {
        window.MARS.closeModal('waModal');
    };

    window.sendWa = function () {
        var number = document.getElementById('waNumber').value.trim().replace(/[^0-9]/g, '');
        if (number.length < 8) {
            document.getElementById('waError').classList.remove('hidden');
            return;
        }
        if (number.charAt(0) === '0') number = '62' + number.substring(1);
        else if (number.charAt(0) !== '6') number = '62' + number;
        document.getElementById('waError').classList.add('hidden');

        var text = document.getElementById('waMessage').value;
        var reminderId = currentReminderId;
        window.closeWaModal();
        window.open('https://wa.me/' + number + '?text=' + encodeURIComponent(text), '_blank');

        if (reminderId) {
            var el = document.querySelector('span[data-reminder-id="' + reminderId + '"]');
            if (el) toggleWaSent(reminderId, el);
        }
    };

    window.saveWaMessageAsTemplate = function () {
        saveTemplateToServer(document.getElementById('waMessage').value, function (ok) {
            window.closeWaModal();
            toast(ok ? 'Pesan dijadikan template.' : 'Gagal menyimpan template.', ok);
        });
    };

    document.addEventListener('click', function (e) {
        var el = e.target.closest('.wa-status');
        if (!el) return;
        var reminderId = el.dataset.reminderId;
        var isSent = el.textContent.trim() === 'Selesai';
        var msg = isSent ? 'Ubah status WA menjadi Belum?' : 'Tandai WA sudah dikirim?';
        showConfirm(msg, function () {
            toggleWaSent(reminderId, el);
        });
    });

    function setWaRowSent(reminderId, sent) {
        var cell = document.querySelector('[data-status-cell="' + reminderId + '"]');
        if (!cell) return;
        var badge = cell.querySelector('.wa-status');
        if (badge) {
            badge.textContent = sent ? 'Selesai' : 'Belum';
            badge.className = 'wa-status cursor-pointer inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium ' +
                (sent ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500');
        }
        if (sent) {
            var err = cell.querySelector('[data-wa-error]');
            if (err) err.remove();
            var retryBtn = document.querySelector('[data-retry-id="' + reminderId + '"]');
            if (retryBtn) retryBtn.remove();
        }
    }

    function toggleWaSent(reminderId) {
        var xhr = new XMLHttpRequest();
        xhr.open('POST', '/reminder-monitoring/' + reminderId + '/mark-sent');
        xhr.setRequestHeader('Content-Type', 'application/json');
        xhr.setRequestHeader('X-CSRF-TOKEN', window.MARS.csrfToken());
        xhr.onload = function () {
            if (xhr.status === 200) {
                var res = JSON.parse(xhr.responseText);
                setWaRowSent(reminderId, res.sent);
            }
        };
        xhr.send();
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.btn-retry');
        if (!btn) return;
        var reminderId = btn.dataset.retryId;
        showConfirm('Kirim susulan via bot untuk reminder ini?', function () {
            btn.disabled = true;
            btn.classList.add('opacity-50');
            var xhr = new XMLHttpRequest();
            xhr.open('POST', '/reminder-monitoring/' + reminderId + '/retry');
            xhr.setRequestHeader('Content-Type', 'application/json');
            xhr.setRequestHeader('X-CSRF-TOKEN', window.MARS.csrfToken());
            xhr.onload = function () {
                var ok = xhr.status === 200;
                var res = {};
                try { res = JSON.parse(xhr.responseText); } catch (_) {}
                if (ok && res.sent) {
                    setWaRowSent(reminderId, true);
                    toast('Pesan susulan terkirim.');
                } else {
                    var cell = document.querySelector('[data-status-cell="' + reminderId + '"]');
                    var errSpan = cell ? cell.querySelector('[data-wa-error]') : null;
                    if (errSpan && res.error) errSpan.title = res.error;
                    toast(res.error || 'Pengiriman susulan gagal.', false);
                    btn.disabled = false;
                    btn.classList.remove('opacity-50');
                }
            };
            xhr.onerror = function () {
                toast('Service tidak dapat dihubungi.', false);
                btn.disabled = false;
                btn.classList.remove('opacity-50');
            };
            xhr.send();
        });
    });

    window.filterReminder = function (q) {
        var query = (q || '').toLowerCase().trim();
        var visible = 0;
        document.querySelectorAll('#reminderTableBody tr:not(.empty-row)').forEach(function (row) {
            var matches = row.textContent.toLowerCase().includes(query);
            row.style.display = matches ? '' : 'none';
            if (matches) visible++;
        });

        var noResults = document.getElementById('reminderNoResults');
        if (noResults) noResults.classList.toggle('hidden', visible > 0 || !query);

        var list = document.getElementById('reminderSuggest');
        if (!list) return;
        list.innerHTML = '';
        if (!query) {
            list.classList.add('hidden');
            return;
        }

        var matches = reminderSuggestData.filter(function (item) {
            return (item.search || '').toLowerCase().includes(query);
        }).slice(0, 8);
        if (matches.length === 0) {
            list.classList.add('hidden');
            return;
        }

        matches.forEach(function (item) {
            var li = document.createElement('li');
            li.className = 'px-3 py-2 cursor-pointer hover:bg-blue-50 text-sm';
            var primary = document.createElement('span');
            primary.className = 'font-medium text-gray-800';
            primary.textContent = item.primary;
            var secondary = document.createElement('span');
            secondary.className = 'text-gray-500';
            secondary.textContent = ' - ' + item.secondary;
            li.append(primary, secondary);
            li.addEventListener('mousedown', function (e) {
                e.preventDefault();
                document.getElementById('searchReminder').value = item.primary;
                list.classList.add('hidden');
                window.filterReminder(item.primary);
            });
            list.appendChild(li);
        });

        var searchEl = document.getElementById('searchReminder');
        var btn = searchEl ? searchEl.parentElement.querySelector('button') : null;
        if (btn && typeof positionSuggest === 'function') {
            positionSuggest(btn, 'reminderSuggest');
        }
        list.classList.remove('hidden');
    };

    var searchInput = document.getElementById('searchReminder');
    if (searchInput) {
        searchInput.addEventListener('blur', function () {
            setTimeout(function () {
                var list = document.getElementById('reminderSuggest');
                if (list) list.classList.add('hidden');
            }, 200);
        });
    }

    window.closeReminderManageMenu = function () {
        var menu = document.getElementById('reminderManageMenu');
        if (menu) menu.classList.add('hidden');
    };

    document.addEventListener('click', function (e) {
        var menu = document.getElementById('reminderManageMenu');
        if (!menu || menu.classList.contains('hidden')) return;
        if (!e.target.closest('#reminderManageMenu') && !e.target.closest('[onclick*="reminderManageMenu"]')) {
            menu.classList.add('hidden');
        }
    });
})();
