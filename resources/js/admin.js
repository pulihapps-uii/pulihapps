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
});
