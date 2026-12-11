/* ==========================================================================
   PULIH v2.0 — Interaksi Workstation Administrasi Faskes (Vite Entry)
   Termasuk pengiriman email transaksional langsung via EmailJS (@emailjs/browser)
   dengan pencatatan status otomatis ke database MySQL Laravel.
   ========================================================================== */

import emailjs from '@emailjs/browser';

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function readJsonScript(id, fallback = null) {
    const el = document.getElementById(id);
    if (!el) return fallback;
    try {
        return JSON.parse(el.textContent || 'null') ?? fallback;
    } catch {
        return fallback;
    }
}

async function sendViaEmailJsAndReport(endpointUrl, formData, submitButton, originalLabel) {
    const emailjsCfg = readJsonScript('emailjs-config', {});
    const csrf = getCsrfToken();

    if (submitButton) {
        submitButton.disabled = true;
        submitButton.textContent = 'Mengirim via EmailJS...';
    }

    try {
        // 1. Simpan/ambil catatan reminder di MySQL Laravel
        const createRes = await fetch(endpointUrl, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: formData,
        });

        const payload = await createRes.json().catch(() => ({}));
        if (!createRes.ok) {
            const firstErr = payload?.message || 'Validasi formulir gagal. Mohon periksa isian Anda.';
            window.alert(firstErr);
            if (submitButton) {
                submitButton.disabled = false;
                submitButton.textContent = originalLabel;
            }
            return;
        }

        // 2. Kirim email nyata lewat EmailJS
        let finalStatus = 'failed';
        let errMessage = '';

        if (!emailjsCfg?.ready) {
            errMessage = 'EMAILJS_PUBLIC_KEY, EMAILJS_SERVICE_ID, dan EMAILJS_TEMPLATE_ID belum diisi di file .env.';
        } else {
            try {
                await emailjs.send(
                    emailjsCfg.service_id,
                    emailjsCfg.template_id,
                    payload.template_params,
                    { publicKey: emailjsCfg.public_key }
                );
                finalStatus = 'sent';
            } catch (ejsErr) {
                errMessage = ejsErr?.text || ejsErr?.message || 'Gagal menghubungi layanan EmailJS.';
            }
        }

        // 3. Laporkan status akhir (`sent` / `failed`) kembali ke MySQL Laravel
        await fetch(payload.status_url, {
            method: 'PATCH',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                status_kirim: finalStatus,
                error_message: errMessage || null,
            }),
        });

        window.location.reload();
    } catch (networkErr) {
        window.alert('Terjadi kesalahan jaringan saat mengirim pengingat: ' + (networkErr?.message || 'Unknown error'));
        if (submitButton) {
            submitButton.disabled = false;
            submitButton.textContent = originalLabel;
        }
    }
}

function enhanceAdminSelects() {
    const selects = Array.from(document.querySelectorAll('select.form-select'));
    if (selects.length === 0) return;

    const chevronSvg =
        '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>';
    const checkSvg =
        '<svg class="cselect__check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>';

    let activeClose = null;

    selects.forEach((select) => {
        if (select.dataset.cselectReady === '1') return;
        select.dataset.cselectReady = '1';

        const wrapper = document.createElement('div');
        wrapper.className = 'cselect';
        select.parentNode.insertBefore(wrapper, select);
        wrapper.appendChild(select);
        select.classList.add('cselect__native');
        select.setAttribute('tabindex', '-1');

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'cselect__trigger';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');

        const ariaLabel = select.getAttribute('aria-label');
        if (ariaLabel) trigger.setAttribute('aria-label', ariaLabel);

        const labelSpan = document.createElement('span');
        labelSpan.className = 'cselect__label';

        const chevronSpan = document.createElement('span');
        chevronSpan.className = 'cselect__chevron';
        chevronSpan.innerHTML = chevronSvg;

        trigger.appendChild(labelSpan);
        trigger.appendChild(chevronSpan);
        wrapper.appendChild(trigger);

        const menu = document.createElement('div');
        menu.className = 'cselect__menu';
        menu.setAttribute('role', 'listbox');
        menu.hidden = true;
        document.body.appendChild(menu);

        let isOpen = false;

        const updateLabel = () => {
            const selectedOpt = select.options[select.selectedIndex] || select.options[0];
            const text = selectedOpt ? selectedOpt.textContent.trim() : '';
            labelSpan.textContent = text;
            labelSpan.classList.toggle('is-placeholder', !select.value);
            trigger.disabled = select.disabled;
        };

        const renderOptions = () => {
            menu.innerHTML = '';
            Array.from(select.options).forEach((opt) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'cselect__option';
                btn.setAttribute('role', 'option');
                btn.disabled = opt.disabled;

                const isSelected = opt.value === select.value;
                if (isSelected) {
                    btn.classList.add('is-selected');
                    btn.setAttribute('aria-selected', 'true');
                } else {
                    btn.setAttribute('aria-selected', 'false');
                }

                const textNode = document.createElement('span');
                textNode.textContent = opt.textContent.trim();
                btn.appendChild(textNode);

                if (isSelected) {
                    btn.insertAdjacentHTML('beforeend', checkSvg);
                }

                btn.addEventListener('click', () => {
                    if (opt.disabled) return;
                    const changed = select.value !== opt.value;
                    select.value = opt.value;
                    updateLabel();
                    closeMenu();
                    trigger.focus();
                    if (changed) {
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });

                menu.appendChild(btn);
            });
        };

        const positionMenu = () => {
            const rect = trigger.getBoundingClientRect();
            const gap = 6;
            const viewportPad = 10;
            const maxW = window.innerWidth - viewportPad * 2;
            const width = Math.min(Math.max(rect.width, 180), maxW);
            const left = Math.max(viewportPad, Math.min(rect.left, window.innerWidth - width - viewportPad));

            const spaceBelow = window.innerHeight - rect.bottom - viewportPad;
            const spaceAbove = rect.top - viewportPad;
            const openAbove = spaceBelow < 180 && spaceAbove > spaceBelow;

            menu.style.width = `${width}px`;
            menu.style.left = `${left}px`;

            if (openAbove) {
                const maxH = Math.max(120, Math.min(280, spaceAbove - gap));
                menu.style.maxHeight = `${maxH}px`;
                menu.style.top = 'auto';
                menu.style.bottom = `${window.innerHeight - rect.top + gap}px`;
            } else {
                const maxH = Math.max(120, Math.min(280, spaceBelow - gap));
                menu.style.maxHeight = `${maxH}px`;
                menu.style.bottom = 'auto';
                menu.style.top = `${rect.bottom + gap}px`;
            }
        };

        const closeMenu = () => {
            if (!isOpen) return;
            isOpen = false;
            menu.hidden = true;
            wrapper.classList.remove('is-open');
            trigger.setAttribute('aria-expanded', 'false');
            if (activeClose === closeMenu) activeClose = null;
        };

        const openMenu = () => {
            if (select.disabled) return;
            if (activeClose && activeClose !== closeMenu) activeClose();
            renderOptions();
            isOpen = true;
            menu.hidden = false;
            wrapper.classList.add('is-open');
            trigger.setAttribute('aria-expanded', 'true');
            positionMenu();
            activeClose = closeMenu;

            const selectedBtn = menu.querySelector('.cselect__option.is-selected');
            if (selectedBtn) {
                selectedBtn.scrollIntoView({ block: 'nearest' });
            }
        };

        trigger.addEventListener('click', () => {
            if (isOpen) closeMenu();
            else openMenu();
        });

        trigger.addEventListener('keydown', (ev) => {
            if (ev.key === 'ArrowDown' || ev.key === 'ArrowUp' || ev.key === 'Enter' || ev.key === ' ') {
                ev.preventDefault();
                if (!isOpen) openMenu();
                const focusTarget = menu.querySelector('.cselect__option.is-selected') || menu.querySelector('.cselect__option:not(:disabled)');
                focusTarget?.focus();
            }
        });

        menu.addEventListener('keydown', (ev) => {
            const opts = Array.from(menu.querySelectorAll('.cselect__option:not(:disabled)'));
            const idx = opts.indexOf(document.activeElement);
            if (ev.key === 'ArrowDown') {
                ev.preventDefault();
                opts[(idx + 1) % opts.length]?.focus();
            } else if (ev.key === 'ArrowUp') {
                ev.preventDefault();
                opts[(idx - 1 + opts.length) % opts.length]?.focus();
            } else if (ev.key === 'Escape') {
                ev.preventDefault();
                closeMenu();
                trigger.focus();
            } else if (ev.key === 'Tab') {
                closeMenu();
            }
        });

        // Hubungkan klik pada <label for="id"> ke tombol custom dropdown
        if (select.id) {
            const linkedLabel = document.querySelector(`label[for="${CSS.escape(select.id)}"]`);
            linkedLabel?.addEventListener('click', (ev) => {
                ev.preventDefault();
                trigger.focus();
                openMenu();
            });
        }

        // Sinkronisasi otomatis jika opsi atau nilai diubah oleh JS (mis. #rem-schedule)
        select.addEventListener('change', updateLabel);
        select.addEventListener('cselect:sync', updateLabel);

        const observer = new MutationObserver(() => {
            updateLabel();
            if (isOpen) renderOptions();
        });
        observer.observe(select, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled'] });

        document.addEventListener('click', (ev) => {
            if (!isOpen) return;
            if (!wrapper.contains(ev.target) && !menu.contains(ev.target)) {
                closeMenu();
            }
        });

        window.addEventListener('resize', () => {
            if (isOpen) positionMenu();
        });

        window.addEventListener(
            'scroll',
            (ev) => {
                if (!isOpen) return;
                if (menu.contains(ev.target)) return;
                closeMenu();
            },
            true
        );

        updateLabel();
    });
}

document.addEventListener('DOMContentLoaded', () => {
    // 0. Sidebar Fleksibel (Anti-Flicker via html.sidebar-collapsed + Drawer Kanan Mobile)
    const htmlEl = document.documentElement;
    const shell = document.getElementById('admin-shell');
    const sidebarToggle = document.getElementById('btn-sidebar-toggle');
    const mobileMenuBtn = document.getElementById('btn-mobile-sidebar');
    const mobileCloseBtn = document.getElementById('btn-mobile-close');
    const backdrop = document.getElementById('sidebar-backdrop');
    const SIDEBAR_KEY = 'pulih_admin_sidebar_collapsed';

    if (shell) {
        const isInitiallyCollapsed = htmlEl.classList.contains('sidebar-collapsed');
        sidebarToggle?.setAttribute('aria-expanded', isInitiallyCollapsed ? 'false' : 'true');

        const closeMobileDrawer = () => {
            shell.classList.remove('is-mobile-open');
            if (backdrop) backdrop.hidden = true;
            mobileMenuBtn?.setAttribute('aria-expanded', 'false');
        };

        sidebarToggle?.addEventListener('click', () => {
            if (window.innerWidth < 980) {
                closeMobileDrawer();
                return;
            }
            htmlEl.classList.add('sidebar-animating');
            const collapsed = htmlEl.classList.toggle('sidebar-collapsed');
            sidebarToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            try {
                window.localStorage.setItem(SIDEBAR_KEY, collapsed ? '1' : '0');
            } catch {
                // abaikan
            }
            window.setTimeout(() => htmlEl.classList.remove('sidebar-animating'), 240);
        });

        mobileMenuBtn?.addEventListener('click', () => {
            const opened = shell.classList.toggle('is-mobile-open');
            if (backdrop) backdrop.hidden = !opened;
            mobileMenuBtn.setAttribute('aria-expanded', opened ? 'true' : 'false');
        });

        mobileCloseBtn?.addEventListener('click', closeMobileDrawer);
        backdrop?.addEventListener('click', closeMobileDrawer);
        window.addEventListener('keydown', (ev) => {
            if (ev.key === 'Escape') closeMobileDrawer();
        });
    }

    // 1. Filter NIK hanya 16 digit angka
    const nikInput = document.getElementById('reg-nik');
    if (nikInput) {
        nikInput.addEventListener('input', () => {
            nikInput.value = nikInput.value.replace(/[^0-9]/g, '').slice(0, 16);
        });
    }

    // 2. Toggle Form Registrasi Pasien
    const toggleBtn = document.getElementById('btn-toggle-patient-form');
    const cancelBtn = document.getElementById('btn-cancel-patient-form');
    const formPanel = document.getElementById('patient-form-panel');
    if (toggleBtn && formPanel) {
        toggleBtn.addEventListener('click', () => {
            formPanel.hidden = !formPanel.hidden;
            if (!formPanel.hidden) {
                formPanel.querySelector('input, select')?.focus();
            }
        });
    }
    if (cancelBtn && formPanel) {
        cancelBtn.addEventListener('click', () => {
            formPanel.hidden = true;
        });
    }

    // 3. Auto-tutup Toast Notifikasi
    document.querySelectorAll('.toast').forEach((toast) => {
        toast.querySelector('.toast__close')?.addEventListener('click', () => toast.remove());
        window.setTimeout(() => toast.remove(), 6000);
    });

    // 4. Intercept Kirim Ulang (`data-emailjs-retry`) di Dashboard & Halaman Reminder
    document.querySelectorAll('form[data-emailjs-retry]').forEach((retryForm) => {
        retryForm.addEventListener('submit', (ev) => {
            ev.preventDefault();
            const btn = retryForm.querySelector('button[type="submit"]');
            sendViaEmailJsAndReport(
                retryForm.action,
                new FormData(retryForm),
                btn,
                btn ? btn.textContent : 'Kirim Ulang'
            );
        });
    });

    // 5. Komposer, Pratinjau Live & Pengiriman EmailJS di Halaman Reminder
    const payloadScript = document.getElementById('reminder-patients-data');
    if (payloadScript) {
        const patients = JSON.parse(payloadScript.textContent || '[]');
        const remForm = document.getElementById('reminder-form');
        const selPatient = document.getElementById('rem-patient');
        const inEmail = document.getElementById('rem-email-target');
        const selSchedule = document.getElementById('rem-schedule');
        const inSubject = document.getElementById('rem-subject');
        const inMessage = document.getElementById('rem-message');

        const prevTo = document.getElementById('preview-email-to');
        const prevSubj = document.getElementById('preview-email-subject');
        const prevBody = document.getElementById('preview-email-body');
        const prevSlipBox = document.getElementById('preview-slip-schedule');
        const prevSlipPatient = document.getElementById('preview-slip-patient');
        const prevSlipDate = document.getElementById('preview-slip-date');
        const prevSlipTime = document.getElementById('preview-slip-time');
        const prevSlipPoli = document.getElementById('preview-slip-poli');

        const findPatient = (id) => patients.find((p) => String(p.id) === String(id)) || null;

        const findSchedule = (patient, schedId) => {
            if (!patient || !schedId) return null;
            return (patient.schedules || []).find((s) => String(s.id) === String(schedId)) || null;
        };

        const refreshPreview = () => {
            const patient = findPatient(selPatient?.value);
            const schedule = findSchedule(patient, selSchedule?.value);

            if (prevTo) prevTo.textContent = inEmail?.value || '-';
            if (prevSubj) prevSubj.textContent = inSubject?.value.trim() || '(Subjek email belum diisi)';
            if (prevBody) prevBody.textContent = inMessage?.value.trim() || 'Isi pesan pengingat akan tampil di sini...';

            if (prevSlipBox) {
                if (patient && schedule) {
                    prevSlipBox.hidden = false;
                    if (prevSlipPatient) prevSlipPatient.textContent = patient.nama_lengkap;
                    if (prevSlipDate) prevSlipDate.textContent = schedule.tanggal_lengkap;
                    if (prevSlipTime) prevSlipTime.textContent = schedule.waktu_wib;
                    if (prevSlipPoli) prevSlipPoli.textContent = schedule.poli_layanan;
                } else {
                    prevSlipBox.hidden = true;
                }
            }
        };

        const applyTemplate = (kind) => {
            const patient = findPatient(selPatient?.value);
            const schedule = findSchedule(patient, selSchedule?.value);
            const nama = patient ? patient.nama_lengkap : 'Bapak/Ibu Pasien';
            const tgl = schedule ? schedule.tanggal_lengkap : 'jadwal kontrol mendatang';
            const jam = schedule ? schedule.waktu_wib : 'jam layanan pagi';
            const poli = schedule ? schedule.poli_layanan : 'Poli Layanan PTM';
            const faskes = selPatient?.dataset.facility || 'UPTD Puskesmas Sukamaju';

            if (kind === 'h3') {
                inSubject.value = `Pengingat Jadwal Kontrol Rutin — ${tgl}`;
                inMessage.value =
                    `Yth. Bapak/Ibu ${nama},\n\n` +
                    `Kami mengingatkan jadwal kontrol rutin Anda di ${faskes} pada ${tgl} pukul ${jam} (${poli}).\n\n` +
                    `Mohon hadir 15 menit lebih awal dengan membawa KTP serta kartu/buku kontrol berobat.\n\n` +
                    `Salam sehat,\nAdministrasi ${faskes}`;
            } else if (kind === 'h1') {
                inSubject.value = `Pengingat Besok Jadwal Kontrol — ${tgl}`;
                inMessage.value =
                    `Yth. Bapak/Ibu ${nama},\n\n` +
                    `Sekadar mengingatkan kembali bahwa jadwal kontrol Anda di ${poli} ${faskes} dilaksanakan pada ${tgl} pukul ${jam}.\n\n` +
                    `Jangan lupa membawa KTP dan kartu kontrol berobat Anda.\n\n` +
                    `Salam sehat,\nAdministrasi ${faskes}`;
            } else if (kind === 'reschedule') {
                inSubject.value = `Informasi Jadwal Kontrol Terbaru — ${faskes}`;
                inMessage.value =
                    `Yth. Bapak/Ibu ${nama},\n\n` +
                    `Kami menginformasikan jadwal kontrol terbaru Anda di ${faskes} telah tercatat pada ${tgl} pukul ${jam} (${poli}).\n\n` +
                    `Anda dapat memantau rincian jadwal kapan saja melalui web PULIH menggunakan Nama Lengkap dan Tanggal Lahir.\n\n` +
                    `Salam sehat,\nAdministrasi ${faskes}`;
            }
            refreshPreview();
        };

        const populateSchedules = (preferredSchedId, fillTemplate) => {
            const patient = findPatient(selPatient?.value);
            const noSchedHint = document.getElementById('rem-no-schedule-hint');
            const addSchedLink = document.getElementById('rem-add-schedule-link');
            if (inEmail) inEmail.value = patient ? patient.email : '';

            if (selSchedule) {
                selSchedule.innerHTML = '<option value="">-- Tanpa kaitan jadwal spesifik --</option>';
                if (patient && patient.schedules.length > 0) {
                    if (noSchedHint) noSchedHint.hidden = true;
                    patient.schedules.forEach((sc) => {
                        const opt = document.createElement('option');
                        opt.value = String(sc.id);
                        opt.textContent = `${sc.tanggal_lengkap} (${sc.waktu_wib}) — ${sc.poli_layanan}`;
                        selSchedule.appendChild(opt);
                    });

                    if (preferredSchedId && findSchedule(patient, preferredSchedId)) {
                        selSchedule.value = String(preferredSchedId);
                    } else {
                        selSchedule.value = String(patient.schedules[0].id);
                    }
                } else if (patient) {
                    if (noSchedHint) noSchedHint.hidden = false;
                    if (addSchedLink) addSchedLink.href = `/admin/jadwal?pasien=${patient.id}`;
                } else if (noSchedHint) {
                    noSchedHint.hidden = true;
                }
                selSchedule.dispatchEvent(new Event('cselect:sync'));
            }

            if (fillTemplate && patient) {
                applyTemplate('h3');
            } else {
                refreshPreview();
            }
        };

        if (selPatient) {
            const initialSchedule = selPatient.dataset.initialSchedule || '';
            const hasOldSubject = Boolean(inSubject?.value.trim());
            populateSchedules(initialSchedule, !hasOldSubject);

            selPatient.addEventListener('change', () => populateSchedules('', true));
        }

        selSchedule?.addEventListener('change', () => applyTemplate('h3'));
        inSubject?.addEventListener('input', refreshPreview);
        inMessage?.addEventListener('input', refreshPreview);

        document.querySelectorAll('[data-rem-template]').forEach((btn) => {
            btn.addEventListener('click', () => applyTemplate(btn.getAttribute('data-rem-template')));
        });

        if (remForm) {
            remForm.addEventListener('submit', (ev) => {
                ev.preventDefault();
                if (!remForm.reportValidity()) return;
                const btn = remForm.querySelector('button[type="submit"]');
                sendViaEmailJsAndReport(
                    remForm.action,
                    new FormData(remForm),
                    btn,
                    btn ? btn.textContent : 'Kirim Reminder ke Email Pasien'
                );
            });
        }
    }

    // 6. Tingkatkan semua <select class="form-select"> menjadi dropdown kustom responsif
    enhanceAdminSelects();

    // 7. Pembaruan Parsial (AJAX) untuk Panel Tabel & Filter agar Tidak Reload / Loncat ke Atas
    const showAdminToast = (message, isError = false) => {
        if (!message) return;
        let region = document.querySelector('.toast-region');
        if (!region) {
            region = document.createElement('div');
            region.className = 'toast-region';
            region.setAttribute('aria-live', 'polite');
            document.body.appendChild(region);
        }
        const toast = document.createElement('div');
        toast.className = `toast${isError ? ' toast--error' : ''}`;
        toast.setAttribute('role', 'status');

        const textSpan = document.createElement('span');
        textSpan.textContent = message;

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'toast__close';
        closeBtn.setAttribute('aria-label', 'Tutup pemberitahuan');
        closeBtn.textContent = '×';
        closeBtn.addEventListener('click', () => toast.remove());

        toast.appendChild(textSpan);
        toast.appendChild(closeBtn);
        region.appendChild(toast);
        window.setTimeout(() => toast.remove(), 5000);
    };

    document.querySelectorAll('[data-ajax-panel]').forEach((panel) => {
        const panelId = panel.id;
        if (!panelId) return;

        let activeController = null;

        const refreshPanelFromUrl = async (targetUrl, updateHistory = true) => {
            if (activeController) activeController.abort();
            activeController = new AbortController();

            const tableWrap = panel.querySelector('.table-scroll');
            if (tableWrap) {
                tableWrap.style.opacity = '0.55';
                tableWrap.style.pointerEvents = 'none';
            }

            try {
                const res = await fetch(targetUrl, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        Accept: 'text/html',
                    },
                    signal: activeController.signal,
                });

                if (!res.ok) {
                    window.location.href = targetUrl;
                    return;
                }

                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const nextPanel = doc.getElementById(panelId);

                if (!nextPanel) {
                    window.location.href = targetUrl;
                    return;
                }

                panel.innerHTML = nextPanel.innerHTML;
                if (updateHistory) {
                    window.history.replaceState(null, '', targetUrl);
                }
                enhanceAdminSelects();
            } catch (err) {
                if (err?.name !== 'AbortError') {
                    window.location.href = targetUrl;
                }
            }
        };

        // Klik tab kategori (Semua / Perlu Dijadwalkan Ulang / Jadwal Mendatang / Riwayat Selesai / Dibatalkan)
        panel.addEventListener('click', (ev) => {
            const tabLink = ev.target.closest('a.tab-btn[href]');
            if (!tabLink || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) return;
            ev.preventDefault();
            refreshPanelFromUrl(tabLink.href, true);
        });

        // Submit pencarian (GET) & aksi cepat baris seperti "Tandai Selesai" (PATCH)
        panel.addEventListener('submit', async (ev) => {
            const form = ev.target.closest('form');
            if (!form) return;

            const method = (form.getAttribute('method') || 'GET').toUpperCase();

            if (method === 'GET') {
                ev.preventDefault();
                const url = new URL(form.action || window.location.href, window.location.origin);
                const params = new URLSearchParams(new FormData(form));
                url.search = params.toString();
                refreshPanelFromUrl(url.toString(), true);
                return;
            }

            if (form.hasAttribute('data-ajax-action')) {
                ev.preventDefault();
                const submitBtn = form.querySelector('button[type="submit"]');
                const prevText = submitBtn ? submitBtn.textContent : '';
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Memproses...';
                }

                try {
                    const res = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': getCsrfToken(),
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: new FormData(form),
                    });

                    if (!res.ok) {
                        throw new Error('Gagal memperbarui data.');
                    }

                    await refreshPanelFromUrl(window.location.href, false);
                    showAdminToast(form.dataset.toastMsg || 'Data berhasil diperbarui.');
                } catch {
                    showAdminToast('Gagal memperbarui status jadwal. Silakan coba lagi.', true);
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = prevText;
                    }
                }
            }
        });
    });
});
