@extends('layouts.base')

@section('title', 'Validasi Sesi Belajar')
@section('meta-description', 'Foto dokumentasi sesi belajar real-time StudyMate.')

@section('body')
  <div class="vs" data-node-id="37:308">
    <header class="vs-top">
      <div class="vs-wrap vs-top-in">
        <div class="vs-top-left">
          <a class="vs-close" href="{{ route('jadwal') }}" aria-label="Tutup">
            <img src="{{ asset('image/ff7e8.svg') }}" width="12.8333" height="12.8333" alt="" />
          </a>
          <div>
            <h1 class="vs-title pj-bold">Foto Dokumentasi Sesi</h1>
            <p class="vs-subtitle in-reg"><span class="dot"></span>{{ $jadwal->nama_jadwal }} &bull; {{ optional($partner)->nama ?? 'Teman Belajar' }}</p>
          </div>
        </div>
        <span class="vs-chip pj-bold">
          <img src="{{ asset('image/e7446.svg') }}" width="9.33333" height="12.25" alt="" />Real-Time Only
        </span>
      </div>
    </header>

    <main class="vs-wrap vs-main">
      <section class="vs-banner">
        <span class="vs-banner-ico">
          <img src="{{ asset('image/cc842.svg') }}" width="12.6667" height="15.8333" alt="" />
        </span>
        <div>
          <h2 class="vs-banner-title pj-bold">
            {{ $sudahValidasi ? 'Sesi Sudah Tervalidasi (Perbarui Foto)' : 'Dokumentasi Kamera Wajib Aktif (+1 Streak)' }}
          </h2>
          <p class="vs-banner-text in-reg">
            @if($sudahValidasi)
              Sesi ini sudah memiliki dokumentasi foto. Kamu bisa mengambil ulang foto atau lanjutkan ke Upload Materi untuk menambah streak dari kuis.
            @else
              Ambil foto dokumentasi langsung dari kamera untuk validasi sesi (+1 streak). Ingin streak lebih tinggi? Lanjutkan upload materi &amp; kerjakan 10 soal kuis AI.
            @endif
          </p>
        </div>
      </section>

      <section class="vs-viewfinder" aria-label="Pratinjau kamera">
        <video id="video" class="vs-feed" autoplay playsinline muted></video>
        <canvas id="shot" class="vs-feed vs-shot" hidden></canvas>

        <div class="vs-vf-top">
          <span class="vs-live pj-bold" id="liveTag"><span class="dot"></span><span id="liveText">Menyiapkan Kamera...</span></span>
          <div class="vs-vf-controls">
            <button type="button" class="vs-round" id="flashBtn" aria-label="Flash" aria-pressed="false">
              <img src="{{ asset('image/c71ee.svg') }}" width="9" height="15" alt="" />
            </button>
            <button type="button" class="vs-round" id="flipBtn" aria-label="Ganti kamera">
              <img src="{{ asset('image/7f260.svg') }}" width="15" height="13.5" alt="" />
            </button>
          </div>
        </div>

        <div class="vs-guide" id="guide">
          <p class="vs-guide-title in-bold">
            <img src="{{ asset('image/80db2.svg') }}" width="16.5" height="12" alt="" />Area Dokumentasi Belajar
          </p>
          <p class="vs-guide-sub in-reg">Pastikan bukti kegiatan belajar terlihat jelas</p>
          <span class="cb tl"></span><span class="cb tr"></span><span class="cb bl"></span><span class="cb br"></span>
        </div>

        <div class="vs-vf-bottom">
          <span class="vs-af in-med"><span class="dot"></span>Auto-Focus Aktif</span>
        </div>
      </section>

      <section class="vs-controls">
        <p id="vsError" class="in-med" role="alert" hidden style="color:#b91c1c;background:#fef2f2;border:1px solid #fecaca;padding:10px 14px;border-radius:12px;font-size:12px;text-align:center;margin:0 0 8px"></p>

        <div class="vs-shutter-row">
          <button type="button" class="vs-side" id="retakeBtn" aria-label="Ambil ulang">
            <img src="{{ asset('image/f629e.svg') }}" width="15" height="17.5" alt="" />
          </button>
          <div class="vs-shutter-wrap">
            <button type="button" class="vs-shutter" id="shutterBtn" aria-label="Ambil foto">
              <span class="vs-shutter-in">
                <img src="{{ asset('image/1071f.svg') }}" width="21.6667" height="19.5" alt="" />
              </span>
            </button>
            <p class="vs-hint in-med" id="hint">Ketuk untuk mengambil foto dokumentasi</p>
          </div>
          <button type="button" class="vs-side" id="helpBtn" aria-label="Bantuan">
            <img src="{{ asset('image/d0b46.svg') }}" width="16.6667" height="16.6667" alt="" />
          </button>
        </div>

        <div class="vs-action">
          <button type="button" class="vs-submit pj-bold" id="submitBtn" disabled>
            <span id="submitText">{{ $sudahValidasi ? 'Simpan Foto Dokumentasi' : 'Verifikasi & Selesaikan Sesi (+1 Streak)' }}</span>
            <img src="{{ asset('image/952d8.svg') }}" width="15.8333" height="15.8333" alt="" />
          </button>
        </div>

        <p class="vs-secure in-reg">
          <img src="{{ asset('image/44b78.svg') }}" width="11.9167" height="11.375" alt="" />
          Sistem Validasi Akademik Terintegrasi &bull; StudyMate
        </p>
      </section>
    </main>
  </div>
@endsection

@push('scripts')
  <script>
    (function () {
      var video = document.getElementById('video');
      var canvas = document.getElementById('shot');
      var hint = document.getElementById('hint');
      var submit = document.getElementById('submitBtn');
      var submitText = document.getElementById('submitText');
      var liveText = document.getElementById('liveText');
      var liveTag = document.getElementById('liveTag');
      var errBox = document.getElementById('vsError');
      var csrfToken = document.querySelector('meta[name="csrf-token"]').content;
      var uploadUrl = @json(route('validasi.store', $jadwal));

      var facing = 'environment';
      var stream = null;
      var captured = false;

      function setHint(t) { hint.textContent = t; }
      function showError(msg) {
        errBox.textContent = msg;
        errBox.hidden = false;
      }
      function clearError() {
        errBox.hidden = true;
      }

      function startCamera() {
        clearError();
        if (stream) stream.getTracks().forEach(function (t) { t.stop(); });
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
          setHint('Kamera tidak didukung di browser atau perangkat ini.');
          liveTag.classList.add('off');
          liveText.textContent = 'Kamera Nonaktif';
          showError('Izin kamera diperlukan untuk melakukan validasi sesi belajar.');
          return;
        }
        navigator.mediaDevices.getUserMedia({ video: { facingMode: facing }, audio: false })
          .then(function (s) {
            stream = s;
            video.srcObject = s;
            liveTag.classList.remove('off');
            liveText.textContent = 'Kamera Aktif';
            if (!captured) setHint('Ketuk tombol kamera untuk mengambil foto dokumentasi');
          })
          .catch(function () {
            liveTag.classList.add('off');
            liveText.textContent = 'Kamera Nonaktif';
            setHint('Akses kamera ditolak');
            showError('Izin kamera diperlukan untuk melakukan validasi sesi belajar.');
          });
      }

      document.getElementById('shutterBtn').addEventListener('click', function () {
        clearError();
        if (!video.videoWidth) {
          setHint('Kamera belum siap, pastikan izin kamera sudah diberikan.');
          return;
        }
        var maxW = 1280;
        var scale = video.videoWidth > maxW ? (maxW / video.videoWidth) : 1;
        canvas.width = Math.round(video.videoWidth * scale);
        canvas.height = Math.round(video.videoHeight * scale);
        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
        canvas.hidden = false;
        captured = true;
        submit.disabled = false;
        setHint('Foto diambil. Ketuk tombol kiri untuk mengulang atau verifikasi di bawah.');
      });

      document.getElementById('retakeBtn').addEventListener('click', function () {
        clearError();
        canvas.hidden = true;
        captured = false;
        submit.disabled = true;
        setHint('Ketuk tombol kamera untuk mengambil foto dokumentasi');
      });

      document.getElementById('flipBtn').addEventListener('click', function () {
        facing = facing === 'environment' ? 'user' : 'environment';
        startCamera();
      });

      document.getElementById('flashBtn').addEventListener('click', function () {
        var btn = this;
        var on = btn.getAttribute('aria-pressed') !== 'true';
        var track = stream && stream.getVideoTracks()[0];
        if (track && track.applyConstraints) {
          track.applyConstraints({ advanced: [{ torch: on }] }).catch(function () {});
        }
        btn.setAttribute('aria-pressed', String(on));
      });

      document.getElementById('helpBtn').addEventListener('click', function () {
        setHint('Arahkan kamera ke kegiatan/catatan belajarmu, lalu ketuk tombol kamera.');
      });

      submit.addEventListener('click', function () {
        if (!captured) return;
        clearError();
        submit.disabled = true;
        submitText.textContent = 'Mengunggah dokumentasi...';

        canvas.toBlob(function (blob) {
          if (!blob) {
            submit.disabled = false;
            submitText.textContent = 'Verifikasi & Selesaikan Sesi';
            showError('Gagal memproses gambar kamera. Silakan ambil foto ulang.');
            return;
          }

          var formData = new FormData();
          formData.append('foto', blob, 'dokumentasi-sesi-{{ $jadwal->id_jadwal }}.jpg');

          fetch(uploadUrl, {
            method: 'POST',
            headers: {
              'X-CSRF-TOKEN': csrfToken,
              'Accept': 'application/json'
            },
            body: formData
          })
          .then(function (res) {
            return res.json().then(function (data) {
              return { ok: res.ok, data: data };
            });
          })
          .then(function (result) {
            if (!result.ok || !result.data.success) {
              throw new Error(result.data.message || 'Gagal memuat validasi data, silahkan coba lagi.');
            }
            if (stream) stream.getTracks().forEach(function (t) { t.stop(); });
            submitText.textContent = result.data.streak_added > 0
              ? 'Tervalidasi (+1 Streak)!'
              : 'Dokumentasi Tersimpan!';
            setTimeout(function () {
              window.location.href = result.data.redirect || '{{ route("history.index") }}';
            }, 850);
          })
          .catch(function (err) {
            submit.disabled = false;
            submitText.textContent = 'Verifikasi & Selesaikan Sesi';
            showError(err.message || 'Gagal memuat validasi data, silahkan coba lagi.');
          });
        }, 'image/jpeg', 0.88);
      });

      startCamera();
    })();
  </script>
@endpush
