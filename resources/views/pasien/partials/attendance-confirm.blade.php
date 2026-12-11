@php
  $statusKonfirmasi = $schedule->konfirmasi_pasien ?? 'belum_konfirmasi';
  $isTicket = ($variant ?? 'ticket') === 'ticket';
@endphp

<div class="attendance-box {{ $isTicket ? 'attendance-box--ticket' : 'attendance-box--row' }}">
  @if ($statusKonfirmasi === 'hadir')
    <div class="attendance-status attendance-status--yes">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
      <div>
        <p class="attendance-status__title">Sudah dikonfirmasi: Anda BISA HADIR</p>
        @if ($schedule->dikonfirmasi_pada)
          <p class="attendance-status__sub tabular">Dikonfirmasi pada {{ $schedule->dikonfirmasi_pada->locale('id')->translatedFormat('j M Y, H.i') }} WIB</p>
        @endif
      </div>
    </div>

    <details class="attendance-change">
      <summary class="attendance-change__summary">Berhalangan hadir secara mendadak? Ubah konfirmasi</summary>
      <form method="POST" action="{{ route('pasien.jadwal.konfirmasi', $schedule) }}" class="attendance-reason-form">
        @csrf
        @method('PATCH')
        <input type="hidden" name="konfirmasi_pasien" value="tidak_hadir">
        <label for="alasan-pilihan-{{ $schedule->id }}" class="attendance-reason-form__label">Pilih alasan singkat (opsional):</label>
        <select id="alasan-pilihan-{{ $schedule->id }}" name="alasan_pilihan" class="select-control">
          <option value="">-- Pilih alasan (boleh dikosongkan) --</option>
          <option value="Kurang enak badan">Kurang enak badan</option>
          <option value="Tidak ada keluarga yang mengantar">Tidak ada keluarga yang mengantar</option>
          <option value="Ada keperluan keluarga">Ada keperluan keluarga</option>
          <option value="Sedang di luar kota">Sedang di luar kota</option>
        </select>
        <label for="alasan-teks-{{ $schedule->id }}" class="attendance-reason-form__label">Atau tulis keterangan lain (opsional):</label>
        <input type="text" id="alasan-teks-{{ $schedule->id }}" name="alasan_tidak_hadir" class="input-control" maxlength="255" placeholder="Contoh: Ingin diundur ke hari Kamis depan">
        <button type="submit" class="btn btn--confirm-no btn--block">Kirim Pemberitahuan Berhalangan Hadir</button>
      </form>
    </details>

  @elseif ($statusKonfirmasi === 'tidak_hadir')
    <div class="attendance-status attendance-status--no">
      <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2.1"/><path d="M12 7.5v5.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/><circle cx="12" cy="16.5" r="1.25" fill="currentColor"/></svg>
      <div>
        <p class="attendance-status__title">Anda mengabarkan BERHALANGAN HADIR</p>
        @if ($schedule->alasan_tidak_hadir)
          <p class="attendance-status__sub">Alasan: <strong>{{ $schedule->alasan_tidak_hadir }}</strong></p>
        @endif
        <p class="attendance-status__sub">Petugas administrasi akan menjadwalkan ulang kunjungan Anda dan mengirim jadwal baru ke email Anda.</p>
      </div>
    </div>

    <form method="POST" action="{{ route('pasien.jadwal.konfirmasi', $schedule) }}" style="margin-top:0.65rem;">
      @csrf
      @method('PATCH')
      <input type="hidden" name="konfirmasi_pasien" value="hadir">
      <button type="submit" class="btn btn--outline btn--sm-patient">Ternyata Saya Bisa Hadir</button>
    </form>

  @else
    <p class="attendance-box__prompt">Apakah Anda bisa hadir pada jadwal kontrol ini?</p>
    <div class="attendance-actions">
      <form method="POST" action="{{ route('pasien.jadwal.konfirmasi', $schedule) }}" class="attendance-actions__form">
        @csrf
        @method('PATCH')
        <input type="hidden" name="konfirmasi_pasien" value="hadir">
        <button type="submit" class="btn btn--confirm-yes btn--block">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
          <span>Saya Bisa Hadir</span>
        </button>
      </form>

      <details class="attendance-decline">
        <summary class="btn btn--confirm-no btn--block">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2.1"/><path d="M9 9l6 6M15 9l-6 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
          <span>Saya Berhalangan Hadir</span>
        </summary>

        <form method="POST" action="{{ route('pasien.jadwal.konfirmasi', $schedule) }}" class="attendance-reason-form">
          @csrf
          @method('PATCH')
          <input type="hidden" name="konfirmasi_pasien" value="tidak_hadir">
          <p class="attendance-reason-form__intro">Beri tahu petugas agar jadwal kontrol Anda dapat dijadwalkan ulang:</p>
          <label for="alasan-pilihan-{{ $schedule->id }}" class="attendance-reason-form__label">Pilih alasan singkat (opsional):</label>
          <select id="alasan-pilihan-{{ $schedule->id }}" name="alasan_pilihan" class="select-control">
            <option value="">-- Pilih alasan (boleh dikosongkan) --</option>
            <option value="Kurang enak badan">Kurang enak badan</option>
            <option value="Tidak ada keluarga yang mengantar">Tidak ada keluarga yang mengantar</option>
            <option value="Ada keperluan keluarga">Ada keperluan keluarga</option>
            <option value="Sedang di luar kota">Sedang di luar kota</option>
          </select>
          <label for="alasan-teks-{{ $schedule->id }}" class="attendance-reason-form__label">Atau tulis keterangan lain (opsional):</label>
          <input type="text" id="alasan-teks-{{ $schedule->id }}" name="alasan_tidak_hadir" class="input-control" maxlength="255" placeholder="Contoh: Mohon diundur ke minggu depan">
          <button type="submit" class="btn btn--confirm-no btn--block">Kirim Pemberitahuan Berhalangan Hadir</button>
        </form>
      </details>
    </div>
  @endif
</div>
