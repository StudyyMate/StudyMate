@extends('layouts.subpage')

@section('title', 'Upload Materi Belajar')
@section('page-title', 'Upload Materi Belajar')
@section('page-caption', 'Unggah dokumen PDF/DOC untuk kuis AI (10 soal)')
@section('back-url', route('jadwal'))
@section('main-class', 'mt-main')

@section('content')
  @php
    $partnerName = optional($partner)->nama ?? 'Teman Belajar';
    $initials = collect(explode(' ', $partnerName))->take(2)->map(fn($w) => strtoupper(substr($w, 0, 1)))->join('');
    $carbonTgl = \Carbon\Carbon::parse($jadwal->tanggal);
    $kuisSelesai = $existingKuis && $existingKuis->status_pengerjaan === 'selesai';
  @endphp

  <section class="mt-session">
    <div class="row-between">
      <span class="kicker pj-bold">
        <img src="{{ asset('image/e7cd5.svg') }}" width="14.6667" height="10.6667" alt="" />Sesi Belajar
      </span>
      <span class="partner-pill pj-bold">
        <span class="ini in-semi">{{ $initials }}</span>{{ $partnerName }}<span class="dot6"></span>
      </span>
    </div>
    <div class="row-between" style="align-items:flex-end">
      <div>
        <h2 class="mt-name pj-semi">{{ $jadwal->nama_jadwal }}</h2>
        <p class="mt-date in-reg">
          <img src="{{ asset('image/9be1e.svg') }}" width="10.5" height="11.6667" alt="" />
          {{ $jadwal->hari }}, {{ $carbonTgl->translatedFormat('d M Y') }} &bull; {{ \Carbon\Carbon::parse($jadwal->waktu)->format('H.i') }} WIB
        </p>
      </div>
      <span class="modul pj-bold" style="margin-bottom:4px">
        <img src="{{ asset('image/49576.svg') }}" width="8.66667" height="10.8333" alt="" />10 Soal AI
      </span>
    </div>
  </section>

  @if($kuisSelesai)
    <section class="mt-card" style="text-align:center;padding:24px 18px">
      <h2 class="pj-bold" style="margin:0 0 6px;font-size:16px;color:var(--color-text)">Kuis Sesi Ini Sudah Selesai</h2>
      <p class="in-reg" style="margin:0 0 14px;font-size:13px;color:var(--color-text-sub)">
        Skor akhir kamu: <strong>{{ $existingKuis->skor }}/100</strong> (+{{ $existingKuis->bonus_streak }} Streak). Kamu bisa melihat dokumentasi dan hasil kuis di halaman History.
      </p>
      <a class="quiz-btn pj-semi" href="{{ route('history.index') }}" style="display:inline-flex;padding:12px 20px">
        Lihat History Pembelajaran
      </a>
    </section>
  @else
    @if($existingKuis)
      <section class="jd-flash success in-med" style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap">
        <span>Kuis <strong>{{ $existingKuis->judul_kuis }}</strong> sudah siap dikerjakan.</span>
        <a href="{{ route('kuis.show', $existingKuis) }}" class="pj-bold" style="color:#166534;text-decoration:underline">Lanjut Kerjakan Kuis &rarr;</a>
      </section>
    @endif

    <section class="mt-card">
      <div class="mt-doc-header pj-semi">
        <img src="{{ asset('image/6ba6a.svg') }}" width="13" height="16" alt="" />
        <span>Dokumen Materi (PDF, DOC, DOCX)</span>
      </div>

      <label class="drop" id="drop">
        <span class="glow1"></span><span class="glow2"></span>
        <span class="cloud"><img src="{{ asset('image/55feb.svg') }}" width="25.6667" height="18.6667" alt="" /></span>
        <h2 class="pj-semi">Tarik file dokumen ke sini atau ketuk layar</h2>
        <p class="in-reg">Unggah modul kuliah atau ringkasan belajar untuk dibuatkan 10 soal kuis AI demi menambah poin streak</p>
        <span class="formats pj-bold">
          <span class="fmt">PDF</span>
          <span class="fmt">DOC</span>
          <span class="fmt">DOCX</span>
          <span class="fmt max">Maks 5 MB</span>
        </span>
        <span class="pick pj-semi">
          <img src="{{ asset('image/eee2d.svg') }}" width="15" height="15" alt="" />Pilih Dokumen dari Perangkat
        </span>
        <input type="file" id="fileInput" name="materi" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document" hidden />
      </label>

      <p id="mtError" class="in-med" role="alert" hidden style="color:#b91c1c;background:#fef2f2;border:1px solid #fecaca;padding:10px 14px;border-radius:12px;font-size:12px;margin:10px 0 0"></p>
    </section>

    <section class="file-card" id="fileCard" hidden>
      <div class="file-row">
        <div class="file-left">
          <span class="pdf-badge"><img src="{{ asset('image/3a46f.svg') }}" width="21.6667" height="21.6667" alt="" /></span>
          <div class="file-meta">
            <div class="file-name-row">
              <p class="file-name pj-semi" id="fName">-</p>
              <span class="siap in-semi" id="fStatus">SIAP</span>
            </div>
            <p class="file-size in-reg" id="fSize">0 MB</p>
          </div>
        </div>
        <div class="file-actions">
          <button type="button" aria-label="Lihat pratinjau" id="previewBtn">
            <img src="{{ asset('image/942ce.svg') }}" width="16" height="16" alt="" />
          </button>
          <button type="button" aria-label="Hapus dokumen" id="removeBtn">
            <img src="{{ asset('image/581c9.svg') }}" width="12" height="13.5" alt="" />
          </button>
        </div>
      </div>
      <div class="bar"><span id="fBar"></span></div>
      <div class="ai">
        <span class="ai-ico"><img src="{{ asset('image/28885.svg') }}" width="14.6667" height="14.6667" alt="" /></span>
        <p class="in-reg" id="aiStatusText">
          <b class="pj-bold">AI StudyMate siap</b> menganalisis dokumen ini dan membuat <b>10 soal kuis pilihan ganda</b>.
        </p>
      </div>
    </section>

    <div class="float-bar">
      <div class="sub-wrap">
        <div class="inner">
          <button type="button" class="quiz-btn pj-semi" id="quizBtn" disabled>
            <span id="quizBtnText">Buat &amp; Kerjakan Kuis (10 Soal)</span>
            <img src="{{ asset('image/85d78.svg') }}" width="5.55" height="9" alt="" />
          </button>
        </div>
      </div>
    </div>
  @endif
@endsection

@push('scripts')
  <script>
    (function () {
      var input = document.getElementById('fileInput');
      var drop = document.getElementById('drop');
      var card = document.getElementById('fileCard');
      var quizBtn = document.getElementById('quizBtn');
      var quizBtnText = document.getElementById('quizBtnText');
      var bar = document.getElementById('fBar');
      var errBox = document.getElementById('mtError');
      var aiStatusText = document.getElementById('aiStatusText');
      var csrfToken = document.querySelector('meta[name="csrf-token"]').content;
      var uploadUrl = @json(route('materi.upload', $jadwal));

      if (!input || !drop || !quizBtn) return;

      var selectedFile = null;
      var previewUrl = null;
      var isUploading = false;

      function showError(msg) {
        errBox.textContent = msg;
        errBox.hidden = false;
      }
      function clearError() {
        errBox.hidden = true;
      }

      function showFile(file) {
        clearError();
        var ext = (file.name.split('.').pop() || '').toLowerCase();
        if (['pdf', 'doc', 'docx'].indexOf(ext) === -1) {
          showError('Format file tidak didukung. Hanya menerima dokumen PDF, DOC, atau DOCX.');
          return;
        }
        if (file.size > 5 * 1024 * 1024) {
          showError('Ukuran file maksimal 5 MB.');
          return;
        }

        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = URL.createObjectURL(file);
        selectedFile = file;

        document.getElementById('fName').textContent = file.name;
        document.getElementById('fSize').textContent = (file.size / 1048576).toFixed(2) + ' MB • ' + ext.toUpperCase();
        var status = document.getElementById('fStatus');
        status.textContent = 'SIAP';
        card.hidden = false;
        quizBtn.disabled = false;
        bar.style.transition = 'none';
        bar.style.width = '0%';
        requestAnimationFrame(function () {
          bar.style.transition = '';
          bar.style.width = '100%';
        });
      }

      input.addEventListener('change', function () {
        if (input.files[0]) showFile(input.files[0]);
        input.value = '';
      });

      ['dragenter', 'dragover'].forEach(function (ev) {
        drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('over'); });
      });
      ['dragleave', 'drop'].forEach(function (ev) {
        drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('over'); });
      });
      drop.addEventListener('drop', function (e) {
        if (e.dataTransfer.files[0]) showFile(e.dataTransfer.files[0]);
      });

      document.getElementById('removeBtn').addEventListener('click', function () {
        if (isUploading) return;
        selectedFile = null;
        card.hidden = true;
        quizBtn.disabled = true;
        clearError();
        if (previewUrl) { URL.revokeObjectURL(previewUrl); previewUrl = null; }
      });

      document.getElementById('previewBtn').addEventListener('click', function () {
        if (previewUrl) window.open(previewUrl, '_blank');
      });

      quizBtn.addEventListener('click', function () {
        if (!selectedFile || isUploading) return;
        clearError();
        isUploading = true;
        quizBtn.disabled = true;
        quizBtnText.textContent = 'AI sedang menyusun 10 soal...';
        document.getElementById('fStatus').textContent = 'MEMPROSES AI';
        aiStatusText.innerHTML = '<b class="pj-bold">Sedang memproses dengan Gemini AI...</b> Mohon tunggu beberapa detik, materi sedang dianalisis menjadi 10 soal kuis.';

        var formData = new FormData();
        formData.append('materi', selectedFile);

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
            throw new Error(result.data.message || 'Gagal memproses materi dengan AI. Silakan coba lagi.');
          }
          document.getElementById('fStatus').textContent = 'KUIS SIAP';
          quizBtnText.textContent = 'Membuka Kuis...';
          window.location.href = result.data.redirect;
        })
        .catch(function (err) {
          isUploading = false;
          quizBtn.disabled = false;
          quizBtnText.textContent = 'Buat & Kerjakan Kuis (10 Soal)';
          document.getElementById('fStatus').textContent = 'GAGAL';
          aiStatusText.innerHTML = '<b class="pj-bold">Gagal membuat kuis.</b> Periksa file atau coba unggah ulang beberapa saat lagi.';
          showError(err.message || 'Gagal memuat validasi data, silahkan coba lagi.');
        });
      });
    })();
  </script>
@endpush
