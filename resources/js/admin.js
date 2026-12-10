/* ==========================================================================
   PULIH v2.0 — Interaksi Workstation Administrasi Faskes (Vite Entry)
   ========================================================================== */

document.addEventListener('DOMContentLoaded', () => {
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
        window.setTimeout(() => toast.remove(), 5500);
    });

    // 4. Komposer & Pratinjau Live Email Bergaya Invoice (Halaman Reminder)
    const payloadScript = document.getElementById('reminder-patients-data');
    if (payloadScript) {
        const patients = JSON.parse(payloadScript.textContent || '[]');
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
            if (inEmail) inEmail.value = patient ? patient.email : '';

            if (selSchedule) {
                selSchedule.innerHTML = '<option value="">-- Tanpa kaitan jadwal spesifik --</option>';
                if (patient && patient.schedules.length > 0) {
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
    }
});
