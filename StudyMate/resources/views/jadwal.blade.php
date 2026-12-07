@extends('layouts.app')

@section('title', 'Jadwal Belajar')
@section('page-class', 'jadwal-page')
@section('main-class', 'jd-main')

@section('content')
  @php
    $reminderCount = $jadwalBesokList->count();
    $defaultTanggal = old('tanggal', now()->addDay()->format('Y-m-d'));
    $namaHariId = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $defaultHari = old('hari', $namaHariId[\Carbon\Carbon::parse($defaultTanggal)->dayOfWeek] ?? 'Senin');
    $oldTemanId = old('id_teman');
    $oldTemanExtra = ($oldTemanId && !$chatPartners->contains('id_user', (int) $oldTemanId))
        ? \App\Models\User::find($oldTemanId)
        : null;
  @endphp

  <div class="jd-intro">
    <div class="jd-eyebrow-row">
      <span class="jd-eyebrow pj-bold">Rencana Belajarmu</span>
      <span class="jd-reminder-pill pj-bold">
        <img src="{{ asset('image/0a5b3.svg') }}" width="12.5" height="12.5" alt="" />
        @if(!$notifikasiAktif)
          Izin notifikasi nonaktif
        @elseif($reminderCount > 0)
          {{ $reminderCount }} pengingat H-1 aktif
        @else
          Tidak ada pengingat H-1
        @endif
      </span>
    </div>
    <h1 class="jd-title pj-xbold">Jadwal Belajar</h1>
  </div>

  {{-- Notice jika izin notifikasi nonaktif (Alternative Flow FR-07 & FR-08) --}}
  @if(!$notifikasiAktif)
    <section class="jd-notif-off" aria-label="Izin Notifikasi Nonaktif">
      <p class="pj-semi" style="margin:0 0 2px">Izin notifikasi sedang dinonaktifkan</p>
      <p class="in-reg" style="margin:0">Aktifkan kembali izin notifikasi melalui ikon lonceng di kanan atas agar kamu bisa menerima notifikasi undangan dan pengingat sesi belajar H-1.</p>
    </section>
  @endif

  {{-- Alert Pengingat H-1 (semua sesi yang berlangsung besok) --}}
  @if($notifikasiAktif && $reminderCount > 0)
    <div style="display:flex;flex-direction:column;gap:8px">
      @foreach($jadwalBesokList as $itemBesok)
        @php
          $isPembuat = $itemBesok->id_pembuat === auth()->id();
          $partner = $isPembuat ? $itemBesok->teman : $itemBesok->pembuat;
          $carbonTgl = \Carbon\Carbon::parse($itemBesok->tanggal);
        @endphp
        <section class="jd-alert" aria-label="Pengingat H-1">
          <div class="jd-alert-top">
            <div class="jd-alert-main">
              <span class="jd-bell"><img src="{{ asset('image/8d5a3.svg') }}" width="16.6667" height="16.7083" alt="" /></span>
              <div>
                <p class="jd-alert-kicker pj-bold">Pengingat H-1</p>
                <p class="jd-alert-title pj-bold">Besok, belajar {{ $itemBesok->nama_jadwal }} bersama {{ optional($partner)->nama ?? 'Teman' }}</p>
              </div>
            </div>
            <span class="jd-active pj-bold">Aktif</span>
          </div>
          <p class="jd-alert-date in-med">
            <img src="{{ asset('image/c51e2.svg') }}" width="12" height="13.3333" alt="" />
            {{ $itemBesok->hari }}, {{ $carbonTgl->translatedFormat('d F Y') }} &bull; {{ \Carbon\Carbon::parse($itemBesok->waktu)->format('H.i') }} WIB
          </p>
        </section>
      @endforeach
    </div>
  @endif

  {{-- Sesi Terjadwal --}}
  @php
    $totalSesi = $undanganMasuk->count() + $sesiMendatang->count() + $undanganTerkirim->count();
  @endphp
  <section aria-labelledby="sesi" style="display:flex;flex-direction:column;gap:8px">
    <div class="jd-sec-head">
      <div>
        <h2 id="sesi" class="jd-h2 pj-bold">Sesi Terjadwal</h2>
        <p class="jd-sub in-reg">{{ $totalSesi }} sesi belajar</p>
      </div>
      <a class="jd-link pj-semi" href="#kalender">
        Lihat kalender <img src="{{ asset('image/0bfd0.svg') }}" width="4.93333" height="8" alt="" />
      </a>
    </div>

    <ul class="jd-sessions">
      {{-- 1. Undangan Masuk --}}
      @foreach($undanganMasuk as $undangan)
        @php
          $carbonTgl = \Carbon\Carbon::parse($undangan->tanggal);
          $pembuatName = optional($undangan->pembuat)->nama ?? 'Teman Belajar';
          $initials = collect(explode(' ', $pembuatName))->take(2)->map(fn($w) => strtoupper(substr($w, 0, 1)))->join('');
        @endphp
        <li class="session" data-invite data-jadwal-id="{{ $undangan->id_jadwal }}">
          <div class="session-top">
            <div class="date-box">
              <span class="m pj-bold">{{ strtoupper($carbonTgl->translatedFormat('M')) }}</span>
              <span class="d pj-xbold">{{ $carbonTgl->format('d') }}</span>
              <span class="w pj-semi">{{ $undangan->hari }}</span>
            </div>
            <div class="session-info">
              <p class="partner pj-bold">
                <span class="initials">{{ $initials }}</span>{{ $pembuatName }}
                <span class="jd-status-pill invite pj-semi">Undangan Masuk</span>
              </p>
              <h3 class="jd-h2 pj-bold" style="margin:0">{{ $undangan->nama_jadwal }}</h3>
              <p class="session-meta in-reg">
                <span><img src="{{ asset('image/700b6.svg') }}" width="10.5" height="11.6667" alt="" />{{ $carbonTgl->translatedFormat('d F Y') }}</span>
                &bull;
                <span><img src="{{ asset('image/ece93.svg') }}" width="11.6667" height="11.6667" alt="" />{{ \Carbon\Carbon::parse($undangan->waktu)->format('H.i') }} WIB</span>
              </p>
            </div>
          </div>
          <div class="session-actions pj-semi">
            <button type="button" class="up-btn solid inv-btn" data-answer="Setuju">
              <img src="{{ asset('image/ad08f.svg') }}" width="13" height="10" alt="" />Setuju
            </button>
            <button type="button" class="up-btn decline inv-btn" data-answer="Tolak">
              <img src="{{ asset('image/0f09c.svg') }}" width="10" height="10" alt="" />Tolak
            </button>
          </div>
        </li>
      @endforeach

      {{-- 2. Sesi Belajar yang Disetujui --}}
      @foreach($sesiMendatang as $sesi)
        @php
          $carbonTgl = \Carbon\Carbon::parse($sesi->tanggal);
          $isPembuat = $sesi->id_pembuat === auth()->id();
          $partnerObj = $isPembuat ? $sesi->teman : $sesi->pembuat;
          $partnerName = optional($partnerObj)->nama ?? 'Teman Belajar';
          $initials = collect(explode(' ', $partnerName))->take(2)->map(fn($w) => strtoupper(substr($w, 0, 1)))->join('');
        @endphp
        <li class="session">
          <div class="session-top">
            <div class="date-box">
              <span class="m pj-bold">{{ strtoupper($carbonTgl->translatedFormat('M')) }}</span>
              <span class="d pj-xbold">{{ $carbonTgl->format('d') }}</span>
              <span class="w pj-semi">{{ $sesi->hari }}</span>
            </div>
            <div class="session-info">
              <p class="partner pj-bold">
                <span class="initials">{{ $initials }}</span>{{ $partnerName }}
                <span class="jd-status-pill accepted pj-semi">Disetujui</span>
              </p>
              <h3 class="jd-h2 pj-bold" style="margin:0">{{ $sesi->nama_jadwal }}</h3>
              <p class="session-meta in-reg">
                <span><img src="{{ asset('image/700b6.svg') }}" width="10.5" height="11.6667" alt="" />{{ $carbonTgl->translatedFormat('d F Y') }}</span>
                &bull;
                <span><img src="{{ asset('image/ece93.svg') }}" width="11.6667" height="11.6667" alt="" />{{ \Carbon\Carbon::parse($sesi->waktu)->format('H.i') }} WIB</span>
                @if($sesi->pengingat_aktif)
                  &bull; <span>Pengingat H-1 aktif</span>
                @endif
              </p>
            </div>
          </div>
          @php
            $hasPhoto = $sesi->status_validasi === 'tervalidasi';
            $kuis = $sesi->kuisForUser(auth()->id());
            $kuisDone = $kuis && $kuis->status_pengerjaan === 'selesai';
          @endphp
          <div class="session-actions pj-semi" @if($hasPhoto) style="grid-template-columns:1fr" @endif>
            @if(!$hasPhoto)
              <a class="up-btn" href="{{ route('validasi.show', $sesi) }}">
                <img src="{{ asset('image/e2d71.svg') }}" width="15" height="13.5" alt="" />Upload Foto
              </a>
            @endif
            @if($kuisDone)
              <a class="up-btn solid" href="{{ route('history.index') }}">
                <img src="{{ asset('image/87493.svg') }}" width="12" height="15" alt="" />Nilai Kuis: {{ $kuis->skor }}
              </a>
            @elseif($kuis)
              <a class="up-btn solid" href="{{ route('kuis.show', $kuis) }}">
                <img src="{{ asset('image/87493.svg') }}" width="12" height="15" alt="" />Kerjakan Kuis
              </a>
            @else
              <a class="up-btn solid" href="{{ route('materi.show', $sesi) }}">
                <img src="{{ asset('image/87493.svg') }}" width="12" height="15" alt="" />Upload Materi
              </a>
            @endif
          </div>
        </li>
      @endforeach

      {{-- 3. Undangan Terkirim (Menunggu Konfirmasi Teman) --}}
      @foreach($undanganTerkirim as $terkirim)
        @php
          $carbonTgl = \Carbon\Carbon::parse($terkirim->tanggal);
          $temanName = optional($terkirim->teman)->nama ?? 'Teman Belajar';
          $initials = collect(explode(' ', $temanName))->take(2)->map(fn($w) => strtoupper(substr($w, 0, 1)))->join('');
        @endphp
        <li class="session session-pending">
          <div class="session-top">
            <div class="date-box">
              <span class="m pj-bold">{{ strtoupper($carbonTgl->translatedFormat('M')) }}</span>
              <span class="d pj-xbold">{{ $carbonTgl->format('d') }}</span>
              <span class="w pj-semi">{{ $terkirim->hari }}</span>
            </div>
            <div class="session-info">
              <p class="partner pj-bold">
                <span class="initials">{{ $initials }}</span>{{ $temanName }}
                <span class="jd-status-pill pending pj-semi">Menunggu Konfirmasi</span>
              </p>
              <h3 class="jd-h2 pj-bold" style="margin:0">{{ $terkirim->nama_jadwal }}</h3>
              <p class="session-meta in-reg">
                <span><img src="{{ asset('image/700b6.svg') }}" width="10.5" height="11.6667" alt="" />{{ $carbonTgl->translatedFormat('d F Y') }}</span>
                &bull;
                <span><img src="{{ asset('image/ece93.svg') }}" width="11.6667" height="11.6667" alt="" />{{ \Carbon\Carbon::parse($terkirim->waktu)->format('H.i') }} WIB</span>
              </p>
            </div>
          </div>
        </li>
      @endforeach

      {{-- 4. Undangan Ditolak (Feedback untuk pembuat jadwal) --}}
      @foreach($jadwalDitolak as $ditolak)
        @php
          $carbonTgl = \Carbon\Carbon::parse($ditolak->tanggal);
          $temanName = optional($ditolak->teman)->nama ?? 'Teman Belajar';
          $initials = collect(explode(' ', $temanName))->take(2)->map(fn($w) => strtoupper(substr($w, 0, 1)))->join('');
        @endphp
        <li class="session session-rejected">
          <div class="session-top">
            <div class="date-box">
              <span class="m pj-bold">{{ strtoupper($carbonTgl->translatedFormat('M')) }}</span>
              <span class="d pj-xbold">{{ $carbonTgl->format('d') }}</span>
              <span class="w pj-semi">{{ $ditolak->hari }}</span>
            </div>
            <div class="session-info">
              <p class="partner pj-bold">
                <span class="initials">{{ $initials }}</span>{{ $temanName }}
                <span class="jd-status-pill rejected pj-semi">Ditolak</span>
              </p>
              <h3 class="jd-h2 pj-bold" style="margin:0">{{ $ditolak->nama_jadwal }}</h3>
              <p class="session-meta in-reg">
                <span><img src="{{ asset('image/700b6.svg') }}" width="10.5" height="11.6667" alt="" />{{ $carbonTgl->translatedFormat('d F Y') }}</span>
                &bull;
                <span><img src="{{ asset('image/ece93.svg') }}" width="11.6667" height="11.6667" alt="" />{{ \Carbon\Carbon::parse($ditolak->waktu)->format('H.i') }} WIB</span>
              </p>
            </div>
          </div>
        </li>
      @endforeach

      @if($totalSesi === 0 && $jadwalDitolak->isEmpty())
        <li class="session" style="padding: 24px; text-align: center; color: var(--color-muted); justify-content: center;">
          <p class="in-reg" style="margin:0">Belum ada sesi belajar terjadwal. Buat jadwal baru di bawah untuk mengundang teman belajarmu!</p>
        </li>
      @endif
    </ul>
  </section>

  {{-- Tombol menuju halaman History Pembelajaran (di atas card Kalender) --}}
  <a class="jd-history-cta" href="{{ route('history.index') }}">
    <div class="jd-history-left">
      <span class="jd-history-ico">
        <img src="{{ asset('image/87493.svg') }}" width="14" height="17" alt="" />
      </span>
      <div>
        <p class="jd-history-title pj-bold">History Pembelajaran</p>
        <p class="jd-history-sub in-reg">Lihat arsip foto dokumentasi &amp; nilai kuis tiap sesi belajarmu</p>
      </div>
    </div>
    <span class="jd-history-arrow pj-bold">Buka &rsaquo;</span>
  </a>

  {{-- Kalender Sesi Belajar (#kalender) --}}
  <section id="kalender" class="jd-cal-card" aria-labelledby="kalenderTitle">
    <div class="jd-cal-head">
      <div>
        <h2 id="kalenderTitle" class="jd-h2 pj-bold">Kalender Sesi Belajar</h2>
        <p class="jd-sub in-reg">Ketuk tanggal bertanda untuk melihat detail jadwal.</p>
      </div>
      <div class="jd-cal-nav">
        <button type="button" class="jd-cal-btn pj-bold" id="calPrev" aria-label="Bulan sebelumnya">&lsaquo;</button>
        <span class="jd-cal-month pj-bold" id="calMonthLabel"></span>
        <button type="button" class="jd-cal-btn pj-bold" id="calNext" aria-label="Bulan berikutnya">&rsaquo;</button>
      </div>
    </div>

    <div class="jd-cal-weekdays pj-semi">
      <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
    </div>
    <div class="jd-cal-grid" id="calGrid"></div>
    <div class="jd-cal-detail in-reg" id="calDetail">
      Pilih tanggal pada kalender untuk melihat jadwal sesi belajar.
    </div>
  </section>

  {{-- Formulir Buat Jadwal --}}
  <form class="jd-form" action="{{ route('jadwal.store') }}" method="post" novalidate>
    @csrf

    @if(session('success'))
      <div class="jd-flash success in-med">
        {{ session('success') }}
      </div>
    @endif

    @if($errors->any())
      <div class="jd-flash error in-med" role="alert">
        {{ $errors->first() }}
      </div>
    @endif

    <div class="jd-form-head">
      <span class="jd-form-icon"><img src="{{ asset('image/ba8b6.svg') }}" width="17.4167" height="18.3333" alt="" /></span>
      <div>
        <h2 class="jd-h2 pj-bold">Buat Jadwal</h2>
        <p class="jd-sub in-reg">Kirim undangan sesi baru ke teman belajarmu.</p>
      </div>
    </div>

    <div class="jd-fields">
      <div class="jd-field">
        <label class="jd-label pj-semi" for="id_teman">Pilih Teman</label>

        {{-- Search Input Teman --}}
        <div class="jd-control" style="margin-bottom: 6px;">
          <span class="lead-ico"><img src="{{ asset('image/d24b1.svg') }}" width="13.3333" height="13.3333" alt="" /></span>
          <input class="jd-input" id="search_teman" type="text" placeholder="Cari nama atau #id teman..." autocomplete="off" />
        </div>
        <span id="search_teman_status" class="in-reg" style="font-size:11px;color:var(--color-text-sub);display:none;margin-bottom:4px"></span>

        {{-- Dropdown Teman (Default: yang sudah di-chat) --}}
        <div class="jd-control">
          <span class="lead-ico"><img src="{{ asset('image/d24b1.svg') }}" width="13.3333" height="13.3333" alt="" /></span>
          <select class="jd-input @error('id_teman') is-invalid @enderror" id="id_teman" name="id_teman">
            <option value="">-- Pilih Teman Belajar --</option>
            @foreach($chatPartners as $partner)
              <option value="{{ $partner->id_user }}" {{ old('id_teman') == $partner->id_user ? 'selected' : '' }}>
                {{ $partner->nama }} #{{ $partner->id_user }}
              </option>
            @endforeach
            @if($oldTemanExtra)
              <option value="{{ $oldTemanExtra->id_user }}" selected>
                {{ $oldTemanExtra->nama }} #{{ $oldTemanExtra->id_user }}
              </option>
            @endif
          </select>
          <img class="chev" src="{{ asset('image/71a7f.svg') }}" width="10" height="6.16667" alt="" />
        </div>
        @error('id_teman')
          <span class="field-error-msg in-med" style="color:#ad2f34;font-size:12px;margin-top:4px;display:block">{{ $message }}</span>
        @enderror
      </div>

      <div class="jd-field">
        <label class="jd-label pj-semi" for="topik">Belajar Apa?</label>
        <div class="jd-control">
          <span class="lead-ico"><img src="{{ asset('image/18625.svg') }}" width="15.33" height="15.33" alt="" /></span>
          <input
            class="jd-input @error('topik') is-invalid @enderror"
            id="topik"
            name="topik"
            type="text"
            maxlength="100"
            value="{{ old('topik') }}"
            placeholder="Contoh: Belajar Cyber Security Pemula"
            required
          />
        </div>
        @error('topik')
          <span class="field-error-msg in-med" style="color:#ad2f34;font-size:12px;margin-top:4px;display:block">{{ $message }}</span>
        @enderror
      </div>

      <div class="jd-field">
        <label class="jd-label pj-semi" for="tanggal">Tanggal</label>
        <div class="jd-control">
          <span class="lead-ico"><img src="{{ asset('image/808c7.svg') }}" width="15" height="16.6667" alt="" /></span>
          <input
            class="jd-input @error('tanggal') is-invalid @enderror"
            id="tanggal"
            name="tanggal"
            type="date"
            min="{{ now()->format('Y-m-d') }}"
            value="{{ $defaultTanggal }}"
            required
          />
        </div>
        @error('tanggal')
          <span class="field-error-msg in-med" style="color:#ad2f34;font-size:12px;margin-top:4px;display:block">{{ $message }}</span>
        @enderror
      </div>

      <div class="jd-field">
        <label class="jd-label pj-semi" for="hari">Hari</label>
        <div class="jd-control">
          <span class="lead-ico"><img src="{{ asset('image/2326f.svg') }}" width="15" height="16.6667" alt="" /></span>
          <input class="jd-input @error('hari') is-invalid @enderror" id="hari" name="hari" type="text" value="{{ $defaultHari }}" readonly style="background:#f8fafc;cursor:default;" title="Hari otomatis terisi menyesuaikan pilihan tanggal" />
        </div>
        @error('hari')
          <span class="field-error-msg in-med" style="color:#ad2f34;font-size:12px;margin-top:4px;display:block">{{ $message }}</span>
        @enderror
      </div>

      <div class="jd-field">
        <label class="jd-label pj-semi" for="waktu">Waktu</label>
        <div class="jd-control">
          <span class="lead-ico"><img src="{{ asset('image/1e87f.svg') }}" width="16.6667" height="16.6667" alt="" /></span>
          <input class="jd-input @error('waktu') is-invalid @enderror" id="waktu" name="waktu" type="time" value="{{ old('waktu', '09:00') }}" required />
        </div>
        @error('waktu')
          <span class="field-error-msg in-med" style="color:#ad2f34;font-size:12px;margin-top:4px;display:block">{{ $message }}</span>
        @enderror
      </div>

      <label class="jd-check">
        <input type="hidden" name="pengingat" value="0" />
        <input type="checkbox" name="pengingat" value="1" {{ old('pengingat', '1') == '1' ? 'checked' : '' }} />
        <span class="box"><img src="{{ asset('image/59a43.svg') }}" width="11.9333" height="9.1" alt="" /></span>
        <span>
          <span class="jd-check-title pj-semi" style="display:block">Aktifkan izin notifikasi pengingat H-1</span>
          <span class="jd-check-sub in-reg">Notifikasi dikirim satu hari sebelum sesi.</span>
        </span>
      </label>
    </div>

    <button class="jd-submit pj-bold" type="submit">
      <img src="{{ asset('image/855f1.svg') }}" width="15" height="16.6667" alt="" />
      Simpan Jadwal
    </button>
  </form>
@endsection

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      // 1. Respon Undangan (Setuju / Tolak)
      document.querySelectorAll('[data-invite]').forEach(function (card) {
        var jadwalId = card.dataset.jadwalId;
        card.querySelectorAll('.inv-btn').forEach(function (btn) {
          btn.addEventListener('click', function () {
            var answer = btn.dataset.answer;
            var actions = card.querySelector('.session-actions');
            var allBtns = actions.querySelectorAll('.inv-btn');
            allBtns.forEach(function (b) { b.disabled = true; });

            fetch('/jadwal/' + jadwalId + '/respond', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
              },
              body: JSON.stringify({ action: answer })
            })
            .then(function (res) {
              return res.json().then(function (data) {
                return { ok: res.ok, data: data };
              });
            })
            .then(function (result) {
              if (!result.ok || !result.data.success) {
                allBtns.forEach(function (b) { b.disabled = false; });
                alert(result.data.message || 'Gagal memproses respon undangan.');
                return;
              }
              actions.innerHTML = '<p class="inv-result">' + (result.data.message || ('Undangan ' + (answer === 'Setuju' ? 'diterima' : 'ditolak'))) + '</p>';
              setTimeout(function () { window.location.reload(); }, 650);
            })
            .catch(function () {
              allBtns.forEach(function (b) { b.disabled = false; });
              actions.insertAdjacentHTML('beforeend', '<p class="inv-result" style="color:#ad2f34;grid-column:1/-1">Gagal memuat, silahkan coba lagi.</p>');
            });
          });
        });
      });

      // 2. Auto-sync Hari dari Tanggal & Trigger Picker
      var tanggalInput = document.getElementById('tanggal');
      var hariInput = document.getElementById('hari');
      var namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

      function syncHari() {
        if (!tanggalInput || !hariInput || !tanggalInput.value) return;
        var parts = tanggalInput.value.split('-');
        if (parts.length === 3) {
          var dateObj = new Date(parts[0], parts[1] - 1, parts[2]);
          if (!isNaN(dateObj.getTime())) {
            hariInput.value = namaHari[dateObj.getDay()];
          }
        }
      }

      if (tanggalInput && hariInput) {
        tanggalInput.addEventListener('change', syncHari);
        tanggalInput.addEventListener('input', syncHari);
        syncHari();
      }

      ['tanggal', 'waktu'].forEach(function (id) {
        var inputEl = document.getElementById(id);
        if (inputEl) {
          inputEl.addEventListener('click', function () {
            if (typeof this.showPicker === 'function') {
              try { this.showPicker(); } catch (e) {}
            }
          });
        }
      });

      // 3. Live search teman (Nama atau #ID)
      var searchTemanInput = document.getElementById('search_teman');
      var searchStatusEl = document.getElementById('search_teman_status');
      var temanSelect = document.getElementById('id_teman');
      var searchTimeout = null;

      if (searchTemanInput && temanSelect) {
        searchTemanInput.addEventListener('input', function () {
          clearTimeout(searchTimeout);
          var q = this.value.trim();

          if (!q) {
            if (searchStatusEl) searchStatusEl.style.display = 'none';
            return;
          }

          searchTimeout = setTimeout(function () {
            fetch('{{ route("jadwal.searchTeman") }}?q=' + encodeURIComponent(q), {
              headers: { 'Accept': 'application/json' }
            })
            .then(function (res) { return res.json(); })
            .then(function (users) {
              if (users && users.length > 0) {
                users.forEach(function (user, idx) {
                  var displayText = user.nama + ' #' + user.id_user;
                  var existingOption = null;

                  for (var j = 0; j < temanSelect.options.length; j++) {
                    if (temanSelect.options[j].value == user.id_user) {
                      existingOption = temanSelect.options[j];
                      break;
                    }
                  }

                  if (!existingOption) {
                    var newOption = document.createElement('option');
                    newOption.value = user.id_user;
                    newOption.textContent = displayText;
                    temanSelect.appendChild(newOption);
                    existingOption = newOption;
                  }

                  if (idx === 0) {
                    existingOption.selected = true;
                  }
                });

                if (searchStatusEl) {
                  searchStatusEl.textContent = users.length + ' teman ditemukan dan ditambahkan ke pilihan.';
                  searchStatusEl.style.color = '#1e7e34';
                  searchStatusEl.style.display = 'block';
                }
              } else if (searchStatusEl) {
                searchStatusEl.textContent = 'Teman belajar tidak ditemukan.';
                searchStatusEl.style.color = '#ad2f34';
                searchStatusEl.style.display = 'block';
              }
            })
            .catch(function () {
              if (searchStatusEl) {
                searchStatusEl.textContent = 'Gagal mencari teman, silakan coba lagi.';
                searchStatusEl.style.color = '#ad2f34';
                searchStatusEl.style.display = 'block';
              }
            });
          }, 300);
        });
      }

      // 4. Kalender Sesi Belajar (#kalender)
      var calEvents = @json($calendarEvents);
      var eventsByDate = {};
      calEvents.forEach(function (ev) {
        if (!eventsByDate[ev.date]) eventsByDate[ev.date] = [];
        eventsByDate[ev.date].push(ev);
      });

      var calGrid = document.getElementById('calGrid');
      var calMonthLabel = document.getElementById('calMonthLabel');
      var calDetail = document.getElementById('calDetail');
      var calPrev = document.getElementById('calPrev');
      var calNext = document.getElementById('calNext');
      var monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

      var now = new Date();
      var viewYear = now.getFullYear();
      var viewMonth = now.getMonth();
      var selectedDate = null;

      function pad(n) { return String(n).padStart(2, '0'); }
      function escapeText(str) {
        return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
      }

      function renderCalendar() {
        if (!calGrid || !calMonthLabel) return;
        calMonthLabel.textContent = monthNames[viewMonth] + ' ' + viewYear;

        var firstDay = new Date(viewYear, viewMonth, 1).getDay();
        var daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
        var todayKey = now.getFullYear() + '-' + pad(now.getMonth() + 1) + '-' + pad(now.getDate());

        var html = '';
        for (var i = 0; i < firstDay; i++) {
          html += '<span class="jd-cal-day empty"></span>';
        }
        for (var d = 1; d <= daysInMonth; d++) {
          var key = viewYear + '-' + pad(viewMonth + 1) + '-' + pad(d);
          var list = eventsByDate[key] || [];
          var classes = ['jd-cal-day'];
          if (key === todayKey) classes.push('today');
          if (key === selectedDate) classes.push('selected');
          if (list.length > 0) {
            classes.push('has-event');
            var hasAccepted = list.some(function (x) { return x.status === 'accepted'; });
            classes.push(hasAccepted ? 'accepted' : 'pending');
          }
          html += '<button type="button" class="' + classes.join(' ') + '" data-date="' + key + '">' + d + '</button>';
        }
        calGrid.innerHTML = html;
      }

      function showDateDetail(dateKey) {
        selectedDate = dateKey;
        renderCalendar();
        var list = eventsByDate[dateKey] || [];
        if (list.length === 0) {
          calDetail.innerHTML = 'Tidak ada sesi belajar pada tanggal <b>' + escapeText(dateKey) + '</b>.';
          return;
        }
        calDetail.innerHTML = list.map(function (ev) {
          var statusLabel = ev.status === 'accepted' ? 'Disetujui' : 'Menunggu Konfirmasi';
          return '<div class="jd-cal-event-item">' +
            '<div><strong class="pj-bold">' + escapeText(ev.title) + '</strong> &middot; ' + escapeText(ev.time) +
            '<div style="font-size:11px;color:var(--color-text-sub)">Bersama ' + escapeText(ev.partner) + '</div></div>' +
            '<span class="jd-status-pill ' + ev.status + ' pj-semi">' + statusLabel + '</span>' +
          '</div>';
        }).join('');
      }

      if (calGrid) {
        calGrid.addEventListener('click', function (e) {
          var btn = e.target.closest('.jd-cal-day[data-date]');
          if (!btn) return;
          showDateDetail(btn.dataset.date);
        });
      }
      if (calPrev) {
        calPrev.addEventListener('click', function () {
          viewMonth--;
          if (viewMonth < 0) { viewMonth = 11; viewYear--; }
          renderCalendar();
        });
      }
      if (calNext) {
        calNext.addEventListener('click', function () {
          viewMonth++;
          if (viewMonth > 11) { viewMonth = 0; viewYear++; }
          renderCalendar();
        });
      }

      renderCalendar();
    });
  </script>
@endpush
