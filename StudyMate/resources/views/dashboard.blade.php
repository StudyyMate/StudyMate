@extends('layouts.app')

@section('title', 'Dashboard')
@section('meta-description', 'Dashboard StudyMate - Temukan teman belajar, pantau peringkat streak, dan rekomendasi studi terkini.')

@section('content')
  <div class="greet">
    <div class="greet-copy">
      <h1 class="pj-bold">Halo, {{ auth()->user()->nama ?? 'Siswa' }}.</h1>
    </div>
    <a class="find-btn pj-semi" href="{{ route('cari') }}">
      <img src="{{ asset('image/78380.svg') }}" width="13.5" height="13.5" alt="" />Cari Teman Belajar
    </a>
  </div>

  {{-- Section Rekomendasi Teman Belajar (Content-Based Filtering / Usecase 5 SKPL) --}}
  <section aria-labelledby="rek">
    <div class="sec-head">
      <h2 id="rek" class="pj-bold">Rekomendasi Teman Belajar</h2>
      <a class="pj-semi" href="{{ route('rekomendasi.semua') }}">Lihat semua</a>
    </div>

    @if(isset($recommendations) && $recommendations->count() > 0)
      <div class="rail">
        @foreach($recommendations as $rec)
          @php
            $recLokasi = is_array($rec->lokasi) ? $rec->lokasi : json_decode($rec->lokasi ?? '[]', true);
            $recKota = $recLokasi['kota'] ?? ($recLokasi['provinsi'] ?? '-');
            $recMinat = $rec->minat_list;
            $fotoUrl = $rec->foto_profil ? asset('storage/' . $rec->foto_profil) : asset('image/avatar-default.svg');
          @endphp
          <x-friend-card
            :name="$rec->nama"
            :major="$rec->prodi ?? 'Belum memilih prodi'"
            :city="$recKota"
            :gender="$rec->gender ?? '-'"
            :photo="$fotoUrl"
            :tags="array_slice($recMinat, 0, 3)"
            :chatUrl="route('chat-room', ['partner' => $rec->id_user])"
          />
        @endforeach
      </div>
    @else
      <div style="padding: 24px 16px; background: #ffffff; border-radius: 12px; margin-top: 12px; border: 1px dashed #d1d5db; text-align: center;">
        <p class="pj-med" style="color: #6b7280; margin: 0;">Belum ada rekomendasi teman belajar yang sesuai</p>
      </div>
    @endif
  </section>

  {{-- Grid: Ranking Bulanan Top 5 (Expandable Riwayat Kuis) & Streak Bulanan --}}
  @php
    $weeklyStreak = $weeklyStreak ?? [1 => false, 2 => false, 3 => false, 4 => false];
    $weeksCompleted = $weeksCompleted ?? 0;
  @endphp

  <div class="grid">
    <section class="card rank" aria-labelledby="rank">
      <div class="rank-head">
        <h2 id="rank" class="pj-xbold">
          <img src="{{ asset('image/27e26.svg') }}" width="9.16667" height="18.3333" alt="" />Ranking Bulanan
        </h2>
        <span class="badge in-semi">Top 5</span>
      </div>

      @if(isset($topStreaks) && $topStreaks->count() > 0)
        <ol class="rank-list">
          @foreach($topStreaks as $index => $leader)
            @php
              $rankNum = $index + 1;
              $isTop = $rankNum === 1;
              $leaderFoto = $leader->foto_profil
                ? asset('storage/' . $leader->foto_profil)
                : asset('image/avatar-default.svg');
              $quizHistory = $leader->completedKuis ?? collect();
            @endphp
            <li class="rank-item">
              <button
                type="button"
                class="row rank-row-btn {{ $isTop ? 'top' : '' }}"
                data-rank-toggle="rankQuiz-{{ $leader->id_user }}"
                aria-expanded="false"
                aria-controls="rankQuiz-{{ $leader->id_user }}"
              >
                <div class="row-l">
                  @if($isTop)
                    <img src="{{ asset('image/56457.svg') }}" width="13.3333" height="17.5" alt="Peringkat 1" />
                  @else
                    <span class="pos in-semi">#{{ $rankNum }}</span>
                  @endif
                  <span class="av {{ $isTop ? 'av-36' : 'av-32' }}" style="overflow:hidden;border-radius:50%;display:inline-flex">
                    <img src="{{ $leaderFoto }}" class="cover" style="width:100%;height:100%;object-fit:cover;position:static;border-radius:50%;display:block" alt="{{ $leader->nama }}" />
                  </span>
                  <div style="text-align:left">
                    <p class="name-13 pj-bold">{{ $leader->nama }}</p>
                    <p class="sub-11 in-reg">{{ $leader->prodi ?? 'Mahasiswa' }}</p>
                  </div>
                </div>
                <div style="display:flex;align-items:center;gap:8px">
                  <p class="score">
                    <b class="{{ $isTop ? 'pj-xbold' : 'pj-bold' }}">{{ number_format((int) $leader->streak, 0, ',', '.') }}</b>
                    <small class="{{ $isTop ? 'pj-bold' : 'pj-semi' }}">Streak</small>
                  </p>
                  <span class="rank-chev" aria-hidden="true">&#9662;</span>
                </div>
              </button>

              {{-- Expand Riwayat Kuis Selesai (SKPL Revisi 4 / Usecase 11) --}}
              <div class="rank-quiz-panel" id="rankQuiz-{{ $leader->id_user }}" hidden>
                <p class="rank-quiz-heading pj-bold">Riwayat Kuis Selesai</p>
                @if($quizHistory->isEmpty())
                  <p class="rank-quiz-empty in-reg">Belum ada riwayat kuis yang diselesaikan.</p>
                @else
                  <ul class="rank-quiz-list">
                    @foreach($quizHistory->take(5) as $qItem)
                      <li class="rank-quiz-item">
                        <span class="rank-quiz-title in-med">{{ $qItem->judul_kuis }}</span>
                        <span class="rank-quiz-score pj-bold">Skor {{ $qItem->skor }}</span>
                      </li>
                    @endforeach
                  </ul>
                @endif
              </div>
            </li>
          @endforeach
        </ol>
      @else
        <div style="padding:20px 12px;text-align:center;color:var(--color-text-sub);font-size:12px" class="in-reg">
          Belum terdapat data sesi belajar untuk perhitungan leaderboard.
        </div>
      @endif
    </section>

    <section class="card streak" aria-labelledby="streak">
      <div>
        <h2 id="streak" class="pj-bold">Streak Belajar Bulan Ini</h2>
        <p class="sub-12 in-reg" style="margin-top:2px">
          {{ $weeksCompleted }} dari 4 minggu terpenuhi &bull; Total {{ (int) ($currentUser->streak ?? 0) }} streak
        </p>
      </div>
      <ol class="weeks">
        @for($w = 1; $w <= 4; $w++)
          @php $done = !empty($weeklyStreak[$w]); @endphp
          <li class="pj-semi">
            Week {{ $w }}
            <span class="wk {{ $done ? 'done' : '' }}">
              @if($done)
                <img src="{{ asset('image/e0f80.svg') }}" width="12.225" height="9.01875" alt="Selesai" />
              @else
                <i></i>
              @endif
            </span>
          </li>
        @endfor
      </ol>
    </section>
  </div>
@endsection

@push('scripts')
  <script>
    (function () {
      document.querySelectorAll('[data-rank-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var targetId = btn.dataset.rankToggle;
          var panel = document.getElementById(targetId);
          if (!panel) return;
          var willOpen = panel.hidden;
          panel.hidden = !willOpen;
          btn.setAttribute('aria-expanded', String(willOpen));
          btn.classList.toggle('expanded', willOpen);
        });
      });
    })();
  </script>
@endpush
