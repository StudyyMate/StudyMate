@extends('layouts.subpage')

@section('title', $kuis->judul_kuis)
@section('page-title', 'Quiz Execution')
@section('back-url', $jadwal ? route('materi.show', $jadwal) : route('jadwal'))
@section('subpage-class', 'kz' . ($isCompleted ? ' finished' : ''))
@section('subpage-attrs', 'id="kz"')
@section('subwrap-attrs', 'style="height:56px"')
@section('subtop-left-attrs', 'style="gap:4px"')
@section('subtitle-attrs', 'style="line-height:24px"')

@section('content')
  @php
    $totalSoal = count($questionsForClient);
    $partnerName = optional($partner)->nama ?? 'Teman Belajar';
    $partnerInitials = collect(explode(' ', $partnerName))->take(2)->map(fn($w) => strtoupper(substr($w, 0, 1)))->join('');
  @endphp

  <div class="kz-top-bar">
    <div class="kz-top-left">
      <a class="kz-exit" href="{{ route('jadwal') }}" aria-label="Keluar dari kuis">
        <img src="{{ asset('image/8625a.svg') }}" width="11.6667" height="11.6667" alt="" />
      </a>
      <div style="min-width:0">
        <p class="kz-kicker pj-bold">Quiz Session &bull; AI StudyMate</p>
        <h2 class="kz-name pj-semi">{{ $kuis->judul_kuis }}</h2>
      </div>
    </div>
    <span class="timer pj-bold" id="timer">
      <img src="{{ asset('image/bcf2b.svg') }}" width="12.6406" height="14.8667" alt="" />
      <span id="timeText">15:00</span>
    </span>
  </div>

  <div class="quiz-body">
    <div class="kz-progress">
      <div class="row-between">
        <p class="kz-count pj-semi">Soal <b id="qNum" style="font-weight:inherit">1</b> <span>dari {{ $totalSoal }}</span></p>
        <span class="xp pj-bold">
          <img src="{{ asset('image/3f35a.svg') }}" width="9.33333" height="11.6667" alt="" />Bonus hingga +10 Streak
        </span>
      </div>
      <div class="track"><span id="track" style="width:10%"></span></div>
    </div>

    <section class="q-card">
      <div class="row-between">
        <span class="topic pj-bold" id="qTopic">-</span>
        <span class="weight pj-bold">
          <img src="{{ asset('image/f8fb8.svg') }}" width="13.3333" height="13.3333" alt="" />
          <span id="qWeight">Bobot: Sedang</span>
        </span>
      </div>
      <p class="q-text in-med" id="qText">Memuat soal...</p>
      <div class="code" id="qCode" hidden>
        <div class="row-between">
          <span class="code-file pj-semi"><img src="{{ asset('image/f408c.svg') }}" width="11.6667" height="9.33333" alt="" />cuplikan_materi</span>
          <span class="code-lang pj-bold">CODE</span>
        </div>
        <pre class="mono" id="qCodeText"></pre>
      </div>
    </section>

    <ul class="options" id="options" role="radiogroup" aria-label="Pilihan jawaban"></ul>

    <div class="qnav" id="qnav" aria-label="Navigasi soal"></div>

    @if($partner)
      <div class="peer">
        <div class="l">
          <span class="ini pj-bold">{{ $partnerInitials }}</span>
          <p class="in-semi">{{ $partnerName }}<span class="in-reg"> adalah teman belajar pada sesi ini.</span></p>
        </div>
        <span class="at pj-semi">{{ $totalSoal }} Soal</span>
      </div>
    @endif

    <p id="kzError" class="in-med" role="alert" hidden style="color:#b91c1c;background:#fef2f2;border:1px solid #fecaca;padding:10px 14px;border-radius:12px;font-size:12px;text-align:center"></p>
  </div>

  <section class="result" aria-live="polite">
    <p class="kz-kicker pj-bold">Kuis Selesai</p>
    <p class="score pj-xbold" id="score">{{ $isCompleted ? ($kuis->skor . '/100') : '0/100' }}</p>
    <p class="in-med" id="correctText" style="margin:0 0 4px">
      @if($isCompleted)
        Nilai akhir tersimpan di riwayat pembelajaranmu.
      @endif
    </p>
    <p class="in-reg" id="streakText">
      @if($isCompleted)
        Kamu mendapat +{{ $kuis->bonus_streak }} Streak dari kuis ini.
      @else
        Menghitung skor &amp; poin streak...
      @endif
    </p>
    <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap;margin-top:12px">
      <a class="pj-bold" href="{{ route('history.index') }}">Lihat History Pembelajaran</a>
      <a class="pj-bold" href="{{ route('jadwal') }}" style="background:#eef2f7;color:var(--color-text)">Kembali ke Jadwal</a>
    </div>
  </section>

  <div class="kz-bottom">
    <div class="sub-wrap">
      <button type="button" class="kz-prev pj-bold" id="prevBtn">
        <img src="{{ asset('image/116ac.svg') }}" width="5.55" height="9" alt="" />Sebelumnya
      </button>
      <button type="button" class="kz-next pj-bold" id="nextBtn">
        <span id="nextLabel">Lanjut Soal</span>
        <img src="{{ asset('image/6fc5a.svg') }}" width="5.55" height="9" alt="" />
      </button>
    </div>
  </div>
@endsection

@push('scripts')
  <script>
    (function () {
      var Q = @json($questionsForClient);
      var isAlreadyDone = @json($isCompleted);
      var submitUrl = @json(route('kuis.submit', $kuis));
      var csrfToken = document.querySelector('meta[name="csrf-token"]').content;

      if (!Q || Q.length === 0 || isAlreadyDone) return;

      var answers = Q.map(function () { return null; });
      var cur = 0;
      var keys = ['A', 'B', 'C', 'D'];
      var submitting = false;
      var $ = function (id) { return document.getElementById(id); };

      function escapeHtml(str) {
        return String(str || '')
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;');
      }

      function render() {
        var q = Q[cur];
        $('qNum').textContent = cur + 1;
        $('track').style.width = ((cur + 1) / Q.length * 100) + '%';
        $('qTopic').textContent = q.topic || 'Materi Belajar';
        $('qWeight').textContent = 'Bobot: ' + (q.weight || 'Sedang');
        $('qText').textContent = q.text || '';
        $('qCode').hidden = !q.code;
        if (q.code) $('qCodeText').textContent = q.code;

        $('options').innerHTML = (q.opts || []).map(function (o, i) {
          return '<li><button type="button" class="opt" role="radio" data-i="' + i + '" aria-checked="' + (answers[cur] === i) + '">' +
            '<span class="l"><span class="key pj-bold">' + keys[i] + '</span><span class="label">' + escapeHtml(o) + '</span></span>' +
            '<span class="radio"><img src="{{ asset("image/09465.svg") }}" width="10.8667" height="8.01667" alt="" /></span></button></li>';
        }).join('');

        $('qnav').innerHTML = Q.map(function (_, i) {
          var cls = (answers[i] !== null ? 'done ' : '') + (i === cur ? 'active' : '');
          return '<button type="button" class="' + cls + '" data-q="' + i + '" aria-label="Soal ' + (i + 1) + '">' + (i + 1) +
            '<img class="ok" src="{{ asset("image/4f187.svg") }}" width="10.8333" height="10.8333" alt="" /><span class="cur"></span></button>';
        }).join('');

        $('prevBtn').disabled = cur === 0;
        $('nextLabel').textContent = cur === Q.length - 1 ? 'Submit Kuis' : 'Lanjut Soal';
      }

      $('options').addEventListener('click', function (e) {
        var b = e.target.closest('.opt');
        if (!b || submitting) return;
        answers[cur] = Number(b.dataset.i);
        render();
      });

      $('qnav').addEventListener('click', function (e) {
        var b = e.target.closest('button');
        if (!b || submitting) return;
        cur = Number(b.dataset.q);
        render();
      });

      $('prevBtn').addEventListener('click', function () {
        if (cur > 0 && !submitting) { cur--; render(); }
      });

      $('nextBtn').addEventListener('click', function () {
        if (submitting) return;
        if (cur < Q.length - 1) {
          cur++;
          render();
          window.scrollTo({ top: 0, behavior: 'smooth' });
          return;
        }
        var empty = answers.indexOf(null);
        if (empty > -1 && !confirm('Masih ada soal yang belum dijawab. Selesaikan dan kirim kuis sekarang?')) {
          cur = empty;
          render();
          return;
        }
        finish();
      });

      function finish() {
        if (submitting) return;
        submitting = true;
        clearInterval(tick);
        $('kzError').hidden = true;
        $('nextBtn').disabled = true;
        $('prevBtn').disabled = true;
        $('nextLabel').textContent = 'Menyimpan...';

        fetch(submitUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json'
          },
          body: JSON.stringify({ answers: answers })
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
          var d = result.data;
          $('score').textContent = d.skor + '/100';
          $('correctText').textContent = 'Jawaban benar: ' + d.correct + ' dari ' + d.total + ' soal.';
          $('streakText').textContent = d.bonus_streak > 0
            ? 'Selamat! Kamu mendapat +' + d.bonus_streak + ' Streak tambahan (Total streak: ' + d.total_streak + ').'
            : 'Skor 0 belum menambah streak tambahan (Total streak: ' + d.total_streak + ').';
          var kzRoot = $('kz') || document.querySelector('.sub-page');
          if (kzRoot) kzRoot.classList.add('finished');
          window.scrollTo({ top: 0 });
        })
        .catch(function (err) {
          submitting = false;
          $('nextBtn').disabled = false;
          $('prevBtn').disabled = cur === 0;
          $('nextLabel').textContent = 'Submit Kuis';
          $('kzError').textContent = err.message || 'Gagal memuat validasi data, silahkan coba lagi.';
          $('kzError').hidden = false;
        });
      }

      var left = 15 * 60;
      var tick = setInterval(function () {
        left--;
        $('timeText').textContent = String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0');
        if (left <= 60) $('timer').classList.add('low');
        if (left <= 0) finish();
      }, 1000);

      render();
    })();
  </script>
@endpush
