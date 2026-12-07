@extends('layouts.app')

@section('title', 'History Pembelajaran')
@section('page-class', 'jadwal-page')
@section('main-class', 'jd-main')

@section('content')
  <div class="hs-top-row">
    <a class="hs-back pj-semi" href="{{ route('jadwal') }}">
      &larr; Kembali ke Jadwal
    </a>
  </div>

  <div class="jd-intro">
    <div class="jd-eyebrow-row">
      <span class="jd-eyebrow pj-bold">Arsip Aktivitas Belajar</span>
      <span class="jd-reminder-pill pj-bold">
        Total {{ $totalStreak }} Streak
      </span>
    </div>
    <h1 class="jd-title pj-xbold">History Pembelajaran</h1>
    <p class="jd-lead in-reg">Rekam jejak foto dokumentasi sesi belajar dan nilai kuis AI dari setiap pembelajaranmu.</p>
  </div>

  @if(session('success'))
    <div class="jd-flash success in-med">
      {{ session('success') }}
    </div>
  @endif

  @if(session('info'))
    <div class="jd-flash success in-med" style="background:#eff6ff;border-color:#93c5fd;color:#1e40af">
      {{ session('info') }}
    </div>
  @endif

  {{-- Ringkasan Statistik Pembelajaran --}}
  <section class="hs-stats" aria-label="Ringkasan Pembelajaran">
    <div class="hs-stat-card">
      <span class="hs-stat-num pj-xbold">{{ $totalSesiTervalidasi }}</span>
      <span class="hs-stat-lbl in-reg">Sesi Terdokumentasi</span>
    </div>
    <div class="hs-stat-card">
      <span class="hs-stat-num pj-xbold">{{ $totalKuisSelesai }}</span>
      <span class="hs-stat-lbl in-reg">Kuis Selesai</span>
    </div>
    <div class="hs-stat-card">
      <span class="hs-stat-num pj-xbold">{{ $rataRataSkor }}</span>
      <span class="hs-stat-lbl in-reg">Rata-rata Nilai</span>
    </div>
    <div class="hs-stat-card accent">
      <span class="hs-stat-num pj-xbold">{{ $totalStreak }}</span>
      <span class="hs-stat-lbl in-reg">Total Streak</span>
    </div>
  </section>

  {{-- Daftar History Pembelajaran --}}
  <section aria-labelledby="riwayatHeading" style="display:flex;flex-direction:column;gap:10px">
    <div class="jd-sec-head">
      <div>
        <h2 id="riwayatHeading" class="jd-h2 pj-bold">Riwayat Sesi Belajar</h2>
        <p class="jd-sub in-reg">{{ $riwayatSesi->count() }} sesi tercatat</p>
      </div>
    </div>

    @if($riwayatSesi->isEmpty())
      <div class="session" style="padding:28px 18px;text-align:center;color:var(--color-text-sub)">
        <p class="pj-semi" style="margin:0 0 6px;color:var(--color-text)">Belum ada history pembelajaran</p>
        <p class="in-reg" style="margin:0 0 14px;font-size:12px">
          Ambil foto dokumentasi sesi atau unggah materi untuk mengerjakan kuis AI dari halaman Jadwal.
        </p>
        <a class="up-btn solid pj-semi" href="{{ route('jadwal') }}" style="display:inline-flex;padding:10px 18px">
          Buka Halaman Jadwal
        </a>
      </div>
    @else
      <ul class="hs-list">
        @foreach($riwayatSesi as $sesi)
          @php
            $carbonTgl = \Carbon\Carbon::parse($sesi->tanggal);
            $isPembuat = $sesi->id_pembuat === auth()->id();
            $partner = $isPembuat ? $sesi->teman : $sesi->pembuat;
            $partnerName = optional($partner)->nama ?? 'Teman Belajar';
            $initials = collect(explode(' ', $partnerName))->take(2)->map(fn($w) => strtoupper(substr($w, 0, 1)))->join('');
            $hasPhoto = $sesi->status_validasi === 'tervalidasi' && !empty($sesi->foto_realtime);
            $kuis = $sesi->kuisForUser(auth()->id());
            $kuisDone = $kuis && $kuis->status_pengerjaan === 'selesai';
            $totalEarnedStreak = ($hasPhoto ? 1 : 0) + ($kuisDone ? $kuis->bonus_streak : 0);
          @endphp
          <li class="hs-card">
            <div class="hs-card-head">
              <div class="session-top" style="flex:1;min-width:0">
                <div class="date-box">
                  <span class="m pj-bold">{{ strtoupper($carbonTgl->translatedFormat('M')) }}</span>
                  <span class="d pj-xbold">{{ $carbonTgl->format('d') }}</span>
                  <span class="w pj-semi">{{ $sesi->hari }}</span>
                </div>
                <div class="session-info">
                  <p class="partner pj-bold">
                    <span class="initials">{{ $initials }}</span>{{ $partnerName }}
                    @if($totalEarnedStreak > 0)
                      <span class="jd-status-pill accepted pj-semi">+{{ $totalEarnedStreak }} Streak</span>
                    @endif
                  </p>
                  <h3 class="jd-h2 pj-bold" style="margin:0">{{ $sesi->nama_jadwal }}</h3>
                  <p class="session-meta in-reg">
                    <span>{{ $carbonTgl->translatedFormat('d F Y') }}</span>
                    &bull;
                    <span>{{ \Carbon\Carbon::parse($sesi->waktu)->format('H.i') }} WIB</span>
                  </p>
                </div>
              </div>
            </div>

            <div class="hs-body">
              {{-- Dokumentasi Foto --}}
              <div class="hs-block">
                <div class="hs-block-head">
                  <span class="pj-bold hs-block-title">Foto Dokumentasi</span>
                  @if($hasPhoto)
                    <span class="jd-status-pill accepted pj-semi">Tervalidasi (+1 Streak)</span>
                  @else
                    <span class="jd-status-pill pending pj-semi">Belum Ada Foto</span>
                  @endif
                </div>

                @if($hasPhoto)
                  <button
                    type="button"
                    class="hs-photo-thumb"
                    data-lightbox-src="{{ asset('storage/' . $sesi->foto_realtime) }}"
                    data-lightbox-caption="{{ $sesi->nama_jadwal }} — {{ $carbonTgl->translatedFormat('d F Y') }}"
                    aria-label="Perbesar foto dokumentasi {{ $sesi->nama_jadwal }}"
                  >
                    <img src="{{ asset('storage/' . $sesi->foto_realtime) }}" alt="Dokumentasi {{ $sesi->nama_jadwal }}" loading="lazy" />
                    <span class="hs-photo-zoom pj-semi">Ketuk untuk memperbesar</span>
                  </button>
                @else
                  <div class="hs-empty-box in-reg">
                    <p style="margin:0 0 8px">Belum ada foto dokumentasi untuk sesi ini.</p>
                    <a class="up-btn pj-semi" href="{{ route('validasi.show', $sesi) }}" style="display:inline-flex">Ambil Foto (+1 Streak)</a>
                  </div>
                @endif
              </div>

              {{-- Hasil Kuis AI --}}
              <div class="hs-block">
                <div class="hs-block-head">
                  <span class="pj-bold hs-block-title">Evaluasi Kuis AI (10 Soal)</span>
                  @if($kuisDone)
                    <span class="jd-status-pill accepted pj-semi">Selesai (+{{ $kuis->bonus_streak }} Streak)</span>
                  @elseif($kuis)
                    <span class="jd-status-pill invite pj-semi">Belum Dikerjakan</span>
                  @else
                    <span class="jd-status-pill pending pj-semi">Belum Upload Materi</span>
                  @endif
                </div>

                @if($kuisDone)
                  <div class="hs-quiz-box">
                    <div class="hs-quiz-score-wrap">
                      <span class="hs-quiz-score pj-xbold">{{ $kuis->skor }}</span>
                      <span class="hs-quiz-max in-reg">/ 100</span>
                    </div>
                    <div class="hs-quiz-info">
                      <p class="pj-semi" style="margin:0 0 2px;font-size:13px;color:var(--color-text)">{{ $kuis->judul_kuis }}</p>
                      <p class="in-reg" style="margin:0;font-size:11px;color:var(--color-text-sub)">
                        Selesai {{ $kuis->tanggal_selesai ? $kuis->tanggal_selesai->translatedFormat('d M Y, H.i') . ' WIB' : '-' }}
                      </p>
                      <p class="pj-semi" style="margin:4px 0 0;font-size:11px;color:#166534">
                        Bonus dari nilai kuis: +{{ $kuis->bonus_streak }} Streak
                      </p>
                    </div>
                  </div>
                @elseif($kuis)
                  <div class="hs-empty-box in-reg">
                    <p style="margin:0 0 8px">Kuis <strong>{{ $kuis->judul_kuis }}</strong> siap dikerjakan untuk menambah streak.</p>
                    <a class="up-btn solid pj-semi" href="{{ route('kuis.show', $kuis) }}" style="display:inline-flex">Kerjakan Kuis Sekarang</a>
                  </div>
                @else
                  <div class="hs-empty-box in-reg">
                    <p style="margin:0 0 8px">Unggah dokumen materi (PDF/DOC) untuk mengerjakan 10 soal kuis dan menambah streak.</p>
                    <a class="up-btn solid pj-semi" href="{{ route('materi.show', $sesi) }}" style="display:inline-flex">Upload Materi</a>
                  </div>
                @endif
              </div>
            </div>
          </li>
        @endforeach
      </ul>
    @endif
  </section>

  {{-- Modal Lightbox Foto Dokumentasi --}}
  <div class="hs-lightbox" id="hsLightbox" hidden role="dialog" aria-modal="true" aria-label="Pratinjau Foto Dokumentasi">
    <div class="hs-lightbox-inner">
      <button type="button" class="hs-lightbox-close pj-bold" id="hsLightboxClose" aria-label="Tutup">&times;</button>
      <img id="hsLightboxImg" src="" alt="Foto Dokumentasi" />
      <p id="hsLightboxCaption" class="in-med"></p>
    </div>
  </div>
@endsection

@push('scripts')
  <script>
    (function () {
      var box = document.getElementById('hsLightbox');
      var img = document.getElementById('hsLightboxImg');
      var cap = document.getElementById('hsLightboxCaption');
      var closeBtn = document.getElementById('hsLightboxClose');

      if (!box || !img) return;

      document.querySelectorAll('[data-lightbox-src]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          img.src = btn.dataset.lightboxSrc;
          cap.textContent = btn.dataset.lightboxCaption || '';
          box.hidden = false;
        });
      });

      function closeModal() {
        box.hidden = true;
        img.src = '';
      }

      if (closeBtn) closeBtn.addEventListener('click', closeModal);
      box.addEventListener('click', function (e) {
        if (e.target === box) closeModal();
      });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !box.hidden) closeModal();
      });
    })();
  </script>
@endpush
